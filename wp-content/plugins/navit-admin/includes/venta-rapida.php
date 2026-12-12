<?php
/**
 * Navit Admin → Venta rápida (mostrador): cliente "Público en general" preseleccionado, cobro en efectivo.
 */
defined( 'ABSPATH' ) || exit;

add_action( 'admin_menu', function () {
	add_submenu_page( 'navit-utilidades', 'Venta rápida', 'Venta rápida', 'navit_vender', 'navit-venta-rapida', 'navit_vr_pagina', 0 );
}, 20 );

add_action( 'admin_enqueue_scripts', function ( $hook ) {
	if ( false === strpos( $hook, 'navit-venta-rapida' ) ) {
		return;
	}
	wp_enqueue_script( 'selectWoo' );
	wp_enqueue_style( 'woocommerce_admin_styles' );
} );

// Cobra en admin_init y redirige, para que recargar la página no cobre dos veces.
add_action( 'admin_init', function () {
	if ( ! isset( $_GET['page'], $_POST['navit_vr'] ) || 'navit-venta-rapida' !== $_GET['page'] || ! current_user_can( 'navit_vender' ) ) {
		return;
	}
	$r   = navit_vr_procesar();
	$url = admin_url( 'admin.php?page=navit-venta-rapida' );
	$url = is_wp_error( $r ) ? add_query_arg( 'error', rawurlencode( $r->get_error_message() ), $url ) : add_query_arg( 'hecho', $r->get_id(), $url );
	wp_safe_redirect( $url );
	exit;
} );

// Nota de venta imprimible (no es comprobante fiscal).
function navit_vr_url_nota( $order ) {
	return wp_nonce_url( admin_url( 'admin-post.php?action=navit_nota&pedido=' . $order->get_id() ), 'navit_nota_' . $order->get_id() );
}
add_action( 'admin_post_navit_nota', function () {
	$id = isset( $_GET['pedido'] ) ? absint( $_GET['pedido'] ) : 0;
	check_admin_referer( 'navit_nota_' . $id );
	$o = wc_get_order( $id );
	if ( ! $o || ! current_user_can( 'navit_vender' ) ) {
		wp_die( 'Pedido no encontrado.' );
	}
	$rec = (float) $o->get_meta( '_navit_recibido' );
	$dir = get_option( 'woocommerce_store_address' ) . ', ' . get_option( 'woocommerce_store_city' ) . ', Yuc. C.P. ' . get_option( 'woocommerce_store_postcode' );
	?><!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Nota de venta #<?php echo esc_html( $o->get_order_number() ); ?></title>
	<style>body{font-family:-apple-system,Segoe UI,Roboto,sans-serif;color:#0E1D4F;max-width:340px;margin:16px auto;padding:0 12px;font-size:14px}h1{font-size:20px;margin:0;text-align:center}.c{text-align:center}.s{font-size:12px;color:#555}table{width:100%;border-collapse:collapse;margin:12px 0}td{padding:4px 0;vertical-align:top}td.n{text-align:right;white-space:nowrap}tr.t td{border-top:2px solid #0E1D4F;font-weight:700;font-size:16px;padding-top:8px}hr{border:0;border-top:1px dashed #999}.b{text-align:center;margin:16px 0}button{background:#0E1D4F;color:#fff;border:0;border-radius:6px;padding:10px 24px;font-size:16px}.n{display:flex;flex-direction:column;gap:8px}.n a{display:block;padding:10px;border:2px solid #0E1D4F;border-radius:6px;color:#0E1D4F;text-decoration:none;font-weight:700}@media print{.b{display:none}body{margin:0}}</style></head><body>
	<h1>Navit Jewelry &amp; Gifts</h1>
	<p class="c s"><?php echo esc_html( $dir ); ?></p>
	<hr>
	<p><strong>Nota de venta #<?php echo esc_html( $o->get_order_number() ); ?></strong><br>
	<?php echo esc_html( $o->get_date_created()->date_i18n( 'd/m/Y H:i' ) ); ?><br>
	Cliente: <?php echo esc_html( trim( $o->get_billing_first_name() . ' ' . $o->get_billing_last_name() ) ?: 'Público en general' ); ?></p>
	<table>
	<?php foreach ( $o->get_items() as $it ) : ?>
		<tr><td><?php echo esc_html( $it->get_quantity() . ' × ' . $it->get_name() ); ?></td><td class="n"><?php echo wp_kses_post( wc_price( $it->get_total() ) ); ?></td></tr>
	<?php endforeach; ?>
		<tr class="t"><td>Total</td><td class="n"><?php echo wp_kses_post( wc_price( $o->get_total() ) ); ?></td></tr>
	<?php if ( $rec > 0 ) : ?>
		<tr><td>Efectivo recibido</td><td class="n"><?php echo wp_kses_post( wc_price( $rec ) ); ?></td></tr>
		<tr><td>Cambio</td><td class="n"><?php echo wp_kses_post( wc_price( max( 0, $rec - $o->get_total() ) ) ); ?></td></tr>
	<?php endif; ?>
	</table>
	<p class="s">Forma de pago: <?php echo esc_html( $o->get_payment_method_title() ?: 'Efectivo' ); ?></p>
	<hr>
	<p class="c s">Este documento no es un comprobante fiscal.<br>¡Gracias por tu compra!</p>
	<div class="b"><button onclick="window.print()">🧾 Imprimir</button></div>
	<div class="b n"><a href="<?php echo esc_url( admin_url( 'admin.php?page=navit-venta-rapida' ) ); ?>">Nueva venta rápida</a><a href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>">Seguir vendiendo en la tienda</a></div>
	</body></html><?php
	exit;
} );

function navit_vr_publico_id() {
	return (int) get_option( 'navit_cliente_publico_general' );
}

/** Procesa el cobro. Devuelve WC_Order o WP_Error. */
function navit_vr_procesar() {
	check_admin_referer( 'navit_vr_cobrar' );
	$cliente = isset( $_POST['cliente'] ) ? absint( $_POST['cliente'] ) : navit_vr_publico_id();
	$ids     = isset( $_POST['prod'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['prod'] ) ) : array();
	$cants   = isset( $_POST['cant'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['cant'] ) ) : array();
	$recibido = isset( $_POST['recibido'] ) ? (float) wc_format_decimal( wp_unslash( $_POST['recibido'] ) ) : 0;

	$lineas = array();
	foreach ( $ids as $i => $pid ) {
		$q = isset( $cants[ $i ] ) ? $cants[ $i ] : 0;
		if ( $pid && $q > 0 ) {
			$lineas[ $pid ] = ( isset( $lineas[ $pid ] ) ? $lineas[ $pid ] : 0 ) + $q;
		}
	}
	if ( ! $lineas ) {
		return new WP_Error( 'vacio', 'Agrega al menos un artículo.' );
	}
	foreach ( $lineas as $pid => $q ) {
		$p = wc_get_product( $pid );
		if ( ! $p ) {
			return new WP_Error( 'prod', 'Un artículo ya no existe.' );
		}
		if ( $p->managing_stock() && ! $p->backorders_allowed() && $p->get_stock_quantity() < $q ) {
			return new WP_Error( 'stock', sprintf( 'Solo hay %d de "%s".', (int) $p->get_stock_quantity(), $p->get_name() ) );
		}
	}

	$suma = 0;
	foreach ( $lineas as $pid => $q ) {
		$suma += (float) wc_get_product( $pid )->get_price() * $q;
	}
	if ( $recibido > 0 && $recibido + 0.001 < $suma ) {
		return new WP_Error( 'efectivo', 'El efectivo recibido es menor que el total.' );
	}

	$order = wc_create_order( array( 'customer_id' => $cliente, 'created_via' => 'navit-venta-rapida' ) );
	if ( is_wp_error( $order ) ) {
		return $order;
	}
	foreach ( $lineas as $pid => $q ) {
		$p       = wc_get_product( $pid );
		$item_id = $order->add_product( $p, $q );
		if ( $item_id ) {
			wc_add_order_item_meta( $item_id, NAVIT_ADMIN_COSTO_META, (float) $p->get_meta( NAVIT_ADMIN_COSTO_META ), true );
		}
	}
	if ( $cliente ) {
		$c = new WC_Customer( $cliente );
		$order->set_billing_first_name( $c->get_billing_first_name() ?: $c->get_first_name() );
		$order->set_billing_last_name( $c->get_billing_last_name() ?: $c->get_last_name() );
		$order->set_billing_email( $c->get_billing_email() ?: $c->get_email() );
		$order->set_billing_phone( $c->get_billing_phone() );
		$order->set_billing_country( 'MX' );
	}
	$order->set_payment_method( 'cod' );
	$order->set_payment_method_title( 'Efectivo (mostrador)' );
	$order->calculate_totals( false );
	$order->set_date_paid( time() );
	$order->update_meta_data( '_navit_venta_rapida', 'yes' );
	$total = (float) $order->get_total();
	if ( $recibido > 0 ) {
		$order->update_meta_data( '_navit_recibido', $recibido );
	}
	$order->save();
	$nota = 'Venta rápida en mostrador, pagada en efectivo.';
	if ( $recibido > 0 ) {
		$nota .= sprintf( ' Recibido: %s. Cambio: %s.', html_entity_decode( wp_strip_all_tags( wc_price( $recibido ) ) ), html_entity_decode( wp_strip_all_tags( wc_price( max( 0, $recibido - $total ) ) ) ) );
	}
	if ( $recibido <= 0 ) {
		$order->update_meta_data( '_navit_recibido', $total );
		$order->save();
	}
	$order->update_status( 'completed', $nota ); // WooCommerce descuenta existencias al completar.
	return $order;
}

function navit_vr_pagina() {
	if ( ! current_user_can( 'navit_vender' ) ) {
		wp_die( 'Sin permiso.' );
	}
	$resultado = null;
	if ( isset( $_GET['hecho'] ) ) {
		$resultado = wc_get_order( absint( $_GET['hecho'] ) );
	} elseif ( isset( $_GET['error'] ) ) {
		$resultado = new WP_Error( 'e', sanitize_text_field( wp_unslash( $_GET['error'] ) ) );
	}

	$pg        = navit_vr_publico_id();
	$clientes  = get_users( array( 'role__in' => array( 'customer' ), 'number' => 300, 'orderby' => 'display_name', 'exclude' => array( $pg ) ) );
	$productos = wc_get_products( array( 'limit' => -1, 'status' => 'publish', 'type' => array( 'simple', 'variation' ), 'orderby' => 'title', 'order' => 'ASC' ) );
	$opts      = '<option value="">Elige un artículo…</option>';
	foreach ( $productos as $p ) {
		if ( '' === $p->get_price() ) {
			continue;
		}
		$st   = $p->managing_stock() ? (int) $p->get_stock_quantity() : null;
		$agot = null !== $st && $st <= 0 && ! $p->backorders_allowed();
		$opts .= sprintf(
			'<option value="%d" data-precio="%s"%s>%s%s — %s%s</option>',
			$p->get_id(),
			esc_attr( $p->get_price() ),
			$agot ? ' disabled' : '',
			esc_html( $p->get_name() ),
			$p->get_sku() ? ' (' . esc_html( $p->get_sku() ) . ')' : '',
			esc_html( html_entity_decode( wp_strip_all_tags( wc_price( $p->get_price() ) ) ) ),
			null === $st ? '' : ( $agot ? ' · agotado' : ' · quedan ' . $st )
		);
	}
	?>
	<style>
		.nvr{max-width:760px}
		.nvr .card{max-width:none;padding:16px 20px;margin-top:12px}
		.nvr label.t{display:block;font-weight:600;margin-bottom:6px;color:#0E1D4F}
		.nvr .fila{display:flex;gap:8px;align-items:center;margin-bottom:8px}
		.nvr .fila .select2-container,.nvr .fila select{flex:1;min-width:0}
		.nvr .fila input{width:70px}
		.nvr .total{font-size:28px;font-weight:700;color:#0E1D4F}
		.nvr .cambio{font-size:18px;margin-left:12px}
		.nvr .cobrar{background:#0E1D4F!important;border-color:#0E1D4F!important;font-size:18px!important;padding:6px 28px!important;height:auto!important}
		.nvr .pg{display:inline-block;background:#F5C542;color:#0E1D4F;border-radius:12px;padding:2px 10px;font-weight:600;font-size:12px;margin-left:6px}
		.nvr table td,.nvr table th{padding:6px 8px}
		.nvr-cerrada{background:#fff;border:3px solid #0E1D4F;border-radius:12px;padding:18px 22px;margin:14px 0}
		.nvr-cerrada h2{margin:0 0 12px;color:#0E1D4F}
		.nvr-cifras{display:flex;gap:12px;flex-wrap:wrap}
		.nvr-cifras div{flex:1;min-width:150px;background:#F5F7FB;border-radius:10px;padding:12px 14px}
		.nvr-cifras span{display:block;color:#555}
		.nvr-cifras b{font-size:28px;color:#0E1D4F}
		.nvr-cifras .cambio{background:#F5C542}
		.nvr-acc{display:flex;gap:10px;flex-wrap:wrap;margin:16px 0 0}
	</style>
	<div class="wrap nvr">
		<h1>Venta rápida</h1>
		<?php if ( is_wp_error( $resultado ) ) : ?>
			<div class="notice notice-error"><p><?php echo esc_html( $resultado->get_error_message() ); ?></p></div>
		<?php elseif ( $resultado instanceof WC_Order ) :
			$rec = (float) $resultado->get_meta( '_navit_recibido' );
			$tot = (float) $resultado->get_total(); ?>
			<div class="nvr-cerrada">
				<h2>✓ Venta cerrada · Pedido #<?php echo esc_html( $resultado->get_order_number() ); ?></h2>
				<div class="nvr-cifras">
					<div><span>Total</span><b><?php echo wp_kses_post( wc_price( $tot ) ); ?></b></div>
					<div><span>Recibido</span><b><?php echo wp_kses_post( wc_price( $rec > 0 ? $rec : $tot ) ); ?></b></div>
					<div class="cambio"><span>Cambio</span><b><?php echo wp_kses_post( wc_price( max( 0, ( $rec > 0 ? $rec : $tot ) - $tot ) ) ); ?></b></div>
				</div>
				<p class="nvr-acc">
					<a class="button button-primary button-hero" href="<?php echo esc_url( navit_vr_url_nota( $resultado ) ); ?>">🧾 Imprimir nota de venta</a>
					<a class="button button-hero" href="<?php echo esc_url( admin_url( 'admin.php?page=navit-venta-rapida' ) ); ?>">Nueva venta</a>
					<a class="button button-hero" href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>">Ir a la tienda</a>
				</p>
			</div>
		<?php endif; ?>

		<form method="post" id="nvr-form">
			<?php wp_nonce_field( 'navit_vr_cobrar' ); ?>
			<input type="hidden" name="navit_vr" value="1">
			<div class="card">
				<label class="t" for="nvr-cliente">Cliente</label>
				<select name="cliente" id="nvr-cliente" style="width:100%">
					<?php if ( $pg ) : ?><option value="<?php echo esc_attr( $pg ); ?>" selected>Público en general</option><?php endif; ?>
					<?php foreach ( $clientes as $u ) : ?>
						<option value="<?php echo esc_attr( $u->ID ); ?>"><?php echo esc_html( $u->display_name . ' (' . $u->user_email . ')' ); ?></option>
					<?php endforeach; ?>
				</select>
				<p class="description">Viene seleccionado <span class="pg">Público en general</span>. Cámbialo solo si el cliente quiere quedar registrado.</p>
			</div>
			<div class="card">
				<label class="t">Artículos</label>
				<div id="nvr-filas">
					<div class="fila"><select name="prod[]" class="nvr-prod"><?php echo $opts; // phpcs:ignore -- escapado arriba. ?></select><input type="number" name="cant[]" min="1" value="1" class="nvr-cant"><button type="button" class="button nvr-quitar" title="Quitar">✕</button></div>
				</div>
				<button type="button" class="button" id="nvr-agregar">+ Agregar otro artículo</button>
			</div>
			<div class="card">
				<label class="t">Pago</label>
				<p style="margin:0 0 10px">Forma de pago: <strong>Efectivo</strong></p>
				<p style="margin:0 0 10px"><label>Recibido (opcional, para calcular el cambio): <input type="number" step="0.01" min="0" name="recibido" id="nvr-recibido" style="width:120px"></label>
				<span class="nvr-bill"><?php foreach ( array( 'exacto' => 'Exacto', '50' => '$50', '100' => '$100', '200' => '$200', '500' => '$500', '1000' => '$1,000' ) as $k => $t ) : ?><button type="button" class="button" data-b="<?php echo esc_attr( $k ); ?>"><?php echo esc_html( $t ); ?></button> <?php endforeach; ?></span></p>
				<p style="margin:0 0 14px"><span class="total" id="nvr-total">$0.00</span><span class="cambio" id="nvr-cambio"></span></p>
				<button type="submit" class="button button-primary cobrar">Cobrar venta</button>
			</div>
		</form>

		<?php
		$hoy = wc_get_orders( array( 'limit' => 200, 'date_created' => '>=' . strtotime( 'today', current_time( 'timestamp' ) ) - (int) ( get_option( 'gmt_offset' ) * HOUR_IN_SECONDS ), 'status' => array( 'completed', 'processing', 'refunded', 'cancelled' ) ) );
		$hoy = array_filter( $hoy, function ( $o ) { return 'navit-venta-rapida' === $o->get_created_via(); } );
		if ( $hoy ) :
			$suma = 0; ?>
			<div class="card">
				<label class="t">Ventas rápidas de hoy</label>
				<table class="widefat striped"><thead><tr><th>Pedido</th><th>Hora</th><th>Cliente</th><th>Artículos</th><th style="text-align:right">Total</th></tr></thead><tbody>
				<?php foreach ( $hoy as $o ) :
					if ( 'completed' === $o->get_status() ) { $suma += (float) $o->get_total() - (float) $o->get_total_refunded(); }
					$arts = array(); foreach ( $o->get_items() as $it ) { $arts[] = $it->get_quantity() . ' × ' . $it->get_name(); } ?>
					<tr><td><a href="<?php echo esc_url( $o->get_edit_order_url() ); ?>">#<?php echo esc_html( $o->get_order_number() ); ?></a><?php echo 'completed' !== $o->get_status() ? ' <em>(' . esc_html( wc_get_order_status_name( $o->get_status() ) ) . ')</em>' : ''; ?></td>
					<td><?php echo esc_html( $o->get_date_created()->date_i18n( 'H:i' ) ); ?></td>
					<td><?php echo esc_html( trim( $o->get_billing_first_name() . ' ' . $o->get_billing_last_name() ) ); ?></td>
					<td><?php echo esc_html( implode( ', ', $arts ) ); ?></td>
					<td style="text-align:right"><?php echo wp_kses_post( wc_price( $o->get_total() ) ); ?> <a href="<?php echo esc_url( navit_vr_url_nota( $o ) ); ?>" title="Nota de venta">🧾</a></td></tr>
				<?php endforeach; ?>
				</tbody><tfoot><tr><th colspan="4">Efectivo cobrado hoy</th><th style="text-align:right"><?php echo wp_kses_post( wc_price( $suma ) ); ?></th></tr></tfoot></table>
			</div>
		<?php endif; ?>
	</div>
	<script>
	jQuery(function($){
		var plantilla = $('#nvr-filas .fila').first().clone();
		function sw(el){ if($.fn.selectWoo){ $(el).selectWoo({width:'100%'}); } }
		sw('#nvr-cliente'); sw('#nvr-filas .nvr-prod');
		function fmt(n){ return '$' + n.toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ','); }
		function calc(){
			var t = 0;
			$('#nvr-filas .fila').each(function(){
				var p = parseFloat($(this).find('.nvr-prod option:selected').data('precio')) || 0;
				var q = parseInt($(this).find('.nvr-cant').val(), 10) || 0;
				t += p * q;
			});
			$('#nvr-total').text(fmt(t));
			var r = parseFloat($('#nvr-recibido').val()) || 0;
			$('#nvr-cambio').text(r > 0 ? (r >= t ? 'Cambio: ' + fmt(r - t) : 'Faltan ' + fmt(t - r)) : '');
		}
		$('#nvr-agregar').on('click', function(){ var f = plantilla.clone(); $('#nvr-filas').append(f); sw(f.find('.nvr-prod')); calc(); });
		$('#nvr-filas').on('change input', 'select, input', calc);
		$('#nvr-recibido').on('input', calc);
		$('.nvr-bill').on('click', 'button', function(){ var b = $(this).data('b'); var t = 0; $('#nvr-filas .fila').each(function(){ t += (parseFloat($(this).find('.nvr-prod option:selected').data('precio')) || 0) * (parseInt($(this).find('.nvr-cant').val(), 10) || 0); }); $('#nvr-recibido').val(b === 'exacto' ? t.toFixed(2) : b); calc(); });
		$('#nvr-filas').on('click', '.nvr-quitar', function(){ if ($('#nvr-filas .fila').length > 1) { $(this).closest('.fila').remove(); calc(); } });
		$('#nvr-form').on('submit', function(){ $(this).find('.cobrar').prop('disabled', true).text('Cobrando…'); });
		calc();
	});
	</script>
	<?php
}
