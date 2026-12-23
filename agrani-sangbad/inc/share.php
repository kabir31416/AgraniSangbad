<?php
/**
 * Share buttons with inline SVG icons: no icon font, plugin or network request.
 */

defined( 'ABSPATH' ) || exit;

function agrani_theme_icon( $name ) {
	$paths = array(
		'facebook' => '<path fill="currentColor" d="M9.101 23.691v-7.98H6.627v-3.667h2.474v-1.58c0-4.085 1.848-5.978 5.858-5.978.401 0 .955.042 1.468.103a8.68 8.68 0 0 1 1.141.195v3.325a8.623 8.623 0 0 0-.653-.036 26.805 26.805 0 0 0-.733-.009c-.707 0-1.259.096-1.675.309a1.686 1.686 0 0 0-.679.622c-.258.42-.374.995-.374 1.752v1.297h3.919l-.386 2.103-.287 1.564h-3.246v8.245C19.396 23.238 24 18.179 24 12.044c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.628 3.874 10.35 9.101 11.647Z"/>',
		'whatsapp' => '<path fill="currentColor" d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413Z"/>',
		'telegram' => '<path fill="currentColor" d="M11.944 0A12 12 0 0 0 0 12a12 12 0 0 0 12 12 12 12 0 0 0 12-12A12 12 0 0 0 12 0a12 12 0 0 0-.056 0zm4.962 7.224c.1-.002.321.023.465.14a.506.506 0 0 1 .171.325c.016.093.036.306.02.472-.18 1.898-.962 6.502-1.36 8.627-.168.9-.499 1.201-.82 1.23-.696.065-1.225-.46-1.9-.902-1.056-.693-1.653-1.124-2.678-1.8-1.185-.78-.417-1.21.258-1.91.177-.184 3.247-2.977 3.307-3.23.007-.032.014-.15-.056-.212s-.174-.041-.249-.024c-.106.024-1.793 1.14-5.061 3.345-.48.33-.913.49-1.302.48-.428-.008-1.252-.241-1.865-.44-.752-.245-1.349-.374-1.297-.789.027-.216.325-.437.893-.663 3.498-1.524 5.83-2.529 6.998-3.014 3.332-1.386 4.025-1.627 4.476-1.635z"/>',
		'x' => '<path fill="currentColor" d="M18.901 1.153h3.68l-8.04 9.19L24 22.846h-7.406l-5.8-7.584-6.638 7.584H.474l8.6-9.83L0 1.154h7.594l5.243 6.932ZM17.61 20.644h2.039L6.486 3.24H4.298Z"/>',
		'linkedin' => '<path fill="currentColor" d="M20.447 20.452h-3.554v-5.569c0-1.328-.027-3.037-1.852-3.037-1.853 0-2.136 1.445-2.136 2.939v5.667H9.351V9h3.414v1.561h.046c.477-.9 1.637-1.85 3.37-1.85 3.601 0 4.267 2.37 4.267 5.455v6.286zM5.337 7.433c-1.144 0-2.063-.926-2.063-2.065 0-1.138.92-2.063 2.063-2.063 1.14 0 2.064.925 2.064 2.063 0 1.139-.925 2.065-2.064 2.065zm1.782 13.019H3.555V9h3.564v11.452zM22.225 0H1.771C.792 0 0 .774 0 1.729v20.542C0 23.227.792 24 1.771 24h20.451C23.2 24 24 23.227 24 22.271V1.729C24 .774 23.2 0 22.222 0h.003z"/>',
		'email' => '<path fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round" d="M2 5h20v14H2zM2 6l10 8 10-8"/>',
		'link'  => '<path fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" d="M9.5 14.5l5-5M11 6.5l2.2-2.2a4.6 4.6 0 016.5 6.5L17.5 13M13 17.500l-2.200 2.200a4.600 4.600 0 01-6.500-6.500L6.500 11"/>',
	);
	return '<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false">' . $paths[ $name ] . '</svg>';
}

/** Share targets for a post, using its canonical URL. */
function agrani_theme_share_links( $post_id ) {
	$url   = wp_get_canonical_url( $post_id );
	$url   = rawurlencode( $url ? $url : get_permalink( $post_id ) );
	$title = rawurlencode( html_entity_decode( wp_strip_all_tags( get_the_title( $post_id ) ), ENT_QUOTES, 'UTF-8' ) );

	return array(
		'facebook' => array( 'ফেসবুকে শেয়ার করুন', 'https://www.facebook.com/sharer/sharer.php?u=' . $url ),
		'whatsapp' => array( 'হোয়াটসঅ্যাপে শেয়ার করুন', 'https://wa.me/?text=' . $title . '%20' . $url ),
		'telegram' => array( 'টেলিগ্রামে শেয়ার করুন', 'https://t.me/share/url?url=' . $url . '&text=' . $title ),
		'x'        => array( 'এক্সে শেয়ার করুন', 'https://twitter.com/intent/tweet?url=' . $url . '&text=' . $title ),
		'linkedin' => array( 'লিংকডইনে শেয়ার করুন', 'https://www.linkedin.com/sharing/share-offsite/?url=' . $url ),
		'email'    => array( 'ইমেইলে পাঠান', 'mailto:?subject=' . $title . '&body=' . $url ),
	);
}

function agrani_theme_share( $post_id ) {
	echo '<div class="share" role="group" aria-label="সংবাদটি শেয়ার করুন">';
	foreach ( agrani_theme_share_links( $post_id ) as $name => $link ) {
		printf(
			'<a class="share__%1$s" href="%2$s" title="%3$s" aria-label="%3$s"%4$s>%5$s</a>',
			esc_attr( $name ),
			esc_url( $link[1], array( 'https', 'mailto' ) ),
			esc_attr( $link[0] ),
			'email' === $name ? '' : ' target="_blank" rel="nofollow noopener"',
			agrani_theme_icon( $name ) // phpcs:ignore -- constant markup.
		);
	}
	printf(
		'<button type="button" class="share__link" data-copy="%1$s" title="%2$s" aria-label="%2$s">%3$s</button><span class="share__status" role="status" aria-live="polite"></span></div>',
		esc_url( wp_get_canonical_url( $post_id ) ?: get_permalink( $post_id ) ),
		'লিংক কপি করুন',
		agrani_theme_icon( 'link' ) // phpcs:ignore -- constant markup.
	);
}
