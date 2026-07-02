<?php
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals
if ( ! defined( 'ABSPATH' ) ) exit;
$active_tab = 'about';
?>
<div class="ap-app">
    <?php include AUDITPULSE_PATH . 'admin/views/partials/sidebar.php'; ?>
    <div class="ap-main">

        <div class="ap-topnav">
            <div class="ap-topnav-left">
                <span class="ap-topnav-title">About</span>
                <span class="ap-topnav-sub">— developer &amp; plugin information</span>
            </div>
        </div>

        <div class="ap-content">

            <!-- Tab switcher -->
            <div class="ap-help-tabs">
                <button class="ap-help-tab active" data-tab="developer">
                    <i data-lucide="user" class="ap-tab-icon"></i> About Developer
                </button>
                <button class="ap-help-tab" data-tab="plugin">
                    <i data-lucide="activity" class="ap-about-licon"></i> About AuditPulse
                </button>
                <button class="ap-help-tab" data-tab="compare">
                    <i data-lucide="bar-chart-2" class="ap-tab-icon"></i> Compare Plugins
                </button>
                <button class="ap-help-tab" data-tab="growth">
                    <i data-lucide="trending-up" class="ap-tab-icon"></i> Growth Strategies
                </button>
            </div>

            <!-- ── About Developer ── -->
            <div class="ap-help-panel active" id="ap-tab-developer">

                <!-- Hero card -->
                <div class="ap-dev-hero">
                    <div class="ap-dev-avatar">AK</div>
                    <div class="ap-dev-info">
                        <h2>Ajay K.</h2>
                        <p class="ap-dev-role">WordPress developer</p>
                        <div class="ap-about-tags">
                            <span>WordPress</span>
                            <span>PHP</span>
                            <span>JavaScript</span>
                            <span>Plugin Dev</span>
                        </div>
                    </div>
                </div>

                <!-- Bio -->
                <div class="ap-about-grid">
                    <div class="ap-page-card">
                        <div class="ap-page-card-head">
                            <div><h2>Why I built this</h2></div>
                        </div>
                        <p class="ap-about-para">
                            I do plugin and theme work on WordPress sites for clients, and I kept hitting the same wall:
                            something would change on a site and there was no way to tell who did it or when.
                        </p>
                        <p class="ap-about-para">
                            AuditPulse is the tool I wanted for that. It's still early — I'll keep adding to it
                            based on what actually turns out to be useful once people are using it.
                        </p>
                    </div>

                    <div class="ap-page-card">
                        <div class="ap-page-card-head">
                            <div><h2>Get in touch</h2></div>
                        </div>
                        <p class="ap-about-para">
                            If something's broken, missing, or just doesn't make sense, use the Help &amp; Contact page.
                            I read every message that comes through there myself.
                        </p>
                        <a href="<?php echo esc_url(admin_url('admin.php?page=auditpulse-help')); ?>" class="ap-btn-primary">
                            <i data-lucide="send" class="ap-btn-icon"></i>
                            Contact
                        </a>
                    </div>
                </div>

            </div>

            <!-- ── Trust Badges (shown on both About tabs) ── -->
            <div class="ap-trust-bar">
                <div class="ap-trust-badge">Free</div>
                <div class="ap-trust-badge">No data sent externally</div>
                <div class="ap-trust-badge">GPL-2.0</div>
            </div>

            <!-- ── About AuditPulse ── -->
            <div class="ap-help-panel" id="ap-tab-plugin">

                <!-- Plugin hero -->
                <div class="ap-plugin-hero">
                    <div class="ap-plugin-hero-icon">
                        <i data-lucide="activity" class="ap-about-licon"></i>
                    </div>
                    <div>
                        <h2>AuditPulse</h2>
                        <p>Activity Log &amp; Site Monitor</p>
                        <p class="ap-plugin-tagline">"Know your site. Before it's too late."</p>
                    </div>
                    <div class="ap-plugin-hero-badges">
                        <span>v<?php echo esc_html(AUDITPULSE_VERSION); ?></span>
                        <span>GPL-2.0+</span>
                        <span>WP 6.0+</span>
                        <span>PHP 8.0+</span>
                    </div>
                </div>

                <div class="ap-about-grid">
                    <div class="ap-page-card">
                        <div class="ap-page-card-head">
                            <div><h2>What it does</h2></div>
                        </div>
                        <p class="ap-about-para">
                            Logs the stuff that happens on your site — logins, content edits, plugin changes, user actions,
                            theme switches.
                        </p>
                        <p class="ap-about-para">
                            Each entry records who did it, when, from which IP, and what actually changed.
                            Alert rules can email or Slack you when something specific happens.
                        </p>

                        <div class="ap-feature-list">
                            <?php
                            $features = [
                                [ 'icon' => 'dashicons-list-view',     'label' => 'Activity log',             'desc' => 'Logins, content, plugins, users, settings, and more' ],
                                [ 'icon' => 'dashicons-bell',          'label' => 'Alert rules',              'desc' => 'Email or Slack notifications for specific events' ],
                                [ 'icon' => 'dashicons-media-text',    'label' => 'Content diff viewer',      'desc' => 'See exactly what changed in each edit' ],
                                [ 'icon' => 'dashicons-backup',        'label' => 'Rollback',                 'desc' => 'Restore a post to a previous revision' ],
                                [ 'icon' => 'dashicons-download',      'label' => 'CSV export',               'desc' => 'Export filtered logs' ],
                            ];
                            foreach ( $features as $f ) :
                            ?>
                            <div class="ap-feature-item">
                                <span class="dashicons <?php echo esc_attr($f['icon']); ?> ap-feature-icon"></span>
                                <div>
                                    <strong><?php echo esc_html($f['label']); ?></strong>
                                    <span><?php echo esc_html($f['desc']); ?></span>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="ap-page-card">
                        <div class="ap-page-card-head">
                            <div><h2>Plugin Stats</h2></div>
                        </div>
                        <div class="ap-about-meta-grid">
                            <div class="ap-about-meta-item">
                                <span>Version</span>
                                <strong><?php echo esc_html(AUDITPULSE_VERSION); ?></strong>
                            </div>
                            <div class="ap-about-meta-item">
                                <span>License</span>
                                <strong>GPL-2.0+</strong>
                            </div>
                            <div class="ap-about-meta-item">
                                <span>Requires WP</span>
                                <strong>6.0+</strong>
                            </div>
                            <div class="ap-about-meta-item">
                                <span>Requires PHP</span>
                                <strong>8.0+</strong>
                            </div>
                            <div class="ap-about-meta-item">
                                <span>Events Logged</span>
                                <strong><?php echo esc_html(number_format(AuditPulse_DB::count_logs([]))); ?></strong>
                            </div>
                            <div class="ap-about-meta-item">
                                <span>Active Since</span>
                                <strong><?php
                                    global $wpdb;
                                    $first = $wpdb->get_var("SELECT created_at FROM {$wpdb->prefix}auditpulse_logs ORDER BY id ASC LIMIT 1"); // phpcs:ignore
                                    echo $first ? esc_html( gmdate( 'M Y', strtotime( $first ) ) ) : '—';
                                ?></strong>
                            </div>
                        </div>

                        <div class="ap-page-card-head" style="margin-top:24px;margin-bottom:12px;padding-top:20px;border-top:1px solid #f1f5f9">
                            <div><h2>Changelog</h2></div>
                        </div>
                        <div class="ap-changelog">
                            <div class="ap-changelog-item">
                                <div class="ap-changelog-version">
                                    <span class="ap-version-badge current">v1.0.0</span>
                                    <span class="ap-changelog-date">June 2026</span>
                                </div>
                                <ul>
                                    <li>Initial release — Auth, Content, Plugin, User, Settings tracking</li>
                                    <li>Phase 2 — Comments, Theme, Core, Widgets, Menu, Bulk actions</li>
                                    <li>Phase 3 — Alert Rules, Settings UI, Notifications, IP Rules</li>
                                    <li>Help &amp; Contact, Feedback form, Enable/Disable Events</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Footer strip -->
                <div class="ap-about-footer-card">
                    <i data-lucide="activity" class="ap-about-licon"></i>
                    <div>
                        <strong>AuditPulse — Activity Log &amp; Site Monitor</strong>
                        <span>Built by Ajay K. · Version <?php echo esc_html(AUDITPULSE_VERSION); ?> · <?php echo esc_html( gmdate('Y') ); ?></span>
                    </div>
                </div>

            </div>

            <!-- ── Compare Plugins ── -->
            <div class="ap-help-panel" id="ap-tab-compare">

                <div class="ap-page-card" style="margin-bottom:20px">
                    <div class="ap-page-card-head">
                        <div><h2>What AuditPulse Includes</h2></div>
                    </div>
                    <p class="ap-about-para">Every feature below is included free, with no paid tier or upgrade required.</p>

                    <div class="ap-compare-wrapper">
                    <table class="ap-compare-table">
                        <thead>
                            <tr>
                                <th class="ap-compare-feature-col">Feature</th>
                                <th class="ap-compare-us"><span>AuditPulse</span></th>
                                <th>Typically free elsewhere</th>
                                <th>Often paid-tier elsewhere</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php
                        $rows = [
                            [ 'Login & auth tracking',       true, true,  false ],
                            [ 'Content edit tracking',       true, true,  false ],
                            [ 'Plugin/theme event tracking', true, true,  false ],
                            [ 'User & role change tracking', true, true,  false ],
                            [ 'Content diff viewer',         true, false, true  ],
                            [ 'Email alert rules',           true, false, true  ],
                            [ 'Slack notifications',         true, false, true  ],
                            [ 'IP watch / block / whitelist',true, false, true  ],
                            [ 'Weekly email report',         true, false, true  ],
                            [ 'WooCommerce tracking',        true, false, true  ],
                            [ 'CSV export',                  true, false, true  ],
                            [ 'Site health report',          true, false, true  ],
                            [ 'Log retention control',       true, false, true  ],
                        ];
                        foreach ( $rows as $row ) :
                            [ $feature, $us, $free_elsewhere, $paid_elsewhere ] = $row;
                            ?>
                            <tr>
                                <td class="ap-compare-feature"><?php echo esc_html( $feature ); ?></td>
                                <td class="ap-compare-us"><?php echo $us ? 'Included' : '—'; ?></td>
                                <td><?php echo $free_elsewhere ? 'Often included' : '—'; ?></td>
                                <td><?php echo $paid_elsewhere ? 'Often locked to a paid tier' : '—'; ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                    </div>
                    <p class="ap-compare-note">
                        General pattern based on publicly listed feature pages of other WordPress activity log plugins.
                        Pricing and feature tiers change over time — always check a plugin's own page for current details.
                    </p>

                    <div class="ap-trust-checklist" style="margin-top:18px">
                        <div class="ap-trust-check">Login &amp; auth tracking</div>
                        <div class="ap-trust-check">Content edit tracking</div>
                        <div class="ap-trust-check">Plugin/theme event tracking</div>
                        <div class="ap-trust-check">User &amp; role change tracking</div>
                        <div class="ap-trust-check">Content diff viewer</div>
                        <div class="ap-trust-check">Email &amp; Slack alert rules</div>
                        <div class="ap-trust-check">IP watch / block / whitelist</div>
                        <div class="ap-trust-check">Weekly email report</div>
                        <div class="ap-trust-check">WooCommerce tracking</div>
                        <div class="ap-trust-check">CSV export</div>
                        <div class="ap-trust-check">Built-in site health report</div>
                        <div class="ap-trust-check">Log retention control</div>
                        <div class="ap-trust-check">Zero external API calls</div>
                    </div>
                </div>

                <!-- Notes -->
                <div class="ap-about-grid">
                    <div class="ap-page-card">
                        <div class="ap-page-card-head"><div><h2>A few things worth knowing</h2></div></div>
                        <div class="ap-reason-list">
                            <div class="ap-reason-item">
                                <div>
                                    <strong>No paid tier</strong>
                                    <p>Nothing is held back behind a "Pro" version. What you see is what you get.</p>
                                </div>
                            </div>
                            <div class="ap-reason-item">
                                <div>
                                    <strong>Content diff viewer</strong>
                                    <p>Side-by-side comparison of what changed in a post edit.</p>
                                </div>
                            </div>
                            <div class="ap-reason-item">
                                <div>
                                    <strong>Alert rules</strong>
                                    <p>Set a rule for an event type, get an email or Slack message when it fires.</p>
                                </div>
                            </div>
                            <div class="ap-reason-item">
                                <div>
                                    <strong>IP rules</strong>
                                    <p>Watch, whitelist, or block IPs from the same dashboard.</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="ap-page-card">
                        <div class="ap-page-card-head"><div><h2>Technical notes</h2></div></div>
                        <div class="ap-trust-checklist">
                            <div class="ap-trust-check">GPL-2.0 licensed</div>
                            <div class="ap-trust-check">No external API calls</div>
                            <div class="ap-trust-check">Data stays in your own database</div>
                            <div class="ap-trust-check">WordPress 6.0+, PHP 8.0+</div>
                        </div>
                    </div>
                </div>

            <!-- ── Growth Strategies ── -->
            <div class="ap-help-panel" id="ap-tab-growth">

                <div class="ap-page-card" style="margin-bottom:20px">
                    <div class="ap-page-card-head">
                        <div><h2>How to Get More Downloads</h2></div>
                    </div>
                    <p class="ap-about-para">7 proven strategies to grow AuditPulse downloads on WordPress.org and beyond.</p>

                    <div class="ap-growth-list">

                        <div class="ap-growth-item">
                            <div class="ap-growth-num">1</div>
                            <div class="ap-growth-body">
                                <strong>Reply to Every WP.org Support Thread Within 24 Hours</strong>
                                <p>The Support tab on WordPress.org shows your response rate publicly. A high response rate improves your plugin's search ranking. Set a daily reminder to check: <a href="https://wordpress.org/support/plugin/auditpulse/" target="_blank" rel="noopener">wordpress.org/support/plugin/auditpulse</a></p>
                            </div>
                        </div>

                        <div class="ap-growth-item">
                            <div class="ap-growth-num">2</div>
                            <div class="ap-growth-body">
                                <strong>Ask Users to Leave a Review (After 7 Days)</strong>
                                <p>Add a subtle admin notice that appears 7 days after activation: "Enjoying AuditPulse? A 5-star review takes 30 seconds and helps others find it." Link directly to: <a href="https://wordpress.org/support/plugin/auditpulse/reviews/#new-post" target="_blank" rel="noopener">Leave a Review ↗</a></p>
                            </div>
                        </div>

                        <div class="ap-growth-item">
                            <div class="ap-growth-num">3</div>
                            <div class="ap-growth-body">
                                <strong>Write Comparison Blog Posts</strong>
                                <p>Publish articles like "AuditPulse vs WP Activity Log: Why Switch?" on your blog at <strong>crestvox.com</strong>. These rank well on Google because people actively search plugin comparisons before installing. Target keywords: "free wordpress activity log plugin", "wp activity log alternative".</p>
                            </div>
                        </div>

                        <div class="ap-growth-item">
                            <div class="ap-growth-num">4</div>
                            <div class="ap-growth-body">
                                <strong>Post a YouTube Short Demo (60 seconds)</strong>
                                <p>Record a 60-second screen recording showing: logs dashboard → alert rule setup → email received. Share in WordPress Facebook groups and Reddit. Video content converts far better than text for plugin discovery.</p>
                            </div>
                        </div>

                        <div class="ap-growth-item">
                            <div class="ap-growth-num">5</div>
                            <div class="ap-growth-body">
                                <strong>Get Listed on WP Hive, WP Tavern &amp; WPBeginner</strong>
                                <p>Contact these sites with a short pitch: "I just released a 100% free activity log plugin with features competitors charge $99/year for." WP Hive auto-indexes WP.org plugins. WP Tavern and WPBeginner run "new plugin" roundups.</p>
                            </div>
                        </div>

                        <div class="ap-growth-item">
                            <div class="ap-growth-num">6</div>
                            <div class="ap-growth-body">
                                <strong>Post on Reddit r/Wordpress</strong>
                                <p>Share a genuine "I built this free plugin" post on <strong>r/Wordpress</strong>. The WordPress community strongly supports free, indie-built tools. Be honest about it being new — include a screenshot of the dashboard. Expect 500–2000 profile views and real installs.</p>
                            </div>
                        </div>

                        <div class="ap-growth-item">
                            <div class="ap-growth-num">7</div>
                            <div class="ap-growth-body">
                                <strong>Build Reputation on WP.org Support Forums</strong>
                                <p>Answer genuinely helpful questions about WordPress, activity logs, security, etc. on the support forums. Do not mention or link AuditPulse in those replies — the Forum Guidelines prohibit advertising your own plugin in unrelated threads. Helpful, unbranded participation builds trust in the community over time, which indirectly benefits your reputation as a developer.</p>
                            </div>
                        </div>

                    </div>
                </div>

                <div class="ap-about-grid">
                    <div class="ap-page-card">
                        <div class="ap-page-card-head"><div><h2>Quick Links</h2></div></div>
                        <div class="ap-growth-links">
                            <a href="https://wordpress.org/plugins/auditpulse/" target="_blank" rel="noopener" class="ap-growth-link">
                                <i data-lucide="external-link" style="width:14px;height:14px"></i>
                                WP.org Plugin Page
                            </a>
                            <a href="https://wordpress.org/support/plugin/auditpulse/" target="_blank" rel="noopener" class="ap-growth-link">
                                <i data-lucide="message-circle" style="width:14px;height:14px"></i>
                                Support Forum
                            </a>
                            <a href="https://wordpress.org/support/plugin/auditpulse/reviews/#new-post" target="_blank" rel="noopener" class="ap-growth-link ap-growth-link-primary">
                                <i data-lucide="star" style="width:14px;height:14px"></i>
                                Leave a Review ★
                            </a>
                            <a href="https://www.reddit.com/r/Wordpress/" target="_blank" rel="noopener" class="ap-growth-link">
                                <i data-lucide="users" style="width:14px;height:14px"></i>
                                r/Wordpress
                            </a>
                        </div>
                    </div>

                    <div class="ap-page-card">
                        <div class="ap-page-card-head"><div><h2>Target Keywords</h2></div></div>
                        <p class="ap-about-para" style="font-size:12px;margin-bottom:12px">Use these in your blog posts, plugin description, and YouTube titles:</p>
                        <div class="ap-keyword-tags">
                            <span>wordpress activity log</span>
                            <span>free activity log plugin</span>
                            <span>wp activity log alternative</span>
                            <span>wordpress audit trail</span>
                            <span>who deleted my post wordpress</span>
                            <span>track user actions wordpress</span>
                            <span>wordpress security log</span>
                            <span>failed login tracker wordpress</span>
                        </div>
                    </div>
                </div>

            </div>

            </div>

        </div>
    </div>
</div>

<?php // phpcs:enable WordPress.NamingConventions.PrefixAllGlobals ?>