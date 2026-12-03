<?php
/**
 * The plugin's single option: the site code, the switches and the script options.
 *
 * @package ScruterAnalytics
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Scruter_Analytics_Settings {

	const OPTION = 'scruter_analytics_settings';

	/** Most paths and hostnames kept in a list (the script reads them on every page). */
	const MAX_ITEMS = 30;

	/** Default name of the purchase event (WooCommerce). */
	const DEFAULT_EVENT = 'Purchase';

	/**
	 * Defaults. `enabled` switches the tag off without forgetting the code; `exclude_roles` are the roles whose
	 * logged-in visits are not counted; `exclude_paths`, `domains` and `honor_dnt` become the script's attributes;
	 * `woocommerce_revenue` sends the revenue of each WooCommerce order once, as `revenue_event`.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'site_code'           => '',
			'enabled'             => 1,
			'exclude_roles'       => array( 'administrator' ),
			'exclude_paths'       => '',
			'domains'             => '',
			'honor_dnt'           => 0,
			'woocommerce_revenue' => 1,
			'revenue_event'       => self::DEFAULT_EVENT,
		);
	}

	/**
	 * The stored settings, completed with the defaults and checked again.
	 *
	 * @return array
	 */
	public static function get() {
		$stored = get_option( self::OPTION, array() );
		if ( ! is_array( $stored ) ) {
			$stored = array();
		}
		$s = array_merge( self::defaults(), $stored );
		return array(
			'site_code'           => self::normalize_code( $s['site_code'] ),
			'enabled'             => empty( $s['enabled'] ) ? 0 : 1,
			'exclude_roles'       => self::normalize_roles( $s['exclude_roles'] ),
			'exclude_paths'       => implode( ',', self::normalize_paths( $s['exclude_paths'] )['items'] ),
			'domains'             => implode( ',', self::normalize_domains( $s['domains'] )['items'] ),
			'honor_dnt'           => empty( $s['honor_dnt'] ) ? 0 : 1,
			'woocommerce_revenue' => empty( $s['woocommerce_revenue'] ) ? 0 : 1,
			'revenue_event'       => self::normalize_event( $s['revenue_event'] ),
		);
	}

	/**
	 * The site code to use on the front end: valid, enabled, else an empty string.
	 *
	 * @return string
	 */
	public static function active_code() {
		$settings = self::get();
		return $settings['enabled'] ? $settings['site_code'] : '';
	}

	/**
	 * Turns what a person pasted into a site code. Accepts the bare code (`atmona01`), the whole tag
	 * (`<script defer src="https://cdn.scruter.net/s.js" data-site="ATMONA01"></script>`) or the console's address of
	 * the site (`https://app.scruter.net/sites/ATMONA01`). Returns the upper-case code, or an empty string.
	 *
	 * @param mixed $raw Pasted value.
	 * @return string
	 */
	public static function normalize_code( $raw ) {
		if ( ! is_string( $raw ) ) {
			return '';
		}
		$raw = trim( $raw );
		if ( '' === $raw || strlen( $raw ) > 2048 ) {
			return '';
		}
		if ( preg_match( '#data-site\s*=\s*["\']?([A-Za-z0-9]{6,16})(?![A-Za-z0-9])#', $raw, $m ) ) {
			$raw = $m[1];
		} elseif ( preg_match( '#/sites/([A-Za-z0-9]{6,16})(?![A-Za-z0-9])#', $raw, $m ) ) {
			$raw = $m[1];
		}
		if ( ! preg_match( '/^[A-Za-z0-9]{6,16}$/', $raw ) ) {
			return '';
		}
		return strtoupper( $raw );
	}

	/**
	 * The roles that exist among `$raw` (role slugs).
	 *
	 * @param mixed $raw Submitted or stored roles.
	 * @return string[]
	 */
	public static function normalize_roles( $raw ) {
		if ( ! is_array( $raw ) ) {
			return array();
		}
		$known = self::role_names();
		$roles = array();
		foreach ( $raw as $role ) {
			if ( is_string( $role ) && isset( $known[ $role ] ) && ! in_array( $role, $roles, true ) ) {
				$roles[] = $role;
			}
		}
		return $roles;
	}

	/**
	 * Role slug → translated name.
	 *
	 * @return array
	 */
	public static function role_names() {
		$names = function_exists( 'wp_roles' ) ? wp_roles()->get_names() : array();
		$out   = array();
		foreach ( $names as $slug => $name ) {
			$out[ (string) $slug ] = function_exists( 'translate_user_role' ) ? translate_user_role( $name ) : $name;
		}
		return $out;
	}

	/**
	 * Splits a list typed with commas, spaces or new lines.
	 *
	 * @param mixed $raw The list.
	 * @return string[]
	 */
	private static function split( $raw ) {
		if ( is_array( $raw ) ) {
			$raw = implode( ',', array_filter( $raw, 'is_string' ) );
		}
		if ( ! is_string( $raw ) ) {
			return array();
		}
		$parts = preg_split( '/[\s,]+/', $raw );
		return array_values( array_filter( is_array( $parts ) ? $parts : array(), 'strlen' ) );
	}

	/**
	 * The paths of `data-exclude`: each starts with `/`, letters, digits and `/ - _ . ~ % * + ( ) : @ !` only (the `*`
	 * stands for anything, as in the script). Returns the kept paths and whether something was left out.
	 *
	 * @param mixed $raw Typed list.
	 * @return array{items: string[], dropped: bool}
	 */
	public static function normalize_paths( $raw ) {
		$items   = array();
		$dropped = false;
		foreach ( self::split( $raw ) as $path ) {
			if ( strlen( $path ) <= 200 && preg_match( '#^/[A-Za-z0-9/\-_.~%*+():@!]*$#', $path ) ) {
				if ( ! in_array( $path, $items, true ) ) {
					$items[] = $path;
				}
			} else {
				$dropped = true;
			}
		}
		if ( count( $items ) > self::MAX_ITEMS ) {
			$items   = array_slice( $items, 0, self::MAX_ITEMS );
			$dropped = true;
		}
		return array(
			'items'   => $items,
			'dropped' => $dropped,
		);
	}

	/**
	 * The hostnames of `data-domains`, lower case. A pasted address keeps its host (`https://www.example.com/a` →
	 * `www.example.com`). Returns the kept hostnames and whether something was left out.
	 *
	 * @param mixed $raw Typed list.
	 * @return array{items: string[], dropped: bool}
	 */
	public static function normalize_domains( $raw ) {
		$items   = array();
		$dropped = false;
		foreach ( self::split( $raw ) as $host ) {
			$host = strtolower( $host );
			if ( preg_match( '#^[a-z][a-z0-9+.-]*://([^/?\#:]+)#', $host, $m ) ) {
				$host = $m[1];
			}
			$host = rtrim( $host, '.' );
			if ( strlen( $host ) <= 253 && preg_match( '/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)*[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?$/', $host ) ) {
				if ( ! in_array( $host, $items, true ) ) {
					$items[] = $host;
				}
			} else {
				$dropped = true;
			}
		}
		if ( count( $items ) > self::MAX_ITEMS ) {
			$items   = array_slice( $items, 0, self::MAX_ITEMS );
			$dropped = true;
		}
		return array(
			'items'   => $items,
			'dropped' => $dropped,
		);
	}

	/**
	 * The name of the purchase event: plain text, at most 120 characters, the default when empty.
	 *
	 * @param mixed $raw Typed name.
	 * @return string
	 */
	public static function normalize_event( $raw ) {
		if ( ! is_string( $raw ) ) {
			return self::DEFAULT_EVENT;
		}
		$name = trim( preg_replace( '/[\x00-\x1F\x7F<>]+/', ' ', $raw ) );
		$name = preg_replace( '/\s+/', ' ', $name );
		if ( function_exists( 'mb_substr' ) ) {
			$name = mb_substr( $name, 0, 120 );
		} else {
			$name = substr( $name, 0, 120 );
		}
		return '' === $name ? self::DEFAULT_EVENT : $name;
	}

	/**
	 * `sanitize_callback` of the option. An invalid code keeps the previous one and says why; list items that are not
	 * paths or hostnames are left out, with a notice.
	 *
	 * @param mixed $input Submitted form values.
	 * @return array
	 */
	public static function sanitize( $input ) {
		$previous = self::get();
		if ( ! is_array( $input ) ) {
			return $previous;
		}

		$submitted = isset( $input['site_code'] ) && is_string( $input['site_code'] ) ? trim( $input['site_code'] ) : '';
		$code      = self::normalize_code( $submitted );
		if ( '' !== $submitted && '' === $code ) {
			add_settings_error(
				self::OPTION,
				'scruter_analytics_site_code',
				__( 'This is not a valid Scruter site code. It looks like ATMONA01: 6 to 16 letters and digits. You find it in the Scruter console, in Site settings › Script.', 'scruter-analytics' ),
				'error'
			);
			$code = $previous['site_code'];
		}

		$paths = self::normalize_paths( isset( $input['exclude_paths'] ) ? $input['exclude_paths'] : '' );
		if ( $paths['dropped'] ) {
			add_settings_error(
				self::OPTION,
				'scruter_analytics_exclude_paths',
				__( 'Some pages to leave out were not kept: each one starts with / (for example /my-account/*), 30 at most.', 'scruter-analytics' ),
				'warning'
			);
		}
		$domains = self::normalize_domains( isset( $input['domains'] ) ? $input['domains'] : '' );
		if ( $domains['dropped'] ) {
			add_settings_error(
				self::OPTION,
				'scruter_analytics_domains',
				__( 'Some domains were not kept: write host names only, such as example.com, 30 at most.', 'scruter-analytics' ),
				'warning'
			);
		}

		return array(
			'site_code'           => $code,
			'enabled'             => empty( $input['enabled'] ) ? 0 : 1,
			'exclude_roles'       => self::normalize_roles( isset( $input['exclude_roles'] ) ? $input['exclude_roles'] : array() ),
			'exclude_paths'       => implode( ',', $paths['items'] ),
			'domains'             => implode( ',', $domains['items'] ),
			'honor_dnt'           => empty( $input['honor_dnt'] ) ? 0 : 1,
			// The WooCommerce fields are only on the form while WooCommerce is active: keep them otherwise.
			'woocommerce_revenue' => isset( $input['woocommerce_shown'] ) ? ( empty( $input['woocommerce_revenue'] ) ? 0 : 1 ) : $previous['woocommerce_revenue'],
			'revenue_event'       => isset( $input['revenue_event'] ) ? self::normalize_event( $input['revenue_event'] ) : $previous['revenue_event'],
		);
	}
}
