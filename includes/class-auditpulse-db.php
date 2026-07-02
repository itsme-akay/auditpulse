<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class AuditPulse_DB {

    public static function table( string $name ): string {
        global $wpdb;
        return $wpdb->prefix . 'auditpulse_' . $name;
    }

    /** Check whether the plugin's log table exists. Uses cached result to avoid repeated DB calls. */
    private static function table_exists(): bool {
        static $exists = null;
        if ( $exists !== null ) return $exists;

        global $wpdb;
        $table = self::table( 'logs' );
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
        $exists = (bool) $wpdb->get_var( "SHOW TABLES LIKE '{$table}'" );

        // If table missing, recreate it automatically (handles edge cases after migration/restore)
        if ( ! $exists ) {
            require_once ABSPATH . 'wp-admin/includes/upgrade.php';
            AuditPulse_Activator::create_tables_public();
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
            $exists = (bool) $wpdb->get_var( "SHOW TABLES LIKE '{$table}'" );
        }

        return $exists;
    }

    public static function insert_log( array $data ): int|false {
        if ( ! self::table_exists() ) return false;
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
        $result = $wpdb->insert(
            self::table( 'logs' ),
            [
                'event_id'    => $data['event_id'],
                'event_type'  => $data['event_type'],
                'severity'    => $data['severity'],
                'user_id'     => $data['user_id']     ?? 0,
                'user_name'   => $data['user_name']   ?? '',
                'user_role'   => $data['user_role']   ?? '',
                'object_type' => $data['object_type'] ?? '',
                'object_id'   => $data['object_id']   ?? 0,
                'object_name' => $data['object_name'] ?? '',
                'action'      => $data['action']      ?? '',
                'message'     => $data['message'],
                'meta_data'   => isset( $data['meta_data'] ) ? wp_json_encode( $data['meta_data'] ) : null,
                'ip_address'  => $data['ip_address']  ?? '',
                'user_agent'  => $data['user_agent']  ?? '',
                'site_id'     => get_current_blog_id(),
                'created_at'  => current_time( 'mysql' ),
            ],
            [ '%d','%s','%s','%d','%s','%s','%s','%d','%s','%s','%s','%s','%s','%s','%d','%s' ]
        );
        return $result ? (int) $wpdb->insert_id : false;
    }

    public static function insert_meta( int $log_id, string $key, mixed $value ): bool {
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
        return (bool) $wpdb->insert(
            self::table( 'meta' ),
            [
                'log_id'     => $log_id,
                'meta_key'   => $key, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- custom table, not postmeta/usermeta
                'meta_value' => is_array( $value ) ? wp_json_encode( $value ) : (string) $value, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- custom table, not postmeta/usermeta
            ],
            [ '%d', '%s', '%s' ]
        );
    }

    public static function get_logs( array $args = [] ): array {
        global $wpdb;
        $table  = self::table( 'logs' );
        $where  = self::build_where( $args );
        $limit  = isset( $args['limit'] )  ? absint( $args['limit'] )  : 20;
        $offset = isset( $args['offset'] ) ? absint( $args['offset'] ) : 0;
        $values = array_merge( $where['values'], [ $limit, $offset ] );

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
        return $wpdb->get_results(
            $wpdb->prepare( "SELECT * FROM {$table} {$where['clause']} ORDER BY created_at DESC LIMIT %d OFFSET %d", ...$values ) // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber
        ) ?: [];
    }

    public static function count_logs( array $args = [] ): int {
        global $wpdb;
        $table = self::table( 'logs' );
        $where = self::build_where( $args );

        if ( empty( $where['values'] ) ) {
            // No user-supplied values — safe to query directly without prepare
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
            return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table} {$where['clause']}" );
        }

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
        return (int) $wpdb->get_var(
            $wpdb->prepare( "SELECT COUNT(*) FROM {$table} {$where['clause']}", ...$where['values'] ) // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
        );
    }

    public static function get_log( int $id ): object|null {
        global $wpdb;
        $table = self::table( 'logs' );
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
        return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $id ) );
    }

    /** Last N edits to the same object (for edit history timeline) */
    public static function get_object_history( int $object_id, string $object_type, int $limit = 6, int $exclude_id = 0 ): array {
        global $wpdb;
        $table = self::table( 'logs' );
        return $wpdb->get_results( $wpdb->prepare( "SELECT id, action, message, user_name, severity, created_at FROM {$table} WHERE object_id = %d AND object_type = %s AND id != %d ORDER BY created_at DESC LIMIT %d", $object_id, $object_type, $exclude_id, $limit ) // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $table is a fixed internal table name, not user input
        ) ?: [];
    }

    /** Events by same user in last N minutes */
    public static function get_user_session( int $user_id, int $minutes = 60, int $limit = 6, int $exclude_id = 0 ): array {
        global $wpdb;
        $table = self::table( 'logs' );
        return $wpdb->get_results( $wpdb->prepare( "SELECT id, event_type, action, object_name, severity, created_at FROM {$table} WHERE user_id = %d AND id != %d AND created_at >= DATE_SUB(NOW(), INTERVAL %d MINUTE) ORDER BY created_at DESC LIMIT %d", $user_id, $exclude_id, $minutes, $limit ) // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $table is a fixed internal table name, not user input
        ) ?: [];
    }

    public static function get_meta( int $log_id, string $key = '' ): array {
        global $wpdb;
        $table = self::table( 'meta' );
        if ( $key ) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
            return $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE log_id = %d AND meta_key = %s", $log_id, $key ) ) ?: [];
        }
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
        return $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE log_id = %d", $log_id ) ) ?: [];
    }

    public static function prune_old_logs( int $days ): int {
        global $wpdb;
        $table = self::table( 'logs' );
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
        $wpdb->query( $wpdb->prepare( "DELETE FROM {$table} WHERE created_at < DATE_SUB(NOW(), INTERVAL %d DAY)", $days ) );
        return (int) $wpdb->rows_affected;
    }

    private static function build_where( array $args ): array {
        global $wpdb;
        $conditions = [ '1=1' ];
        $values     = [];

        if ( ! empty( $args['user_id'] ) ) {
            $conditions[] = 'user_id = %d';
            $values[]     = absint( $args['user_id'] );
        }
        if ( ! empty( $args['event_type'] ) ) {
            $conditions[] = 'event_type = %s';
            $values[]     = sanitize_text_field( $args['event_type'] );
        }
        if ( ! empty( $args['severity'] ) ) {
            $conditions[] = 'severity = %s';
            $values[]     = sanitize_text_field( $args['severity'] );
        }
        if ( ! empty( $args['date_from'] ) ) {
            $conditions[] = 'created_at >= %s';
            $values[]     = sanitize_text_field( $args['date_from'] ) . ' 00:00:00';
        }
        if ( ! empty( $args['date_to'] ) ) {
            $conditions[] = 'created_at <= %s';
            $values[]     = sanitize_text_field( $args['date_to'] ) . ' 23:59:59';
        }
        if ( ! empty( $args['action_filter'] ) ) {
            $conditions[] = 'action = %s';
            $values[]     = sanitize_text_field( $args['action_filter'] );
        }
        if ( ! empty( $args['search'] ) ) {
            $conditions[] = '(message LIKE %s OR user_name LIKE %s OR object_name LIKE %s)';
            $like         = '%' . $wpdb->esc_like( sanitize_text_field( $args['search'] ) ) . '%';  // phpcs:ignore
            $values[]     = $like;
            $values[]     = $like;
            $values[]     = $like;
        }

        return [
            'clause' => 'WHERE ' . implode( ' AND ', $conditions ),
            'values' => $values,
        ];
    }
}
