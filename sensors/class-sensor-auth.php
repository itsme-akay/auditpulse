<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class Sensor_Auth {

    public function __construct() {
        add_action( 'wp_login',        [ $this, 'on_login' ],        10, 2 );
        add_action( 'wp_logout',       [ $this, 'on_logout' ] );
        add_action( 'wp_login_failed', [ $this, 'on_login_failed' ], 10, 2 );
    }

    public function on_login( string $user_login, WP_User $user ): void {
        AuditPulse_Logger::log( [
            'event_id'    => 1000,
            'event_type'  => 'auth',
            'severity'    => 'low',
            'object_type' => 'user',
            'object_id'   => $user->ID,
            'object_name' => $user_login,
            'action'      => 'login_success',
            'message'     => AuditPulse_Logger::format_message( '%s logged in successfully', $user_login ),
        ] );
    }

    public function on_logout( int $user_id ): void {
        $user = get_userdata( $user_id );
        if ( ! $user ) return;
        AuditPulse_Logger::log( [
            'event_id'    => 1001,
            'event_type'  => 'auth',
            'severity'    => 'low',
            'object_type' => 'user',
            'object_id'   => $user_id,
            'object_name' => $user->user_login,
            'action'      => 'logout',
            'message'     => AuditPulse_Logger::format_message( '%s logged out', $user->user_login ),
        ] );
    }

    public function on_login_failed( string $username, WP_Error $error ): void {
        $code     = $error->get_error_code();
        $event_id = ( $code === 'invalid_username' || $code === 'invalid_email' ) ? 1003 : 1002;
        $reason   = ( $event_id === 1003 ) ? 'username does not exist' : 'incorrect password';

        AuditPulse_Logger::log( [
            'event_id'    => $event_id,
            'event_type'  => 'auth',
            'severity'    => 'medium',
            'user_id'     => 0,
            'user_name'   => $username,
            'user_role'   => 'guest',
            'object_type' => 'user',
            'object_name' => $username,
            'action'      => 'login_failed',
            'message'     => AuditPulse_Logger::format_message( 'Failed login attempt for "%s" — %s', $username, $reason ),
        ] );
    }
}
