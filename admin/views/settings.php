<?php
namespace PitchGuard;
defined('ABSPATH') || exit;
?>
<div class="pg-settings">
<?php Admin::begin('settings'); ?>
<div class="pg-columns">
    <section class="pg-panel">
        <h2>Filtering</h2>
        <label>Mode <?php Admin::selectbox('mode',['monitor','disabled','active'],$c['mode']); ?></label>
        <p>Monitor queues scoring without blocking delivery. Active checks before sending and requires Flamingo storage. Disabled skips new submissions.</p>
        <label>Language dictionary <?php RuleEditor::languages('language',['both'=>'All languages']+RuleGroups::languages($c),$c['language']); ?></label>
    </section>
    <section class="pg-panel">
        <h2>Scoring</h2>
        <?php foreach (['threshold'=>'Flagging threshold','cap'=>'Maximum points per category','context'=>'Maximum context reduction'] as $key=>$label): ?>
            <label><?= esc_html($label) ?><input type="number" required min="<?= $key==='context'?0:1 ?>" max="3650" name="<?= esc_attr($key) ?>" value="<?= (int)$c[$key] ?>"></label>
        <?php endforeach; ?>
        <p>Blacklist matches always flag the message.</p>
    </section>
    <section class="pg-panel pg-mapping">
        <h2>Contact Form 7 fields</h2>
        <label>Default subject and message fields<input type="text" required name="fields" value="<?= esc_attr($c['fields']) ?>"></label>
        <label>Selected forms<textarea name="forms" rows="4" placeholder="All forms"><?= esc_textarea($c['forms']) ?></textarea></label>
        <p>Leave blank for all forms. Enter one form ID per line, optionally followed by field names, e.g. <code>42:subject,message</code>.</p>
    </section>
    <section class="pg-panel">
        <h2>Retention and estimates</h2>
        <label>Audit retention (days)<input type="number" required min="1" max="3650" name="days" value="<?= (int)$c['days'] ?>"></label>
        <p>Daily cleanup removes expired audits and reviews. Flamingo manages original messages separately.</p>
        <label>Handling time (seconds)<input type="number" required min="0" max="3650" name="seconds" value="<?= (int)$c['seconds'] ?>"></label>
        <p>Estimated time spent handling each spam message. Used to calculate minutes saved.</p>
    </section>
</div>
<button class="button button-primary">Save settings</button>
</form>
</div>
