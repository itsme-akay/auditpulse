<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class AuditPulse_Cron {

    public static function register(): void {
        add_action( 'auditpulse_weekly_report', [ __CLASS__, 'run_weekly_report' ] );
        add_action( 'auditpulse_prune_logs',    [ __CLASS__, 'run_prune_logs' ] );

        if ( ! wp_next_scheduled('auditpulse_weekly_report') ) {
            // Schedule every Monday 8am site time
            $next_monday = strtotime('next monday 08:00:00');
            wp_schedule_event( $next_monday, 'weekly', 'auditpulse_weekly_report' );
        }
        if ( ! wp_next_scheduled('auditpulse_prune_logs') ) {
            wp_schedule_event( time(), 'daily', 'auditpulse_prune_logs' );
        }
    }

    public static function unregister(): void {
        wp_clear_scheduled_hook('auditpulse_weekly_report');
        wp_clear_scheduled_hook('auditpulse_prune_logs');
    }

    public static function run_weekly_report(): void {
        $enabled = get_option('auditpulse_report_enabled', '1');
        if ( $enabled !== '1' ) return;
        AuditPulse_Reports::send_weekly_report();
    }

    public static function run_prune_logs(): void {
        $days = (int) get_option('auditpulse_log_retention_days', 90);
        if ( $days > 0 ) {
            AuditPulse_DB::prune_old_logs( $days );
        }
    }
}
