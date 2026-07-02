<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class Sensor_Comments {

    public function __construct() {
        add_action( 'comment_post',                    [ $this, 'on_comment_added' ],    10, 3 );
        add_action( 'edit_comment',                    [ $this, 'on_comment_edited' ],   10, 2 );
        add_action( 'delete_comment',                  [ $this, 'on_comment_deleted' ],  10, 2 );
        add_action( 'transition_comment_status',       [ $this, 'on_comment_status' ],   10, 3 );
        add_action( 'wp_set_comment_status',           [ $this, 'on_comment_status_set' ], 10, 2 );
        add_action( 'trashed_comment',                 [ $this, 'on_comment_trashed' ],  10, 2 );
        add_action( 'untrashed_comment',               [ $this, 'on_comment_untrashed' ], 10, 2 );
        add_action( 'spammed_comment',                 [ $this, 'on_comment_spammed' ],  10, 2 );
    }

    public function on_comment_added( int $comment_id, int|string $approved, array $commentdata ): void {
        $actor   = wp_get_current_user();
        $post_id = absint( $commentdata['comment_post_ID'] ?? 0 );
        $post    = $post_id ? get_post( $post_id ) : null;

        $author  = sanitize_text_field( $commentdata['comment_author'] ?? ( $actor->ID ? $actor->user_login : 'Guest' ) );
        $status  = ( $approved === 1 || $approved === '1' ) ? 'approved' : ( $approved === 'spam' ? 'spam' : 'pending' );

        AuditPulse_Logger::log( [
            'event_id'    => 5000,
            'event_type'  => 'comment',
            'severity'    => 'info',
            'object_type' => 'comment',
            'object_id'   => $comment_id,
            'object_name' => $post ? $post->post_title : "Post #{$post_id}",
            'action'      => 'comment_added',
            'message'     => AuditPulse_Logger::format_message(
                '%s added a comment on "%s" (status: %s)',
                $author,
                $post ? $post->post_title : "Post #{$post_id}",
                $status
            ),
            'meta_data'   => [
                'comment_id'     => $comment_id,
                'comment_author' => $author,
                'comment_status' => $status,
                'post_id'        => $post_id,
            ],
        ] );
    }

    public function on_comment_edited( int $comment_id, array $data ): void {
        $actor   = wp_get_current_user();
        $comment = get_comment( $comment_id );
        if ( ! $comment ) return;

        $post    = get_post( $comment->comment_post_ID );
        AuditPulse_Logger::log( [
            'event_id'    => 5001,
            'event_type'  => 'comment',
            'severity'    => 'low',
            'object_type' => 'comment',
            'object_id'   => $comment_id,
            'object_name' => $post ? $post->post_title : "Post #{$comment->comment_post_ID}",
            'action'      => 'comment_edited',
            'message'     => AuditPulse_Logger::format_message(
                '%s edited a comment on "%s"',
                $actor->ID ? $actor->user_login : $comment->comment_author,
                $post ? $post->post_title : "Post #{$comment->comment_post_ID}"
            ),
        ] );
    }

    public function on_comment_deleted( int $comment_id, WP_Comment $comment ): void {
        $actor = wp_get_current_user();
        $post  = get_post( $comment->comment_post_ID );
        AuditPulse_Logger::log( [
            'event_id'    => 5002,
            'event_type'  => 'comment',
            'severity'    => 'medium',
            'object_type' => 'comment',
            'object_id'   => $comment_id,
            'object_name' => $post ? $post->post_title : "Post #{$comment->comment_post_ID}",
            'action'      => 'comment_deleted',
            'message'     => AuditPulse_Logger::format_message(
                '%s permanently deleted a comment by %s on "%s"',
                $actor->ID ? $actor->user_login : 'System',
                $comment->comment_author,
                $post ? $post->post_title : "Post #{$comment->comment_post_ID}"
            ),
        ] );
    }

    public function on_comment_trashed( int $comment_id, WP_Comment $comment ): void {
        $actor = wp_get_current_user();
        $post  = get_post( $comment->comment_post_ID );
        AuditPulse_Logger::log( [
            'event_id'    => 5003,
            'event_type'  => 'comment',
            'severity'    => 'low',
            'object_type' => 'comment',
            'object_id'   => $comment_id,
            'object_name' => $post ? $post->post_title : "Post #{$comment->comment_post_ID}",
            'action'      => 'comment_trashed',
            'message'     => AuditPulse_Logger::format_message(
                '%s moved a comment by %s to trash',
                $actor->ID ? $actor->user_login : 'System',
                $comment->comment_author
            ),
        ] );
    }

    public function on_comment_untrashed( int $comment_id, WP_Comment $comment ): void {
        $actor = wp_get_current_user();
        $post  = get_post( $comment->comment_post_ID );
        AuditPulse_Logger::log( [
            'event_id'    => 5004,
            'event_type'  => 'comment',
            'severity'    => 'info',
            'object_type' => 'comment',
            'object_id'   => $comment_id,
            'object_name' => $post ? $post->post_title : "Post #{$comment->comment_post_ID}",
            'action'      => 'comment_restored',
            'message'     => AuditPulse_Logger::format_message(
                '%s restored a comment by %s from trash',
                $actor->ID ? $actor->user_login : 'System',
                $comment->comment_author
            ),
        ] );
    }

    public function on_comment_spammed( int $comment_id, WP_Comment $comment ): void {
        $actor = wp_get_current_user();
        $post  = get_post( $comment->comment_post_ID );
        AuditPulse_Logger::log( [
            'event_id'    => 5005,
            'event_type'  => 'comment',
            'severity'    => 'medium',
            'object_type' => 'comment',
            'object_id'   => $comment_id,
            'object_name' => $post ? $post->post_title : "Post #{$comment->comment_post_ID}",
            'action'      => 'comment_spammed',
            'message'     => AuditPulse_Logger::format_message(
                '%s marked a comment by %s as spam',
                $actor->ID ? $actor->user_login : 'System',
                $comment->comment_author
            ),
        ] );
    }

    public function on_comment_status( string $new_status, string $old_status, WP_Comment $comment ): void {
        if ( $new_status === $old_status ) return;
        // Only track approved/unapproved transitions (trash/spam handled by dedicated hooks)
        if ( ! in_array( $new_status, [ 'approved', 'unapproved' ], true ) ) return;

        $actor = wp_get_current_user();
        $post  = get_post( $comment->comment_post_ID );
        AuditPulse_Logger::log( [
            'event_id'    => 5006,
            'event_type'  => 'comment',
            'severity'    => 'low',
            'object_type' => 'comment',
            'object_id'   => $comment->comment_ID,
            'object_name' => $post ? $post->post_title : "Post #{$comment->comment_post_ID}",
            'action'      => 'comment_' . $new_status,
            'message'     => AuditPulse_Logger::format_message(
                '%s changed comment status from %s to %s (comment by %s)',
                $actor->ID ? $actor->user_login : 'System',
                $old_status,
                $new_status,
                $comment->comment_author
            ),
        ] );
    }

    public function on_comment_status_set( int $comment_id, string $status ): void {
        // Covered by transition_comment_status; no-op to avoid duplicates
    }
}
