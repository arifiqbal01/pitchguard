<?php
namespace PitchGuard;
defined('ABSPATH') || exit;

final class Admin {
    public static function register() {
        add_action("admin_post_pitchguard_keywords",[RuleEditor::class,"submit"]);
        add_action('admin_post_pitchguard_export',[self::class,'export']);
        add_action('admin_enqueue_scripts',static function($hook){
            if ($hook==='toplevel_page_pitchguard') {
                wp_enqueue_style('pitchguard',plugins_url('assets/admin.css',__FILE__),[],filemtime(__DIR__.'/assets/admin.css'));
                wp_enqueue_script('pitchguard-rules',plugins_url('assets/rules.js',__FILE__),[],filemtime(__DIR__.'/assets/rules.js'),true);
            }
        });
        add_action('admin_menu',function(){
            add_menu_page('PitchGuard','PitchGuard','manage_options','pitchguard',[self::class,'page'],'dashicons-shield');
        });
    }

    public static function input($name,$value='',$type='text') {
        printf('<input type="%s" name="%s" value="%s" aria-label="%s" size="18"> ',esc_attr($type),esc_attr($name),esc_attr($value),esc_attr($name));
    }
    public static function selectbox($name,$choices,$value) {
        echo '<select aria-label="'.esc_attr($name).'" name="'.esc_attr($name).'">';
        foreach ($choices as $item) echo '<option '.selected($value,$item,false).'>'.esc_html($item).'</option>';
        echo '</select> ';
    }
    public static function begin($action,$id=0) {
        echo '<form method="post">';
        wp_nonce_field('pitchguard');
        Admin::input('task',$action,'hidden');
        Admin::input('id',$id,'hidden');
    }
    public static function endform($label) {
        submit_button($label,'secondary','submit',false);
        echo '</form>';
    }
    public static function change($p,$c) {
        global $wpdb;
        $t = AuditRepository::table();
        $id = absint($p['id']);
        switch ($p['task']) {
            case 'test':
                Admin::explain(ScoringEngine::evaluate([$p['subject'],$p['body']],$c),$c);
                return;
            case 'retry':
                $wpdb->query("UPDATE $t SET state='queued',attempts=0,available=0 WHERE state='failed'");
                return;
            case 'forget':
                RetentionService::purge('a.id='.$id);
                return;
            case 'review':
                ReviewService::save($id,$p);
                return;
            case 'baseline':
                $ids = Flamingo::baseline(absint($p['before']) ?: PHP_INT_MAX,$c);
                if (count($ids)===50) {
                    Admin::begin('baseline');
                    Admin::input('before',end($ids),'hidden');
                    Admin::endform('Next 50');
                } else echo '<p>End of history.</p>';
                return;
            default:
                RuleRepository::update($p,$c);
        }
        echo '<p>Saved.</p>';
    }
    public static function explain($d,$config) {
        if (!$d) return;
        require __DIR__.'/views/decision.php';
    }

    public static function page() {
        if (!current_user_can('manage_options')) wp_die('Access denied');
        global $wpdb;
        $t = AuditRepository::table();
        $tab = sanitize_key($_GET['tab'] ?? 'overview');
        echo '<div class="wrap pitchguard"><h1>PitchGuard</h1><h2 class="nav-tab-wrapper">';
        foreach (['overview','audit','rules','tester','settings','baseline'] as $name)
            echo '<a class="nav-tab '.($tab===$name?'nav-tab-active':'').'" href="?page=pitchguard&tab='.$name.'">'.ucfirst($name).'</a>';
        echo '</h2>';
        if (!defined('WPCF7_VERSION')) echo '<p>Contact Form 7 is inactive.</p>';
        if (!Flamingo::storage()) echo '<p>Flamingo storage unavailable. Custom blocking is suspended.</p>';
        $feedback = '';
        if (!empty($_POST['task'])) {
            check_admin_referer('pitchguard');
            ob_start();
            Admin::change(wp_unslash($_POST),RuleRepository::config());
            $feedback = ob_get_clean();
        }
        $c = RuleRepository::config();
        echo '<div class="pg-status"><span>'.esc_html(ucfirst($c['mode']).' mode').'</span> Rules v'.(int)$c['version'].'</div>';
        if ($feedback && $tab!=='tester' && $tab!=='baseline') echo '<div class="pg-panel">'.$feedback.'</div>';
        if ($tab==='settings') {
            require __DIR__.'/views/settings.php';
        } elseif ($tab==='tester') {
            require __DIR__.'/views/tester.php';
        } elseif ($tab==='rules') {
            require __DIR__.'/views/rules.php';
        } else {
            if ($tab==='baseline') {
                require __DIR__.'/views/baseline.php';
            }
            Admin::report($tab,$c);
        }
        echo '</div>';
    }

    public static function report($tab,$config) {
        global $wpdb;
        $t = AuditRepository::table();
        $baseline = $tab==='baseline';
        $overview = $tab==='overview';
        $q = array_map('sanitize_text_field',wp_unslash($_GET));
        $days = (int)($q['days'] ?? 30);
        $start = ($q['start'] ?? '') ?: gmdate('Y-m-d',time()-DAY_IN_SECONDS*(max(1,$days)-1));
        $end = ($q['end'] ?? '') ?: gmdate('Y-m-d');
        $where = $baseline ? "mode='baseline'" : "mode!='baseline'";
        $where .= $wpdb->prepare(' AND created BETWEEN %s AND %s',$start.' 00:00:00',$end.' 23:59:59');
        require __DIR__.'/views/filters.php';
        $where = self::filters($q,$where);
        if (!$overview) {
            require __DIR__.'/views/audit.php';
            return;
        }
        $stats = AnalyticsService::summarize($where);
        require __DIR__.'/views/overview.php';

    }

    private static function filters($q,$where) {
        global $wpdb;
        foreach (['mode','form','review','recovery','outcome'] as $key) {
            if (!empty($q[$key]) && $q[$key]!=='all') $where .= $wpdb->prepare(" AND $key=%s",$q[$key]);
        }
        foreach (['category','lang'] as $key) {
            if (!empty($q[$key])) {
                $needle = $key==='category' ? '['.wp_json_encode($q[$key]).',' : ','.wp_json_encode($q[$key]).',';
                $where .= $wpdb->prepare(' AND details LIKE %s','%'.$wpdb->esc_like($needle).'%');
            }
        }
        if (isset($q['score']) && $q['score']!=='') {
            $where .= $wpdb->prepare(' AND details LIKE %s','%"score":'.absint($q['score']).',%');
        }
        return $where;
    }

    public static function export() {
        if (!current_user_can('manage_options')) wp_die('Access denied');
        check_admin_referer('pitchguard_export');
        $stats = AnalyticsService::summarize("mode!='baseline'");
        nocache_headers();
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=pitchguard.csv');
        $stream = fopen('php://output','w');
        fputcsv($stream,['Metric','Value'],',','"','');
        foreach ($stats as $label=>$value) {
            // All labels start with a system-defined prefix. Never include notes or phrases.
            fputcsv($stream,[$label,$value],',','"','');
        }
        fclose($stream);
        exit;
    }
}
