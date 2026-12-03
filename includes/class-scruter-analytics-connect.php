<?php
/**
 * « Connect to Scruter »: instead of copying the site code by hand, the administrator opens the Scruter console
 * (app.scruter.net), picks one of their Scruter Analytics sites and comes back here with its code (docs/API.md §15.11,
 * `product=analytics`).
 *
 * Nothing secret travels: the console receives the address of this settings page and a random state, and sends back
 * the public site code with that state. The state is single use, bound to the administrator who started, and expires
 * after 30 minutes; the console only sends a code back to a domain of the chosen site (its domain, a subdomain, or one
 * of its allowed domains).
 *
 * @package ScruterAnalytics
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Scruter_Analytics_Connect {

	const ACTION      = 'scruter_analytics_connect';
	const TTL         = 1800;
	const PARAM_CODE  = 'scruter_site_code';
	const PARAM_STATE = 'scruter_state';

	public static function register() {
		add_action( 'admin_post_' . self::ACTION, array( __CLASS__, 'start' ) );
		add_action( 'admin_init', array( __CLASS__, 'handle_return' ) );
		add_filter( 'allowed_redirect_hosts', array( __CLASS__, 'allowed_hosts' ) );
	}

	/**
	 * Base URL of the Scruter console, without a trailing slash. A staging or local stack can override it with the
	 * constant SCRUTER_ANALYTICS_CONSOLE_URL in wp-config.php (https, or http on localhost).
	 *
	 * @return string
	 */
	public static function console_url() {
		$default = 'https://app.scruter.net';
		$url     = defined( 'SCRUTER_ANALYTICS_CONSOLE_URL' ) && is_string( SCRUTER_ANALYTICS_CONSOLE_URL ) ? SCRUTER_ANALYTICS_CONSOLE_URL : $default;
		if ( ! preg_match( '#^https://[a-z0-9.-]+(:\d+)?$#i', $url ) && ! preg_match( '#^http://(localhost|127\.0\.0\.1|[a-z0-9.-]+\.localhost)(:\d+)?$#i', $url ) ) {
			return $default;
		}
		return $url;
	}

	/**
	 * The console is the one external host this plugin redirects to.
	 *
	 * @param string[] $hosts Allowed hosts.
	 * @return string[]
	 */
	public static function allowed_hosts( $hosts ) {
		$host = wp_parse_url( self::console_url(), PHP_URL_HOST );
		if ( is_string( $host ) && '' !== $host ) {
			$hosts[] = $host;
		}
		return $hosts;
	}

	/**
	 * The console page that picks the site: platform, product, return address (this settings page) and state.
	 *
	 * @param string $state The state of this connection.
	 * @return string
	 */
	public static function connect_url( $state ) {
		return add_query_arg(
			array(
				'platform'   => 'wordpress',
				'product'    => 'analytics',
				'return_url' => rawurlencode( Scruter_Analytics_Admin::page_url() ),
				'state'      => rawurlencode( $state ),
			),
			self::console_url() . '/integrations/connect'
		);
	}

	private static function transient_key( $user_id ) {
		return 'scruter_analytics_connect_' . (int) $user_id;
	}

	private static function notice_key( $user_id ) {
		return 'scruter_analytics_notice_' . (int) $user_id;
	}

	/**
	 * `admin-post.php?action=scruter_analytics_connect` (the button's form): remembers a new state, goes to the console.
	 */
	public static function start() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to manage options for this site.', 'scruter-analytics' ), 403 );
		}
		check_admin_referer( self::ACTION );
		$state = wp_generate_password( 40, false, false );
		set_transient( self::transient_key( get_current_user_id() ), $state, self::TTL );
		wp_safe_redirect( self::connect_url( $state ) );
		exit;
	}

	/**
	 * Checks a return from the console: the state must be the one this administrator started, unused and fresh.
	 *
	 * @param int    $user_id The current user.
	 * @param string $state   The state sent back.
	 * @return bool
	 */
	public static function consume_state( $user_id, $state ) {
		$key      = self::transient_key( $user_id );
		$expected = get_transient( $key );
		delete_transient( $key );
		return is_string( $expected ) && '' !== $expected && is_string( $state ) && hash_equals( $expected, $state );
	}

	/**
	 * The settings page loaded with `scruter_site_code` and `scruter_state`: saves the code when the state matches,
	 * then reloads the page without them.
	 */
	public static function handle_return() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- the state of the connection, checked below, is this request's nonce.
		if ( ! isset( $_GET['page'], $_GET[ self::PARAM_CODE ], $_GET[ self::PARAM_STATE ] ) || Scruter_Analytics_Admin::PAGE !== $_GET['page'] ) {
			return;
		}
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$code  = Scruter_Analytics_Settings::normalize_code( sanitize_text_field( wp_unslash( $_GET[ self::PARAM_CODE ] ) ) );
		$state = sanitize_text_field( wp_unslash( $_GET[ self::PARAM_STATE ] ) );
		// phpcs:enable WordPress.Security.NonceVerification.Recommended
		$user = get_current_user_id();

		if ( ! self::consume_state( $user, $state ) ) {
			$notice = 'expired';
		} elseif ( '' === $code ) {
			$notice = 'invalid';
		} else {
			$settings              = Scruter_Analytics_Settings::get();
			$settings['site_code'] = $code;
			update_option( Scruter_Analytics_Settings::OPTION, $settings );
			$notice = 'connected';
		}
		set_transient( self::notice_key( $user ), $notice, 300 );
		wp_safe_redirect( Scruter_Analytics_Admin::page_url() );
		exit;
	}

	/**
	 * The result of the last return, once (`connected`, `expired`, `invalid` or an empty string).
	 *
	 * @return string
	 */
	public static function take_notice() {
		$key    = self::notice_key( get_current_user_id() );
		$notice = get_transient( $key );
		if ( false !== $notice ) {
			delete_transient( $key );
		}
		return is_string( $notice ) ? $notice : '';
	}

	/**
	 * The « Connect to Scruter » block of the settings page.
	 */
	public static function render() {
		$notice = self::take_notice();
		if ( 'connected' === $notice ) {
			echo '<div class="notice notice-success inline"><p>' . esc_html__( 'Connected: the site code was filled in from your Scruter account.', 'scruter-analytics' ) . '</p></div>';
		} elseif ( 'expired' === $notice ) {
			echo '<div class="notice notice-error inline"><p>' . esc_html__( 'This connection has expired or was not started here. Click « Connect to Scruter » again.', 'scruter-analytics' ) . '</p></div>';
		} elseif ( 'invalid' === $notice ) {
			echo '<div class="notice notice-error inline"><p>' . esc_html__( 'The Scruter console sent back a site code this plugin does not accept. Paste the code by hand below.', 'scruter-analytics' ) . '</p></div>';
		}

		echo '<div class="scruter-analytics__connect">';
		echo '<h2>' . esc_html__( 'Connect to Scruter', 'scruter-analytics' ) . '</h2>';
		echo '<p>' . esc_html__( 'Sign in to your Scruter account, choose the site and come back here with its code filled in. Only the public site code is sent back; no password or key is shared.', 'scruter-analytics' ) . '</p>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		echo '<input type="hidden" name="action" value="' . esc_attr( self::ACTION ) . '">';
		wp_nonce_field( self::ACTION );
		submit_button( __( 'Connect to Scruter', 'scruter-analytics' ), 'primary', 'scruter-analytics-connect', false );
		echo '</form>';
		echo '<p class="description">' . esc_html__( 'Opens app.scruter.net. The domain of this WordPress admin must be the domain of the Scruter site, one of its subdomains or one of its allowed domains; otherwise paste the code below.', 'scruter-analytics' ) . '</p>';
		echo '</div>';
	}
}
