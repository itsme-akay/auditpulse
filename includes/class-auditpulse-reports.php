<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class AuditPulse_Reports {

    /** Send weekly summary email with HTML report */
    public static function send_weekly_report(): void {
        $recipients = self::get_recipients();
        if ( empty( $recipients ) ) return;

        $summary = AuditPulse_Summary::generate( 7 );
        $subject = sprintf( '[%s] AuditPulse Weekly Report — %s to %s', $summary['site_name'], $summary['date_from'], $summary['date_to'] );
        $html    = self::build_html_report( $summary );

        // Send to each recipient
        foreach ( $recipients as $email ) {
            $email = sanitize_email( $email );
            if ( ! is_email( $email ) ) continue;

            $headers = [
                'Content-Type: text/html; charset=UTF-8',
                'From: AuditPulse <' . get_option('admin_email') . '>',
            ];

            wp_mail( $email, $subject, $html, $headers );
        }

        update_option( 'auditpulse_last_report_sent', current_time('mysql') );
    }

    public static function get_recipients(): array {
        $saved = get_option( 'auditpulse_report_emails', '' );
        if ( empty( $saved ) ) {
            return [ get_option('admin_email') ];
        }
        return array_filter( array_map( 'trim', explode( ',', $saved ) ) );
    }

    public static function build_html_report( array $s ): string {
        $risk_colors = [ 'Low' => '#16a34a', 'Medium' => '#ca8a04', 'High' => '#dc2626' ];
        $risk_bg     = [ 'Low' => '#dcfce7', 'Medium' => '#fef9c3', 'High' => '#fee2e2' ];
        $risk_color  = $risk_colors[ $s['risk_level'] ] ?? '#64748b';
        $risk_bg_c   = $risk_bg[ $s['risk_level'] ]    ?? '#f1f5f9';

        $top_critical_rows = '';
        if ( ! empty( $s['top_critical'] ) ) {
            foreach ( $s['top_critical'] as $ev ) {
                $top_critical_rows .= '<tr>
                    <td style="padding:8px 12px;border-bottom:1px solid #f1f5f9;font-size:12px;color:#64748b;">' . esc_html( $ev->created_at ) . '</td>
                    <td style="padding:8px 12px;border-bottom:1px solid #f1f5f9;font-size:13px;color:#1e293b;">' . esc_html( $ev->message ) . '</td>
                </tr>';
            }
        }

        $fail_ip_html = '';
        foreach ( $s['auth']['top_fail_ips'] as $ip ) {
            $fail_ip_html .= '<span style="background:#fee2e2;color:#dc2626;padding:2px 8px;border-radius:4px;font-size:12px;margin-right:6px;font-family:monospace">' . esc_html( $ip->ip_address ) . ' (' . esc_html( $ip->attempts ) . '×)</span>';
        }

        $woo_section = '';
        if ( $s['woocommerce']['total'] > 0 ) {
            $woo_section = '
            <div style="background:#fff;border:1px solid #e2e8f0;border-radius:10px;padding:20px;margin-bottom:20px;">
                <h3 style="margin:0 0 14px;font-size:15px;color:#1e293b;">WooCommerce Activity</h3>
                <table width="100%" cellpadding="0" cellspacing="0">
                    <tr>
                        <td style="padding:6px 0;font-size:13px;color:#64748b;">Order events this week</td>
                        <td style="padding:6px 0;font-size:14px;font-weight:700;color:#1e293b;text-align:right;">' . esc_html( $s['woocommerce']['total'] ) . '</td>
                    </tr>
                    <tr>
                        <td style="padding:6px 0;font-size:13px;color:#64748b;">Refunds issued</td>
                        <td style="padding:6px 0;font-size:14px;font-weight:700;color:' . ( $s['woocommerce']['refunds'] > 0 ? '#dc2626' : '#1e293b' ) . ';text-align:right;">' . esc_html( $s['woocommerce']['refunds'] ) . '</td>
                    </tr>
                </table>
            </div>';
        }

        ob_start();
        ?>
<!DOCTYPE html>
<html>
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"></head>
<body style="margin:0;padding:0;background:#f1f5f9;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',sans-serif;">
<table width="100%" cellpadding="0" cellspacing="0" style="background:#f1f5f9;padding:32px 16px;">
<tr><td align="center">
<table width="620" cellpadding="0" cellspacing="0" style="max-width:620px;width:100%;">

    <!-- Header -->
    <tr><td style="background:linear-gradient(135deg,#1e293b,#334155);border-radius:12px 12px 0 0;padding:28px 32px;">
        <table width="100%" cellpadding="0" cellspacing="0">
            <tr>
                <td>
                    <div style="font-size:22px;font-weight:800;color:#fff;">AuditPulse</div>
                    <div style="font-size:13px;color:#94a3b8;margin-top:4px;">Weekly Activity Report</div>
                </td>
                <td align="right">
                    <div style="background:<?php echo esc_attr( $risk_bg_c ); ?>;color:<?php echo esc_attr( $risk_color ); ?>;padding:6px 14px;border-radius:20px;font-size:13px;font-weight:700;display:inline-block;">
                        Risk: <?php echo esc_html( $s['risk_level'] ); ?>
                    </div>
                </td>
            </tr>
        </table>
        <div style="margin-top:16px;padding-top:16px;border-top:1px solid rgba(255,255,255,.1);">
            <div style="font-size:15px;color:#e2e8f0;font-weight:600;"><?php echo esc_html( $s['site_name'] ); ?></div>
            <div style="font-size:12px;color:#94a3b8;margin-top:3px;"><?php echo esc_html( $s['date_from'] ); ?> – <?php echo esc_html( $s['date_to'] ); ?> &nbsp;·&nbsp; <?php echo esc_html( $s['site_url'] ); ?></div>
        </div>
    </td></tr>

    <!-- Body -->
    <tr><td style="background:#f8fafc;padding:24px 32px;">

        <!-- Overview Cards -->
        <table width="100%" cellpadding="0" cellspacing="0" style="margin-bottom:20px;">
            <tr>
                <td style="width:25%;padding-right:8px;">
                    <div style="background:#fff;border:1px solid #e2e8f0;border-radius:10px;padding:16px;text-align:center;">
                        <div style="font-size:26px;font-weight:800;color:#6366f1;"><?php echo esc_html( number_format($s['total_events']) ); ?></div>
                        <div style="font-size:11px;color:#94a3b8;margin-top:4px;">Total Events</div>
                    </div>
                </td>
                <td style="width:25%;padding-right:8px;">
                    <div style="background:#fff;border:1px solid #e2e8f0;border-radius:10px;padding:16px;text-align:center;">
                        <div style="font-size:26px;font-weight:800;color:#dc2626;"><?php echo esc_html( $s['critical_count'] ); ?></div>
                        <div style="font-size:11px;color:#94a3b8;margin-top:4px;">Critical</div>
                    </div>
                </td>
                <td style="width:25%;padding-right:8px;">
                    <div style="background:#fff;border:1px solid #e2e8f0;border-radius:10px;padding:16px;text-align:center;">
                        <div style="font-size:26px;font-weight:800;color:#ea580c;"><?php echo esc_html( $s['auth']['logins_fail'] ); ?></div>
                        <div style="font-size:11px;color:#94a3b8;margin-top:4px;">Failed Logins</div>
                    </div>
                </td>
                <td style="width:25%;">
                    <div style="background:#fff;border:1px solid #e2e8f0;border-radius:10px;padding:16px;text-align:center;">
                        <div style="font-size:26px;font-weight:800;color:#16a34a;"><?php echo esc_html( $s['auth']['logins_ok'] ); ?></div>
                        <div style="font-size:11px;color:#94a3b8;margin-top:4px;">Successful Logins</div>
                    </div>
                </td>
            </tr>
        </table>

        <!-- Security -->
        <div style="background:#fff;border:1px solid #e2e8f0;border-radius:10px;padding:20px;margin-bottom:20px;">
            <h3 style="margin:0 0 14px;font-size:15px;color:#1e293b;">Security & Authentication</h3>
            <table width="100%" cellpadding="0" cellspacing="0">
                <tr><td style="padding:6px 0;font-size:13px;color:#64748b;">Successful logins</td><td style="padding:6px 0;font-size:14px;font-weight:700;color:#1e293b;text-align:right;"><?php echo esc_html( $s['auth']['logins_ok'] ); ?></td></tr>
                <tr><td style="padding:6px 0;font-size:13px;color:#64748b;">Failed login attempts</td><td style="padding:6px 0;font-size:14px;font-weight:700;color:<?php echo $s['auth']['logins_fail'] > 5 ? '#dc2626' : '#1e293b'; ?>;text-align:right;"><?php echo esc_html( $s['auth']['logins_fail'] ); ?></td></tr>
            </table>
            <?php if ( ! empty( $s['auth']['top_fail_ips'] ) ) : ?>
            <div style="margin-top:10px;padding-top:10px;border-top:1px solid #f1f5f9;">
                <div style="font-size:12px;color:#64748b;margin-bottom:6px;">Suspicious IPs:</div>
                <?php echo $fail_ip_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
            </div>
            <?php endif; ?>
        </div>

        <!-- Content + Plugins side by side -->
        <table width="100%" cellpadding="0" cellspacing="0" style="margin-bottom:20px;">
            <tr>
                <td style="width:50%;padding-right:10px;vertical-align:top;">
                    <div style="background:#fff;border:1px solid #e2e8f0;border-radius:10px;padding:18px;">
                        <h3 style="margin:0 0 12px;font-size:14px;color:#1e293b;">Content</h3>
                        <div style="font-size:12px;color:#64748b;margin-bottom:4px;">Total events: <strong style="color:#1e293b;"><?php echo esc_html( $s['content']['total'] ); ?></strong></div>
                        <div style="font-size:12px;color:#64748b;margin-bottom:4px;">Published: <strong style="color:#16a34a;"><?php echo esc_html( $s['content']['published'] ); ?></strong></div>
                        <div style="font-size:12px;color:#64748b;">Deleted: <strong style="color:<?php echo $s['content']['deleted'] > 0 ? '#dc2626' : '#1e293b'; ?>;"><?php echo esc_html( $s['content']['deleted'] ); ?></strong></div>
                    </div>
                </td>
                <td style="width:50%;vertical-align:top;">
                    <div style="background:#fff;border:1px solid #e2e8f0;border-radius:10px;padding:18px;">
                        <h3 style="margin:0 0 12px;font-size:14px;color:#1e293b;">Plugins & Users</h3>
                        <div style="font-size:12px;color:#64748b;margin-bottom:4px;">Plugin events: <strong style="color:#1e293b;"><?php echo esc_html( $s['plugins']['total'] ); ?></strong></div>
                        <div style="font-size:12px;color:#64748b;margin-bottom:4px;">New users: <strong style="color:#1e293b;"><?php echo esc_html( $s['users']['new_users'] ); ?></strong></div>
                        <div style="font-size:12px;color:#64748b;">Role changes: <strong style="color:<?php echo $s['users']['role_changes'] > 0 ? '#ea580c' : '#1e293b'; ?>;"><?php echo esc_html( $s['users']['role_changes'] ); ?></strong></div>
                    </div>
                </td>
            </tr>
        </table>

        <!-- WooCommerce -->
        <?php echo $woo_section; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>

        <!-- Critical Events -->
        <?php if ( ! empty( $s['top_critical'] ) ) : ?>
        <div style="background:#fff;border:1px solid #fecaca;border-radius:10px;padding:20px;margin-bottom:20px;">
            <h3 style="margin:0 0 14px;font-size:15px;color:#dc2626;">Critical Events This Week</h3>
            <table width="100%" cellpadding="0" cellspacing="0">
                <tr style="background:#fef2f2;">
                    <td style="padding:8px 12px;font-size:11px;font-weight:700;color:#64748b;text-transform:uppercase;">Time</td>
                    <td style="padding:8px 12px;font-size:11px;font-weight:700;color:#64748b;text-transform:uppercase;">Event</td>
                </tr>
                <?php echo $top_critical_rows; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
            </table>
        </div>
        <?php endif; ?>

        <!-- View Full Log CTA -->
        <div style="text-align:center;margin-top:8px;">
            <a href="<?php echo esc_url( admin_url('admin.php?page=auditpulse') ); ?>" style="background:#6366f1;color:#fff;padding:12px 28px;border-radius:8px;text-decoration:none;font-size:14px;font-weight:600;display:inline-block;">
                View Full Activity Log →
            </a>
        </div>

    </td></tr>

    <!-- Footer -->
    <tr><td style="background:#1e293b;border-radius:0 0 12px 12px;padding:16px 32px;text-align:center;">
        <div style="font-size:12px;color:#64748b;">Generated by <strong style="color:#94a3b8;">AuditPulse</strong> &nbsp;·&nbsp; <a href="https://crestvox.com" style="color:#6366f1;text-decoration:none;">crestvox.com</a></div>
    </td></tr>

</table>
</td></tr>
</table>
</body>
</html>
        <?php
        return ob_get_clean();
    }
}
