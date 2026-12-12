<?php
/**
 * Plugin Name: Navit – Correcciones de traducción
 * Description: Corrige textos mal traducidos o que quedaron en inglés en WooCommerce y Storefront (2026-12-11).
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
function navit_textos_es_mapa() {
	return array(
		'¡Vaya! Está página no se encuentra.'          => '¡Vaya! Esta página no se encuentra.',
		'Categorias de los productos'                  => 'Categorías de productos',
		'Your cart is empty'                           => 'Tu carrito está vacío',
		'Your cart is currently empty!'                => 'Tu carrito está vacío.',
		'You may be interested in…'                    => 'También te puede interesar…',
		'New in store'                                 => 'Nuevo en la tienda',
	);
}
add_filter( 'gettext', function ( $traduccion ) {
	static $m = null; if ( null === $m ) { $m = navit_textos_es_mapa(); }
	return isset( $m[ $traduccion ] ) ? $m[ $traduccion ] : $traduccion;
}, 20 );
add_filter( 'render_block', function ( $html, $block ) {
	if ( empty( $block['blockName'] ) || 0 !== strpos( $block['blockName'], 'woocommerce/' ) && 'core/pattern' !== $block['blockName'] ) { return $html; }
	return strtr( $html, navit_textos_es_mapa() );
}, 20, 2 );
