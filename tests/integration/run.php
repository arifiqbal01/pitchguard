<?php
// Run via wp eval-file on Local. Only connection-scoped test tables receive writes.
use PitchGuard\{Admin,AnalyticsService,AuditRepository,ContactForm7,Queue,ReviewService,RuleRepository};
if (!defined('WP_CLI') || !WP_CLI) exit;
global $wpdb;
$count = 0;
$check = static function($value,$description) use (&$count){
    if (!$value) throw new RuntimeException($description);
    $count++;
};
$live = AuditRepository::table();
$prefix = $wpdb->prefix;
$test = 'pgtest_'.bin2hex(random_bytes(5)).'_';
$t = $test.'pitchguard_audit';
foreach (['','_reviews'] as $suffix) {
    $check(false!==$wpdb->query("CREATE TEMPORARY TABLE $t$suffix LIKE $live$suffix"),'temporary tables');
}
$wpdb->prefix = $test;
try {
    $check(AuditRepository::table()===$t,'isolation');
    $config = RuleRepository::config();
    $config['rules'] = RuleRepository::defaults();
    $config['threshold']=5;
    $config['version']=987654;
    $config['fields']='your-message';
    $config['forms']='';
    $config['mode']='monitor';
    add_filter('pre_option_pitchguard_v987654',static function() use ($config){return $config;});
    add_filter('pre_option_pitchguard',static function() use (&$config){return $config;});
    require WP_PLUGIN_DIR."/pitchguard/tests/integration/rule-groups.php";
    $stats = AnalyticsService::summarize('1=1');
    $check($stats['Precision']==='Unavailable','no reviewed samples');
    foreach (['commercial','legitimate','legitimate','commercial','other spam','uncertain'] as $index=>$review) {
        [$id] = AuditRepository::record([$index<2?'buy backlinks':'hello'],$config,42,false);
        ReviewService::save($id,['review'=>$review,'recovery'=>'unchanged','note'=>'<b>test</b>']);
    }
    $wpdb->update($t,['blocked'=>1,'mode'=>'active'],['id'=>2]);
    foreach (['failed','delivered'] as $recovery) {
        ReviewService::save(2,['review'=>'legitimate','recovery'=>$recovery,'note'=>'']);
        $check($wpdb->get_var("SELECT recovery FROM $t WHERE id=2")===$recovery,'manual recovery');
    }
    $check((int)$wpdb->get_var("SELECT COUNT(*) FROM {$t}_reviews WHERE audit=2")===3,'review history');
    AuditRepository::record(['buy backlinks'],['mode'=>'baseline']+$config,0,false,123);
    $stats = AnalyticsService::summarize("mode!='baseline'");
    foreach (['TP'=>1,'FP'=>1,'TN'=>1,'FN'=>1,'Recovered'=>1,'Observed'=>6,'Precision'=>'50% (n=2)','Recall'=>'50% (n=2)','False positive rate'=>'50% (n=2)'] as $key=>$value)
        $check($stats[$key]===$value,$key);
    $check(false===strpos($wpdb->get_var("SELECT details FROM $t WHERE id=1"),'backlinks'),'no body');
    $wpdb->query("UPDATE $t SET created='2000-01-01' WHERE id=2");
    do_action('pitchguard_clean');
    $check(!$wpdb->get_var("SELECT id FROM {$t}_reviews WHERE audit=2"),'delete dependent reviews');
    $check((int)$wpdb->get_var("SELECT COUNT(*) FROM $t")===6,'retention boundary');
    $form = new class { public function id(){return 42;} };
    $make = static function($form){
        return new class($form) {
            private $form;
            public function __construct($form){$this->form=$form;}
            public function get_contact_form(){return $this->form;}
            public function get_posted_data(){return ['your-message'=>'Buy backlinks'];}
            public function get_meta($name){return true;}
        };
    };
    $nativeSubmit = $GLOBALS["wp_filter"]["wpcf7_submit"];
    $GLOBALS["wp_filter"]["wpcf7_submit"] = new WP_Hook();
    add_action("wpcf7_submit","wpcf7_flamingo_submit",10,2);
    $submission = $make($form);
    $check(!ContactForm7::filter(false,$submission),'monitor allows');
    $check(!ContactForm7::filter(false,$submission),'repeated hook');
    // No native save during the simulated submit.
    $priority = has_action('wpcf7_submit','wpcf7_flamingo_submit');
    remove_action('wpcf7_submit','wpcf7_flamingo_submit',$priority);
    do_action('wpcf7_submit',$form,['status'=>'mail_failed']);
    $check((int)$wpdb->get_var("SELECT COUNT(*) FROM $t WHERE outcome='mail_failed' AND flagged=1")===1,'missing storage fallback');
    $config['mode']='disabled';
    $check(ContactForm7::filter(true,$make($form)),'prior spam preserved');
    $config['mode']='active';
    $config['forms']='43';
    $check(!ContactForm7::filter(false,$make($form)),'excluded form');
    $check((int)$wpdb->get_var("SELECT COUNT(*) FROM $t")===7,'no disabled or excluded audit');
    $config['forms']='';
    $check(!ContactForm7::filter(false,$make($form)),'active fail open');
    $check(ContactForm7::filter(true,$make($form)),'active preserves prior protection');
    add_action('wpcf7_submit','wpcf7_flamingo_submit',$priority,2);
    $check(!ContactForm7::filter(false,$make($form)),'do not store');
    Queue::enqueue(PHP_INT_MAX,42,false,$config,'mail_sent');
    $job=$wpdb->insert_id;
    Queue::work();
    Queue::work();
    $check((int)$wpdb->get_var("SELECT attempts FROM $t WHERE id=$job")===1,'lease prevents duplicate work');
    for($i=0;$i<4;$i++) {
        $wpdb->update($t,['available'=>0],['id'=>$job]);
        Queue::work();
    }
    $check($wpdb->get_var("SELECT state FROM $t WHERE id=$job")==='failed','bounded retry');
    Admin::change(['task'=>'retry','id'=>0],$config);
    $check($wpdb->get_var("SELECT state FROM $t WHERE id=$job")==='queued','manual retry');
    // Use a request-local synthetic post so no real Flamingo records are opened.
    $check(!wp_using_ext_object_cache(),'run this test without persistent object caching');
    $mid = 2000000001;
    $post = (object)['ID'=>$mid,'post_type'=>'flamingo_inbound','post_status'=>'publish','filter'=>'raw'];
    wp_cache_add($mid,$post,'posts');
    wp_cache_add($mid,['_fields'=>[serialize(['your-message'=>'Buy backlinks'])]],'post_meta');
    for ($i=0;$i<101;$i++) Queue::enqueue($mid,42,false,$config,'mail_sent');
    $config['rules']=[];
    Queue::work();
    $check((int)$wpdb->get_var("SELECT COUNT(*) FROM $t WHERE message=$mid AND state='done' AND flagged=1")===101,'multiple batches use original snapshot');
    Queue::work();
    $check((int)$wpdb->get_var("SELECT SUM(attempts) FROM $t WHERE message=$mid")===101,'completed jobs stay completed');
    $check((int)$wpdb->get_var("SELECT COUNT(DISTINCT ref) FROM $t WHERE message=$mid")===101,'independent references');
    $config['rules']=RuleRepository::defaults();
    wp_cache_delete($mid,'posts');
    wp_cache_delete($mid,'post_meta');
    require_once ABSPATH.'wp-admin/includes/template.php';
    add_filter('user_has_cap',static function($caps){$caps['manage_options']=true;return $caps;});
    foreach (['overview','audit','rules','tester','settings','baseline'] as $tab) {
        $_GET=['tab'=>$tab];
        ob_start();
        Admin::page();
        $html=ob_get_clean();
        $check(strpos($html,'<h1>PitchGuard</h1>')!==false,$tab);
        $markers = [
            'overview'=>['pg-metrics','Detection quality','Export all live statistics'],
            'audit'=>['pg-record','Classification','Delete record','Next 20'],
            'tester'=>['Test a message','Test result','Run test'],
            'settings'=>['Contact Form 7 fields','name="threshold"','name="forms"','name="language"'],
            'baseline'=>['Analyse first 50','Simulation history','Simulation'],
        ];
        foreach ($markers[$tab] ?? [] as $marker) {
            $check(strpos($html,$marker)!==false,$tab.' '.$marker);
        }
        if ($tab==='tester') {
            $_POST=['task'=>'test','id'=>0,'subject'=>'Sample','body'=>'</textarea><script>alert(1)</script> Buy backlinks'];
            $_REQUEST['_wpnonce']=wp_create_nonce('pitchguard');
            ob_start();
            Admin::page();
            $resultHtml=ob_get_clean();
            $check(strpos($resultHtml,'Suspicious')!==false && strpos($resultHtml,'+100 applied')!==false,'inline score');
            $check(strpos($resultHtml,'&lt;script&gt;')!==false && strpos($resultHtml,'<script>')===false,'sample escaped');
            $_POST=[];
            unset($_REQUEST['_wpnonce']);
        }
        if ($tab==='rules') {
            $check(strpos($html,"no automatic allowlist")!==false,"allowlist guidance");
            $check(strpos($html,$config["threshold"]." or more")!==false,"current threshold guidance");
            $check(substr_count($html,'class="pg-row"')===count($config['rules']),'full keyword list');
            foreach ($config['rules'] as $rule) {
                $check(strpos($html,'<strong>'.esc_html($rule['phrase']).'</strong>')!==false,'visible keyword');
            }
            $_GET=['tab'=>'rules','lang'=>'nl','category'=>'Links'];
            ob_start();
            Admin::page();
            $filtered=ob_get_clean();
            $check(strpos($filtered,'<strong>Koop backlinks</strong>')!==false && strpos($filtered,'<strong>Buy backlinks</strong>')===false,'language and category filter');
        }
    }
    $total=$wpdb->get_var("SELECT COUNT(*) FROM $t");
    ob_start();
    Admin::change(['task'=>'test','id'=>0,'subject'=>'','body'=>'<script>alert(1)</script> Buy backlinks'],$config);
    $html=ob_get_clean();
    $check(strpos($html,'Suspicious')!==false && strpos($html,'<script>')===false,'tester escapes untrusted content');
    $check($total===$wpdb->get_var("SELECT COUNT(*) FROM $t"),'tester creates no audit');
    $deny = static function($caps){unset($caps['manage_options']);return $caps;};
    $stop = static function(){return static function(){throw new DomainException('denied');};};
    add_filter('wp_die_handler',$stop,PHP_INT_MAX);
    add_filter('user_has_cap',$deny,PHP_INT_MAX);
    foreach (['page','export'] as $method) {
        try {
            Admin::$method();
            $check(false,'access control '.$method);
        } catch (DomainException $e) {
            $check(true,'denied');
        }
    }
    remove_filter('user_has_cap',$deny,PHP_INT_MAX);
    $_POST=['task'=>'forget','id'=>1];
    $_REQUEST['_wpnonce']='invalid';
    ob_start();
    try {
        Admin::page();
        $check(false,'nonce accepted');
    } catch (DomainException $e) {
        $check($total===$wpdb->get_var("SELECT COUNT(*) FROM $t"),'invalid nonce rejected');
    } finally {
        ob_end_clean();
        remove_filter('wp_die_handler',$stop,PHP_INT_MAX);
    }
    echo "$count integration checks passed\n";
} finally {
    if (isset($nativeSubmit)) $GLOBALS["wp_filter"]["wpcf7_submit"] = $nativeSubmit;
    $wpdb->prefix=$prefix;
}
