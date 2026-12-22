<?php
namespace PitchGuard;
defined('ABSPATH') || exit;

$languages = RuleGroups::languages($c);
$categories = RuleGroups::categories($c);
$lang = sanitize_key(wp_unslash($_GET['lang'] ?? ''));
$category = sanitize_text_field(wp_unslash($_GET['category'] ?? ''));
if (!isset($languages[$lang])) $lang = '';
if (!in_array($category,$categories,true)) $category = '';
$targetLang = $lang ?: 'en';
$targetCategory = $category ?: (in_array('Outreach',$categories,true) ? 'Outreach' : $categories[0]);
$keywords = array_filter($c['rules'],static function($rule) use ($lang,$category) {
    return (!$lang || $rule['lang']===$lang) && (!$category || $rule['category']===$category);
});
$base = admin_url('admin.php?page=pitchguard&tab=rules');
?>
<section class="pg-editor">
    <?php if (isset($_GET['saved'])) echo '<div class="notice notice-success inline"><p>Saved.</p></div>'; ?>
    <header class="pg-heading">
        <h2>Keywords <span class="pg-count" aria-live="polite"><b id="pg-visible"><?= count($keywords) ?></b> of <?= count($c['rules']) ?></span></h2>
        <div class="pg-actions">
            <a class="button" href="<?= esc_url($base) ?>">View all</a>
            <button type="button" class="button button-primary" id="pg-add" hidden>+ Add keyword</button>
        </div>
    </header>
    <form method="get" class="pg-filters">
        <input type="hidden" name="page" value="pitchguard">
        <input type="hidden" name="tab" value="rules">
        <label id="pg-search-label" hidden>Search keywords
            <input type="search" id="pg-search" placeholder="Search words or phrases">
        </label>
        <label>Language <?php RuleEditor::languages('lang',[''=>'All languages']+$languages,$lang); ?></label>
        <label>Category
            <select name="category">
                <option value="">All categories</option>
                <?php foreach ($categories as $name): ?>
                    <option value="<?= esc_attr($name) ?>" <?php selected($category,$name); ?>><?= esc_html($name) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <button class="button">Apply filters</button>
    </form>
    <?php require __DIR__."/keyword-guide.php"; ?>
    <div class="pg-tools">
        <details id="pg-new" <?= $lang && $category ? 'open' : '' ?>>
            <summary>Add keyword</summary>
            <?php RuleEditor::begin('keyword',$targetLang,$targetCategory,$c['version'],true); ?>
            <input type="hidden" name="id" value="new">
            <label>Language <?php RuleEditor::languages('lang',$languages,$targetLang); ?></label>
            <label>Category <?php Admin::selectbox('category',$categories,$targetCategory); ?></label>
            <label class="pg-phrase">New keyword<input type="text" name="phrase" required placeholder="Enter a word or phrase"></label>
            <label>Weight<input type="number" required min="-10" max="100" name="weight" value="2"></label>
            <label><input type="checkbox" name="enabled" checked> Enabled</label>
            <button class="button button-primary">Add keyword</button>
            </form>
        </details>
        <details>
            <summary>Add language or category</summary>
            <?php RuleEditor::begin('add_language',$targetLang,$targetCategory,$c['version']); ?>
            <label>Language name<input type="text" name="name" required placeholder="French"></label>
            <label>Code<input type="text" name="code" required placeholder="fr" size="8"></label>
            <?php Admin::endform('Add language'); ?>
            <?php RuleEditor::begin('add_category',$targetLang,$targetCategory,$c['version']); ?>
            <label>Category name<input type="text" name="name" required placeholder="Advertising"></label>
            <?php Admin::endform('Add category'); ?>
        </details>
    </div>
    <?php if ($lang && $c['language']!=='both' && $c['language']!==$lang): ?>
        <p>This language is excluded from scoring. Enable it in Settings.</p>
    <?php endif; ?>
    <div class="pg-grid pg-head" aria-hidden="true">
        <span>Keyword</span><span>Language</span><span>Category</span><span>Weight</span><span>Status</span><span></span>
    </div>
    <?php foreach ($keywords as $key=>$rule):
        $weight = (int)$rule['weight'];
        $enabled = $rule['enabled'];
    ?>
        <details class="pg-row">
            <summary class="pg-grid">
                <strong><?= esc_html($rule['phrase']) ?></strong>
                <span><?= esc_html($languages[$rule['lang']]) ?></span>
                <span><?= esc_html($rule['category']) ?></span>
                <span class="pg-weight <?= $weight===100?'pg-high':'' ?>"><?= $weight===100?'Blacklist':($weight>0?'+':'').$weight ?></span>
                <span class="<?= $enabled?'pg-on':'pg-off' ?>"><?= $enabled?'Enabled':'Disabled' ?></span>
                <span class="pg-edit">Edit</span>
            </summary>
            <?php RuleEditor::begin('keyword',$rule['lang'],$rule['category'],$c['version']); ?>
            <?php Admin::input('id',$key,'hidden'); ?>
            <label class="pg-phrase">Keyword<textarea rows="2" name="phrase" required><?= esc_textarea($rule['phrase']) ?></textarea></label>
            <label>Weight<input type="number" required min="-10" max="100" name="weight" value="<?= $weight ?>"></label>
            <label><input type="checkbox" name="enabled" <?php checked($enabled); ?>> Enabled</label>
            <button class="button button-primary">Save changes</button>
            </form>
        </details>
    <?php endforeach; ?>
    <p id="pg-empty" <?= $keywords?'hidden':'' ?>>No matching keywords. Try another search or <a href="<?= esc_url($base) ?>">view all keywords</a>.</p>
</section>
<details class="pg-reset">
    <summary>Restore default keywords</summary>
    <p>This replaces all custom keywords across all languages and categories.</p>
    <?php Admin::begin('reset'); Admin::endform('Restore default dictionary'); ?>
</details>
