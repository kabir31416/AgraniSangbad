<?php
get_header();
while ( have_posts() ) :
	the_post();
	$agrani_author   = agrani_theme_byline( (int) get_post_field( 'post_author', get_the_ID() ) );
	$agrani_cat      = agrani_theme_primary_category( get_the_ID() );
	$agrani_subtitle = get_post_meta( get_the_ID(), '_bunyad_sub_title', true );
	$agrani_changed  = get_post_timestamp( null, 'modified' );
	?>
<main id="content" class="wrap layout">
	<div class="layout__main">
		<article <?php post_class( 'article' ); ?>>
			<header class="article__header">
				<?php if ( $agrani_cat ) : ?>
					<a class="card__category" href="<?php echo esc_url( get_category_link( $agrani_cat ) ); ?>"><?php echo esc_html( $agrani_cat->name ); ?></a>
				<?php endif; ?>
				<h1><?php the_title(); ?></h1>
				<?php if ( $agrani_subtitle ) : ?>
					<p class="article__subtitle"><?php echo wp_kses_post( $agrani_subtitle ); ?></p>
				<?php endif; ?>
				<div class="article__meta">
					<?php if ( $agrani_author['name'] ) : ?>
						<img src="<?php echo esc_url( $agrani_author['photo'] ); ?>" alt="" width="44" height="44">
					<?php endif; ?>
					<div>
						<?php if ( $agrani_author['name'] ) : ?>
							<p class="byline"><strong><?php echo agrani_theme_maybe_link( esc_html( $agrani_author['name'] ), $agrani_author['url'] ); // phpcs:ignore ?></strong><?php echo $agrani_author['designation'] ? ', ' . esc_html( $agrani_author['designation'] ) : ''; ?></p>
						<?php endif; ?>
						<p>প্রকাশ: <time datetime="<?php echo esc_attr( get_the_date( DATE_W3C ) ); ?>"><?php echo esc_html( agrani_bn_date( get_post_timestamp(), true ) ); ?></time>
						<?php if ( $agrani_changed > get_post_timestamp() + HOUR_IN_SECONDS ) : ?>
							<span>আপডেট: <time datetime="<?php echo esc_attr( get_the_modified_date( DATE_W3C ) ); ?>"><?php echo esc_html( agrani_bn_date( $agrani_changed, true ) ); ?></time></span>
						<?php endif; ?>
						</p>
					</div>
				</div>
				<?php agrani_theme_share( get_the_ID() ); ?>
			</header>
			<?php
			if ( ! post_password_required() ) {
				agrani_theme_featured_media();
			}
			?>
			<div class="entry-content">
				<?php
				the_content();
				wp_link_pages( array( 'before' => '<nav class="page-links" aria-label="পাতা">পাতা: ', 'after' => '</nav>' ) );
				?>
			</div>
			<?php the_tags( '<ul class="tags"><li>', '</li><li>', '</li></ul>' ); ?>
			<?php get_template_part( 'parts/author-box' ); ?>
		</article>
		<?php
		$agrani_related = agrani_theme_related();
		if ( $agrani_related->have_posts() ) :
			?>
			<section class="related">
				<h2 class="section-title">আরও পড়ুন</h2>
				<div class="cards">
					<?php
					while ( $agrani_related->have_posts() ) {
						$agrani_related->the_post();
						get_template_part( 'parts/card' );
					}
					wp_reset_postdata();
					?>
				</div>
			</section>
			<?php
		endif;
		if ( comments_open() || get_comments_number() ) {
			comments_template();
		}
		?>
	</div>
	<?php get_sidebar(); ?>
</main>
	<?php
endwhile;
get_footer();
