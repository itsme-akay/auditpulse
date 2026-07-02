<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class Sensor_Users {

    public function __construct() {
        add_action( 'user_register',           [ $this, 'on_user_created' ],      10, 2 );
        add_action( 'set_user_role',           [ $this, 'on_role_changed' ],      10, 3 );
        add_action( 'password_reset',          [ $this, 'on_password_reset' ],    10, 2 );
        add_action( 'profile_update',          [ $this, 'on_profile_update' ],    10, 2 );
        add_action( 'delete_user',             [ $this, 'on_user_deleted' ],      10, 3 );
        add_action( 'grant_super_admin',       [ $this, 'on_super_admin_grant' ] );
    }

    public function on_user_created( int $user_id, array $userdata ): void {
        $actor = wp_get_current_user();
        $email = sanitize_email( $userdata['user_email'] ?? '' );
        $login = sanitize_text_field( $userdata['user_login'] ?? '' );
        AuditPulse_Logger::log( [
            'event_id'    => 4000,
            'event_type'  => 'user',
            'severity'    => 'critical',
            'object_type' => 'user',
            'object_id'   => $user_id,
            'object_name' => $login,
            'action'      => 'user_created',
            'message'     => AuditPulse_Logger::format_message(
                '%s created a new user account for %s (%s)',
                $actor->ID ? $actor->user_login : 'System',
                $login,
                $email
            ),
            'meta_data'   => [ 'email' => $email ],
        ] );
    }

    public function on_role_changed( int $user_id, string $new_role, array $old_roles ): void {
        $actor    = wp_get_current_user();
        $user     = get_userdata( $user_id );
        $old_role = ! empty( $old_roles ) ? $old_roles[0] : 'none';
        if ( ! $user ) return;
        AuditPulse_Logger::log( [
            'event_id'    => 4001,
            'event_type'  => 'user',
            'severity'    => 'critical',
            'object_type' => 'user',
            'object_id'   => $user_id,
            'object_name' => $user->user_login,
            'action'      => 'role_changed',
            'message'     => AuditPulse_Logger::format_message(
                '%s changed the role of %s from %s to %s',
                $actor->user_login,
                $user->user_login,
                $old_role,
                $new_role
            ),
        ] );
    }

    public function on_password_reset( WP_User $user, string $new_pass ): void {
        $actor = wp_get_current_user();
        AuditPulse_Logger::log( [
            'event_id'    => 4002,
            'event_type'  => 'user',
            'severity'    => 'high',
            'object_type' => 'user',
            'object_id'   => $user->ID,
            'object_name' => $user->user_login,
            'action'      => 'password_changed',
            'message'     => AuditPulse_Logger::format_message(
                '%s reset the password for user %s',
                $actor->ID ? $actor->user_login : 'System',
                $user->user_login
            ),
        ] );
    }

    public function on_profile_update( int $user_id, WP_User $old_user_data ): void {
        $new_user = get_userdata( $user_id );
        if ( ! $new_user ) return;

        if ( $new_user->user_email !== $old_user_data->user_email ) {
            $actor = wp_get_current_user();
            AuditPulse_Logger::log( [
                'event_id'    => 4003,
                'event_type'  => 'user',
                'severity'    => 'medium',
                'object_type' => 'user',
                'object_id'   => $user_id,
                'object_name' => $new_user->user_login,
                'action'      => 'email_changed',
                'message'     => AuditPulse_Logger::format_message(
                    '%s changed the email for %s from %s to %s',
                    $actor->user_login,
                    $new_user->user_login,
                    $old_user_data->user_email,
                    $new_user->user_email
                ),
            ] );
        }
    }

    public function on_user_deleted( int $user_id, ?int $reassign, WP_User $deleted_user ): void {
        $actor = wp_get_current_user();
        $roles = $deleted_user->roles ?? [];
        AuditPulse_Logger::log( [
            'event_id'    => 4004,
            'event_type'  => 'user',
            'severity'    => 'high',
            'object_type' => 'user',
            'object_id'   => $user_id,
            'object_name' => $deleted_user->user_login,
            'action'      => 'user_deleted',
            'message'     => AuditPulse_Logger::format_message(
                '%s deleted the user account for %s (%s)',
                $actor->user_login,
                $deleted_user->user_email,
                ! empty( $roles ) ? $roles[0] : 'unknown role'
            ),
        ] );
    }

    public function on_super_admin_grant( int $user_id ): void {
        $actor = wp_get_current_user();
        $user  = get_userdata( $user_id );
        if ( ! $user ) return;
        AuditPulse_Logger::log( [
            'event_id'    => 4005,
            'event_type'  => 'user',
            'severity'    => 'critical',
            'object_type' => 'user',
            'object_id'   => $user_id,
            'object_name' => $user->user_login,
            'action'      => 'super_admin_granted',
            'message'     => AuditPulse_Logger::format_message(
                '%s granted Super Admin privileges to %s',
                $actor->user_login,
                $user->user_login
            ),
        ] );
    }
}
