<?php
get_header();
while ( have_posts() ) :
	the_post();
	if ( agrani_theme_is_full_width( get_the_ID() ) ) :
		?>
<main id="content" class="builder-page"><?php the_content(); ?></main>
	<?php else : ?>
<main id="content" class="wrap page-narrow">
	<article <?php post_class( 'article' ); ?>>
		<h1 class="page-title"><?php the_title(); ?></h1>
		<div class="entry-content">
			<?php
			the_content();
			wp_link_pages();
			?>
		</div>
	</article>
		<?php
		if ( comments_open() || get_comments_number() ) {
			comments_template();
		}
		?>
</main>
		<?php
	endif;
endwhile;
get_footer();
