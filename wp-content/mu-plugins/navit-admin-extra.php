<?php
/**
 * Plugin Name: Navit – Inventario, Alta rápida y Clientes
 * Description: Carga los submenús Inventario, Alta rápida de producto y Clientes del menú Administración (archivos en plugins/navit-admin/includes/). Solo administradores.
 */
defined( 'ABSPATH' ) || exit;

add_action( 'plugins_loaded', function () {
	if ( ! defined( 'NAVIT_ADMIN_COSTO_META' ) || ! function_exists( 'wc_get_products' ) ) {
		return; // Navit Admin o WooCommerce apagados.
	}
	$dir = WP_PLUGIN_DIR . '/navit-admin/includes/';
	foreach ( array( 'inventario', 'alta-rapida', 'clientes' ) as $f ) {
		if ( file_exists( $dir . $f . '.php' ) ) {
			require_once $dir . $f . '.php';
		}
	}
}, 20 );

/** Páginas: se registran bajo el menú "Navit" (oculto a los admins); el submenú de Administración sale del filtro. */
add_action( 'admin_menu', function () {
	if ( ! function_exists( 'navit_inv_pagina' ) ) {
		return;
	}
	add_submenu_page( 'navit-utilidades', 'Inventario', 'Inventario', 'manage_options', 'navit-inventario', 'navit_inv_pagina' );
	add_submenu_page( 'navit-utilidades', 'Alta rápida de producto', 'Alta rápida', 'manage_options', 'navit-alta-rapida', 'navit_alta_pagina' );
	add_submenu_page( 'navit-utilidades', 'Clientes', 'Clientes', 'manage_options', 'navit-clientes', 'navit_cli_pagina' );
}, 25 );

/** Entradas en el menú Administración (wp-admin y barra superior del sitio). */
add_filter( 'navit_admin_menu_items', function ( $items ) {
	$slugs = wp_list_pluck( $items, 0 );
	$ins   = function ( &$items, $despues_de, $nuevo ) use ( &$slugs ) {
		$pos = array_search( $despues_de, $slugs, true );
		$pos = false === $pos ? count( $items ) : $pos + 1;
		array_splice( $items, $pos, 0, array( $nuevo ) );
		$slugs = wp_list_pluck( $items, 0 );
	};
	$ins( $items, 'pedidos', array( 'navit-clientes', 'Clientes', 'admin.php?page=navit-clientes' ) );
	$ins( $items, 'productos', array( 'navit-alta-rapida', 'Alta rápida de producto', 'admin.php?page=navit-alta-rapida' ) );
	$ins( $items, 'navit-alta-rapida', array( 'navit-inventario', 'Inventario', 'admin.php?page=navit-inventario' ) );
	return $items;
}, 20 );
