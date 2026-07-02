<?php
if ( ! defined( 'ABSPATH' ) ) exit;
?>
<div class="ap-app">
<?php include AUDITPULSE_PATH . 'admin/views/partials/sidebar.php'; ?>
<div class="ap-main">

<div class="ap-topnav">
    <div class="ap-topnav-left">
        <span class="ap-topnav-title">Stay Updated</span>
        <span class="ap-topnav-sub">— get notified about new features</span>
    </div>
</div>

<div class="ap-content">
<div class="wrap auditpulse-wrap" style="max-width:100%;padding:0">

    <div class="auditpulse-license-grid">

        <?php if ( $already_saved ) : ?>

        <div class="auditpulse-card auditpulse-card-success">
            <h2><?php esc_html_e( "You're registered!", 'auditpulse-activity-log-site-monitor' ); ?></h2>
            <p><?php esc_html_e( "You'll be notified when new features and updates are available. AuditPulse is completely free.", 'auditpulse-activity-log-site-monitor' ); ?></p>
            <code class="auditpulse-key-display"><?php echo esc_html( get_option( 'auditpulse_user_email', '' ) ); ?></code>
        </div>

        <?php else : ?>

        <div class="auditpulse-card">
            <h2><?php esc_html_e( 'Get Notified About Updates', 'auditpulse-activity-log-site-monitor' ); ?></h2>
            <p><?php esc_html_e( 'AuditPulse is 100% free. Leave your email to get notified when new features launch.', 'auditpulse-activity-log-site-monitor' ); ?></p>

            <div id="auditpulse-access-form">
                <div class="auditpulse-field">
                    <label for="auditpulse-fullname"><?php esc_html_e( 'Full Name', 'auditpulse-activity-log-site-monitor' ); ?></label>
                    <input type="text" id="auditpulse-fullname" placeholder="<?php esc_attr_e( 'John Smith', 'auditpulse-activity-log-site-monitor' ); ?>" />
                </div>
                <div class="auditpulse-field">
                    <label for="auditpulse-email"><?php esc_html_e( 'Email Address', 'auditpulse-activity-log-site-monitor' ); ?></label>
                    <input type="email" id="auditpulse-email" placeholder="<?php esc_attr_e( 'you@example.com', 'auditpulse-activity-log-site-monitor' ); ?>" />
                </div>
                <button type="button" id="auditpulse-request-btn" class="auditpulse-btn-primary">
                    <?php esc_html_e( "Subscribe — It's Free", 'auditpulse-activity-log-site-monitor' ); ?>
                </button>
                <p class="auditpulse-form-note"><?php esc_html_e( 'No spam, ever. Unsubscribe anytime.', 'auditpulse-activity-log-site-monitor' ); ?></p>
                <div id="auditpulse-form-msg" class="auditpulse-msg" style="display:none"></div>
            </div>
        </div>

        <?php endif; ?>

        <div class="auditpulse-card auditpulse-features-card">
            <h2><?php esc_html_e( 'AuditPulse — 100% Free Features', 'auditpulse-activity-log-site-monitor' ); ?></h2>
            <ul class="auditpulse-features-list">
                <li><?php esc_html_e( 'Login, logout & failed attempts', 'auditpulse-activity-log-site-monitor' ); ?></li>
                <li><?php esc_html_e( 'Post & page creation, edits, deletions', 'auditpulse-activity-log-site-monitor' ); ?></li>
                <li><?php esc_html_e( 'Plugin install, activate & delete', 'auditpulse-activity-log-site-monitor' ); ?></li>
                <li><?php esc_html_e( 'User account & role changes', 'auditpulse-activity-log-site-monitor' ); ?></li>
                <li><?php esc_html_e( 'Critical settings changes', 'auditpulse-activity-log-site-monitor' ); ?></li>
                <li><?php esc_html_e( 'Alert rules & email notifications', 'auditpulse-activity-log-site-monitor' ); ?></li>
                <li><?php esc_html_e( 'WooCommerce order & product tracking', 'auditpulse-activity-log-site-monitor' ); ?></li>
                <li><?php esc_html_e( 'Weekly email report', 'auditpulse-activity-log-site-monitor' ); ?></li>
                <li><?php esc_html_e( 'IP watch, whitelist & block rules', 'auditpulse-activity-log-site-monitor' ); ?></li>
                <li><?php esc_html_e( 'CSV export', 'auditpulse-activity-log-site-monitor' ); ?></li>
            </ul>
        </div>

    </div>
</div>
</div>
</div>
</div>
