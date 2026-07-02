<?php
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals
if ( ! defined( 'ABSPATH' ) ) exit;
$active_tab = 'settings';

$retention     = get_option( 'auditpulse_retention_days', 90 );
$track_roles   = get_option( 'auditpulse_track_roles', [ 'administrator', 'editor', 'author' ] );
$exclude_types = get_option( 'auditpulse_exclude_post_types', [] );
$log_404       = get_option( 'auditpulse_log_404', '0' );
$log_search    = get_option( 'auditpulse_log_search', '0' );

$all_roles      = wp_roles()->roles;
$all_post_types = get_post_types( [ 'public' => true ], 'objects' );
?>
<div class="ap-app">
    <?php include AUDITPULSE_PATH . 'admin/views/partials/sidebar.php'; ?>
    <div class="ap-main">

        <div class="ap-topnav">
            <div class="ap-topnav-left">
                <span class="ap-topnav-title">Settings</span>
                <span class="ap-topnav-sub">— configure what AuditPulse tracks</span>
            </div>
        </div>

        <div class="ap-content">
            <div id="ap-settings-msg" class="auditpulse-msg" style="display:none"></div>

            <!-- Log Retention -->
            <div class="ap-page-card">
                <div class="ap-page-card-head">
                    <div>
                        <h2>Log Retention</h2>
                        <p>Older logs are automatically deleted by the daily cleanup job.</p>
                    </div>
                </div>
                <div class="ap-form-row">
                    <label>Keep logs for</label>
                    <select id="ap-retention" class="ap-input ap-input-sm">
                        <?php foreach ( [7,14,30,60,90,180,365] as $d ) : ?>
                            <option value="<?php echo esc_attr( $d ); ?>" <?php selected( $retention, $d ); ?>><?php echo esc_html( $d ); ?> days</option>
                        <?php endforeach; ?>
                    </select>
                    <span style="color:#64748b;font-size:13px">Current: <strong><?php echo esc_html($retention); ?> days</strong></span>
                </div>
            </div>

            <!-- Track by Role -->
            <div class="ap-page-card">
                <div class="ap-page-card-head">
                    <div>
                        <h2>Track User Roles</h2>
                        <p>Only log events from users with these roles. Uncheck roles you don't want tracked.</p>
                    </div>
                </div>
                <div class="ap-checkbox-grid" id="ap-roles-grid">
                    <?php foreach ( $all_roles as $slug => $role ) :
                        $checked = in_array( $slug, (array) $track_roles, true );
                    ?>
                    <label class="ap-checkbox-row">
                        <input type="checkbox" name="track_roles[]" value="<?php echo esc_attr($slug); ?>" <?php checked($checked); ?>>
                        <span><?php echo esc_html( $role['name'] ); ?></span>
                        <small><?php echo esc_html($slug); ?></small>
                    </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Exclude Post Types -->
            <div class="ap-page-card">
                <div class="ap-page-card-head">
                    <div>
                        <h2>Exclude Post Types</h2>
                        <p>Content changes to these post types will not be logged.</p>
                    </div>
                </div>
                <div class="ap-checkbox-grid">
                    <?php foreach ( $all_post_types as $slug => $pt ) :
                        $checked = in_array( $slug, (array) $exclude_types, true );
                    ?>
                    <label class="ap-checkbox-row">
                        <input type="checkbox" name="exclude_post_types[]" value="<?php echo esc_attr($slug); ?>" <?php checked($checked); ?>>
                        <span><?php echo esc_html( $pt->label ); ?></span>
                        <small><?php echo esc_html($slug); ?></small>
                    </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Extra Tracking -->
            <div class="ap-page-card">
                <div class="ap-page-card-head">
                    <div>
                        <h2>Extra Tracking</h2>
                        <p>These generate more log volume — enable only if needed.</p>
                    </div>
                </div>
                <div class="ap-toggle-rows">
                    <div class="ap-toggle-row">
                        <div>
                            <strong>Log 404 errors</strong>
                            <p>Track every 404 page hit by logged-in users.</p>
                        </div>
                        <label class="ap-toggle">
                            <input type="checkbox" id="ap-log-404" <?php checked( $log_404, '1' ); ?>>
                            <span class="ap-toggle-slider"></span>
                        </label>
                    </div>
                    <div class="ap-toggle-row">
                        <div>
                            <strong>Log search queries</strong>
                            <p>Track every search term used on the site.</p>
                        </div>
                        <label class="ap-toggle">
                            <input type="checkbox" id="ap-log-search" <?php checked( $log_search, '1' ); ?>>
                            <span class="ap-toggle-slider"></span>
                        </label>
                    </div>
                </div>
            </div>

            <div style="padding:0 0 32px">
                <button class="ap-btn-primary" id="ap-settings-save">Save Settings</button>
            </div>

        </div>
    </div>
</div>

<?php // phpcs:enable WordPress.NamingConventions.PrefixAllGlobals ?>