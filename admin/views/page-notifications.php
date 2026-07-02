<?php
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals
if ( ! defined( 'ABSPATH' ) ) exit;
$active_tab = 'notifications';

$email         = get_option( 'auditpulse_notif_email',         get_option('admin_email') );
$email_enabled = get_option( 'auditpulse_notif_email_enabled', '1' );
$slack_url     = get_option( 'auditpulse_notif_slack_url',     '' );
$slack_enabled = get_option( 'auditpulse_notif_slack_enabled', '0' );
$severity      = get_option( 'auditpulse_notif_severity',      'high' );
?>
<div class="ap-app">
    <?php include AUDITPULSE_PATH . 'admin/views/partials/sidebar.php'; ?>
    <div class="ap-main">

        <div class="ap-topnav">
            <div class="ap-topnav-left">
                <span class="ap-topnav-title">Notifications</span>
                <span class="ap-topnav-sub">— where to send alerts</span>
            </div>
        </div>

        <div class="ap-content">
            <div id="ap-notif-msg" class="auditpulse-msg" style="display:none"></div>

            <!-- Trigger Level -->
            <div class="ap-page-card">
                <div class="ap-page-card-head">
                    <div>
                        <h2>Alert Trigger Level</h2>
                        <p>Send notifications only when event severity is at or above this level.</p>
                    </div>
                </div>
                <div class="ap-sev-selector" id="ap-sev-selector">
                    <?php foreach ( ['critical','high','medium','low','info'] as $s ) : ?>
                    <button type="button" class="ap-sev-btn <?php echo $severity === $s ? 'active' : ''; ?>" data-sev="<?php echo esc_attr($s); ?>">
                        <?php echo esc_html( ucfirst($s) ); ?>
                    </button>
                    <?php endforeach; ?>
                </div>
                <input type="hidden" id="ap-notif-severity" value="<?php echo esc_attr($severity); ?>">
            </div>

            <!-- Email -->
            <div class="ap-page-card">
                <div class="ap-page-card-head">
                    <div>
                        <h2>Email Notifications</h2>
                        <p>Receive an email when a matching alert rule fires.</p>
                    </div>
                    <label class="ap-toggle">
                        <input type="checkbox" id="ap-email-enabled" <?php checked( $email_enabled, '1' ); ?>>
                        <span class="ap-toggle-slider"></span>
                    </label>
                </div>
                <div class="ap-form-group">
                    <label>Send alerts to email</label>
                    <input type="email" id="ap-notif-email" value="<?php echo esc_attr($email); ?>" class="ap-input" placeholder="admin@example.com">
                    <small>Separate multiple emails with commas.</small>
                </div>
                <button class="ap-btn-ghost" id="ap-test-email" style="margin-top:8px">Send Test Email</button>
            </div>

            <!-- Slack -->
            <div class="ap-page-card">
                <div class="ap-page-card-head">
                    <div>
                        <h2>Slack Notifications</h2>
                        <p>Post alerts to a Slack channel via Incoming Webhook.</p>
                    </div>
                    <label class="ap-toggle">
                        <input type="checkbox" id="ap-slack-enabled" <?php checked( $slack_enabled, '1' ); ?>>
                        <span class="ap-toggle-slider"></span>
                    </label>
                </div>
                <div class="ap-form-group">
                    <label>Slack Webhook URL</label>
                    <input type="url" id="ap-slack-url" value="<?php echo esc_attr($slack_url); ?>" class="ap-input" placeholder="https://hooks.slack.com/services/…">
                    <small>Create one at <strong>api.slack.com/apps</strong> → Incoming Webhooks.</small>
                </div>
                <button class="ap-btn-ghost" id="ap-test-slack" style="margin-top:8px">Send Test Slack Message</button>
            </div>

            <div style="padding:0 0 32px">
                <button class="ap-btn-primary" id="ap-notif-save">Save Notification Settings</button>
            </div>

        </div>
    </div>
</div>

<?php // phpcs:enable WordPress.NamingConventions.PrefixAllGlobals ?>