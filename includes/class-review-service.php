<?php
namespace PitchGuard;
defined('ABSPATH') || exit;

final class ReviewService {
    const REVIEWS = ['unreviewed','commercial','other spam','legitimate','uncertain'];
    public static function save($id,$p) {
        global $wpdb;
        $t = AuditRepository::table();
        $row = $wpdb->get_row($wpdb->prepare("SELECT * FROM $t WHERE id=%d",$id));
        if (!$row || !in_array($p['review'],self::REVIEWS,true)) wp_die('Invalid review');
        $recovery = RecoveryService::status($row,$p);
        $wpdb->query('START TRANSACTION');
        $ok = $wpdb->update($t,['review'=>$p['review'],'recovery'=>$recovery],['id'=>$id,'recovery'=>$row->recovery]);
        if ($ok===false || (!$ok && $recovery!==$row->recovery) || !$wpdb->insert($t.'_reviews',[
            'audit'=>$id,'created'=>current_time('mysql',true),'reviewer'=>get_current_user_id(),
            'event'=>$p['review'].' / '.$recovery,'note'=>sanitize_text_field($p['note'])
        ])) {
            $wpdb->query('ROLLBACK');
            wp_die('Review could not be saved.');
        }
        $wpdb->query('COMMIT');
        return;
    }
}
