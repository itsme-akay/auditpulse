<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class AuditPulse_Health {

    // Returns full health report: score (0-100) + issues array
    public static function get_report(): array {
        $issues = [];
        $deduct = 0;

        // ── Security checks ──────────────────────────────────────────

        // Admin username exists
        if ( get_user_by( 'login', 'admin' ) ) {
            $issues[] = [
                'id'       => 'admin_username',
                'category' => 'security',
                'severity' => 'critical',
                'title'    => 'Username "admin" still active',
                'why'      => 'This is the first username attackers try in brute-force attacks. Keeping it makes your site a much easier target.',
                'fix'      => 'Go to Users → edit that account → change the username (create a new admin, delete the old one).',
                'points'   => 20,
            ];
            $deduct += 20;
        }

        // Brute-force: failed logins in last 24 h
        $failed_24h = self::count_logs_where( "action = 'login_failed' AND created_at >= NOW() - INTERVAL 24 HOUR" );
        if ( $failed_24h >= 20 ) {
            $issues[] = [
                'id'       => 'brute_force_critical',
                'category' => 'security',
                'severity' => 'critical',
                'title'    => $failed_24h . ' failed logins in the last 24 hours',
                'why'      => 'This pattern strongly suggests an automated brute-force attack in progress right now.',
                'fix'      => 'Install a login-limiting plugin (e.g. Limit Login Attempts Reloaded), or block the attacking IP in AuditPulse → IP Rules.',
                'points'   => 20,
            ];
            $deduct += 20;
        } elseif ( $failed_24h >= 5 ) {
            $issues[] = [
                'id'       => 'brute_force_high',
                'category' => 'security',
                'severity' => 'high',
                'title'    => $failed_24h . ' failed logins in the last 24 hours',
                'why'      => 'An unusually high number of failed login attempts — could be a targeted attack starting.',
                'fix'      => 'Check AuditPulse → Activity Log, filter by "login_failed", and block suspicious IPs in IP Rules.',
                'points'   => 10,
            ];
            $deduct += 10;
        }

        // SSL not active
        if ( ! is_ssl() && strpos( home_url(), 'https://' ) === false ) {
            $issues[] = [
                'id'       => 'no_ssl',
                'category' => 'security',
                'severity' => 'high',
                'title'    => 'Site is not running on HTTPS',
                'why'      => 'Without SSL, passwords and data travel unencrypted. Google also ranks HTTPS sites higher.',
                'fix'      => 'Enable SSL from your hosting panel (most hosts offer free Let\'s Encrypt SSL), then update Site URL in Settings → General.',
                'points'   => 12,
            ];
            $deduct += 12;
        }

        // Multiple admins (>3)
        $admin_count = count( get_users( [ 'role' => 'administrator', 'fields' => 'ID' ] ) );
        if ( $admin_count > 3 ) {
            $issues[] = [
                'id'       => 'too_many_admins',
                'category' => 'security',
                'severity' => 'medium',
                'title'    => $admin_count . ' administrator accounts on this site',
                'why'      => 'Each admin account is an entry point. The more admins, the wider the attack surface — especially if any have weak passwords.',
                'fix'      => 'Go to Users and downgrade accounts that don\'t need full admin access to Editor or Author.',
                'points'   => 8,
            ];
            $deduct += 8;
        }

        // Recent admin role escalation
        $role_changes_7d = self::count_logs_where( "action = 'user_role_changed' AND created_at >= NOW() - INTERVAL 7 DAY" );
        if ( $role_changes_7d >= 3 ) {
            $issues[] = [
                'id'       => 'role_changes',
                'category' => 'security',
                'severity' => 'high',
                'title'    => $role_changes_7d . ' user role changes in the last 7 days',
                'why'      => 'Frequent role changes — especially to Administrator — can indicate a compromised account escalating privileges.',
                'fix'      => 'Review AuditPulse → Activity Log → filter by "user_role_changed" to verify each change was intentional.',
                'points'   => 8,
            ];
            $deduct += 8;
        }

        // ── Site Health checks ───────────────────────────────────────

        // WordPress outdated
        $core_updates = get_core_updates();
        if ( ! empty( $core_updates ) && isset( $core_updates[0]->response ) && $core_updates[0]->response === 'upgrade' ) {
            $new_ver = $core_updates[0]->version ?? '';
            $issues[] = [
                'id'       => 'wp_outdated',
                'category' => 'health',
                'severity' => 'high',
                'title'    => 'WordPress update available' . ( $new_ver ? ' (v' . $new_ver . ')' : '' ),
                'why'      => 'Outdated WordPress versions contain known security vulnerabilities that attackers actively scan for.',
                'fix'      => 'Go to Dashboard → Updates and update WordPress to the latest version. Always back up first.',
                'points'   => 10,
            ];
            $deduct += 10;
        }

        // PHP version old
        $php_ver = PHP_VERSION;
        if ( version_compare( $php_ver, '8.0', '<' ) ) {
            $issues[] = [
                'id'       => 'php_old',
                'category' => 'health',
                'severity' => version_compare( $php_ver, '7.4', '<' ) ? 'critical' : 'medium',
                'title'    => 'PHP ' . $php_ver . ' is outdated',
                'why'      => 'PHP versions below 8.0 no longer receive security patches. This leaves your server exposed to known exploits.',
                'fix'      => 'Ask your hosting provider to upgrade to PHP 8.1 or 8.2. Most hosts offer a one-click PHP version switch.',
                'points'   => version_compare( $php_ver, '7.4', '<' ) ? 15 : 8,
            ];
            $deduct += version_compare( $php_ver, '7.4', '<' ) ? 15 : 8;
        }

        // Debug mode on
        if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
            $issues[] = [
                'id'       => 'debug_on',
                'category' => 'health',
                'severity' => 'medium',
                'title'    => 'WP_DEBUG is enabled',
                'why'      => 'Debug mode can expose file paths, database queries, and error details to the public — valuable information for attackers.',
                'fix'      => 'In your wp-config.php, change WP_DEBUG to false on production sites.',
                'points'   => 6,
            ];
            $deduct += 6;
        }

        // Plugins with updates
        $plugin_updates = get_site_transient( 'update_plugins' );
        $outdated_count = ! empty( $plugin_updates->response ) ? count( $plugin_updates->response ) : 0;
        if ( $outdated_count >= 3 ) {
            $issues[] = [
                'id'       => 'plugins_outdated',
                'category' => 'health',
                'severity' => 'medium',
                'title'    => $outdated_count . ' plugins have updates available',
                'why'      => 'Outdated plugins are the #1 cause of WordPress hacks. Each unpatched plugin is a potential entry point.',
                'fix'      => 'Go to Dashboard → Updates and update all plugins. Test on staging first if possible.',
                'points'   => 8,
            ];
            $deduct += 8;
        } elseif ( $outdated_count > 0 ) {
            $issues[] = [
                'id'       => 'plugins_outdated_few',
                'category' => 'health',
                'severity' => 'low',
                'title'    => $outdated_count . ' plugin' . ( $outdated_count > 1 ? 's have' : ' has' ) . ' an update available',
                'why'      => 'Plugin updates often include security patches.',
                'fix'      => 'Go to Dashboard → Updates to apply available plugin updates.',
                'points'   => 4,
            ];
            $deduct += 4;
        }

        // No backup plugin
        $backup_plugins = [
            'updraftplus/updraftplus.php',
            'backwpup/backwpup.php',
            'all-in-one-wp-migration/all-in-one-wp-migration.php',
            'duplicator/duplicator.php',
            'wp-staging/wp-staging.php',
            'backupbuddy/backupbuddy.php',
        ];
        $has_backup = false;
        foreach ( $backup_plugins as $slug ) {
            if ( is_plugin_active( $slug ) ) { $has_backup = true; break; }
        }
        if ( ! $has_backup ) {
            $issues[] = [
                'id'       => 'no_backup',
                'category' => 'maintenance',
                'severity' => 'high',
                'title'    => 'No backup plugin detected',
                'why'      => 'Without regular backups, a hack, crash, or bad update can mean permanent data loss. There is no safety net.',
                'fix'      => 'Install UpdraftPlus (free) — go to Plugins → Add New → search "UpdraftPlus" → activate → schedule daily backups.',
                'points'   => 10,
            ];
            $deduct += 10;
        }

        // ── Activity Anomalies ───────────────────────────────────────

        // Bulk deletions in last 24h
        $bulk_deleted_24h = self::count_logs_where( "action LIKE 'bulk_%deleted%' AND created_at >= NOW() - INTERVAL 24 HOUR" );
        if ( $bulk_deleted_24h >= 2 ) {
            $issues[] = [
                'id'       => 'bulk_deletions',
                'category' => 'anomaly',
                'severity' => 'high',
                'title'    => 'Bulk content deletions detected in the last 24 hours',
                'why'      => 'Multiple bulk deletions in a short window can indicate a compromised account wiping site content.',
                'fix'      => 'Check AuditPulse → Activity Log → filter by "bulk" to review who deleted what. If not you — change all admin passwords immediately.',
                'points'   => 12,
            ];
            $deduct += 12;
        }

        // Plugin deleted recently
        $plugin_deleted_7d = self::count_logs_where( "action = 'plugin_deleted' AND created_at >= NOW() - INTERVAL 7 DAY" );
        if ( $plugin_deleted_7d >= 2 ) {
            $issues[] = [
                'id'       => 'plugins_deleted',
                'category' => 'anomaly',
                'severity' => 'medium',
                'title'    => $plugin_deleted_7d . ' plugins deleted in the last 7 days',
                'why'      => 'Deleting security or backup plugins is a common step an attacker takes after gaining access.',
                'fix'      => 'Review AuditPulse → Activity Log to confirm these deletions were intentional.',
                'points'   => 6,
            ];
            $deduct += 6;
        }

        // Log table getting large
        $log_count = AuditPulse_DB::count_logs( [] );
        if ( $log_count > 50000 ) {
            $issues[] = [
                'id'       => 'log_table_large',
                'category' => 'maintenance',
                'severity' => 'low',
                'title'    => number_format( $log_count ) . ' log entries in database',
                'why'      => 'Very large log tables slow down queries and increase database size over time.',
                'fix'      => 'Go to AuditPulse → Settings and reduce Log Retention to 30 or 60 days. The cleanup runs automatically overnight.',
                'points'   => 4,
            ];
            $deduct += 4;
        }

        $score = max( 0, 100 - $deduct );

        return [
            'score'  => $score,
            'issues' => $issues,
            'grade'  => self::grade( $score ),
        ];
    }

    public static function grade( int $score ): array {
        if ( $score >= 80 ) return [ 'label' => 'Healthy',          'color' => '#16a34a', 'bg' => '#f0fdf4', 'border' => '#bbf7d0' ];
        if ( $score >= 60 ) return [ 'label' => 'Needs Attention',  'color' => '#d97706', 'bg' => '#fffbeb', 'border' => '#fde68a' ];
        if ( $score >= 40 ) return [ 'label' => 'At Risk',          'color' => '#ea580c', 'bg' => '#fff7ed', 'border' => '#fed7aa' ];
        return                     [ 'label' => 'Critical',         'color' => '#dc2626', 'bg' => '#fff1f2', 'border' => '#fecaca' ];
    }

    private static function count_logs_where( string $where ): int {
        global $wpdb;
        $table = AuditPulse_DB::table( 'logs' );
        return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table} WHERE {$where}" ); // phpcs:ignore
    }

    public static function severity_order( string $s ): int {
        return [ 'critical' => 0, 'high' => 1, 'medium' => 2, 'low' => 3 ][ $s ] ?? 4;
    }
}
