<?php
/**
 * Plugin Name: Navit Admin
 * Description: Panel administrativo de Navit Jewelry & Gifts: costos por producto, utilidades, inventario y publicación en redes.
 * Version:     0.2.0
 * Author:      Navit Jewelry & Gifts
 * Text Domain: navit-admin
 * Requires Plugins: woocommerce
 */

defined( 'ABSPATH' ) || exit;

define( 'NAVIT_ADMIN_COSTO_META', '_navit_costo' );

require_once __DIR__ . '/includes/redes.php';

/* ------------------------------------------------------------------
 * Campo "Costo" en productos simples y variaciones
 * ------------------------------------------------------------------ */

add_action( 'woocommerce_product_options_pricing', 'navit_admin_campo_costo' );
function navit_admin_campo_costo() {
	woocommerce_wp_text_input( array(
		'id'          => NAVIT_ADMIN_COSTO_META,
		'label'       => sprintf( 'Costo (%s)', get_woocommerce_currency_symbol() ),
		'data_type'   => 'price',
		'desc_tip'    => true,
		'description' => 'Lo que te costó el artículo. Se usa para calcular la utilidad.',
	) );
}

add_action( 'woocommerce_admin_process_product_object', 'navit_admin_guardar_costo' );
function navit_admin_guardar_costo( $product ) {
	if ( isset( $_POST[ NAVIT_ADMIN_COSTO_META ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification -- WooCommerce verifica el nonce.
		$costo = wc_format_decimal( wp_unslash( $_POST[ NAVIT_ADMIN_COSTO_META ] ) ); // phpcs:ignore
		$product->update_meta_data( NAVIT_ADMIN_COSTO_META, $costo );
	}
}

add_action( 'woocommerce_variation_options_pricing', 'navit_admin_campo_costo_variacion', 10, 3 );
function navit_admin_campo_costo_variacion( $loop, $variation_data, $variation ) {
	woocommerce_wp_text_input( array(
		'id'            => NAVIT_ADMIN_COSTO_META . '[' . $loop . ']',
		'label'         => sprintf( 'Costo (%s)', get_woocommerce_currency_symbol() ),
		'data_type'     => 'price',
		'value'         => get_post_meta( $variation->ID, NAVIT_ADMIN_COSTO_META, true ),
		'wrapper_class' => 'form-row form-row-first',
	) );
}

add_action( 'woocommerce_save_product_variation', 'navit_admin_guardar_costo_variacion', 10, 2 );
function navit_admin_guardar_costo_variacion( $variation_id, $i ) {
	if ( isset( $_POST[ NAVIT_ADMIN_COSTO_META ][ $i ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		$costo = wc_format_decimal( wp_unslash( $_POST[ NAVIT_ADMIN_COSTO_META ][ $i ] ) ); // phpcs:ignore
		update_post_meta( $variation_id, NAVIT_ADMIN_COSTO_META, $costo );
	}
}

/* ------------------------------------------------------------------
 * Menú "Navit" → Utilidades
 * ------------------------------------------------------------------ */

add_action( 'admin_menu', 'navit_admin_menu' );
function navit_admin_menu() {
	add_menu_page(
		'Navit',
		'Navit',
		'manage_woocommerce',
		'navit-utilidades',
		'navit_admin_pagina_utilidades',
		'dashicons-store',
		56
	);
	add_submenu_page( 'navit-utilidades', 'Utilidades', 'Utilidades', 'manage_woocommerce', 'navit-utilidades', 'navit_admin_pagina_utilidades' );
}

function navit_admin_pagina_utilidades() {
	if ( ! current_user_can( 'manage_woocommerce' ) || ! function_exists( 'wc_get_products' ) ) {
		wp_die( 'No tienes permiso para ver esta página o WooCommerce no está activo.' );
	}

	$productos = wc_get_products( array(
		'limit'  => -1,
		'status' => array( 'publish', 'private', 'draft' ),
		'type'   => array( 'simple', 'variation' ),
	) );

	$tot_costo_inv = 0;
	$tot_venta_inv = 0;
	$filas         = array();

	foreach ( $productos as $p ) {
		$precio = (float) $p->get_price();
		$costo  = (float) $p->get_meta( NAVIT_ADMIN_COSTO_META );
		$stock  = $p->managing_stock() ? (int) $p->get_stock_quantity() : null;
		$util   = $precio - $costo;
		$margen = $precio > 0 ? ( $util / $precio ) * 100 : 0;

		if ( null !== $stock && $stock > 0 ) {
			$tot_costo_inv += $costo * $stock;
			$tot_venta_inv += $precio * $stock;
		}

		$filas[] = compact( 'p', 'precio', 'costo', 'stock', 'util', 'margen' );
	}

	usort( $filas, function ( $a, $b ) {
		return $b['margen'] <=> $a['margen'];
	} );
	?>
	<div class="wrap">
		<h1>Utilidades por producto</h1>
		<p>
			<strong>Valor del inventario a costo:</strong> <?php echo wp_kses_post( wc_price( $tot_costo_inv ) ); ?> &nbsp;|&nbsp;
			<strong>a precio de venta:</strong> <?php echo wp_kses_post( wc_price( $tot_venta_inv ) ); ?> &nbsp;|&nbsp;
			<strong>Utilidad potencial:</strong> <?php echo wp_kses_post( wc_price( $tot_venta_inv - $tot_costo_inv ) ); ?>
		</p>
		<table class="widefat striped">
			<thead>
				<tr>
					<th>Producto</th><th>SKU</th><th>Precio</th><th>Costo</th>
					<th>Utilidad</th><th>Margen</th><th>Existencias</th>
				</tr>
			</thead>
			<tbody>
			<?php if ( empty( $filas ) ) : ?>
				<tr><td colspan="7">Aún no hay productos.</td></tr>
			<?php endif; ?>
			<?php foreach ( $filas as $f ) : ?>
				<tr>
					<td><a href="<?php echo esc_url( get_edit_post_link( $f['p']->get_parent_id() ?: $f['p']->get_id() ) ); ?>"><?php echo esc_html( $f['p']->get_name() ); ?></a></td>
					<td><?php echo esc_html( $f['p']->get_sku() ); ?></td>
					<td><?php echo wp_kses_post( wc_price( $f['precio'] ) ); ?></td>
					<td><?php echo $f['costo'] > 0 ? wp_kses_post( wc_price( $f['costo'] ) ) : '<em>sin costo</em>'; ?></td>
					<td><?php echo wp_kses_post( wc_price( $f['util'] ) ); ?></td>
					<td><?php echo esc_html( number_format_i18n( $f['margen'], 1 ) ); ?>%</td>
					<td><?php echo null === $f['stock'] ? '—' : esc_html( $f['stock'] ); ?></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	</div>
	<?php
}
