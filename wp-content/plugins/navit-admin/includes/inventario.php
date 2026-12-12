<?php
/**
 * Navit Admin → Inventario.
 * Existencias, piezas agotadas o por agotarse y ajustes por merma o por conteo, con su motivo.
 * Los ajustes usan wc_update_product_stock (igual que Compras y las ventas) y quedan en un historial.
 */
defined( 'ABSPATH' ) || exit;

define( 'NAVIT_INV_MOVS', 'navit_inv_movimientos' );

function navit_inv_motivos() {
	return array(
		'danada'    => 'Pieza dañada o rota',
		'defecto'   => 'Defecto de fábrica',
		'extravio'  => 'Extravío o robo',
		'regalo'    => 'Regalo, muestra o uso interno',
		'conteo'    => 'Corrección por conteo físico',
		'otro'      => 'Otro',
	);
}

/** Umbral de "por agotarse": el del producto o el general de WooCommerce (2). */
function navit_inv_umbral( $p ) {
	$u = method_exists( $p, 'get_low_stock_amount' ) ? $p->get_low_stock_amount() : '';
	if ( '' === $u || null === $u ) {
		$u = (int) get_option( 'woocommerce_notify_low_stock_amount', 2 );
	}
	return (int) $u;
}

/** Productos simples y variaciones con existencia controlada, con su estado. */
function navit_inv_filas() {
	$prods = wc_get_products( array(
		'limit'   => -1,
		'status'  => array( 'publish', 'private', 'draft', 'pending' ),
		'type'    => array( 'simple', 'variation' ),
		'orderby' => 'title',
		'order'   => 'ASC',
	) );
	$filas = array();
	foreach ( $prods as $p ) {
		$stock  = $p->managing_stock() ? (int) $p->get_stock_quantity() : null;
		$umbral = navit_inv_umbral( $p );
		if ( null === $stock ) {
			$estado = 'instock' === $p->get_stock_status() ? 'sin-control' : 'agotado';
		} elseif ( $stock <= 0 ) {
			$estado = 'agotado';
		} elseif ( $stock <= $umbral ) {
			$estado = 'por-agotarse';
		} else {
			$estado = 'ok';
		}
		$padre = $p->get_parent_id();
		$cats  = wp_get_post_terms( $padre ?: $p->get_id(), 'product_cat', array( 'fields' => 'names' ) );
		$filas[] = array(
			'p'      => $p,
			'stock'  => $stock,
			'umbral' => $umbral,
			'estado' => $estado,
			'costo'  => (float) $p->get_meta( NAVIT_ADMIN_COSTO_META ),
			'precio' => (float) $p->get_price(),
			'cats'   => is_wp_error( $cats ) ? array() : array_diff( $cats, array( 'Regalos', 'Para ella', 'Para él', 'Sin categoría' ) ),
		);
	}
	return $filas;
}

function navit_inv_movimientos() {
	$m = get_option( NAVIT_INV_MOVS, array() );
	return is_array( $m ) ? $m : array();
}

/* ------------------------------------------------------------------
 * Guardar un ajuste
 * ------------------------------------------------------------------ */

add_action( 'admin_post_navit_inv_ajuste', 'navit_inv_guardar_ajuste' );
function navit_inv_guardar_ajuste() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Sin permiso.' );
	}
	check_admin_referer( 'navit_inv_ajuste' );
	$volver = admin_url( 'admin.php?page=navit-inventario' );
	$pid    = isset( $_POST['producto'] ) ? absint( $_POST['producto'] ) : 0;
	$tipo   = isset( $_POST['tipo'] ) ? sanitize_key( $_POST['tipo'] ) : 'merma';
	$cant   = isset( $_POST['cantidad'] ) ? (int) $_POST['cantidad'] : 0;
	$motivo = isset( $_POST['motivo'] ) ? sanitize_key( $_POST['motivo'] ) : 'otro';
	$nota   = isset( $_POST['nota'] ) ? sanitize_text_field( wp_unslash( $_POST['nota'] ) ) : '';
	$p      = $pid ? wc_get_product( $pid ) : null;

	if ( ! $p || ! $p->managing_stock() ) {
		wp_safe_redirect( add_query_arg( 'aviso', 'producto', $volver ) );
		exit;
	}
	$antes = (int) $p->get_stock_quantity();
	if ( 'conteo' === $tipo ) {
		if ( $cant < 0 ) {
			wp_safe_redirect( add_query_arg( 'aviso', 'cantidad', $volver ) );
			exit;
		}
		$despues = $cant;
		$motivo  = 'conteo';
	} else {
		if ( $cant <= 0 || $cant > $antes ) {
			wp_safe_redirect( add_query_arg( 'aviso', 'cantidad', $volver ) );
			exit;
		}
		$despues = $antes - $cant;
	}
	if ( ! isset( navit_inv_motivos()[ $motivo ] ) ) {
		$motivo = 'otro';
	}
	if ( $despues === $antes ) {
		wp_safe_redirect( add_query_arg( 'aviso', 'igual', $volver ) );
		exit;
	}

	wc_update_product_stock( $p, $despues, 'set' );

	$u    = wp_get_current_user();
	$movs = navit_inv_movimientos();
	array_unshift( $movs, array(
		'fecha'   => current_time( 'mysql' ),
		'usuario' => $u ? $u->display_name : '',
		'id'      => $p->get_id(),
		'nombre'  => $p->get_name(),
		'sku'     => $p->get_sku(),
		'tipo'    => 'conteo' === $tipo ? 'conteo' : 'merma',
		'cambio'  => $despues - $antes,
		'antes'   => $antes,
		'despues' => $despues,
		'motivo'  => $motivo,
		'nota'    => $nota,
		'costo'   => (float) $p->get_meta( NAVIT_ADMIN_COSTO_META ),
	) );
	update_option( NAVIT_INV_MOVS, array_slice( $movs, 0, 3000 ), false );

	wp_safe_redirect( add_query_arg( 'aviso', 'ok', $volver ) );
	exit;
}

/* ------------------------------------------------------------------
 * Página
 * ------------------------------------------------------------------ */

function navit_inv_pagina() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'No tienes permiso para ver esta página.' );
	}
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- solo lectura.
	$ver   = isset( $_GET['ver'] ) ? sanitize_key( $_GET['ver'] ) : 'todos';
	$buscar = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
	$aviso = isset( $_GET['aviso'] ) ? sanitize_key( $_GET['aviso'] ) : '';
	// phpcs:enable

	$filas   = navit_inv_filas();
	$cuenta  = array( 'todos' => 0, 'agotado' => 0, 'por-agotarse' => 0, 'ok' => 0 );
	$piezas  = 0;
	$v_costo = 0;
	$v_precio = 0;
	$sin_costo = 0;
	foreach ( $filas as $f ) {
		$cuenta['todos']++;
		if ( isset( $cuenta[ $f['estado'] ] ) ) {
			$cuenta[ $f['estado'] ]++;
		}
		if ( $f['stock'] > 0 ) {
			$piezas   += $f['stock'];
			$v_costo  += $f['stock'] * $f['costo'];
			$v_precio += $f['stock'] * $f['precio'];
			if ( $f['costo'] <= 0 ) {
				$sin_costo++;
			}
		}
	}

	$visibles = array_filter( $filas, function ( $f ) use ( $ver, $buscar ) {
		if ( 'todos' !== $ver && $f['estado'] !== $ver ) {
			return false;
		}
		if ( '' !== $buscar ) {
			$txt = $f['p']->get_name() . ' ' . $f['p']->get_sku();
			return false !== mb_stripos( $txt, $buscar );
		}
		return true;
	} );
	// Agotados y por agotarse primero.
	$orden = array( 'agotado' => 0, 'por-agotarse' => 1, 'ok' => 2, 'sin-control' => 3 );
	usort( $visibles, function ( $a, $b ) use ( $orden ) {
		return array( $orden[ $a['estado'] ], $a['p']->get_name() ) <=> array( $orden[ $b['estado'] ], $b['p']->get_name() );
	} );

	$movs    = navit_inv_movimientos();
	$mes     = current_time( 'Y-m' );
	$merma_m = 0;
	$merma_p = 0;
	foreach ( $movs as $m ) {
		if ( 0 === strpos( $m['fecha'], $mes ) && $m['cambio'] < 0 ) {
			$merma_p += -$m['cambio'];
			$merma_m += -$m['cambio'] * $m['costo'];
		}
	}
	$motivos = navit_inv_motivos();
	$base    = admin_url( 'admin.php?page=navit-inventario' );
	$etq     = array( 'agotado' => 'Agotado', 'por-agotarse' => 'Por agotarse', 'ok' => 'Con existencia', 'sin-control' => 'Sin control' );
	?>
	<style>
		.nvi h1{color:#0E1D4F}
		.nvi-cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:12px;margin:14px 0}
		.nvi-card{background:#fff;border:1px solid #dcdfe8;border-top:4px solid #0E1D4F;border-radius:8px;padding:12px 14px}
		.nvi-card b{display:block;font-size:22px;color:#0E1D4F;margin-top:4px}
		.nvi-card.rojo{border-top-color:#b32d2e}.nvi-card.rojo b{color:#b32d2e}
		.nvi-card.amb{border-top-color:#F5C542}
		.nvi-card small{color:#646970}
		.nvi-tabs a{display:inline-block;padding:6px 12px;margin:0 6px 6px 0;border:1px solid #0E1D4F;border-radius:999px;text-decoration:none;color:#0E1D4F}
		.nvi-tabs a.on{background:#0E1D4F;color:#F5C542}
		.nvi table td.num,.nvi table th.num{text-align:right;white-space:nowrap}
		.nvi img.nvi-th{width:40px;height:40px;object-fit:cover;border-radius:6px;vertical-align:middle}
		.nvi-b{display:inline-block;padding:2px 9px;border-radius:999px;font-size:12px;font-weight:600}
		.nvi-b.agotado{background:#fbe9e9;color:#b32d2e}.nvi-b.por-agotarse{background:#fff4d1;color:#7a5a00}
		.nvi-b.ok{background:#e6f4ea;color:#1e6b34}.nvi-b.sin-control{background:#eee;color:#555}
		.nvi-aj{background:#fff;border:2px solid #0E1D4F;border-radius:10px;padding:14px 16px;margin:16px 0;max-width:900px}
		.nvi-aj h2{margin-top:0;color:#0E1D4F}
		.nvi-aj .fila{display:flex;flex-wrap:wrap;gap:12px;align-items:flex-end}
		.nvi-aj label{display:block;font-weight:600;margin-bottom:4px}
		.nvi-aj select,.nvi-aj input[type=number],.nvi-aj input[type=text]{min-height:36px}
		@media print{#adminmenumain,#wpadminbar,.nvi-aj,.nvi-tabs,.nvi-noprint{display:none!important}#wpcontent{margin:0!important}}
	</style>
	<div class="wrap nvi">
		<h1>Inventario</h1>
		<?php
		$avisos = array(
			'ok'       => array( 'success', 'Ajuste guardado. La existencia ya se actualizó.' ),
			'producto' => array( 'error', 'Elige un producto con existencia controlada.' ),
			'cantidad' => array( 'error', 'Revisa la cantidad: en una merma no puede ser mayor a la existencia.' ),
			'igual'    => array( 'warning', 'La existencia no cambió.' ),
		);
		if ( isset( $avisos[ $aviso ] ) ) {
			printf( '<div class="notice notice-%s is-dismissible"><p>%s</p></div>', esc_attr( $avisos[ $aviso ][0] ), esc_html( $avisos[ $aviso ][1] ) );
		}
		?>
		<div class="nvi-cards">
			<div class="nvi-card"><small>Piezas en existencia</small><b><?php echo esc_html( number_format_i18n( $piezas ) ); ?></b><small><?php echo esc_html( $cuenta['todos'] ); ?> productos</small></div>
			<div class="nvi-card"><small>Valor a costo</small><b><?php echo wp_kses_post( wc_price( $v_costo ) ); ?></b><small><?php echo $sin_costo ? esc_html( $sin_costo . ' sin costo capturado' ) : 'Todos con costo'; ?></small></div>
			<div class="nvi-card"><small>Valor a precio de venta</small><b><?php echo wp_kses_post( wc_price( $v_precio ) ); ?></b></div>
			<div class="nvi-card rojo"><small>Agotados</small><b><?php echo esc_html( $cuenta['agotado'] ); ?></b></div>
			<div class="nvi-card amb"><small>Por agotarse</small><b><?php echo esc_html( $cuenta['por-agotarse'] ); ?></b><small>quedan <?php echo esc_html( (int) get_option( 'woocommerce_notify_low_stock_amount', 2 ) ); ?> o menos</small></div>
			<div class="nvi-card"><small>Merma este mes</small><b><?php echo wp_kses_post( wc_price( $merma_m ) ); ?></b><small><?php echo esc_html( $merma_p ); ?> piezas a costo</small></div>
		</div>

		<div class="nvi-aj" id="nvi-ajuste">
			<h2>Registrar merma o ajuste</h2>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<?php wp_nonce_field( 'navit_inv_ajuste' ); ?>
				<input type="hidden" name="action" value="navit_inv_ajuste">
				<div class="fila">
					<div style="flex:2;min-width:240px">
						<label for="nvi-prod">Producto</label>
						<select id="nvi-prod" name="producto" required style="width:100%">
							<option value="">Elige…</option>
							<?php foreach ( $filas as $f ) : if ( null === $f['stock'] ) { continue; } ?>
								<option value="<?php echo esc_attr( $f['p']->get_id() ); ?>" data-stock="<?php echo esc_attr( $f['stock'] ); ?>"><?php echo esc_html( $f['p']->get_name() . ( $f['p']->get_sku() ? ' · ' . $f['p']->get_sku() : '' ) . ' (hay ' . $f['stock'] . ')' ); ?></option>
							<?php endforeach; ?>
						</select>
					</div>
					<div>
						<label for="nvi-tipo">Tipo</label>
						<select id="nvi-tipo" name="tipo">
							<option value="merma">Merma (resta piezas)</option>
							<option value="conteo">Conteo físico (fija la existencia)</option>
						</select>
					</div>
					<div>
						<label for="nvi-cant" id="nvi-cant-l">Piezas a restar</label>
						<input type="number" id="nvi-cant" name="cantidad" min="0" step="1" value="1" required style="width:110px">
					</div>
					<div id="nvi-mot-w">
						<label for="nvi-mot">Motivo</label>
						<select id="nvi-mot" name="motivo">
							<?php foreach ( $motivos as $k => $v ) : if ( 'conteo' === $k ) { continue; } ?>
								<option value="<?php echo esc_attr( $k ); ?>"><?php echo esc_html( $v ); ?></option>
							<?php endforeach; ?>
						</select>
					</div>
					<div style="flex:2;min-width:200px">
						<label for="nvi-nota">Nota (opcional)</label>
						<input type="text" id="nvi-nota" name="nota" style="width:100%" placeholder="Ej. se rompió el broche">
					</div>
					<div><button class="button button-primary" type="submit">Guardar ajuste</button></div>
				</div>
				<p class="description" id="nvi-info"></p>
			</form>
		</div>

		<form method="get" class="nvi-noprint" style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;justify-content:space-between">
			<input type="hidden" name="page" value="navit-inventario">
			<input type="hidden" name="ver" value="<?php echo esc_attr( $ver ); ?>">
			<div class="nvi-tabs">
				<?php foreach ( array( 'todos' => 'Todos', 'agotado' => 'Agotados', 'por-agotarse' => 'Por agotarse', 'ok' => 'Con existencia' ) as $k => $v ) : ?>
					<a class="<?php echo $ver === $k ? 'on' : ''; ?>" href="<?php echo esc_url( add_query_arg( array( 'ver' => $k, 's' => $buscar ), $base ) ); ?>"><?php echo esc_html( $v . ' (' . $cuenta[ $k ] . ')' ); ?></a>
				<?php endforeach; ?>
			</div>
			<div>
				<input type="search" name="s" value="<?php echo esc_attr( $buscar ); ?>" placeholder="Buscar nombre o SKU">
				<button class="button">Buscar</button>
				<button class="button" type="button" onclick="window.print()">Imprimir</button>
			</div>
		</form>

		<table class="widefat striped">
			<thead><tr>
				<th style="width:48px"></th><th>Producto</th><th>SKU</th><th>Categoría</th>
				<th class="num">Existencia</th><th>Estado</th><th class="num">Costo</th><th class="num">Precio</th><th class="num">Valor a costo</th><th class="nvi-noprint"></th>
			</tr></thead>
			<tbody>
			<?php if ( ! $visibles ) : ?>
				<tr><td colspan="10">No hay productos en esta vista.</td></tr>
			<?php endif; ?>
			<?php foreach ( $visibles as $f ) : $p = $f['p']; ?>
				<tr>
					<td><?php echo $p->get_image_id() ? wp_get_attachment_image( $p->get_image_id(), 'thumbnail', false, array( 'class' => 'nvi-th' ) ) : ''; ?></td>
					<td><a href="<?php echo esc_url( get_edit_post_link( $p->get_parent_id() ?: $p->get_id() ) ); ?>"><?php echo esc_html( $p->get_name() ); ?></a><?php echo 'publish' !== $p->get_status() ? ' <em>(' . esc_html( 'draft' === $p->get_status() ? 'borrador' : $p->get_status() ) . ')</em>' : ''; ?></td>
					<td><?php echo esc_html( $p->get_sku() ); ?></td>
					<td><?php echo esc_html( implode( ', ', $f['cats'] ) ); ?></td>
					<td class="num"><strong><?php echo null === $f['stock'] ? '—' : esc_html( $f['stock'] ); ?></strong></td>
					<td><span class="nvi-b <?php echo esc_attr( $f['estado'] ); ?>"><?php echo esc_html( $etq[ $f['estado'] ] ); ?></span></td>
					<td class="num"><?php echo $f['costo'] > 0 ? wp_kses_post( wc_price( $f['costo'] ) ) : '<em>sin costo</em>'; ?></td>
					<td class="num"><?php echo wp_kses_post( wc_price( $f['precio'] ) ); ?></td>
					<td class="num"><?php echo $f['stock'] > 0 ? wp_kses_post( wc_price( $f['stock'] * $f['costo'] ) ) : '—'; ?></td>
					<td class="nvi-noprint"><?php if ( null !== $f['stock'] ) : ?><a href="#nvi-ajuste" class="button button-small nvi-elegir" data-id="<?php echo esc_attr( $p->get_id() ); ?>">Ajustar</a><?php endif; ?></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>

		<h2 style="margin-top:28px">Historial de mermas y ajustes</h2>
		<table class="widefat striped">
			<thead><tr><th>Fecha</th><th>Producto</th><th>Tipo</th><th>Motivo</th><th class="num">Cambio</th><th class="num">Antes → después</th><th class="num">Costo</th><th>Quién</th><th>Nota</th></tr></thead>
			<tbody>
			<?php if ( ! $movs ) : ?>
				<tr><td colspan="9">Aún no hay ajustes registrados.</td></tr>
			<?php endif; ?>
			<?php foreach ( array_slice( $movs, 0, 100 ) as $m ) : ?>
				<tr>
					<td><?php echo esc_html( mysql2date( 'd/m/Y H:i', $m['fecha'] ) ); ?></td>
					<td><?php echo esc_html( $m['nombre'] . ( $m['sku'] ? ' · ' . $m['sku'] : '' ) ); ?></td>
					<td><?php echo 'conteo' === $m['tipo'] ? 'Conteo' : 'Merma'; ?></td>
					<td><?php echo esc_html( isset( $motivos[ $m['motivo'] ] ) ? $motivos[ $m['motivo'] ] : $m['motivo'] ); ?></td>
					<td class="num" style="color:<?php echo $m['cambio'] < 0 ? '#b32d2e' : '#1e6b34'; ?>"><?php echo esc_html( ( $m['cambio'] > 0 ? '+' : '' ) . $m['cambio'] ); ?></td>
					<td class="num"><?php echo esc_html( $m['antes'] . ' → ' . $m['despues'] ); ?></td>
					<td class="num"><?php echo $m['cambio'] < 0 ? wp_kses_post( wc_price( -$m['cambio'] * $m['costo'] ) ) : '—'; ?></td>
					<td><?php echo esc_html( $m['usuario'] ); ?></td>
					<td><?php echo esc_html( $m['nota'] ); ?></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	</div>
	<script>
	( function () {
		var sel = document.getElementById( 'nvi-prod' ), tipo = document.getElementById( 'nvi-tipo' ),
			cant = document.getElementById( 'nvi-cant' ), lab = document.getElementById( 'nvi-cant-l' ),
			mot = document.getElementById( 'nvi-mot-w' ), info = document.getElementById( 'nvi-info' );
		function stock() { var o = sel.options[ sel.selectedIndex ]; return o && o.dataset.stock !== undefined ? parseInt( o.dataset.stock, 10 ) : null; }
		function pinta() {
			var s = stock(), c = parseInt( cant.value, 10 ) || 0, conteo = tipo.value === 'conteo';
			lab.textContent = conteo ? 'Piezas contadas' : 'Piezas a restar';
			mot.style.display = conteo ? 'none' : '';
			cant.min = conteo ? 0 : 1;
			if ( s === null ) { info.textContent = ''; return; }
			cant.max = conteo ? '' : s;
			var d = conteo ? c : s - c;
			info.textContent = 'Existencia actual: ' + s + ' → quedará en ' + d + '.';
		}
		[ sel, tipo, cant ].forEach( function ( e ) { e.addEventListener( 'input', pinta ); e.addEventListener( 'change', pinta ); } );
		document.querySelectorAll( '.nvi-elegir' ).forEach( function ( b ) {
			b.addEventListener( 'click', function () { sel.value = b.dataset.id; pinta(); setTimeout( function () { cant.focus(); }, 50 ); } );
		} );
		document.querySelector( '.nvi-aj form' ).addEventListener( 'submit', function ( e ) {
			if ( ! window.confirm( info.textContent + '\n¿Guardar el ajuste?' ) ) { e.preventDefault(); }
		} );
		pinta();
	} )();
	</script>
	<?php
}
