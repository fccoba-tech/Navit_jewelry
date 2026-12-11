<?php
/**
 * Plugin Name: Navit – Páginas de WooCommerce en español (un solo uso)
 * Description: Renombra Shop, Cart, Checkout y My account a Tienda, Carrito, Finalizar compra y Mi cuenta. Registra en wp-content/uploads/navit/idioma-log.txt.
 */

defined( 'ABSPATH' ) || exit;

add_action( 'init', 'navit_paginas_es_v1_run', 99 );

function navit_paginas_es_v1_run() {
	if ( ! function_exists( 'wc_get_page_id' ) || get_option( 'navit_paginas_es_v1_done' ) || ! add_option( 'navit_paginas_es_v1_lock', time(), '', 'no' ) ) {
		return;
	}
	$log = WP_CONTENT_DIR . '/uploads/navit/idioma-log.txt';
	foreach ( array( 'shop' => array( 'Tienda', 'tienda' ), 'cart' => array( 'Carrito', 'carrito' ), 'checkout' => array( 'Finalizar compra', 'finalizar-compra' ), 'myaccount' => array( 'Mi cuenta', 'mi-cuenta' ) ) as $clave => $nuevo ) {
		$id = (int) wc_get_page_id( $clave );
		if ( $id <= 0 || ! get_post( $id ) ) {
			file_put_contents( $log, "Página $clave: no existe\n", FILE_APPEND );
			continue;
		}
		$antes = get_the_title( $id );
		$r     = wp_update_post( array( 'ID' => $id, 'post_title' => $nuevo[0], 'post_name' => $nuevo[1] ), true );
		file_put_contents( $log, "Página $clave ($id): «{$antes}» → «{$nuevo[0]}» /" . ( is_wp_error( $r ) ? 'ERROR ' . $r->get_error_message() : get_post_field( 'post_name', $id ) ) . "/\n", FILE_APPEND );
	}
	flush_rewrite_rules( false );
	update_option( 'navit_paginas_es_v1_done', gmdate( 'c' ) );
	delete_option( 'navit_paginas_es_v1_lock' );
}
