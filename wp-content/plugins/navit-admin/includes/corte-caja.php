<?php
/**
 * Navit Admin → Corte de caja.
 * Cuenta el efectivo cobrado por cada vendedor desde su último corte del día:
 * fondo + ventas en efectivo − devoluciones en efectivo − salidas de caja = esperado; se compara con lo contado.
 * El vendedor que cobra queda en el pedido (meta _navit_cobro_por). Vendedor: solo su propio corte.
 */
defined( 'ABSPATH' ) || exit;

define( 'NAVIT_CORTE_CPT', 'navit_corte' );
define( 'NAVIT_COBRO_META', '_navit_cobro_por' );

add_action( 'init', function () {
	register_post_type( NAVIT_CORTE_CPT, array(
		'label'     => 'Cortes de caja',
		'public'    => false,
		'show_ui'   => false,
		'rewrite'   => false,
		'query_var' => false,
		'supports'  => array( 'title' ),
	) );
} );

function navit_corte_es_equipo( $user_id = null ) {
	$user_id = $user_id ? $user_id : get_current_user_id();
	return $user_id && ( user_can( $user_id, 'manage_woocommerce' ) || user_can( $user_id, 'navit_vender' ) );
}
function navit_corte_puede_todos() {
	return current_user_can( 'manage_woocommerce' );
}

add_action( 'admin_menu', function () {
	add_submenu_page( 'navit-utilidades', 'Corte de caja', 'Corte de caja', 'navit_vender', 'navit-corte-caja', 'navit_corte_pagina', 1 );
}, 21 );

// Acceso desde la barra superior del sitio para Gerente y Vendedor (el administrador lo tiene en "Administración").
add_action( 'navit_acceso_menu', function () {
	if ( current_user_can( 'manage_options' ) || ! navit_corte_es_equipo() ) {
		return;
	}
	echo '<a class="nvh-lnk" href="' . esc_url( admin_url( 'admin.php?page=navit-corte-caja' ) ) . '">Corte de caja</a>';
}, 20 );

/* ------------------------------------------------------------------
 * Quién cobró cada pedido
 * ------------------------------------------------------------------ */

function navit_corte_marcar_cobro( $order ) {
	if ( ! $order instanceof WC_Order || $order->get_meta( NAVIT_COBRO_META ) || ! navit_corte_es_equipo() ) {
		return;
	}
	$order->update_meta_data( NAVIT_COBRO_META, get_current_user_id() );
	$order->save_meta_data();
}
// Venta rápida y checkout hechos por el equipo.
add_action( 'woocommerce_new_order', function ( $id, $order = null ) {
	navit_corte_marcar_cobro( $order instanceof WC_Order ? $order : wc_get_order( $id ) );
}, 10, 2 );
add_action( 'woocommerce_store_api_checkout_order_processed', 'navit_corte_marcar_cobro' );
// Pedido en línea que se cobra al recoger: lo cobra quien lo marca como completado.
add_action( 'woocommerce_order_status_completed', function ( $id, $order = null ) {
	navit_corte_marcar_cobro( $order instanceof WC_Order ? $order : wc_get_order( $id ) );
}, 10, 2 );

/* ------------------------------------------------------------------
 * Cálculo
 * ------------------------------------------------------------------ */

function navit_corte_inicio_dia( $ts = null ) {
	$d = new DateTimeImmutable( '@' . ( $ts ? $ts : time() ) );
	return $d->setTimezone( wp_timezone() )->setTime( 0, 0 )->getTimestamp();
}

/** Último corte del vendedor (o null). */
function navit_corte_ultimo( $user_id ) {
	$c = get_posts( array(
		'post_type'      => NAVIT_CORTE_CPT,
		'post_status'    => 'publish',
		'posts_per_page' => 1,
		'meta_query'     => array( array( 'key' => '_vendedor', 'value' => (int) $user_id ) ), // phpcs:ignore
		'meta_key'       => '_hasta', // phpcs:ignore
		'orderby'        => 'meta_value_num',
		'order'          => 'DESC',
	) );
	return $c ? $c[0] : null;
}

/** Desde cuándo cuenta el siguiente corte: el último corte de hoy o el inicio del día. */
function navit_corte_desde( $user_id ) {
	$hoy = navit_corte_inicio_dia();
	$u   = navit_corte_ultimo( $user_id );
	$h   = $u ? (int) get_post_meta( $u->ID, '_hasta', true ) : 0;
	return max( $hoy, $h );
}

function navit_corte_cobro_de( $order ) {
	return (int) $order->get_meta( NAVIT_COBRO_META );
}

/**
 * Ventas en efectivo y devoluciones del vendedor entre $desde y $hasta.
 * Vendedor 0 = pedidos sin vendedor registrado (p. ej. anteriores a esta función).
 */
function navit_corte_movimientos( $user_id, $desde, $hasta ) {
	$res     = array( 'ventas' => 0, 'num' => 0, 'pedidos' => array(), 'reembolsos' => 0, 'reemb_ids' => array() );
	$pedidos = wc_get_orders( array(
		'limit'          => -1,
		'type'           => 'shop_order',
		'status'         => array( 'completed', 'processing', 'refunded' ),
		'payment_method' => 'cod',
		'date_paid'      => $desde . '...' . $hasta,
	) );
	foreach ( $pedidos as $o ) {
		$pagado = $o->get_date_paid();
		if ( ! $pagado || $pagado->getTimestamp() <= $desde || $pagado->getTimestamp() > $hasta ) {
			continue; // El corte anterior ya incluyó hasta $desde.
		}
		if ( navit_corte_cobro_de( $o ) !== (int) $user_id ) {
			continue;
		}
		$res['ventas']   += (float) $o->get_total();
		$res['num']++;
		$res['pedidos'][] = $o->get_id();
	}
	$reemb = wc_get_orders( array(
		'limit'        => -1,
		'type'         => 'shop_order_refund',
		'date_created' => $desde . '...' . $hasta,
	) );
	foreach ( $reemb as $r ) {
		$ts = $r->get_date_created() ? $r->get_date_created()->getTimestamp() : 0;
		if ( $ts <= $desde || $ts > $hasta ) {
			continue;
		}
		$padre = wc_get_order( $r->get_parent_id() );
		if ( ! $padre || 'cod' !== $padre->get_payment_method() ) {
			continue;
		}
		$quien = (int) $r->get_refunded_by();
		if ( ! navit_corte_es_equipo( $quien ) ) {
			$quien = navit_corte_cobro_de( $padre );
		}
		if ( $quien !== (int) $user_id ) {
			continue;
		}
		$res['reembolsos'] += abs( (float) $r->get_amount() );
		$res['reemb_ids'][] = $r->get_id();
	}
	return $res;
}

function navit_corte_equipo() {
	return get_users( array( 'capability__in' => array( 'manage_woocommerce', 'navit_vender' ), 'orderby' => 'display_name', 'fields' => array( 'ID', 'display_name' ) ) );
}

function navit_corte_nombre( $user_id ) {
	if ( ! $user_id ) {
		return 'Sin vendedor registrado';
	}
	$u = get_userdata( $user_id );
	return $u ? $u->display_name : 'Usuario #' . $user_id;
}

function navit_corte_denominaciones() {
	return array( '1000', '500', '200', '100', '50', '20', '10', '5', '2', '1', '0.5' );
}

function navit_corte_url( $args = array() ) {
	return add_query_arg( $args, admin_url( 'admin.php?page=navit-corte-caja' ) );
}

/* ------------------------------------------------------------------
 * Guardar
 * ------------------------------------------------------------------ */

add_action( 'admin_init', function () {
	if ( ! isset( $_GET['page'], $_POST['navit_corte'] ) || 'navit-corte-caja' !== $_GET['page'] || ! navit_corte_es_equipo() ) { // phpcs:ignore
		return;
	}
	$r = navit_corte_guardar();
	wp_safe_redirect( is_wp_error( $r ) ? navit_corte_url( array( 'error' => rawurlencode( $r->get_error_message() ) ) ) : navit_corte_url( array( 'ver' => $r, 'nuevo' => 1 ) ) );
	exit;
} );

function navit_corte_num( $k ) {
	return isset( $_POST[ $k ] ) ? (float) wc_format_decimal( wp_unslash( $_POST[ $k ] ) ) : 0; // phpcs:ignore
}

function navit_corte_guardar() {
	check_admin_referer( 'navit_corte_guardar' );
	$vend = isset( $_POST['vendedor'] ) ? absint( $_POST['vendedor'] ) : get_current_user_id();
	if ( ! navit_corte_puede_todos() ) {
		$vend = get_current_user_id();
	}
	$desde = navit_corte_desde( $vend );
	$hasta = time();
	// Se toma el corte hasta el momento en que se abrió la pantalla, para cuadrar con lo que el vendedor vio.
	if ( isset( $_POST['hasta'] ) ) {
		$h = absint( $_POST['hasta'] );
		if ( $h > $desde && $h <= $hasta ) {
			$hasta = $h;
		}
	}
	$m       = navit_corte_movimientos( $vend, $desde, $hasta );
	$fondo   = max( 0, navit_corte_num( 'fondo' ) );
	$salidas = max( 0, navit_corte_num( 'salidas' ) );
	$den     = array();
	$sum_den = 0;
	foreach ( navit_corte_denominaciones() as $d ) {
		$n = isset( $_POST['den'][ $d ] ) ? absint( $_POST['den'][ $d ] ) : 0; // phpcs:ignore
		if ( $n ) {
			$den[ $d ] = $n;
			$sum_den  += $n * (float) $d;
		}
	}
	$contado  = isset( $_POST['contado'] ) && '' !== $_POST['contado'] ? max( 0, navit_corte_num( 'contado' ) ) : $sum_den; // phpcs:ignore
	$esperado = $fondo + $m['ventas'] - $m['reembolsos'] - $salidas;
	$dif      = round( $contado - $esperado, 2 );

	$id = wp_insert_post( array(
		'post_type'   => NAVIT_CORTE_CPT,
		'post_status' => 'publish',
		'post_title'  => 'Corte ' . navit_corte_nombre( $vend ) . ' ' . wp_date( 'd/m/Y H:i', $hasta ),
		'post_author' => get_current_user_id(),
	), true );
	if ( is_wp_error( $id ) ) {
		return $id;
	}
	$meta = array(
		'_vendedor'       => $vend,
		'_desde'          => $desde,
		'_hasta'          => $hasta,
		'_dia'            => wp_date( 'Y-m-d', $hasta ),
		'_fondo'          => $fondo,
		'_ventas'         => round( $m['ventas'], 2 ),
		'_num'            => $m['num'],
		'_pedidos'        => $m['pedidos'],
		'_reembolsos'     => round( $m['reembolsos'], 2 ),
		'_salidas'        => $salidas,
		'_salidas_nota'   => isset( $_POST['salidas_nota'] ) ? sanitize_text_field( wp_unslash( $_POST['salidas_nota'] ) ) : '',
		'_denominaciones' => $den,
		'_contado'        => $contado,
		'_esperado'       => round( $esperado, 2 ),
		'_diferencia'     => $dif,
		'_notas'          => isset( $_POST['notas'] ) ? sanitize_textarea_field( wp_unslash( $_POST['notas'] ) ) : '',
	);
	foreach ( $meta as $k => $v ) {
		update_post_meta( $id, $k, $v );
	}
	update_user_meta( $vend, 'navit_ultimo_fondo', $fondo );
	return $id;
}

/* ------------------------------------------------------------------
 * Pantalla
 * ------------------------------------------------------------------ */

function navit_corte_pagina() {
	if ( ! navit_corte_es_equipo() ) {
		wp_die( 'Sin permiso.' );
	}
	// phpcs:disable WordPress.Security.NonceVerification.Recommended
	$todos = navit_corte_puede_todos();
	$ver   = isset( $_GET['ver'] ) ? absint( $_GET['ver'] ) : 0;
	$error = isset( $_GET['error'] ) ? sanitize_text_field( wp_unslash( $_GET['error'] ) ) : '';
	$vend  = $todos && isset( $_GET['vendedor'] ) ? absint( $_GET['vendedor'] ) : get_current_user_id();
	$dia   = isset( $_GET['dia'] ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/', wp_unslash( $_GET['dia'] ) ) ? wp_unslash( $_GET['dia'] ) : wp_date( 'Y-m-d' );
	// phpcs:enable
	?>
	<style>
		.nvk{max-width:980px}
		.nvk .card{max-width:none;padding:16px 20px;margin-top:12px}
		.nvk label.t{display:block;font-weight:600;margin-bottom:8px;color:#0E1D4F;font-size:15px}
		.nvk .cifras{display:flex;gap:12px;flex-wrap:wrap}
		.nvk .cifras div{flex:1;min-width:140px;background:#F5F7FB;border-radius:10px;padding:10px 14px}
		.nvk .cifras span{display:block;color:#555;font-size:12px}
		.nvk .cifras b{font-size:24px;color:#0E1D4F}
		.nvk .cifras .esp{background:#0E1D4F}.nvk .cifras .esp span,.nvk .cifras .esp b{color:#fff}
		.nvk .cifras .ok{background:#e6f4ea}.nvk .cifras .falta{background:#fde8e8}.nvk .cifras .sobra{background:#F5C542}
		.nvk .den{display:grid;grid-template-columns:repeat(auto-fill,minmax(150px,1fr));gap:8px}
		.nvk .den label{display:flex;align-items:center;justify-content:space-between;gap:6px;background:#F5F7FB;border-radius:8px;padding:6px 10px;font-weight:600;color:#0E1D4F}
		.nvk .den input{width:64px}
		.nvk .campos{display:grid;grid-template-columns:1fr 1fr 2fr;gap:12px}.nvk .campos input{width:100%}
		.nvk .cerrar{background:#0E1D4F!important;border-color:#0E1D4F!important;font-size:17px!important;padding:6px 26px!important;height:auto!important}
		.nvk table td,.nvk table th{padding:6px 8px}.nvk .num{text-align:right;white-space:nowrap}
		.nvk .pend{display:flex;gap:10px;flex-wrap:wrap}.nvk .pend a{flex:1;min-width:180px;text-decoration:none;background:#F5F7FB;border:2px solid transparent;border-radius:10px;padding:10px 14px;color:#0E1D4F}
		.nvk .pend a.sel{border-color:#0E1D4F;background:#fff}.nvk .pend b{display:block;font-size:20px}
		.nvk .dif-ok{color:#1e6b34;font-weight:700}.nvk .dif-falta{color:#9b1c1c;font-weight:700}.nvk .dif-sobra{color:#8a6d00;font-weight:700}
		@media (max-width:782px){.nvk .campos{grid-template-columns:1fr}}
	</style>
	<div class="wrap nvk">
		<h1>Corte de caja</h1>
		<?php if ( $error ) : ?><div class="notice notice-error"><p><?php echo esc_html( $error ); ?></p></div><?php endif; ?>
		<?php
		if ( $ver ) {
			navit_corte_detalle( $ver );
		} else {
			navit_corte_formulario( $vend, $todos );
		}
		navit_corte_historial( $dia, $todos );
		?>
	</div>
	<?php
}

function navit_corte_formulario( $vend, $todos ) {
	$hasta = time();
	$desde = navit_corte_desde( $vend );
	$m     = navit_corte_movimientos( $vend, $desde, $hasta );
	$fondo = get_user_meta( $vend, 'navit_ultimo_fondo', true );

	if ( $todos ) :
		// Pendientes de corte por vendedor (incluye pedidos sin vendedor registrado).
		$ids = wp_list_pluck( navit_corte_equipo(), 'ID' );
		$ids[] = 0;
		?>
		<div class="card">
			<label class="t">Efectivo pendiente de corte hoy</label>
			<div class="pend">
			<?php foreach ( $ids as $uid ) :
				$mm = navit_corte_movimientos( $uid, navit_corte_desde( $uid ), $hasta );
				if ( ! $mm['num'] && ! $mm['reembolsos'] && (int) $uid !== (int) $vend ) {
					continue;
				} ?>
				<a href="<?php echo esc_url( navit_corte_url( array( 'vendedor' => $uid ) ) ); ?>" class="<?php echo (int) $uid === (int) $vend ? 'sel' : ''; ?>">
					<?php echo esc_html( navit_corte_nombre( $uid ) ); ?>
					<b><?php echo wp_kses_post( wc_price( $mm['ventas'] - $mm['reembolsos'] ) ); ?></b>
					<span><?php echo esc_html( $mm['num'] . ( 1 === $mm['num'] ? ' venta' : ' ventas' ) ); ?></span>
				</a>
			<?php endforeach; ?>
			</div>
		</div>
	<?php endif; ?>

	<form method="post" id="nvk-form">
		<?php wp_nonce_field( 'navit_corte_guardar' ); ?>
		<input type="hidden" name="navit_corte" value="1">
		<input type="hidden" name="vendedor" value="<?php echo esc_attr( $vend ); ?>">
		<input type="hidden" name="hasta" value="<?php echo esc_attr( $hasta ); ?>">
		<div class="card">
			<label class="t">Corte de <?php echo esc_html( navit_corte_nombre( $vend ) ); ?> · desde <?php echo esc_html( wp_date( 'H:i', $desde ) ); ?> hasta ahora (<?php echo esc_html( wp_date( 'H:i', $hasta ) ); ?>)</label>
			<div class="cifras">
				<div><span>Ventas en efectivo (<?php echo esc_html( $m['num'] ); ?>)</span><b><?php echo wp_kses_post( wc_price( $m['ventas'] ) ); ?></b></div>
				<div><span>Devoluciones en efectivo</span><b>−<?php echo wp_kses_post( wc_price( $m['reembolsos'] ) ); ?></b></div>
				<div class="esp"><span>Debe haber en caja</span><b id="nvk-esperado">$0.00</b></div>
				<div id="nvk-difbox"><span id="nvk-difetq">Diferencia</span><b id="nvk-dif">—</b></div>
			</div>
		</div>
		<div class="card">
			<div class="campos">
				<p style="margin:0"><label>Fondo inicial de caja<br><input type="number" step="0.01" min="0" name="fondo" id="nvk-fondo" value="<?php echo esc_attr( '' !== $fondo ? $fondo : '0' ); ?>"></label></p>
				<p style="margin:0"><label>Salidas de caja (gastos, pagos)<br><input type="number" step="0.01" min="0" name="salidas" id="nvk-salidas" value="0"></label></p>
				<p style="margin:0"><label>¿En qué se usaron las salidas?<br><input type="text" name="salidas_nota" placeholder="Ej. pago a mensajería $80"></label></p>
			</div>
		</div>
		<div class="card">
			<label class="t">Cuenta el efectivo de la caja</label>
			<div class="den">
			<?php foreach ( navit_corte_denominaciones() as $d ) : ?>
				<label><?php echo esc_html( '0.5' === $d ? '50¢' : '$' . number_format( (float) $d ) ); ?> × <input type="number" min="0" step="1" name="den[<?php echo esc_attr( $d ); ?>]" data-v="<?php echo esc_attr( $d ); ?>" class="nvk-den" placeholder="0"></label>
			<?php endforeach; ?>
			</div>
			<p style="margin:14px 0 0"><label><strong>Efectivo contado:</strong> <input type="number" step="0.01" min="0" name="contado" id="nvk-contado" style="width:140px;font-size:18px" placeholder="0.00"></label>
			<span class="description">Se llena solo con el conteo de billetes y monedas; también puedes escribirlo directo.</span></p>
			<p><label>Notas<br><textarea name="notas" rows="2" style="width:100%"></textarea></label></p>
			<button type="submit" class="button button-primary cerrar">Cerrar corte</button>
		</div>
	</form>

	<?php if ( $m['pedidos'] ) : ?>
		<div class="card">
			<label class="t">Ventas incluidas en este corte</label>
			<?php navit_corte_tabla_pedidos( $m['pedidos'] ); ?>
		</div>
	<?php endif; ?>
	<script>
	jQuery(function($){
		var ventas = <?php echo wp_json_encode( round( $m['ventas'] - $m['reembolsos'], 2 ) ); ?>, manual = false;
		function fmt(n){ return (n < 0 ? '−$' : '$') + Math.abs(n).toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ','); }
		function calc(){
			var f = parseFloat($('#nvk-fondo').val()) || 0, s = parseFloat($('#nvk-salidas').val()) || 0;
			var esp = f + ventas - s;
			$('#nvk-esperado').text(fmt(esp));
			if (!manual) {
				var c = 0, hay = false;
				$('.nvk-den').each(function(){ var n = parseInt($(this).val(), 10) || 0; if (n) { hay = true; } c += n * parseFloat($(this).data('v')); });
				$('#nvk-contado').val(hay ? c.toFixed(2) : '');
			}
			var v = $('#nvk-contado').val();
			var box = $('#nvk-difbox').removeClass('ok falta sobra');
			if (v === '') { $('#nvk-dif').text('—'); $('#nvk-difetq').text('Diferencia'); return; }
			var d = Math.round(((parseFloat(v) || 0) - esp) * 100) / 100;
			$('#nvk-dif').text(fmt(d));
			if (d === 0) { box.addClass('ok'); $('#nvk-difetq').text('Cuadra ✓'); }
			else if (d < 0) { box.addClass('falta'); $('#nvk-difetq').text('Faltante'); }
			else { box.addClass('sobra'); $('#nvk-difetq').text('Sobrante'); }
		}
		$('#nvk-form').on('input', '.nvk-den, #nvk-fondo, #nvk-salidas', calc);
		$('#nvk-contado').on('input', function(){ manual = $(this).val() !== ''; calc(); });
		$('#nvk-form').on('submit', function(){
			if ($('#nvk-contado').val() === '' && !confirm('No capturaste el efectivo contado. ¿Cerrar el corte con $0 contado?')) { return false; }
			$(this).find('.cerrar').prop('disabled', true).text('Guardando…');
		});
		calc();
	});
	</script>
	<?php
}

function navit_corte_tabla_pedidos( $ids ) {
	?>
	<table class="widefat striped">
		<thead><tr><th>Pedido</th><th>Hora</th><th>Canal</th><th>Artículos</th><th class="num">Total</th></tr></thead>
		<tbody>
		<?php foreach ( $ids as $id ) :
			$o = wc_get_order( $id );
			if ( ! $o ) {
				continue;
			}
			$arts = array();
			foreach ( $o->get_items() as $it ) {
				$arts[] = $it->get_quantity() . ' × ' . $it->get_name();
			}
			$canal = 'navit-venta-rapida' === $o->get_created_via() ? 'Venta rápida' : ( 'store-api' === $o->get_created_via() || 'checkout' === $o->get_created_via() ? 'Tienda' : 'Mostrador' ); ?>
			<tr>
				<td><?php if ( current_user_can( 'edit_shop_orders' ) ) : ?><a href="<?php echo esc_url( $o->get_edit_order_url() ); ?>">#<?php echo esc_html( $o->get_order_number() ); ?></a><?php else : ?>#<?php echo esc_html( $o->get_order_number() ); ?><?php endif; ?></td>
				<td><?php echo esc_html( $o->get_date_paid() ? wp_date( 'H:i', $o->get_date_paid()->getTimestamp() ) : '' ); ?></td>
				<td><?php echo esc_html( $canal ); ?></td>
				<td><?php echo esc_html( implode( ', ', $arts ) ); ?></td>
				<td class="num"><?php echo wp_kses_post( wc_price( $o->get_total() ) ); ?></td>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table>
	<?php
}

function navit_corte_dif_html( $d ) {
	if ( abs( $d ) < 0.005 ) {
		return '<span class="dif-ok">Cuadra ✓</span>';
	}
	$t = html_entity_decode( wp_strip_all_tags( wc_price( abs( $d ) ) ) );
	return $d < 0 ? '<span class="dif-falta">Faltan ' . esc_html( $t ) . '</span>' : '<span class="dif-sobra">Sobran ' . esc_html( $t ) . '</span>';
}

function navit_corte_detalle( $id ) {
	$c = get_post( $id );
	if ( ! $c || NAVIT_CORTE_CPT !== $c->post_type ) {
		echo '<div class="notice notice-error"><p>Corte no encontrado.</p></div>';
		return;
	}
	$g = function ( $k ) use ( $id ) {
		return get_post_meta( $id, $k, true );
	};
	if ( ! navit_corte_puede_todos() && (int) $g( '_vendedor' ) !== get_current_user_id() ) {
		echo '<div class="notice notice-error"><p>Solo puedes ver tus propios cortes.</p></div>';
		return;
	}
	$dif = (float) $g( '_diferencia' );
	$hizo = get_userdata( $c->post_author );
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( isset( $_GET['nuevo'] ) ) : ?>
		<div class="notice notice-success"><p><strong>Corte cerrado.</strong> Las siguientes ventas de <?php echo esc_html( navit_corte_nombre( (int) $g( '_vendedor' ) ) ); ?> entrarán en su próximo corte.</p></div>
	<?php endif; ?>
	<p><a href="<?php echo esc_url( navit_corte_url() ); ?>">← Nuevo corte</a></p>
	<div class="card">
		<label class="t">Corte de <?php echo esc_html( navit_corte_nombre( (int) $g( '_vendedor' ) ) ); ?> · <?php echo esc_html( wp_date( 'd/m/Y', (int) $g( '_hasta' ) ) ); ?>, de <?php echo esc_html( wp_date( 'H:i', (int) $g( '_desde' ) ) ); ?> a <?php echo esc_html( wp_date( 'H:i', (int) $g( '_hasta' ) ) ); ?></label>
		<div class="cifras">
			<div><span>Fondo inicial</span><b><?php echo wp_kses_post( wc_price( $g( '_fondo' ) ) ); ?></b></div>
			<div><span>Ventas en efectivo (<?php echo esc_html( $g( '_num' ) ); ?>)</span><b><?php echo wp_kses_post( wc_price( $g( '_ventas' ) ) ); ?></b></div>
			<div><span>Devoluciones y salidas</span><b>−<?php echo wp_kses_post( wc_price( (float) $g( '_reembolsos' ) + (float) $g( '_salidas' ) ) ); ?></b></div>
			<div class="esp"><span>Debe haber</span><b><?php echo wp_kses_post( wc_price( $g( '_esperado' ) ) ); ?></b></div>
			<div class="<?php echo abs( $dif ) < 0.005 ? 'ok' : ( $dif < 0 ? 'falta' : 'sobra' ); ?>"><span>Contado</span><b><?php echo wp_kses_post( wc_price( $g( '_contado' ) ) ); ?></b></div>
		</div>
		<p style="font-size:18px;margin:14px 0 6px">Resultado: <?php echo navit_corte_dif_html( $dif ); // phpcs:ignore -- escapado. ?></p>
		<?php if ( (float) $g( '_salidas' ) > 0 ) : ?><p>Salidas de caja: <?php echo wp_kses_post( wc_price( $g( '_salidas' ) ) ); ?><?php echo $g( '_salidas_nota' ) ? ' · ' . esc_html( $g( '_salidas_nota' ) ) : ''; ?></p><?php endif; ?>
		<?php if ( $g( '_notas' ) ) : ?><p>Notas: <?php echo esc_html( $g( '_notas' ) ); ?></p><?php endif; ?>
		<p class="description">Cerró el corte: <?php echo esc_html( $hizo ? $hizo->display_name : '—' ); ?>.</p>
		<p><a class="button button-primary" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=navit_corte_imprimir&corte=' . $id ), 'navit_corte_imp_' . $id ) ); ?>" target="_blank">🧾 Imprimir corte</a></p>
	</div>
	<?php if ( $g( '_pedidos' ) ) : ?>
		<div class="card"><label class="t">Ventas incluidas</label><?php navit_corte_tabla_pedidos( (array) $g( '_pedidos' ) ); ?></div>
	<?php endif;
}

function navit_corte_historial( $dia, $todos ) {
	$args = array(
		'post_type'      => NAVIT_CORTE_CPT,
		'post_status'    => 'publish',
		'posts_per_page' => 100,
		'meta_key'       => '_hasta', // phpcs:ignore
		'orderby'        => 'meta_value_num',
		'order'          => 'DESC',
		'meta_query'     => array( array( 'key' => '_dia', 'value' => $dia ) ), // phpcs:ignore
	);
	if ( ! $todos ) {
		$args['meta_query'][] = array( 'key' => '_vendedor', 'value' => get_current_user_id() );
	}
	$cortes = get_posts( $args );
	?>
	<div class="card">
		<form method="get" style="float:right"><input type="hidden" name="page" value="navit-corte-caja"><input type="date" name="dia" value="<?php echo esc_attr( $dia ); ?>"> <button class="button">Ver</button></form>
		<label class="t">Cortes del <?php echo esc_html( wp_date( 'd/m/Y', strtotime( $dia . ' 12:00' ) ) ); ?></label>
		<table class="widefat striped" style="clear:both">
			<thead><tr><th>Vendedor</th><th>Horario</th><th class="num">Ventas</th><th class="num">Debe haber</th><th class="num">Contado</th><th>Resultado</th><th></th></tr></thead>
			<tbody>
			<?php if ( ! $cortes ) : ?><tr><td colspan="7">Sin cortes este día.</td></tr><?php endif; ?>
			<?php foreach ( $cortes as $c ) : ?>
				<tr>
					<td><?php echo esc_html( navit_corte_nombre( (int) get_post_meta( $c->ID, '_vendedor', true ) ) ); ?></td>
					<td><?php echo esc_html( wp_date( 'H:i', (int) get_post_meta( $c->ID, '_desde', true ) ) . ' – ' . wp_date( 'H:i', (int) get_post_meta( $c->ID, '_hasta', true ) ) ); ?></td>
					<td class="num"><?php echo wp_kses_post( wc_price( get_post_meta( $c->ID, '_ventas', true ) ) ); ?></td>
					<td class="num"><?php echo wp_kses_post( wc_price( get_post_meta( $c->ID, '_esperado', true ) ) ); ?></td>
					<td class="num"><?php echo wp_kses_post( wc_price( get_post_meta( $c->ID, '_contado', true ) ) ); ?></td>
					<td><?php echo navit_corte_dif_html( (float) get_post_meta( $c->ID, '_diferencia', true ) ); // phpcs:ignore ?></td>
					<td><a href="<?php echo esc_url( navit_corte_url( array( 'ver' => $c->ID ) ) ); ?>">Ver</a></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	</div>
	<?php
}

// Ticket imprimible del corte.
add_action( 'admin_post_navit_corte_imprimir', function () {
	$id = isset( $_GET['corte'] ) ? absint( $_GET['corte'] ) : 0;
	check_admin_referer( 'navit_corte_imp_' . $id );
	$c = get_post( $id );
	if ( ! $c || NAVIT_CORTE_CPT !== $c->post_type || ! navit_corte_es_equipo() || ( ! navit_corte_puede_todos() && (int) get_post_meta( $id, '_vendedor', true ) !== get_current_user_id() ) ) {
		wp_die( 'Corte no encontrado.' );
	}
	$g   = function ( $k ) use ( $id ) {
		return get_post_meta( $id, $k, true );
	};
	$p   = function ( $n ) {
		return wp_kses_post( wc_price( $n ) );
	};
	$den = (array) $g( '_denominaciones' );
	?><!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Corte de caja</title>
	<style>body{font-family:-apple-system,Segoe UI,Roboto,sans-serif;color:#0E1D4F;max-width:340px;margin:16px auto;padding:0 12px;font-size:14px}h1{font-size:20px;margin:0;text-align:center}.c{text-align:center}.s{font-size:12px;color:#555}table{width:100%;border-collapse:collapse;margin:10px 0}td{padding:3px 0}td.n{text-align:right;white-space:nowrap}tr.t td{border-top:2px solid #0E1D4F;font-weight:700;padding-top:6px}hr{border:0;border-top:1px dashed #999}.b{text-align:center;margin:16px 0}button{background:#0E1D4F;color:#fff;border:0;border-radius:6px;padding:10px 24px;font-size:16px}.dif-ok{color:#1e6b34}.dif-falta{color:#9b1c1c}.dif-sobra{color:#8a6d00}@media print{.b{display:none}body{margin:0}}</style></head><body>
	<h1>Navit Jewelry &amp; Gifts</h1>
	<p class="c"><strong>Corte de caja</strong><br><?php echo esc_html( navit_corte_nombre( (int) $g( '_vendedor' ) ) ); ?><br><span class="s"><?php echo esc_html( wp_date( 'd/m/Y', (int) $g( '_hasta' ) ) . ' · ' . wp_date( 'H:i', (int) $g( '_desde' ) ) . ' a ' . wp_date( 'H:i', (int) $g( '_hasta' ) ) ); ?></span></p>
	<hr>
	<table>
		<tr><td>Fondo inicial</td><td class="n"><?php echo $p( $g( '_fondo' ) ); // phpcs:ignore ?></td></tr>
		<tr><td>Ventas en efectivo (<?php echo esc_html( $g( '_num' ) ); ?>)</td><td class="n"><?php echo $p( $g( '_ventas' ) ); // phpcs:ignore ?></td></tr>
		<tr><td>Devoluciones</td><td class="n">−<?php echo $p( $g( '_reembolsos' ) ); // phpcs:ignore ?></td></tr>
		<tr><td>Salidas de caja</td><td class="n">−<?php echo $p( $g( '_salidas' ) ); // phpcs:ignore ?></td></tr>
		<tr class="t"><td>Debe haber</td><td class="n"><?php echo $p( $g( '_esperado' ) ); // phpcs:ignore ?></td></tr>
		<tr><td>Contado</td><td class="n"><?php echo $p( $g( '_contado' ) ); // phpcs:ignore ?></td></tr>
		<tr class="t"><td>Resultado</td><td class="n"><?php echo navit_corte_dif_html( (float) $g( '_diferencia' ) ); // phpcs:ignore ?></td></tr>
	</table>
	<?php if ( $den ) : ?>
		<hr><table><?php foreach ( $den as $d => $n ) : ?><tr><td><?php echo esc_html( $n . ' × ' . ( '0.5' === (string) $d ? '50¢' : '$' . number_format( (float) $d ) ) ); ?></td><td class="n"><?php echo $p( $n * (float) $d ); // phpcs:ignore ?></td></tr><?php endforeach; ?></table>
	<?php endif; ?>
	<?php if ( $g( '_salidas_nota' ) ) : ?><p class="s">Salidas: <?php echo esc_html( $g( '_salidas_nota' ) ); ?></p><?php endif; ?>
	<?php if ( $g( '_notas' ) ) : ?><p class="s">Notas: <?php echo esc_html( $g( '_notas' ) ); ?></p><?php endif; ?>
	<hr>
	<p style="margin-top:40px" class="c">______________________<br><span class="s">Firma de quien entrega</span></p>
	<p style="margin-top:30px" class="c">______________________<br><span class="s">Firma de quien recibe</span></p>
	<div class="b"><button onclick="window.print()">🧾 Imprimir</button></div>
	</body></html><?php
	exit;
} );
