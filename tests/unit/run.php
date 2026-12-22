<?php
use PitchGuard\{RuleRepository,ScoringEngine,ContactForm7,RecoveryService};
if (PHP_SAPI !== 'cli') exit;
define('ABSPATH',dirname(__DIR__,2).'/');
foreach (['rule-repository','scoring-engine','text-normalizer','recovery-service'] as $file)
    require ABSPATH.'includes/class-'.$file.'.php';
require ABSPATH.'integrations/class-contact-form-7.php';
function wp_die($message) { throw new DomainException($message); }
function check($ok,$name) {
    if (!$ok) throw new RuntimeException($name);
    $GLOBALS['passed']++;
}
$passed = 0;
$c = ['rules'=>RuleRepository::defaults(),'context'=>2,'cap'=>10,'threshold'=>5];
foreach (require dirname(__DIR__).'/fixtures/messages.php' as $label=>[$input,$score]) {
    $r = ScoringEngine::evaluate([$input],$c);
    check($r['score']===$score && $r['flag']===($score>=5),$label);
}
foreach ($c['rules'] as $key=>$rule) {
    $r = ScoringEngine::evaluate([$rule['phrase']],$c);
    check(isset($r['hits'][$key]) && $r['score']===max(0,$rule['weight']),'rule '.$key);
}
$score = static function($values,$overrides=[]) use ($c) {
    return ScoringEngine::evaluate($values,$overrides+$c);
};
check(!$score(['buy','backlinks'])['flag'],'do not combine partial phrases across fields');
check($score(['Buy backlinks'],['threshold'=>200])['flag'],'blacklist overrides threshold');
check($score(['our SEO services','our SEO services'])['score']===3,'duplicate across fields');
check($score(['our SEO services','higher','Hoger scoren in Google'],['cap'=>4])['score']===4,'category limit');
check($score(['My child, our SEO services'],['context'=>0])['score']===3,'disabled context');
$rules = $c['rules'];
$rules[0]['enabled']=false;
check(!$score(['Buy backlinks'],compact('rules'))['flag'],'disabled rule');
$rules[] = ['phrase'=>'SEO services','category'=>'SEO','weight'=>2,'lang'=>'en','enabled'=>true];
check($score(['our SEO services'],compact('rules'))['score']===3,'overlap');
$rules[] = ['phrase'=>'[.*]','category'=>'SEO','weight'=>100,'lang'=>'en','enabled'=>true];
check(!$score(['hello'],compact('rules'))['flag'],'no executable patterns');
$map = ['forms'=>"4:subject, body\n5:bericht",'fields'=>'your-message'];
$data = ['body'=>'x','bericht'=>'y','your-message'=>'z','email'=>'a'];
foreach ([4=>['body'=>'x'],5=>['bericht'=>'y'],6=>['your-message'=>'z']] as $id=>$expected)
    check(ContactForm7::fields($data,$map,$id)===$expected,'mapping '.$id);
foreach ([[0,'none','legitimate'],[1,'delivered','legitimate'],[1,'none','commercial']] as [$blocked,$recovery,$review]) {
    try {
        RecoveryService::status((object)compact('blocked','recovery'),['review'=>$review,'recovery'=>'delivered']);
        check(false,'invalid recovery accepted');
    } catch (DomainException $e) { check(true,'rejected'); }
}
check(!$score(["Buy backlinks"],["language"=>"nl"])["flag"],"Dutch only");
check(!$score(["Koop backlinks"],["language"=>"en"])["flag"],"English only");
check($score(["Koop backlinks"],["language"=>"nl"])["flag"],"Dutch enabled");
echo "$passed unit checks passed\n";
