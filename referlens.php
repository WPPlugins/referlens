<?php
/**
 * Plugin Name:       Referlens – AI Referral & Crawler Analytics
 * Plugin URI:        https://wordpress.org/plugins/referlens/
 * Description:       See how many visitors ChatGPT, Perplexity, Claude, Gemini and Copilot send you, and which AI bots crawl your site. Cookie-free, no IP addresses stored.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            unservant
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       referlens
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'AITT_VERSION', '1.0.0' );
define( 'AITT_FILE', __FILE__ );
define( 'AITT_DIR', plugin_dir_path( __FILE__ ) );
define( 'AITT_URL', plugin_dir_url( __FILE__ ) );
define( 'AITT_DB_VERSION', '1' );
define( 'AITT_PRO_URL', 'https://checkout.freemius.com/plugin/47943/plan/84459/' );

require_once AITT_DIR . 'includes/sources.php';
require_once AITT_DIR . 'includes/store.php';
require_once AITT_DIR . 'includes/tracker.php';
require_once AITT_DIR . 'includes/admin.php';

register_activation_hook( __FILE__, 'aitt_activate' );
register_deactivation_hook( __FILE__, 'aitt_deactivate' );

/**
 * Create the events table and schedule daily cleanup.
 */
function aitt_activate() {
	aitt_install_table();
	if ( ! wp_next_scheduled( 'aitt_daily_cleanup' ) ) {
		wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'aitt_daily_cleanup' );
	}
}

/**
 * Stop the cleanup schedule. Data is kept until the plugin is deleted.
 */
function aitt_deactivate() {
	wp_clear_scheduled_hook( 'aitt_daily_cleanup' );
}

add_action( 'plugins_loaded', 'aitt_maybe_upgrade' );

/**
 * Re-run the table install when the schema version changes.
 */
function aitt_maybe_upgrade() {
	if ( get_option( 'aitt_db_version' ) !== AITT_DB_VERSION ) {
		aitt_install_table();
	}
}

add_action( 'aitt_daily_cleanup', 'aitt_cleanup_old_events' );

add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), 'aitt_action_links' );

/**
 * Add a "Dashboard" link on the Plugins screen.
 *
 * @param array $links Existing links.
 * @return array
 */
function aitt_action_links( $links ) {
	$url = admin_url( 'admin.php?page=referlens' );
	array_unshift( $links, '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Dashboard', 'referlens' ) . '</a>' );
	if ( ! aitt_pro_active() ) {
		$links[] = '<a href="' . esc_url( AITT_PRO_URL ) . '" target="_blank" rel="noopener" style="font-weight:600">' . esc_html__( 'Get Pro', 'referlens' ) . '</a>';
	}
	return $links;
}

/**
 * Whether the Pro add-on is installed and active.
 *
 * @return bool
 */
function aitt_pro_active() {
	return defined( 'AITTP_VERSION' );
}
