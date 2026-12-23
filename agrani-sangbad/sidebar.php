<?php
defined( 'ABSPATH' ) || exit;
if ( is_active_sidebar( 'sidebar-1' ) ) {
	echo '<aside class="sidebar" aria-label="সাইডবার">';
	dynamic_sidebar( 'sidebar-1' );
	echo '</aside>';
}
