<?php
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals
if ( ! defined( 'ABSPATH' ) ) exit;
$active_tab     = $active_tab ?? 'logs';
$critical_count = AuditPulse_DB::count_logs( [ 'severity' => 'critical' ] );
$total_count    = AuditPulse_DB::count_logs( [] );

// Helper: render a Lucide icon
// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound
function ap_icon( string $name, string $extra_class = '' ): string {
    return '<i data-lucide="' . esc_attr($name) . '" class="ap-licon ' . esc_attr($extra_class) . '"></i>';
}
?>
<div class="ap-sidebar">

    <!-- Brand -->
    <div class="ap-sidebar-brand">
        <div class="ap-brand-icon">
            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24"
                 fill="none" stroke="#fff" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                <polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/>
            </svg>
        </div>
        <div>
            <strong>AuditPulse</strong>
            <span>v<?php echo esc_html( AUDITPULSE_VERSION ); ?></span>
        </div>
    </div>

    <!-- Nav -->
    <nav class="ap-sidebar-nav">

        <div class="ap-nav-section">Monitor</div>
        <a href="<?php echo esc_url( admin_url('admin.php?page=auditpulse') ); ?>"
           class="ap-nav-item <?php echo $active_tab === 'logs' ? 'active' : ''; ?>">
            <?php echo ap_icon('layout-list', 'ap-nav-icon'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
            <span>Activity Log</span>
            <?php if ( $total_count > 0 ) : ?>
                <span class="ap-nav-badge"><?php echo esc_html( $total_count > 999 ? '999+' : $total_count ); ?></span>
            <?php endif; ?>
        </a>
        <a href="<?php echo esc_url( admin_url('admin.php?page=auditpulse-reports') ); ?>"
           class="ap-nav-item <?php echo $active_tab === 'reports' ? 'active' : ''; ?>">
            <?php echo ap_icon('bar-chart-2', 'ap-nav-icon'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
            <span>Reports</span>
        </a>

        <?php
        $health_report = AuditPulse_Health::get_report();
        $h_score = $health_report['score'];
        $h_grade = $health_report['grade'];
        $h_issues = count( $health_report['issues'] );
        ?>
        <?php $health_active = $active_tab === 'health'; ?>
        <a href="<?php echo esc_url( admin_url('admin.php?page=auditpulse-health') ); ?>"
           class="ap-nav-item ap-nav-health <?php echo $health_active ? 'active' : ''; ?>"
           <?php if ( ! $health_active ) : ?>
           style="border:1px solid <?php echo esc_attr($h_grade['border']); ?>;background:<?php echo esc_attr($h_grade['bg']); ?>;margin:6px 8px 6px;border-radius:8px;padding:8px 10px;"
           <?php else : ?>
           style="margin:6px 8px 6px;border-radius:8px;padding:8px 10px;"
           <?php endif; ?>>
            <?php echo ap_icon('heart-pulse', 'ap-nav-icon'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
            <span style="flex:1">Site Health</span>
            <span style="font-size:12px;font-weight:700;color:<?php echo $health_active ? '#fff' : esc_attr($h_grade['color']); ?>"><?php echo esc_html($h_score); ?></span>
        </a>

        <div class="ap-nav-section">Security</div>
        <a href="<?php echo esc_url( admin_url('admin.php?page=auditpulse-alerts') ); ?>"
           class="ap-nav-item <?php echo $active_tab === 'alerts' ? 'active' : ''; ?>">
            <?php echo ap_icon('bell', 'ap-nav-icon'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
            <span>Alert Rules</span>
            <?php if ( $critical_count > 0 ) : ?>
                <span class="ap-nav-badge ap-badge-red"><?php echo esc_html( $critical_count ); ?></span>
            <?php endif; ?>
        </a>
        <a href="<?php echo esc_url( admin_url('admin.php?page=auditpulse-ip-rules') ); ?>"
           class="ap-nav-item <?php echo $active_tab === 'ip-rules' ? 'active' : ''; ?>">
            <?php echo ap_icon('shield', 'ap-nav-icon'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
            <span>IP Rules</span>
        </a>

        <div class="ap-nav-section">Configuration</div>
        <a href="<?php echo esc_url( admin_url('admin.php?page=auditpulse-settings') ); ?>"
           class="ap-nav-item <?php echo $active_tab === 'settings' ? 'active' : ''; ?>">
            <?php echo ap_icon('settings', 'ap-nav-icon'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
            <span>Settings</span>
        </a>
        <a href="<?php echo esc_url( admin_url('admin.php?page=auditpulse-notifications') ); ?>"
           class="ap-nav-item <?php echo $active_tab === 'notifications' ? 'active' : ''; ?>">
            <?php echo ap_icon('mail', 'ap-nav-icon'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
            <span>Notifications</span>
        </a>
        <a href="<?php echo esc_url( admin_url('admin.php?page=auditpulse-events') ); ?>"
           class="ap-nav-item <?php echo $active_tab === 'events' ? 'active' : ''; ?>">
            <?php echo ap_icon('toggle-left', 'ap-nav-icon'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
            <span>Enable / Disable Events</span>
        </a>

        <div class="ap-nav-section">Support</div>
        <a href="<?php echo esc_url( admin_url('admin.php?page=auditpulse-help') ); ?>"
           class="ap-nav-item <?php echo $active_tab === 'help' ? 'active' : ''; ?>">
            <?php echo ap_icon('help-circle', 'ap-nav-icon'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
            <span>Help &amp; Contact Us</span>
        </a>
        <a href="<?php echo esc_url( admin_url('admin.php?page=auditpulse-about') ); ?>"
           class="ap-nav-item <?php echo $active_tab === 'about' ? 'active' : ''; ?>">
            <?php echo ap_icon('user', 'ap-nav-icon'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
            <span>About Developer</span>
        </a>

        <div class="ap-nav-section">Account</div>
        <a href="<?php echo esc_url( admin_url('admin.php?page=auditpulse-license') ); ?>"
           class="ap-nav-item <?php echo $active_tab === 'license' ? 'active' : ''; ?>">
            <?php echo ap_icon('mail', 'ap-nav-icon'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
            <span>Stay Updated</span>
        </a>

    </nav>

    <!-- Site Info -->
    <div class="ap-sidebar-footer">
        <div class="ap-sidebar-site">
            <i data-lucide="globe" style="width:18px;height:18px;color:#4a5568;flex-shrink:0"></i>
            <div>
                <strong><?php echo esc_html( get_bloginfo('name') ); ?></strong>
                <span><?php echo esc_html( wp_parse_url( home_url(), PHP_URL_HOST ) ); ?></span>
            </div>
        </div>
    </div>

</div>

<?php // phpcs:enable WordPress.NamingConventions.PrefixAllGlobals ?>