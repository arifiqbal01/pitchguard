<?php
namespace PitchGuard;
defined('ABSPATH') || exit;
?>
<div class="pg-decision">
    <h3><span class="<?= $d['flag']?'pg-high':'pg-on' ?>"><?= $d['flag']?'Suspicious':'Allowed' ?></span>
        Score <?= (int)$d['score'] ?> · Threshold <?= (int)$d['threshold'] ?></h3>
    <p>Context reduction <?= (int)$d['context'] ?> · <?= esc_html($d['ms']) ?> ms · Rules v<?= (int)$config['version'] ?></p>
    <?php if (!$d['hits']): ?><p>No matching keywords.</p><?php endif; ?>
    <?php foreach ($d['hits'] as $key=>$hit): ?>
        <div class="pg-stat">
            <span><strong><?= esc_html($config['rules'][$key]['phrase'] ?? '#'.$key) ?></strong><br>
            <?= esc_html($hit[0].' · '.strtoupper($hit[1]).' · Weight '.$hit[2]) ?></span>
            <strong><?= esc_html(sprintf('%+d',$hit[3])) ?> applied</strong>
        </div>
    <?php endforeach; ?>
</div>
