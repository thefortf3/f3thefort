<?php
/**
 * The Schedule page (the page with slug "schedule"): every AO by weekday beside a map, opening on
 * today (or the next day with something on the Q sheet). Each row is time · AO · Q and opens to
 * where it meets, directions and the rest. See inc/schedule.php; assets/schedule.js adds the map,
 * the 1st/2nd/3rd F filter and "Closest to me". The day tabs are links, so they work without it.
 * The page's own content isn't shown: on the live site it holds the previous theme's tables.
 *
 * @package Fort
 */

defined( 'ABSPATH' ) || exit;

$week  = fort_week();
$keys  = fort_weekdays( 'key' );
$long  = fort_weekdays( 'long' );
$short = fort_weekdays( 'short' );
// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- a read-only choice of day
$want  = isset( $_GET['on'] ) ? sanitize_key( wp_unslash( $_GET['on'] ) ) : '';
$cur   = 'any' === $want ? 'any' : ( array_search( $want, $keys, true ) ?: ( $week['open'] ?? 1 ) );
$kinds = array(
	''    => array( __( 'Everything', 'fort' ), '' ),
	'1st' => array( __( '1st F', 'fort' ), __( ' · Fitness', 'fort' ) ),
	'2nd' => array( __( '2nd F', 'fort' ), __( ' · Fellowship', 'fort' ) ),
	'3rd' => array( __( '3rd F', 'fort' ), __( ' · Faith', 'fort' ) ),
);
$tag = function ( $n ) use ( $week ) {
	if ( $n === $week['today_dow'] ) {
		return __( 'Today', 'fort' );
	}
	return $n === $week['today_dow'] % 7 + 1 ? __( 'Tomorrow', 'fort' ) : '';
};
$tab_url = fn( $key ) => add_query_arg( 'on', $key, get_permalink() );

get_header();
?>
<main id="main" class="fort-entry fort-loc fort-sch" data-open="<?php echo esc_attr( $week ? $keys[ $week['open'] ] : '' ); ?>">
	<div class="fort-wrap">
		<?php while ( have_posts() ) : the_post(); ?>
			<header class="fort-entry__head fort-loc__head">
				<span class="fort-kicker"><?php esc_html_e( 'Fort Mill · Tega Cay', 'fort' ); ?></span>
				<h1 class="fort-entry__title"><?php esc_html_e( 'Schedule', 'fort' ); ?></h1>
				<p class="fort-entry__dek"><?php esc_html_e( 'Every workout, where it meets and who’s Q. Free, rain or shine — pick one, get there a few minutes early and tell the Q you’re new.', 'fort' ); ?></p>
			</header>
		<?php endwhile; ?>

		<?php if ( ! $week ) : ?>
			<p class="fort-notice"><?php esc_html_e( 'The schedule can’t be reached right now. Check back in a few minutes, or ask in Slack.', 'fort' ); ?></p>
		<?php else : ?>
			<div class="fort-loc__bar fort-sch__bar">
				<nav class="fort-st-seg fort-sch__days" aria-label="<?php esc_attr_e( 'Day', 'fort' ); ?>">
					<a class="fort-st-seg__opt<?php echo 'any' === $cur ? ' is-current' : ''; ?>" href="<?php echo esc_url( $tab_url( 'any' ) ); ?>" data-day="any"<?php echo 'any' === $cur ? ' aria-current="true"' : ''; ?>><span class="fort-loc__long"><?php esc_html_e( 'Any day', 'fort' ); ?></span><span class="fort-sch__short"><?php esc_html_e( 'Any', 'fort' ); ?></span></a>
					<?php foreach ( $short as $n => $label ) : ?>
						<?php
						$classes = 'fort-st-seg__opt' . ( $n === $cur ? ' is-current' : '' ) . ( $week['days'][ $n ] ? '' : ' is-none' ) . ( $n === $week['today_dow'] ? ' is-today' : '' );
						?>
						<a class="<?php echo esc_attr( $classes ); ?>" href="<?php echo esc_url( $tab_url( $keys[ $n ] ) ); ?>" data-day="<?php echo esc_attr( (string) $n ); ?>"<?php echo $n === $cur ? ' aria-current="true"' : ''; ?><?php echo $n === $week['today_dow'] ? ' title="' . esc_attr__( 'Today', 'fort' ) . '"' : ''; ?>><?php echo esc_html( $label ); ?></a>
					<?php endforeach; ?>
				</nav>
				<div class="fort-st-seg fort-sch__kinds" role="group" aria-label="<?php esc_attr_e( 'Kind', 'fort' ); ?>" hidden>
					<?php foreach ( $kinds as $key => $label ) : ?>
						<button type="button" class="fort-st-seg__opt<?php echo '' === $key ? ' is-current' : ''; ?>" data-kind="<?php echo esc_attr( $key ); ?>" aria-pressed="<?php echo '' === $key ? 'true' : 'false'; ?>"><?php echo esc_html( $label[0] ); ?><?php if ( $label[1] ) : ?><span class="fort-loc__long"><?php echo esc_html( $label[1] ); ?></span><?php endif; ?></button>
					<?php endforeach; ?>
				</div>
				<button type="button" class="fort-loc__near" aria-pressed="false" hidden><span class="fort-loc__near-dot" aria-hidden="true"></span><span class="fort-loc__long"><?php esc_html_e( 'Closest to me', 'fort' ); ?></span><span class="fort-sch__short"><?php esc_html_e( 'Near me', 'fort' ); ?></span></button>
			</div>

			<?php // The map appears once assets/schedule.js runs; without it, the list has the page. ?>
			<div class="fort-loc__body is-nomap">
				<div class="fort-loc__mapcol" hidden>
					<div id="fort-map" class="fort-loc__map" role="region" aria-label="<?php esc_attr_e( 'Map', 'fort' ); ?>"></div>
				</div>

				<div class="fort-loc__list">
					<section class="fort-sch__day" data-day="any" aria-label="<?php esc_attr_e( 'Any day', 'fort' ); ?>"<?php echo 'any' === $cur ? '' : ' hidden'; ?>>
						<h2 class="fort-sch__head"><span><?php esc_html_e( 'Every day', 'fort' ); ?></span> <span class="fort-sch__count fort-mono-dim"></span></h2>
						<?php foreach ( $week['days'] as $n => $rows ) : ?>
							<?php if ( $rows ) : ?>
								<div class="fort-sch__group">
									<h3 class="fort-sch__group-head"><?php echo esc_html( $long[ $n ] ); ?><?php if ( $tag( $n ) ) : ?> <span class="fort-sch__when"><?php echo esc_html( $tag( $n ) ); ?></span><?php endif; ?></h3>
									<div class="fort-sch__rows"><?php foreach ( $rows as $r ) { fort_render_sched_row( $r ); } ?></div>
								</div>
							<?php endif; ?>
						<?php endforeach; ?>
						<p class="fort-sch__filtered fort-dim" hidden><?php esc_html_e( 'None of those. Try Everything.', 'fort' ); ?></p>
					</section>
					<?php foreach ( $week['days'] as $n => $rows ) : ?>
						<section class="fort-sch__day" data-day="<?php echo esc_attr( (string) $n ); ?>" aria-label="<?php echo esc_attr( $long[ $n ] ); ?>"<?php echo $n === $cur ? '' : ' hidden'; ?>>
							<h2 class="fort-sch__head">
								<span><?php echo esc_html( sprintf( /* translators: %s: weekday, e.g. "Mondays" */ __( '%ss', 'fort' ), $long[ $n ] ) ); ?><?php if ( $tag( $n ) ) : ?> <span class="fort-sch__when"><?php echo esc_html( $tag( $n ) ); ?></span><?php endif; ?></span>
								<span class="fort-sch__count fort-mono-dim"></span>
							</h2>
							<?php if ( $rows ) : ?>
								<div class="fort-sch__rows"><?php foreach ( $rows as $r ) { fort_render_sched_row( $r ); } ?></div>
							<?php else : ?>
								<div class="fort-sch__empty">
									<p><?php echo esc_html( sprintf( /* translators: %s: weekday */ __( 'Nothing meets on %ss.', 'fort' ), $long[ $n ] ) ); ?></p>
									<a class="fort-sch__jump" href="<?php echo esc_url( $tab_url( $keys[ $week['open'] ] ) ); ?>" data-day="<?php echo esc_attr( (string) $week['open'] ); ?>"><?php echo esc_html( $long[ $week['open'] ] . ' →' ); ?></a>
								</div>
							<?php endif; ?>
							<p class="fort-sch__filtered fort-dim" hidden><?php esc_html_e( 'None of those this day. Try Everything.', 'fort' ); ?></p>
						</section>
					<?php endforeach; ?>
				</div>
			</div>

			<script type="application/json" id="fort-map-data"><?php echo fort_week_json( $week ); // phpcs:ignore WordPress.Security.EscapeOutput -- JSON, escaped by wp_json_encode ?></script>
		<?php endif; ?>

		<p class="fort-dim fort-loc__foot">
			<?php esc_html_e( 'From the Q sheet (GloomSchedule), updated every few minutes. Weather and holidays change things, so check the Fort’s Slack if in doubt.', 'fort' ); ?>
			<a class="fort-accent2" href="https://app.gloomschedule.com/"><?php esc_html_e( 'Want to Q? Sign up ↗', 'fort' ); ?></a>
		</p>
	</div>
</main>
<?php
get_footer();
