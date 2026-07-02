<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class Sensor_Settings {

    private array $watched_options = [
        'siteurl'           => [ 'event_id' => 6000, 'severity' => 'critical', 'label' => 'WordPress site URL' ],
        'home'              => [ 'event_id' => 6000, 'severity' => 'critical', 'label' => 'WordPress home URL' ],
        'permalink_structure' => [ 'event_id' => 6001, 'severity' => 'high',  'label' => 'permalink structure' ],
        'blogname'          => [ 'event_id' => 6002, 'severity' => 'medium',  'label' => 'site title' ],
        'blogdescription'   => [ 'event_id' => 6002, 'severity' => 'medium',  'label' => 'site tagline' ],
        'admin_email'       => [ 'event_id' => 6002, 'severity' => 'medium',  'label' => 'admin email address' ],
        'users_can_register' => [ 'event_id' => 6003, 'severity' => 'critical', 'label' => 'user registration setting' ],
        'default_role'      => [ 'event_id' => 6002, 'severity' => 'high',    'label' => 'default user role' ],
    ];

    public function __construct() {
        add_action( 'updated_option',      [ $this, 'on_option_updated' ], 10, 3 );
        add_action( 'upgrader_process_complete', [ $this, 'on_core_updated' ], 10, 2 );
    }

    public function on_option_updated( string $option, mixed $old_value, mixed $new_value ): void {
        if ( ! isset( $this->watched_options[ $option ] ) ) return;
        if ( $old_value === $new_value ) return;

        $config = $this->watched_options[ $option ];
        $user   = wp_get_current_user();

        $old_display = is_array( $old_value ) ? wp_json_encode( $old_value ) : (string) $old_value;
        $new_display = is_array( $new_value ) ? wp_json_encode( $new_value ) : (string) $new_value;

        AuditPulse_Logger::log( [
            'event_id'    => $config['event_id'],
            'event_type'  => 'setting',
            'severity'    => $config['severity'],
            'object_type' => 'option',
            'object_name' => $option,
            'action'      => 'option_updated',
            'message'     => AuditPulse_Logger::format_message(
                '%s changed the %s from "%s" to "%s"',
                $user->user_login,
                $config['label'],
                $old_display,
                $new_display
            ),
            'meta_data'   => [ 'option' => $option, 'old' => $old_display, 'new' => $new_display ],
        ] );
    }

    public function on_core_updated( WP_Upgrader $upgrader, array $hook_extra ): void {
        if ( ! isset( $hook_extra['type'] ) || $hook_extra['type'] !== 'core' ) return;
        $user = wp_get_current_user();
        global $wp_version;
        AuditPulse_Logger::log( [
            'event_id'    => 6004,
            'event_type'  => 'setting',
            'severity'    => 'medium',
            'object_type' => 'core',
            'object_name' => 'WordPress',
            'action'      => 'core_updated',
            'message'     => AuditPulse_Logger::format_message(
                '%s updated WordPress core to version %s',
                $user->ID ? $user->user_login : 'System',
                $wp_version
            ),
        ] );
    }
}
