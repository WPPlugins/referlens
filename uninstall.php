<?php
/**
 * Remove all plugin data when the plugin is deleted.
 *
 * @package Referlens
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

global $wpdb;
$aitt_table = $wpdb->prefix . 'aitt_daily';
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.DirectDatabaseQuery.SchemaChange,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
$wpdb->query( "DROP TABLE IF EXISTS {$aitt_table}" );
delete_option( 'aitt_db_version' );
wp_clear_scheduled_hook( 'aitt_daily_cleanup' );
