<?php
namespace PitchGuard;
defined('ABSPATH') || exit;
$jobs = $wpdb->get_results("SELECT state,count(*) n FROM $t WHERE state!='done' GROUP BY state",OBJECT_K);
$groups = [
    'Delivery and review'=>['Evaluated','Allowed by PitchGuard','Prior spam','Monitor flags','Recovered','Confirmed prevented','Commercial mail sent','Estimated minutes saved','Mean scoring ms'],
    'Detection quality'=>['Precision','Recall','False positive rate','Review coverage','TP','FP','TN','FN']
];
$names = ['TP'=>'True positives','FP'=>'False positives','TN'=>'True negatives','FN'=>'False negatives','Mean scoring ms'=>'Mean scoring time (ms)'];
?>
<div class="pg-metrics">
    <?php foreach (['Observed'=>'Submissions','Detected'=>'Flagged','Blocked'=>'Blocked by PitchGuard','Reviewed'=>'Reviewed'] as $key=>$label): ?>
        <div class="pg-panel"><span><?= esc_html($label) ?></span><strong><?= esc_html(number_format_i18n($stats[$key])) ?></strong></div>
        <?php unset($stats[$key]); ?>
    <?php endforeach; ?>
</div>
<div class="pg-panel pg-queue">
    <h2>Queue <small>All dates</small></h2>
    <span><?= (int)($jobs['queued']->n ?? 0) ?> pending</span>
    <span><?= (int)($jobs['failed']->n ?? 0) ?> failed</span>
    <?php if (!empty($jobs['failed'])) { Admin::begin('retry'); Admin::endform('Retry failed jobs'); } ?>
    <a href="?page=pitchguard&amp;tab=audit">Review submissions →</a>
</div>
<div class="pg-columns">
    <?php foreach ($groups as $title=>$keys): ?>
        <section class="pg-panel">
            <h2><?= esc_html($title) ?></h2>
            <?php foreach ($keys as $key): ?>
                <div class="pg-stat"><span><?= esc_html($names[$key] ?? $key) ?></span><strong><?= esc_html($stats[$key]) ?></strong></div>
                <?php unset($stats[$key]); ?>
            <?php endforeach; ?>
            <?php if ($title==='Detection quality'): ?><p class="description">Preliminary accuracy rates use reviewed commercial and legitimate messages only.</p><?php endif; ?>
        </section>
    <?php endforeach; ?>
</div>
<?php if ($stats): ?>
<details class="pg-panel"><summary>Daily counts, languages, categories and rule matches</summary>
    <?php foreach ($stats as $label=>$value): ?>
        <div class="pg-stat"><span><?= esc_html($label) ?></span><strong><?= esc_html($value) ?></strong></div>
    <?php endforeach; ?>
</details>
<?php endif; ?>
<form method="post" action="<?= esc_url(admin_url('admin-post.php')) ?>">
    <?php wp_nonce_field('pitchguard_export');
    Admin::input('action','pitchguard_export','hidden');
    Admin::endform('Export all live statistics as CSV'); ?>
