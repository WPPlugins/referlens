<?php
/**
 * Known AI assistants (referral sources) and AI crawlers (user agents).
 *
 * @package Referlens
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * AI assistants that send visitors. Keys are stable source ids.
 * 'hosts' match the referrer host (or a parent domain), 'utm' matches utm_source values.
 *
 * @return array
 */
function aitt_referral_sources() {
	$sources = array(
		'chatgpt'    => array(
			'label' => 'ChatGPT',
			'color' => '#10a37f',
			'hosts' => array( 'chatgpt.com', 'chat.openai.com' ),
			'utm'   => array( 'chatgpt.com', 'chatgpt', 'openai' ),
		),
		'perplexity' => array(
			'label' => 'Perplexity',
			'color' => '#20808d',
			'hosts' => array( 'perplexity.ai' ),
			'utm'   => array( 'perplexity', 'perplexity.ai' ),
		),
		'claude'     => array(
			'label' => 'Claude',
			'color' => '#d97757',
			'hosts' => array( 'claude.ai' ),
			'utm'   => array( 'claude', 'claude.ai' ),
		),
		'gemini'     => array(
			'label' => 'Gemini',
			'color' => '#4285f4',
			'hosts' => array( 'gemini.google.com', 'bard.google.com' ),
			'utm'   => array( 'gemini', 'gemini.google.com' ),
		),
		'copilot'    => array(
			'label' => 'Copilot',
			'color' => '#0078d4',
			'hosts' => array( 'copilot.microsoft.com', 'copilot.cloud.microsoft' ),
			'utm'   => array( 'copilot', 'copilot.com' ),
		),
		'deepseek'   => array(
			'label' => 'DeepSeek',
			'color' => '#4d6bfe',
			'hosts' => array( 'chat.deepseek.com' ),
			'utm'   => array( 'deepseek' ),
		),
		'grok'       => array(
			'label' => 'Grok',
			'color' => '#555555',
			'hosts' => array( 'grok.com' ),
			'utm'   => array( 'grok', 'grok.com' ),
		),
		'metaai'     => array(
			'label' => 'Meta AI',
			'color' => '#0866ff',
			'hosts' => array( 'meta.ai' ),
			'utm'   => array( 'meta.ai' ),
		),
		'mistral'    => array(
			'label' => 'Le Chat (Mistral)',
			'color' => '#fa520f',
			'hosts' => array( 'chat.mistral.ai' ),
			'utm'   => array( 'mistral', 'lechat' ),
		),
		'you'        => array(
			'label' => 'You.com',
			'color' => '#7c3aed',
			'hosts' => array( 'you.com' ),
			'utm'   => array( 'you.com' ),
		),
	);
	/**
	 * Filter the list of AI referral sources.
	 *
	 * @param array $sources Sources keyed by id.
	 */
	return apply_filters( 'aitt_referral_sources', $sources );
}

/**
 * AI crawlers and AI user agents. Keys are stable bot ids; 'ua' is a case-insensitive substring.
 * 'owner' groups bots by company, 'purpose' explains what the bot is for.
 *
 * @return array
 */
function aitt_crawlers() {
	$bots = array(
		'gptbot'          => array( 'ua' => 'GPTBot', 'owner' => 'OpenAI', 'purpose' => 'Training' ),
		'oai-searchbot'   => array( 'ua' => 'OAI-SearchBot', 'owner' => 'OpenAI', 'purpose' => 'Search index' ),
		'chatgpt-user'    => array( 'ua' => 'ChatGPT-User', 'owner' => 'OpenAI', 'purpose' => 'Live answer' ),
		'claudebot'       => array( 'ua' => 'ClaudeBot', 'owner' => 'Anthropic', 'purpose' => 'Training' ),
		'claude-user'     => array( 'ua' => 'Claude-User', 'owner' => 'Anthropic', 'purpose' => 'Live answer' ),
		'claude-search'   => array( 'ua' => 'Claude-SearchBot', 'owner' => 'Anthropic', 'purpose' => 'Search index' ),
		'perplexitybot'   => array( 'ua' => 'PerplexityBot', 'owner' => 'Perplexity', 'purpose' => 'Search index' ),
		'perplexity-user' => array( 'ua' => 'Perplexity-User', 'owner' => 'Perplexity', 'purpose' => 'Live answer' ),
		'google-cloudvertex' => array( 'ua' => 'Google-CloudVertexBot', 'owner' => 'Google', 'purpose' => 'AI agents' ),
		'gemini-deep'     => array( 'ua' => 'Gemini-Deep-Research', 'owner' => 'Google', 'purpose' => 'Live answer' ),
		'meta-external'   => array( 'ua' => 'meta-externalagent', 'owner' => 'Meta', 'purpose' => 'Training' ),
		'meta-fetcher'    => array( 'ua' => 'meta-externalfetcher', 'owner' => 'Meta', 'purpose' => 'Live answer' ),
		'amazonbot'       => array( 'ua' => 'Amazonbot', 'owner' => 'Amazon', 'purpose' => 'AI answers' ),
		'applebot'        => array( 'ua' => 'Applebot', 'owner' => 'Apple', 'purpose' => 'Search & AI' ),
		'bytespider'      => array( 'ua' => 'Bytespider', 'owner' => 'ByteDance', 'purpose' => 'Training' ),
		'ccbot'           => array( 'ua' => 'CCBot', 'owner' => 'Common Crawl', 'purpose' => 'Training data' ),
		'mistral-user'    => array( 'ua' => 'MistralAI-User', 'owner' => 'Mistral', 'purpose' => 'Live answer' ),
		'duckassist'      => array( 'ua' => 'DuckAssistBot', 'owner' => 'DuckDuckGo', 'purpose' => 'Live answer' ),
		'cohere'          => array( 'ua' => 'cohere-ai', 'owner' => 'Cohere', 'purpose' => 'Training' ),
		'youbot'          => array( 'ua' => 'YouBot', 'owner' => 'You.com', 'purpose' => 'Search index' ),
		'diffbot'         => array( 'ua' => 'Diffbot', 'owner' => 'Diffbot', 'purpose' => 'Training' ),
		'timpibot'        => array( 'ua' => 'Timpibot', 'owner' => 'Timpi', 'purpose' => 'Training' ),
		'ai2bot'          => array( 'ua' => 'AI2Bot', 'owner' => 'Allen Institute', 'purpose' => 'Training' ),
	);
	/**
	 * Filter the list of AI crawlers.
	 *
	 * @param array $bots Bots keyed by id.
	 */
	return apply_filters( 'aitt_crawlers', $bots );
}

/**
 * Match a referrer URL or utm_source value to an AI source id.
 *
 * @param string $referrer Full referrer URL (may be empty).
 * @param string $utm      utm_source value (may be empty).
 * @return string|null Source id or null.
 */
function aitt_match_referral( $referrer, $utm ) {
	$host = '';
	if ( $referrer ) {
		$parsed = wp_parse_url( $referrer );
		$host   = isset( $parsed['host'] ) ? strtolower( $parsed['host'] ) : '';
	}
	$utm = strtolower( trim( (string) $utm ) );
	foreach ( aitt_referral_sources() as $id => $src ) {
		foreach ( $src['hosts'] as $h ) {
			if ( $host && ( $host === $h || substr( $host, -strlen( '.' . $h ) ) === '.' . $h ) ) {
				return $id;
			}
		}
		if ( $utm && in_array( $utm, $src['utm'], true ) ) {
			return $id;
		}
	}
	return null;
}

/**
 * Match a user agent string to an AI crawler id.
 *
 * @param string $ua User agent.
 * @return string|null Bot id or null.
 */
function aitt_match_crawler( $ua ) {
	if ( ! $ua ) {
		return null;
	}
	foreach ( aitt_crawlers() as $id => $bot ) {
		if ( false !== stripos( $ua, $bot['ua'] ) ) {
			return $id;
		}
	}
	return null;
}
