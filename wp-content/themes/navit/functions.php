<?php
/**
 * Tema hijo Navit.
 */

defined( 'ABSPATH' ) || exit;

add_action( 'wp_enqueue_scripts', 'navit_enqueue_styles', 20 );
function navit_enqueue_styles() {
	wp_enqueue_style(
		'navit-style',
		get_stylesheet_uri(),
		array( 'storefront-style' ),
		wp_get_theme()->get( 'Version' )
	);
}

add_action( 'after_setup_theme', 'navit_setup' );
function navit_setup() {
	load_child_theme_textdomain( 'navit', get_stylesheet_directory() . '/languages' );
	add_theme_support( 'custom-logo', array(
		'height'      => 120,
		'width'       => 360,
		'flex-height' => true,
		'flex-width'  => true,
	) );
}

// Texto del pie de página.
add_filter( 'storefront_credit_link', '__return_false' );
add_filter( 'storefront_copyright_text', function () {
	return '&copy; ' . esc_html( gmdate( 'Y' ) ) . ' Navit Jewelry &amp; Gifts';
} );
