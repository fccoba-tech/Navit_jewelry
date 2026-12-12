<?php
/**
 * Plugin Name: Navit – Direcciones en español
 * Description: Redirige (301) las direcciones antiguas /product/, /product-category/ y /product-tag/ a /producto/, /categoria-producto/ y /etiqueta-producto/ (cambio del 2026-12-11), para que no se rompan las ligas ya publicadas en Facebook e Instagram.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
add_action( 'template_redirect', function () {
	if ( ! is_404() ) { return; }
	$uri = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '';
	$map = array( '#^/product-category/#' => '/categoria-producto/', '#^/product-tag/#' => '/etiqueta-producto/', '#^/product/#' => '/producto/' );
	foreach ( $map as $re => $nuevo ) {
		if ( preg_match( $re, $uri ) ) {
			wp_safe_redirect( home_url( preg_replace( $re, $nuevo, $uri, 1 ) ), 301 );
			exit;
		}
	}
}, 1 );
