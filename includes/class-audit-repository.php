<?php
namespace PitchGuard;
defined('ABSPATH') || exit;

final class AuditRepository {
    public static function table() {
        global $wpdb;
        return $wpdb->prefix.'pitchguard_audit';
    }
    public static function record($values,$c,$form,$previous,$message=null) {
        global $wpdb;
        $result = ScoringEngine::evaluate($values,$c);
        $result['version'] = $c['version'];
        $ref = $message ? 'baseline-'.$message : wp_generate_uuid4();
        $ok = $wpdb->insert(AuditRepository::table(),[
            'version'=>$c['version'],'ref'=>$ref,'created'=>current_time('mysql',true),'form'=>$form,'message'=>$message,
            'mode'=>$c['mode'],'previous'=>(int)$previous,'flagged'=>(int)$result['flag'],
            'details'=>wp_json_encode($result),'outcome'=>$message?'simulation':'pending'
        ]);
        return [$ok ? $wpdb->insert_id : 0,$result['flag']];
    }
}
