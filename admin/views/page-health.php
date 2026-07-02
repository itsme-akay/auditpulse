<?php
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals
if ( ! defined( 'ABSPATH' ) ) exit;
$active_tab = 'health';
$report     = AuditPulse_Health::get_report();
$score      = $report['score'];
$grade      = $report['grade'];
$issues     = $report['issues'];

// Sort: critical first
usort( $issues, fn($a,$b) => AuditPulse_Health::severity_order($a['severity']) - AuditPulse_Health::severity_order($b['severity']) );

$cat_labels = [
    'security'    => 'Security',
    'health'      => 'Site Health',
    'anomaly'     => 'Activity Anomaly',
    'maintenance' => 'Maintenance',
];
$cat_icons = [
    'security'    => 'shield-alert',
    'health'      => 'heart-pulse',
    'anomaly'     => 'activity',
    'maintenance' => 'wrench',
];
$sev_colors = [
    'critical' => '#dc2626',
    'high'     => '#ea580c',
    'medium'   => '#d97706',
    'low'      => '#2563eb',
];
?>
<div class="ap-app">
    <?php include AUDITPULSE_PATH . 'admin/views/partials/sidebar.php'; ?>
    <div class="ap-main">

        <div class="ap-topnav">
            <div class="ap-topnav-left">
                <span class="ap-topnav-title">Site Health</span>
                <span class="ap-topnav-sub">— know what's coming before it hits</span>
            </div>
            <div class="ap-topnav-right">
                <a href="<?php echo esc_url( add_query_arg('page','auditpulse-health', admin_url('admin.php')) ); ?>" class="ap-btn-ghost">
                    <i data-lucide="refresh-cw" class="ap-btn-icon"></i> Refresh
                </a>
            </div>
        </div>

        <div class="ap-content">

            <!-- Score card -->
            <div class="ap-health-hero" style="border-color:<?php echo esc_attr($grade['border']); ?>;background:<?php echo esc_attr($grade['bg']); ?>">
                <div class="ap-health-score-wrap">
                    <div class="ap-health-ring" style="--score:<?php echo esc_attr($score); ?>;--ring-color:<?php echo esc_attr($grade['color']); ?>">
                        <svg viewBox="0 0 120 120" class="ap-ring-svg">
                            <circle cx="60" cy="60" r="52" fill="none" stroke="#e5e7eb" stroke-width="10"/>
                            <circle cx="60" cy="60" r="52" fill="none"
                                stroke="<?php echo esc_attr($grade['color']); ?>" stroke-width="10"
                                stroke-linecap="round"
                                stroke-dasharray="<?php echo esc_attr( round( 2 * M_PI * 52, 2 ) ); ?>"
                                stroke-dashoffset="<?php echo esc_attr( round( ( 1 - $score / 100 ) * 2 * M_PI * 52, 2 ) ); ?>"
                                transform="rotate(-90 60 60)"/>
                        </svg>
                        <div class="ap-ring-inner">
                            <span class="ap-ring-num" style="color:<?php echo esc_attr($grade['color']); ?>"><?php echo esc_html($score); ?></span>
                            <span class="ap-ring-label">/ 100</span>
                        </div>
                    </div>
                </div>
                <div class="ap-health-score-info">
                    <h2 style="color:<?php echo esc_attr($grade['color']); ?>;margin:0 0 6px"><?php echo esc_html($grade['label']); ?></h2>
                    <?php if ( empty($issues) ) : ?>
                        <p style="color:#374151;font-size:14px">No issues detected. Your site looks good — keep it that way.</p>
                    <?php else : ?>
                        <p style="color:#374151;font-size:14px">
                            <?php echo esc_html( count($issues) ); ?> issue<?php echo count($issues) !== 1 ? 's' : ''; ?> found that could put your site at risk.
                            Fix them one by one using the recommendations below.
                        </p>
                        <div class="ap-health-sev-counts">
                            <?php
                            $sev_counts = array_count_values( array_column($issues, 'severity') );
                            foreach ( ['critical','high','medium','low'] as $s ) :
                                if ( empty($sev_counts[$s]) ) continue;
                            ?>
                            <span class="ap-sev-chip" style="background:<?php echo esc_attr($sev_colors[$s]); ?>15;color:<?php echo esc_attr($sev_colors[$s]); ?>;border:1px solid <?php echo esc_attr($sev_colors[$s]); ?>30">
                                <?php echo esc_html( $sev_counts[$s] . ' ' . ucfirst($s) ); ?>
                            </span>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <?php if ( empty($issues) ) : ?>
            <div class="ap-page-card" style="text-align:center;padding:48px 24px">
                <i data-lucide="check-circle-2" style="width:48px;height:48px;color:#16a34a;margin-bottom:12px"></i>
                <h3 style="margin:0 0 8px;color:#16a34a">All checks passed</h3>
                <p style="color:#64748b;margin:0">AuditPulse found no issues on your site right now. Check back regularly.</p>
            </div>

            <?php else : ?>

            <!-- Issues list -->
            <div class="ap-health-issues">
                <?php foreach ( $issues as $issue ) :
                    $sev_color = $sev_colors[ $issue['severity'] ] ?? '#64748b';
                    $cat_icon  = $cat_icons[ $issue['category'] ] ?? 'alert-circle';
                    $cat_label = $cat_labels[ $issue['category'] ] ?? $issue['category'];
                ?>
                <div class="ap-health-issue" style="border-left:4px solid <?php echo esc_attr($sev_color); ?>">
                    <div class="ap-issue-header">
                        <div class="ap-issue-title-row">
                            <span class="ap-issue-sev-dot" style="background:<?php echo esc_attr($sev_color); ?>"></span>
                            <strong class="ap-issue-title"><?php echo esc_html($issue['title']); ?></strong>
                        </div>
                        <div class="ap-issue-meta">
                            <span class="ap-issue-cat">
                                <i data-lucide="<?php echo esc_attr($cat_icon); ?>" style="width:12px;height:12px"></i>
                                <?php echo esc_html($cat_label); ?>
                            </span>
                            <span class="ap-sev-pill ap-sev-<?php echo esc_attr($issue['severity']); ?>"><?php echo esc_html(ucfirst($issue['severity'])); ?></span>
                            <span class="ap-issue-points">-<?php echo esc_html($issue['points']); ?> pts</span>
                        </div>
                    </div>
                    <div class="ap-issue-body">
                        <div class="ap-issue-why">
                            <span class="ap-issue-label">Why it matters</span>
                            <p><?php echo esc_html($issue['why']); ?></p>
                        </div>
                        <div class="ap-issue-fix">
                            <span class="ap-issue-label" style="color:#16a34a">
                                <i data-lucide="wrench" style="width:12px;height:12px"></i> How to fix
                            </span>
                            <p><?php echo esc_html($issue['fix']); ?></p>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <?php endif; ?>

            <!-- What we check -->
            <div class="ap-page-card ap-health-legend">
                <h3 style="margin:0 0 16px;font-size:14px;color:#374151">What AuditPulse checks</h3>
                <div class="ap-health-checks-grid">
                    <?php
                    $checks = [
                        [ 'icon' => 'user-x',        'label' => '"admin" username active' ],
                        [ 'icon' => 'lock',           'label' => 'Brute-force login attempts' ],
                        [ 'icon' => 'shield-off',     'label' => 'HTTPS / SSL status' ],
                        [ 'icon' => 'users',          'label' => 'Too many admin accounts' ],
                        [ 'icon' => 'user-cog',       'label' => 'Suspicious role escalations' ],
                        [ 'icon' => 'refresh-cw',     'label' => 'WordPress core version' ],
                        [ 'icon' => 'code-2',         'label' => 'PHP version' ],
                        [ 'icon' => 'bug',            'label' => 'WP_DEBUG on production' ],
                        [ 'icon' => 'puzzle',         'label' => 'Outdated plugins' ],
                        [ 'icon' => 'database-backup','label' => 'Backup plugin installed' ],
                        [ 'icon' => 'trash-2',        'label' => 'Bulk content deletions' ],
                        [ 'icon' => 'package-x',      'label' => 'Unexpected plugin deletions' ],
                        [ 'icon' => 'hard-drive',     'label' => 'Log table size' ],
                    ];
                    foreach ( $checks as $c ) :
                    ?>
                    <div class="ap-health-check-item">
                        <i data-lucide="<?php echo esc_attr($c['icon']); ?>" style="width:14px;height:14px;color:#6366f1;flex-shrink:0"></i>
                        <span><?php echo esc_html($c['label']); ?></span>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

        </div>
    </div>
</div>

<?php // phpcs:enable WordPress.NamingConventions.PrefixAllGlobals ?>