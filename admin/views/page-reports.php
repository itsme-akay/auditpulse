<?php
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals
if ( ! defined( 'ABSPATH' ) ) exit;
$active_tab     = 'reports';
$summary        = AuditPulse_Summary::generate(7);
$report_enabled = get_option('auditpulse_report_enabled', '1');
$report_emails  = get_option('auditpulse_report_emails', get_option('admin_email'));
$retention      = get_option('auditpulse_log_retention_days', 90);
$last_sent      = get_option('auditpulse_last_report_sent', '');
$next_scheduled = wp_next_scheduled('auditpulse_weekly_report');
?>
<div class="ap-app">
<?php include AUDITPULSE_PATH . 'admin/views/partials/sidebar.php'; ?>
<div class="ap-main">
<div class="ap-topnav">
<div class="ap-topnav-left">
<span class="ap-topnav-title">Reports</span>
<span class="ap-topnav-sub">— weekly summary & smart insights</span>
</div>
</div>
<div class="ap-content">
<div style="display:grid;grid-template-columns:1fr 1fr;gap:18px;align-items:start;">
<!-- Preview Card -->
<div class="ap-report-preview-card">
<div class="ap-report-preview-header">
<h2> <?php esc_html_e( 'This Week\'s Summary', 'auditpulse-activity-log-site-monitor' ); ?></h2>
<span class="ap-risk-badge ap-risk-<?php echo esc_attr( strtolower($summary['risk_level']) ); ?>"> <?php echo esc_html( $summary['risk_level'] ); ?> Risk
                </span>
</div>
<p style="font-size:12px;color:#94a3b8;margin:0 0 16px"> <?php echo esc_html( $summary['date_from'] ); ?> – <?php echo esc_html( $summary['date_to'] ); ?> </p>
<div class="ap-summary-grid">
<div class="ap-summary-stat">
<span class="ap-ss-num"><?php echo esc_html( number_format($summary['total_events']) ); ?></span>
<span class="ap-ss-label"><?php esc_html_e('Total Events','auditpulse-activity-log-site-monitor'); ?></span>
</div>
<div class="ap-summary-stat">
<span class="ap-ss-num" style="color:#dc2626"><?php echo esc_html( $summary['critical_count'] ); ?></span>
<span class="ap-ss-label"><?php esc_html_e('Critical','auditpulse-activity-log-site-monitor'); ?></span>
</div>
<div class="ap-summary-stat">
<span class="ap-ss-num" style="color:#ea580c"><?php echo esc_html( $summary['auth']['logins_fail'] ); ?></span>
<span class="ap-ss-label"><?php esc_html_e('Failed Logins','auditpulse-activity-log-site-monitor'); ?></span>
</div>
<div class="ap-summary-stat">
<span class="ap-ss-num" style="color:#16a34a"><?php echo esc_html( $summary['content']['published'] ); ?></span>
<span class="ap-ss-label"><?php esc_html_e('Published','auditpulse-activity-log-site-monitor'); ?></span>
</div>
</div>
<div class="ap-summary-rows">
<div class="ap-summary-row">
<span>
<?php esc_html_e('Logins (success/fail)','auditpulse-activity-log-site-monitor'); ?></span>
<strong><?php echo esc_html( $summary['auth']['logins_ok'] ); ?> / <?php echo esc_html( $summary['auth']['logins_fail'] ); ?></strong> </div>
<div class="ap-summary-row">
<span>
<?php esc_html_e('Content changes','auditpulse-activity-log-site-monitor'); ?></span>
<strong><?php echo esc_html( $summary['content']['total'] ); ?></strong> </div>
<div class="ap-summary-row">
<span>
<?php esc_html_e('Plugin/theme events','auditpulse-activity-log-site-monitor'); ?></span>
<strong><?php echo esc_html( $summary['plugins']['total'] ); ?></strong> </div>
<div class="ap-summary-row">
<span>
<?php esc_html_e('User events','auditpulse-activity-log-site-monitor'); ?></span>
<strong><?php echo esc_html( $summary['users']['total'] ); ?></strong> </div>
<div class="ap-summary-row">
<span>
<?php esc_html_e('Settings changes','auditpulse-activity-log-site-monitor'); ?></span>
<strong><?php echo esc_html( $summary['settings'] ); ?></strong> </div>
<?php if ( $summary['woocommerce']['total'] > 0 ) : ?> <div class="ap-summary-row">
<span>
<?php esc_html_e('WooCommerce events','auditpulse-activity-log-site-monitor'); ?></span>
<strong><?php echo esc_html( $summary['woocommerce']['total'] ); ?></strong> </div>
<?php endif; ?> </div>
<?php if ( ! empty( $summary['top_critical'] ) ) : ?> <div class="ap-critical-list">
<h4> <?php esc_html_e('Recent Critical Events','auditpulse-activity-log-site-monitor'); ?></h4>
<?php foreach ( $summary['top_critical'] as $ev ) : ?> <div class="ap-critical-item">
<span class="ap-critical-time"><?php echo esc_html( substr($ev->created_at, 0, 16) ); ?></span>
<span class="ap-critical-msg"><?php echo esc_html( $ev->message ); ?></span>
</div>
<?php endforeach; ?> </div>
<?php endif; ?> </div>
<!-- Settings Card -->
<div style="display:flex;flex-direction:column;gap:16px;">
<div class="ap-table-card" style="padding:24px;">
<h2 style="margin:0 0 18px;font-size:16px;color:#1e293b;"> <?php esc_html_e('Report Settings','auditpulse-activity-log-site-monitor'); ?></h2>
<div class="auditpulse-field">
<label><?php esc_html_e('Email Recipients','auditpulse-activity-log-site-monitor'); ?></label>
<input type="text" id="ap-report-emails" value="<?php echo esc_attr($report_emails); ?>" placeholder="admin@example.com, dev@example.com" /> <span style="font-size:11px;color:#94a3b8"><?php esc_html_e('Separate multiple emails with commas','auditpulse-activity-log-site-monitor'); ?></span>
</div>
<div class="auditpulse-field">
<label><?php esc_html_e('Log Retention','auditpulse-activity-log-site-monitor'); ?></label>
<select id="ap-retention" style="width:100%;padding:9px 12px;border:1px solid #d1d5db;border-radius:8px;font-size:14px;"> <option value="30"  <?php selected($retention, 30); ?>><?php esc_html_e('30 days','auditpulse-activity-log-site-monitor'); ?></option>
<option value="60"  <?php selected($retention, 60); ?>><?php esc_html_e('60 days','auditpulse-activity-log-site-monitor'); ?></option>
<option value="90"  <?php selected($retention, 90); ?>><?php esc_html_e('90 days','auditpulse-activity-log-site-monitor'); ?></option>
<option value="180" <?php selected($retention, 180); ?>><?php esc_html_e('180 days','auditpulse-activity-log-site-monitor'); ?></option>
<option value="365" <?php selected($retention, 365); ?>><?php esc_html_e('1 year','auditpulse-activity-log-site-monitor'); ?></option>
<option value="0"   <?php selected($retention, 0); ?>><?php esc_html_e('Never delete','auditpulse-activity-log-site-monitor'); ?></option>
</select>
</div>
<div style="display:flex;gap:10px;margin-top:4px;">
<button id="ap-save-report-settings" class="auditpulse-btn-primary" style="flex:1"> <?php esc_html_e('Save Settings','auditpulse-activity-log-site-monitor'); ?> </button>
<button id="ap-send-test-report" class="ap-btn-ghost" style="flex:1"> <?php esc_html_e('Send Test Now','auditpulse-activity-log-site-monitor'); ?> </button>
</div>
<div id="ap-report-msg" class="auditpulse-msg" style="display:none;margin-top:12px;"></div>
</div>
<div class="ap-table-card" style="padding:20px;">
<h3 style="margin:0 0 12px;font-size:14px;color:#1e293b;"> <?php esc_html_e('Schedule Info','auditpulse-activity-log-site-monitor'); ?></h3>
<div class="ap-summary-row">
<span><?php esc_html_e('Frequency','auditpulse-activity-log-site-monitor'); ?></span>
<strong><?php esc_html_e('Every Monday, 8:00 AM','auditpulse-activity-log-site-monitor'); ?></strong> </div>
<div class="ap-summary-row">
<span><?php esc_html_e('Last sent','auditpulse-activity-log-site-monitor'); ?></span>
<strong><?php echo $last_sent ? esc_html($last_sent) : esc_html__('Not sent yet','auditpulse-activity-log-site-monitor'); ?></strong> </div>
<div class="ap-summary-row">
<span><?php esc_html_e('Next scheduled','auditpulse-activity-log-site-monitor'); ?></span>
<strong><?php echo $next_scheduled ? esc_html( gmdate('D, d M Y H:i', $next_scheduled) ) : esc_html__('Not scheduled','auditpulse-activity-log-site-monitor'); ?></strong> </div>
</div>
</div>
</div>
</div>
</div>
<!-- .ap-content -->
</div>
<!-- .ap-main -->
</div>
<!-- .ap-app -->
<?php // phpcs:enable WordPress.NamingConventions.PrefixAllGlobals ?>