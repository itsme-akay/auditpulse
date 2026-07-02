<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class AuditPulse_Dashboard_Widget {

    public static function register(): void {
        add_action( 'wp_dashboard_setup', [ __CLASS__, 'add_widget' ] );
    }

    public static function add_widget(): void {
        wp_add_dashboard_widget(
            'auditpulse_activity_widget',
            'AuditPulse — Recent Activity',
            [ __CLASS__, 'render' ]
        );
    }

    public static function render(): void {
        global $wpdb;
        $table = AuditPulse_DB::table( 'logs' );
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
        $logs  = $wpdb->get_results(
            "SELECT severity, event_type, message, user_name, created_at FROM {$table} ORDER BY id DESC LIMIT 8", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
            ARRAY_A
        );

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
        $total_today = (int) $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COUNT(*) FROM {$table} WHERE DATE(created_at) = %s", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
                current_time( 'Y-m-d' )
            )
        );
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
        $critical = (int) $wpdb->get_var(
            "SELECT COUNT(*) FROM {$table} WHERE severity = 'critical'" // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        );

        $sev_colors = [ 'critical' => '#dc2626', 'high' => '#ea580c', 'medium' => '#ca8a04', 'low' => '#2563eb', 'info' => '#94a3b8' ];
        ?>
        <style>
        #auditpulse_activity_widget .ap-dw-summary { display:flex; gap:16px; margin-bottom:12px; }
        #auditpulse_activity_widget .ap-dw-stat  { flex:1; background:#f0f4ff; border-radius:8px; padding:10px 14px; text-align:center; }
        #auditpulse_activity_widget .ap-dw-stat-num { display:block; font-size:22px; font-weight:700; color:#4f46e5; line-height:1.2; }
        #auditpulse_activity_widget .ap-dw-stat-lbl { display:block; font-size:11px; color:#6b7280; margin-top:2px; }
        #auditpulse_activity_widget .ap-dw-row { display:flex; align-items:center; gap:8px; padding:5px 0; border-bottom:1px solid #f3f4f6; font-size:12px; }
        #auditpulse_activity_widget .ap-dw-row:last-child { border-bottom:none; }
        #auditpulse_activity_widget .ap-dw-msg { flex:1; color:#374151; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
        #auditpulse_activity_widget .ap-dw-time { color:#9ca3af; font-size:11px; white-space:nowrap; }
        #auditpulse_activity_widget .ap-dw-footer { margin-top:10px; font-size:12px; }
        #auditpulse_activity_widget .ap-dw-dot { width:8px; height:8px; border-radius:50%; flex-shrink:0; display:inline-block; }
        </style>
        <div class="ap-dw-summary">
            <div class="ap-dw-stat">
                <span class="ap-dw-stat-num"><?php echo esc_html( number_format( $total_today ) ); ?></span>
                <span class="ap-dw-stat-lbl">Events Today</span>
            </div>
            <div class="ap-dw-stat" style="background:<?php echo $critical > 0 ? '#fff1f2' : '#f0fdf4'; ?>">
                <span class="ap-dw-stat-num" style="color:<?php echo $critical > 0 ? '#dc2626' : '#16a34a'; ?>"><?php echo esc_html( $critical ); ?></span>
                <span class="ap-dw-stat-lbl">Critical</span>
            </div>
        </div>

        <?php if ( empty( $logs ) ) : ?>
            <p style="color:#9ca3af;font-size:12px;text-align:center;padding:12px 0">No activity logged yet. AuditPulse is monitoring your site.</p>
        <?php else : ?>
            <?php foreach ( $logs as $log ) : ?>
                <?php
                $dot_color = $sev_colors[ $log['severity'] ] ?? '#94a3b8';
                $msg     = $log['message'] ?? '';
                $short   = mb_strlen( $msg ) > 70 ? mb_substr( $msg, 0, 70 ) . '…' : $msg;
                $time_ts = strtotime( $log['created_at'] ?? '' );
                $ago     = $time_ts ? human_time_diff( $time_ts, current_time('timestamp') ) . ' ago' : '';
                ?>
                <div class="ap-dw-row">
                    <span class="ap-dw-dot" style="background:<?php echo esc_attr( $dot_color ); ?>"></span>
                    <span class="ap-dw-msg" title="<?php echo esc_attr( $msg ); ?>"><?php echo esc_html( $short ); ?></span>
                    <span class="ap-dw-time"><?php echo esc_html( $ago ); ?></span>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>

        <div class="ap-dw-footer">
            <a href="<?php echo esc_url( admin_url( 'admin.php?page=auditpulse' ) ); ?>">View all logs →</a>
        </div>

        <?php
        $report  = AuditPulse_Health::get_report();
        $h_score = $report['score'];
        $h_grade = $report['grade'];
        $h_count = count( $report['issues'] );
        ?>
        <div class="ap-dw-health">
            <div class="ap-dw-health-row">
                <span style="font-size:12px;font-weight:600;color:#374151">Site Health Score</span>
                <span style="font-size:13px;font-weight:700;color:<?php echo esc_attr($h_grade['color']); ?>"><?php echo esc_html($h_score); ?>/100 &mdash; <?php echo esc_html($h_grade['label']); ?></span>
            </div>
            <div class="ap-dw-health-bar-wrap">
                <div class="ap-dw-health-bar" style="width:<?php echo esc_attr($h_score); ?>%;background:<?php echo esc_attr($h_grade['color']); ?>"></div>
            </div>
            <?php if ( $h_count > 0 ) : ?>
            <a class="ap-dw-health-link" href="<?php echo esc_url( admin_url('admin.php?page=auditpulse-health') ); ?>">
                <?php echo esc_html( $h_count . ' issue' . ($h_count !== 1 ? 's' : '') . ' found — view recommendations →' ); ?>
            </a>
            <?php else : ?>
            <a class="ap-dw-health-link" href="<?php echo esc_url( admin_url('admin.php?page=auditpulse-health') ); ?>">All checks passed →</a>
            <?php endif; ?>
        </div>
        <?php
    }
}
