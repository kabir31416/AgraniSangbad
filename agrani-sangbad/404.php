<?php get_header(); ?>
<main id="content" class="wrap not-found">
	<h1 class="page-title">পাতাটি পাওয়া যায়নি</h1>
	<p>ঠিকানাটি ভুল হতে পারে, অথবা পাতাটি সরানো হয়েছে। সংবাদটি খুঁজে দেখুন।</p>
	<?php get_search_form(); ?>
	<p><a href="<?php echo esc_url( home_url( '/' ) ); ?>">প্রথম পাতায় যান</a></p>
</main>
<?php
get_footer();
