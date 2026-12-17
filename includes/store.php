<?php
/**
 * Storage: one aggregated row per day, kind, source and page. No IPs, no cookies, no personal data.
 *
 * @package Referlens
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const AITT_KIND_VISIT = 1;
const AITT_KIND_CRAWL = 2;

/**
 * Table name.
 *
 * @return string
 */
function aitt_table() {
	global $wpdb;
	return $wpdb->prefix . 'aitt_daily';
}

/**
 * Create or update the table.
 */
function aitt_install_table() {
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	$table   = aitt_table();
	$charset = $wpdb->get_charset_collate();
	$sql     = "CREATE TABLE {$table} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		day date NOT NULL,
		kind tinyint(3) unsigned NOT NULL,
		source varchar(40) NOT NULL,
		path_hash char(32) NOT NULL,
		path varchar(255) NOT NULL DEFAULT '',
		hits int(10) unsigned NOT NULL DEFAULT 0,
		last_seen datetime NOT NULL,
		PRIMARY KEY  (id),
		UNIQUE KEY uniq_row (day,kind,source,path_hash),
		KEY day_kind (day,kind)
	) {$charset};";
	dbDelta( $sql );
	update_option( 'aitt_db_version', AITT_DB_VERSION, false );
}

/**
 * Normalise a request path: no query string, no fragment, max 255 chars.
 *
 * @param string $path Raw path or URL.
 * @return string
 */
function aitt_clean_path( $path ) {
	$parsed = wp_parse_url( (string) $path );
	$p      = isset( $parsed['path'] ) ? $parsed['path'] : '/';
	$p      = '/' . ltrim( sanitize_text_field( rawurldecode( $p ) ), '/' );
	return substr( $p, 0, 255 );
}

/**
 * Count one event.
 *
 * @param int    $kind   AITT_KIND_VISIT or AITT_KIND_CRAWL.
 * @param string $source Source or bot id.
 * @param string $path   Page path.
 */
function aitt_record( $kind, $source, $path ) {
	global $wpdb;
	$path  = aitt_clean_path( $path );
	$now   = current_time( 'mysql', true );
	$table = aitt_table();
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- write to own table.
	$wpdb->query(
		$wpdb->prepare(
			"INSERT INTO {$table} (day, kind, source, path_hash, path, hits, last_seen) VALUES (%s, %d, %s, %s, %s, 1, %s) ON DUPLICATE KEY UPDATE hits = hits + 1, last_seen = VALUES(last_seen)", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			substr( $now, 0, 10 ),
			(int) $kind,
			substr( sanitize_key( $source ), 0, 40 ),
			md5( $path ),
			$path,
			$now
		)
	);
}

/**
 * Days of data kept.
 *
 * @return int
 */
function aitt_retention_days() {
	return max( 7, (int) apply_filters( 'aitt_retention_days', 90 ) );
}

/**
 * Delete rows older than the retention window.
 */
function aitt_cleanup_old_events() {
	global $wpdb;
	$table  = aitt_table();
	$cutoff = gmdate( 'Y-m-d', time() - aitt_retention_days() * DAY_IN_SECONDS );
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	$wpdb->query( $wpdb->prepare( "DELETE FROM {$table} WHERE day < %s", $cutoff ) );
}

/**
 * First day (Y-m-d, UTC) of a window of $days days ending today.
 *
 * @param int $days Window length.
 * @return string
 */
function aitt_since( $days ) {
	return gmdate( 'Y-m-d', time() - ( max( 1, (int) $days ) - 1 ) * DAY_IN_SECONDS );
}

/**
 * Totals per source for a kind.
 *
 * @param int $kind Kind.
 * @param int $days Window.
 * @return array<string,array{hits:int,last_seen:string}>
 */
function aitt_totals_by_source( $kind, $days ) {
	global $wpdb;
	$table = aitt_table();
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	$rows = $wpdb->get_results( $wpdb->prepare( "SELECT source, SUM(hits) AS hits, MAX(last_seen) AS last_seen FROM {$table} WHERE kind = %d AND day >= %s GROUP BY source ORDER BY hits DESC", $kind, aitt_since( $days ) ), ARRAY_A );
	$out  = array();
	foreach ( (array) $rows as $r ) {
		$out[ $r['source'] ] = array(
			'hits'      => (int) $r['hits'],
			'last_seen' => $r['last_seen'],
		);
	}
	return $out;
}

/**
 * Daily totals for a kind, with zero-filled days.
 *
 * @param int $kind Kind.
 * @param int $days Window.
 * @return array<string,int> day => hits
 */
function aitt_daily_series( $kind, $days ) {
	global $wpdb;
	$table = aitt_table();
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	$rows   = $wpdb->get_results( $wpdb->prepare( "SELECT day, SUM(hits) AS hits FROM {$table} WHERE kind = %d AND day >= %s GROUP BY day", $kind, aitt_since( $days ) ), ARRAY_A );
	$series = array();
	for ( $i = $days - 1; $i >= 0; $i-- ) {
		$series[ gmdate( 'Y-m-d', time() - $i * DAY_IN_SECONDS ) ] = 0;
	}
	foreach ( (array) $rows as $r ) {
		if ( isset( $series[ $r['day'] ] ) ) {
			$series[ $r['day'] ] = (int) $r['hits'];
		}
	}
	return $series;
}

/**
 * Top pages for a kind.
 *
 * @param int $kind  Kind.
 * @param int $days  Window.
 * @param int $limit Rows.
 * @return array<int,array{path:string,hits:int,sources:string}>
 */
function aitt_top_pages( $kind, $days, $limit = 10 ) {
	global $wpdb;
	$table = aitt_table();
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	$rows = $wpdb->get_results( $wpdb->prepare( "SELECT path_hash, path, source, SUM(hits) AS hits FROM {$table} WHERE kind = %d AND day >= %s GROUP BY path_hash, path, source", $kind, aitt_since( $days ) ), ARRAY_A );

	// Aggregate per page in PHP: portable across MySQL, MariaDB and SQLite.
	$pages = array();
	foreach ( (array) $rows as $r ) {
		$key = $r['path_hash'];
		if ( ! isset( $pages[ $key ] ) ) {
			$pages[ $key ] = array(
				'path'    => $r['path'],
				'hits'    => 0,
				'sources' => array(),
			);
		}
		$pages[ $key ]['hits'] += (int) $r['hits'];
		if ( ! isset( $pages[ $key ]['sources'][ $r['source'] ] ) ) {
			$pages[ $key ]['sources'][ $r['source'] ] = 0;
		}
		$pages[ $key ]['sources'][ $r['source'] ] += (int) $r['hits'];
	}
	usort(
		$pages,
		function ( $a, $b ) {
			return $b['hits'] - $a['hits'];
		}
	);
	$pages = array_slice( $pages, 0, max( 1, (int) $limit ) );
	foreach ( $pages as &$p ) {
		arsort( $p['sources'] ); // Biggest source first.
		$p['sources'] = implode( ',', array_keys( $p['sources'] ) );
	}
	unset( $p );
	return $pages;
}
