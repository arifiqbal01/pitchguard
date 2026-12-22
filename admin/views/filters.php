<?php
namespace PitchGuard;
defined('ABSPATH') || exit;
$fields = ['lang'=>'Language code','category'=>'Category'];
if (!$baseline) $fields = ['form'=>'Form ID','mode'=>'Mode'] + $fields;
if (!$overview) $fields['review']='Review';
if (!$overview && !$baseline) $fields += ['recovery'=>'Recovery','outcome'=>'Outcome','score'=>'Score'];
$choices = [
    'mode'=>['all','monitor','active'],
    'review'=>array_merge(['all'],ReviewService::REVIEWS),
    'recovery'=>['all','none','delivered','failed'],
    'outcome'=>['all','spam','mail_sent','mail_failed','aborted']
];
$expanded = false;
foreach ($fields as $key=>$label) {
    if (isset($q[$key]) && !in_array($q[$key],['','all'],true)) $expanded=true;
}
?>
<section class="pg-panel pg-report">
    <h2><?= $overview?'Submission overview':($baseline?'Simulation history':'Audit history') ?></h2>
    <form method="get">
        <input type="hidden" name="page" value="pitchguard">
        <input type="hidden" name="tab" value="<?= esc_attr($tab) ?>">
        <label>Last days <?php Admin::selectbox('days',[7,30,90],$days); ?></label>
        <label>From (UTC) <?php Admin::input('start',$q['start'] ?? '','date'); ?></label>
        <label>To (UTC) <?php Admin::input('end',$q['end'] ?? '','date'); ?></label>
        <button class="button button-primary">Apply filters</button>
        <a href="<?= esc_url(admin_url('admin.php?page=pitchguard&tab='.$tab)) ?>">Reset</a>
        <details <?= $expanded?'open':'' ?>>
            <summary>More filters</summary>
            <div class="pg-controls">
                <?php foreach ($fields as $key=>$label): ?>
                    <label><?= esc_html($label) ?>
                        <?php if (isset($choices[$key])) Admin::selectbox($key,$choices[$key],$q[$key] ?? 'all');
                        else Admin::input($key,$q[$key] ?? '',in_array($key,['form','score'])?'number':'text'); ?>
                    </label>
                <?php endforeach; ?>
            </div>
        </details>
    </form>
    <small><?= esc_html($start.' – '.$end.' UTC') ?> · <?= $baseline?'Evaluation dates':'Submission dates' ?></small>
</section>
