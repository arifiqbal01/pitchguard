<?php
namespace PitchGuard;
defined('ABSPATH') || exit;
?>
<aside class="pg-guide" aria-labelledby="pg-guide-title">
    <h3 id="pg-guide-title">How to choose a keyword weight</h3>
    <p>Enter the phrase in <strong>Keyword</strong> and the number in <strong>Weight</strong>. PitchGuard flags a score of <strong><?= (int)$c['threshold'] ?> or more</strong> or any blacklist match.</p>
    <dl>
        <dt>100 · Blacklist</dt>
        <dd>Use only for unmistakable pitches like “Buy backlinks”. A match always flags the message, even with negative keywords.</dd>
        <dt>+1 to +99 · Add points</dt>
        <dd>Start small for sales signals. For example, “I came across your website” (+2) and “Our SEO services” (+3) add up to 5. Each category can add up to <?= (int)$c['cap'] ?> points.</dd>
        <dt>−1 to −10 · Subtract points</dt>
        <dd>Use a negative weight for signs of a genuine inquiry, such as “My child” (−1). <?php if ($c['context']): ?>Together, negative keywords can subtract up to <?= (int)$c['context'] ?> points per message.<?php else: ?>Score reductions are currently disabled in Settings.<?php endif; ?></dd>
        <dt>Allowlist</dt>
        <dd>PitchGuard has no automatic allowlist. Negative keywords lower the score without guaranteeing delivery. A weight of 0 adds no points.</dd>
    </dl>
    <p>Each rule counts once per message. <?php if ($c['mode']==='monitor'): ?>Monitor mode records flags without blocking delivery.<?php elseif ($c['mode']==='disabled'): ?>Filtering is currently disabled.<?php else: ?>Active mode can block flagged messages when Flamingo storage succeeds.<?php endif; ?> <a href="<?= esc_url(admin_url('admin.php?page=pitchguard&tab=tester')) ?>">Try a sample in Tester</a></p>
</aside>
