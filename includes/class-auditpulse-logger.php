<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class AuditPulse_Logger {

    public static function log( array $args ): int|false {
        if ( empty( $args['event_id'] ) || empty( $args['message'] ) ) {
            return false;
        }

        $user    = wp_get_current_user();
        $user_id = $user->ID ?? 0;

        // For login failures, user may not be set — allow override
        if ( isset( $args['user_id'] ) ) {
            $user_id   = (int) $args['user_id'];
            $user_name = $args['user_name'] ?? '';
            $user_role = $args['user_role'] ?? '';
        } else {
            $user_name = $user->user_login ?? '';
            $roles     = $user->roles ?? [];
            $user_role = ! empty( $roles ) ? $roles[0] : 'guest';
        }

        $log_row = [
            'event_id'    => (int) $args['event_id'],
            'event_type'  => sanitize_text_field( $args['event_type'] ?? 'system' ),
            'severity'    => sanitize_text_field( $args['severity']   ?? 'info' ),
            'user_id'     => $user_id,
            'user_name'   => $user_name,
            'user_role'   => $user_role,
            'object_type' => sanitize_text_field( $args['object_type'] ?? '' ),
            'object_id'   => absint( $args['object_id'] ?? 0 ),
            'object_name' => sanitize_text_field( $args['object_name'] ?? '' ),
            'action'      => sanitize_text_field( $args['action']      ?? '' ),
            'message'     => sanitize_textarea_field( $args['message'] ),
            'meta_data'   => $args['meta_data'] ?? null,
            'ip_address'  => self::get_ip_address(),
            'user_agent'  => self::get_user_agent(),
        ];

        $result = AuditPulse_DB::insert_log( $log_row );

        // Fire alert rules after insert
        if ( $result ) {
            AuditPulse_Alerts::check( array_merge( $log_row, [ 'user_name' => $user_name ] ) );
        }

        return $result;
    }

    public static function format_message( string $template, mixed ...$args ): string {
        return vsprintf( $template, array_map( 'sanitize_text_field', $args ) );
    }

    private static function get_ip_address(): string {
        $keys = [
            'HTTP_CF_CONNECTING_IP',
            'HTTP_X_FORWARDED_FOR',
            'HTTP_X_REAL_IP',
            'REMOTE_ADDR',
        ];
        foreach ( $keys as $key ) {
            if ( ! empty( $_SERVER[ $key ] ) ) {
                $ip = sanitize_text_field( wp_unslash( $_SERVER[ $key ] ) );
                // X-Forwarded-For can be a comma list
                $ip = trim( explode( ',', $ip )[0] );
                if ( filter_var( $ip, FILTER_VALIDATE_IP ) ) {
                    return $ip;
                }
            }
        }
        return 'unknown';
    }

    private static function get_user_agent(): string {
        if ( empty( $_SERVER['HTTP_USER_AGENT'] ) ) {
            return '';
        }
        return substr( sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ), 0, 500 );
    }
}
