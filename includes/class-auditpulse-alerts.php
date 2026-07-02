<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Smart Alert Rules — fires emails when event patterns match.
 * Default rules ship free; users can add custom ones.
 */
class AuditPulse_Alerts {

    /** Default rules bundled with the plugin */
    private static function default_rules(): array {
        return [
            [
                'id'         => 'default_critical',
                'label'      => 'Any Critical Event',
                'event_type' => '',
                'severity'   => 'critical',
                'action'     => '',
                'enabled'    => true,
            ],
            [
                'id'         => 'default_failed_login',
                'label'      => 'Failed Login Attempt',
                'event_type' => 'auth',
                'severity'   => 'medium',
                'action'     => 'login_failed',
                'enabled'    => true,
            ],
            [
                'id'         => 'default_plugin_activated',
                'label'      => 'Plugin Activated/Deactivated',
                'event_type' => 'plugin',
                'severity'   => '',
                'action'     => '',
                'enabled'    => true,
            ],
            [
                'id'         => 'default_user_registered',
                'label'      => 'New User Registered',
                'event_type' => 'user',
                'severity'   => '',
                'action'     => 'user_registered',
                'enabled'    => false,
            ],
        ];
    }

    /** Get all rules (merged default + user-created) */
    public static function get_rules(): array {
        $saved = get_option( 'auditpulse_alert_rules', [] );
        if ( ! is_array( $saved ) ) $saved = [];

        $defaults = self::default_rules();
        // Merge: saved overrides defaults by id
        $merged = [];
        foreach ( $defaults as $rule ) {
            $override = array_filter( $saved, fn($r) => ($r['id'] ?? '') === $rule['id'] );
            $merged[] = $override ? array_merge( $rule, reset($override) ) : $rule;
        }
        // Append user-created rules that don't start with "default_"
        foreach ( $saved as $rule ) {
            if ( strpos( $rule['id'] ?? '', 'default_' ) !== 0 ) {
                $merged[] = $rule;
            }
        }
        return $merged;
    }

    /** Called by the Logger after every log insert */
    public static function check( array $log_data ): void {
        $rules = self::get_rules();
        $email = get_option( 'auditpulse_report_emails', '' ) ?: get_bloginfo( 'admin_email' );

        foreach ( $rules as $rule ) {
            if ( empty( $rule['enabled'] ) ) continue;
            if ( ! self::rule_matches( $rule, $log_data ) ) continue;
            self::send_alert( $rule, $log_data, $email );
            // Only send once per log (first matching rule wins)
            break;
        }
    }

    private static function rule_matches( array $rule, array $log ): bool {
        if ( ! empty( $rule['event_type'] ) && $rule['event_type'] !== ( $log['event_type'] ?? '' ) ) return false;
        if ( ! empty( $rule['severity']   ) && $rule['severity']   !== ( $log['severity']   ?? '' ) ) return false;
        if ( ! empty( $rule['action']     ) && $rule['action']     !== ( $log['action']     ?? '' ) ) return false;
        return true;
    }

    private static function send_alert( array $rule, array $log, string $to ): void {
        $site    = get_bloginfo( 'name' );
        $subject = sprintf( '[%s] AuditPulse Alert: %s', $site, $rule['label'] );
        $body    = sprintf(
            "AuditPulse detected an event matching the rule \"%s\" on %s.\n\n" .
            "Severity : %s\n" .
            "Type     : %s\n" .
            "Action   : %s\n" .
            "Message  : %s\n" .
            "User     : %s\n" .
            "IP       : %s\n" .
            "Time     : %s\n\n" .
            "View full log: %s",
            $rule['label'],
            $site,
            strtoupper( $log['severity']   ?? 'info' ),
            $log['event_type'] ?? '—',
            $log['action']     ?? '—',
            $log['message']    ?? '—',
            $log['user_name']  ?? 'Guest',
            $log['ip_address'] ?? '—',
            current_time( 'mysql' ),
            admin_url( 'admin.php?page=auditpulse' )
        );

        $headers = [ 'Content-Type: text/plain; charset=UTF-8' ];
        wp_mail( $to, $subject, $body, $headers );

        self::maybe_send_slack( $rule, $log, $site );
    }

    /** Send a Slack message via Incoming Webhook, if enabled and configured */
    private static function maybe_send_slack( array $rule, array $log, string $site ): void {
        if ( get_option( 'auditpulse_notif_slack_enabled', '0' ) !== '1' ) return;

        $webhook = get_option( 'auditpulse_notif_slack_url', '' );
        if ( empty( $webhook ) || ! wp_http_validate_url( $webhook ) ) return;

        self::post_to_slack( $webhook, sprintf(
            "*AuditPulse Alert — %s*\n*Site:* %s\n*Severity:* %s\n*Type:* %s\n*Message:* %s\n*User:* %s\n*IP:* %s",
            $rule['label'],
            $site,
            strtoupper( $log['severity'] ?? 'info' ),
            $log['event_type'] ?? '—',
            $log['message']    ?? '—',
            $log['user_name']  ?? 'Guest',
            $log['ip_address'] ?? '—'
        ) );
    }

    /** Post a plain text message to a Slack Incoming Webhook URL */
    public static function post_to_slack( string $webhook_url, string $text ): bool|WP_Error {
        $response = wp_remote_post( $webhook_url, [
            'timeout' => 10,
            'headers' => [ 'Content-Type' => 'application/json' ],
            'body'    => wp_json_encode( [ 'text' => $text ] ),
        ] );

        if ( is_wp_error( $response ) ) return $response;
        return wp_remote_retrieve_response_code( $response ) === 200;
    }

    /** AJAX: save rules */
    public static function ajax_save_rules(): void {
        check_ajax_referer( 'auditpulse_logs_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error();

        $raw   = wp_unslash( $_POST['rules'] ?? '[]' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized per-field below
        $rules = json_decode( $raw, true );
        if ( ! is_array( $rules ) ) wp_send_json_error( [ 'message' => 'Invalid rules.' ] );

        $clean = array_map( function( $r ) {
            return [
                'id'         => sanitize_key( $r['id']         ?? '' ),
                'label'      => sanitize_text_field( $r['label']      ?? '' ),
                'event_type' => sanitize_text_field( $r['event_type'] ?? '' ),
                'severity'   => sanitize_text_field( $r['severity']   ?? '' ),
                'action'     => sanitize_text_field( $r['action']     ?? '' ),
                'enabled'    => ! empty( $r['enabled'] ),
            ];
        }, $rules );

        update_option( 'auditpulse_alert_rules', $clean );
        wp_send_json_success( [ 'message' => 'Alert rules saved.' ] );
    }

    /** AJAX: get rules */
    public static function ajax_get_rules(): void {
        check_ajax_referer( 'auditpulse_logs_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error();
        wp_send_json_success( self::get_rules() );
    }
}
