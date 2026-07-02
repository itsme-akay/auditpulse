<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Trust-building features:
 * - Review request notice (7 days after activation)
 * - Plugin action links (Settings + Rate It)
 * - Activation redirect (first time only)
 */
class AuditPulse_Trust {

    const REVIEW_URL    = 'https://wordpress.org/support/plugin/auditpulse/reviews/#new-post';
    const SUPPORT_URL   = 'https://wordpress.org/support/plugin/auditpulse/';
    const DISMISSED_KEY = 'auditpulse_review_dismissed';
    const INSTALL_KEY   = 'auditpulse_install_date';
    const REDIRECT_KEY  = 'auditpulse_activation_redirect';

    public static function register(): void {
        add_action( 'admin_notices',                [ __CLASS__, 'review_notice' ] );
        add_action( 'admin_init',                   [ __CLASS__, 'handle_dismiss' ] );
        add_action( 'admin_init',                   [ __CLASS__, 'activation_redirect' ] );
        add_filter( 'plugin_action_links_' . AUDITPULSE_BASENAME, [ __CLASS__, 'action_links' ] );
    }

    // ── Record install date on first activation ──────────────────────────
    public static function on_activate(): void {
        if ( ! get_option( self::INSTALL_KEY ) ) {
            update_option( self::INSTALL_KEY, time() );
        }
        update_option( self::REDIRECT_KEY, true );
    }

    // ── Redirect to logs page after first activation ─────────────────────
    public static function activation_redirect(): void {
        if ( ! get_option( self::REDIRECT_KEY ) ) return;
        if ( wp_doing_ajax() || is_network_admin() ) return;

        delete_option( self::REDIRECT_KEY );
        wp_safe_redirect( admin_url( 'admin.php?page=auditpulse' ) );
        exit;
    }

    // ── Review request notice (7 days after install, dismissible) ────────
    public static function review_notice(): void {
        if ( ! current_user_can( 'manage_options' ) ) return;
        if ( get_option( self::DISMISSED_KEY ) ) return;

        $install_date = (int) get_option( self::INSTALL_KEY, time() );
        if ( ( time() - $install_date ) < 7 * DAY_IN_SECONDS ) return;

        // Don't show on AuditPulse's own pages — it would feel spammy
        $screen = get_current_screen();
        if ( $screen && strpos( $screen->id, 'auditpulse' ) !== false ) return;

        $dismiss_url  = wp_nonce_url(
            add_query_arg( 'auditpulse_dismiss_review', '1' ),
            'auditpulse_dismiss_review'
        );
        $review_url = self::REVIEW_URL;
        ?>
        <div class="notice notice-info ap-review-notice" style="border-left-color:#6366f1;padding:14px 16px;display:flex;align-items:center;gap:16px">
            <div style="flex:1">
                <p style="margin:0 0 6px;font-size:14px;font-weight:600;color:#1e293b">
                    <?php esc_html_e( 'Enjoying AuditPulse?', 'auditpulse-activity-log-site-monitor' ); ?>
                </p>
                <p style="margin:0;font-size:13px;color:#475569">
                    <?php esc_html_e( "You've been using AuditPulse for a week — thank you! A quick 5-star review takes 30 seconds and helps other site owners discover it.", 'auditpulse-activity-log-site-monitor' ); ?>
                </p>
            </div>
            <div style="display:flex;gap:10px;flex-shrink:0;align-items:center">
                <a href="<?php echo esc_url( $review_url ); ?>" target="_blank" rel="noopener"
                   style="background:#6366f1;color:#fff;padding:8px 16px;border-radius:6px;text-decoration:none;font-size:13px;font-weight:600">
                    ★ <?php esc_html_e( 'Leave a Review', 'auditpulse-activity-log-site-monitor' ); ?>
                </a>
                <a href="<?php echo esc_url( $dismiss_url ); ?>"
                   style="font-size:12px;color:#94a3b8;text-decoration:none">
                    <?php esc_html_e( 'Already did / Not now', 'auditpulse-activity-log-site-monitor' ); ?>
                </a>
            </div>
        </div>
        <?php
    }

    // ── Handle dismiss click ──────────────────────────────────────────────
    public static function handle_dismiss(): void {
        if ( empty( $_GET['auditpulse_dismiss_review'] ) ) return;
        check_admin_referer( 'auditpulse_dismiss_review' );
        update_option( self::DISMISSED_KEY, true );
        wp_safe_redirect( remove_query_arg( 'auditpulse_dismiss_review' ) );
        exit;
    }

    // ── Plugin action links (Plugins list page) ───────────────────────────
    public static function action_links( array $links ): array {
        $new = [
            '<a href="' . esc_url( admin_url( 'admin.php?page=auditpulse' ) ) . '">'
                . __( 'Activity Log', 'auditpulse-activity-log-site-monitor' ) . '</a>',
            '<a href="' . esc_url( admin_url( 'admin.php?page=auditpulse-settings' ) ) . '">'
                . __( 'Settings', 'auditpulse-activity-log-site-monitor' ) . '</a>',
            '<a href="' . esc_url( self::REVIEW_URL ) . '" target="_blank" rel="noopener" style="color:#f59e0b;font-weight:700">'
                . '★ ' . __( 'Rate it', 'auditpulse-activity-log-site-monitor' ) . '</a>',
        ];
        return array_merge( $new, $links );
    }
}
