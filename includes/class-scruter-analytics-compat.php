<?php
/**
 * Other plugins: the exclusion lists of caching and optimisation plugins, and the WP Consent API.
 *
 * A script delayed until the first interaction (« Delay JS ») counts only the visitors who click or scroll, and a
 * combined script loses its address, which the Scruter script needs. The tag carries the attributes most of them
 * read (Scruter_Analytics_Tag::KEEP_AS_IS); the plugins below only read their own lists, filled here. Each filter
 * only runs when its plugin is active.
 *
 * @package ScruterAnalytics
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Scruter_Analytics_Compat {

	/** The id of the inline script of a WooCommerce purchase, so that exclusion keywords match it too. */
	const INLINE_ID = 'scruter-analytics-purchase';

	public static function register() {
		// WP Rocket: Delay JavaScript execution, minify and combine.
		add_filter( 'rocket_delay_js_exclusions', array( __CLASS__, 'add_keywords' ) );
		add_filter( 'rocket_exclude_js', array( __CLASS__, 'add_script_path' ) );
		add_filter( 'rocket_minify_excluded_external_js', array( __CLASS__, 'add_host' ) );
		// LiteSpeed Cache: Load JS Deferred / Delayed, and JS minify and combine.
		add_filter( 'litespeed_optm_js_defer_exc', array( __CLASS__, 'add_keywords' ) );
		add_filter( 'litespeed_optimize_js_excludes', array( __CLASS__, 'add_keywords' ) );
		// Autoptimize: its exclusion list is a comma-separated string.
		add_filter( 'autoptimize_filter_js_exclude', array( __CLASS__, 'add_keywords_to_string' ) );
		// SiteGround Speed Optimizer: JavaScript combination (external scripts by host, inline ones by their start).
		add_filter( 'sgo_javascript_combine_excluded_external_paths', array( __CLASS__, 'add_host' ) );
		add_filter( 'sgo_javascript_combine_excluded_inline_content', array( __CLASS__, 'add_inline_start' ) );
		// Perfmatters and FlyingPress: Delay JavaScript.
		add_filter( 'perfmatters_delay_js_exclusions', array( __CLASS__, 'add_keywords' ) );
		add_filter( 'flying_press_exclude_from_delay:js', array( __CLASS__, 'add_keywords' ) );

		// WP Consent API: this plugin follows it. It sets no cookie and stores nothing about visitors, so it has no
		// consent to wait for (Scruter Analytics is designed for the CNIL consent exemption of audience measurement).
		add_filter( 'wp_consent_api_registered_' . plugin_basename( SCRUTER_ANALYTICS_FILE ), '__return_true' );
	}

	/**
	 * Keywords that match the tag (its host) and the purchase script (its id).
	 *
	 * @return string[]
	 */
	public static function keywords() {
		return array( Scruter_Analytics_Tag::cdn_host() . '/s.js', self::INLINE_ID );
	}

	/**
	 * Appends the keywords to a list of exclusions.
	 *
	 * @param mixed $list Exclusions given by the previous filter.
	 * @return array
	 */
	public static function add_keywords( $list ) {
		return self::merge( $list, self::keywords() );
	}

	/**
	 * Appends the script's path (WP Rocket matches it against the URL of external scripts too).
	 *
	 * @param mixed $list Exclusions given by the previous filter.
	 * @return array
	 */
	public static function add_script_path( $list ) {
		return self::merge( $list, array( Scruter_Analytics_Tag::cdn_host() . '/s.js' ) );
	}

	/**
	 * Appends the host of the CDN.
	 *
	 * @param mixed $list Exclusions given by the previous filter.
	 * @return array
	 */
	public static function add_host( $list ) {
		return self::merge( $list, array( Scruter_Analytics_Tag::cdn_host() ) );
	}

	/**
	 * Appends the first characters of the purchase script.
	 *
	 * @param mixed $list Exclusions given by the previous filter.
	 * @return array
	 */
	public static function add_inline_start( $list ) {
		return self::merge( $list, array( Scruter_Analytics_WooCommerce::QUEUE_STUB_START ) );
	}

	/**
	 * Appends the keywords to a comma-separated list.
	 *
	 * @param mixed $list Exclusions given by the previous filter.
	 * @return string
	 */
	public static function add_keywords_to_string( $list ) {
		$list = is_string( $list ) ? trim( $list ) : '';
		foreach ( self::keywords() as $keyword ) {
			if ( false === strpos( $list, $keyword ) ) {
				$list .= ( '' === $list ? '' : ', ' ) . $keyword;
			}
		}
		return $list;
	}

	/**
	 * @param mixed    $list  A list, or anything another plugin returned.
	 * @param string[] $items Items to add.
	 * @return array
	 */
	private static function merge( $list, array $items ) {
		$list = is_array( $list ) ? $list : array();
		foreach ( $items as $item ) {
			if ( ! in_array( $item, $list, true ) ) {
				$list[] = $item;
			}
		}
		return $list;
	}
}
