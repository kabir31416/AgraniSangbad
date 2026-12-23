<?php
/** The current query as a list of cards. $args: lead (bool), excerpt (bool). */
defined( 'ABSPATH' ) || exit;
$agrani_lead = ! empty( $args['lead'] ) && ! is_paged();
if ( ! have_posts() ) {
	echo '<p class="empty">' . esc_html__( 'No news found.', 'agranisangbad' ) . '</p>';
	return;
}
echo '<div class="cards">';
while ( have_posts() ) {
	the_post();
	get_template_part( 'parts/card', null, array( 'lead' => $agrani_lead, 'excerpt' => ! empty( $args['excerpt'] ) ) );
	$agrani_lead = false;
}
echo '</div>';
agrani_theme_pagination();
