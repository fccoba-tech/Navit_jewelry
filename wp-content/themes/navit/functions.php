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

/**
 * Redes sociales de Navit. Deja vacía la URL de una red para ocultarla.
 */
function navit_redes_sociales() {
	return array(
		'facebook'  => array(
			'nombre' => 'Facebook',
			'url'    => 'https://www.facebook.com/profile.php?id=100064290721303',
			'icono'  => '<path d="M22 12a10 10 0 1 0-11.56 9.88v-6.99H7.9V12h2.54V9.8c0-2.5 1.49-3.89 3.78-3.89 1.09 0 2.24.2 2.24.2v2.46h-1.26c-1.24 0-1.63.77-1.63 1.56V12h2.78l-.44 2.89h-2.34v6.99A10 10 0 0 0 22 12z"/>',
		),
		'instagram' => array(
			'nombre' => 'Instagram',
			'url'    => 'https://www.instagram.com/p/Dgt3XShuu-z/', // Provisional: publicación; cambiar por el perfil.
			'icono'  => '<path d="M12 2.2c3.2 0 3.58 0 4.85.07 1.17.05 1.8.25 2.23.41.56.22.96.48 1.38.9.42.42.68.82.9 1.38.16.42.36 1.06.41 2.23.06 1.27.07 1.65.07 4.85s0 3.58-.07 4.85c-.05 1.17-.25 1.8-.41 2.23-.22.56-.48.96-.9 1.38-.42.42-.82.68-1.38.9-.42.16-1.06.36-2.23.41-1.27.06-1.65.07-4.85.07s-3.58 0-4.85-.07c-1.17-.05-1.8-.25-2.23-.41a3.7 3.7 0 0 1-1.38-.9 3.7 3.7 0 0 1-.9-1.38c-.16-.42-.36-1.06-.41-2.23C2.21 15.58 2.2 15.2 2.2 12s0-3.58.07-4.85c.05-1.17.25-1.8.41-2.23.22-.56.48-.96.9-1.38.42-.42.82-.68 1.38-.9.42-.16 1.06-.36 2.23-.41C8.42 2.21 8.8 2.2 12 2.2zm0 4.86a4.94 4.94 0 1 0 0 9.88 4.94 4.94 0 0 0 0-9.88zm0 8.15a3.21 3.21 0 1 1 0-6.42 3.21 3.21 0 0 1 0 6.42zm5.14-9.5a1.15 1.15 0 1 0 0 2.3 1.15 1.15 0 0 0 0-2.3z"/>',
		),
	);
}

add_action( 'storefront_footer', 'navit_footer_redes', 15 );
function navit_footer_redes() {
	$redes = array_filter( navit_redes_sociales(), function ( $r ) {
		return ! empty( $r['url'] );
	} );
	if ( empty( $redes ) ) {
		return;
	}
	echo '<nav class="navit-redes" aria-label="Redes sociales">';
	foreach ( $redes as $clave => $red ) {
		printf(
			'<a class="navit-red navit-red--%1$s" href="%2$s" target="_blank" rel="noopener" aria-label="%3$s"><svg viewBox="0 0 24 24" width="24" height="24" fill="currentColor" aria-hidden="true">%4$s</svg></a>',
			esc_attr( $clave ),
			esc_url( $red['url'] ),
			esc_attr( 'Navit en ' . $red['nombre'] ),
			$red['icono'] // SVG fijo definido arriba.
		);
	}
	echo '</nav>';
}

// Texto del pie de página.
add_filter( 'storefront_credit_link', '__return_false' );
add_filter( 'storefront_copyright_text', function () {
	return '&copy; ' . esc_html( gmdate( 'Y' ) ) . ' Navit Jewelry &amp; Gifts';
} );
