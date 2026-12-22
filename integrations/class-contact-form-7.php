<?php
namespace PitchGuard;
defined('ABSPATH') || exit;

final class ContactForm7 {
    public static function fields($data,$c,$form) {
        $names = explode(',',$c['fields']);
        foreach (explode("\n",$c['forms']) as $line) {
            $parts = explode(':',$line,2);
            if ((int)$parts[0]===$form && !empty($parts[1])) $names = explode(',',$parts[1]);
        }
        return array_intersect_key((array)$data,array_flip(array_map('trim',$names)));
    }
    // CF7 saves to Flamingo at priority 10, before this callback.
    public static function monitor($form,$config,$previous,$values) {
        $mid = 0;
        $capture = function($result) use (&$mid){
            $mid = (int)($result['flamingo_inbound_id'] ?? 0);
        };
        add_action('wpcf7_after_flamingo',$capture);
        $finish = function($submitted,$result) use (&$finish,&$mid,$capture,$form,$config,$previous,$values){
            global $wpdb;
            if ($submitted !== $form) return;
            remove_action('wpcf7_after_flamingo',$capture);
            remove_action('wpcf7_submit',$finish,99);
            try {
                $status = sanitize_key($result['status']);
                $id = (int)$form->id();
                if ($mid && empty($config['memory_only']) && Queue::enqueue($mid,$id,$previous,$config,$status)) return;
                // Storage unavailable. Score in memory without keeping any content.
                [$audit] = AuditRepository::record($values,$config,$id,$previous);
                if ($audit) $wpdb->update(AuditRepository::table(),['outcome'=>$status,'message'=>$mid ?: null],['id'=>$audit]);
            } catch (\Throwable $e) {
                return;
            }
        };
        add_action('wpcf7_submit',$finish,99,2);
    }

    public static function register() {
        add_filter('wpcf7_spam',[self::class,'filter'],PHP_INT_MAX,2);
    }

    public static function filter($spam,$submission) {
        global $wpdb;
        static $seen, $blocked = false;
        if ($seen === $submission) return $spam || $blocked;
        $seen = $submission;
        $blocked = false;
        try {
            $c = RuleRepository::config();
            $form = $submission->get_contact_form();
            $id = (int)$form->id();
            if ($c['mode']==='disabled' || ($c['forms'] && !in_array($id,array_map('intval',explode("\n",$c['forms'])),true))) return $spam;
            $values = ContactForm7::fields($submission->get_posted_data(),$c,$id);
            if ($c['mode']==='monitor') {
                // Fields explicitly excluded from storage are only available now.
                foreach ($values as $name=>$value) {
                    if (method_exists($form,'scan_form_tags') && $form->scan_form_tags(['name'=>$name,'feature'=>'do-not-store'])) {
                        $c['memory_only'] = true;
                        break;
                    }
                }
                ContactForm7::monitor($form,$c,$spam,$values);
                return $spam;
            }
            [$audit,$flag] = AuditRepository::record($values,$c,$id,$spam);
            if (!$audit) return $spam;
            $message = 0;
            $capture = function($result) use (&$message,$audit){
                global $wpdb;
                $mid = (int)($result['flamingo_inbound_id'] ?? 0);
                if ($mid && get_post_type($mid)==='flamingo_inbound' &&
                    $wpdb->update(AuditRepository::table(),['message'=>$mid],['id'=>$audit])) $message = $mid;
            };
            add_action('wpcf7_after_flamingo',$capture);
            $finish = function($submitted,$result) use (&$finish,$capture,$audit,$form){
                global $wpdb;
                if ($submitted !== $form) return;
                remove_action('wpcf7_after_flamingo',$capture);
                remove_action('wpcf7_submit',$finish,99);
                $wpdb->update(AuditRepository::table(),['outcome'=>sanitize_key($result['status'])],['id'=>$audit]);
            };
            add_action('wpcf7_submit',$finish,99,2);
            if ($spam || !$flag || $c['mode']!=='active' || !Flamingo::storage() || $submission->get_meta('do_not_store')) return $spam;
            if (!Flamingo::saveCandidate($submission,$form,$values,$message)) return $spam;
            if (!$wpdb->update(AuditRepository::table(),['blocked'=>1],['id'=>$audit])) return $spam;
            $priority = has_action('wpcf7_submit','wpcf7_flamingo_submit');
            remove_action('wpcf7_submit','wpcf7_flamingo_submit',$priority);
            $restore = function() use (&$restore,$priority){
                remove_action('wpcf7_submit',$restore,PHP_INT_MAX);
                add_action('wpcf7_submit','wpcf7_flamingo_submit',$priority,2);
            };
            add_action('wpcf7_submit',$restore,PHP_INT_MAX);
            $blocked = true;
            return true;
        } catch (\Throwable $error) {
            return $spam;
        }
    }
}
