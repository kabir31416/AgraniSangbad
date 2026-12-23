<?php
get_header();
while ( have_posts() ) :
	the_post();
	$agrani_id       = get_the_ID();
	$agrani_author   = agrani_theme_byline( (int) get_post_field( 'post_author', $agrani_id ) );
	$agrani_cat      = agrani_theme_primary_category( $agrani_id );
	$agrani_subtitle = get_post_meta( $agrani_id, '_bunyad_sub_title', true );
	$agrani_changed  = get_post_timestamp( null, 'modified' );
	$agrani_locked   = post_password_required();
	?>
<main id="content" class="wrap layout">
	<div class="layout__main">
		<article <?php post_class( 'article' ); ?>>
			<header class="article__header">
				<?php agrani_theme_breadcrumb( $agrani_cat ); ?>
				<h1 class="article__title"><?php the_title(); ?></h1>
				<?php if ( $agrani_subtitle ) : ?>
					<p class="article__subtitle"><?php echo wp_kses_post( $agrani_subtitle ); ?></p>
				<?php endif; ?>
				<div class="article__info">
					<?php if ( $agrani_author['name'] ) : ?>
						<div class="byline">
							<?php echo agrani_theme_maybe_link( '<img src="' . esc_url( $agrani_author['photo'] ) . '" alt="" width="56" height="56">', $agrani_author['url'], 'byline__photo' ); // phpcs:ignore -- escaped here. ?>
							<p>
								<strong><?php echo agrani_theme_maybe_link( esc_html( $agrani_author['name'] ), $agrani_author['url'] ); // phpcs:ignore ?></strong>
								<?php if ( $agrani_author['designation'] ) : ?>
									<span><?php echo esc_html( $agrani_author['designation'] ); ?></span>
								<?php endif; ?>
							</p>
						</div>
					<?php endif; ?>
					<?php agrani_theme_share( $agrani_id ); ?>
				</div>
				<p class="article__dates">
					<span><?php esc_html_e( 'Published', 'agranisangbad' ); ?>: <time datetime="<?php echo esc_attr( get_the_date( DATE_W3C ) ); ?>"><?php echo esc_html( agrani_theme_date( get_post_timestamp(), true ) ); ?></time></span>
					<?php if ( agrani_theme_option( 'show_updated' ) && $agrani_changed > get_post_timestamp() + 10 * MINUTE_IN_SECONDS ) : ?>
						<span><?php esc_html_e( 'Updated', 'agranisangbad' ); ?>: <time datetime="<?php echo esc_attr( get_the_modified_date( DATE_W3C ) ); ?>"><?php echo esc_html( agrani_theme_date( $agrani_changed, true ) ); ?></time></span>
					<?php endif; ?>
					<?php if ( agrani_theme_option( 'show_reading' ) && ! $agrani_locked ) : ?>
						<?php /* translators: %s: minutes */ ?>
						<span><?php echo esc_html( sprintf( __( '%s minute read', 'agranisangbad' ), agrani_theme_number( agrani_theme_reading_minutes( $agrani_id ) ) ) ); ?></span>
					<?php endif; ?>
				</p>
			</header>
			<?php
			if ( ! $agrani_locked ) {
				agrani_theme_featured_media();
				agrani_theme_ad( 'article_top' );
			}
			?>
			<div class="entry-content">
				<?php
				the_content();
				wp_link_pages( array( 'before' => '<nav class="page-links" aria-label="' . esc_attr__( 'Page navigation', 'agranisangbad' ) . '">' . esc_html__( 'Page', 'agranisangbad' ) . ': ', 'after' => '</nav>' ) );
				?>
			</div>
			<?php
			if ( ! $agrani_locked ) {
				agrani_theme_ad( 'article_bottom' );
			}
			the_tags( '<ul class="tags"><li>', '</li><li>', '</li></ul>' );
			get_template_part( 'parts/author-box' );
			?>
		</article>
		<?php
		$agrani_related = agrani_theme_related( $agrani_id, (int) agrani_theme_option( 'related_count' ) );
		if ( $agrani_related ) :
			?>
			<section class="related">
				<h2 class="section-title"><?php esc_html_e( 'Related news', 'agranisangbad' ); ?></h2>
				<div class="cards"><?php agrani_theme_each( $agrani_related, 'parts/card', array( 'heading' => 'h3' ) ); ?></div>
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
