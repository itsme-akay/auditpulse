<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class AuditPulse_Admin {

    public function __construct() {
        add_action( 'admin_menu',            [ $this, 'register_menu' ] );
        add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_assets' ] );
        add_action( 'wp_ajax_auditpulse_request_access', [ 'AuditPulse_License', 'handle_access_request' ] );
        add_action( 'wp_ajax_auditpulse_get_logs',             [ $this, 'ajax_get_logs' ] );
        add_action( 'wp_ajax_auditpulse_get_log',              [ $this, 'ajax_get_log' ] );
        add_action( 'wp_ajax_auditpulse_save_report_settings', [ $this, 'ajax_save_report_settings' ] );
        add_action( 'wp_ajax_auditpulse_send_test_report',     [ $this, 'ajax_send_test_report' ] );
        add_action( 'wp_ajax_auditpulse_export_csv',           [ $this, 'ajax_export_csv' ] );
        add_action( 'wp_ajax_auditpulse_get_alert_rules',       [ 'AuditPulse_Alerts', 'ajax_get_rules' ] );
        add_action( 'wp_ajax_auditpulse_save_alert_rules',     [ 'AuditPulse_Alerts', 'ajax_save_rules' ] );
        add_action( 'wp_ajax_auditpulse_create_alert_from_log', [ $this, 'ajax_create_alert_from_log' ] );
        add_action( 'wp_ajax_auditpulse_save_settings',         [ $this, 'ajax_save_settings' ] );
        add_action( 'wp_ajax_auditpulse_save_notifications',    [ $this, 'ajax_save_notifications' ] );
        add_action( 'wp_ajax_auditpulse_test_slack',            [ $this, 'ajax_test_slack' ] );
        add_action( 'wp_ajax_auditpulse_save_ip_rules',         [ $this, 'ajax_save_ip_rules' ] );
        add_action( 'wp_ajax_auditpulse_save_event_prefs',      [ $this, 'ajax_save_event_prefs' ] );
        add_action( 'wp_ajax_auditpulse_send_contact',           [ $this, 'ajax_send_contact' ] );
        add_action( 'wp_ajax_auditpulse_send_feedback',          [ $this, 'ajax_send_feedback' ] );
    }

    public function register_menu(): void {
        add_menu_page(
            __( 'AuditPulse Activity Log', 'auditpulse-activity-log-site-monitor' ),
            __( 'AuditPulse', 'auditpulse-activity-log-site-monitor' ),
            'manage_options',
            'auditpulse',
            [ $this, 'render_page' ],
            'data:image/svg+xml;base64,' . base64_encode( '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><path fill="black" d="M2 12h3.5l2.5-7.5 4 15 2.5-7.5H18M4 6.5a9.5 9.5 0 1 0 16-7"/></svg>' ),
            80
        );
        add_submenu_page( 'auditpulse', __( 'Activity Log', 'auditpulse-activity-log-site-monitor' ),    __( 'Activity Log', 'auditpulse-activity-log-site-monitor' ),  'manage_options', 'auditpulse',               [ $this, 'render_page' ] );
        add_submenu_page( 'auditpulse', __( 'Site Health', 'auditpulse-activity-log-site-monitor' ),    __( 'Site Health', 'auditpulse-activity-log-site-monitor' ),   'manage_options', 'auditpulse-health',        [ $this, 'render_health_page' ] );
        add_submenu_page( 'auditpulse', __( 'Reports', 'auditpulse-activity-log-site-monitor' ),         __( 'Reports', 'auditpulse-activity-log-site-monitor' ),       'manage_options', 'auditpulse-reports',       [ $this, 'render_reports_page' ] );
        add_submenu_page( 'auditpulse', __( 'Alert Rules', 'auditpulse-activity-log-site-monitor' ),     __( 'Alert Rules', 'auditpulse-activity-log-site-monitor' ),   'manage_options', 'auditpulse-alerts',        [ $this, 'render_alerts_page' ] );
        add_submenu_page( 'auditpulse', __( 'IP Rules', 'auditpulse-activity-log-site-monitor' ),        __( 'IP Rules', 'auditpulse-activity-log-site-monitor' ),      'manage_options', 'auditpulse-ip-rules',      [ $this, 'render_ip_rules_page' ] );
        add_submenu_page( 'auditpulse', __( 'Settings', 'auditpulse-activity-log-site-monitor' ),        __( 'Settings', 'auditpulse-activity-log-site-monitor' ),      'manage_options', 'auditpulse-settings',      [ $this, 'render_settings_page' ] );
        add_submenu_page( 'auditpulse', __( 'Notifications', 'auditpulse-activity-log-site-monitor' ),          __( 'Notifications', 'auditpulse-activity-log-site-monitor' ),       'manage_options', 'auditpulse-notifications', [ $this, 'render_notifications_page' ] );
        add_submenu_page( 'auditpulse', __( 'Enable / Disable Events', 'auditpulse-activity-log-site-monitor' ), __( 'Enable/Disable Events', 'auditpulse-activity-log-site-monitor' ), 'manage_options', 'auditpulse-events',        [ $this, 'render_events_page' ] );
        add_submenu_page( 'auditpulse', __( 'Help & Contact Us', 'auditpulse-activity-log-site-monitor' ),       __( 'Help & Contact', 'auditpulse-activity-log-site-monitor' ),        'manage_options', 'auditpulse-help',          [ $this, 'render_help_page' ] );
        add_submenu_page( 'auditpulse', __( 'About Developer', 'auditpulse-activity-log-site-monitor' ),         __( 'About Developer', 'auditpulse-activity-log-site-monitor' ),       'manage_options', 'auditpulse-about',         [ $this, 'render_about_page' ] );
        add_submenu_page( 'auditpulse', __( 'Stay Updated', 'auditpulse-activity-log-site-monitor' ),             __( 'Stay Updated', 'auditpulse-activity-log-site-monitor' ),           'manage_options', 'auditpulse-license',       [ $this, 'render_license_page' ] );
    }

    public function enqueue_assets( string $hook ): void {
        $allowed = [ 'toplevel_page_auditpulse', 'auditpulse_page_auditpulse-license', 'auditpulse_page_auditpulse-reports',
                     'auditpulse_page_auditpulse-alerts', 'auditpulse_page_auditpulse-settings',
                     'auditpulse_page_auditpulse-notifications', 'auditpulse_page_auditpulse-ip-rules',
                     'auditpulse_page_auditpulse-events', 'auditpulse_page_auditpulse-help', 'auditpulse_page_auditpulse-about',
                     'auditpulse_page_auditpulse-health' ];
        if ( ! in_array( $hook, $allowed, true ) ) return;
        wp_enqueue_style(  'auditpulse-admin', AUDITPULSE_URL . 'assets/css/admin.css', [], AUDITPULSE_VERSION );
        wp_enqueue_script( 'lucide-icons',  AUDITPULSE_URL . 'assets/js/lucide.min.js', [], '0.525.0', true );
        wp_enqueue_script( 'auditpulse-admin', AUDITPULSE_URL . 'assets/js/admin.js',  [ 'lucide-icons' ], AUDITPULSE_VERSION, true );
        wp_localize_script( 'auditpulse-admin', 'auditpulse', [
            'ajax_url'      => admin_url( 'admin-ajax.php' ),
            'nonce'         => wp_create_nonce( 'auditpulse_access_nonce' ),
            'logs_nonce'    => wp_create_nonce( 'auditpulse_logs_nonce' ),
            'gmt_offset'    => get_option( 'gmt_offset' ),
            'timezone_str'  => wp_timezone_string(),
            'wp_time_now'   => current_time( 'mysql' ),
        ] );
    }

    public function render_page(): void {
        require_once AUDITPULSE_PATH . 'admin/views/page-logs.php';
    }

    public function render_health_page(): void {
        require_once AUDITPULSE_PATH . 'admin/views/page-health.php';
    }

    public function render_reports_page(): void {
        require_once AUDITPULSE_PATH . 'admin/views/page-reports.php';
    }

    public function render_alerts_page(): void {
        $active_tab = 'alerts';
        require_once AUDITPULSE_PATH . 'admin/views/page-alerts.php';
    }

    public function render_ip_rules_page(): void {
        $active_tab = 'ip-rules';
        require_once AUDITPULSE_PATH . 'admin/views/page-ip-rules.php';
    }

    public function render_settings_page(): void {
        $active_tab = 'settings';
        require_once AUDITPULSE_PATH . 'admin/views/page-settings.php';
    }

    public function render_notifications_page(): void {
        $active_tab = 'notifications';
        require_once AUDITPULSE_PATH . 'admin/views/page-notifications.php';
    }

    public function ajax_save_settings(): void {
        check_ajax_referer( 'auditpulse_logs_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error();

        update_option( 'auditpulse_retention_days',    absint( $_POST['retention_days']    ?? 90 ) );
        update_option( 'auditpulse_track_roles',        array_map( 'sanitize_text_field', wp_unslash( (array) ( $_POST['track_roles'] ?? [] ) ) ) );
        update_option( 'auditpulse_exclude_post_types', array_map( 'sanitize_text_field', wp_unslash( (array) ( $_POST['exclude_post_types'] ?? [] ) ) ) );
        update_option( 'auditpulse_log_404',            sanitize_text_field( wp_unslash( $_POST['log_404']  ?? '0' ) ) );
        update_option( 'auditpulse_log_search',         sanitize_text_field( wp_unslash( $_POST['log_search'] ?? '0' ) ) );

        wp_send_json_success( [ 'message' => 'Settings saved.' ] );
    }

    public function ajax_save_notifications(): void {
        check_ajax_referer( 'auditpulse_logs_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error();

        update_option( 'auditpulse_notif_email',         sanitize_text_field( wp_unslash( $_POST['notif_email']         ?? '' ) ) );
        update_option( 'auditpulse_notif_email_enabled', sanitize_text_field( wp_unslash( $_POST['notif_email_enabled'] ?? '0' ) ) );
        update_option( 'auditpulse_notif_slack_url',     esc_url_raw( wp_unslash( $_POST['slack_webhook'] ?? '' ) ) );
        update_option( 'auditpulse_notif_slack_enabled', sanitize_text_field( wp_unslash( $_POST['slack_enabled'] ?? '0' ) ) );
        update_option( 'auditpulse_notif_severity',      sanitize_text_field( wp_unslash( $_POST['notif_severity'] ?? 'high' ) ) );

        wp_send_json_success( [ 'message' => 'Notification settings saved.' ] );
    }

    /** AJAX: send a real test message to the provided Slack webhook URL */
    public function ajax_test_slack(): void {
        check_ajax_referer( 'auditpulse_logs_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error();

        $webhook = esc_url_raw( wp_unslash( $_POST['slack_webhook'] ?? '' ) );
        if ( empty( $webhook ) || ! wp_http_validate_url( $webhook ) ) {
            wp_send_json_error( [ 'message' => 'Please enter a valid Slack Webhook URL.' ] );
        }

        $result = AuditPulse_Alerts::post_to_slack(
            $webhook,
            sprintf( 'This is a test message from AuditPulse on %s. Slack alerts are working.', get_bloginfo( 'name' ) )
        );

        if ( is_wp_error( $result ) ) {
            wp_send_json_error( [ 'message' => 'Could not reach Slack: ' . $result->get_error_message() ] );
        }
        if ( $result !== true ) {
            wp_send_json_error( [ 'message' => 'Slack rejected the webhook. Double-check the URL and try again.' ] );
        }

        wp_send_json_success( [ 'message' => 'Test message sent — check your Slack channel.' ] );
    }

    public function render_events_page(): void {
        $active_tab = 'events';
        require_once AUDITPULSE_PATH . 'admin/views/page-events.php';
    }

    public function render_help_page(): void {
        $active_tab = 'help';
        require_once AUDITPULSE_PATH . 'admin/views/page-help.php';
    }

    public function render_about_page(): void {
        $active_tab = 'about';
        require_once AUDITPULSE_PATH . 'admin/views/page-about.php';
    }

    public function ajax_save_ip_rules(): void {
        check_ajax_referer( 'auditpulse_logs_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error();

        $rules = [];
        $raw   = wp_unslash( (array) ( $_POST['ip_rules'] ?? [] ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- each field sanitized in loop below
        foreach ( $raw as $entry ) {
            $entry = (array) $entry;
            $ip    = sanitize_text_field( $entry['ip']    ?? '' );
            $label = sanitize_text_field( $entry['label'] ?? '' );
            $type  = in_array( $entry['type'] ?? '', [ 'block', 'watch', 'whitelist' ], true ) ? sanitize_text_field( $entry['type'] ) : 'watch';
            if ( $ip ) { $rules[] = compact( 'ip', 'label', 'type' ); }
        }
        update_option( 'auditpulse_ip_rules', $rules );
        wp_send_json_success( [ 'message' => 'IP rules saved.', 'count' => count( $rules ) ] );
    }

    public function ajax_save_report_settings(): void {
        check_ajax_referer( 'auditpulse_logs_nonce', 'nonce' );
        if ( ! current_user_can('manage_options') ) wp_send_json_error();
        update_option( 'auditpulse_report_enabled', sanitize_text_field( wp_unslash( $_POST['enabled'] ?? '1' ) ) );
        update_option( 'auditpulse_report_emails',  sanitize_text_field( wp_unslash( $_POST['emails']  ?? '' ) ) );
        update_option( 'auditpulse_log_retention_days', absint( $_POST['retention'] ?? 90 ) );
        wp_send_json_success( [ 'message' => 'Settings saved.' ] );
    }

    public function ajax_send_test_report(): void {
        check_ajax_referer( 'auditpulse_logs_nonce', 'nonce' );
        if ( ! current_user_can('manage_options') ) wp_send_json_error();
        AuditPulse_Reports::send_weekly_report();
        wp_send_json_success( [ 'message' => 'Test report sent! Check your inbox.' ] );
    }

    public function render_license_page(): void {
        $active_tab    = 'license';
        $already_saved = ! empty( get_option( 'auditpulse_user_email', '' ) );
        require_once AUDITPULSE_PATH . 'admin/views/page-license.php';
    }

    public function ajax_export_csv(): void {
        check_ajax_referer( 'auditpulse_logs_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_die( 'Unauthorized' );

        $args = [
            'limit'         => 5000,
            'offset'        => 0,
            'event_type'    => sanitize_text_field( wp_unslash( $_POST['event_type']    ?? '' ) ),
            'severity'      => sanitize_text_field( wp_unslash( $_POST['severity']      ?? '' ) ),
            'action_filter' => sanitize_text_field( wp_unslash( $_POST['action_filter'] ?? '' ) ),
            'search'        => sanitize_text_field( wp_unslash( $_POST['search']        ?? '' ) ),
            'date_from'     => sanitize_text_field( wp_unslash( $_POST['date_from']     ?? '' ) ),
            'date_to'       => sanitize_text_field( wp_unslash( $_POST['date_to']       ?? '' ) ),
        ];

        // get_logs returns stdClass objects — cast to array
        $logs = array_map( fn( $row ) => (array) $row, AuditPulse_DB::get_logs( $args ) );

        $filename = 'auditpulse-log-' . current_time( 'Y-m-d' ) . '.csv';

        // Clear any buffered output before sending file headers
        if ( ob_get_level() ) ob_end_clean();

        header( 'Content-Type: text/csv; charset=UTF-8' );
        header( 'Content-Disposition: attachment; filename="' . $filename . '"' );
        header( 'Cache-Control: no-cache, no-store, must-revalidate' );
        header( 'Pragma: no-cache' );
        header( 'Expires: 0' );

        // UTF-8 BOM so Excel opens correctly
        echo "\xEF\xBB\xBF";

        $out = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
        fputcsv( $out, [ 'ID', 'Date', 'Severity', 'Type', 'Action', 'User', 'Role', 'IP', 'Object Type', 'Object', 'Message' ] );
        foreach ( $logs as $log ) {
            fputcsv( $out, [
                $log['id']          ?? '',
                $log['created_at']  ?? '',
                $log['severity']    ?? '',
                $log['event_type']  ?? '',
                $log['action']      ?? '',
                $log['user_name']   ?? '',
                $log['user_role']   ?? '',
                $log['ip_address']  ?? '',
                $log['object_type'] ?? '',
                $log['object_name'] ?? '',
                $log['message']     ?? '',
            ] );
        }
        fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
        exit;
    }

    public function ajax_get_log(): void {
        check_ajax_referer( 'auditpulse_logs_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error();

        $id  = absint( $_POST['id'] ?? 0 );
        $log = AuditPulse_DB::get_log( $id );
        if ( ! $log ) { wp_send_json_error( [ 'message' => 'Log not found.' ] ); }

        $data = (array) $log;

        // Edit history + revisions for same object
        if ( ! empty( $log->object_id ) && ! empty( $log->object_type ) ) {
            $data['edit_history'] = AuditPulse_DB::get_object_history(
                (int) $log->object_id, $log->object_type, 6, $id
            );
            if ( in_array( $log->object_type, [ 'post', 'page' ], true ) ) {
                $post_id   = (int) $log->object_id;
                $revisions = wp_get_post_revisions( $post_id, [ 'check_enabled' => false ] );
                $data['revision_count'] = count( $revisions );
                $data['revisions_url']  = admin_url( 'revision.php?post=' . $post_id );

                // Build rollback list — each revision with date + author + direct restore link
                $rollback_list = [];
                foreach ( array_slice( $revisions, 0, 8 ) as $rev ) {
                    $author = get_userdata( $rev->post_author );
                    $rollback_list[] = [
                        'id'         => $rev->ID,
                        'date'       => $rev->post_modified,
                        'author'     => $author ? $author->user_login : 'unknown',
                        'restore_url'=> wp_nonce_url(
                            admin_url( 'revision.php?revision=' . $rev->ID . '&action=restore' ),
                            'restore-post_' . $post_id . '|' . $rev->ID
                        ),
                        'compare_url'=> admin_url( 'revision.php?from=0&to=' . $rev->ID ),
                    ];
                }
                $data['rollback_list'] = $rollback_list;
            }
        }

        // Related events by same user in last 60 min
        if ( ! empty( $log->user_id ) ) {
            $data['user_session'] = AuditPulse_DB::get_user_session( (int) $log->user_id, 60, 6, $id );
        }

        wp_send_json_success( $data );
    }

    public function ajax_create_alert_from_log(): void {
        check_ajax_referer( 'auditpulse_logs_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error();

        $event_type  = sanitize_text_field( wp_unslash( $_POST['event_type']  ?? '' ) );
        $severity    = sanitize_text_field( wp_unslash( $_POST['severity']   ?? '' ) );
        $action = sanitize_text_field( wp_unslash( $_POST['rule_action'] ?? $_POST['action_filter'] ?? '' ) );
        $label  = sanitize_text_field( wp_unslash( $_POST['label'] ?? 'Custom Alert' ) );

        $rules  = AuditPulse_Alerts::get_rules();
        $new_id = 'custom_' . substr( md5( $event_type . $severity . $action . time() ), 0, 8 );

        $rules[] = [
            'id'         => $new_id,
            'label'      => $label,
            'event_type' => $event_type,
            'severity'   => $severity,
            'action'     => $action,
            'enabled'    => true,
        ];

        // Save only user-created rules (non-default)
        $to_save = array_filter( $rules, fn($r) => strpos( $r['id'], 'default_' ) !== 0 );
        update_option( 'auditpulse_alert_rules', array_values( $to_save ) );

        wp_send_json_success( [ 'message' => 'Alert rule created! You will be emailed when this type of event occurs.', 'rule_id' => $new_id ] );
    }

    public function ajax_save_event_prefs(): void {
        check_ajax_referer( 'auditpulse_logs_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error();
        $disabled = array_map( 'sanitize_text_field', wp_unslash( (array) ( $_POST['disabled'] ?? [] ) ) );
        update_option( 'auditpulse_disabled_events', $disabled );
        wp_send_json_success( [ 'message' => 'Event preferences saved.', 'disabled_count' => count( $disabled ) ] );
    }

    public function ajax_send_contact(): void {
        check_ajax_referer( 'auditpulse_logs_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error();

        $name    = sanitize_text_field( wp_unslash( $_POST['name']    ?? '' ) );
        $email   = sanitize_email( wp_unslash( $_POST['email']        ?? '' ) );
        $subject = sanitize_text_field( wp_unslash( $_POST['subject'] ?? '' ) );
        $message = sanitize_textarea_field( wp_unslash( $_POST['message'] ?? '' ) );

        if ( ! $name || ! $email || ! $subject || ! $message ) {
            wp_send_json_error( [ 'message' => 'All fields required.' ] );
        }

        $to      = AUDITPULSE_ADMIN_EMAIL;
        $headers = [
            'Content-Type: text/html; charset=UTF-8',
            'Reply-To: ' . $name . ' <' . $email . '>',
        ];
        $body = '<p><strong>From:</strong> ' . esc_html($name) . ' &lt;' . esc_html($email) . '&gt;</p>'
              . '<p><strong>Site:</strong> ' . esc_html(home_url()) . '</p>'
              . '<p><strong>WP User:</strong> ' . esc_html(wp_get_current_user()->user_login) . '</p>'
              . '<hr>'
              . '<p>' . nl2br( esc_html($message) ) . '</p>';

        wp_mail( $to, '[AuditPulse Contact] ' . $subject, $body, $headers );
        wp_send_json_success( [ 'message' => 'Message received.' ] );
    }

    public function ajax_send_feedback(): void {
        check_ajax_referer( 'auditpulse_logs_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error();

        $name  = sanitize_text_field( wp_unslash( $_POST['name']  ?? '' ) );
        $email = sanitize_email( wp_unslash( $_POST['email']       ?? '' ) );
        $type  = sanitize_text_field( wp_unslash( $_POST['type']   ?? 'bug' ) );
        $desc  = sanitize_textarea_field( wp_unslash( $_POST['desc']  ?? '' ) );
        $steps = sanitize_textarea_field( wp_unslash( $_POST['steps'] ?? '' ) );

        if ( ! $name || ! $email || ! $desc ) {
            wp_send_json_error( [ 'message' => 'Required fields missing.' ] );
        }

        $attachments = [];

        // Handle screenshot upload
        if ( ! empty( $_FILES['screenshot']['tmp_name'] ) ) {
            $file     = $_FILES['screenshot']; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
            $allowed  = [ 'image/jpeg', 'image/png', 'image/gif', 'image/webp' ];
            $max_size = 5 * 1024 * 1024;
            if ( in_array( $file['type'], $allowed, true ) && $file['size'] <= $max_size ) {
                $upload = wp_upload_bits( $file['name'], null, file_get_contents( $file['tmp_name'] ) ); // phpcs:ignore
                if ( empty( $upload['error'] ) ) {
                    $attachments[] = $upload['file'];
                }
            }
        }

        $type_label = [ 'bug' => 'Bug Report', 'feature' => 'Feature Request', 'other' => 'Feedback' ][ $type ] ?? 'Feedback';
        $to         = AUDITPULSE_ADMIN_EMAIL;
        $headers    = [
            'Content-Type: text/html; charset=UTF-8',
            'Reply-To: ' . $name . ' <' . $email . '>',
        ];

        $body = '<p><strong>Type:</strong> ' . esc_html($type_label) . '</p>'
              . '<p><strong>From:</strong> ' . esc_html($name) . ' &lt;' . esc_html($email) . '&gt;</p>'
              . '<p><strong>Site:</strong> ' . esc_html(home_url()) . '</p>'
              . '<p><strong>WP:</strong> ' . esc_html(get_bloginfo('version')) . ' · PHP ' . esc_html(PHP_VERSION) . ' · AuditPulse ' . esc_html(AUDITPULSE_VERSION) . '</p>'
              . '<hr><p><strong>Description:</strong></p><p>' . nl2br( esc_html($desc) ) . '</p>'
              . ( $steps ? '<p><strong>Steps:</strong></p><p>' . nl2br( esc_html($steps) ) . '</p>' : '' );

        wp_mail( $to, '[AuditPulse ' . $type_label . '] ' . $name, $body, $headers, $attachments );

        // Always return success if data is valid — mail may fail on local/no-SMTP environments
        wp_send_json_success( [ 'message' => 'Feedback received.' ] );
    }

    public function ajax_get_logs(): void {
        check_ajax_referer( 'auditpulse_logs_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( [ 'message' => 'Unauthorized' ] );
        }
        $per_page = min( absint( $_POST['per_page'] ?? 20 ), 100 );
        $page     = absint( $_POST['page'] ?? 1 );
        $args     = [
            'limit'         => $per_page,
            'offset'        => ( $page - 1 ) * $per_page,
            'event_type'    => sanitize_text_field( wp_unslash( $_POST['event_type']    ?? '' ) ),
            'severity'      => sanitize_text_field( wp_unslash( $_POST['severity']      ?? '' ) ),
            'action_filter' => sanitize_text_field( wp_unslash( $_POST['action_filter'] ?? '' ) ),
            'search'        => sanitize_text_field( wp_unslash( $_POST['search']        ?? '' ) ),
            'date_from'     => sanitize_text_field( wp_unslash( $_POST['date_from']     ?? '' ) ),
            'date_to'       => sanitize_text_field( wp_unslash( $_POST['date_to']       ?? '' ) ),
        ];
        $logs  = AuditPulse_DB::get_logs( $args );
        $total = AuditPulse_DB::count_logs( $args );
        wp_send_json_success( [
            'logs'  => $logs,
            'total' => $total,
            'pages' => (int) ceil( $total / $per_page ),
        ] );
    }
}
