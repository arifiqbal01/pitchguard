<?php
namespace PitchGuard;
defined('ABSPATH') || exit;
$offset = absint($q['offset'] ?? 0);
$rows = $wpdb->get_results($wpdb->prepare("SELECT * FROM $t WHERE $where ORDER BY id DESC LIMIT 21 OFFSET %d",$offset));
?>
<section class="pg-panel pg-history">
    <?php if (!$rows): ?>
        <h2><?= $baseline?'No simulations in this period':'No submissions in this period' ?></h2>
        <p><?= $baseline?'Run a batch above or adjust the filters.':'New submissions will appear here. Try a wider date range or reset the filters.' ?></p>
    <?php else: ?>
        <p>Open a record to see the score, matched keywords and review history.</p>
    <?php endif; ?>
    <?php foreach (array_slice($rows,0,20) as $row):
        $d = json_decode($row->details,true);
        $status = $d ? ($d['flag']?'Suspicious':'Allowed') : ucfirst($row->state);
    ?>
    <details class="pg-record" <?= (int)($_POST['id'] ?? 0)===(int)$row->id?'open':'' ?>>
        <summary>
            <strong>#<?= (int)$row->id ?></strong>
            <span><?= esc_html($row->created) ?> UTC</span>
            <span><?= $baseline?'Simulation':'Form '.(int)$row->form ?></span>
            <strong class="<?= !empty($d['flag'])?'pg-high':'' ?>"><?= esc_html($status.($d?' · '.$d['score']:'')) ?></strong>
            <span><?= esc_html(ucfirst($row->review)) ?></span>
        </summary>
        <p><?= esc_html(ucfirst($row->mode).' · '.str_replace('_',' ',$row->outcome)) ?>
        <?= $row->previous?' · Prior protection flagged':($row->blocked?' · PitchGuard blocked':'') ?></p>
        <?php if ($row->message && get_post_type($row->message)==='flamingo_inbound'): ?>
            <a href="<?= esc_url(admin_url('admin.php?page=flamingo_inbound&action=edit&post='.$row->message)) ?>">Open Flamingo #<?= (int)$row->message ?></a>
        <?php else: ?><p>No linked Flamingo message.</p><?php endif; ?>
        <?php if ($d) Admin::explain($d,get_option('pitchguard_v'.$d['version'],$config)); ?>
        <h3>Review</h3>
        <?php foreach ($wpdb->get_results($wpdb->prepare("SELECT * FROM {$t}_reviews WHERE audit=%d ORDER BY id",$row->id)) as $event): ?>
            <p><?= esc_html("$event->created · User $event->reviewer · $event->event · $event->note") ?></p>
        <?php endforeach; ?>
        <?php if ($row->blocked): ?>
            <p>Restore the message in Flamingo and deliver it manually to the authorised recipient. Record the result below. PitchGuard does not resend mail.</p>
        <?php endif; ?>
        <?php Admin::begin('review',$row->id); ?>
        <label>Classification <?php Admin::selectbox('review',ReviewService::REVIEWS,$row->review); ?></label>
        <label>Note (no personal data) <?php Admin::input('note'); ?></label>
        <?php if ($row->blocked && $row->recovery!=='delivered'): ?>
            <label>Recovery <?php Admin::selectbox('recovery',['unchanged','failed','delivered'],'unchanged'); ?></label>
        <?php else: Admin::input('recovery','unchanged','hidden'); endif; ?>
        <?php Admin::endform('Record review'); ?>
        <details><summary>Delete record</summary>
            <?php Admin::begin('forget',$row->id); Admin::endform('Delete audit and review history'); ?>
        </details>
    </details>
    <?php endforeach; ?>
</section>
<nav class="pg-actions" aria-label="Audit pages">
    <?php if ($offset): ?><a class="button" href="<?= esc_url(add_query_arg('offset',max(0,$offset-20))) ?>">Previous 20</a><?php endif; ?>
    <?php if (count($rows)>20): ?><a class="button" href="<?= esc_url(add_query_arg('offset',$offset+20)) ?>">Next 20</a><?php endif; ?>
</nav>
