<?php
/**
 * WooCommerce: the revenue of each order, sent once from its « order received » page as a Scruter custom event with
 * `revenue: {amount, currency}` (frontend docs « Suivre le chiffre d'affaires »). Only the amount and the currency
 * travel: no order number, no e-mail address, no name, no product.
 *
 * @package ScruterAnalytics
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Scruter_Analytics_WooCommerce {

	/** Order meta set when the revenue was sent: the page reloaded or reopened later sends nothing. */
	const META = '_scruter_analytics_revenue_sent';

	/** The start of the purchase script: the queue the deferred Scruter script reads when it starts. */
	const QUEUE_STUB_START = 'window.scruter=window.scruter||';

	/** Orders in these states are not purchases (yet). */
	const SKIPPED_STATUSES = array( 'failed', 'cancelled', 'refunded', 'pending', 'checkout-draft' );

	public static function register() {
		add_action( 'wp_footer', array( __CLASS__, 'print_purchase' ), 20 );
	}

	/**
	 * Declares compatibility with WooCommerce's order tables (HPOS) and checkout blocks: orders are read and marked
	 * through the WC_Order API only.
	 */
	public static function declare_compatibility() {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', SCRUTER_ANALYTICS_FILE, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', SCRUTER_ANALYTICS_FILE, true );
		}
	}

	/**
	 * Whether WooCommerce is active.
	 *
	 * @return bool
	 */
	public static function active() {
		return class_exists( 'WooCommerce' ) && function_exists( 'wc_get_order' );
	}

	/**
	 * What to send for an order, or null: a paid (or being paid) order with a positive total in an ISO currency, not
	 * sent yet.
	 *
	 * @param object $order A WC_Order (or anything with the same methods).
	 * @return array{amount: float, currency: string}|null
	 */
	public static function revenue_of( $order ) {
		if ( ! is_object( $order ) || ! method_exists( $order, 'get_total' ) || ! method_exists( $order, 'get_currency' ) ) {
			return null;
		}
		if ( $order->has_status( self::SKIPPED_STATUSES ) || $order->get_meta( self::META ) ) {
			return null;
		}
		$amount   = round( (float) $order->get_total(), 2 );
		$currency = strtoupper( (string) $order->get_currency() );
		if ( $amount <= 0 || ! is_finite( $amount ) || ! preg_match( '/^[A-Z]{3}$/', $currency ) ) {
			return null;
		}
		return array(
			'amount'   => $amount,
			'currency' => $currency,
		);
	}

	/**
	 * The inline script: the queue of the deferred Scruter script, then the event.
	 *
	 * @param string $event    Event name.
	 * @param float  $amount   Amount.
	 * @param string $currency ISO 4217 code.
	 * @return string
	 */
	public static function script( $event, $amount, $currency ) {
		$options = array(
			'revenue' => array(
				'amount'   => $amount,
				'currency' => $currency,
			),
		);
		return self::QUEUE_STUB_START . 'function(){(window.scruter.q=window.scruter.q||[]).push(arguments)};'
			. 'window.scruter(' . wp_json_encode( $event, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE ) . ','
			. wp_json_encode( $options, JSON_HEX_TAG | JSON_HEX_AMP | JSON_PRESERVE_ZERO_FRACTION ) . ');';
	}

	/**
	 * The order shown by this « order received » page, when its key matches (WooCommerce's own check).
	 *
	 * @return object|null
	 */
	public static function current_order() {
		if ( ! self::active() || ! function_exists( 'is_order_received_page' ) || ! is_order_received_page() ) {
			return null;
		}
		$order_id = absint( get_query_var( 'order-received' ) );
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- the order key in the URL is WooCommerce's own proof, checked below.
		$key = isset( $_GET['key'] ) ? sanitize_text_field( wp_unslash( $_GET['key'] ) ) : '';
		// phpcs:enable WordPress.Security.NonceVerification.Recommended
		if ( ! $order_id || '' === $key ) {
			return null;
		}
		$order = wc_get_order( $order_id );
		if ( ! $order || ! hash_equals( (string) $order->get_order_key(), $key ) ) {
			return null;
		}
		return $order;
	}

	/**
	 * `wp_footer` of the « order received » page: sends the revenue once, when the tag is printed on this page.
	 */
	public static function print_purchase() {
		$settings = Scruter_Analytics_Settings::get();
		if ( empty( $settings['woocommerce_revenue'] ) || ! Scruter_Analytics_Tag::should_print() ) {
			return;
		}
		$order = self::current_order();
		if ( ! $order ) {
			return;
		}
		$revenue = self::revenue_of( $order );
		if ( ! $revenue ) {
			return;
		}
		// Marked before it is printed: a second load of the page, even a concurrent one, sends nothing more.
		$order->update_meta_data( self::META, time() );
		$order->save();

		wp_print_inline_script_tag(
			self::script( $settings['revenue_event'], $revenue['amount'], $revenue['currency'] ),
			array_merge( array( 'id' => Scruter_Analytics_Compat::INLINE_ID ), Scruter_Analytics_Tag::KEEP_AS_IS )
		);
	}
}
