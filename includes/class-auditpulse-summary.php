<?php
// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
if ( ! defined( 'ABSPATH' ) ) exit;

class AuditPulse_Summary {

    /**
     * Generate a plain-English weekly summary array.
     * $days = how many days back to look (default 7)
     */
    public static function generate( int $days = 7 ): array {
        global $wpdb;
        $table    = AuditPulse_DB::table( 'logs' );
        $date_from = gmdate( 'Y-m-d', strtotime( "-{$days} days" ) );
        $date_to   = gmdate( 'Y-m-d' );

        $args = [ 'date_from' => $date_from, 'date_to' => $date_to ];

        // ── Totals ──
        $total_events   = AuditPulse_DB::count_logs( $args );
        $critical_count = AuditPulse_DB::count_logs( array_merge( $args, [ 'severity' => 'critical' ] ) );
        $high_count     = AuditPulse_DB::count_logs( array_merge( $args, [ 'severity' => 'high' ] ) );

        // ── Authentication ──
        $logins_ok  = AuditPulse_DB::count_logs( array_merge( $args, [ 'event_type' => 'auth', 'severity' => 'low' ] ) );
        $logins_fail= AuditPulse_DB::count_logs( array_merge( $args, [ 'event_type' => 'auth', 'severity' => 'medium' ] ) );

        // Top failed login IPs
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
        $top_fail_ips = $wpdb->get_results( $wpdb->prepare(
            "SELECT ip_address, COUNT(*) as attempts FROM {$table}
             WHERE event_type = 'auth' AND severity = 'medium'
             AND created_at >= %s
             GROUP BY ip_address ORDER BY attempts DESC LIMIT 3",
            $date_from . ' 00:00:00'
        ) ) ?: [];

        // ── Content ──
        $content_total     = AuditPulse_DB::count_logs( array_merge( $args, [ 'event_type' => 'content' ] ) );
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
        $posts_published   = (int) $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(*) FROM {$table} WHERE event_type='content' AND action='published' AND created_at >= %s",
            $date_from . ' 00:00:00'
        ) );
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
        $posts_deleted     = (int) $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(*) FROM {$table} WHERE event_type='content' AND action='permanently_deleted' AND created_at >= %s",
            $date_from . ' 00:00:00'
        ) );

        // ── Plugins ──
        $plugin_events = AuditPulse_DB::count_logs( array_merge( $args, [ 'event_type' => 'plugin' ] ) );
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
        $plugins_deleted = (int) $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(*) FROM {$table} WHERE event_type='plugin' AND action='deleted' AND created_at >= %s",
            $date_from . ' 00:00:00'
        ) );

        // ── Users ──
        $user_events    = AuditPulse_DB::count_logs( array_merge( $args, [ 'event_type' => 'user' ] ) );
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
        $new_users      = (int) $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(*) FROM {$table} WHERE event_type='user' AND action='user_created' AND created_at >= %s",
            $date_from . ' 00:00:00'
        ) );
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
        $role_changes   = (int) $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(*) FROM {$table} WHERE event_type='user' AND action='role_changed' AND created_at >= %s",
            $date_from . ' 00:00:00'
        ) );

        // ── Settings ──
        $settings_changes = AuditPulse_DB::count_logs( array_merge( $args, [ 'event_type' => 'setting' ] ) );

        // ── WooCommerce ──
        $woo_orders  = AuditPulse_DB::count_logs( array_merge( $args, [ 'event_type' => 'woocommerce' ] ) );
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
        $woo_refunds = (int) $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(*) FROM {$table} WHERE event_type='woocommerce' AND action='order_refunded' AND created_at >= %s",
            $date_from . ' 00:00:00'
        ) );

        // ── Top 5 critical events ──
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
        $top_critical = $wpdb->get_results( $wpdb->prepare(
            "SELECT message, created_at, user_name FROM {$table}
             WHERE severity IN ('critical','high') AND created_at >= %s
             ORDER BY created_at DESC LIMIT 5",
            $date_from . ' 00:00:00'
        ) ) ?: [];

        // ── Risk level ──
        $risk = 'Low';
        if ( $critical_count > 0 || $logins_fail > 10 ) $risk = 'High';
        elseif ( $high_count > 5 || $logins_fail > 3 )  $risk = 'Medium';

        return [
            'site_name'       => get_bloginfo('name'),
            'site_url'        => home_url(),
            'period_days'     => $days,
            'date_from'       => gmdate( 'd M Y', strtotime( $date_from ) ),
            'date_to'         => gmdate( 'd M Y', strtotime( $date_to ) ),
            'total_events'    => $total_events,
            'critical_count'  => $critical_count,
            'high_count'      => $high_count,
            'risk_level'      => $risk,
            'auth' => [
                'logins_ok'    => $logins_ok,
                'logins_fail'  => $logins_fail,
                'top_fail_ips' => $top_fail_ips,
            ],
            'content' => [
                'total'     => $content_total,
                'published' => $posts_published,
                'deleted'   => $posts_deleted,
            ],
            'plugins' => [
                'total'   => $plugin_events,
                'deleted' => $plugins_deleted,
            ],
            'users' => [
                'total'       => $user_events,
                'new_users'   => $new_users,
                'role_changes'=> $role_changes,
            ],
            'settings'        => $settings_changes,
            'woocommerce' => [
                'total'   => $woo_orders,
                'refunds' => $woo_refunds,
            ],
            'top_critical'    => $top_critical,
        ];
    }

    /** Plain-English narrative from summary data */
    public static function to_plain_text( array $s ): string {
        $lines = [];
        $lines[] = "AuditPulse Weekly Summary — {$s['site_name']}";
        $lines[] = "Period: {$s['date_from']} – {$s['date_to']} ({$s['period_days']} days)";
        $lines[] = "Site: {$s['site_url']}";
        $lines[] = str_repeat( '─', 50 );

        $lines[] = "\nOVERVIEW";
        $lines[] = "• Total events recorded: {$s['total_events']}";
        $lines[] = "• Critical events: {$s['critical_count']}";
        $lines[] = "• High severity events: {$s['high_count']}";
        $lines[] = "• Overall risk level: {$s['risk_level']}";

        $lines[] = "\nAUTHENTICATION";
        $lines[] = "• Successful logins: {$s['auth']['logins_ok']}";
        $lines[] = "• Failed login attempts: {$s['auth']['logins_fail']}";
        if ( ! empty( $s['auth']['top_fail_ips'] ) ) {
            $lines[] = "• Top suspicious IPs:";
            foreach ( $s['auth']['top_fail_ips'] as $ip ) {
                $lines[] = "   – {$ip->ip_address} ({$ip->attempts} attempts)";
            }
        }

        $lines[] = "\nCONTENT ACTIVITY";
        $lines[] = "• Total content events: {$s['content']['total']}";
        $lines[] = "• Posts/pages published: {$s['content']['published']}";
        $lines[] = "• Posts/pages permanently deleted: {$s['content']['deleted']}";

        $lines[] = "\nPLUGINS & THEMES";
        $lines[] = "• Total plugin/theme events: {$s['plugins']['total']}";
        if ( $s['plugins']['deleted'] > 0 ) {
            $lines[] = "• Plugins deleted: {$s['plugins']['deleted']}";
        }

        $lines[] = "\nUSER MANAGEMENT";
        $lines[] = "• Total user events: {$s['users']['total']}";
        $lines[] = "• New accounts created: {$s['users']['new_users']}";
        $lines[] = "• Role changes: {$s['users']['role_changes']}";

        $lines[] = "\nSETTINGS CHANGES";
        $lines[] = "• Settings modified: {$s['settings']}";

        if ( $s['woocommerce']['total'] > 0 ) {
            $lines[] = "\nWOOCOMMERCE";
            $lines[] = "• Order events: {$s['woocommerce']['total']}";
            if ( $s['woocommerce']['refunds'] > 0 ) {
                $lines[] = "• Refunds issued: {$s['woocommerce']['refunds']}";
            }
        }

        if ( ! empty( $s['top_critical'] ) ) {
            $lines[] = "\nTOP CRITICAL EVENTS";
            foreach ( $s['top_critical'] as $event ) {
                $lines[] = "• [{$event->created_at}] {$event->message}";
            }
        }

        $lines[] = "\n" . str_repeat( '─', 50 );
        $lines[] = "Generated by AuditPulse — crestvox.com";

        return implode( "\n", $lines );
    }
}
