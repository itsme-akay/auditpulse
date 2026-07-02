<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class Sensor_Plugins {

    public function __construct() {
        add_action( 'activated_plugin',          [ $this, 'on_activated' ],   10, 2 );
        add_action( 'deactivated_plugin',        [ $this, 'on_deactivated' ], 10, 2 );
        add_action( 'delete_plugin',             [ $this, 'on_deleted' ] );
        add_action( 'upgrader_process_complete', [ $this, 'on_upgrade' ],     10, 2 );
        // theme switch tracked by Sensor_System
    }

    public function on_activated( string $plugin, bool $network_wide ): void {
        $data = $this->get_plugin_data( $plugin );
        $user = wp_get_current_user();
        AuditPulse_Logger::log( [
            'event_id'    => 5001,
            'event_type'  => 'plugin',
            'severity'    => 'high',
            'object_type' => 'plugin',
            'object_name' => $data['Name'],
            'action'      => 'activated',
            'message'     => AuditPulse_Logger::format_message( '%s activated the plugin "%s" (version %s)', $user->user_login, $data['Name'], $data['Version'] ),
            'meta_data'   => [ 'plugin_file' => $plugin, 'version' => $data['Version'] ],
        ] );
    }

    public function on_deactivated( string $plugin, bool $network_wide ): void {
        $data = $this->get_plugin_data( $plugin );
        $user = wp_get_current_user();
        AuditPulse_Logger::log( [
            'event_id'    => 5002,
            'event_type'  => 'plugin',
            'severity'    => 'high',
            'object_type' => 'plugin',
            'object_name' => $data['Name'],
            'action'      => 'deactivated',
            'message'     => AuditPulse_Logger::format_message( '%s deactivated the plugin "%s"', $user->user_login, $data['Name'] ),
            'meta_data'   => [ 'plugin_file' => $plugin ],
        ] );
    }

    public function on_deleted( string $plugin_file ): void {
        $data = $this->get_plugin_data( $plugin_file );
        $user = wp_get_current_user();
        AuditPulse_Logger::log( [
            'event_id'    => 5003,
            'event_type'  => 'plugin',
            'severity'    => 'critical',
            'object_type' => 'plugin',
            'object_name' => $data['Name'] ?: $plugin_file,
            'action'      => 'deleted',
            'message'     => AuditPulse_Logger::format_message( '%s deleted the plugin "%s"', $user->user_login, $data['Name'] ?: $plugin_file ),
        ] );
    }

    public function on_upgrade( WP_Upgrader $upgrader, array $hook_extra ): void {
        $user = wp_get_current_user();

        if ( isset( $hook_extra['type'] ) && $hook_extra['type'] === 'plugin' && isset( $hook_extra['plugins'] ) ) {
            foreach ( (array) $hook_extra['plugins'] as $plugin ) {
                $data = $this->get_plugin_data( $plugin );
                AuditPulse_Logger::log( [
                    'event_id'    => 5004,
                    'event_type'  => 'plugin',
                    'severity'    => 'low',
                    'object_type' => 'plugin',
                    'object_name' => $data['Name'],
                    'action'      => 'updated',
                    'message'     => AuditPulse_Logger::format_message( '%s updated the plugin "%s" to version %s', $user->user_login, $data['Name'], $data['Version'] ),
                ] );
            }
        }

        if ( isset( $hook_extra['type'] ) && $hook_extra['type'] === 'theme' && isset( $hook_extra['themes'] ) ) {
            foreach ( (array) $hook_extra['themes'] as $theme_slug ) {
                AuditPulse_Logger::log( [
                    'event_id'    => 5006,
                    'event_type'  => 'plugin',
                    'severity'    => 'low',
                    'object_type' => 'theme',
                    'object_name' => $theme_slug,
                    'action'      => 'theme_updated',
                    'message'     => AuditPulse_Logger::format_message( '%s updated the theme "%s"', $user->user_login, $theme_slug ),
                ] );
            }
        }
    }

    private function get_plugin_data( string $plugin_file ): array {
        $full_path = WP_PLUGIN_DIR . '/' . $plugin_file;
        if ( file_exists( $full_path ) ) {
            if ( ! function_exists( 'get_plugin_data' ) ) {
                require_once ABSPATH . 'wp-admin/includes/plugin.php';
            }
            return get_plugin_data( $full_path );
        }
        return [ 'Name' => $plugin_file, 'Version' => '' ];
    }
}
