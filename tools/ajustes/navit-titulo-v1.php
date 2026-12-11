<?php
/**
 * Plugin Name: Navit – Título del sitio (un solo uso)
 * Description: Cambia el título del sitio a "Navit Jewelry & Gifts". Registra en wp-content/uploads/navit/ajustes-log.txt.
 */

defined( 'ABSPATH' ) || exit;

add_action( 'init', 'navit_titulo_v1_run', 99 );

function navit_titulo_v1_run() {
	if ( get_option( 'navit_titulo_v1_done' ) || ! add_option( 'navit_titulo_v1_lock', time(), '', 'no' ) ) {
		return;
	}
	$antes = get_option( 'blogname' );
	update_option( 'blogname', 'Navit Jewelry & Gifts' );
	$dir = WP_CONTENT_DIR . '/uploads/navit';
	wp_mkdir_p( $dir );
	file_put_contents( $dir . '/ajustes-log.txt', gmdate( 'c' ) . " Título: «{$antes}» → «" . get_option( 'blogname' ) . "»\n", FILE_APPEND );
	update_option( 'navit_titulo_v1_done', gmdate( 'c' ) );
	delete_option( 'navit_titulo_v1_lock' );
}
