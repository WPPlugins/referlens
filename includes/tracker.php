<?php
/**
 * Tracking: AI crawlers server-side, AI visitors with a tiny cache-proof beacon.
 *
 * @package Referlens
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'template_redirect', 'aitt_track_crawler', 1 );
add_action( 'do_robotstxt', 'aitt_track_crawler', 1 );
add_action( 'do_feed_rss2', 'aitt_track_crawler', 1 );

/**
 * Count a page request made by a known AI crawler.
 */
function aitt_track_crawler() {
	static $done = false;
	if ( $done || is_admin() ) {
		return;
	}
	$done = true;
	$ua   = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';
	$bot  = aitt_match_crawler( $ua );
	if ( ! $bot ) {
		return;
	}
	$uri = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '/';
	aitt_record( AITT_KIND_CRAWL, $bot, $uri );
}

add_action( 'wp_enqueue_scripts', 'aitt_enqueue_beacon' );

/**
 * Load the visit beacon on the front end. It only sends a request when the visitor
 * arrived from an AI assistant, so normal visitors cost nothing.
 */
function aitt_enqueue_beacon() {
	$hosts = array();
	$utm   = array();
	foreach ( aitt_referral_sources() as $src ) {
		$hosts = array_merge( $hosts, $src['hosts'] );
		$utm   = array_merge( $utm, $src['utm'] );
	}
	wp_enqueue_script( 'aitt-beacon', AITT_URL . 'assets/beacon.js', array(), AITT_VERSION, array( 'in_footer' => true, 'strategy' => 'defer' ) );
	wp_localize_script(
		'aitt-beacon',
		'aittBeacon',
		array(
			'endpoint' => esc_url_raw( rest_url( 'aitt/v1/visit' ) ),
			'hosts'    => array_values( array_unique( $hosts ) ),
			'utm'      => array_values( array_unique( $utm ) ),
		)
	);
}

add_action( 'rest_api_init', 'aitt_register_rest' );

/**
 * Public endpoint the beacon posts to. Anonymous analytics, like any page-view counter.
 */
function aitt_register_rest() {
	register_rest_route(
		'aitt/v1',
		'/visit',
		array(
			'methods'             => 'POST',
			'permission_callback' => '__return_true',
			'callback'            => 'aitt_rest_visit',
			'args'                => array(
				'ref'  => array(
					'type'              => 'string',
					'sanitize_callback' => 'esc_url_raw',
				),
				'utm'  => array(
					'type'              => 'string',
					'sanitize_callback' => 'sanitize_text_field',
				),
				'path' => array(
					'type'              => 'string',
					'sanitize_callback' => 'sanitize_text_field',
				),
			),
		)
	);
}

/**
 * Record an AI visit after re-checking the source on the server.
 *
 * @param WP_REST_Request $request Request.
 * @return WP_REST_Response
 */
function aitt_rest_visit( $request ) {
	$source = aitt_match_referral( (string) $request->get_param( 'ref' ), substr( (string) $request->get_param( 'utm' ), 0, 60 ) );
	if ( ! $source ) {
		return new WP_REST_Response( array( 'ok' => false ), 200 );
	}
	// Light abuse guard: at most 600 recorded visits per minute per site.
	$bucket = 'aitt_rl_' . gmdate( 'YmdHi' );
	$count  = (int) get_transient( $bucket );
	if ( $count >= (int) apply_filters( 'aitt_rate_limit_per_minute', 600 ) ) {
		return new WP_REST_Response( array( 'ok' => false ), 429 );
	}
	set_transient( $bucket, $count + 1, 2 * MINUTE_IN_SECONDS );
	aitt_record( AITT_KIND_VISIT, $source, (string) $request->get_param( 'path' ) );
	return new WP_REST_Response( array( 'ok' => true ), 200 );
}
