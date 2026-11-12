<?php
/**
 * Single-post social share buttons and copy-link behavior.
 *
 * Plugin territory: rendered only while Companion is active.
 *
 * @package SaykoAI_Companion
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register share markup and copy-link script.
 */
function saykoai_companion_register_social_share() {
	add_action( 'saykoai_single_post_meta_extra', 'saykoai_companion_render_single_post_share_links' );
	add_action( 'wp_enqueue_scripts', 'saykoai_companion_enqueue_social_share_script', 20 );
}
add_action( 'init', 'saykoai_companion_register_social_share' );

/**
 * Enqueue copy-link script on singular posts.
 */
function saykoai_companion_enqueue_social_share_script() {
	if ( ! is_singular( 'post' ) ) {
		return;
	}

	$path = SAYKOAI_COMPANION_PLUGIN_DIR . 'assets/js/social-share.js';
	if ( ! is_readable( $path ) ) {
		return;
	}

	wp_enqueue_script(
		'saykoai-companion-social-share',
		SAYKOAI_COMPANION_PLUGIN_URL . 'assets/js/social-share.js',
		array(),
		(string) filemtime( $path ),
		true
	);

	wp_localize_script(
		'saykoai-companion-social-share',
		'saykoaiCopy',
		array(
			'copiedText' => __( 'Copied!', 'saykoai-companion' ),
		)
	);
}

/**
 * SVG icon for a social network.
 *
 * @param string $network Network slug.
 */
function saykoai_companion_print_share_icon( $network ) {
	if ( function_exists( 'saykoai_get_social_icon' ) ) {
		saykoai_get_social_icon( $network );
		return;
	}

	switch ( $network ) {
		case 'linkedin':
			echo '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="currentColor"><path d="M19.7 3H4.3A1.3 1.3 0 003 4.3v15.4A1.3 1.3 0 004.3 21h15.4a1.3 1.3 0 001.3-1.3V4.3A1.3 1.3 0 0019.7 3zM8.339 18.338H5.667v-8.59h2.672v8.59zM7.004 8.574a1.548 1.548 0 11-.002-3.096 1.548 1.548 0 01.002 3.096zm11.335 9.764H15.67v-4.177c0-.996-.017-2.278-1.387-2.278-1.389 0-1.601 1.086-1.601 2.206v4.249h-2.667v-8.59h2.559v1.174h.037c.356-.675 1.227-1.387 2.526-1.387 2.703 0 3.203 1.779 3.203 4.092v4.711z"/></svg>';
			break;
		case 'facebook':
			echo '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="currentColor"><path d="M18.77 7.46H14.5v-1.9c0-.9.6-1.1 1-1.1h3V.5h-4.33C10.24.5 9.5 3.44 9.5 5.32v2.15h-3v4h3v12h5v-12h3.85l.42-4z"/></svg>';
			break;
		case 'x':
		default:
			echo '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 462.799" fill="currentColor"><path fill-rule="evenodd" d="M403.229 0h78.506L310.219 196.04 512 462.799H354.002L230.261 301.007 88.669 462.799h-78.56l183.455-209.683L0 0h161.999l111.856 147.88L403.229 0zm-27.556 415.805h43.505L138.363 44.527h-46.68l283.99 371.278z"/></svg>';
			break;
	}
}

/**
 * Render default single post sharing links.
 */
function saykoai_companion_render_single_post_share_links() {
	if ( ! is_singular( 'post' ) ) {
		return;
	}

	$permalink     = get_permalink();
	$encoded_url   = rawurlencode( $permalink );
	$encoded_title = rawurlencode( get_the_title() );

	$share_links = array(
		'x'        => array(
			'url'   => 'https://x.com/intent/tweet?url=' . $encoded_url . '&text=' . $encoded_title,
			'label' => 'X',
			'icon'  => 'x',
		),
		'linkedin' => array(
			'url'   => 'https://www.linkedin.com/sharing/share-offsite/?url=' . $encoded_url,
			'label' => 'LinkedIn',
			'icon'  => 'linkedin',
		),
		'facebook' => array(
			'url'   => 'https://www.facebook.com/sharer/sharer.php?u=' . $encoded_url,
			'label' => 'Facebook',
			'icon'  => 'facebook',
		),
	);

	echo '<div class="sa-post-share-box" aria-label="' . esc_attr__( 'Share this post', 'saykoai-companion' ) . '">';
	foreach ( $share_links as $key => $share_link ) {
		echo '<a class="sa-share-link sa-share-' . esc_attr( $key ) . '" href="' . esc_url( $share_link['url'] ) . '" target="_blank" rel="noopener noreferrer" aria-label="' . esc_attr( $share_link['label'] ) . '">';
		saykoai_companion_print_share_icon( $share_link['icon'] );
		echo '</a>';
	}

	echo '<a href="#" class="sa-copy-post-link copy-link-btn" data-post-link="' . esc_url( $permalink ) . '" data-url="' . esc_url( $permalink ) . '" aria-label="' . esc_attr__( 'Copy post link', 'saykoai-companion' ) . '"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 122.88 122.88"><path d="M60.54,34.07A7.65,7.65,0,0,1,49.72,23.25l13-12.95a35.38,35.38,0,0,1,49.91,0l.07.08a35.37,35.37,0,0,1-.07,49.83l-13,12.95A7.65,7.65,0,0,1,88.81,62.34l13-13a20.08,20.08,0,0,0,0-28.23l-.11-.11a20.08,20.08,0,0,0-28.2.07l-12.95,13Zm14,3.16A7.65,7.65,0,0,1,85.31,48.05L48.05,85.31A7.65,7.65,0,0,1,37.23,74.5L74.5,37.23ZM62.1,89.05A7.65,7.65,0,0,1,72.91,99.87l-12.7,12.71a35.37,35.37,0,0,1-49.76.14l-.28-.27a35.38,35.38,0,0,1,.13-49.78L23,50A7.65,7.65,0,1,1,33.83,60.78L21.12,73.49a20.09,20.09,0,0,0,0,28.25l0,0a20.07,20.07,0,0,0,28.27,0L62.1,89.05Z"></path></svg></a>';
	echo '</div>';
}
