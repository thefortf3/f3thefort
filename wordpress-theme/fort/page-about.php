<?php
/**
 * The About page (the page with slug "about"): who The Fort is and what it has done in the
 * community. The tiles come from Appearance → Customize → About page, the F3 wording from
 * "Who we are" (the homepage uses the same). Anything written in the page editor shows below the
 * tiles, for stories and photos.
 *
 * @package Fort
 */

defined( 'ABSPATH' ) || exit;

$community = fort_about_community();

get_header();
?>
<main id="main" class="fort-entry fort-aboutpg">
	<div class="fort-wrap">
		<?php while ( have_posts() ) : the_post(); ?>
			<header class="fort-aboutpg__hero">
				<span class="fort-mark fort-mark--xl" aria-hidden="true"></span>
				<div class="fort-aboutpg__heading">
					<span class="fort-kicker"><?php esc_html_e( 'Fort Mill · Tega Cay', 'fort' ); ?></span>
					<h1 class="fort-entry__title fort-aboutpg__title"><?php the_title(); ?></h1>
					<p class="fort-aboutpg__lede"><?php echo esc_html( fort_about( 'fort_about_fort' ) ); ?></p>
				</div>
			</header>

			<?php if ( $community ) : ?>
				<section class="fort-section fort-aboutpg__section" aria-labelledby="in-the-community">
					<header class="fort-section__head fort-section__head--amber">
						<h2 class="fort-h2" id="in-the-community"><span class="fort-kicker"><?php esc_html_e( 'Serving where we live', 'fort' ); ?></span><?php esc_html_e( 'In the community', 'fort' ); ?></h2>
					</header>
					<ul class="fort-impact">
						<?php foreach ( $community as $c ) : ?>
							<li class="fort-impact__item">
								<?php if ( '' !== $c[0] ) : ?><span class="fort-impact__fig"><?php echo esc_html( $c[0] ); ?></span><?php endif; ?>
								<?php if ( '' !== $c[1] ) : ?><span class="fort-impact__label"><?php echo esc_html( $c[1] ); ?></span><?php endif; ?>
								<span class="fort-impact__text"><?php echo esc_html( $c[2] ); ?></span>
							</li>
						<?php endforeach; ?>
					</ul>
				</section>
			<?php endif; ?>

			<?php if ( '' !== trim( get_the_content() ) ) : ?>
				<div class="fort-prose fort-aboutpg__prose"><?php the_content(); ?></div>
			<?php endif; ?>

			<section class="fort-section fort-aboutpg__section" aria-labelledby="what-is-f3">
				<header class="fort-section__head fort-section__head--accent2">
					<h2 class="fort-h2" id="what-is-f3"><span class="fort-kicker fort-accent2"><?php esc_html_e( 'Fitness · Fellowship · Faith', 'fort' ); ?></span><?php esc_html_e( 'What is F3', 'fort' ); ?></h2>
				</header>
				<div class="fort-about fort-aboutpg__f3">
					<div class="fort-about__intro">
						<p class="fort-about__lede"><?php echo esc_html( fort_about( 'fort_about_f3' ) ); ?></p>
						<?php fort_render_fng_box( array( __( 'More about F3 →', 'fort' ) => fort_page_url( 'mission-of-f3', 'https://f3nation.com/' ) ) ); ?>
					</div>
					<?php fort_render_about_side(); ?>
				</div>
			</section>
		<?php endwhile; ?>
	</div>
</main>
<?php
get_footer();
