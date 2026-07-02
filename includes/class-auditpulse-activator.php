<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class AuditPulse_Activator {

    public static function activate(): void {
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        self::create_tables_public();
        flush_rewrite_rules();
    }

    public static function create_tables_public(): void {
        global $wpdb;
        $charset_collate = $wpdb->get_charset_collate();

        $logs_table = AuditPulse_DB::table( 'logs' );
        $meta_table = AuditPulse_DB::table( 'meta' );

        dbDelta( "CREATE TABLE {$logs_table} (
            id            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            event_id      INT NOT NULL,
            event_type    VARCHAR(50) NOT NULL,
            severity      ENUM('info','low','medium','high','critical') NOT NULL DEFAULT 'info',
            user_id       BIGINT UNSIGNED NOT NULL DEFAULT 0,
            user_name     VARCHAR(100) NOT NULL DEFAULT '',
            user_role     VARCHAR(50) NOT NULL DEFAULT '',
            object_type   VARCHAR(50) NOT NULL DEFAULT '',
            object_id     BIGINT UNSIGNED NOT NULL DEFAULT 0,
            object_name   VARCHAR(255) NOT NULL DEFAULT '',
            action        VARCHAR(100) NOT NULL DEFAULT '',
            message       TEXT NOT NULL,
            meta_data     LONGTEXT NULL,
            ip_address    VARCHAR(45) NOT NULL DEFAULT '',
            user_agent    VARCHAR(500) NOT NULL DEFAULT '',
            site_id       INT NOT NULL DEFAULT 1,
            created_at    DATETIME NOT NULL,
            PRIMARY KEY (id),
            KEY idx_user_id (user_id),
            KEY idx_event_type (event_type),
            KEY idx_severity (severity),
            KEY idx_created_at (created_at),
            KEY idx_site_created (site_id, created_at)
        ) {$charset_collate};" );

        dbDelta( "CREATE TABLE {$meta_table} (
            id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            log_id      BIGINT UNSIGNED NOT NULL,
            meta_key    VARCHAR(255) NOT NULL DEFAULT '',
            meta_value  LONGTEXT NULL,
            PRIMARY KEY (id),
            KEY idx_log_id (log_id),
            KEY idx_meta_key (meta_key)
        ) {$charset_collate};" );

        update_option( 'auditpulse_db_version', AUDITPULSE_VERSION );
    }
}
