<?php
namespace PitchGuard;
defined('ABSPATH') || exit;
$sample = ($_POST['task'] ?? '')==='test' ? wp_unslash($_POST) : [];
?>
<div class="pg-columns">
    <section class="pg-panel pg-test">
        <h2>Test a message</h2>
        <p>Use a sample message. This test runs locally without sending email or creating an audit record.</p>
        <?php Admin::begin('test'); ?>
        <label>Subject<input type="text" name="subject" value="<?= esc_attr($sample['subject'] ?? '') ?>"></label>
        <label>Message<textarea rows="9" name="body" placeholder="Paste a sample message"><?= esc_textarea($sample['body'] ?? '') ?></textarea></label>
        <button class="button button-primary">Run test</button>
        <a href="?page=pitchguard&amp;tab=tester">Clear</a>
        </form>
    </section>
    <section class="pg-panel">
        <h2>Test result</h2>
        <?php if ($feedback): echo $feedback; else: ?>
            <p>Run a test to see matching keywords and how each one affects the score.</p>
            <div class="pg-stat">Flagging threshold <strong><?= (int)$c['threshold'] ?></strong></div>
            <div class="pg-stat">Maximum context reduction <strong><?= (int)$c['context'] ?></strong></div>
        <?php endif; ?>
    </section>
</div>
