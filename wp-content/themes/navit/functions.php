<?php
/**
 * Tema hijo Navit (Storefront).
 */

defined( 'ABSPATH' ) || exit;

add_action( 'wp_enqueue_scripts', 'navit_enqueue_styles', 20 );
function navit_enqueue_styles() {
	wp_enqueue_style( 'navit-fonts', 'https://fonts.googleapis.com/css2?family=DM+Serif+Display:ital@0;1&display=swap', array(), null );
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

/* ------------------------------------------------------------------
 * Ayudas
 * ------------------------------------------------------------------ */

/** URL de una categoría de producto por slug; la tienda si no existe. */
function navit_cat_url( $slug ) {
	$link = get_term_link( $slug, 'product_cat' );
	if ( is_wp_error( $link ) ) {
		return function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' );
	}
	return $link;
}

/** URL de una página publicada por su slug; cadena vacía si no está publicada. */
function navit_page_url( $slug ) {
	$page = get_page_by_path( $slug );
	return ( $page && 'publish' === $page->post_status ) ? get_permalink( $page ) : '';
}

/** Enlace de WhatsApp con mensaje opcional. */
function navit_whatsapp_url( $texto = '' ) {
	$tel = defined( 'NAVIT_PHONE' ) ? ltrim( NAVIT_PHONE, '+' ) : '529211612934';
	$url = 'https://wa.me/' . $tel;
	return $texto ? $url . '?text=' . rawurlencode( $texto ) : $url;
}

/** Imagen de la biblioteca; cadena vacía si no existe. */
function navit_img( $id, $size, $class, $alt = '', $eager = false ) {
	if ( ! wp_attachment_is_image( $id ) ) {
		return '';
	}
	$attr = array( 'class' => $class, 'loading' => $eager ? 'eager' : 'lazy' );
	if ( '' !== $alt ) {
		$attr['alt'] = $alt;
	}
	if ( $eager ) {
		$attr['fetchpriority'] = 'high';
	}
	return wp_get_attachment_image( $id, $size, false, $attr );
}

/* ------------------------------------------------------------------
 * Logo: usa el logo del sitio ya cargado si el tema no tiene uno propio.
 * ------------------------------------------------------------------ */

add_filter( 'theme_mod_custom_logo', 'navit_logo_fallback' );
function navit_logo_fallback( $value ) {
	if ( $value ) {
		return $value;
	}
	$logo = (int) get_option( 'site_logo' );
	return $logo ? $logo : $value;
}

/* ------------------------------------------------------------------
 * Menú principal (sección 5 del catálogo maestro).
 * Si en Apariencia › Menús se asigna un menú, ese manda.
 * ------------------------------------------------------------------ */

function navit_menu_estructura() {
	return array(
		array( 'Inicio', '', array() ),
		array( 'Joyería', 'joyeria', array( 'collares' => 'Collares', 'aretes' => 'Aretes', 'pulseras' => 'Pulseras', 'anillos' => 'Anillos', 'dijes-colgantes' => 'Dijes', 'sets-joyeria' => 'Sets' ) ),
		array( 'Bisutería', 'bisuteria', array( 'collares-bisuteria' => 'Collares', 'aretes-bisuteria' => 'Aretes', 'pulseras-bisuteria' => 'Pulseras', 'anillos-bisuteria' => 'Anillos', 'sets-bisuteria' => 'Sets' ) ),
		array( 'Regalos', 'regalos', array( 'peluches' => 'Peluches', 'tazas' => 'Tazas', 'cajas-empaques' => 'Empaques', 'detalles-especiales' => 'Detalles especiales' ) ),
		array( 'Accesorios', 'accesorios', array() ),
		array( 'Kits y conjuntos', 'kits-conjuntos', array() ),
		array( 'Ofertas', 'ofertas', array() ),
	);
}

function navit_menu_fallback( $args = array() ) {
	$html = '<ul id="menu-navit" class="menu nav-menu">';
	foreach ( navit_menu_estructura() as $item ) {
		list( $label, $slug, $hijos ) = $item;
		$url    = $slug ? navit_cat_url( $slug ) : home_url( '/' );
		$activo = $slug ? ( function_exists( 'is_product_category' ) && is_product_category( $slug ) ) : is_front_page();
		$clases = 'menu-item' . ( $hijos ? ' menu-item-has-children' : '' ) . ( $activo ? ' current-menu-item' : '' );
		$html  .= '<li class="' . esc_attr( $clases ) . '"><a href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a>';
		if ( $hijos ) {
			$html .= '<ul class="sub-menu">';
			foreach ( $hijos as $hslug => $hlabel ) {
				$html .= '<li class="menu-item"><a href="' . esc_url( navit_cat_url( $hslug ) ) . '">' . esc_html( $hlabel ) . '</a></li>';
			}
			$html .= '</ul>';
		}
		$html .= '</li>';
	}
	$html .= '</ul>';
	if ( isset( $args['echo'] ) && ! $args['echo'] ) {
		return $html;
	}
	echo $html; // phpcs:ignore WordPress.Security.EscapeOutput -- escapado arriba.
	return null;
}

add_filter( 'wp_nav_menu_args', 'navit_menu_args' );
function navit_menu_args( $args ) {
	if ( in_array( $args['theme_location'], array( 'primary', 'handheld' ), true ) && ! has_nav_menu( $args['theme_location'] ) ) {
		$args['fallback_cb'] = 'navit_menu_fallback';
	}
	return $args;
}

/* ------------------------------------------------------------------
 * Portada a todo lo ancho, sin barra lateral.
 * ------------------------------------------------------------------ */

add_filter( 'body_class', 'navit_body_class', 99 );
function navit_body_class( $classes ) {
	if ( is_front_page() ) {
		$classes   = array_diff( $classes, array( 'left-sidebar', 'right-sidebar' ) );
		$classes[] = 'storefront-full-width-content';
		$classes[] = 'navit-home';
	}
	return $classes;
}

/* ------------------------------------------------------------------
 * Pie de página: columnas (sección 5) y redes sociales.
 * ------------------------------------------------------------------ */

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
			'url'    => 'https://www.instagram.com/navit_jewelry/',
			'icono'  => '<path d="M12 2.2c3.2 0 3.58 0 4.85.07 1.17.05 1.8.25 2.23.41.56.22.96.48 1.38.9.42.42.68.82.9 1.38.16.42.36 1.06.41 2.23.06 1.27.07 1.65.07 4.85s0 3.58-.07 4.85c-.05 1.17-.25 1.8-.41 2.23-.22.56-.48.96-.9 1.38-.42.42-.82.68-1.38.9-.42.16-1.06.36-2.23.41-1.27.06-1.65.07-4.85.07s-3.58 0-4.85-.07c-1.17-.05-1.8-.25-2.23-.41a3.7 3.7 0 0 1-1.38-.9 3.7 3.7 0 0 1-.9-1.38c-.16-.42-.36-1.06-.41-2.23C2.21 15.58 2.2 15.2 2.2 12s0-3.58.07-4.85c.05-1.17.25-1.8.41-2.23.22-.56.48-.96.9-1.38.42-.42.82-.68 1.38-.9.42-.16 1.06-.36 2.23-.41C8.42 2.21 8.8 2.2 12 2.2zm0 4.86a4.94 4.94 0 1 0 0 9.88 4.94 4.94 0 0 0 0-9.88zm0 8.15a3.21 3.21 0 1 1 0-6.42 3.21 3.21 0 0 1 0 6.42zm5.14-9.5a1.15 1.15 0 1 0 0 2.3 1.15 1.15 0 0 0 0-2.3z"/>',
		),
	);
}

add_action( 'storefront_footer', 'navit_footer_columnas', 5 );
function navit_footer_columnas() {
	$email    = defined( 'NAVIT_EMAIL' ) ? NAVIT_EMAIL : 'contacto@navit.com.mx';
	$tienda   = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' );
	$atencion = array();
	foreach ( array( 'contacto' => 'Contacto', 'preguntas-frecuentes' => 'Preguntas frecuentes', 'envios-y-devoluciones' => 'Envíos y devoluciones' ) as $slug => $label ) {
		$url = navit_page_url( $slug );
		if ( $url ) {
			$atencion[ $label ] = $url;
		}
	}
	$atencion['WhatsApp'] = navit_whatsapp_url();
	$atencion[ $email ]   = 'mailto:' . $email;

	$marca = array();
	$nos   = navit_page_url( 'nosotros' );
	if ( $nos ) {
		$marca['Nuestra marca'] = $nos;
	}
	$marca['Catálogo']        = $tienda;
	$marca['Nuevos ingresos'] = navit_cat_url( 'nuevos-ingresos' );
	$guia                     = navit_page_url( 'guia-de-materiales-y-cuidado' );
	if ( $guia ) {
		$marca['Guía de materiales y cuidado'] = $guia;
	}

	$legal = array();
	foreach ( array( 'aviso-de-privacidad' => 'Aviso de privacidad', 'terminos-y-condiciones' => 'Términos y condiciones' ) as $slug => $label ) {
		$url = navit_page_url( $slug );
		if ( $url ) {
			$legal[ $label ] = $url;
		}
	}

	$columnas = array( 'Atención al cliente' => $atencion, 'NAVIT' => $marca, 'Legal' => $legal );
	echo '<div class="navit-footer-cols">';
	foreach ( $columnas as $titulo => $links ) {
		if ( empty( $links ) ) {
			continue;
		}
		echo '<div class="navit-footer-col"><h3 class="navit-footer-title">' . esc_html( $titulo ) . '</h3><ul>';
		foreach ( $links as $label => $url ) {
			$externo = 0 === strpos( $url, 'https://wa.me' );
			printf( '<li><a href="%1$s"%3$s>%2$s</a></li>', esc_url( $url ), esc_html( $label ), $externo ? ' target="_blank" rel="noopener"' : '' );
		}
		echo '</ul></div>';
	}
	echo '</div>';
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
