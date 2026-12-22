=== PitchGuard ===
Requires PHP: 7.4
Stable tag: 0.1.0

PitchGuard scores English and Dutch commercial pitches in Contact Form 7.
All scoring is local. Flamingo holds original messages.

== Local setup ==
Activate Contact Form 7 and Flamingo, then PitchGuard. Open PitchGuard in
WordPress admin. Check subject and message names in Settings. Defaults are
your-subject,your-message. Leave the form list blank for all forms, or list
one numeric ID per line. For custom names enter e.g. 42:onderwerp,bericht.

Monitor is the default. CF7 and Flamingo still run normally. PitchGuard adds
one database job per stored submission, without storing a second copy of the
message. With no stored message or excluded fields it scores in memory.
Disabled skips new evaluations. Existing queued work continues.

WP-Cron schedules pitchguard_work every minute. It needs site traffic or
a system scheduler running wp cron event run --due-now. Workers pick up
50 jobs at a time for up to 15 seconds, lease jobs for two minutes and retry
failures up to five total attempts. Check the overview and retry failed jobs
after fixing storage. To run one worker from Local Site Shell:
wp cron event run pitchguard_work

Active mode scores synchronously because CF7 needs a decision before mail.
It attempts a native Flamingo save first and checks stored mapped fields.
Existing spam decisions stand. Validate site-specific hooks, protected fields,
file uploads, Turnstile and mail delivery on staging before enabling it.
Flamingo does not preserve uploaded files for recovery.

== Review ==
Use Audit to inspect the Flamingo original and record a review. Restore a
false positive in Flamingo, manually notify the authorised recipient, then
record delivery or failure in PitchGuard. PitchGuard never resends mail.
Do not put personal details in notes or custom rules.

Baseline reads up to 50 authorised records per batch from the last 90 days,
using default field names. Dates in the audit refer to evaluation time in UTC.
Simulations are excluded from live metrics. The CSV includes all live aggregate
statistics regardless of the current dashboard filters.

Daily cleanup removes expired audit records and reviews (default 90 days).
Deleting a Flamingo post permanently removes linked audit history. Uninstall
preserves tables and settings unless PITCHGUARD_DELETE_DATA is true in wp-config.php.
Flamingo manages its own message retention.

== Tests ==
Run from this directory in Local Site Shell with PitchGuard active:
php tests/unit/run.php
wp eval-file tests/integration/run.php

Use a disposable local site with CF7, Flamingo and no persistent object cache.
The integration suite uses temporary audit tables, synthetic messages and
request-local option overrides. It requires permission to create temporary tables.
