<?php
namespace PitchGuard;
defined('ABSPATH') || exit;

final class AnalyticsService {
    public static function summarize($where) {
        global $wpdb;
        $config = RuleRepository::config();
        $t = AuditRepository::table();
        $stats = array_fill_keys(['Observed','Detected','Evaluated','Allowed by PitchGuard','Blocked','Prior spam','Monitor flags','Reviewed','Recovered','Confirmed prevented','Commercial mail sent','TP','FP','TN','FN'],0);
        $distribution = [];
        $last = 0;
        $duration = 0;
        do {
            $rows = $wpdb->get_results($wpdb->prepare("SELECT * FROM $t WHERE $where AND id>%d ORDER BY id LIMIT 500",$last));
            foreach ($rows as $r) {
                $last = $r->id;
                $stats['Observed']++;
                $stats['Prior spam'] += $r->previous;
                if ($r->state!=='done') continue;
                $stats['Evaluated']++;
                $stats['Detected'] += $r->flagged;
                $day = 'Submissions '.substr($r->created,0,10);
                $distribution[$day] = ($distribution[$day] ?? 0)+1;
                $stats['Blocked'] += $r->blocked;
                $stats['Allowed by PitchGuard'] += !$r->blocked;
                $stats['Monitor flags'] += $r->mode==='monitor' && $r->flagged;
                $stats['Reviewed'] += $r->review!=='unreviewed';
                $stats['Recovered'] += $r->recovery==='delivered';
                $stats['Confirmed prevented'] += $r->blocked && $r->review==='commercial';
                $stats['Commercial mail sent'] += $r->outcome==='mail_sent' && $r->review==='commercial';
                if ($r->review==='commercial') $stats[$r->flagged?'TP':'FN']++;
                if ($r->review==='legitimate') $stats[$r->flagged?'FP':'TN']++;
                $d = json_decode($r->details,true);
                $duration += $d['ms'];
                $labels = ['Score '.$d['score']];
                $langs = [];
                foreach ($d['hits'] as $key=>$hit) {
                    $langs[] = $hit[1];
                    $labels[] = 'Category '.$hit[0];
                    $labels[] = 'Rule v'.$d['version'].' #'.$key.' · '.$r->review;
                }
                $labels[] = 'Language '.(count(array_unique($langs))>1?'mixed':($langs[0] ?? 'unknown'));
                foreach (array_unique($labels) as $label) $distribution[$label] = ($distribution[$label] ?? 0)+1;
            }
        } while (count($rows)===500);
        $ratio = static function($n,$total){ return $total ? round(100*$n/$total,1)."% (n=$total)" : 'Unavailable'; };
        $stats['Precision'] = $ratio($stats['TP'],$stats['TP']+$stats['FP']);
        $stats['Recall'] = $ratio($stats['TP'],$stats['TP']+$stats['FN']);
        $stats['False positive rate'] = $ratio($stats['FP'],$stats['FP']+$stats['TN']);
        $stats['Review coverage'] = $ratio($stats['Reviewed'],$stats['Evaluated']);
        $stats['Mean scoring ms'] = $stats['Evaluated'] ? round($duration/$stats['Evaluated'],3) : 'Unavailable';
        $stats['Estimated minutes saved'] = round($stats['Confirmed prevented']*$config['seconds']/60,1);
        arsort($distribution);
        return $stats+$distribution;
    }
}
