<?php
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals
if ( ! defined( 'ABSPATH' ) ) exit;
$active_tab = 'help';
?>
<div class="ap-app">
    <?php include AUDITPULSE_PATH . 'admin/views/partials/sidebar.php'; ?>
    <div class="ap-main">

        <div class="ap-topnav">
            <div class="ap-topnav-left">
                <span class="ap-topnav-title">Help &amp; Contact Us</span>
                <span class="ap-topnav-sub">— we're here to help</span>
            </div>
        </div>

        <div class="ap-content">

            <!-- Tab switcher -->
            <div class="ap-help-tabs">
                <button class="ap-help-tab active" data-tab="faq">
                    <i data-lucide="help-circle" class="ap-tab-icon"></i> FAQ
                </button>
                <button class="ap-help-tab" data-tab="contact">
                    <i data-lucide="mail" class="ap-tab-icon"></i> Contact Support
                </button>
                <button class="ap-help-tab" data-tab="feedback">
                    <i data-lucide="camera" class="ap-tab-icon"></i> Report Bug / Feedback
                </button>
                <button class="ap-help-tab" data-tab="sysinfo">
                    <i data-lucide="monitor" class="ap-tab-icon"></i> System Info
                </button>
            </div>

            <!-- FAQ -->
            <div class="ap-help-panel active" id="ap-tab-faq">

                <!-- Quick Start -->
                <div class="ap-page-card">
                    <div class="ap-page-card-head">
                        <div><h2>Quick Start Guide</h2><p>Get up and running in 4 steps.</p></div>
                    </div>
                    <div class="ap-help-steps">
                        <?php
                        $steps = [
                            [ 'label' => 'Register for Free Access',   'desc' => 'Go to <a href="' . esc_url(admin_url('admin.php?page=auditpulse-license')) . '">Free Access</a> and enter your name + email to activate AuditPulse.' ],
                            [ 'label' => 'Check the Activity Log',      'desc' => 'Every action appears in the <a href="' . esc_url(admin_url('admin.php?page=auditpulse')) . '">Activity Log</a> in real time.' ],
                            [ 'label' => 'Set Up Alert Rules',          'desc' => 'Go to <a href="' . esc_url(admin_url('admin.php?page=auditpulse-alerts')) . '">Alert Rules</a> and enable email notifications for critical events.' ],
                            [ 'label' => 'Configure What Gets Tracked', 'desc' => 'Use <a href="' . esc_url(admin_url('admin.php?page=auditpulse-events')) . '">Enable / Disable Events</a> to fine-tune what AuditPulse logs.' ],
                        ];
                        foreach ( $steps as $i => $step ) :
                        ?>
                        <div class="ap-help-step">
                            <div class="ap-step-num"><?php echo esc_html( $i + 1 ); ?></div>
                            <div>
                                <strong><?php echo esc_html( $step['label'] ); ?></strong>
                                <p><?php echo wp_kses( $step['desc'], [ 'a' => [ 'href' => [] ] ] ); ?></p>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="ap-page-card">
                    <div class="ap-page-card-head">
                        <div><h2>Frequently Asked Questions</h2></div>
                    </div>
                    <div class="ap-faq-list">
                        <?php
                        $faqs = [
                            [ 'q' => 'Does AuditPulse slow down my site?',
                              'a' => 'No. AuditPulse writes logs in the background using a dedicated database table and does not affect front-end page load speed.' ],
                            [ 'q' => 'How long are logs kept?',
                              'a' => 'By default 90 days. Change this in Settings → Log Retention.' ],
                            [ 'q' => 'Can I export logs?',
                              'a' => 'Yes — use the CSV button in the Activity Log to export all filtered events as a CSV file.' ],
                            [ 'q' => 'Why is the time showing incorrectly?',
                              'a' => 'Go to WordPress Settings → General → Timezone and set it to your local timezone (e.g. Asia/Kolkata).' ],
                            [ 'q' => 'Can I track WooCommerce events?',
                              'a' => 'Yes. AuditPulse tracks WooCommerce order status changes and product updates automatically when WooCommerce is active.' ],
                            [ 'q' => 'How do I roll back a post?',
                              'a' => 'Click "View" on any content event → scroll to Rollback / Revisions in the modal → click Restore on any version.' ],
                        ];
                        foreach ( $faqs as $faq ) :
                        ?>
                        <details class="ap-faq-item">
                            <summary><?php echo esc_html( $faq['q'] ); ?></summary>
                            <p><?php echo esc_html( $faq['a'] ); ?></p>
                        </details>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Contact Support -->
            <div class="ap-help-panel" id="ap-tab-contact">
                <div class="ap-page-card">
                    <div class="ap-page-card-head">
                        <div><h2>Contact Support</h2><p>Send us a message — we will reply within 24 hours.</p></div>
                    </div>

                    <div id="ap-c-msg" class="auditpulse-msg" style="display:none;margin-bottom:16px"></div>

                    <div class="ap-form-two-col">
                        <div class="ap-form-group">
                            <label>Your Name <span class="ap-required">*</span></label>
                            <input type="text" id="ap-c-name" class="ap-input"
                                   value="<?php echo esc_attr( wp_get_current_user()->display_name ); ?>"
                                   placeholder="Your full name" />
                        </div>
                        <div class="ap-form-group">
                            <label>Your Email <span class="ap-required">*</span></label>
                            <input type="email" id="ap-c-email" class="ap-input"
                                   value="<?php echo esc_attr( wp_get_current_user()->user_email ); ?>"
                                   placeholder="your@email.com" />
                        </div>
                    </div>
                    <div class="ap-form-group">
                        <label>Subject <span class="ap-required">*</span></label>
                        <input type="text" id="ap-c-subject" class="ap-input"
                               placeholder="e.g. Login tracking not working" />
                    </div>
                    <div class="ap-form-group">
                        <label>Message <span class="ap-required">*</span></label>
                        <textarea id="ap-c-message" class="ap-input ap-textarea" rows="6"
                                  placeholder="Describe your issue or question in detail…"></textarea>
                    </div>
                    <button class="ap-btn-primary ap-btn-lg" id="ap-c-submit">
                        <i data-lucide="send" class="ap-btn-icon"></i>
                        Send Message
                    </button>
                </div>
            </div>

            <!-- Bug Report / Feedback -->
            <div class="ap-help-panel" id="ap-tab-feedback">
                <div class="ap-page-card">
                    <div class="ap-page-card-head">
                        <div><h2>Report a Bug / Send Feedback</h2><p>Attach a screenshot and describe the issue — it helps us fix things faster.</p></div>
                    </div>

                    <div id="ap-fb-msg" class="auditpulse-msg" style="display:none;margin-bottom:16px"></div>

                    <div class="ap-form-two-col">
                        <div class="ap-form-group">
                            <label>Your Name <span class="ap-required">*</span></label>
                            <input type="text" id="ap-fb-name" class="ap-input"
                                   value="<?php echo esc_attr( wp_get_current_user()->display_name ); ?>" />
                        </div>
                        <div class="ap-form-group">
                            <label>Your Email <span class="ap-required">*</span></label>
                            <input type="email" id="ap-fb-email" class="ap-input"
                                   value="<?php echo esc_attr( wp_get_current_user()->user_email ); ?>" />
                        </div>
                    </div>
                    <div class="ap-form-group">
                        <label>Type</label>
                        <div class="ap-radio-group">
                            <label class="ap-radio-option active" data-val="bug">
                                <input type="radio" name="ap_fb_type" value="bug" checked> Bug Report
                            </label>
                            <label class="ap-radio-option" data-val="feature">
                                <input type="radio" name="ap_fb_type" value="feature"> Feature Request
                            </label>
                            <label class="ap-radio-option" data-val="other">
                                <input type="radio" name="ap_fb_type" value="other"> Other Feedback
                            </label>
                        </div>
                    </div>
                    <div class="ap-form-group">
                        <label>Description <span class="ap-required">*</span></label>
                        <textarea id="ap-fb-desc" class="ap-input ap-textarea" rows="5"
                                  placeholder="What did you expect? What happened instead?"></textarea>
                    </div>
                    <div class="ap-form-group">
                        <label>Steps to Reproduce <small>(optional)</small></label>
                        <textarea id="ap-fb-steps" class="ap-input ap-textarea" rows="3"
                                  placeholder="1. Go to...&#10;2. Click on...&#10;3. See error"></textarea>
                    </div>
                    <div class="ap-form-group">
                        <label>Attach Screenshot <small>(optional · PNG/JPG · max 5MB)</small></label>
                        <div class="ap-upload-area" id="ap-upload-area">
                            <i data-lucide="upload-cloud" class="ap-upload-icon"></i>
                            <span style="font-size:13px;color:#64748b">Click to upload or drag &amp; drop</span>
                            <small>PNG, JPG, GIF — max 5MB</small>
                            <input type="file" id="ap-fb-screenshot" accept="image/*"
                                   style="position:absolute;inset:0;opacity:0;cursor:pointer;width:100%;height:100%">
                        </div>
                        <div id="ap-upload-preview" style="display:none;margin-top:10px">
                            <img id="ap-upload-img" style="max-width:100%;max-height:200px;border-radius:8px;border:1px solid #e2e8f0;display:block">
                            <button type="button" id="ap-upload-remove" style="margin-top:8px;font-size:12px;color:#ef4444;background:none;border:none;cursor:pointer;padding:0">
                                <i data-lucide="trash-2" style="width:13px;height:13px;vertical-align:middle"></i>
                                Remove screenshot
                            </button>
                        </div>
                    </div>
                    <button class="ap-btn-primary ap-btn-lg" id="ap-fb-submit">
                        <i data-lucide="check-circle" class="ap-btn-icon"></i>
                        Submit Feedback
                    </button>
                </div>
            </div>

            <!-- System Info -->
            <div class="ap-help-panel" id="ap-tab-sysinfo">
                <div class="ap-page-card">
                    <div class="ap-page-card-head">
                        <div><h2>System Information</h2><p>Include this when reporting a bug — it helps us diagnose issues faster.</p></div>
                        <button class="ap-btn-ghost" id="ap-copy-sysinfo">
                            <i data-lucide="clipboard" class="ap-btn-icon"></i>Copy All
                        </button>
                    </div>
                    <div class="ap-sysinfo-box" id="ap-sysinfo">
                        <div class="ap-sysinfo-row"><span>AuditPulse Version</span><strong><?php echo esc_html(AUDITPULSE_VERSION); ?></strong></div>
                        <div class="ap-sysinfo-row"><span>WordPress Version</span><strong><?php echo esc_html(get_bloginfo('version')); ?></strong></div>
                        <div class="ap-sysinfo-row"><span>PHP Version</span><strong><?php echo esc_html(PHP_VERSION); ?></strong></div>
                        <div class="ap-sysinfo-row"><span>Active Theme</span><strong><?php echo esc_html(wp_get_theme()->get('Name')); ?></strong></div>
                        <div class="ap-sysinfo-row"><span>WordPress Timezone</span><strong><?php echo esc_html(wp_timezone_string()); ?></strong></div>
                        <div class="ap-sysinfo-row"><span>Total Log Entries</span><strong><?php echo esc_html(number_format(AuditPulse_DB::count_logs([]))); ?></strong></div>
                        <div class="ap-sysinfo-row"><span>Site URL</span><strong><?php echo esc_html(home_url()); ?></strong></div>
                        <div class="ap-sysinfo-row"><span>Admin Email</span><strong><?php echo esc_html(get_option('admin_email')); ?></strong></div>
                        <div class="ap-sysinfo-row"><span>WP Memory Limit</span><strong><?php echo esc_html(WP_MEMORY_LIMIT); ?></strong></div>
                        <div class="ap-sysinfo-row"><span>Max Upload Size</span><strong><?php echo esc_html(size_format(wp_max_upload_size())); ?></strong></div>
                    </div>
                </div>
            </div>

        </div><!-- .ap-content -->
    </div>
</div>

<?php // phpcs:enable WordPress.NamingConventions.PrefixAllGlobals ?>