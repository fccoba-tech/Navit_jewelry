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
require_once __DIR__ . '/includes/linkbio.php';
require_once __DIR__ . '/includes/whatsapp.php';
require_once __DIR__ . '/includes/venta-rapida.php';
require_once __DIR__ . '/includes/dashboard.php';
require_once __DIR__ . '/includes/compras.php';
require_once __DIR__ . '/includes/corte-caja.php';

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

/* ------------------------------------------------------------------
 * Guarda el costo en cada artículo vendido, para que la utilidad de
 * esa venta no cambie si después se modifica el costo del producto.
 * ------------------------------------------------------------------ */

add_action( 'woocommerce_checkout_create_order_line_item', 'navit_admin_costo_en_venta', 10, 4 );
function navit_admin_costo_en_venta( $item, $cart_item_key, $values, $order ) {
	$prod = $item->get_product();
	if ( $prod ) {
		$item->add_meta_data( NAVIT_ADMIN_COSTO_META, (float) $prod->get_meta( NAVIT_ADMIN_COSTO_META ), true );
	}
}

/**
 * Utilidad ganada por producto según pedidos pagados (en proceso o completados),
 * descontando reembolsos. Devuelve [ id => [ vendidos, ventas, costo, util ] ].
 */
function navit_admin_ventas_por_producto() {
	$res     = array();
	$pedidos = wc_get_orders( array(
		'limit'  => -1,
		'status' => wc_get_is_paid_statuses(),
		'type'   => 'shop_order',
	) );

	foreach ( $pedidos as $order ) {
		foreach ( $order->get_items() as $item_id => $item ) {
			$pid = $item->get_variation_id() ?: $item->get_product_id();
			if ( ! $pid ) {
				continue;
			}
			$qty   = (int) $item->get_quantity() + (int) $order->get_qty_refunded_for_item( $item_id ); // reembolsado viene negativo.
			$venta = (float) $item->get_total() - (float) $order->get_total_refunded_for_item( $item_id );
			if ( $qty <= 0 && $venta <= 0 ) {
				continue;
			}
			$c_unit = $item->get_meta( NAVIT_ADMIN_COSTO_META, true );
			if ( '' === $c_unit || null === $c_unit ) {
				$prod   = wc_get_product( $pid );
				$c_unit = $prod ? (float) $prod->get_meta( NAVIT_ADMIN_COSTO_META ) : 0;
			}
			$costo = (float) $c_unit * max( 0, $qty );

			if ( ! isset( $res[ $pid ] ) ) {
				$res[ $pid ] = array( 'vendidos' => 0, 'ventas' => 0, 'costo' => 0, 'util' => 0 );
			}
			$res[ $pid ]['vendidos'] += max( 0, $qty );
			$res[ $pid ]['ventas']   += $venta;
			$res[ $pid ]['costo']    += $costo;
			$res[ $pid ]['util']     += $venta - $costo;
		}
	}
	return $res;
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
	$ventas = navit_admin_ventas_por_producto();

	$tot_costo_inv = 0;
	$tot_vendidos  = 0;
	$tot_ventas    = 0;
	$tot_costo_vta = 0;
	$tot_util      = 0;
	$filas         = array();

	foreach ( $productos as $p ) {
		$precio = (float) $p->get_price();
		$costo  = (float) $p->get_meta( NAVIT_ADMIN_COSTO_META );
		$stock  = $p->managing_stock() ? (int) $p->get_stock_quantity() : null;
		$util   = $precio - $costo;
		$margen = $precio > 0 ? ( $util / $precio ) * 100 : 0;

		$v        = isset( $ventas[ $p->get_id() ] ) ? $ventas[ $p->get_id() ] : array( 'vendidos' => 0, 'ventas' => 0, 'costo' => 0, 'util' => 0 );
		$vendidos = $v['vendidos'];
		$ganada   = $v['util'];

		if ( null !== $stock && $stock > 0 ) {
			$tot_costo_inv += $costo * $stock;
		}
		$tot_vendidos  += $vendidos;
		$tot_ventas    += $v['ventas'];
		$tot_costo_vta += $v['costo'];
		$tot_util      += $ganada;

		$filas[] = compact( 'p', 'precio', 'costo', 'stock', 'util', 'margen', 'vendidos', 'ganada' );
	}

	usort( $filas, function ( $a, $b ) {
		return array( $b['ganada'], $b['margen'] ) <=> array( $a['ganada'], $a['margen'] );
	} );
	?>
	<style>
		.navit-util td.num, .navit-util th.num { text-align: right; white-space: nowrap; }
		.navit-util td.ganada { font-weight: 600; color: #0E1D4F; }
		.navit-util tfoot th { font-weight: 700; background: #F5C542; color: #0E1D4F; border-top: 2px solid #0E1D4F; }
	</style>
	<div class="wrap">
		<h1>Utilidades por producto</h1>
		<p>
			<strong>Ventas:</strong> <?php echo wp_kses_post( wc_price( $tot_ventas ) ); ?> &nbsp;|&nbsp;
			<strong>Costo de lo vendido:</strong> <?php echo wp_kses_post( wc_price( $tot_costo_vta ) ); ?> &nbsp;|&nbsp;
			<strong>Utilidad ganada:</strong> <?php echo wp_kses_post( wc_price( $tot_util ) ); ?> &nbsp;|&nbsp;
			<?php
			// Mermas y faltantes registrados en Navit → Inventario (a costo).
			$tot_merma = 0;
			if ( function_exists( 'navit_inv_movimientos' ) ) {
				foreach ( navit_inv_movimientos() as $navit_m ) {
					if ( isset( $navit_m['cambio'] ) && (int) $navit_m['cambio'] < 0 ) {
						$tot_merma += - (int) $navit_m['cambio'] * (float) ( isset( $navit_m['costo'] ) ? $navit_m['costo'] : 0 );
					}
				}
			}
			if ( $tot_merma > 0 ) :
				?>
			<strong>Mermas y faltantes:</strong> <span style="color:#b32d2e">−<?php echo wp_kses_post( wc_price( $tot_merma ) ); ?></span> &nbsp;|&nbsp;
			<strong>Utilidad neta:</strong> <?php echo wp_kses_post( wc_price( $tot_util - $tot_merma ) ); ?> &nbsp;|&nbsp;
			<?php endif; ?>
			<strong>Inventario a costo:</strong> <?php echo wp_kses_post( wc_price( $tot_costo_inv ) ); ?>
		</p>
		<table class="widefat striped navit-util">
			<thead>
				<tr>
					<th>Producto</th><th>SKU</th><th class="num">Precio</th><th class="num">Costo</th>
					<th class="num">Utilidad por pieza</th><th class="num">Margen</th><th class="num">Existencias</th>
					<th class="num">Vendidos</th><th class="num">Utilidad ganada</th>
				</tr>
			</thead>
			<tbody>
			<?php if ( empty( $filas ) ) : ?>
				<tr><td colspan="9">Aún no hay productos.</td></tr>
			<?php endif; ?>
			<?php foreach ( $filas as $f ) : ?>
				<tr>
					<td><a href="<?php echo esc_url( get_edit_post_link( $f['p']->get_parent_id() ?: $f['p']->get_id() ) ); ?>"><?php echo esc_html( $f['p']->get_name() ); ?></a></td>
					<td><?php echo esc_html( $f['p']->get_sku() ); ?></td>
					<td class="num"><?php echo wp_kses_post( wc_price( $f['precio'] ) ); ?></td>
					<td class="num"><?php echo $f['costo'] > 0 ? wp_kses_post( wc_price( $f['costo'] ) ) : '<em>sin costo</em>'; ?></td>
					<td class="num"><?php echo wp_kses_post( wc_price( $f['util'] ) ); ?></td>
					<td class="num"><?php echo esc_html( number_format_i18n( $f['margen'], 1 ) ); ?>%</td>
					<td class="num"><?php echo null === $f['stock'] ? '—' : esc_html( $f['stock'] ); ?></td>
					<td class="num"><?php echo esc_html( $f['vendidos'] ); ?></td>
					<td class="num ganada"><?php echo wp_kses_post( wc_price( $f['ganada'] ) ); ?></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
			<?php if ( ! empty( $filas ) ) : ?>
			<tfoot>
				<tr>
					<th colspan="7">Total</th>
					<th class="num"><?php echo esc_html( $tot_vendidos ); ?></th>
					<th class="num"><?php echo wp_kses_post( wc_price( $tot_util ) ); ?></th>
				</tr>
			</tfoot>
			<?php endif; ?>
		</table>
		<p class="description">La utilidad ganada solo cuenta artículos vendidos en pedidos pagados (en proceso o completados): importe cobrado − costo. Se descuentan los reembolsos.</p>
	</div>
	<?php
}
