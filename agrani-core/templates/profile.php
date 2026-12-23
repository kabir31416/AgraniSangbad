<?php
/**
 * Public staff profile. Used with every theme.
 */
defined( 'ABSPATH' ) || exit;

$agrani_id = (int) get_queried_object_id();
$agrani    = function ( $key ) use ( $agrani_id ) {
	return Agrani_Staff::get( $agrani_id, $key );
};
$name      = Agrani_Staff::name( $agrani_id );
$facts     = array_filter(
	array(
		__( 'Organization', 'agrani-core' )        => $agrani( 'organization' ),
		__( 'Position', 'agrani-core' )              => $agrani( 'position' ),
		__( 'Reporting location', 'agrani-core' )          => $agrani( 'location' ),
		__( 'Joined', 'agrani-core' )          => $agrani( 'joining_date' ) ? agrani_date( ( new DateTimeImmutable( $agrani( 'joining_date' ), wp_timezone() ) )->getTimestamp() ) : '',
		__( 'Experience', 'agrani-core' )         => $agrani( 'experience' ),
		__( 'Areas of expertise', 'agrani-core' )      => $agrani( 'expertise' ),
		__( 'Qualifications', 'agrani-core' )   => $agrani( 'qualification' ),
	)
);
$links     = array_filter(
	array(
		__( 'Facebook', 'agrani-core' )     => $agrani( 'facebook' ),
		__( 'LinkedIn', 'agrani-core' )    => $agrani( 'linkedin' ),
		__( 'X', 'agrani-core' )        => $agrani( 'twitter' ),
		__( 'Instagram', 'agrani-core' )  => $agrani( 'instagram' ),
		__( 'Website', 'agrani-core' )   => $agrani( 'website' ),
	)
);
$other_names = array_diff( array_filter( array( $agrani( 'name_bn' ), $agrani( 'name_en' ) ) ), array( $name ) );

get_header();
?>
<main id="content" class="agrani-profile">
	<header class="agrani-profile__header">
		<img class="agrani-profile__photo" src="<?php echo esc_url( agrani_staff_photo_url( $agrani_id, 'medium_large' ) ); ?>" alt="<?php echo esc_attr( $name ); ?>" width="220" height="220">
		<div class="agrani-profile__intro">
			<h1><?php echo esc_html( $name ); ?></h1>
			<?php if ( $other_names ) : ?>
				<p class="agrani-profile__other"><?php echo esc_html( implode( ' · ', $other_names ) ); ?></p>
			<?php endif; ?>
			<?php if ( $agrani( 'designation' ) || $agrani( 'department' ) ) : ?>
				<p class="agrani-profile__job"><?php echo esc_html( implode( ', ', array_filter( array( $agrani( 'designation' ), $agrani( 'department' ) ) ) ) ); ?></p>
			<?php endif; ?>
			<?php if ( $agrani( 'short_bio' ) ) : ?>
				<p><?php echo nl2br( esc_html( $agrani( 'short_bio' ) ) ); ?></p>
			<?php endif; ?>
			<?php if ( $links || $agrani( 'public_email' ) || $agrani( 'public_phone' ) ) : ?>
				<ul class="agrani-profile__links">
					<?php foreach ( $links as $label => $url ) : ?>
						<li><a href="<?php echo esc_url( $url ); ?>" target="_blank" rel="me noopener"><?php echo esc_html( $label ); ?></a></li>
					<?php endforeach; ?>
					<?php if ( $agrani( 'public_email' ) ) : ?>
						<li><a href="<?php echo esc_url( 'mailto:' . $agrani( 'public_email' ) ); ?>"><?php esc_html_e( 'Email', 'agrani-core' ); ?></a></li>
					<?php endif; ?>
					<?php if ( $agrani( 'public_phone' ) ) : ?>
						<li><a href="<?php echo esc_url( 'tel:' . preg_replace( '/[^0-9+]/', '', $agrani( 'public_phone' ) ) ); ?>"><?php echo esc_html( $agrani( 'public_phone' ) ); ?></a></li>
					<?php endif; ?>
				</ul>
			<?php endif; ?>
		</div>
		<?php echo Agrani_QR::panel( $agrani_id ); // phpcs:ignore -- escaped at source. ?>
	</header>

	<?php if ( $agrani( 'long_bio' ) || $facts ) : ?>
		<section class="agrani-profile__about">
			<h2><?php esc_html_e( 'About', 'agrani-core' ); ?></h2>
			<?php if ( $agrani( 'long_bio' ) ) : ?>
				<div class="agrani-profile__bio"><?php echo wp_kses_post( wpautop( $agrani( 'long_bio' ) ) ); ?></div>
			<?php endif; ?>
			<?php if ( $facts ) : ?>
				<dl>
					<?php foreach ( $facts as $label => $value ) : ?>
						<div><dt><?php echo esc_html( $label ); ?></dt><dd><?php echo nl2br( esc_html( $value ) ); ?></dd></div>
					<?php endforeach; ?>
				</dl>
			<?php endif; ?>
		</section>
	<?php endif; ?>

	<section class="agrani-news agrani-news--grid" style="--agrani-columns:3">
		<div class="agrani-news__top"><h2 class="agrani-news__heading"><?php esc_html_e( 'Published news', 'agrani-core' ); ?></h2></div>
		<?php if ( have_posts() ) : ?>
			<div class="agrani-news__items">
				<?php
				while ( have_posts() ) {
					the_post();
					agrani_news_card();
				}
				?>
			</div>
			<?php
			$pages = get_the_posts_pagination( array( 'prev_text' => __( 'Previous', 'agrani-core' ), 'next_text' => __( 'Next', 'agrani-core' ), 'screen_reader_text' => __( 'Page', 'agrani-core' ) ) );
			// Page numbers sit between tags; the links around them must stay as they are.
			echo Agrani_Language::is_bengali() ? preg_replace_callback( '/>([\d,]+)</', function ( $m ) { return '>' . agrani_bn_digits( $m[1] ) . '<'; }, $pages ) : $pages; // phpcs:ignore -- built by WordPress.
			?>
		<?php else : ?>
			<p class="agrani-profile__empty"><?php esc_html_e( 'No news published yet.', 'agrani-core' ); ?></p>
		<?php endif; ?>
	</section>
</main>
<?php
get_footer();
