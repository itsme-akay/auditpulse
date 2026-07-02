<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class Sensor_WooCommerce {

    public function __construct() {
        if ( ! class_exists( 'WooCommerce' ) ) return;

        add_action( 'woocommerce_new_order',            [ $this, 'on_new_order' ] );
        add_action( 'woocommerce_order_status_changed', [ $this, 'on_order_status_changed' ], 10, 4 );
        add_action( 'woocommerce_payment_complete',     [ $this, 'on_payment_complete' ] );
        add_action( 'woocommerce_order_refunded',       [ $this, 'on_order_refunded' ], 10, 2 );
        add_action( 'woocommerce_product_set_stock',    [ $this, 'on_stock_changed' ] );
        add_action( 'woocommerce_low_stock',            [ $this, 'on_low_stock' ] );
        add_action( 'woocommerce_no_stock',             [ $this, 'on_out_of_stock' ] );
        add_action( 'save_post_product',                [ $this, 'on_product_saved' ], 10, 3 );
        add_action( 'before_delete_post',               [ $this, 'on_product_deleted' ], 10, 2 );
        add_action( 'woocommerce_update_product',       [ $this, 'on_product_updated' ] );
    }

    public function on_new_order( int $order_id ): void {
        $order = wc_get_order( $order_id );
        if ( ! $order ) return;
        AuditPulse_Logger::log( [
            'event_id'    => 7000,
            'event_type'  => 'woocommerce',
            'severity'    => 'low',
            'object_type' => 'order',
            'object_id'   => $order_id,
            'object_name' => '#' . $order->get_order_number(),
            'action'      => 'order_placed',
            'message'     => AuditPulse_Logger::format_message(
                'New order #%s placed by %s — Total: %s',
                $order->get_order_number(),
                $order->get_billing_first_name() . ' ' . $order->get_billing_last_name(),
                $order->get_formatted_order_total()
            ),
            'meta_data'   => [
                'items'    => count( $order->get_items() ),
                'total'    => $order->get_total(),
                'currency' => get_woocommerce_currency(),
                'email'    => $order->get_billing_email(),
            ],
        ] );
    }

    public function on_order_status_changed( int $order_id, string $old_status, string $new_status, WC_Order $order ): void {
        $severity_map = [
            'cancelled' => 'high',
            'refunded'  => 'high',
            'failed'    => 'medium',
            'completed' => 'low',
            'processing'=> 'info',
        ];
        $severity = $severity_map[ $new_status ] ?? 'info';
        $user     = wp_get_current_user();

        AuditPulse_Logger::log( [
            'event_id'    => 7001,
            'event_type'  => 'woocommerce',
            'severity'    => $severity,
            'object_type' => 'order',
            'object_id'   => $order_id,
            'object_name' => '#' . $order->get_order_number(),
            'action'      => 'order_status_changed',
            'message'     => AuditPulse_Logger::format_message(
                'Order #%s status changed from %s to %s',
                $order->get_order_number(),
                $old_status,
                $new_status
            ),
            'meta_data'   => [ 'old_status' => $old_status, 'new_status' => $new_status, 'total' => $order->get_total() ],
        ] );
    }

    public function on_payment_complete( int $order_id ): void {
        $order = wc_get_order( $order_id );
        if ( ! $order ) return;
        AuditPulse_Logger::log( [
            'event_id'    => 7002,
            'event_type'  => 'woocommerce',
            'severity'    => 'low',
            'object_type' => 'order',
            'object_id'   => $order_id,
            'object_name' => '#' . $order->get_order_number(),
            'action'      => 'payment_complete',
            'message'     => AuditPulse_Logger::format_message(
                'Payment completed for order #%s — %s %s',
                $order->get_order_number(),
                get_woocommerce_currency_symbol(),
                $order->get_total()
            ),
        ] );
    }

    public function on_order_refunded( int $order_id, int $refund_id ): void {
        $order  = wc_get_order( $order_id );
        $refund = wc_get_order( $refund_id );
        if ( ! $order || ! $refund ) return;
        AuditPulse_Logger::log( [
            'event_id'    => 7003,
            'event_type'  => 'woocommerce',
            'severity'    => 'high',
            'object_type' => 'order',
            'object_id'   => $order_id,
            'object_name' => '#' . $order->get_order_number(),
            'action'      => 'order_refunded',
            'message'     => AuditPulse_Logger::format_message(
                'Order #%s refunded — Refund amount: %s%s',
                $order->get_order_number(),
                get_woocommerce_currency_symbol(),
                abs( $refund->get_total() )
            ),
        ] );
    }

    public function on_stock_changed( WC_Product $product ): void {
        AuditPulse_Logger::log( [
            'event_id'    => 7004,
            'event_type'  => 'woocommerce',
            'severity'    => 'info',
            'object_type' => 'product',
            'object_id'   => $product->get_id(),
            'object_name' => $product->get_name(),
            'action'      => 'stock_updated',
            'message'     => AuditPulse_Logger::format_message(
                'Stock updated for "%s" — New quantity: %s',
                $product->get_name(),
                $product->get_stock_quantity()
            ),
        ] );
    }

    public function on_low_stock( WC_Product $product ): void {
        AuditPulse_Logger::log( [
            'event_id'    => 7005,
            'event_type'  => 'woocommerce',
            'severity'    => 'medium',
            'object_type' => 'product',
            'object_id'   => $product->get_id(),
            'object_name' => $product->get_name(),
            'action'      => 'low_stock',
            'message'     => AuditPulse_Logger::format_message(
                'Low stock alert for "%s" — Only %s units remaining',
                $product->get_name(),
                $product->get_stock_quantity()
            ),
        ] );
    }

    public function on_out_of_stock( WC_Product $product ): void {
        AuditPulse_Logger::log( [
            'event_id'    => 7006,
            'event_type'  => 'woocommerce',
            'severity'    => 'high',
            'object_type' => 'product',
            'object_id'   => $product->get_id(),
            'object_name' => $product->get_name(),
            'action'      => 'out_of_stock',
            'message'     => AuditPulse_Logger::format_message( '"%s" is now OUT OF STOCK', $product->get_name() ),
        ] );
    }

    public function on_product_saved( int $post_id, WP_Post $post, bool $update ): void {
        if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) return;
        if ( $post->post_status === 'auto-draft' ) return;
        $user = wp_get_current_user();
        AuditPulse_Logger::log( [
            'event_id'    => $update ? 7008 : 7007,
            'event_type'  => 'woocommerce',
            'severity'    => 'low',
            'object_type' => 'product',
            'object_id'   => $post_id,
            'object_name' => $post->post_title,
            'action'      => $update ? 'product_updated' : 'product_created',
            'message'     => AuditPulse_Logger::format_message(
                '%s %s the product "%s"',
                $user->user_login,
                $update ? 'updated' : 'created',
                $post->post_title
            ),
        ] );
    }

    public function on_product_deleted( int $post_id, WP_Post $post ): void {
        if ( $post->post_type !== 'product' ) return;
        $user = wp_get_current_user();
        AuditPulse_Logger::log( [
            'event_id'    => 7009,
            'event_type'  => 'woocommerce',
            'severity'    => 'high',
            'object_type' => 'product',
            'object_id'   => $post_id,
            'object_name' => $post->post_title,
            'action'      => 'product_deleted',
            'message'     => AuditPulse_Logger::format_message( '%s permanently deleted the product "%s"', $user->user_login, $post->post_title ),
        ] );
    }

    public function on_product_updated( int $product_id ): void {
        // Covered by save_post_product
    }
}
