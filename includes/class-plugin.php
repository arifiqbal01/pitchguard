<?php
namespace PitchGuard;
defined('ABSPATH') || exit;

final class Plugin {
    public static function boot($file) {
        register_activation_hook($file,[self::class,'activate']);
        register_deactivation_hook($file,[self::class,'deactivate']);
        Queue::register();
        RetentionService::register();
        ContactForm7::register();
        if (is_admin()) Admin::register();
    }

    public static function activate() {
        global $wpdb;
        require_once ABSPATH.'wp-admin/includes/upgrade.php';
        $t = AuditRepository::table();
        $charset = $wpdb->get_charset_collate();
        dbDelta("CREATE TABLE $t (
            id bigint unsigned NOT NULL AUTO_INCREMENT,
            ref varchar(36) NOT NULL,
            created datetime NOT NULL,
            form bigint unsigned NOT NULL,
            message bigint unsigned DEFAULT NULL,
            mode varchar(16) NOT NULL,
            previous tinyint NOT NULL,
            flagged tinyint NOT NULL,
            state varchar(12) DEFAULT 'done',
            version bigint unsigned DEFAULT 1,
            attempts int DEFAULT 0,
            available bigint DEFAULT 0,
            blocked tinyint DEFAULT 0,
            outcome varchar(40) DEFAULT 'pending',
            details longtext NOT NULL,
            review varchar(24) DEFAULT 'unreviewed',
            recovery varchar(24) DEFAULT 'none',
            PRIMARY KEY  (id),
            UNIQUE KEY ref (ref),
            KEY created (created),
            KEY form (form,created),
            KEY flagged (flagged),
            KEY queue (state,available,id),
            KEY message (message)
        ) $charset;");
        dbDelta("CREATE TABLE {$t}_reviews (
            id bigint unsigned NOT NULL AUTO_INCREMENT,
            audit bigint unsigned NOT NULL,
            reviewer bigint unsigned NOT NULL,
            created datetime NOT NULL,
            event varchar(48) NOT NULL,
            note text NOT NULL,
            PRIMARY KEY  (id),
            KEY audit (audit)
        ) $charset;");
        add_option('pitchguard',RuleRepository::config(),'','no');
        add_option("pitchguard_v".RuleRepository::config()["version"],RuleRepository::config(),"","no");
        if (!wp_next_scheduled("pitchguard_work")) wp_schedule_event(time()+60,"pitchguard_minute","pitchguard_work");
        if (!wp_next_scheduled('pitchguard_clean')) wp_schedule_event(time()+3600,'daily','pitchguard_clean');
    }

    public static function deactivate() {
        wp_clear_scheduled_hook('pitchguard_work');
        wp_clear_scheduled_hook('pitchguard_clean');
    }
}
