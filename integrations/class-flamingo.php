<?php
namespace PitchGuard;
defined('ABSPATH') || exit;

final class Flamingo {
    public static function storage() {
        return class_exists('Flamingo_Inbound_Message') && function_exists('wpcf7_flamingo_submit')
        && false !== has_action('wpcf7_submit','wpcf7_flamingo_submit');
    }

    public static function saveCandidate($submission,$form,$values,&$message) {
        foreach ($values as $name=>$value) {
            if ($form->scan_form_tags(['name'=>$name,'feature'=>'do-not-store'])) return false;
        }
        // CF7 normally saves after the mail decision. Run the native saver early
        // for candidates and suppress its second invocation only on success.
        $status = $submission->get_status();
        try {
            $submission->set_status('spam');
            wpcf7_flamingo_submit($form,['status'=>'spam']);
        } finally {
            $submission->set_status($status);
        }
        if (!$message || get_post_status($message)!=='flamingo-spam') return false;
        $stored = new \Flamingo_Inbound_Message($message);
        foreach ($values as $key=>$value) {
            if (($stored->fields[$key] ?? null)!==$value) return false;
        }
        return true;
    }

    public static function baseline($before,$c) {
        global $wpdb;
        $t = AuditRepository::table();
        if (!Flamingo::storage()) wp_die('Flamingo required');
        $c['mode']='baseline';
        $ids = $wpdb->get_col($wpdb->prepare("SELECT ID FROM {$wpdb->posts}
            WHERE post_type='flamingo_inbound' AND post_status IN ('publish','flamingo-spam')
            AND post_date_gmt >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL 90 DAY) AND ID < %d
            ORDER BY ID DESC LIMIT 50",$before));
        foreach ($ids as $mid) {
            if ($wpdb->get_var($wpdb->prepare("SELECT id FROM $t WHERE message=%d AND mode='baseline'",$mid))) continue;
            $m = new \Flamingo_Inbound_Message($mid);
            $values = ContactForm7::fields($m->fields,$c,0);
            if ($values) AuditRepository::record($values,$c,0,false,$mid);
        }
        return $ids;
    }
}
