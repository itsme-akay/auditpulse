<?php
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals
if ( ! defined( 'ABSPATH' ) ) exit;
$active_tab = 'events';

$disabled = get_option( 'auditpulse_disabled_events', [] );

$event_groups = [
    'Authentication' => [
        'auth_login_success' => [ 'label' => 'Successful Login',       'desc' => 'User logged in successfully.' ],
        'auth_login_failed'  => [ 'label' => 'Failed Login Attempt',   'desc' => 'Wrong password or username.' ],
        'auth_logout'        => [ 'label' => 'User Logout',            'desc' => 'User logged out.' ],
        'auth_password_reset'=> [ 'label' => 'Password Reset',         'desc' => 'User reset their password.' ],
    ],
    'Content' => [
        'content_published'  => [ 'label' => 'Post / Page Published',  'desc' => 'A post or page was published.' ],
        'content_modified'   => [ 'label' => 'Post / Page Edited',     'desc' => 'Title, content or slug changed.' ],
        'content_trashed'    => [ 'label' => 'Post / Page Trashed',   'desc' => 'Moved to trash.' ],
        'content_deleted'    => [ 'label' => 'Post / Page Deleted',    'desc' => 'Permanently deleted.' ],
        'content_opened'     => [ 'label' => 'Editor Opened',          'desc' => 'Post opened in block editor.' ],
        'content_viewed'     => [ 'label' => 'Post Viewed (frontend)', 'desc' => 'Logged-in user viewed a post.' ],
        'content_taxonomy'   => [ 'label' => 'Tags / Categories',     'desc' => 'Taxonomy terms changed on a post.' ],
    ],
    'Comments' => [
        'comment_added'      => [ 'label' => 'Comment Added',          'desc' => 'New comment posted.' ],
        'comment_edited'     => [ 'label' => 'Comment Edited',         'desc' => 'Existing comment modified.' ],
        'comment_deleted'    => [ 'label' => 'Comment Deleted',       'desc' => 'Comment permanently removed.' ],
        'comment_status'     => [ 'label' => 'Comment Status Change',  'desc' => 'Approved, unapproved, or spammed.' ],
    ],
    'Plugins & Themes' => [
        'plugin_activated'   => [ 'label' => 'Plugin Activated',       'desc' => 'A plugin was activated.' ],
        'plugin_deactivated' => [ 'label' => 'Plugin Deactivated',     'desc' => 'A plugin was deactivated.' ],
        'plugin_deleted'     => [ 'label' => 'Plugin Deleted',         'desc' => 'A plugin was permanently removed.' ],
        'plugin_updated'     => [ 'label' => 'Plugin Updated',         'desc' => 'A plugin was updated to a new version.' ],
        'theme_switched'     => [ 'label' => 'Theme Switched',         'desc' => 'Active theme was changed.' ],
    ],
    'Users' => [
        'user_created'       => [ 'label' => 'User Created',            'desc' => 'New user account registered.' ],
        'user_deleted'       => [ 'label' => 'User Deleted',            'desc' => 'User account removed.' ],
        'user_role_changed'  => [ 'label' => 'Role Changed',            'desc' => 'User role was promoted or demoted.' ],
        'user_email_changed' => [ 'label' => 'Email Changed',           'desc' => 'User profile email updated.' ],
    ],
    'System' => [
        'system_core_updated'   => [ 'label' => 'WP Core Updated',      'desc' => 'WordPress updated to a new version.' ],
        'system_widgets'        => [ 'label' => 'Widgets Changed',       'desc' => 'Sidebar widgets added or removed.' ],
        'system_menu'           => [ 'label' => 'Nav Menu Updated',      'desc' => 'Navigation menu saved.' ],
        'system_bulk'           => [ 'label' => 'Bulk Post Actions',     'desc' => 'Multiple posts trashed, deleted, or published at once.' ],
        'system_media_deleted'  => [ 'label' => 'Media Deleted',        'desc' => 'Media file permanently removed.' ],
    ],
    'Settings' => [
        'setting_general'    => [ 'label' => 'General Settings',       'desc' => 'Site title, URL, or admin email changed.' ],
        'setting_permalink'  => [ 'label' => 'Permalink Structure',    'desc' => 'URL structure was changed.' ],
        'setting_reading'    => [ 'label' => 'Reading Settings',       'desc' => 'Homepage or posts page changed.' ],
    ],
];
?>
<div class="ap-app">
    <?php include AUDITPULSE_PATH . 'admin/views/partials/sidebar.php'; ?>
    <div class="ap-main">

        <div class="ap-topnav">
            <div class="ap-topnav-left">
                <span class="ap-topnav-title">Enable / Disable Events</span>
                <span class="ap-topnav-sub">— choose what AuditPulse tracks</span>
            </div>
            <div class="ap-topnav-right">
                <button class="ap-btn-ghost" id="ap-events-enable-all">Enable All</button>
                <button class="ap-btn-ghost" id="ap-events-disable-all">Disable All</button>
            </div>
        </div>

        <div class="ap-content">

            <div id="ap-events-msg" class="auditpulse-msg" style="display:none"></div>

            <div class="ap-events-info">
                <p>Disabled events are completely ignored — no database writes, no performance impact. Enable only what you need.</p>
            </div>

            <?php foreach ( $event_groups as $group_name => $events ) : ?>
            <div class="ap-page-card ap-events-card">
                <div class="ap-events-group-head">
                    <h3><?php echo esc_html( $group_name ); ?></h3>
                    <span class="ap-events-count">
                        <?php
                        $enabled_count = count( array_filter( array_keys($events), fn($k) => ! in_array($k, (array)$disabled, true) ) );
                        echo esc_html( $enabled_count . ' / ' . count($events) . ' enabled' );
                        ?>
                    </span>
                </div>
                <div class="ap-events-grid">
                    <?php foreach ( $events as $key => $ev ) :
                        $is_enabled = ! in_array( $key, (array) $disabled, true );
                    ?>
                    <label class="ap-event-row <?php echo $is_enabled ? 'enabled' : 'disabled'; ?>" data-key="<?php echo esc_attr($key); ?>">
                        <div class="ap-event-info">
                            <strong><?php echo esc_html( $ev['label'] ); ?></strong>
                            <span><?php echo esc_html( $ev['desc'] ); ?></span>
                        </div>
                        <label class="ap-toggle">
                            <input type="checkbox" class="ap-event-toggle" name="events[]" value="<?php echo esc_attr($key); ?>" <?php checked($is_enabled); ?>>
                            <span class="ap-toggle-slider"></span>
                        </label>
                    </label>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endforeach; ?>

            <div style="padding:0 0 32px">
                <button class="ap-btn-primary" id="ap-events-save">Save Preferences</button>
            </div>

        </div>
    </div>
</div>

<?php // phpcs:enable WordPress.NamingConventions.PrefixAllGlobals ?>