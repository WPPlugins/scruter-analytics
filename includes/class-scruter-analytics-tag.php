<?php
/**
 * Prints the Scruter Analytics script in the <head> of the public pages.
 *
 * @package ScruterAnalytics
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Scruter_Analytics_Tag {

	/** `wp_head` priority: with the scripts WordPress enqueues in the head (priority 9 prints them). */
	const PRIORITY = 10;

	/**
	 * Attributes that keep caching and optimisation plugins from delaying the script until the first interaction,
	 * combining or rewriting it: a delayed script only counts the visits that click or scroll (Cloudflare Rocket
	 * Loader, LiteSpeed, Autoptimize, PageSpeed, WP Fastest Cache, WP Rocket). Scruter_Analytics_Compat adds the
	 * script to the exclusion lists of the plugins that only read lists.
	 */
	const KEEP_AS_IS = array(
		'data-cfasync'            => 'false',
		'data-no-optimize'        => '1',
		'data-no-defer'           => '1',
		'data-no-minify'          => '1',
		'data-noptimize'          => '1',
		'data-pagespeed-no-defer' => true,
		'data-wpfc-render'        => 'false',
		'nowprocket'              => true,
	);

	public static function register() {
		add_action( 'wp_head', array( __CLASS__, 'print_tag' ), self::PRIORITY );
	}

	/**
	 * Base URL of the Scruter CDN, without a trailing slash. A staging or local stack can override it with the
	 * constant SCRUTER_ANALYTICS_CDN_URL in wp-config.php (https, or http on localhost).
	 *
	 * @return string
	 */
	public static function cdn_url() {
		$default = 'https://cdn.scruter.net';
		$url     = defined( 'SCRUTER_ANALYTICS_CDN_URL' ) && is_string( SCRUTER_ANALYTICS_CDN_URL ) ? SCRUTER_ANALYTICS_CDN_URL : $default;
		if ( ! preg_match( '#^https://[a-z0-9.-]+(:\d+)?$#i', $url ) && ! preg_match( '#^http://(localhost|127\.0\.0\.1|[a-z0-9.-]+\.localhost)(:\d+)?$#i', $url ) ) {
			return $default;
		}
		return $url;
	}

	/**
	 * The host of the CDN (`cdn.scruter.net`), for the exclusion lists of optimisation plugins.
	 *
	 * @return string
	 */
	public static function cdn_host() {
		$host = wp_parse_url( self::cdn_url(), PHP_URL_HOST );
		return is_string( $host ) ? $host : 'cdn.scruter.net';
	}

	/**
	 * URL of the script.
	 *
	 * @return string
	 */
	public static function script_url() {
		return self::cdn_url() . '/s.js';
	}

	/**
	 * The attributes of the tag for the settings, in the order they are printed. Empty when the code is invalid.
	 *
	 * @param array $settings Settings (Scruter_Analytics_Settings::get()).
	 * @return array
	 */
	public static function attributes( array $settings ) {
		$code = Scruter_Analytics_Settings::normalize_code( isset( $settings['site_code'] ) ? $settings['site_code'] : '' );
		if ( '' === $code ) {
			return array();
		}
		$attributes = array(
			'defer'     => true,
			'src'       => self::script_url(),
			'data-site' => $code,
		);
		if ( ! empty( $settings['exclude_paths'] ) ) {
			$attributes['data-exclude'] = (string) $settings['exclude_paths'];
		}
		if ( ! empty( $settings['domains'] ) ) {
			$attributes['data-domains'] = (string) $settings['domains'];
		}
		if ( ! empty( $settings['honor_dnt'] ) ) {
			$attributes['data-honor-dnt'] = 'true';
		}
		$attributes = array_merge( $attributes, self::KEEP_AS_IS );

		/**
		 * Filters the attributes of the Scruter Analytics tag (`data-spa`, `data-include`…). `src` and `data-site`
		 * cannot be changed here.
		 *
		 * @param array  $attributes Attribute name → value (true for a bare attribute).
		 * @param string $code       The site code.
		 */
		$filtered = apply_filters( 'scruter_analytics_script_attributes', $attributes, $code );
		if ( is_array( $filtered ) ) {
			$attributes = $filtered;
		}
		$attributes['src']       = self::script_url();
		$attributes['data-site'] = $code;
		return $attributes;
	}

	/**
	 * Whether the logged-in user has one of the roles whose visits are not counted (a network super admin counts as an
	 * administrator).
	 *
	 * @param string[] $excluded Role slugs.
	 * @return bool
	 */
	public static function user_excluded( array $excluded ) {
		if ( ! $excluded || ! is_user_logged_in() ) {
			return false;
		}
		$user = wp_get_current_user();
		if ( array_intersect( $excluded, (array) $user->roles ) ) {
			return true;
		}
		return in_array( 'administrator', $excluded, true ) && is_multisite() && is_super_admin( $user->ID );
	}

	/**
	 * Whether this request shows the tag: a public page (not the admin, feeds, embeds or the Customizer preview), a
	 * code, the tag switched on and the visitor not excluded by role.
	 *
	 * @return bool
	 */
	public static function should_print() {
		$settings = Scruter_Analytics_Settings::get();
		$print    = '' !== Scruter_Analytics_Settings::active_code()
			&& ! is_admin() && ! is_feed() && ! is_embed() && ! is_customize_preview()
			&& ! self::user_excluded( $settings['exclude_roles'] );

		/**
		 * Filters whether the Scruter Analytics tag is printed on this request.
		 *
		 * @param bool $print Whether to print it.
		 */
		return (bool) apply_filters( 'scruter_analytics_should_print', $print );
	}

	public static function print_tag() {
		if ( ! self::should_print() ) {
			return;
		}
		$attributes = self::attributes( Scruter_Analytics_Settings::get() );
		if ( $attributes ) {
			// Escaped by WordPress; the `wp_script_attributes` filter lets a CSP plugin add its nonce.
			wp_print_script_tag( $attributes );
		}
	}
}
