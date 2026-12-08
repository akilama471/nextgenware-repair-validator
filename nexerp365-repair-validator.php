<?php
/**
 * Plugin Name:       NexErp365 Repair Validator
 * Plugin URI:        https://github.com/akilama471
 * Description:       Lightweight ERP Repair Status Tracker with QR code auto-fill/auto-submit, in-page QR scanner, caching, and Nextgenware Admin API settings.
 * Version:           1.1.0
 * Author:            H.G Akila Madhushanka
 * Author URI:        https://github.com/akilama471
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Text Domain:       nexerp365-repair-validator
 * License:           GPL-3.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-3.0.html
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'NEXERP365_RV_VERSION', '1.1.0' );
define( 'NEXERP365_RV_DIR', plugin_dir_path( __FILE__ ) );
define( 'NEXERP365_RV_URL', plugin_dir_url( __FILE__ ) );
define( 'NEXERP365_RV_BASENAME', plugin_basename( __FILE__ ) );

require_once NEXERP365_RV_DIR . 'includes/class-nexerp365-rv-settings.php';
require_once NEXERP365_RV_DIR . 'includes/class-nexerp365-rv-api.php';
require_once NEXERP365_RV_DIR . 'includes/class-nexerp365-rv-shortcode.php';

/**
 * Bootstrap plugin components on plugins_loaded.
 */
add_action( 'plugins_loaded', function () {
	NexErp365_RV_API::init();
	NexErp365_RV_Shortcode::init();

	if ( is_admin() ) {
		NexErp365_RV_Settings::init();
	}
} );

/**
 * Add author & social links to the Plugins page row meta.
 */
add_filter( 'plugin_row_meta', function ( $links, $file ) {
	if ( plugin_basename( __FILE__ ) === $file ) {
		$links['ngw_web']    = '<a href="' . esc_url( 'https://www.nextgenware.lk' ) . '" target="_blank" rel="noopener">Nextgenware</a>';
		$links['ngw_github'] = '<a href="' . esc_url( 'https://github.com/akilama471' ) . '" target="_blank" rel="noopener">GitHub</a>';
		$links['ngw_port']   = '<a href="' . esc_url( 'https://akilama471.github.io' ) . '" target="_blank" rel="noopener">Portfolio</a>';
	}
	return $links;
}, 10, 2 );
