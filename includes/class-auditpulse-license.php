<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class AuditPulse_License {

    // AJAX: save user email for update notifications
    public static function handle_access_request(): void {
        check_ajax_referer( 'auditpulse_access_nonce', 'nonce' );

        $full_name = sanitize_text_field( wp_unslash( $_POST['full_name'] ?? '' ) );
        $email     = sanitize_email( wp_unslash( $_POST['email'] ?? '' ) );

        if ( empty( $full_name ) || empty( $email ) || ! is_email( $email ) ) {
            wp_send_json_error( [ 'message' => __( 'Please enter a valid name and email address.', 'auditpulse-activity-log-site-monitor' ) ] );
        }

        // Save locally so we know this site registered
        update_option( 'auditpulse_user_name',  $full_name );
        update_option( 'auditpulse_user_email', $email );

        // Notify admin
        self::notify_admin( $full_name, $email );

        wp_send_json_success( [
            'message' => sprintf(
                /* translators: %s: email address */
                __( "You're registered! We'll notify %s when new features launch.", 'auditpulse-activity-log-site-monitor' ),
                esc_html( $email )
            ),
        ] );
    }

    private static function notify_admin( string $full_name, string $email ): void {
        $subject = 'AuditPulse — New User Registration';
        $body    = sprintf(
            "New AuditPulse user registered:\n\nName: %s\nEmail: %s\nSite: %s\nDate: %s",
            $full_name,
            $email,
            home_url(),
            current_time( 'mysql' )
        );
        wp_mail( AUDITPULSE_ADMIN_EMAIL, $subject, $body );
    }
}
