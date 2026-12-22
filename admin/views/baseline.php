<?php
namespace PitchGuard;
defined('ABSPATH') || exit;
?>
<section class="pg-panel pg-intro">
    <h2>Test rules on historical messages</h2>
    <p>Review up to 50 authorised Flamingo records at a time from the past 90 days. PitchGuard uses the default subject and message fields. Simulations leave messages, delivery and live statistics unchanged.</p>
    <?php if ($feedback) echo $feedback;
    else {
        Admin::begin('baseline');
        Admin::input('before',0,'hidden');
        Admin::endform('Analyse first 50 records');
    } ?>
</section>
