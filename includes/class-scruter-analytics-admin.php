<?php
/**
 * Settings page: Settings › Scruter Analytics.
 *
 * @package ScruterAnalytics
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Scruter_Analytics_Admin {

	const PAGE = 'scruter-analytics';

	public static function register() {
		add_action( 'admin_menu', array( __CLASS__, 'add_menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
		add_action( 'admin_notices', array( __CLASS__, 'missing_code_notice' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_styles' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( SCRUTER_ANALYTICS_FILE ), array( __CLASS__, 'action_links' ) );
	}

	public static function add_menu() {
		add_options_page(
			__( 'Scruter Analytics', 'scruter-analytics' ),
			__( 'Scruter Analytics', 'scruter-analytics' ),
			'manage_options',
			self::PAGE,
			array( __CLASS__, 'render_page' )
		);
	}

	public static function register_settings() {
		register_setting(
			'scruter_analytics',
			Scruter_Analytics_Settings::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( 'Scruter_Analytics_Settings', 'sanitize' ),
				'default'           => Scruter_Analytics_Settings::defaults(),
				'show_in_rest'      => false,
			)
		);
	}

	public static function enqueue_styles( $hook ) {
		if ( 'settings_page_' . self::PAGE !== $hook ) {
			return;
		}
		wp_enqueue_style( 'scruter-analytics-admin', plugins_url( 'assets/css/admin.css', SCRUTER_ANALYTICS_FILE ), array(), SCRUTER_ANALYTICS_VERSION );
	}

	public static function action_links( $links ) {
		$settings = '<a href="' . esc_url( self::page_url() ) . '">' . esc_html__( 'Settings', 'scruter-analytics' ) . '</a>';
		array_unshift( $links, $settings );
		return $links;
	}

	public static function page_url() {
		return admin_url( 'options-general.php?page=' . self::PAGE );
	}

	/**
	 * Reminder on the Plugins screen while no code is set.
	 */
	public static function missing_code_notice() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || 'plugins' !== $screen->id || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		if ( '' !== Scruter_Analytics_Settings::get()['site_code'] ) {
			return;
		}
		$message = sprintf(
			/* translators: %s: link to the settings page. */
			esc_html__( 'Scruter Analytics is active but has no site code yet, so nothing is measured. %s', 'scruter-analytics' ),
			'<a href="' . esc_url( self::page_url() ) . '">' . esc_html__( 'Connect it to Scruter', 'scruter-analytics' ) . '</a>'
		);
		echo '<div class="notice notice-warning"><p>' . $message . '</p></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
	}

	/**
	 * Base of the Scruter site for the language of the WordPress admin (French at the root).
	 *
	 * @return string
	 */
	public static function public_base() {
		$locale = function_exists( 'determine_locale' ) ? determine_locale() : get_locale();
		$prefix = '';
		if ( 0 === strpos( $locale, 'de' ) ) {
			$prefix = '/de';
		} elseif ( 0 !== strpos( $locale, 'fr' ) ) {
			$prefix = '/en';
		}
		return 'https://scruter.net' . $prefix;
	}

	/**
	 * The console page that shows the site code: Site settings › Script, or the list of sites.
	 *
	 * @param string $code The site code, or an empty string.
	 * @return string
	 */
	public static function console_url( $code ) {
		$base = Scruter_Analytics_Connect::console_url();
		return '' !== $code ? $base . '/sites/' . rawurlencode( $code ) . '/settings?tab=script' : $base . '/sites';
	}

	public static function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$settings = Scruter_Analytics_Settings::get();
		$name     = Scruter_Analytics_Settings::OPTION;
		$code     = $settings['site_code'];
		$live     = '' !== $code && $settings['enabled'];
		$docs     = self::public_base() . '/docs/wordpress';

		echo '<div class="wrap scruter-analytics">';
		echo '<h1>' . esc_html__( 'Scruter Analytics', 'scruter-analytics' ) . '</h1>';
		settings_errors();

		if ( $live ) {
			echo '<div class="scruter-analytics__status scruter-analytics__status--on"><strong>' . esc_html__( 'Scruter Analytics is measuring this site.', 'scruter-analytics' ) . '</strong> ';
			printf(
				/* translators: %s: the site code. */
				esc_html__( 'The script is added to every public page, with the code %s.', 'scruter-analytics' ),
				'<code>' . esc_html( $code ) . '</code>'
			);
			echo '</div>';
		} elseif ( '' !== $code ) {
			echo '<div class="scruter-analytics__status scruter-analytics__status--off"><strong>' . esc_html__( 'The script is switched off.', 'scruter-analytics' ) . '</strong> ' . esc_html__( 'Nothing is measured.', 'scruter-analytics' ) . '</div>';
		} else {
			echo '<div class="scruter-analytics__status scruter-analytics__status--off"><strong>' . esc_html__( 'Connect the plugin to Scruter, or enter your site code, to start.', 'scruter-analytics' ) . '</strong> ' . esc_html__( 'Until then nothing is measured.', 'scruter-analytics' ) . '</div>';
		}

		Scruter_Analytics_Connect::render();

		echo '<h2>' . esc_html__( 'Settings', 'scruter-analytics' ) . '</h2>';
		echo '<form method="post" action="options.php">';
		settings_fields( 'scruter_analytics' );
		echo '<table class="form-table" role="presentation"><tbody>';

		echo '<tr><th scope="row"><label for="scruter-analytics-site-code">' . esc_html__( 'Site code', 'scruter-analytics' ) . '</label></th><td>';
		echo '<input type="text" id="scruter-analytics-site-code" class="regular-text code" name="' . esc_attr( $name ) . '[site_code]" value="' . esc_attr( $code ) . '" maxlength="2048" autocomplete="off" spellcheck="false" placeholder="ATMONA01" aria-describedby="scruter-analytics-site-code-help">';
		echo '<p class="description" id="scruter-analytics-site-code-help">' . sprintf(
			/* translators: %s: link to the Scruter console. */
			esc_html__( 'Filled in by « Connect to Scruter », or find it in the %s, in Site settings › Script. You can also paste the whole script tag.', 'scruter-analytics' ),
			'<a href="' . esc_url( self::console_url( $code ) ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Scruter console', 'scruter-analytics' ) . '</a>'
		) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the link is escaped above.
		echo '</td></tr>';

		echo '<tr><th scope="row">' . esc_html__( 'Script', 'scruter-analytics' ) . '</th><td><label>';
		echo '<input type="checkbox" name="' . esc_attr( $name ) . '[enabled]" value="1"' . checked( 1, $settings['enabled'], false ) . '> ';
		echo esc_html__( 'Measure the visits of this site', 'scruter-analytics' ) . '</label></td></tr>';

		echo '<tr><th scope="row">' . esc_html__( 'Logged-in visitors', 'scruter-analytics' ) . '</th><td><fieldset><legend class="screen-reader-text">' . esc_html__( 'Do not count the visits of logged-in users with these roles', 'scruter-analytics' ) . '</legend>';
		echo '<p class="description scruter-analytics__lead">' . esc_html__( 'Do not count the visits of logged-in users with these roles:', 'scruter-analytics' ) . '</p>';
		echo '<div class="scruter-analytics__roles">';
		foreach ( Scruter_Analytics_Settings::role_names() as $slug => $role ) {
			echo '<label><input type="checkbox" name="' . esc_attr( $name ) . '[exclude_roles][]" value="' . esc_attr( $slug ) . '"' . checked( in_array( $slug, $settings['exclude_roles'], true ), true, false ) . '> ' . esc_html( $role ) . '</label>';
		}
		echo '</div></fieldset></td></tr>';

		echo '<tr><th scope="row"><label for="scruter-analytics-exclude">' . esc_html__( 'Pages not measured', 'scruter-analytics' ) . '</label></th><td>';
		echo '<input type="text" id="scruter-analytics-exclude" class="large-text code" name="' . esc_attr( $name ) . '[exclude_paths]" value="' . esc_attr( str_replace( ',', ', ', $settings['exclude_paths'] ) ) . '" autocomplete="off" spellcheck="false" placeholder="/my-account/*, /cart" aria-describedby="scruter-analytics-exclude-help">';
		echo '<p class="description" id="scruter-analytics-exclude-help">' . esc_html__( 'Paths separated by commas; * stands for the rest of the address. Nothing is sent from these pages.', 'scruter-analytics' ) . '</p>';
		echo '</td></tr>';

		echo '<tr><th scope="row"><label for="scruter-analytics-domains">' . esc_html__( 'Measured domains', 'scruter-analytics' ) . '</label></th><td>';
		echo '<input type="text" id="scruter-analytics-domains" class="large-text code" name="' . esc_attr( $name ) . '[domains]" value="' . esc_attr( str_replace( ',', ', ', $settings['domains'] ) ) . '" autocomplete="off" spellcheck="false" placeholder="example.com" aria-describedby="scruter-analytics-domains-help">';
		echo '<p class="description" id="scruter-analytics-domains-help">' . esc_html__( 'Leave empty to measure every domain of the site. Otherwise only these host names send visits (a leading www. is ignored): a staging copy of the site then sends nothing.', 'scruter-analytics' ) . '</p>';
		echo '</td></tr>';

		echo '<tr><th scope="row">' . esc_html__( 'Do Not Track', 'scruter-analytics' ) . '</th><td><label>';
		echo '<input type="checkbox" name="' . esc_attr( $name ) . '[honor_dnt]" value="1"' . checked( 1, $settings['honor_dnt'], false ) . '> ';
		echo esc_html__( 'Send nothing from browsers that ask not to be tracked', 'scruter-analytics' ) . '</label></td></tr>';

		if ( Scruter_Analytics_WooCommerce::active() ) {
			echo '<tr><th scope="row">' . esc_html__( 'WooCommerce', 'scruter-analytics' ) . '</th><td>';
			echo '<input type="hidden" name="' . esc_attr( $name ) . '[woocommerce_shown]" value="1">';
			echo '<label><input type="checkbox" name="' . esc_attr( $name ) . '[woocommerce_revenue]" value="1"' . checked( 1, $settings['woocommerce_revenue'], false ) . '> ';
			echo esc_html__( 'Send the revenue of each order, once, from its order received page', 'scruter-analytics' ) . '</label>';
			echo '<p class="scruter-analytics__event"><label for="scruter-analytics-event">' . esc_html__( 'Event name', 'scruter-analytics' ) . '</label> ';
			echo '<input type="text" id="scruter-analytics-event" class="regular-text" name="' . esc_attr( $name ) . '[revenue_event]" value="' . esc_attr( $settings['revenue_event'] ) . '" maxlength="120" autocomplete="off"></p>';
			echo '<p class="description">' . esc_html__( 'Only the order total and its currency are sent: no order number, no customer data. Create a goal on this event in Scruter to see the revenue by source.', 'scruter-analytics' ) . '</p>';
			echo '</td></tr>';
		}

		echo '</tbody></table>';
		submit_button();
		echo '</form>';

		echo '<h2>' . esc_html__( 'Good to know', 'scruter-analytics' ) . '</h2><ul class="scruter-analytics__notes">';
		echo '<li>' . esc_html__( 'Scruter Analytics sets no cookie and stores no personal data: no consent banner is needed for it.', 'scruter-analytics' ) . '</li>';
		echo '<li>' . esc_html__( 'With Scruter CMP, there is nothing to set: the banner never blocks Scruter Analytics, and the CMP does not load it a second time.', 'scruter-analytics' ) . '</li>';
		echo '<li>' . esc_html__( 'Outbound links, file downloads and the other measurement options are set in the Scruter console, in Site settings › Script.', 'scruter-analytics' ) . '</li>';
		echo '<li>' . esc_html__( 'The script is kept out of the « Delay JavaScript » options of caching plugins. If yours still delays it, exclude cdn.scruter.net from them and clear its cache.', 'scruter-analytics' ) . '</li>';
		echo '<li>' . esc_html__( 'If the Scruter script is also in your theme or added by another plugin, remove it there: visits would be counted twice.', 'scruter-analytics' ) . '</li>';
		echo '</ul>';
		echo '<p><a href="' . esc_url( $docs ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Scruter Analytics documentation', 'scruter-analytics' ) . '</a></p>';
		echo '</div>';
	}
}
