<?php
/**
 * Plugin Name:       Scruter Analytics
 * Plugin URI:        https://scruter.net/docs/wordpress
 * Description:       Privacy-first audience measurement by Scruter Analytics, a European web analytics service without cookies. Adds the Scruter Analytics script to the public pages of the site.
 * Version:           1.0.0
 * Requires at least: 6.7
 * Requires PHP:      7.4
 * Author:            Scruter
 * Author URI:        https://scruter.net
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       scruter-analytics
 * Domain Path:       /languages
 *
 * @package ScruterAnalytics
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SCRUTER_ANALYTICS_VERSION', '1.0.0' );
define( 'SCRUTER_ANALYTICS_FILE', __FILE__ );
define( 'SCRUTER_ANALYTICS_DIR', plugin_dir_path( __FILE__ ) );

// WordPress 6.8+ registers the bundled translations (Domain Path) by itself; 6.7 only reads the language packs.
if ( isset( $GLOBALS['wp_textdomain_registry'] ) && is_object( $GLOBALS['wp_textdomain_registry'] )
	&& method_exists( $GLOBALS['wp_textdomain_registry'], 'set_custom_path' ) && version_compare( get_bloginfo( 'version' ), '6.8', '<' ) ) {
	$GLOBALS['wp_textdomain_registry']->set_custom_path( 'scruter-analytics', SCRUTER_ANALYTICS_DIR . 'languages' );
}

require_once SCRUTER_ANALYTICS_DIR . 'includes/class-scruter-analytics-settings.php';
require_once SCRUTER_ANALYTICS_DIR . 'includes/class-scruter-analytics-tag.php';
require_once SCRUTER_ANALYTICS_DIR . 'includes/class-scruter-analytics-compat.php';
require_once SCRUTER_ANALYTICS_DIR . 'includes/class-scruter-analytics-woocommerce.php';
require_once SCRUTER_ANALYTICS_DIR . 'includes/class-scruter-analytics-admin.php';
require_once SCRUTER_ANALYTICS_DIR . 'includes/class-scruter-analytics-connect.php';

/**
 * Wires the plugin. The visitor's browser loads the Scruter Analytics script; the plugin only places it.
 */
function scruter_analytics_boot() {
	Scruter_Analytics_Tag::register();
	Scruter_Analytics_Compat::register();
	Scruter_Analytics_WooCommerce::register();

	if ( is_admin() ) {
		Scruter_Analytics_Admin::register();
		Scruter_Analytics_Connect::register();
	}
}
add_action( 'plugins_loaded', 'scruter_analytics_boot' );

// WooCommerce reads its compatibility declarations before `plugins_loaded` ends: registered at load time.
add_action( 'before_woocommerce_init', array( 'Scruter_Analytics_WooCommerce', 'declare_compatibility' ) );
