<?php
/**
 * Plugin Name: AuditPulse Activity Log & Site Monitor
 * Description: Know your site. Before it's too late. Track every login, content change, plugin event, and settings modification.
 * Version:     1.0.0
 * Author:      Ajay K.
 * Author URI:  https://profiles.wordpress.org/itsmeakay/
 * License:     GPL-2.0+
 * Text Domain: auditpulse-activity-log-site-monitor
 * Requires PHP: 8.0
 * Requires at least: 6.0
 */

if ( ! defined( 'ABSPATH' ) ) exit;

define( 'AUDITPULSE_VERSION',  '1.0.0' );
define( 'AUDITPULSE_PATH',     plugin_dir_path( __FILE__ ) );
define( 'AUDITPULSE_URL',      plugin_dir_url( __FILE__ ) );
define( 'AUDITPULSE_BASENAME', plugin_basename( __FILE__ ) );
define( 'AUDITPULSE_ADMIN_EMAIL', 'ajaybedwal04@gmail.com' );

// Autoloader
spl_autoload_register( function( $class ) {
    $map = [
        'AuditPulse_Activator'   => AUDITPULSE_PATH . 'includes/class-auditpulse-activator.php',
        'AuditPulse_Deactivator' => AUDITPULSE_PATH . 'includes/class-auditpulse-deactivator.php',
        'AuditPulse_DB'          => AUDITPULSE_PATH . 'includes/class-auditpulse-db.php',
        'AuditPulse_Logger'      => AUDITPULSE_PATH . 'includes/class-auditpulse-logger.php',
        'AuditPulse_License'     => AUDITPULSE_PATH . 'includes/class-auditpulse-license.php',
        'AuditPulse_Admin'       => AUDITPULSE_PATH . 'admin/class-auditpulse-admin.php',
        'AuditPulse_Summary'     => AUDITPULSE_PATH . 'includes/class-auditpulse-summary.php',
        'AuditPulse_Reports'     => AUDITPULSE_PATH . 'includes/class-auditpulse-reports.php',
        'AuditPulse_Cron'        => AUDITPULSE_PATH . 'includes/class-auditpulse-cron.php',
        'Sensor_Auth'         => AUDITPULSE_PATH . 'sensors/class-sensor-auth.php',
        'Sensor_Content'      => AUDITPULSE_PATH . 'sensors/class-sensor-content.php',
        'Sensor_Plugins'      => AUDITPULSE_PATH . 'sensors/class-sensor-plugins.php',
        'Sensor_Users'        => AUDITPULSE_PATH . 'sensors/class-sensor-users.php',
        'Sensor_Settings'     => AUDITPULSE_PATH . 'sensors/class-sensor-settings.php',
        'Sensor_WooCommerce'       => AUDITPULSE_PATH . 'sensors/class-sensor-woocommerce.php',
        'AuditPulse_Alerts'           => AUDITPULSE_PATH . 'includes/class-auditpulse-alerts.php',
        'AuditPulse_Dashboard_Widget' => AUDITPULSE_PATH . 'includes/class-auditpulse-dashboard-widget.php',
        'Sensor_Comments'          => AUDITPULSE_PATH . 'sensors/class-sensor-comments.php',
        'Sensor_System'            => AUDITPULSE_PATH . 'sensors/class-sensor-system.php',
        'AuditPulse_Plugin_Info'      => AUDITPULSE_PATH . 'includes/class-auditpulse-plugin-info.php',
        'AuditPulse_Health'           => AUDITPULSE_PATH . 'includes/class-auditpulse-health.php',
        'AuditPulse_Trust'            => AUDITPULSE_PATH . 'includes/class-auditpulse-trust.php',
    ];
    if ( isset( $map[$class] ) ) {
        require_once $map[$class];
    }
} );

register_activation_hook( __FILE__, [ 'AuditPulse_Activator', 'activate' ] );
register_activation_hook( __FILE__, [ 'AuditPulse_Trust', 'on_activate' ] );
register_deactivation_hook( __FILE__, [ 'AuditPulse_Deactivator', 'deactivate' ] );

add_action( 'plugins_loaded', 'auditpulse_init' );
function auditpulse_init() {
    new AuditPulse_Admin();
    new Sensor_Auth();
    new Sensor_Content();
    new Sensor_Plugins();
    new Sensor_Users();
    new Sensor_Settings();
    new Sensor_WooCommerce();
    new Sensor_Comments();
    new Sensor_System();
    AuditPulse_Cron::register();
    AuditPulse_Dashboard_Widget::register();
    AuditPulse_Plugin_Info::register();
    AuditPulse_Trust::register();

    // REST API
    add_action( 'rest_api_init', 'auditpulse_register_rest_routes' );
}

function auditpulse_register_rest_routes() {
    register_rest_route( 'auditpulse/v1', '/logs', [
        'methods'             => 'GET',
        'callback'            => 'auditpulse_rest_get_logs',
        'permission_callback' => fn() => current_user_can( 'manage_options' ),
        'args'                => [
            'page'       => [ 'default' => 1,    'sanitize_callback' => 'absint' ],
            'per_page'   => [ 'default' => 20,   'sanitize_callback' => 'absint' ],
            'event_type' => [ 'default' => '',   'sanitize_callback' => 'sanitize_text_field' ],
            'severity'   => [ 'default' => '',   'sanitize_callback' => 'sanitize_text_field' ],
            'search'     => [ 'default' => '',   'sanitize_callback' => 'sanitize_text_field' ],
            'date_from'  => [ 'default' => '',   'sanitize_callback' => 'sanitize_text_field' ],
            'date_to'    => [ 'default' => '',   'sanitize_callback' => 'sanitize_text_field' ],
        ],
    ] );
}

function auditpulse_rest_get_logs( WP_REST_Request $request ): WP_REST_Response {
    $per_page = min( $request->get_param( 'per_page' ), 100 );
    $page     = $request->get_param( 'page' );
    $args     = [
        'limit'      => $per_page,
        'offset'     => ( $page - 1 ) * $per_page,
        'event_type' => $request->get_param( 'event_type' ),
        'severity'   => $request->get_param( 'severity' ),
        'search'     => $request->get_param( 'search' ),
        'date_from'  => $request->get_param( 'date_from' ),
        'date_to'    => $request->get_param( 'date_to' ),
    ];
    $logs  = AuditPulse_DB::get_logs( $args );
    $total = AuditPulse_DB::count_logs( $args );
    return new WP_REST_Response( [
        'logs'  => $logs,
        'total' => $total,
        'pages' => (int) ceil( $total / $per_page ),
    ], 200 );
}
