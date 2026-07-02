<?php
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals
if ( ! defined( 'ABSPATH' ) ) exit;

global $wpdb;
$table         = AuditPulse_DB::table('logs');
$total         = AuditPulse_DB::count_logs([]);
$today         = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE DATE(created_at) = %s", current_time('Y-m-d') ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter
$critical      = AuditPulse_DB::count_logs(['severity' => 'critical']);
$failed_logins = AuditPulse_DB::count_logs(['event_type' => 'auth', 'severity' => 'medium']);
$active_tab    = 'logs';

$yesterday     = gmdate('Y-m-d', strtotime('-1 day'));
$logins_ok     = AuditPulse_DB::count_logs(['event_type' => 'auth',    'severity' => 'low',  'date_from' => $yesterday]);
$content_chg   = AuditPulse_DB::count_logs(['event_type' => 'content', 'date_from' => $yesterday]);
$plugin_evts   = AuditPulse_DB::count_logs(['event_type' => 'plugin',  'date_from' => $yesterday]);
?>
<div class="ap-app">
    <?php include AUDITPULSE_PATH . 'admin/views/partials/sidebar.php'; ?>

    <div class="ap-main">

        <!-- Top Nav -->
        <div class="ap-topnav">
            <div class="ap-topnav-left">
                <span class="ap-topnav-title">Activity Log</span>
                <span class="ap-topnav-sub">— every action tracked</span>
            </div>
            <div class="ap-topnav-right">
                <span class="ap-chip-green"><?php esc_html_e('Free Forever', 'auditpulse-activity-log-site-monitor'); ?></span>
            </div>
        </div>

        <div class="ap-content">

            <!-- AI Overview -->
            <?php
            // Build summary items as bold-key + description pairs
            $ai_items = [];
            if ( $total === 0 ) {
                $ai_items[] = [
                    'key'  => __( 'No events recorded yet:', 'auditpulse-activity-log-site-monitor' ),
                    'desc' => __( 'Perform any action — login, edit a post, or install a plugin — and AuditPulse will track it automatically.', 'auditpulse-activity-log-site-monitor' ),
                ];
            } else {
                if ( $critical > 0 ) {
                    $ai_items[] = [
                        /* translators: %d is the number of critical events */
                        'key'  => sprintf( _n( '%d critical event detected:', '%d critical events detected:', $critical, 'auditpulse-activity-log-site-monitor' ), $critical ),
                        'desc' => __( 'Review these events immediately — they may indicate a security issue or data loss on your site.', 'auditpulse-activity-log-site-monitor' ),
                    ];
                } else {
                    $ai_items[] = [
                        'key'  => __( 'No critical events detected:', 'auditpulse-activity-log-site-monitor' ),
                        /* translators: %d is the total number of logged events */
                        'desc' => sprintf( __( 'Your site looks healthy. %d event(s) have been logged in total.', 'auditpulse-activity-log-site-monitor' ), $total ),
                    ];
                }
                if ( $today > 0 ) {
                    $ai_items[] = [
                        /* translators: %1$d is today's event count, %2$d is total event count */
                        'key'  => sprintf( __( '%1$d of %2$d total events recorded today:', 'auditpulse-activity-log-site-monitor' ), $today, $total ),
                        'desc' => __( 'Activity is within normal range. No unusual spikes detected.', 'auditpulse-activity-log-site-monitor' ),
                    ];
                }
                if ( $failed_logins > 0 ) {
                    $ai_items[] = [
                        /* translators: %d is the number of failed login attempts */
                        'key'  => sprintf( _n( '%d failed login attempt:', '%d failed login attempts:', $failed_logins, 'auditpulse-activity-log-site-monitor' ), $failed_logins ),
                        'desc' => __( 'Monitor for brute-force activity. Consider enabling two-factor authentication or limiting login attempts.', 'auditpulse-activity-log-site-monitor' ),
                    ];
                }
                if ( $plugin_evts > 0 ) {
                    $ai_items[] = [
                        /* translators: %d is the number of plugin/theme events */
                        'key'  => sprintf( __( '%d plugin/theme event(s) in the last 24 hours:', 'auditpulse-activity-log-site-monitor' ), $plugin_evts ),
                        'desc' => __( 'Plugins were installed, activated, or deactivated. Review the log to confirm these were intentional changes.', 'auditpulse-activity-log-site-monitor' ),
                    ];
                }
                if ( $content_chg > 0 ) {
                    $ai_items[] = [
                        /* translators: %d is the number of content changes */
                        'key'  => sprintf( __( '%d content change(s) in the last 24 hours:', 'auditpulse-activity-log-site-monitor' ), $content_chg ),
                        'desc' => __( 'Posts and pages were created or edited. Use the View button on each entry to see exactly what changed.', 'auditpulse-activity-log-site-monitor' ),
                    ];
                }
            }
            $show_limit  = 2; // show 2 items, rest behind "See more"
            $has_more    = count( $ai_items ) > $show_limit;
            ?>
            <div class="ap-ai-summary">
            <div class="ap-ai-inner">
                <div class="ap-ai-header" id="ap-ai-toggle-btn">
                    <div class="ap-ai-header-left">
                        <span class="ap-ai-icon-wrap">✦</span>
                        <span class="ap-ai-label"><?php esc_html_e('AI Overview', 'auditpulse-activity-log-site-monitor'); ?></span>
                        <span class="ap-ai-toggle" id="ap-ai-chevron">∨</span>
                    </div>
                </div>

                <div class="ap-ai-body" id="ap-ai-body">
                    <!-- Skeleton shown first, JS replaces with real content -->
                    <div class="ap-ai-skeleton" id="ap-ai-skeleton">
                        <div class="ap-skel-line" style="width:88%"></div>
                        <div class="ap-skel-line" style="width:68%"></div>
                        <div class="ap-skel-line" style="width:44%"></div>
                    </div>

                    <!-- Real content, hidden until JS reveals it -->
                    <div class="ap-ai-list" id="ap-ai-list" style="display:none">
                        <?php foreach ( $ai_items as $i => $item ) : ?>
                            <p <?php echo $i >= $show_limit ? 'class="ap-ai-extra" style="display:none"' : ''; ?>>
                                <strong><?php echo esc_html( $item['key'] ); ?></strong>
                                <?php echo esc_html( ' ' . $item['desc'] ); ?>
                            </p>
                        <?php endforeach; ?>
                    </div>
                </div>

                <?php if ( $has_more ) : ?>
                <div class="ap-ai-footer" id="ap-ai-footer" style="display:none">
                    <button class="ap-ai-seemore" id="ap-ai-seemore">
                        <?php esc_html_e('See more', 'auditpulse-activity-log-site-monitor'); ?>
                    </button>
                </div>
                <?php endif; ?>

            </div>
            </div>

            <!-- Stat Cards -->
            <div class="ap-stats">
                <div class="ap-stat-card blue">
                    <div class="ap-stat-icon ap-icon-blue"><i data-lucide="activity"></i></div>
                    <div class="ap-stat-body">
                        <span class="ap-stat-num"><?php echo esc_html( number_format($total) ); ?></span>
                        <span class="ap-stat-label"><?php esc_html_e('Total Events', 'auditpulse-activity-log-site-monitor'); ?></span>
                    </div>
                </div>
                <div class="ap-stat-card green">
                    <div class="ap-stat-icon ap-icon-green"><i data-lucide="calendar-check"></i></div>
                    <div class="ap-stat-body">
                        <span class="ap-stat-num"><?php echo esc_html( number_format($today) ); ?></span>
                        <span class="ap-stat-label"><?php esc_html_e('Today', 'auditpulse-activity-log-site-monitor'); ?></span>
                    </div>
                </div>
                <div class="ap-stat-card red">
                    <div class="ap-stat-icon ap-icon-red"><i data-lucide="alert-triangle"></i></div>
                    <div class="ap-stat-body">
                        <span class="ap-stat-num"><?php echo esc_html( number_format($critical) ); ?></span>
                        <span class="ap-stat-label"><?php esc_html_e('Critical', 'auditpulse-activity-log-site-monitor'); ?></span>
                    </div>
                </div>
                <div class="ap-stat-card orange">
                    <div class="ap-stat-icon ap-icon-orange"><i data-lucide="lock"></i></div>
                    <div class="ap-stat-body">
                        <span class="ap-stat-num"><?php echo esc_html( number_format($failed_logins) ); ?></span>
                        <span class="ap-stat-label"><?php esc_html_e('Failed Logins', 'auditpulse-activity-log-site-monitor'); ?></span>
                    </div>
                </div>
            </div>

            <!-- Filter Bar -->
            <div class="ap-filter-bar">
                <div class="ap-filter-left">
                    <div class="ap-search-wrap">
                        <i data-lucide="search" class="ap-search-icon"></i>
                        <input type="text" id="auditpulse-search" placeholder="<?php esc_attr_e('Search message, user, IP…', 'auditpulse-activity-log-site-monitor'); ?>" />
                    </div>
                    <select id="auditpulse-filter-type">
                        <option value=""><?php esc_html_e('All Types', 'auditpulse-activity-log-site-monitor'); ?></option>
                        <option value="auth"><?php esc_html_e('Authentication', 'auditpulse-activity-log-site-monitor'); ?></option>
                        <option value="content"><?php esc_html_e('Content', 'auditpulse-activity-log-site-monitor'); ?></option>
                        <option value="plugin"><?php esc_html_e('Plugins', 'auditpulse-activity-log-site-monitor'); ?></option>
                        <option value="user"><?php esc_html_e('Users', 'auditpulse-activity-log-site-monitor'); ?></option>
                        <option value="setting"><?php esc_html_e('Settings', 'auditpulse-activity-log-site-monitor'); ?></option>
                        <option value="woocommerce"><?php esc_html_e('WooCommerce', 'auditpulse-activity-log-site-monitor'); ?></option>
                        <option value="comment"><?php esc_html_e('Comments', 'auditpulse-activity-log-site-monitor'); ?></option>
                        <option value="system"><?php esc_html_e('System', 'auditpulse-activity-log-site-monitor'); ?></option>
                    </select>
                    <select id="auditpulse-filter-action">
                        <option value=""><?php esc_html_e('All Actions', 'auditpulse-activity-log-site-monitor'); ?></option>
                        <option value="opened"><?php esc_html_e('Opened', 'auditpulse-activity-log-site-monitor'); ?></option>
                        <option value="viewed"><?php esc_html_e('Viewed', 'auditpulse-activity-log-site-monitor'); ?></option>
                        <option value="published"><?php esc_html_e('Published', 'auditpulse-activity-log-site-monitor'); ?></option>
                        <option value="modified"><?php esc_html_e('Edited', 'auditpulse-activity-log-site-monitor'); ?></option>
                        <option value="trashed"><?php esc_html_e('Trashed', 'auditpulse-activity-log-site-monitor'); ?></option>
                        <option value="login_success"><?php esc_html_e('Login', 'auditpulse-activity-log-site-monitor'); ?></option>
                        <option value="login_failed"><?php esc_html_e('Failed Login', 'auditpulse-activity-log-site-monitor'); ?></option>
                        <option value="taxonomy_changed"><?php esc_html_e('Tags / Categories', 'auditpulse-activity-log-site-monitor'); ?></option>
                        <option value="comment_added"><?php esc_html_e('Comment Added', 'auditpulse-activity-log-site-monitor'); ?></option>
                        <option value="comment_deleted"><?php esc_html_e('Comment Deleted', 'auditpulse-activity-log-site-monitor'); ?></option>
                        <option value="theme_switched"><?php esc_html_e('Theme Switched', 'auditpulse-activity-log-site-monitor'); ?></option>
                        <option value="core_updated"><?php esc_html_e('Core Updated', 'auditpulse-activity-log-site-monitor'); ?></option>
                        <option value="widgets_changed"><?php esc_html_e('Widgets Changed', 'auditpulse-activity-log-site-monitor'); ?></option>
                        <option value="menu_updated"><?php esc_html_e('Menu Updated', 'auditpulse-activity-log-site-monitor'); ?></option>
                        <option value="bulk_trashed"><?php esc_html_e('Bulk Trash', 'auditpulse-activity-log-site-monitor'); ?></option>
                        <option value="bulk_deleted"><?php esc_html_e('Bulk Delete', 'auditpulse-activity-log-site-monitor'); ?></option>
                        <option value="media_deleted"><?php esc_html_e('Media Deleted', 'auditpulse-activity-log-site-monitor'); ?></option>
                    </select>
                    <select id="auditpulse-filter-severity">
                        <option value=""><?php esc_html_e('All Severities', 'auditpulse-activity-log-site-monitor'); ?></option>
                        <option value="critical"><?php esc_html_e('Critical', 'auditpulse-activity-log-site-monitor'); ?></option>
                        <option value="high"><?php esc_html_e('High', 'auditpulse-activity-log-site-monitor'); ?></option>
                        <option value="medium"><?php esc_html_e('Medium', 'auditpulse-activity-log-site-monitor'); ?></option>
                        <option value="low"><?php esc_html_e('Low', 'auditpulse-activity-log-site-monitor'); ?></option>
                        <option value="info"><?php esc_html_e('Info', 'auditpulse-activity-log-site-monitor'); ?></option>
                    </select>
                    <input type="date" id="auditpulse-date-from" />
                    <input type="date" id="auditpulse-date-to" />
                </div>
                <div class="ap-filter-right">
                    <button id="auditpulse-clear-btn" class="ap-btn-ghost"><?php esc_html_e('Reset', 'auditpulse-activity-log-site-monitor'); ?></button>
                    <button id="ap-export-csv" class="ap-btn-ghost" title="Export filtered logs as CSV">
                        <i data-lucide="download" style="width:14px;height:14px;vertical-align:middle;margin-right:4px"></i>CSV
                    </button>
                    <span class="ap-live-badge" id="ap-live-badge" title="Auto-refreshes every 30 seconds">
                        <span class="ap-live-dot"></span>Live
                    </span>
                </div>
            </div>

            <!-- Table -->
            <div class="ap-table-card">
                <div class="ap-table-header">
                    <span class="ap-table-title"><?php esc_html_e('Log Entries', 'auditpulse-activity-log-site-monitor'); ?></span>
                    <div style="display:flex;align-items:center;gap:14px;">
                        <div class="ap-per-page-wrap">
                            <span><?php esc_html_e('Show', 'auditpulse-activity-log-site-monitor'); ?></span>
                            <select id="ap-per-page">
                                <option value="20">20</option>
                                <option value="40">40</option>
                                <option value="50">50</option>
                                <option value="100">100</option>
                            </select>
                            <span><?php esc_html_e('per page', 'auditpulse-activity-log-site-monitor'); ?></span>
                        </div>
                        <span class="ap-table-count" id="ap-log-count"><?php echo esc_html( number_format($total) ); ?> total</span>
                    </div>
                </div>
                <table class="ap-table">
                    <thead>
                        <tr>
                            <th><?php esc_html_e('Severity', 'auditpulse-activity-log-site-monitor'); ?></th>
                            <th><?php esc_html_e('Type', 'auditpulse-activity-log-site-monitor'); ?></th>
                            <th><?php esc_html_e('Message', 'auditpulse-activity-log-site-monitor'); ?></th>
                            <th><?php esc_html_e('User', 'auditpulse-activity-log-site-monitor'); ?></th>
                            <th><?php esc_html_e('IP Address', 'auditpulse-activity-log-site-monitor'); ?></th>
                            <th><?php esc_html_e('Date & Time', 'auditpulse-activity-log-site-monitor'); ?></th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody id="auditpulse-log-body">
                        <tr><td colspan="7" class="ap-empty"><?php esc_html_e('Loading…', 'auditpulse-activity-log-site-monitor'); ?></td></tr>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div class="ap-pagination">
                <button id="auditpulse-prev" class="ap-btn-ghost" disabled>← <?php esc_html_e('Prev', 'auditpulse-activity-log-site-monitor'); ?></button>
                <span id="auditpulse-page-info" class="ap-page-info"></span>
                <button id="auditpulse-next" class="ap-btn-ghost" disabled><?php esc_html_e('Next', 'auditpulse-activity-log-site-monitor'); ?> →</button>
            </div>

        </div><!-- .ap-content -->
    </div><!-- .ap-main -->
</div><!-- .ap-app -->

<!-- ── Log Detail Modal ───────────────────────────────────── -->
<div id="ap-modal-overlay" class="ap-modal-overlay" style="display:none">
    <div class="ap-modal">
        <div class="ap-modal-header">
            <div class="ap-modal-title-wrap">
                <span id="ap-modal-sev" class="ap-sev"></span>
                <span id="ap-modal-type" class="ap-type" style="margin-left:8px"></span>
            </div>
            <button class="ap-modal-close" id="ap-modal-close">✕</button>
        </div>
        <div class="ap-modal-body" id="ap-modal-body">
            <div class="ap-modal-loading">Loading…</div>
        </div>
    </div>
</div>
<?php // phpcs:enable WordPress.NamingConventions.PrefixAllGlobals ?>
