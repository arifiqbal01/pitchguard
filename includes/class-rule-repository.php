<?php
namespace PitchGuard;
defined('ABSPATH') || exit;

final class RuleRepository {
    public static function defaults() {
        $path = dirname(__DIR__).'/rules/';
        $rules = (require $path.'general-en.php')
            + (require $path.'general-nl.php')
            + (require $path.'industries/healthcare.php');
        ksort($rules);
        return $rules;
    }

    public static function config() {
        $saved = get_option('pitchguard',[]);
        return $saved + [
            'language'=>'both','mode'=>'monitor','threshold'=>5,'cap'=>10,'context'=>2,'days'=>90,
            'seconds'=>60,'version'=>1,'forms'=>'','fields'=>'your-subject,your-message',
            'rules'=>$saved['rules'] ?? RuleRepository::defaults()
        ];
    }

    public static function update($p,$c) {

        switch ($p['task']) {
            case 'settings':
                if (!in_array($p['mode'],['monitor','disabled','active'],true) || ($p['mode']==='active' && !Flamingo::storage())) wp_die('Select monitor mode or enable Flamingo and CF7.');
                $c['mode']=$p['mode'];
                if ($p['language'] !== 'both' && !isset(RuleGroups::languages($c)[$p['language']])) wp_die('Invalid dictionary');
                $c['language']=$p['language'];
                foreach (['threshold'=>1,'cap'=>1,'context'=>0,'days'=>1,'seconds'=>0] as $key=>$min)
                    $c[$key] = min(3650,max($min,(int)$p[$key]));
                $c['forms']=trim(sanitize_textarea_field($p['forms']));
                $c['fields']=sanitize_text_field($p['fields']);
                if (!$c['fields'] || ($c['forms'] && !preg_match('/^\d+(:[\w, -]+)?(\n\d+(:[\w, -]+)?)*$/D',$c['forms']))) wp_die('Invalid field mapping.');
                break;
            case 'reset':
                $c['rules']=RuleRepository::defaults();
                break;
            default: wp_die('Unknown action');
        }
        self::save($c);
    }

    public static function save($c) {
        $c['version']++;
        if (!add_option('pitchguard_v'.$c['version'],$c,'','no')) wp_die('Reload to see latest version.');
        update_option('pitchguard',$c);
    }
}
