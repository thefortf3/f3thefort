<?php
/**
 * The Schedule page (the page with slug "schedule"): every AO by weekday, with the map beside it.
 * Each AO is taken to meet every week on its days (GloomSchedule doesn't say otherwise); the Q
 * shown is the one signed up for its coming date on the Q sheet. AOs and places come from
 * fort_stats_map(), the Q sheet from fort_stats_schedule(), both kept fresh in the background by
 * Fort Stats. The list is plain HTML; assets/schedule.js adds the map and the filters.
 *
 * The old map page ("locations", "Find a Workout" on the live site) and "live-map" redirect here.
 *
 * @package Fort
 */

defined( 'ABSPATH' ) || exit;

/** The AO map (fort_stats_map()), or null without Fort Stats or GloomSchedule. */
function fort_map() {
	if ( ! function_exists( 'fort_stats_map' ) ) {
		return null;
	}
	$data = fort_stats_map();
	return empty( $data['configured'] ) ? null : $data;
}

/** The Schedule page's URL, or $fallback when the site has no "schedule" page. */
function fort_schedule_url( $fallback = '' ) {
	return fort_page_url( 'schedule', $fallback );
}

/** Day numbers (1 = Monday) → "Mon", "Mon & Wed", "Mon, Wed & Fri". */
function fort_loc_days( array $days ) {
	$names = fort_weekdays( 'short' );
	$list  = array_map( fn( $d ) => $names[ $d ] ?? '', $days );
	$last  = array_pop( $list );
	return $list ? implode( ', ', $list ) . ' & ' . $last : (string) $last;
}

/** Weekday names by number (1 = Monday): 'long' (Monday), 'short' (Mon) or 'key' (mon, for URLs). */
function fort_weekdays( $form = 'long' ) {
	if ( 'key' === $form ) {
		return array( 1 => 'mon', 2 => 'tue', 3 => 'wed', 4 => 'thu', 5 => 'fri', 6 => 'sat', 7 => 'sun' );
	}
	if ( 'short' === $form ) {
		return array( 1 => __( 'Mon', 'fort' ), 2 => __( 'Tue', 'fort' ), 3 => __( 'Wed', 'fort' ), 4 => __( 'Thu', 'fort' ), 5 => __( 'Fri', 'fort' ), 6 => __( 'Sat', 'fort' ), 7 => __( 'Sun', 'fort' ) );
	}
	return array( 1 => __( 'Monday', 'fort' ), 2 => __( 'Tuesday', 'fort' ), 3 => __( 'Wednesday', 'fort' ), 4 => __( 'Thursday', 'fort' ), 5 => __( 'Friday', 'fort' ), 6 => __( 'Saturday', 'fort' ), 7 => __( 'Sunday', 'fort' ) );
}

/** 1 (Monday) … 7 (Sunday) for a Y-m-d date. */
function fort_dow( $date ) {
	return (int) gmdate( 'N', strtotime( $date . ' 00:00:00 UTC' ) );
}

/** "Mon, Nov 16" for a Y-m-d date. */
function fort_short_date( $date ) {
	return gmdate( 'D, M j', strtotime( $date . ' 00:00:00 UTC' ) );
}

/** Directions to a spot, in whatever maps app the phone uses for Google Maps links. */
function fort_loc_directions_url( $lat, $lng ) {
	return 'https://www.google.com/maps/dir/?api=1&destination=' . rawurlencode( $lat . ',' . $lng );
}

/**
 * The week: every AO under each day it meets, with the Q for its coming date.
 * array( today, today_dow, open (the day to open on: today, or the next day with something on the
 * Q sheet), center, days => [ 1..7 => rows ] ), or null without the AO map.
 * Each row: a (the AO, with site/lat/lng/place), soon (its coming date), qs (Qs that date, or
 * array()), next / next_qs (the first date after that with a Q, when soon has none).
 */
function fort_week() {
	$map = fort_map();
	if ( ! $map ) {
		return null;
	}
	$sched = fort_schedule( 14 );
	$today = $sched['from'] ?? ( function_exists( 'fstats_region_today' ) ? fstats_region_today() : wp_date( 'Y-m-d' ) );

	// The Q sheet (only workouts with a Q signed up are on it): AO => date => Qs.
	$on   = array();
	$open = null;
	foreach ( $sched['days'] ?? array() as $d ) {
		foreach ( $d['workouts'] as $w ) {
			$on[ $w['ao'] ][ $d['date'] ] = $w['qs'];
		}
		if ( null === $open && $d['workouts'] && $d['date'] >= $today ) {
			$open = fort_dow( $d['date'] );
		}
	}

	$aos = array();
	foreach ( $map['sites'] as $s ) {
		foreach ( $s['aos'] as $a ) {
			$aos[] = $a + array( 'site' => $s['id'], 'lat' => $s['lat'], 'lng' => $s['lng'], 'place' => $s['venue'] ?? $a['venue'] );
		}
	}
	foreach ( $map['unplaced'] as $a ) {
		$aos[] = $a + array( 'site' => '', 'lat' => null, 'lng' => null, 'place' => $a['venue'] );
	}

	$tdow = fort_dow( $today );
	$days = array_fill_keys( range( 1, 7 ), array() );
	foreach ( $aos as $a ) {
		$dates = $on[ $a['name'] ] ?? array();
		ksort( $dates );
		foreach ( $a['days'] as $d ) {
			$soon = gmdate( 'Y-m-d', strtotime( $today . ' 00:00:00 UTC' ) + ( ( $d - $tdow + 7 ) % 7 ) * DAY_IN_SECONDS );
			$next = null;
			foreach ( $dates as $date => $qs ) {
				if ( $date > $soon && fort_dow( $date ) === $d ) {
					$next = $date;
					break;
				}
			}
			$days[ $d ][] = array(
				'a'       => $a,
				'soon'    => $soon,
				'qs'      => $dates[ $soon ] ?? array(),
				'next'    => $next,
				'next_qs' => $next ? $dates[ $next ] : array(),
			);
		}
	}
	foreach ( $days as &$rows ) {
		usort( $rows, fn( $x, $y ) => strcmp( $x['a']['time'] . $x['a']['name'], $y['a']['time'] . $y['a']['name'] ) );
	}
	unset( $rows );

	return array(
		'today'     => $today,
		'today_dow' => $tdow,
		'open'      => $open ?? $tdow,
		'center'    => $map['center'],
		'days'      => $days,
	);
}

/** One AO on a day: time · name · Q, opening to where it meets and the rest. */
function fort_render_sched_row( array $r ) {
	$a      = $r['a'];
	$labels = array( '2nd' => __( '2nd F', 'fort' ), '3rd' => __( '3rd F', 'fort' ) );
	$meta   = array();
	if ( $a['types'] ) {
		$meta[] = implode( ', ', $a['types'] );
	}
	if ( null !== $a['avg_pax'] && $a['avg_pax'] >= 1 ) {
		/* translators: %d: average number of men at a workout this year */
		$meta[] = sprintf( __( 'about %d PAX', 'fort' ), (int) round( $a['avg_pax'] ) );
	}
	if ( $a['site_qs'] ) {
		/* translators: %s: site Q name(s) */
		$meta[] = sprintf( __( 'Site Q %s', 'fort' ), implode( ' & ', $a['site_qs'] ) );
	}
	$no_q    = ! empty( $a['no_q'] );
	$started = ! $a['starts'] || $a['starts'] <= $r['soon'];
	$need_q  = ! $r['qs'] && ! $no_q && $started; // nobody signed up for the coming date yet
	$stats   = $a['stats_id'] && function_exists( 'fort_stats_url' ) ? fort_stats_url( 'ao', $a['stats_id'] ) : '';
	?>
	<details class="fort-sch__row<?php echo '1st' === $a['kind'] ? '' : ' is-other'; ?>" data-kind="<?php echo esc_attr( $a['kind'] ); ?>" data-site="<?php echo esc_attr( $a['site'] ); ?>">
		<summary>
			<span class="fort-sch__time"><?php echo esc_html( $a['time'] ); ?></span>
			<span class="fort-sch__ao"><?php echo esc_html( $a['name'] ); ?><?php if ( isset( $labels[ $a['kind'] ] ) ) : ?> <span class="fort-tag fort-tag--muted"><?php echo esc_html( $labels[ $a['kind'] ] ); ?></span><?php endif; ?></span>
			<span class="fort-sch__q<?php echo $need_q ? ' is-open' : ''; ?>">
				<?php if ( $r['qs'] ) : ?>
					<span class="fort-vh"><?php esc_html_e( 'Q', 'fort' ); ?> </span><?php echo esc_html( implode( ' & ', $r['qs'] ) ); ?>
				<?php elseif ( $need_q ) : ?>
					<?php esc_html_e( 'No Q yet', 'fort' ); ?>
				<?php endif; ?>
			</span>
			<span class="fort-sch__chev" aria-hidden="true"></span>
			<?php if ( ! $started ) : ?>
				<span class="fort-sch__note"><?php echo esc_html( sprintf( /* translators: %s: date */ __( 'Starts %s', 'fort' ), fort_short_date( $a['starts'] ) ) ); ?></span>
			<?php endif; ?>
		</summary>
		<div class="fort-sch__more">
			<?php if ( $a['place'] ) : ?><p class="fort-sch__place"><?php echo esc_html( $a['place'] ); ?><span class="fort-sch__dist"></span></p><?php endif; ?>
			<?php if ( $meta ) : ?><p class="fort-loc__meta"><?php echo esc_html( implode( ' · ', $meta ) ); ?></p><?php endif; ?>
			<p class="fort-loc__next">
				<?php
				echo esc_html( fort_loc_days( $a['days'] ) . ' · ' . $a['time'] . ( $no_q ? ' · ' . __( 'no Q needed', 'fort' ) : '' ) );
				if ( $r['qs'] ) {
					/* translators: 1: date, 2: Q name(s) */
					echo '<br>' . esc_html( sprintf( __( 'Next %1$s · Q %2$s', 'fort' ), fort_short_date( $r['soon'] ), implode( ' & ', $r['qs'] ) ) );
				} elseif ( $need_q ) {
					/* translators: %s: date */
					echo '<br>' . esc_html( sprintf( __( '%s: no Q signed up yet', 'fort' ), fort_short_date( $r['soon'] ) ) );
					if ( $r['next'] ) {
						/* translators: 1: date, 2: Q name(s) */
						echo '<br>' . esc_html( sprintf( __( 'Then %1$s · Q %2$s', 'fort' ), fort_short_date( $r['next'] ), implode( ' & ', $r['next_qs'] ) ) );
					}
				}
				?>
			</p>
			<p class="fort-sch__links">
				<?php if ( null !== $a['lat'] ) : ?><a class="fort-loc__dir" href="<?php echo esc_url( fort_loc_directions_url( $a['lat'], $a['lng'] ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Directions ↗', 'fort' ); ?></a><?php endif; ?>
				<?php if ( $stats ) : ?><a class="fort-loc__dir" href="<?php echo esc_url( $stats ); ?>"><?php esc_html_e( 'AO stats →', 'fort' ); ?></a><?php endif; ?>
				<?php if ( $need_q ) : ?><a class="fort-loc__dir" href="https://app.gloomschedule.com/"><?php esc_html_e( 'Q it ↗', 'fort' ); ?></a><?php endif; ?>
			</p>
		</div>
	</details>
	<?php
}

/** The data assets/schedule.js draws the pins from: each place, with its AOs by weekday. */
function fort_week_json( array $week ) {
	$short = fort_weekdays( 'short' );
	$sites = array();
	foreach ( $week['days'] as $n => $rows ) {
		foreach ( $rows as $r ) {
			$a = $r['a'];
			if ( '' === $a['site'] ) {
				continue;
			}
			$sites[ $a['site'] ] = $sites[ $a['site'] ] ?? array( 'id' => $a['site'], 'lat' => $a['lat'], 'lng' => $a['lng'], 'venue' => $a['place'], 'days' => array() );
			$sites[ $a['site'] ]['days'][ $n ][] = array( 'time' => $a['time'], 'ao' => $a['name'], 'kind' => $a['kind'], 'day' => $short[ $n ] );
		}
	}
	return wp_json_encode( array( 'center' => $week['center'], 'sites' => array_values( $sites ) ) );
}

add_action(
	'wp_enqueue_scripts',
	function () {
		if ( ! is_page( 'schedule' ) ) {
			return;
		}
		$dir = get_template_directory_uri() . '/assets';
		wp_enqueue_style( 'leaflet', $dir . '/vendor/leaflet/leaflet.css', array(), '1.9.4' );
		wp_enqueue_script( 'leaflet', $dir . '/vendor/leaflet/leaflet.js', array(), '1.9.4', true );
		wp_enqueue_script( 'fort-schedule', $dir . '/schedule.js', array( 'leaflet' ), FORT_THEME_VERSION, true );
	}
);

// The page is "Schedule" whatever the WordPress page is titled (it was "Workout schedule").
add_filter(
	'document_title_parts',
	function ( $parts ) {
		if ( is_page( 'schedule' ) ) {
			$parts['title'] = __( 'Schedule', 'fort' );
		}
		return $parts;
	}
);

add_action(
	'template_redirect',
	function () {
		// The old map pages ("Find a Workout" and the older Leaflet one) are now part of the schedule.
		if ( is_page( array( 'locations', 'live-map' ) ) && fort_schedule_url() ) {
			wp_safe_redirect( fort_schedule_url(), 301 );
			exit;
		}
		// The schedule says "today" and who's Q: keep page caches (WP Super Cache, LiteSpeed) off it.
		if ( is_page( 'schedule' ) && ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true );
		}
	}
);
