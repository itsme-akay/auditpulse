<?php
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) exit;

global $wpdb;

$tables = [
    $wpdb->prefix . 'auditpulse_logs',
    $wpdb->prefix . 'auditpulse_meta',
];

foreach ( $tables as $table ) {
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
    $wpdb->query( "DROP TABLE IF EXISTS {$table}" );
}

$options = [
    'auditpulse_db_version',
    'auditpulse_user_name',
    'auditpulse_user_email',
    'auditpulse_install_date',
    'auditpulse_activation_redirect',
    'auditpulse_review_dismissed',
];

foreach ( $options as $option ) {
    delete_option( $option );
}
