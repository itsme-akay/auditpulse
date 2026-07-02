<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class Sensor_Content {

    private static array $pre_save    = [];
    private static array $logged_new  = []; // prevent duplicate new-post logs

    private static array $terms_before = []; // capture terms before save

    public function __construct() {
        add_action( 'transition_post_status', [ $this, 'on_post_status_change' ], 10, 3 );
        add_action( 'pre_post_update',        [ $this, 'capture_pre_save' ],       10, 2 );
        add_action( 'post_updated',           [ $this, 'on_post_updated' ],        10, 3 );
        add_action( 'before_delete_post',     [ $this, 'on_post_deleted' ],        10, 2 );
        add_action( 'add_attachment',         [ $this, 'on_media_uploaded' ] );
        add_action( 'delete_attachment',      [ $this, 'on_media_deleted' ] );
        add_action( 'save_post',              [ $this, 'on_save_post' ],           20, 3 );
        // Taxonomy changes
        add_action( 'pre_post_update',        [ $this, 'capture_terms_before' ],   5,  1 );
        add_action( 'set_object_terms',       [ $this, 'on_terms_changed' ],       10, 6 );
        // Post opened for editing (admin screen)
        add_action( 'current_screen',         [ $this, 'on_post_editor_opened' ] );
        // Post viewed on frontend by logged-in user
        add_action( 'wp',                     [ $this, 'on_post_viewed_frontend' ] );
    }

    // ── Capture terms before save ─────────────────────────────
    public function capture_terms_before( int $post_id ): void {
        $post = get_post( $post_id );
        if ( ! $post || ! in_array( $post->post_type, [ 'post', 'page' ], true ) ) return;
        foreach ( [ 'category', 'post_tag' ] as $tax ) {
            $terms = get_the_terms( $post_id, $tax );
            self::$terms_before[ $post_id ][ $tax ] = $terms ? wp_list_pluck( $terms, 'name' ) : [];
        }
    }

    // ── Track taxonomy changes ────────────────────────────────
    public function on_terms_changed( int $object_id, array $terms, array $tt_ids, string $taxonomy, bool $append, array $old_tt_ids ): void {
        if ( ! in_array( $taxonomy, [ 'category', 'post_tag' ], true ) ) return;
        $post = get_post( $object_id );
        if ( ! $post || ! in_array( $post->post_type, [ 'post', 'page' ], true ) ) return;
        if ( wp_is_post_revision( $object_id ) ) return;

        $before_names = self::$terms_before[ $object_id ][ $taxonomy ] ?? [];
        $after_terms  = get_the_terms( $object_id, $taxonomy );
        $after_names  = $after_terms ? wp_list_pluck( $after_terms, 'name' ) : [];

        $added   = array_diff( $after_names, $before_names );
        $removed = array_diff( $before_names, $after_names );

        if ( empty( $added ) && empty( $removed ) ) return;

        $tax_label = $taxonomy === 'category' ? 'Categories' : 'Tags';
        $user      = wp_get_current_user();
        $title     = $post->post_title ?: '(no title)';
        $changes   = [];
        if ( $added )   $changes[] = sprintf( '%s added: %s', $tax_label, implode( ', ', $added ) );
        if ( $removed ) $changes[] = sprintf( '%s removed: %s', $tax_label, implode( ', ', $removed ) );

        // Deduplicate — only log once per post+taxonomy per request
        $uid = 'tax_' . $object_id . '_' . $taxonomy . '_' . md5( implode( ',', $changes ) );
        if ( isset( self::$logged_new[ $uid ] ) ) return;
        self::$logged_new[ $uid ] = true;

        AuditPulse_Logger::log( [
            'event_id'    => 2030,
            'event_type'  => 'content',
            'severity'    => 'info',
            'object_type' => $post->post_type,
            'object_id'   => $object_id,
            'object_name' => $title,
            'action'      => 'taxonomy_changed',
            'message'     => sprintf( '%s changed %s on "%s" — %s', $user->user_login, $tax_label, $title, implode( '; ', $changes ) ),
            'meta_data'   => [
                'taxonomy'      => $taxonomy,
                'changes'       => $changes,
                'terms_before'  => array_values( $before_names ),
                'terms_after'   => array_values( $after_names ),
                'post_url'      => get_permalink( $object_id ) ?: '',
            ],
        ] );
    }

    // ── Capture pre-save state ────────────────────────────────
    public function capture_pre_save( int $post_id, array $data ): void {
        $post = get_post( $post_id );
        if ( ! $post ) return;
        self::$pre_save[ $post_id ] = [
            'title'   => $post->post_title,
            'status'  => $post->post_status,
            'slug'    => $post->post_name,
            'content' => $post->post_content,
            'excerpt' => $post->post_excerpt,
            'password'=> $post->post_password,
        ];
    }

    // ── Track CPT saves (product, portfolio, etc.) ────────────
    public function on_save_post( int $post_id, WP_Post $post, bool $update ): void {
        if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) return;
        // Only track CPTs — posts/pages handled by other hooks
        if ( in_array( $post->post_type, [ 'post', 'page', 'attachment', 'revision', 'nav_menu_item', 'custom_css', 'customize_changeset' ], true ) ) return;
        if ( $post->post_status === 'auto-draft' || $post->post_status === 'inherit' ) return;

        $user   = wp_get_current_user();
        $label  = get_post_type_object( $post->post_type )->labels->singular_name ?? ucfirst( $post->post_type );
        $title  = $post->post_title ?: '(no title)';
        $action = $update ? 'modified' : 'created';

        AuditPulse_Logger::log( [
            'event_id'    => 2020,
            'event_type'  => 'content',
            'severity'    => 'info',
            'object_type' => $post->post_type,
            'object_id'   => $post_id,
            'object_name' => $title,
            'action'      => $action,
            'message'     => sprintf(
                '%s %s the %s "%s" (status: %s)',
                $user->user_login, $action, $label, $title, $post->post_status
            ),
        ] );
    }

    // ── Detect what changed on any edit ──────────────────────
    public function on_post_updated( int $post_id, WP_Post $after, WP_Post $before ): void {
        if ( wp_is_post_revision( $post_id ) ) return;
        if ( ! in_array( $after->post_type, [ 'post', 'page' ], true ) ) return;
        // Skip status transitions (handled by on_post_status_change)
        if ( $before->post_status !== $after->post_status ) return;
        // Skip brand-new posts
        if ( in_array( $before->post_status, [ 'new', 'auto-draft' ], true ) ) return;

        $user  = wp_get_current_user();
        $type  = ucfirst( $after->post_type );
        $title = $after->post_title ?: __( '(no title)', 'auditpulse-activity-log-site-monitor' );

        $changes = [];
        $impacts = [];

        if ( $before->post_title !== $after->post_title ) {
            $changes[] = sprintf( 'Title: "%s" → "%s"', $before->post_title, $after->post_title );
            $impacts[] = 'Title change may affect SEO. Check slug too.';
        }
        if ( $before->post_name !== $after->post_name ) {
            $changes[] = sprintf( 'Slug: "%s" → "%s"', $before->post_name, $after->post_name );
            $impacts[] = 'Slug change BREAKS existing URLs — add a 301 redirect immediately.';
        }
        if ( $before->post_content !== $after->post_content ) {
            $w_before  = str_word_count( wp_strip_all_tags( $before->post_content ) );
            $w_after   = str_word_count( wp_strip_all_tags( $after->post_content ) );
            $word_diff = $w_after - $w_before;
            $dir       = $word_diff >= 0 ? '+' . $word_diff : (string) $word_diff;
            $changes[] = sprintf( 'Content edited (%s words, %d → %d)', $dir, $w_before, $w_after );
            $impacts[] = $after->post_status === 'publish'
                ? 'Content change is LIVE — all visitors see it immediately.'
                : 'Draft updated — not visible publicly yet.';
        }
        if ( $before->post_excerpt !== $after->post_excerpt ) {
            $changes[] = 'Excerpt updated';
        }
        if ( trim( $before->post_password ) !== trim( $after->post_password ) ) {
            $changes[] = $after->post_password ? 'Password protection ADDED' : 'Password protection REMOVED';
            $impacts[] = $after->post_password
                ? 'Post is now password-protected — public visitors cannot read it.'
                : 'Password removed — content is now publicly accessible again.';
        }

        if ( empty( $changes ) ) return;

        $change_summary = implode( '; ', $changes );
        $impact_note    = ! empty( $impacts ) ? ' | Impact: ' . implode( ' ', $impacts ) : '';
        $severity       = ( $before->post_status === 'publish' ) ? 'low' : 'info';

        // Store diff snippets in meta for View popup
        $content_before_snippet = wp_strip_all_tags( $before->post_content );
        $content_after_snippet  = wp_strip_all_tags( $after->post_content );

        AuditPulse_Logger::log( [
            'event_id'    => 2002,
            'event_type'  => 'content',
            'severity'    => $severity,
            'object_type' => $after->post_type,
            'object_id'   => $post_id,
            'object_name' => $title,
            'action'      => 'modified',
            'message'     => sprintf( '%s edited %s "%s" — Changes: %s%s', $user->user_login, $type, $title, $change_summary, $impact_note ),
            'meta_data'   => [
                'changes'        => $changes,
                'impacts'        => $impacts,
                'post_status'    => $after->post_status,
                'post_url'       => get_permalink( $post_id ) ?: '',
                'title_before'   => $before->post_title,
                'title_after'    => $after->post_title,
                'slug_before'    => $before->post_name,
                'slug_after'     => $after->post_name,
                'content_before' => mb_substr( $content_before_snippet, 0, 400 ),
                'content_after'  => mb_substr( $content_after_snippet,  0, 400 ),
            ],
        ] );
    }

    // ── Status transitions ────────────────────────────────────
    public function on_post_status_change( string $new_status, string $old_status, WP_Post $post ): void {
        if ( wp_is_post_revision( $post ) || wp_is_post_autosave( $post ) ) return;
        if ( ! in_array( $post->post_type, [ 'post', 'page' ], true ) ) return;
        if ( $new_status === $old_status ) return;
        // Skip noise
        if ( $new_status === 'inherit' ) return;
        if ( $old_status === 'inherit' ) return;
        // Skip auto-draft → auto-draft transitions
        if ( $new_status === 'auto-draft' ) return;

        $type  = ucfirst( $post->post_type );
        $title = $post->post_title ?: __( '(no title)', 'auditpulse-activity-log-site-monitor' );
        $user  = wp_get_current_user();
        $url   = get_permalink( $post->ID ) ?: '';
        $uid   = $post->ID . '_' . $new_status;

        // Prevent duplicate log for same post+status in same request
        if ( isset( self::$logged_new[ $uid ] ) ) return;
        self::$logged_new[ $uid ] = true;

        // New page/post created (from auto-draft OR new → draft)
        if ( in_array( $old_status, [ 'new', 'auto-draft' ], true ) && $new_status === 'draft' ) {
            if ( empty( $title ) || $title === __( '(no title)', 'auditpulse-activity-log-site-monitor' ) ) return; // skip empty auto-saves
            AuditPulse_Logger::log( [
                'event_id'    => 2000,
                'event_type'  => 'content',
                'severity'    => 'info',
                'object_type' => $post->post_type,
                'object_id'   => $post->ID,
                'object_name' => $title,
                'action'      => 'created_draft',
                'message'     => sprintf( '%s created new %s draft "%s" — Saved as draft, not published yet.', $user->user_login, $type, $title ),
            ] );

        // Directly published (from new/auto-draft)
        } elseif ( in_array( $old_status, [ 'new', 'auto-draft', 'draft', 'pending' ], true ) && $new_status === 'publish' ) {
            AuditPulse_Logger::log( [
                'event_id'    => 2001,
                'event_type'  => 'content',
                'severity'    => 'low',
                'object_type' => $post->post_type,
                'object_id'   => $post->ID,
                'object_name' => $title,
                'action'      => 'published',
                'message'     => sprintf( '%s published %s "%s" — Now live at: %s', $user->user_login, $type, $title, $url ?: 'N/A' ),
            ] );

        } elseif ( $new_status === 'trash' ) {
            AuditPulse_Logger::log( [
                'event_id'    => 2003,
                'event_type'  => 'content',
                'severity'    => 'medium',
                'object_type' => $post->post_type,
                'object_id'   => $post->ID,
                'object_name' => $title,
                'action'      => 'trashed',
                'message'     => sprintf( '%s moved %s "%s" to Trash — URL returns 404. Auto-deletes in 30 days.', $user->user_login, $type, $title ),
            ] );

        } elseif ( $old_status === 'trash' && $new_status !== 'trash' ) {
            AuditPulse_Logger::log( [
                'event_id'    => 2005,
                'event_type'  => 'content',
                'severity'    => 'low',
                'object_type' => $post->post_type,
                'object_id'   => $post->ID,
                'object_name' => $title,
                'action'      => 'restored',
                'message'     => sprintf( '%s restored %s "%s" from Trash — Status is now "%s".', $user->user_login, $type, $title, $new_status ),
            ] );

        } elseif ( $new_status === 'private' ) {
            AuditPulse_Logger::log( [
                'event_id'    => 2007,
                'event_type'  => 'content',
                'severity'    => 'medium',
                'object_type' => $post->post_type,
                'object_id'   => $post->ID,
                'object_name' => $title,
                'action'      => 'set_private',
                'message'     => sprintf( '%s set %s "%s" to Private — Only logged-in admins/editors can view it.', $user->user_login, $type, $title ),
            ] );

        } elseif ( $new_status === 'pending' ) {
            AuditPulse_Logger::log( [
                'event_id'    => 2008,
                'event_type'  => 'content',
                'severity'    => 'info',
                'object_type' => $post->post_type,
                'object_id'   => $post->ID,
                'object_name' => $title,
                'action'      => 'pending_review',
                'message'     => sprintf( '%s submitted %s "%s" for review.', $user->user_login, $type, $title ),
            ] );
        }
    }

    // ── Permanent delete ──────────────────────────────────────
    public function on_post_deleted( int $post_id, WP_Post $post ): void {
        if ( ! in_array( $post->post_type, [ 'post', 'page' ], true ) ) return;
        $user  = wp_get_current_user();
        $type  = ucfirst( $post->post_type );
        $title = $post->post_title ?: __( '(no title)', 'auditpulse-activity-log-site-monitor' );
        AuditPulse_Logger::log( [
            'event_id'    => 2004,
            'event_type'  => 'content',
            'severity'    => 'high',
            'object_type' => $post->post_type,
            'object_id'   => $post_id,
            'object_name' => $title,
            'action'      => 'permanently_deleted',
            'message'     => sprintf( '%s permanently deleted %s "%s" — Cannot be undone. All comments and meta deleted too.', $user->user_login, $type, $title ),
        ] );
    }

    // ── Media ─────────────────────────────────────────────────
    public function on_media_uploaded( int $attachment_id ): void {
        $user     = wp_get_current_user();
        $file     = get_attached_file( $attachment_id ) ?: '';
        $filename = basename( $file );
        $filetype = wp_check_filetype( $filename )['ext'] ?? 'file';
        $filesize = $file && file_exists( $file ) ? size_format( filesize( $file ) ) : 'unknown size';
        AuditPulse_Logger::log( [
            'event_id'    => 2010,
            'event_type'  => 'content',
            'severity'    => 'info',
            'object_type' => 'attachment',
            'object_id'   => $attachment_id,
            'object_name' => $filename,
            'action'      => 'media_uploaded',
            'message'     => sprintf( '%s uploaded "%s" (%s, %s)', $user->user_login, $filename, strtoupper( $filetype ), $filesize ),
        ] );
    }

    public function on_media_deleted( int $attachment_id ): void {
        $user     = wp_get_current_user();
        $filename = basename( get_attached_file( $attachment_id ) ?: 'unknown' );
        AuditPulse_Logger::log( [
            'event_id'    => 2011,
            'event_type'  => 'content',
            'severity'    => 'medium',
            'object_type' => 'attachment',
            'object_id'   => $attachment_id,
            'object_name' => $filename,
            'action'      => 'media_deleted',
            'message'     => sprintf( '%s deleted media "%s" — Posts using this image may show broken images.', $user->user_login, $filename ),
        ] );
    }

    // ── Post opened for editing in WP admin ──────────────────
    public function on_post_editor_opened( WP_Screen $screen ): void {
        if ( $screen->base !== 'post' ) return;
        if ( empty( $_GET['action'] ) || $_GET['action'] !== 'edit' ) return; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        if ( empty( $_GET['post'] ) ) return; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

        $post_id = absint( $_GET['post'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $post    = get_post( $post_id );
        if ( ! $post ) return;
        if ( ! in_array( $post->post_type, [ 'post', 'page' ], true ) ) return;

        // Only track logged-in users with edit capability
        $user = wp_get_current_user();
        if ( ! $user->ID || ! current_user_can( 'edit_post', $post_id ) ) return;

        // Deduplicate — once per page load per post
        $uid = 'opened_' . $post_id . '_' . $user->ID;
        if ( isset( self::$logged_new[ $uid ] ) ) return;
        self::$logged_new[ $uid ] = true;

        $type       = ucfirst( $post->post_type );
        $title      = $post->post_title ?: '(no title)';
        $editor_url = admin_url( 'post.php?post=' . $post_id . '&action=edit' );
        $post_url   = get_permalink( $post_id ) ?: '';

        AuditPulse_Logger::log( [
            'event_id'    => 2050,
            'event_type'  => 'content',
            'severity'    => 'info',
            'object_type' => $post->post_type,
            'object_id'   => $post_id,
            'object_name' => $title,
            'action'      => 'opened',
            'message'     => sprintf(
                '%s opened %s "%s" for editing (status: %s)',
                $user->user_login, $type, $title, $post->post_status
            ),
            'meta_data'   => [
                'post_status'   => $post->post_status,
                'post_date'     => $post->post_date,
                'post_url'      => $post_url,
                'editor_url'    => $editor_url,
                'post_type'     => $post->post_type,
            ],
        ] );
    }

    // ── Post viewed on frontend by a logged-in user ──────────
    public function on_post_viewed_frontend(): void {
        if ( ! is_singular( [ 'post', 'page' ] ) ) return;
        if ( ! is_user_logged_in() ) return;
        if ( is_admin() ) return;

        $post = get_queried_object();
        if ( ! $post instanceof WP_Post ) return;
        if ( $post->post_status !== 'publish' ) return;

        $user = wp_get_current_user();
        if ( ! $user->ID ) return;

        // Only track administrators and editors viewing (not every visitor)
        if ( ! array_intersect( $user->roles, [ 'administrator', 'editor', 'author' ] ) ) return;

        // Throttle: log once per user per post per hour (use transient)
        $transient_key = 'ap_view_' . $post->ID . '_' . $user->ID;
        if ( get_transient( $transient_key ) ) return;
        set_transient( $transient_key, 1, HOUR_IN_SECONDS );

        $title    = $post->post_title ?: '(no title)';
        $type     = ucfirst( $post->post_type );
        $post_url = get_permalink( $post->ID ) ?: '';

        AuditPulse_Logger::log( [
            'event_id'    => 2051,
            'event_type'  => 'content',
            'severity'    => 'info',
            'object_type' => $post->post_type,
            'object_id'   => $post->ID,
            'object_name' => $title,
            'action'      => 'viewed',
            'message'     => sprintf(
                '%s viewed %s "%s" on the frontend',
                $user->user_login, $type, $title
            ),
            'meta_data'   => [
                'post_status' => $post->post_status,
                'post_date'   => $post->post_date,
                'post_url'    => $post_url,
                'post_type'   => $post->post_type,
                'editor_url'  => admin_url( 'post.php?post=' . $post->ID . '&action=edit' ),
            ],
        ] );
    }
}
