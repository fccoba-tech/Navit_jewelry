<?php
/**
 * Navit Admin → Compras (entradas de mercancía).
 * Registra lo que se compra a proveedores: sube la existencia y actualiza el costo del producto
 * (promedio ponderado, último costo o sin cambio). Solo Administrador y Gerente (manage_woocommerce).
 */
defined( 'ABSPATH' ) || exit;

define( 'NAVIT_COMPRA_CPT', 'navit_compra' );

add_action( 'init', function () {
	register_post_type( NAVIT_COMPRA_CPT, array(
		'label'           => 'Compras',
		'public'          => false,
		'show_ui'         => false,
		'rewrite'         => false,
		'query_var'       => false,
		'supports'        => array( 'title' ),
		'capability_type' => 'post',
	) );
} );

add_action( 'admin_menu', function () {
	add_submenu_page( 'navit-utilidades', 'Compras', 'Compras', 'manage_woocommerce', 'navit-compras', 'navit_compras_pagina' );
}, 21 );

add_action( 'admin_enqueue_scripts', function ( $hook ) {
	if ( false === strpos( $hook, 'navit-compras' ) ) {
		return;
	}
	wp_enqueue_script( 'selectWoo' );
	wp_enqueue_style( 'woocommerce_admin_styles' );
} );

function navit_compras_url( $args = array() ) {
	return add_query_arg( $args, admin_url( 'admin.php?page=navit-compras' ) );
}

function navit_compras_dinero( $n ) {
	return html_entity_decode( wp_strip_all_tags( wc_price( $n ) ) );
}

/** Catálogo de proveedores (desplegable de Compras). */
function navit_compras_proveedores() {
	$l = get_option( 'navit_proveedores', array() );
	return is_array( $l ) ? array_values( $l ) : array();
}
function navit_compras_proveedores_guardar( $l ) {
	$l = array_values( array_unique( array_filter( array_map( 'trim', $l ), 'strlen' ) ) );
	natcasesort( $l );
	update_option( 'navit_proveedores', array_values( $l ), false );
}
function navit_compras_proveedor_agregar( $nombre ) {
	$l = navit_compras_proveedores();
	foreach ( $l as $x ) {
		if ( 0 === strcasecmp( $x, $nombre ) ) {
			return;
		}
	}
	$l[] = $nombre;
	navit_compras_proveedores_guardar( $l );
}

// Guardar / cancelar en admin_init y redirigir, para que recargar no registre dos veces.
add_action( 'admin_init', function () {
	if ( ! isset( $_GET['page'] ) || 'navit-compras' !== $_GET['page'] || ! current_user_can( 'manage_woocommerce' ) ) { // phpcs:ignore
		return;
	}
	if ( isset( $_POST['navit_compra'] ) ) {
		$r = navit_compras_guardar();
		wp_safe_redirect( is_wp_error( $r ) ? navit_compras_url( array( 'error' => rawurlencode( $r->get_error_message() ) ) ) : navit_compras_url( array( 'ver' => $r, 'nueva' => 1 ) ) );
		exit;
	}
	if ( isset( $_POST['navit_provs'] ) ) {
		check_admin_referer( 'navit_provs' );
		$l     = navit_compras_proveedores();
		$accion = isset( $_POST['accion'] ) ? sanitize_key( $_POST['accion'] ) : '';
		$i      = isset( $_POST['i'] ) ? absint( $_POST['i'] ) : -1;
		$nombre = isset( $_POST['nombre'] ) ? sanitize_text_field( wp_unslash( $_POST['nombre'] ) ) : '';
		if ( 'agregar' === $accion && '' !== $nombre ) {
			$l[] = $nombre;
		} elseif ( 'renombrar' === $accion && isset( $l[ $i ] ) && '' !== $nombre ) {
			$l[ $i ] = $nombre;
		} elseif ( 'quitar' === $accion && isset( $l[ $i ] ) ) {
			unset( $l[ $i ] );
		}
		navit_compras_proveedores_guardar( $l );
		wp_safe_redirect( navit_compras_url( array( 'provs' => 1 ) ) . '#nvc-catalogo' );
		exit;
	}
	if ( isset( $_GET['cancelar'] ) ) {
		$id = absint( $_GET['cancelar'] );
		check_admin_referer( 'navit_compra_cancelar_' . $id );
		$r = navit_compras_cancelar( $id );
		wp_safe_redirect( is_wp_error( $r ) ? navit_compras_url( array( 'error' => rawurlencode( $r->get_error_message() ) ) ) : navit_compras_url( array( 'ver' => $id ) ) );
		exit;
	}
} );

/** Registra la compra. Devuelve el id o WP_Error. */
function navit_compras_guardar() {
	check_admin_referer( 'navit_compra_guardar' );
	$prov   = isset( $_POST['proveedor'] ) ? sanitize_text_field( wp_unslash( $_POST['proveedor'] ) ) : '';
	if ( '__nuevo' === $prov ) {
		$prov = isset( $_POST['proveedor_nuevo'] ) ? sanitize_text_field( wp_unslash( $_POST['proveedor_nuevo'] ) ) : '';
	}
	$folio  = isset( $_POST['folio'] ) ? sanitize_text_field( wp_unslash( $_POST['folio'] ) ) : '';
	$fecha  = isset( $_POST['fecha'] ) ? sanitize_text_field( wp_unslash( $_POST['fecha'] ) ) : '';
	$notas  = isset( $_POST['notas'] ) ? sanitize_textarea_field( wp_unslash( $_POST['notas'] ) ) : '';
	$modo   = isset( $_POST['modo_costo'] ) ? sanitize_key( $_POST['modo_costo'] ) : 'promedio';
	$pago   = isset( $_POST['pago'] ) ? sanitize_key( $_POST['pago'] ) : 'pagada';
	$ids    = isset( $_POST['prod'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['prod'] ) ) : array();
	$cants  = isset( $_POST['cant'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['cant'] ) ) : array();
	$costos = isset( $_POST['costo'] ) ? (array) wp_unslash( $_POST['costo'] ) : array();

	if ( ! in_array( $modo, array( 'promedio', 'ultimo', 'igual' ), true ) ) {
		$modo = 'promedio';
	}
	if ( ! in_array( $pago, array( 'pagada', 'credito' ), true ) ) {
		$pago = 'pagada';
	}
	if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $fecha ) ) {
		$fecha = wp_date( 'Y-m-d' );
	}
	if ( '' === $prov ) {
		return new WP_Error( 'prov', 'Elige el proveedor o escribe el nombre del nuevo.' );
	}

	$lineas = array();
	foreach ( $ids as $i => $pid ) {
		$q = isset( $cants[ $i ] ) ? $cants[ $i ] : 0;
		$c = isset( $costos[ $i ] ) ? (float) wc_format_decimal( $costos[ $i ] ) : 0;
		if ( ! $pid || $q <= 0 ) {
			continue;
		}
		if ( $c < 0 ) {
			return new WP_Error( 'costo', 'El costo no puede ser negativo.' );
		}
		$p = wc_get_product( $pid );
		if ( ! $p || ! in_array( $p->get_type(), array( 'simple', 'variation' ), true ) ) {
			return new WP_Error( 'prod', 'Un artículo no es válido. Para productos con variaciones elige la variación.' );
		}
		$lineas[] = array( 'id' => $pid, 'cant' => $q, 'costo' => round( $c, 2 ) );
	}
	if ( ! $lineas ) {
		return new WP_Error( 'vacio', 'Agrega al menos un artículo con cantidad.' );
	}

	$total = 0;
	foreach ( $lineas as $k => $l ) {
		$p          = wc_get_product( $l['id'] );
		$stock_ant  = $p->managing_stock() ? (int) $p->get_stock_quantity() : 0;
		$costo_ant  = (float) $p->get_meta( NAVIT_ADMIN_COSTO_META );
		$base       = max( 0, $stock_ant );
		if ( 'promedio' === $modo ) {
			$nuevo = ( $base + $l['cant'] ) > 0 ? ( $base * $costo_ant + $l['cant'] * $l['costo'] ) / ( $base + $l['cant'] ) : $l['costo'];
			if ( $costo_ant <= 0 ) {
				$nuevo = $l['costo']; // Sin costo previo: se toma el de esta compra.
			}
		} elseif ( 'ultimo' === $modo ) {
			$nuevo = $l['costo'];
		} else {
			$nuevo = $costo_ant;
		}
		$nuevo = round( $nuevo, 2 );

		if ( ! $p->managing_stock() ) {
			$p->set_manage_stock( true );
			$p->set_stock_quantity( 0 );
		}
		$p->update_meta_data( NAVIT_ADMIN_COSTO_META, wc_format_decimal( $nuevo ) );
		$p->save();
		$stock_nuevo = wc_update_product_stock( $p, $l['cant'], 'increase' );

		$lineas[ $k ] += array(
			'nombre'      => $p->get_name(),
			'sku'         => $p->get_sku(),
			'stock_antes' => $stock_ant,
			'stock_despues' => (int) $stock_nuevo,
			'costo_antes' => $costo_ant,
			'costo_nuevo' => $nuevo,
		);
		$total += $l['cant'] * $l['costo'];
	}

	$id = wp_insert_post( array(
		'post_type'   => NAVIT_COMPRA_CPT,
		'post_status' => 'publish',
		'post_title'  => $prov . ( $folio ? ' · ' . $folio : '' ),
		'post_author' => get_current_user_id(),
	), true );
	if ( is_wp_error( $id ) ) {
		return $id; // La existencia ya subió; queda el error a la vista.
	}
	update_post_meta( $id, '_proveedor', $prov );
	update_post_meta( $id, '_folio', $folio );
	update_post_meta( $id, '_fecha', $fecha );
	update_post_meta( $id, '_notas', $notas );
	update_post_meta( $id, '_modo_costo', $modo );
	update_post_meta( $id, '_pago', $pago );
	update_post_meta( $id, '_lineas', $lineas );
	update_post_meta( $id, '_total', round( $total, 2 ) );
	update_post_meta( $id, '_piezas', array_sum( wp_list_pluck( $lineas, 'cant' ) ) );
	update_post_meta( $id, '_estado', 'registrada' );

	navit_compras_proveedor_agregar( $prov );
	return $id;
}

/** Cancela una compra: regresa la existencia. El costo del producto no se revierte. */
function navit_compras_cancelar( $id ) {
	$post = get_post( $id );
	if ( ! $post || NAVIT_COMPRA_CPT !== $post->post_type ) {
		return new WP_Error( 'no', 'Compra no encontrada.' );
	}
	if ( 'cancelada' === get_post_meta( $id, '_estado', true ) ) {
		return new WP_Error( 'ya', 'Esa compra ya estaba cancelada.' );
	}
	foreach ( (array) get_post_meta( $id, '_lineas', true ) as $l ) {
		$p = wc_get_product( $l['id'] );
		if ( $p && $p->managing_stock() ) {
			wc_update_product_stock( $p, (int) $l['cant'], 'decrease' );
		}
	}
	update_post_meta( $id, '_estado', 'cancelada' );
	update_post_meta( $id, '_cancelada_por', get_current_user_id() );
	update_post_meta( $id, '_cancelada_el', time() );
	return true;
}

function navit_compras_pagina() {
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		wp_die( 'Sin permiso.' );
	}
	// phpcs:disable WordPress.Security.NonceVerification.Recommended
	$ver   = isset( $_GET['ver'] ) ? absint( $_GET['ver'] ) : 0;
	$error = isset( $_GET['error'] ) ? sanitize_text_field( wp_unslash( $_GET['error'] ) ) : '';
	$mes   = isset( $_GET['mes'] ) && preg_match( '/^\d{4}-\d{2}$/', wp_unslash( $_GET['mes'] ) ) ? wp_unslash( $_GET['mes'] ) : wp_date( 'Y-m' );
	// phpcs:enable
	?>
	<style>
		.nvc{max-width:980px}
		.nvc .card{max-width:none;padding:16px 20px;margin-top:12px}
		.nvc label.t{display:block;font-weight:600;margin-bottom:6px;color:#0E1D4F}
		.nvc .grid{display:grid;grid-template-columns:2fr 1fr 1fr;gap:12px}
		.nvc .grid input{width:100%}
		.nvc .fila{display:flex;gap:8px;align-items:center;margin-bottom:8px}
		.nvc .fila .select2-container,.nvc .fila select{flex:1;min-width:0}
		.nvc .fila .nvc-cant{width:70px}.nvc .fila .nvc-costo{width:100px}.nvc .fila .nvc-sub{width:100px;text-align:right;font-weight:600}
		.nvc .enc{display:flex;gap:8px;font-size:12px;color:#555;margin-bottom:4px}.nvc .enc span:first-child{flex:1}
		.nvc .total{font-size:26px;font-weight:700;color:#0E1D4F}
		.nvc .guardar{background:#0E1D4F!important;border-color:#0E1D4F!important;font-size:17px!important;padding:6px 26px!important;height:auto!important}
		.nvc table td,.nvc table th{padding:6px 8px}.nvc .num{text-align:right;white-space:nowrap}
		.nvc .est{display:inline-block;border-radius:10px;padding:1px 9px;font-size:12px;font-weight:600}
		.nvc .est.registrada{background:#e6f4ea;color:#1e6b34}.nvc .est.cancelada{background:#fde8e8;color:#9b1c1c}.nvc .est.credito{background:#F5C542;color:#0E1D4F}
		.nvc tfoot th{background:#F5C542;color:#0E1D4F}
		.nvc-ok{background:#fff;border:3px solid #0E1D4F;border-radius:12px;padding:16px 20px;margin:14px 0}
		@media (max-width:782px){.nvc .grid{grid-template-columns:1fr}.nvc .fila{flex-wrap:wrap}.nvc .fila .select2-container,.nvc .fila select{flex-basis:100%}}
		@media print{#adminmenumain,#wpadminbar,#wpfooter,.nvc .noprint,.notice{display:none!important}#wpcontent{margin:0!important}}
	</style>
	<div class="wrap nvc">
		<h1>Compras <span style="font-size:14px;font-weight:400;color:#555">· entradas de mercancía</span></h1>
		<?php if ( $error ) : ?>
			<div class="notice notice-error"><p><?php echo esc_html( $error ); ?></p></div>
		<?php endif; ?>
		<?php
		if ( $ver ) {
			navit_compras_detalle( $ver );
		} else {
			navit_compras_formulario();
			navit_compras_historial( $mes );
			navit_compras_catalogo();
		}
		?>
	</div>
	<?php
}

function navit_compras_formulario() {
	$productos = wc_get_products( array( 'limit' => -1, 'status' => array( 'publish', 'draft', 'private', 'pending' ), 'type' => array( 'simple', 'variation' ), 'orderby' => 'title', 'order' => 'ASC' ) );
	$opts      = '<option value="">Elige un artículo…</option>';
	foreach ( $productos as $p ) {
		$st    = $p->managing_stock() ? (int) $p->get_stock_quantity() : 0;
		$opts .= sprintf(
			'<option value="%d" data-costo="%s">%s%s · hay %d%s</option>',
			$p->get_id(),
			esc_attr( (float) $p->get_meta( NAVIT_ADMIN_COSTO_META ) ),
			esc_html( $p->get_name() ),
			$p->get_sku() ? ' (' . esc_html( $p->get_sku() ) . ')' : '',
			$st,
			'publish' !== $p->get_status() ? ' · ' . esc_html( get_post_status_object( $p->get_status() ) ? get_post_status_object( $p->get_status() )->label : $p->get_status() ) : ''
		);
	}
	?>
	<form method="post" id="nvc-form" class="noprint">
		<?php wp_nonce_field( 'navit_compra_guardar' ); ?>
		<input type="hidden" name="navit_compra" value="1">
		<div class="card">
			<label class="t">Nueva compra</label>
			<div class="grid">
				<p style="margin:0"><label>Proveedor<br>
					<select name="proveedor" id="nvc-prov" required style="width:100%">
						<option value="">Elige un proveedor…</option>
						<?php foreach ( navit_compras_proveedores() as $pv ) : ?><option value="<?php echo esc_attr( $pv ); ?>"><?php echo esc_html( $pv ); ?></option><?php endforeach; ?>
						<option value="__nuevo">+ Agregar proveedor nuevo…</option>
					</select></label>
					<input type="text" name="proveedor_nuevo" id="nvc-prov-nuevo" placeholder="Nombre del proveedor nuevo" autocomplete="off" style="display:none;margin-top:6px;width:100%">
					<a href="#nvc-catalogo" style="font-size:12px">Editar lista de proveedores</a></p>
				<p style="margin:0"><label>Fecha<br><input type="date" name="fecha" value="<?php echo esc_attr( wp_date( 'Y-m-d' ) ); ?>"></label></p>
				<p style="margin:0"><label>Factura o nota (opcional)<br><input type="text" name="folio" placeholder="Folio"></label></p>
			</div>
		</div>
		<div class="card">
			<label class="t">Artículos que llegaron</label>
			<div class="enc"><span>Artículo</span><span style="width:70px">Cantidad</span><span style="width:100px">Costo c/u</span><span style="width:100px;text-align:right">Subtotal</span><span style="width:30px"></span></div>
			<div id="nvc-filas">
				<div class="fila"><select name="prod[]" class="nvc-prod"><?php echo $opts; // phpcs:ignore -- escapado arriba. ?></select><input type="number" name="cant[]" min="1" value="1" class="nvc-cant"><input type="number" name="costo[]" min="0" step="0.01" class="nvc-costo" placeholder="0.00"><span class="nvc-sub">$0.00</span><button type="button" class="button nvc-quitar" title="Quitar">✕</button></div>
			</div>
			<button type="button" class="button" id="nvc-agregar">+ Agregar otro artículo</button>
			<p class="description">¿El artículo es nuevo? Primero dalo de alta en <a href="<?php echo esc_url( admin_url( 'post-new.php?post_type=product' ) ); ?>">Productos</a> (puede quedar en borrador) y luego registra aquí la compra. Si tiene variaciones, elige la variación.</p>
		</div>
		<div class="card">
			<p style="margin:0 0 10px"><label>Costo del producto después de la compra:
				<select name="modo_costo">
					<option value="promedio" selected>Promedio (recomendado): mezcla el costo anterior con el nuevo</option>
					<option value="ultimo">Último costo: usar el de esta compra</option>
					<option value="igual">No cambiar el costo</option>
				</select></label></p>
			<p style="margin:0 0 10px"><label>Pago al proveedor:
				<select name="pago"><option value="pagada" selected>Pagada</option><option value="credito">A crédito (por pagar)</option></select></label></p>
			<p style="margin:0 0 10px"><label>Notas<br><textarea name="notas" rows="2" style="width:100%"></textarea></label></p>
			<p style="margin:0 0 14px">Total de la compra: <span class="total" id="nvc-total">$0.00</span> <span id="nvc-piezas" style="margin-left:10px;color:#555"></span></p>
			<button type="submit" class="button button-primary guardar">Registrar compra y subir existencias</button>
		</div>
	</form>
	<script>
	jQuery(function($){
		var plantilla = $('#nvc-filas .fila').first().clone();
		function sw(el){ if($.fn.selectWoo){ $(el).selectWoo({width:'100%'}); } }
		sw('#nvc-filas .nvc-prod');
		$('#nvc-prov').on('change', function(){
			var n = $(this).val() === '__nuevo';
			$('#nvc-prov-nuevo').toggle(n).prop('required', n);
			if (n) { $('#nvc-prov-nuevo').trigger('focus'); }
		});
		function fmt(n){ return '$' + n.toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ','); }
		function calc(){
			var t = 0, pz = 0;
			$('#nvc-filas .fila').each(function(){
				var q = parseInt($(this).find('.nvc-cant').val(), 10) || 0;
				var c = parseFloat($(this).find('.nvc-costo').val()) || 0;
				if ($(this).find('.nvc-prod').val()) { pz += q; }
				$(this).find('.nvc-sub').text(fmt(q * c));
				t += q * c;
			});
			$('#nvc-total').text(fmt(t));
			$('#nvc-piezas').text(pz ? pz + (pz === 1 ? ' pieza' : ' piezas') : '');
		}
		$('#nvc-filas').on('change', '.nvc-prod', function(){
			var c = parseFloat($(this).find('option:selected').data('costo')) || 0;
			var inp = $(this).closest('.fila').find('.nvc-costo');
			if (c > 0) { inp.val(c.toFixed(2)); }
			calc();
		});
		$('#nvc-agregar').on('click', function(){ var f = plantilla.clone(); $('#nvc-filas').append(f); sw(f.find('.nvc-prod')); calc(); });
		$('#nvc-filas').on('input change', 'input', calc);
		$('#nvc-filas').on('click', '.nvc-quitar', function(){ if ($('#nvc-filas .fila').length > 1) { $(this).closest('.fila').remove(); calc(); } });
		$('#nvc-form').on('submit', function(){ $(this).find('.guardar').prop('disabled', true).text('Registrando…'); });
		calc();
	});
	</script>
	<?php
}

function navit_compras_historial( $mes ) {
	$ini     = $mes . '-01';
	$fin     = wp_date( 'Y-m-t', strtotime( $ini . ' 12:00' ) );
	$compras = get_posts( array(
		'post_type'      => NAVIT_COMPRA_CPT,
		'post_status'    => 'publish',
		'posts_per_page' => 500,
		'meta_key'       => '_fecha', // phpcs:ignore
		'orderby'        => array( 'meta_value' => 'DESC', 'ID' => 'DESC' ),
		'meta_query'     => array( array( 'key' => '_fecha', 'value' => array( $ini, $fin ), 'compare' => 'BETWEEN', 'type' => 'DATE' ) ), // phpcs:ignore
	) );
	$meses = navit_dash_meses();
	$etq   = $meses[ (int) substr( $mes, 5, 2 ) ] . ' ' . substr( $mes, 0, 4 );
	$tot   = 0;
	$pz    = 0;
	$cred  = 0;
	?>
	<div class="card">
		<form method="get" style="float:right" class="noprint"><input type="hidden" name="page" value="navit-compras"><input type="month" name="mes" value="<?php echo esc_attr( $mes ); ?>"> <button class="button">Ver</button> <button type="button" class="button" onclick="window.print()">Imprimir</button></form>
		<label class="t">Compras de <?php echo esc_html( strtolower( $etq ) ); ?></label>
		<table class="widefat striped" style="clear:both">
			<thead><tr><th>Fecha</th><th>Proveedor</th><th>Factura</th><th class="num">Piezas</th><th class="num">Total</th><th>Estado</th></tr></thead>
			<tbody>
			<?php if ( ! $compras ) : ?>
				<tr><td colspan="6">No hay compras registradas en este mes.</td></tr>
			<?php endif; ?>
			<?php foreach ( $compras as $c ) :
				$est = get_post_meta( $c->ID, '_estado', true );
				$t   = (float) get_post_meta( $c->ID, '_total', true );
				$pag = get_post_meta( $c->ID, '_pago', true );
				if ( 'cancelada' !== $est ) {
					$tot += $t;
					$pz  += (int) get_post_meta( $c->ID, '_piezas', true );
					if ( 'credito' === $pag ) {
						$cred += $t;
					}
				} ?>
				<tr>
					<td><?php echo esc_html( navit_dash_fecha( new DateTimeImmutable( get_post_meta( $c->ID, '_fecha', true ) ) ) ); ?></td>
					<td><a href="<?php echo esc_url( navit_compras_url( array( 'ver' => $c->ID ) ) ); ?>"><?php echo esc_html( get_post_meta( $c->ID, '_proveedor', true ) ); ?></a></td>
					<td><?php echo esc_html( get_post_meta( $c->ID, '_folio', true ) ); ?></td>
					<td class="num"><?php echo esc_html( get_post_meta( $c->ID, '_piezas', true ) ); ?></td>
					<td class="num"><?php echo wp_kses_post( wc_price( $t ) ); ?></td>
					<td><span class="est <?php echo esc_attr( $est ); ?>"><?php echo esc_html( 'cancelada' === $est ? 'Cancelada' : 'Registrada' ); ?></span><?php if ( 'credito' === $pag && 'cancelada' !== $est ) : ?> <span class="est credito">A crédito</span><?php endif; ?></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
			<?php if ( $compras ) : ?>
			<tfoot><tr><th colspan="3">Total del mes<?php echo $cred > 0 ? esc_html( ' · por pagar a crédito: ' . navit_compras_dinero( $cred ) ) : ''; ?></th><th class="num"><?php echo esc_html( $pz ); ?></th><th class="num"><?php echo wp_kses_post( wc_price( $tot ) ); ?></th><th></th></tr></tfoot>
			<?php endif; ?>
		</table>
		<p class="description">Las compras canceladas no cuentan en el total.</p>
	</div>
	<?php
}

function navit_compras_detalle( $id ) {
	$c = get_post( $id );
	if ( ! $c || NAVIT_COMPRA_CPT !== $c->post_type ) {
		echo '<div class="notice notice-error"><p>Compra no encontrada.</p></div>';
		return;
	}
	$est    = get_post_meta( $id, '_estado', true );
	$lineas = (array) get_post_meta( $id, '_lineas', true );
	$modos  = array( 'promedio' => 'promedio', 'ultimo' => 'último costo', 'igual' => 'sin cambio' );
	$modo   = get_post_meta( $id, '_modo_costo', true );
	$autor  = get_userdata( $c->post_author );
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( isset( $_GET['nueva'] ) && 'cancelada' !== $est ) : ?>
		<div class="nvc-ok noprint"><h2 style="margin:0;color:#0E1D4F">✓ Compra registrada. Las existencias ya subieron.</h2></div>
	<?php endif; ?>
	<p class="noprint"><a href="<?php echo esc_url( navit_compras_url() ); ?>">← Volver a Compras</a></p>
	<div class="card">
		<h2 style="margin-top:0;color:#0E1D4F">Compra a <?php echo esc_html( get_post_meta( $id, '_proveedor', true ) ); ?>
			<span class="est <?php echo esc_attr( $est ); ?>"><?php echo esc_html( 'cancelada' === $est ? 'Cancelada' : 'Registrada' ); ?></span>
			<?php if ( 'credito' === get_post_meta( $id, '_pago', true ) ) : ?><span class="est credito">A crédito</span><?php endif; ?></h2>
		<p>
			Fecha: <strong><?php echo esc_html( navit_dash_fecha( new DateTimeImmutable( get_post_meta( $id, '_fecha', true ) ), true ) ); ?></strong>
			<?php if ( get_post_meta( $id, '_folio', true ) ) : ?> · Factura/nota: <strong><?php echo esc_html( get_post_meta( $id, '_folio', true ) ); ?></strong><?php endif; ?>
			· Registró: <?php echo esc_html( $autor ? $autor->display_name : '—' ); ?>
			· Costo: <?php echo esc_html( isset( $modos[ $modo ] ) ? $modos[ $modo ] : $modo ); ?>
		</p>
		<table class="widefat striped">
			<thead><tr><th>Artículo</th><th>SKU</th><th class="num">Cantidad</th><th class="num">Costo c/u</th><th class="num">Subtotal</th><th class="num">Existencia</th><th class="num">Costo del producto</th></tr></thead>
			<tbody>
			<?php foreach ( $lineas as $l ) :
				$p    = wc_get_product( $l['id'] );
				$edit = $p ? get_edit_post_link( $p->get_parent_id() ?: $p->get_id() ) : ''; ?>
				<tr>
					<td><?php echo $edit ? '<a href="' . esc_url( $edit ) . '">' . esc_html( $l['nombre'] ) . '</a>' : esc_html( $l['nombre'] ); ?></td>
					<td><?php echo esc_html( $l['sku'] ); ?></td>
					<td class="num"><?php echo esc_html( $l['cant'] ); ?></td>
					<td class="num"><?php echo wp_kses_post( wc_price( $l['costo'] ) ); ?></td>
					<td class="num"><?php echo wp_kses_post( wc_price( $l['cant'] * $l['costo'] ) ); ?></td>
					<td class="num"><?php echo esc_html( $l['stock_antes'] . ' → ' . $l['stock_despues'] ); ?></td>
					<td class="num"><?php echo esc_html( navit_compras_dinero( $l['costo_antes'] ) . ' → ' . navit_compras_dinero( $l['costo_nuevo'] ) ); ?></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
			<tfoot><tr><th colspan="2">Total</th><th class="num"><?php echo esc_html( get_post_meta( $id, '_piezas', true ) ); ?></th><th></th><th class="num"><?php echo wp_kses_post( wc_price( get_post_meta( $id, '_total', true ) ) ); ?></th><th colspan="2"></th></tr></tfoot>
		</table>
		<?php if ( get_post_meta( $id, '_notas', true ) ) : ?>
			<p><strong>Notas:</strong> <?php echo nl2br( esc_html( get_post_meta( $id, '_notas', true ) ) ); ?></p>
		<?php endif; ?>
		<?php if ( 'cancelada' === $est ) :
			$quien = get_userdata( (int) get_post_meta( $id, '_cancelada_por', true ) ); ?>
			<p style="color:#9b1c1c">Cancelada el <?php echo esc_html( wp_date( 'd/m/Y H:i', (int) get_post_meta( $id, '_cancelada_el', true ) ) ); ?><?php echo $quien ? ' por ' . esc_html( $quien->display_name ) : ''; ?>. Se regresaron las existencias; el costo de los productos no se modificó.</p>
		<?php endif; ?>
		<p class="noprint">
			<button type="button" class="button" onclick="window.print()">Imprimir</button>
			<?php if ( 'cancelada' !== $est ) : ?>
				<a class="button" style="color:#9b1c1c;border-color:#9b1c1c" href="<?php echo esc_url( wp_nonce_url( navit_compras_url( array( 'cancelar' => $id ) ), 'navit_compra_cancelar_' . $id ) ); ?>" onclick="return confirm('¿Cancelar esta compra? Se restarán estas piezas de las existencias.');">Cancelar compra</a>
			<?php endif; ?>
		</p>
	</div>
	<?php
}

/** Catálogo de proveedores: agregar, renombrar y quitar. Las compras ya registradas conservan el nombre con que se capturaron. */
function navit_compras_catalogo() {
	$l = navit_compras_proveedores();
	$f = function ( $accion, $i, $campos, $boton, $extra = '' ) {
		echo '<form method="post" style="display:inline-flex;gap:6px;align-items:center;margin:0"' . $extra . '>'; // phpcs:ignore
		wp_nonce_field( 'navit_provs' );
		echo '<input type="hidden" name="navit_provs" value="1"><input type="hidden" name="accion" value="' . esc_attr( $accion ) . '"><input type="hidden" name="i" value="' . esc_attr( $i ) . '">';
		echo $campos . $boton . '</form>'; // phpcs:ignore -- escapado por quien llama.
	};
	?>
	<div class="card noprint" id="nvc-catalogo">
		<label class="t">Proveedores</label>
		<?php // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( isset( $_GET['provs'] ) ) : ?><p style="color:#1e6b34;margin-top:0">✓ Lista de proveedores actualizada.</p><?php endif; ?>
		<table class="widefat striped" style="margin-bottom:12px">
			<tbody>
			<?php if ( ! $l ) : ?><tr><td>Aún no hay proveedores. Agrega el primero abajo.</td></tr><?php endif; ?>
			<?php foreach ( $l as $i => $pv ) : ?>
				<tr><td style="display:flex;gap:8px;flex-wrap:wrap;align-items:center">
					<?php
					$f( 'renombrar', $i, '<input type="text" name="nombre" value="' . esc_attr( $pv ) . '" required style="width:260px">', '<button class="button">Guardar nombre</button>' );
					$f( 'quitar', $i, '', '<button class="button-link" style="color:#9b1c1c">Quitar</button>', ' onsubmit="return confirm(\'¿Quitar este proveedor de la lista? Sus compras anteriores no se borran.\');"' );
					?>
				</td></tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		<?php $f( 'agregar', -1, '<input type="text" name="nombre" placeholder="Nombre del proveedor" required style="width:260px">', '<button class="button button-primary">+ Agregar proveedor</button>' ); ?>
		<p class="description">Las compras ya registradas conservan el nombre con el que se capturaron.</p>
	</div>
	<?php
}
