<?php
/**
 * Admin dashboard and the WordPress dashboard widget.
 *
 * @package Referlens
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'admin_menu', 'aitt_admin_menu' );

/**
 * Register the top-level "Referlens" page.
 */
function aitt_admin_menu() {
	$hook = add_menu_page(
		__( 'Referlens', 'referlens' ),
		__( 'Referlens', 'referlens' ),
		'manage_options',
		'referlens',
		'aitt_render_page',
		'dashicons-chart-area',
		81
	);
	add_action( 'admin_print_styles-' . $hook, 'aitt_admin_styles' );
}

/**
 * Load the dashboard stylesheet.
 */
function aitt_admin_styles() {
	wp_enqueue_style( 'aitt-admin', AITT_URL . 'assets/admin.css', array(), AITT_VERSION );
}

/**
 * Date ranges offered on the dashboard, in days.
 *
 * @return int[]
 */
function aitt_ranges() {
	$ranges = array_values( array_filter( array_map( 'absint', (array) apply_filters( 'aitt_ranges', array( 7, 30, 90 ) ) ) ) );
	return $ranges ? $ranges : array( 30 );
}

/**
 * Selected window in days.
 *
 * @return int
 */
function aitt_selected_days() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only view filter.
	$d      = isset( $_GET['range'] ) ? absint( $_GET['range'] ) : 30;
	$ranges = aitt_ranges();
	if ( in_array( $d, $ranges, true ) ) {
		return $d;
	}
	return in_array( 30, $ranges, true ) ? 30 : $ranges[0];
}

/**
 * Inline SVG bar chart.
 *
 * @param array<string,int> $series day => value.
 * @param string            $color  Bar colour.
 * @return string Safe SVG markup.
 */
function aitt_bar_chart( $series, $color ) {
	$w     = 720;
	$h     = 150;
	$n     = max( 1, count( $series ) );
	$max   = max( 1, max( $series ) );
	$gap   = $n > 40 ? 1 : 3;
	$bw    = ( $w - $gap * ( $n - 1 ) ) / $n;
	$bars  = '';
	$i     = 0;
	foreach ( $series as $day => $v ) {
		$bh    = $v > 0 ? max( 3, round( ( $h - 4 ) * $v / $max, 1 ) ) : 2;
		$x     = round( $i * ( $bw + $gap ), 2 );
		$y     = $h - $bh;
		$fill  = $v > 0 ? $color : 'var(--aitt-track)';
		$bars .= sprintf(
			'<rect x="%1$s" y="%2$s" width="%3$s" height="%4$s" rx="%5$s" fill="%6$s"><title>%7$s: %8$s</title></rect>',
			esc_attr( $x ),
			esc_attr( $y ),
			esc_attr( round( $bw, 2 ) ),
			esc_attr( $bh ),
			esc_attr( min( 4, $bw / 2 ) ),
			esc_attr( $fill ),
			esc_html( $day ),
			esc_html( number_format_i18n( $v ) )
		);
		$i++;
	}
	return '<svg class="aitt-chart" viewBox="0 0 ' . $w . ' ' . $h . '" preserveAspectRatio="none" role="img" aria-hidden="true">' . $bars . '</svg>';
}

/**
 * Render the main dashboard.
 */
function aitt_render_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$days     = aitt_selected_days();
	$sources  = aitt_referral_sources();
	$bots     = aitt_crawlers();
	$visits   = aitt_totals_by_source( AITT_KIND_VISIT, $days );
	$crawls   = aitt_totals_by_source( AITT_KIND_CRAWL, $days );
	$v_series = aitt_daily_series( AITT_KIND_VISIT, $days );
	$c_series = aitt_daily_series( AITT_KIND_CRAWL, $days );
	$v_total  = array_sum( wp_list_pluck( $visits, 'hits' ) );
	$c_total  = array_sum( wp_list_pluck( $crawls, 'hits' ) );
	$top_src  = $visits ? (string) array_key_first( $visits ) : '';
	$v_pages  = aitt_top_pages( AITT_KIND_VISIT, $days );
	$c_pages  = aitt_top_pages( AITT_KIND_CRAWL, $days );
	$base     = admin_url( 'admin.php?page=referlens' );
	?>
	<div class="wrap aitt">
		<div class="aitt-head">
			<div>
				<h1 class="aitt-title"><?php esc_html_e( 'Referlens', 'referlens' ); ?></h1>
				<p class="aitt-sub"><?php esc_html_e( 'Who in the AI world sends you visitors, and who reads your site.', 'referlens' ); ?></p>
			</div>
			<div class="aitt-tools">
				<?php
				/**
				 * Fires next to the date range switch (e.g. for export buttons).
				 *
				 * @param int $days Selected range in days.
				 */
				do_action( 'aitt_dashboard_toolbar', $days );
				?>
				<nav class="aitt-range" aria-label="<?php esc_attr_e( 'Date range', 'referlens' ); ?>">
					<?php foreach ( aitt_ranges() as $d ) : ?>
						<a class="<?php echo $d === $days ? 'is-on' : ''; ?>" href="<?php echo esc_url( add_query_arg( 'range', $d, $base ) ); ?>">
							<?php
							/* translators: %d: number of days */
							echo esc_html( sprintf( __( '%d days', 'referlens' ), $d ) );
							?>
						</a>
					<?php endforeach; ?>
				</nav>
			</div>
		</div>

		<div class="aitt-stats">
			<div class="aitt-stat">
				<b><?php echo esc_html( number_format_i18n( $v_total ) ); ?></b>
				<span><?php esc_html_e( 'visitors sent by AI assistants', 'referlens' ); ?></span>
			</div>
			<div class="aitt-stat">
				<b><?php echo esc_html( $top_src && isset( $sources[ $top_src ] ) ? $sources[ $top_src ]['label'] : '—' ); ?></b>
				<span><?php esc_html_e( 'top AI source', 'referlens' ); ?></span>
			</div>
			<div class="aitt-stat">
				<b><?php echo esc_html( number_format_i18n( $c_total ) ); ?></b>
				<span><?php esc_html_e( 'pages read by AI crawlers', 'referlens' ); ?></span>
			</div>
			<div class="aitt-stat">
				<b><?php echo esc_html( number_format_i18n( count( $crawls ) ) ); ?></b>
				<span><?php esc_html_e( 'different AI bots seen', 'referlens' ); ?></span>
			</div>
		</div>

		<div class="aitt-grid">
			<section class="aitt-card aitt-wide">
				<h2><?php esc_html_e( 'AI visitors per day', 'referlens' ); ?></h2>
				<?php echo aitt_bar_chart( $v_series, '#0a84ff' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in aitt_bar_chart(). ?>
			</section>

			<section class="aitt-card">
				<h2><?php esc_html_e( 'Visitors by AI assistant', 'referlens' ); ?></h2>
				<?php if ( ! $visits ) : ?>
					<p class="aitt-empty"><?php esc_html_e( 'No AI visitors yet. Tracking is live: new visits from ChatGPT, Perplexity, Claude, Gemini and others will appear here.', 'referlens' ); ?></p>
					<p class="aitt-tip">
						<?php
						/* translators: %s: example URL */
						printf( esc_html__( 'Test it: open %s in a new tab, then refresh this page.', 'referlens' ), '<code>' . esc_html( home_url( '/?utm_source=chatgpt.com' ) ) . '</code>' );
						?>
					</p>
				<?php else : ?>
					<ul class="aitt-bars">
						<?php foreach ( $visits as $id => $row ) : ?>
							<?php
							$label = isset( $sources[ $id ] ) ? $sources[ $id ]['label'] : $id;
							$color = isset( $sources[ $id ] ) ? $sources[ $id ]['color'] : '#8e8e93';
							$pct   = $v_total ? round( 100 * $row['hits'] / $v_total ) : 0;
							?>
							<li>
								<span class="aitt-bl"><i style="background:<?php echo esc_attr( $color ); ?>"></i><?php echo esc_html( $label ); ?></span>
								<span class="aitt-bv"><?php echo esc_html( number_format_i18n( $row['hits'] ) ); ?> <em><?php echo esc_html( $pct ); ?>%</em></span>
								<span class="aitt-track"><span style="width:<?php echo esc_attr( max( 2, $pct ) ); ?>%;background:<?php echo esc_attr( $color ); ?>"></span></span>
							</li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
			</section>

			<section class="aitt-card">
				<h2><?php esc_html_e( 'AI crawlers reading your site', 'referlens' ); ?></h2>
				<?php if ( ! $crawls ) : ?>
					<p class="aitt-empty"><?php esc_html_e( 'No AI crawlers recorded yet. GPTBot, ClaudeBot, PerplexityBot and 20+ others are detected automatically.', 'referlens' ); ?></p>
				<?php else : ?>
					<table class="aitt-table">
						<thead><tr><th><?php esc_html_e( 'Bot', 'referlens' ); ?></th><th><?php esc_html_e( 'Purpose', 'referlens' ); ?></th><th class="num"><?php esc_html_e( 'Pages', 'referlens' ); ?></th><th><?php esc_html_e( 'Last seen', 'referlens' ); ?></th></tr></thead>
						<tbody>
						<?php foreach ( $crawls as $id => $row ) : ?>
							<tr>
								<td><strong><?php echo esc_html( isset( $bots[ $id ] ) ? $bots[ $id ]['ua'] : $id ); ?></strong><small><?php echo esc_html( isset( $bots[ $id ] ) ? $bots[ $id ]['owner'] : '' ); ?></small></td>
								<td><span class="aitt-pill"><?php echo esc_html( isset( $bots[ $id ] ) ? $bots[ $id ]['purpose'] : '' ); ?></span></td>
								<td class="num"><?php echo esc_html( number_format_i18n( $row['hits'] ) ); ?></td>
								<td><?php echo esc_html( human_time_diff( strtotime( $row['last_seen'] . ' UTC' ) ) . ' ' . __( 'ago', 'referlens' ) ); ?></td>
							</tr>
						<?php endforeach; ?>
						</tbody>
					</table>
				<?php endif; ?>
			</section>

			<section class="aitt-card">
				<h2><?php esc_html_e( 'Pages AI sends people to', 'referlens' ); ?></h2>
				<?php aitt_render_pages( $v_pages, $sources ); ?>
			</section>

			<section class="aitt-card">
				<h2><?php esc_html_e( 'Pages AI crawlers read most', 'referlens' ); ?></h2>
				<?php aitt_render_pages( $c_pages, array() ); ?>
			</section>

			<section class="aitt-card aitt-wide">
				<h2><?php esc_html_e( 'AI crawler activity per day', 'referlens' ); ?></h2>
				<?php echo aitt_bar_chart( $c_series, '#bf5af2' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in aitt_bar_chart(). ?>
			</section>
		</div>

		<?php
		/**
		 * Fires below the dashboard cards.
		 *
		 * @param int $days Selected range in days.
		 */
		do_action( 'aitt_dashboard_after', $days );
		?>

		<p class="aitt-foot">
			<?php
			/* translators: %d: number of days */
			echo esc_html( sprintf( __( 'Cookie-free and privacy-friendly: no IP addresses or personal data are stored. Data is kept for %d days. Crawler visits are counted when WordPress serves the page; pages served straight from a full-page cache may not be counted.', 'referlens' ), aitt_retention_days() ) );
			?>
		</p>
	</div>
	<?php
}

add_action( 'aitt_dashboard_after', 'aitt_pro_card', 99 );

/**
 * A short card about the Pro add-on, shown on this plugin's own page only
 * while Pro is not installed.
 */
function aitt_pro_card() {
	if ( aitt_pro_active() ) {
		return;
	}
	?>
	<div class="aitt-card aitt-pro">
		<div>
			<h2><?php esc_html_e( 'Want more out of your AI traffic data?', 'referlens' ); ?></h2>
			<p><?php esc_html_e( 'Referlens Pro adds 6- and 12-month history, week-over-week trends, a weekly email report, CSV export, and one-click control over which AI bots may crawl your site.', 'referlens' ); ?></p>
		</div>
		<a class="button button-primary" href="<?php echo esc_url( AITT_PRO_URL ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Get Pro', 'referlens' ); ?></a>
	</div>
	<?php
}

/**
 * Render a top-pages list.
 *
 * @param array $pages   Rows from aitt_top_pages().
 * @param array $sources Referral sources (for labels), or empty for crawler pages.
 */
function aitt_render_pages( $pages, $sources ) {
	if ( ! $pages ) {
		echo '<p class="aitt-empty">' . esc_html__( 'Nothing yet.', 'referlens' ) . '</p>';
		return;
	}
	$bots = aitt_crawlers();
	echo '<ol class="aitt-pages">';
	foreach ( $pages as $p ) {
		$labels = array();
		foreach ( array_filter( explode( ',', $p['sources'] ) ) as $s ) {
			if ( isset( $sources[ $s ] ) ) {
				$labels[] = $sources[ $s ]['label'];
			} elseif ( isset( $bots[ $s ] ) ) {
				$labels[] = $bots[ $s ]['ua'];
			} else {
				$labels[] = $s;
			}
		}
		printf(
			'<li><a href="%1$s" target="_blank" rel="noopener">%2$s</a><span>%3$s</span><b>%4$s</b></li>',
			esc_url( home_url( $p['path'] ) ),
			esc_html( $p['path'] ),
			esc_html( implode( ' · ', array_slice( $labels, 0, 3 ) ) ),
			esc_html( number_format_i18n( $p['hits'] ) )
		);
	}
	echo '</ol>';
}

add_action( 'wp_dashboard_setup', 'aitt_dashboard_widget' );

/**
 * Small summary on the main WordPress dashboard.
 */
function aitt_dashboard_widget() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	wp_add_dashboard_widget( 'aitt_widget', __( 'Referlens: AI traffic (last 7 days)', 'referlens' ), 'aitt_render_widget' );
}

/**
 * Render the dashboard widget.
 */
function aitt_render_widget() {
	$visits  = aitt_totals_by_source( AITT_KIND_VISIT, 7 );
	$crawls  = aitt_totals_by_source( AITT_KIND_CRAWL, 7 );
	$sources = aitt_referral_sources();
	$top     = $visits ? (string) array_key_first( $visits ) : '';
	printf(
		'<p style="font-size:14px;margin:0 0 8px"><strong style="font-size:22px">%1$s</strong> %2$s &nbsp;·&nbsp; <strong style="font-size:22px">%3$s</strong> %4$s</p>',
		esc_html( number_format_i18n( array_sum( wp_list_pluck( $visits, 'hits' ) ) ) ),
		esc_html__( 'AI visitors', 'referlens' ),
		esc_html( number_format_i18n( array_sum( wp_list_pluck( $crawls, 'hits' ) ) ) ),
		esc_html__( 'AI crawler page reads', 'referlens' )
	);
	if ( $top && isset( $sources[ $top ] ) ) {
		/* translators: %s: AI assistant name */
		echo '<p style="margin:0 0 8px">' . esc_html( sprintf( __( 'Top source: %s', 'referlens' ), $sources[ $top ]['label'] ) ) . '</p>';
	}
	echo '<p style="margin:0"><a href="' . esc_url( admin_url( 'admin.php?page=referlens' ) ) . '">' . esc_html__( 'Open Referlens →', 'referlens' ) . '</a></p>';
}
