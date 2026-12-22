<?php
defined('WP_UNINSTALL_PLUGIN') || exit;
wp_clear_scheduled_hook('pitchguard_work');
wp_clear_scheduled_hook('pitchguard_clean');
// Preserve decisions and immutable rule versions unless explicitly opted into removal.
if (!defined('PITCHGUARD_DELETE_DATA') || !PITCHGUARD_DELETE_DATA) return;
global $wpdb;
$wpdb->query("DROP TABLE IF EXISTS {$wpdb->prefix}pitchguard_audit_reviews, {$wpdb->prefix}pitchguard_audit");
delete_option('pitchguard');
foreach ($wpdb->get_col("SELECT option_name FROM {$wpdb->options} WHERE option_name REGEXP '^pitchguard_v[0-9]+$'") as $name) {
    delete_option($name);
}
