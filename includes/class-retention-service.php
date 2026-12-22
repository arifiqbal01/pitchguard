<?php
namespace PitchGuard;
defined('ABSPATH') || exit;

final class RetentionService {
    public static function purge($where) {
        global $wpdb;
        $t = AuditRepository::table();
        $wpdb->query("DELETE a,r FROM $t a LEFT JOIN {$t}_reviews r ON a.id=r.audit WHERE $where");
    }

    public static function register() {
        add_action('pitchguard_clean',function(){
            global $wpdb;
            RetentionService::purge($wpdb->prepare('a.created < %s',gmdate('Y-m-d H:i:s',time()-DAY_IN_SECONDS*RuleRepository::config()['days'])));
        });
        add_action('deleted_post',function($id,$post){
            if ($post->post_type==='flamingo_inbound') RetentionService::purge('a.message='.(int)$id);
        },10,2);
    }
}
