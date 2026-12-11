<?php
/**
 * Plugin Name: Navit – Diagnóstico Meta (solo lectura, un solo uso)
 * Description: Revisa la conexión de Meta for WooCommerce y los productos, sin cambiar nada. No registra tokens, solo si existen. Escribe en wp-content/uploads/navit/diag-meta-v2.txt.
 */

defined( 'ABSPATH' ) || exit;

add_action( 'init', 'navit_diag_meta_v2_run', 99 );

function navit_diag_meta_v2_run() {
	if ( get_option( 'navit_diag_meta_v2_done' ) || ! add_option( 'navit_diag_meta_v2_lock', time(), '', 'no' ) || ! function_exists( 'wc_get_products' ) ) {
		return;
	}
	$l   = array( 'Diagnóstico: ' . gmdate( 'c' ) );
	$hay = function ( $k ) {
		$v = get_option( $k );
		return $k . ' = ' . ( empty( $v ) ? 'VACÍO' : 'presente' );
	};
	foreach ( array( 'wc_facebook_access_token', 'wc_facebook_merchant_access_token', 'wc_facebook_page_access_token' ) as $k ) {
		$l[] = $hay( $k );
	}
	foreach ( array( 'wc_facebook_product_catalog_id', 'wc_facebook_business_manager_id', 'wc_facebook_external_business_id', 'wc_facebook_pixel_id', 'wc_facebook_commerce_merchant_settings_id', 'wc_facebook_has_connected_fbe_2', 'wc_facebook_enable_product_sync', 'wc_facebook_is_onboarding_complete' ) as $k ) {
		$v   = get_option( $k );
		$l[] = $k . ' = ' . ( is_scalar( $v ) ? ( '' === (string) $v ? 'VACÍO' : (string) $v ) : wp_json_encode( $v ) );
	}
	$page = get_option( 'wc_facebook_page_id' );
	$l[]  = 'wc_facebook_page_id = ' . ( $page ? $page : 'VACÍO' );
	$l[]  = 'woocommerce_coming_soon = ' . get_option( 'woocommerce_coming_soon' ) . ' · store_pages_only = ' . get_option( 'woocommerce_store_pages_only' );
	$l[]  = 'woocommerce_manage_stock = ' . get_option( 'woocommerce_manage_stock' );

	foreach ( wc_get_products( array( 'limit' => 10, 'status' => array( 'publish', 'draft', 'pending', 'private' ), 'orderby' => 'date', 'order' => 'DESC' ) ) as $p ) {
		$l[] = sprintf(
			'Producto #%d «%s» · estado %s · tipo %s · precio "%s" · imagen %s · maneja stock %s · stock %s (%s) · SKU "%s" · categorías %s',
			$p->get_id(), $p->get_name(), $p->get_status(), $p->get_type(), $p->get_price(),
			$p->get_image_id() ? 'sí' : 'NO', $p->managing_stock() ? 'sí' : 'no', var_export( $p->get_stock_quantity(), true ), $p->get_stock_status(),
			$p->get_sku(), implode( ', ', wp_list_pluck( get_the_terms( $p->get_id(), 'product_cat' ) ?: array(), 'slug' ) )
		);
		foreach ( get_post_meta( $p->get_id() ) as $k => $v ) {
			if ( false !== stripos( $k, 'fb' ) || false !== stripos( $k, 'facebook' ) ) {
				$l[] = '    ' . $k . ' = ' . substr( (string) $v[0], 0, 120 );
			}
		}
	}
	$dir = WP_CONTENT_DIR . '/uploads/navit';
	wp_mkdir_p( $dir );
	file_put_contents( $dir . '/diag-meta-v2.txt', implode( "\n", $l ) . "\n" );
	update_option( 'navit_diag_meta_v2_done', gmdate( 'c' ) );
	delete_option( 'navit_diag_meta_v2_lock' );
}
