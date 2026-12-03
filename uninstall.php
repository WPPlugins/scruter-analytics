<?php
/**
 * Removes the plugin's option when the plugin is deleted.
 *
 * @package ScruterAnalytics
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'scruter_analytics_settings' );

// The short-lived values of « Connect to Scruter » (they expire within 30 minutes anyway).
foreach ( get_users( array( 'fields' => 'ID', 'capability' => 'manage_options' ) ) as $scruter_analytics_user_id ) {
	delete_transient( 'scruter_analytics_connect_' . (int) $scruter_analytics_user_id );
	delete_transient( 'scruter_analytics_notice_' . (int) $scruter_analytics_user_id );
}

if ( is_multisite() ) {
	foreach ( get_sites( array( 'fields' => 'ids', 'number' => 0 ) ) as $scruter_analytics_blog_id ) {
		delete_blog_option( $scruter_analytics_blog_id, 'scruter_analytics_settings' );
	}
}
