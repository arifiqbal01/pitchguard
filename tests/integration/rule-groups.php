<?php
use PitchGuard\{RuleGroups,ScoringEngine};
defined('WP_CLI') || exit;
$group = ['lang'=>'en','category'=>'Links'];
[$dictionary,$lang,$category] = RuleGroups::apply($config,['task'=>'add_language','name'=>'French','code'=>'FR']+$group);
$check($lang==='fr' && $category==='Links','select new language');
[$dictionary,$lang,$category] = RuleGroups::apply($dictionary,['task'=>'add_category','name'=>'Publicité','lang'=>'fr']+$group);
$check($lang==='fr' && $category==='Publicité','select new category');
$add = compact('lang','category')+['task'=>'keyword','id'=>'new','phrase'=>'Offre spéciale','weight'=>5,'enabled'=>1];
[$added] = RuleGroups::apply($dictionary,$add);
$id = array_key_last($added['rules']);
$check(ScoringEngine::evaluate(['Offre spéciale'],$added)['flag'],'new dictionary scores');
[$edited] = RuleGroups::apply($added,['id'=>$id,'weight'=>3]+$add);
$check(count($edited['rules'])===count($added['rules']) && $edited['rules'][$id]['weight']===3,'update existing keyword');
$check($added['rules'][$id]['weight']===5,'previous snapshot unchanged');
foreach ([['phrase'=>'OFFRE-SPÉCIALE'],['id'=>0],['category'=>'missing'],['lang'=>'xx'],['weight'=>101],
          ['task'=>'add_language','code'=>'fr','name'=>'Other'],['task'=>'add_category','name'=>'publicité']] as $invalid) {
    try {
        RuleGroups::apply($added,$invalid+$add);
        $check(false,'invalid group change');
    } catch (InvalidArgumentException $error) { $check(true,'rejected'); }
}
