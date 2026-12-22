<?php
namespace PitchGuard;
defined('ABSPATH') || exit;

final class RuleEditor {
    public static function submit() {
        if (!current_user_can('manage_options')) wp_die('Access denied');
        check_admin_referer('pitchguard_keywords');
        $input = wp_unslash($_POST);
        $config = RuleRepository::config();
        if ((int)($input['version'] ?? 0) !== $config['version']) wp_die('Rules have changed. Reload before editing.');
        try {
            [$updated,$lang,$category] = RuleGroups::apply($config,$input);
        } catch (\InvalidArgumentException $error) {
            wp_die(esc_html($error->getMessage()),'PitchGuard',['back_link'=>true]);
        }
        RuleRepository::save($updated);
        $query = http_build_query(['page'=>'pitchguard','tab'=>'rules','lang'=>$lang,'category'=>$category,'saved'=>1]);
        wp_safe_redirect(admin_url('admin.php?'.$query));
        exit;
    }

    public static function begin($task,$lang,$category,$version,$chooseGroup=false) {
        echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'">';
        wp_nonce_field('pitchguard_keywords','_wpnonce',false);
        foreach (['action'=>'pitchguard_keywords']+compact('task','lang','category','version') as $key=>$value) {
            if ($chooseGroup && in_array($key,["lang","category"],true)) continue;
            Admin::input($key,$value,'hidden');
        }
    }

    public static function languages($name,$languages,$current) {
        echo '<select name="'.esc_attr($name).'" aria-label="Language">';
        foreach ($languages as $code=>$label) {
            printf('<option value="%s" %s>%s</option>',esc_attr($code),selected($code,$current,false),esc_html($label));
        }
        echo '</select>';
    }
}
