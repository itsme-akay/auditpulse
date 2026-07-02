<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Sensor_System — tracks theme switches, WP core updates,
 * widget changes, nav menu changes, and bulk post actions.
 */
class Sensor_System {

    private static array $widgets_before = [];

    public function __construct() {
        // Theme switch
        add_action( 'switch_theme',                  [ $this, 'on_theme_switched' ],    10, 3 );
        add_action( 'after_setup_theme',             [ $this, 'on_theme_customized' ],  10 );

        // WP Core update
        add_action( '_core_updated_successfully',    [ $this, 'on_core_updated' ],      10, 1 );

        // Widget changes — capture before state, then compare after
        add_filter( 'pre_update_option_sidebars_widgets', [ $this, 'capture_widgets_before' ], 10, 2 );
        add_action( 'update_option_sidebars_widgets',     [ $this, 'on_widgets_changed' ],     10, 2 );

        // Nav menu changes
        add_action( 'wp_update_nav_menu',            [ $this, 'on_menu_updated' ],      10, 2 );
        add_action( 'wp_create_nav_menu',            [ $this, 'on_menu_created' ],      10, 2 );
        add_action( 'wp_delete_nav_menu',            [ $this, 'on_menu_deleted' ],      10, 1 );
        // menu item add/delete covered by wp_update_nav_menu (fires after all items saved)

        // Bulk actions on posts
        add_action( 'load-edit.php',                 [ $this, 'register_bulk_hooks' ] );

        // Media bulk delete
        add_action( 'delete_attachment',             [ $this, 'on_attachment_deleted' ], 10, 2 );
    }

    // ── Theme ──────────────────────────────────────────────

    public function on_theme_switched( string $new_name, WP_Theme $new_theme, WP_Theme $old_theme ): void {
        $actor = wp_get_current_user();
        AuditPulse_Logger::log( [
            'event_id'    => 6000,
            'event_type'  => 'system',
            'severity'    => 'high',
            'object_type' => 'theme',
            'object_id'   => 0,
            'object_name' => $new_name,
            'action'      => 'theme_switched',
            'message'     => AuditPulse_Logger::format_message(
                '%s switched the active theme from "%s" to "%s"',
                $actor->ID ? $actor->user_login : 'System',
                $old_theme->get( 'Name' ),
                $new_name
            ),
            'meta_data'   => [
                'old_theme'     => $old_theme->get( 'Name' ),
                'old_theme_ver' => $old_theme->get( 'Version' ),
                'new_theme'     => $new_name,
                'new_theme_ver' => $new_theme->get( 'Version' ),
            ],
        ] );
    }

    public function on_theme_customized(): void {
        // Intentionally empty — customizer saves tracked via settings sensor
    }

    // ── WP Core Update ─────────────────────────────────────

    public function on_core_updated( string $wp_version ): void {
        AuditPulse_Logger::log( [
            'event_id'    => 6001,
            'event_type'  => 'system',
            'severity'    => 'high',
            'object_type' => 'core',
            'object_id'   => 0,
            'object_name' => 'WordPress',
            'action'      => 'core_updated',
            'message'     => AuditPulse_Logger::format_message(
                'WordPress core was updated to version %s',
                $wp_version
            ),
            'meta_data'   => [ 'wp_version' => $wp_version ],
        ] );
    }

    // ── Widgets ────────────────────────────────────────────

    public function capture_widgets_before( mixed $value, mixed $old_value ): mixed {
        self::$widgets_before = is_array( $old_value ) ? $old_value : [];
        return $value;
    }

    public function on_widgets_changed( mixed $old_value, mixed $new_value ): void {
        // Skip if triggered automatically during theme switch (no active admin user action)
        if ( ! wp_doing_ajax() && ! ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) ) {
            // Check if this is from Appearance > Widgets page, not theme switch
            $referer = wp_get_referer();
            if ( $referer && strpos( $referer, 'widgets.php' ) === false && strpos( $referer, 'customize.php' ) === false ) {
                // Not from widgets page — likely theme switch side-effect, skip
                return;
            }
        }

        $actor = wp_get_current_user();

        // Detect added or removed widgets per sidebar
        $added   = [];
        $removed = [];
        $sidebars = array_unique( array_merge( array_keys( (array) $old_value ), array_keys( (array) $new_value ) ) );

        foreach ( $sidebars as $sidebar ) {
            $before = (array) ( $old_value[ $sidebar ] ?? [] );
            $after  = (array) ( $new_value[ $sidebar ] ?? [] );
            $added_widgets   = array_diff( $after, $before );
            $removed_widgets = array_diff( $before, $after );
            foreach ( $added_widgets as $w )   { $added[]   = "{$w} → {$sidebar}"; }
            foreach ( $removed_widgets as $w ) { $removed[] = "{$w} ← {$sidebar}"; }
        }

        if ( empty( $added ) && empty( $removed ) ) return;

        $summary = [];
        if ( $added )   { $summary[] = 'Added: ' . implode( ', ', array_slice( $added, 0, 3 ) ); }
        if ( $removed ) { $summary[] = 'Removed: ' . implode( ', ', array_slice( $removed, 0, 3 ) ); }

        AuditPulse_Logger::log( [
            'event_id'    => 6010,
            'event_type'  => 'system',
            'severity'    => 'medium',
            'object_type' => 'widget',
            'object_id'   => 0,
            'object_name' => 'Sidebar Widgets',
            'action'      => 'widgets_changed',
            'message'     => AuditPulse_Logger::format_message(
                '%s updated sidebar widgets. %s',
                $actor->ID ? $actor->user_login : 'System',
                implode( '. ', $summary )
            ),
            'meta_data'   => [ 'added' => $added, 'removed' => $removed ],
        ] );
    }

    // ── Nav Menus ──────────────────────────────────────────

    public function on_menu_updated( int $menu_id, array $menu_data ): void {
        // Skip if menu_id is 0 (WP sometimes fires this during menu creation before ID is set)
        if ( $menu_id <= 0 ) return;

        $actor = wp_get_current_user();
        $menu  = wp_get_nav_menu_object( $menu_id );

        // Count items to show in message
        $items = wp_get_nav_menu_items( $menu_id, [ 'update_post_term_cache' => false ] );
        $count = is_array( $items ) ? count( $items ) : 0;

        AuditPulse_Logger::log( [
            'event_id'    => 6020,
            'event_type'  => 'system',
            'severity'    => 'medium',
            'object_type' => 'nav_menu',
            'object_id'   => $menu_id,
            'object_name' => $menu ? $menu->name : "Menu #{$menu_id}",
            'action'      => 'menu_updated',
            'message'     => AuditPulse_Logger::format_message(
                '%s updated navigation menu "%s" (%d items)',
                $actor->ID ? $actor->user_login : 'System',
                $menu ? $menu->name : "Menu #{$menu_id}",
                $count
            ),
        ] );
    }

    public function on_menu_created( int $menu_id, array $menu_data ): void {
        // Skip auto-created menus during theme switch (no current user = WP doing it internally)
        $actor = wp_get_current_user();
        if ( ! $actor->ID ) return;

        $name  = sanitize_text_field( $menu_data['menu-name'] ?? "Menu #{$menu_id}" );
        AuditPulse_Logger::log( [
            'event_id'    => 6021,
            'event_type'  => 'system',
            'severity'    => 'low',
            'object_type' => 'nav_menu',
            'object_id'   => $menu_id,
            'object_name' => $name,
            'action'      => 'menu_created',
            'message'     => AuditPulse_Logger::format_message(
                '%s created a new navigation menu "%s"',
                $actor->ID ? $actor->user_login : 'System',
                $name
            ),
        ] );
    }

    public function on_menu_deleted( int $menu_id ): void {
        $actor = wp_get_current_user();
        AuditPulse_Logger::log( [
            'event_id'    => 6022,
            'event_type'  => 'system',
            'severity'    => 'medium',
            'object_type' => 'nav_menu',
            'object_id'   => $menu_id,
            'object_name' => "Menu #{$menu_id}",
            'action'      => 'menu_deleted',
            'message'     => AuditPulse_Logger::format_message(
                '%s deleted navigation menu #%d',
                $actor->ID ? $actor->user_login : 'System',
                $menu_id
            ),
        ] );
    }

    public function on_menu_item_added( int $menu_id, int $menu_item_db_id, array $args ): void {
        // Avoid spam — only log if called directly (not during bulk menu save)
        static $logged = false;
        if ( $logged ) return;
        $logged = true;
        add_action( 'shutdown', fn() => $logged = false );

        $actor = wp_get_current_user();
        $menu  = wp_get_nav_menu_object( $menu_id );
        $title = sanitize_text_field( $args['menu-item-title'] ?? "Item #{$menu_item_db_id}" );

        AuditPulse_Logger::log( [
            'event_id'    => 6023,
            'event_type'  => 'system',
            'severity'    => 'info',
            'object_type' => 'nav_menu',
            'object_id'   => $menu_id,
            'object_name' => $menu ? $menu->name : "Menu #{$menu_id}",
            'action'      => 'menu_item_added',
            'message'     => AuditPulse_Logger::format_message(
                '%s added item "%s" to menu "%s"',
                $actor->ID ? $actor->user_login : 'System',
                $title,
                $menu ? $menu->name : "Menu #{$menu_id}"
            ),
        ] );
    }

    public function on_menu_item_deleted( int $menu_item_db_id ): void {
        $actor = wp_get_current_user();
        $item  = get_post( $menu_item_db_id );
        AuditPulse_Logger::log( [
            'event_id'    => 6024,
            'event_type'  => 'system',
            'severity'    => 'info',
            'object_type' => 'nav_menu',
            'object_id'   => $menu_item_db_id,
            'object_name' => $item ? $item->post_title : "Item #{$menu_item_db_id}",
            'action'      => 'menu_item_deleted',
            'message'     => AuditPulse_Logger::format_message(
                '%s removed a menu item from navigation',
                $actor->ID ? $actor->user_login : 'System'
            ),
        ] );
    }

    // ── Bulk Actions ───────────────────────────────────────

    public function register_bulk_hooks(): void {
        add_filter( 'handle_bulk_actions-edit-post',       [ $this, 'on_bulk_posts' ], 10, 3 );
        add_filter( 'handle_bulk_actions-edit-page',       [ $this, 'on_bulk_posts' ], 10, 3 );
        add_filter( 'handle_bulk_actions-upload',          [ $this, 'on_bulk_media' ], 10, 3 );
    }

    public function on_bulk_posts( string $redirect_url, string $action, array $post_ids ): string {
        if ( empty( $post_ids ) ) return $redirect_url;
        $actor = wp_get_current_user();
        $count = count( $post_ids );

        $action_map = [
            'trash'   => [ 'bulk_trashed',    'trashed',    'high' ],
            'untrash' => [ 'bulk_restored',   'restored',   'medium' ],
            'delete'  => [ 'bulk_deleted',    'permanently deleted', 'high' ],
            'publish' => [ 'bulk_published',  'published',  'medium' ],
            'draft'   => [ 'bulk_drafted',    'moved to draft', 'low' ],
        ];

        if ( ! isset( $action_map[ $action ] ) ) return $redirect_url;
        [ $log_action, $verb, $severity ] = $action_map[ $action ];

        AuditPulse_Logger::log( [
            'event_id'    => 6030,
            'event_type'  => 'content',
            'severity'    => $severity,
            'object_type' => 'post',
            'object_id'   => 0,
            'object_name' => "{$count} posts",
            'action'      => $log_action,
            'message'     => AuditPulse_Logger::format_message(
                '%s bulk %s %d post(s) — IDs: %s',
                $actor->ID ? $actor->user_login : 'System',
                $verb,
                $count,
                implode( ', ', array_slice( $post_ids, 0, 10 ) ) . ( $count > 10 ? '…' : '' )
            ),
            'meta_data'   => [ 'post_ids' => array_slice( $post_ids, 0, 50 ), 'total' => $count ],
        ] );

        return $redirect_url;
    }

    public function on_bulk_media( string $redirect_url, string $action, array $post_ids ): string {
        if ( $action !== 'delete' || empty( $post_ids ) ) return $redirect_url;
        $actor = wp_get_current_user();
        $count = count( $post_ids );
        AuditPulse_Logger::log( [
            'event_id'    => 6031,
            'event_type'  => 'content',
            'severity'    => 'high',
            'object_type' => 'media',
            'object_id'   => 0,
            'object_name' => "{$count} media files",
            'action'      => 'bulk_media_deleted',
            'message'     => AuditPulse_Logger::format_message(
                '%s bulk deleted %d media file(s)',
                $actor->ID ? $actor->user_login : 'System',
                $count
            ),
            'meta_data'   => [ 'attachment_ids' => array_slice( $post_ids, 0, 50 ), 'total' => $count ],
        ] );
        return $redirect_url;
    }

    // ── Individual Media Delete ────────────────────────────

    public function on_attachment_deleted( int $post_id, WP_Post $post ): void {
        // Skip if it's a bulk delete — bulk hook already logs it
        if ( ! empty( $_POST['action'] ) && $_POST['action'] === 'delete' && ! empty( $_POST['media'] ) ) return; // phpcs:ignore WordPress.Security.NonceVerification

        $actor    = wp_get_current_user();
        $filename = basename( get_attached_file( $post_id ) ?: $post->post_title );
        AuditPulse_Logger::log( [
            'event_id'    => 6032,
            'event_type'  => 'content',
            'severity'    => 'medium',
            'object_type' => 'media',
            'object_id'   => $post_id,
            'object_name' => $filename ?: $post->post_title,
            'action'      => 'media_deleted',
            'message'     => AuditPulse_Logger::format_message(
                '%s permanently deleted media file "%s"',
                $actor->ID ? $actor->user_login : 'System',
                $filename ?: $post->post_title
            ),
        ] );
    }
}
