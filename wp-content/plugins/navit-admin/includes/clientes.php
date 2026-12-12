<?php
/**
 * Navit Admin → Clientes.
 * Lista de clientes armada desde los pedidos (registrados y sin cuenta), su historial de compras
 * y sus datos para facturar (los del checkout "Requiero factura" o capturados aquí).
 * Clave de cliente: u{ID} si tiene cuenta, e:{correo} o t:{teléfono} si compró sin cuenta.
 */
defined( 'ABSPATH' ) || exit;

define( 'NAVIT_CLI_FISCAL', 'navit_clientes_fiscal' );

function navit_cli_regimenes() {
	return array( '605' => '605 Sueldos y salarios', '612' => '612 Personas físicas con actividad empresarial y profesional', '626' => '626 Régimen Simplificado de Confianza (RESICO)', '606' => '606 Arrendamiento', '601' => '601 General de ley personas morales', '603' => '603 Personas morales con fines no lucrativos', '616' => '616 Sin obligaciones fiscales', '621' => '621 Incorporación fiscal' );
}
function navit_cli_usos() {
	return array( 'G03' => 'G03 Gastos en general', 'G01' => 'G01 Adquisición de mercancías', 'S01' => 'S01 Sin efectos fiscales', 'CP01' => 'CP01 Pagos' );
}

function navit_cli_tel( $t ) {
	$d = preg_replace( '/\D+/', '', (string) $t );
	return strlen( $d ) > 10 ? substr( $d, -10 ) : $d;
}

/** Clave estable del cliente de un pedido. */
function navit_cli_clave_pedido( $o ) {
	$uid = (int) $o->get_customer_id();
	// Si el pedido quedó a nombre de alguien del equipo (vendió con su sesión), se agrupa por los datos del cliente.
	if ( $uid && ! user_can( $uid, 'manage_woocommerce' ) && ! user_can( $uid, 'navit_vender' ) ) {
		return 'u' . $uid;
	}
	if ( $uid && $uid === (int) get_option( 'navit_cliente_publico_general' ) ) {
		return 'u' . $uid;
	}
	$e = strtolower( trim( $o->get_billing_email() ) );
	if ( $e ) {
		return 'e:' . $e;
	}
	$t = navit_cli_tel( $o->get_billing_phone() );
	if ( $t ) {
		return 't:' . $t;
	}
	return '';
}

/** Datos fiscales que trae un pedido (campos del checkout "Requiero factura"). */
function navit_cli_fiscal_pedido( $o ) {
	$f = array(
		'rfc'    => (string) $o->get_meta( '_wc_other/navit/rfc' ),
		'razon'  => (string) $o->get_meta( '_wc_other/navit/razon-social' ),
		'cp'     => (string) $o->get_meta( '_wc_other/navit/cp-fiscal' ),
		'regimen'=> (string) $o->get_meta( '_wc_other/navit/regimen' ),
		'uso'    => (string) $o->get_meta( '_wc_other/navit/uso-cfdi' ),
	);
	return '' !== $f['rfc'] ? $f : null;
}

function navit_cli_canal( $o ) {
	if ( 'navit-venta-rapida' === $o->get_created_via() || 'yes' === $o->get_meta( '_navit_venta_rapida' ) ) {
		return 'Venta rápida';
	}
	if ( 'admin' === $o->get_created_via() ) {
		return 'Mostrador';
	}
	return 'Tienda en línea';
}

/** Junta todos los clientes. Devuelve [ clave => datos ]. */
function navit_cli_todos() {
	$pg      = (int) get_option( 'navit_cliente_publico_general' );
	$pagados = wc_get_is_paid_statuses();
	$pedidos = wc_get_orders( array(
		'limit'   => -1,
		'type'    => 'shop_order',
		'status'  => array_diff( array_keys( wc_get_order_statuses() ), array( 'wc-checkout-draft', 'checkout-draft' ) ),
		'orderby' => 'date',
		'order'   => 'ASC',
	) );
	$fiscal_guardado = get_option( NAVIT_CLI_FISCAL, array() );
	$res = array();
	foreach ( $pedidos as $o ) {
		$k = navit_cli_clave_pedido( $o );
		if ( '' === $k ) {
			continue;
		}
		if ( ! isset( $res[ $k ] ) ) {
			$res[ $k ] = array( 'clave' => $k, 'nombre' => '', 'correo' => '', 'tel' => '', 'pedidos' => array(), 'n' => 0, 'total' => 0, 'ultima' => null, 'fiscal' => null, 'publico' => $pg && 'u' . $pg === $k );
		}
		$c   = &$res[ $k ];
		$nom = trim( $o->get_formatted_billing_full_name() );
		if ( $nom ) { $c['nombre'] = $nom; }
		if ( $o->get_billing_email() ) { $c['correo'] = $o->get_billing_email(); }
		if ( $o->get_billing_phone() ) { $c['tel'] = $o->get_billing_phone(); }
		$fp = navit_cli_fiscal_pedido( $o );
		if ( $fp ) { $c['fiscal'] = $fp; }
		$c['pedidos'][] = $o;
		if ( in_array( $o->get_status(), $pagados, true ) ) {
			$c['n']++;
			$c['total'] += (float) $o->get_total() - (float) $o->get_total_refunded();
			$c['ultima'] = $o->get_date_created();
		}
		unset( $c );
	}
	// Clientes con cuenta que aún no compran (alta manual).
	foreach ( get_users( array( 'role__in' => array( 'customer' ), 'fields' => 'all' ) ) as $u ) {
		$k = 'u' . $u->ID;
		if ( isset( $res[ $k ] ) ) {
			continue;
		}
		$res[ $k ] = array( 'clave' => $k, 'nombre' => trim( $u->first_name . ' ' . $u->last_name ) ?: $u->display_name, 'correo' => $u->user_email, 'tel' => get_user_meta( $u->ID, 'billing_phone', true ), 'pedidos' => array(), 'n' => 0, 'total' => 0, 'ultima' => null, 'fiscal' => null, 'publico' => $pg === $u->ID );
	}
	foreach ( $res as $k => &$c ) {
		if ( 0 === strpos( $k, 'u' ) && ! $c['publico'] ) {
			$u = get_userdata( (int) substr( $k, 1 ) );
			if ( $u ) {
				if ( ! $c['nombre'] ) { $c['nombre'] = trim( $u->first_name . ' ' . $u->last_name ) ?: $u->display_name; }
				if ( ! $c['correo'] ) { $c['correo'] = $u->user_email; }
				if ( ! $c['tel'] ) { $c['tel'] = get_user_meta( $u->ID, 'billing_phone', true ); }
			}
		}
		if ( is_array( $fiscal_guardado ) && ! empty( $fiscal_guardado[ $k ]['rfc'] ) ) {
			$c['fiscal'] = $fiscal_guardado[ $k ]; // Lo capturado a mano gana.
		}
		if ( '' === $c['nombre'] ) {
			$c['nombre'] = $c['correo'] ?: $c['tel'];
		}
	}
	unset( $c );
	return $res;
}

/* ------------------------------------------------------------------
 * Guardar datos fiscales / alta de cliente
 * ------------------------------------------------------------------ */

function navit_cli_leer_fiscal() {
	// phpcs:disable WordPress.Security.NonceVerification.Missing -- se verifica antes de llamar.
	$g = function ( $n ) { return isset( $_POST[ $n ] ) ? sanitize_text_field( wp_unslash( $_POST[ $n ] ) ) : ''; };
	$f = array(
		'rfc'     => strtoupper( preg_replace( '/\s+/', '', $g( 'rfc' ) ) ),
		'razon'   => $g( 'razon' ),
		'cp'      => preg_replace( '/\D+/', '', $g( 'cp' ) ),
		'regimen' => $g( 'regimen' ),
		'uso'     => $g( 'uso' ),
		'correo_factura' => sanitize_email( $g( 'correo_factura' ) ),
	);
	// phpcs:enable
	return $f;
}

function navit_cli_validar_fiscal( $f ) {
	if ( '' === $f['rfc'] ) {
		return true;
	}
	if ( ! preg_match( '/^[A-ZÑ&]{3,4}\d{6}[A-Z0-9]{3}$/u', $f['rfc'] ) ) {
		return 'rfc';
	}
	if ( '' !== $f['cp'] && ! preg_match( '/^\d{5}$/', $f['cp'] ) ) {
		return 'cp';
	}
	return true;
}

add_action( 'admin_post_navit_cli_fiscal', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Sin permiso.' );
	}
	check_admin_referer( 'navit_cli_fiscal' );
	$k = isset( $_POST['clave'] ) ? sanitize_text_field( wp_unslash( $_POST['clave'] ) ) : '';
	$f = navit_cli_leer_fiscal();
	$v = navit_cli_validar_fiscal( $f );
	$url = add_query_arg( array( 'page' => 'navit-clientes', 'cliente' => rawurlencode( $k ) ), admin_url( 'admin.php' ) );
	if ( true !== $v ) {
		wp_safe_redirect( add_query_arg( 'aviso', $v, $url ) );
		exit;
	}
	$todo = get_option( NAVIT_CLI_FISCAL, array() );
	$todo = is_array( $todo ) ? $todo : array();
	if ( '' === $f['rfc'] ) {
		unset( $todo[ $k ] );
	} else {
		$todo[ $k ] = $f;
	}
	update_option( NAVIT_CLI_FISCAL, $todo, false );
	if ( 0 === strpos( $k, 'u' ) && isset( $_POST['tel'] ) ) {
		update_user_meta( (int) substr( $k, 1 ), 'billing_phone', sanitize_text_field( wp_unslash( $_POST['tel'] ) ) );
	}
	wp_safe_redirect( add_query_arg( 'aviso', 'ok', $url ) );
	exit;
} );

add_action( 'admin_post_navit_cli_nuevo', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Sin permiso.' );
	}
	check_admin_referer( 'navit_cli_nuevo' );
	$lista  = admin_url( 'admin.php?page=navit-clientes' );
	$nombre = isset( $_POST['nombre'] ) ? sanitize_text_field( wp_unslash( $_POST['nombre'] ) ) : '';
	$ap     = isset( $_POST['apellido'] ) ? sanitize_text_field( wp_unslash( $_POST['apellido'] ) ) : '';
	$tel    = isset( $_POST['tel'] ) ? sanitize_text_field( wp_unslash( $_POST['tel'] ) ) : '';
	$correo = isset( $_POST['correo'] ) ? sanitize_email( wp_unslash( $_POST['correo'] ) ) : '';
	$f      = navit_cli_leer_fiscal();
	if ( '' === $nombre || ( '' === $tel && '' === $correo ) ) {
		wp_safe_redirect( add_query_arg( 'aviso', 'faltan', $lista ) );
		exit;
	}
	$v = navit_cli_validar_fiscal( $f );
	if ( true !== $v ) {
		wp_safe_redirect( add_query_arg( 'aviso', $v, $lista ) );
		exit;
	}
	if ( $correo && email_exists( $correo ) ) {
		wp_safe_redirect( add_query_arg( 'aviso', 'existe', $lista ) );
		exit;
	}
	$login = sanitize_user( remove_accents( strtolower( $nombre . $ap ) ), true );
	$login = substr( preg_replace( '/[^a-z0-9]/', '', $login ), 0, 20 ) ?: 'cliente';
	$base  = $login;
	$i     = 2;
	while ( username_exists( $login ) ) {
		$login = $base . $i++;
	}
	$uid = wp_insert_user( array(
		'user_login'   => $login,
		'user_pass'    => wp_generate_password( 24 ),
		'user_email'   => $correo,
		'first_name'   => $nombre,
		'last_name'    => $ap,
		'display_name' => trim( $nombre . ' ' . $ap ),
		'role'         => 'customer',
	) );
	if ( is_wp_error( $uid ) ) {
		wp_safe_redirect( add_query_arg( 'aviso', 'error', $lista ) );
		exit;
	}
	update_user_meta( $uid, 'billing_first_name', $nombre );
	update_user_meta( $uid, 'billing_last_name', $ap );
	update_user_meta( $uid, 'billing_phone', $tel );
	update_user_meta( $uid, 'billing_email', $correo );
	if ( '' !== $f['rfc'] ) {
		$todo          = get_option( NAVIT_CLI_FISCAL, array() );
		$todo          = is_array( $todo ) ? $todo : array();
		$todo[ 'u' . $uid ] = $f;
		update_option( NAVIT_CLI_FISCAL, $todo, false );
	}
	wp_safe_redirect( add_query_arg( array( 'page' => 'navit-clientes', 'cliente' => 'u' . $uid, 'aviso' => 'creado' ), admin_url( 'admin.php' ) ) );
	exit;
} );

/* ------------------------------------------------------------------
 * Página
 * ------------------------------------------------------------------ */

function navit_cli_campos_fiscales( $f ) {
	$f = wp_parse_args( is_array( $f ) ? $f : array(), array( 'rfc' => '', 'razon' => '', 'cp' => '', 'regimen' => '', 'uso' => 'G03', 'correo_factura' => '' ) );
	?>
	<div class="nvc-grid">
		<p><label>RFC<input type="text" name="rfc" value="<?php echo esc_attr( $f['rfc'] ); ?>" maxlength="13" style="text-transform:uppercase"></label></p>
		<p class="ancho"><label>Nombre o razón social (como en su constancia)<input type="text" name="razon" value="<?php echo esc_attr( $f['razon'] ); ?>"></label></p>
		<p><label>C.P. fiscal<input type="text" name="cp" value="<?php echo esc_attr( $f['cp'] ); ?>" maxlength="5" inputmode="numeric"></label></p>
		<p class="ancho"><label>Régimen fiscal<select name="regimen"><option value="">—</option><?php foreach ( navit_cli_regimenes() as $k => $v ) { printf( '<option value="%s"%s>%s</option>', esc_attr( $k ), selected( $f['regimen'], $k, false ), esc_html( $v ) ); } ?></select></label></p>
		<p><label>Uso del CFDI<select name="uso"><?php foreach ( navit_cli_usos() as $k => $v ) { printf( '<option value="%s"%s>%s</option>', esc_attr( $k ), selected( $f['uso'], $k, false ), esc_html( $v ) ); } ?></select></label></p>
		<p><label>Correo para la factura<input type="email" name="correo_factura" value="<?php echo esc_attr( $f['correo_factura'] ); ?>"></label></p>
	</div>
	<?php
}

function navit_cli_pagina() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'No tienes permiso para ver esta página.' );
	}
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- solo lectura.
	$sel    = isset( $_GET['cliente'] ) ? sanitize_text_field( wp_unslash( $_GET['cliente'] ) ) : '';
	$buscar = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
	$aviso  = isset( $_GET['aviso'] ) ? sanitize_key( $_GET['aviso'] ) : '';
	// phpcs:enable
	$todos = navit_cli_todos();
	$base  = admin_url( 'admin.php?page=navit-clientes' );
	?>
	<style>
		.nvc h1{color:#0E1D4F}
		.nvc table td.num,.nvc table th.num{text-align:right;white-space:nowrap}
		.nvc-box{background:#fff;border:1px solid #dcdfe8;border-top:4px solid #0E1D4F;border-radius:8px;padding:14px 16px;margin:14px 0}
		.nvc-box h2{margin-top:0;color:#0E1D4F}
		.nvc-cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:12px;margin:14px 0}
		.nvc-card{background:#fff;border:1px solid #dcdfe8;border-top:4px solid #F5C542;border-radius:8px;padding:10px 14px}
		.nvc-card b{display:block;font-size:20px;color:#0E1D4F}
		.nvc-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:4px 14px}
		.nvc-grid p{margin:6px 0}.nvc-grid .ancho{grid-column:span 2}
		.nvc-grid label{display:block;font-weight:600}.nvc-grid input,.nvc-grid select{display:block;width:100%;margin-top:3px;font-weight:400}
		.nvc-tag{display:inline-block;padding:1px 8px;border-radius:999px;font-size:11px;font-weight:600;background:#e6f4ea;color:#1e6b34}
		.nvc-tag.gris{background:#eee;color:#555}
		@media(max-width:782px){.nvc-grid .ancho{grid-column:auto}}
	</style>
	<div class="wrap nvc">
	<?php
	$avisos = array(
		'ok'     => array( 'success', 'Datos guardados.' ),
		'creado' => array( 'success', 'Cliente dado de alta.' ),
		'rfc'    => array( 'error', 'El RFC no es válido. Revisa que tenga 12 o 13 caracteres.' ),
		'cp'     => array( 'error', 'El código postal fiscal debe tener 5 dígitos.' ),
		'faltan' => array( 'error', 'Escribe al menos el nombre y un teléfono o correo.' ),
		'existe' => array( 'error', 'Ya hay un cliente o usuario con ese correo.' ),
		'error'  => array( 'error', 'No se pudo dar de alta el cliente.' ),
	);
	if ( isset( $avisos[ $aviso ] ) ) {
		printf( '<div class="notice notice-%s is-dismissible"><p>%s</p></div>', esc_attr( $avisos[ $aviso ][0] ), esc_html( $avisos[ $aviso ][1] ) );
	}

	/* ---------- Detalle de un cliente ---------- */
	if ( $sel && isset( $todos[ $sel ] ) ) {
		$c       = $todos[ $sel ];
		$pagados = wc_get_is_paid_statuses();
		$prods   = array();
		foreach ( $c['pedidos'] as $o ) {
			if ( ! in_array( $o->get_status(), $pagados, true ) ) {
				continue;
			}
			foreach ( $o->get_items() as $it ) {
				$n = $it->get_name();
				$prods[ $n ] = ( isset( $prods[ $n ] ) ? $prods[ $n ] : 0 ) + $it->get_quantity();
			}
		}
		arsort( $prods );
		$prom = $c['n'] ? $c['total'] / $c['n'] : 0;
		?>
		<p><a href="<?php echo esc_url( $base ); ?>">← Todos los clientes</a></p>
		<h1><?php echo esc_html( $c['nombre'] ); ?> <?php echo $c['publico'] ? '<span class="nvc-tag gris">Ventas de mostrador</span>' : ''; ?></h1>
		<p>
			<?php echo $c['tel'] ? '📞 <a href="tel:' . esc_attr( $c['tel'] ) . '">' . esc_html( $c['tel'] ) . '</a> &nbsp; ' : ''; ?>
			<?php if ( $c['tel'] ) : ?><a href="<?php echo esc_url( 'https://wa.me/52' . navit_cli_tel( $c['tel'] ) ); ?>" target="_blank" rel="noopener">WhatsApp</a> &nbsp; <?php endif; ?>
			<?php echo $c['correo'] ? '✉️ <a href="mailto:' . esc_attr( $c['correo'] ) . '">' . esc_html( $c['correo'] ) . '</a>' : ''; ?>
			<?php echo 0 === strpos( $sel, 'u' ) && ! $c['publico'] ? ' &nbsp; <span class="nvc-tag">Con cuenta</span>' : ' &nbsp; <span class="nvc-tag gris">Sin cuenta</span>'; ?>
		</p>
		<div class="nvc-cards">
			<div class="nvc-card">Compras<b><?php echo esc_html( $c['n'] ); ?></b></div>
			<div class="nvc-card">Total comprado<b><?php echo wp_kses_post( wc_price( $c['total'] ) ); ?></b></div>
			<div class="nvc-card">Ticket promedio<b><?php echo wp_kses_post( wc_price( $prom ) ); ?></b></div>
			<div class="nvc-card">Última compra<b><?php echo $c['ultima'] ? esc_html( $c['ultima']->date_i18n( 'd/m/Y' ) ) : '—'; ?></b></div>
		</div>

		<?php if ( ! $c['publico'] ) : ?>
		<div class="nvc-box">
			<h2>Datos para facturar</h2>
			<?php if ( ! $c['fiscal'] ) : ?><p class="description">Aún no tiene datos fiscales. Si los pidió en el checkout ("Requiero factura") aparecen solos; también puedes capturarlos aquí.</p><?php endif; ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<?php wp_nonce_field( 'navit_cli_fiscal' ); ?>
				<input type="hidden" name="action" value="navit_cli_fiscal">
				<input type="hidden" name="clave" value="<?php echo esc_attr( $sel ); ?>">
				<?php navit_cli_campos_fiscales( $c['fiscal'] ); ?>
				<?php if ( 0 === strpos( $sel, 'u' ) ) : ?>
					<p style="max-width:300px"><label><strong>Teléfono</strong><br><input type="text" name="tel" value="<?php echo esc_attr( $c['tel'] ); ?>" style="width:100%"></label></p>
				<?php endif; ?>
				<p><button class="button button-primary">Guardar datos</button>
				<?php if ( $c['fiscal'] ) : ?>
					<button type="button" class="button" id="nvc-copiar">Copiar datos fiscales</button>
				<?php endif; ?></p>
			</form>
		</div>
		<?php endif; ?>

		<?php if ( $prods ) : ?>
		<div class="nvc-box">
			<h2>Lo que más compra</h2>
			<p><?php echo esc_html( implode( ' · ', array_map( function ( $n, $q ) { return $n . ' (' . $q . ')'; }, array_keys( array_slice( $prods, 0, 8, true ) ), array_slice( $prods, 0, 8, true ) ) ) ); ?></p>
		</div>
		<?php endif; ?>

		<h2>Historial de compras</h2>
		<table class="widefat striped">
			<thead><tr><th>Pedido</th><th>Fecha</th><th>Canal</th><th>Artículos</th><th>Estado</th><th>Factura</th><th class="num">Total</th></tr></thead>
			<tbody>
			<?php if ( ! $c['pedidos'] ) : ?><tr><td colspan="7">Aún no tiene compras.</td></tr><?php endif; ?>
			<?php foreach ( array_reverse( $c['pedidos'] ) as $o ) :
				$arts = array();
				foreach ( $o->get_items() as $it ) { $arts[] = $it->get_quantity() . '× ' . $it->get_name(); }
				?>
				<tr>
					<td><a href="<?php echo esc_url( $o->get_edit_order_url() ); ?>">#<?php echo esc_html( $o->get_order_number() ); ?></a></td>
					<td><?php echo $o->get_date_created() ? esc_html( $o->get_date_created()->date_i18n( 'd/m/Y H:i' ) ) : ''; ?></td>
					<td><?php echo esc_html( navit_cli_canal( $o ) ); ?></td>
					<td><?php echo esc_html( implode( ', ', $arts ) ); ?></td>
					<td><?php echo esc_html( wc_get_order_status_name( $o->get_status() ) ); ?></td>
					<td><?php echo navit_cli_fiscal_pedido( $o ) ? 'Solicitada' : '—'; ?></td>
					<td class="num"><?php echo wp_kses_post( $o->get_formatted_order_total() ); ?></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		<?php if ( $c['fiscal'] ) :
			$r = navit_cli_regimenes();
			$us = navit_cli_usos();
			$txt = "RFC: {$c['fiscal']['rfc']}\nRazón social: {$c['fiscal']['razon']}\nC.P. fiscal: {$c['fiscal']['cp']}\nRégimen: " . ( isset( $r[ $c['fiscal']['regimen'] ] ) ? $r[ $c['fiscal']['regimen'] ] : $c['fiscal']['regimen'] ) . "\nUso CFDI: " . ( isset( $us[ $c['fiscal']['uso'] ] ) ? $us[ $c['fiscal']['uso'] ] : $c['fiscal']['uso'] ) . ( ! empty( $c['fiscal']['correo_factura'] ) ? "\nCorreo: {$c['fiscal']['correo_factura']}" : '' );
			?>
		<script>
		( function () {
			var b = document.getElementById( 'nvc-copiar' ); if ( ! b ) { return; }
			b.addEventListener( 'click', function () {
				navigator.clipboard.writeText( <?php echo wp_json_encode( $txt ); ?> ).then( function () { b.textContent = 'Copiado ✓'; } );
			} );
		} )();
		</script>
		<?php endif; ?>
	</div>
		<?php
		return;
	}

	/* ---------- Lista ---------- */
	$lista = array_filter( $todos, function ( $c ) use ( $buscar ) {
		if ( '' === $buscar ) {
			return true;
		}
		$t = $c['nombre'] . ' ' . $c['correo'] . ' ' . $c['tel'] . ' ' . ( $c['fiscal'] ? $c['fiscal']['rfc'] . ' ' . $c['fiscal']['razon'] : '' );
		return false !== mb_stripos( $t, $buscar ) || ( preg_match( '/\d{4,}/', $buscar ) && false !== strpos( navit_cli_tel( $c['tel'] ), navit_cli_tel( $buscar ) ) );
	} );
	uasort( $lista, function ( $a, $b ) {
		if ( $a['publico'] !== $b['publico'] ) {
			return $a['publico'] ? 1 : -1;
		}
		return $b['total'] <=> $a['total'];
	} );
	$n_cli = 0;
	$n_fis = 0;
	$tot   = 0;
	foreach ( $todos as $c ) {
		if ( $c['publico'] ) { continue; }
		$n_cli++;
		$tot += $c['total'];
		if ( $c['fiscal'] ) { $n_fis++; }
	}
	?>
		<h1 class="wp-heading-inline">Clientes</h1>
		<a href="#nvc-nuevo" class="page-title-action" onclick="document.getElementById('nvc-nuevo').open=true">Agregar cliente</a>
		<div class="nvc-cards">
			<div class="nvc-card">Clientes<b><?php echo esc_html( $n_cli ); ?></b></div>
			<div class="nvc-card">Con datos para facturar<b><?php echo esc_html( $n_fis ); ?></b></div>
			<div class="nvc-card">Compras de clientes identificados<b><?php echo wp_kses_post( wc_price( $tot ) ); ?></b></div>
		</div>

		<details class="nvc-box" id="nvc-nuevo">
			<summary style="cursor:pointer;font-weight:700;color:#0E1D4F">Agregar cliente</summary>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-top:10px">
				<?php wp_nonce_field( 'navit_cli_nuevo' ); ?>
				<input type="hidden" name="action" value="navit_cli_nuevo">
				<div class="nvc-grid">
					<p><label>Nombre *<input type="text" name="nombre" required></label></p>
					<p><label>Apellidos<input type="text" name="apellido"></label></p>
					<p><label>Teléfono<input type="tel" name="tel"></label></p>
					<p><label>Correo<input type="email" name="correo"></label></p>
				</div>
				<p class="description">Datos para facturar (opcional):</p>
				<?php navit_cli_campos_fiscales( array() ); ?>
				<p><button class="button button-primary">Dar de alta</button> <span class="description">Se crea como cliente sin acceso al panel; no se le manda correo.</span></p>
			</form>
		</details>

		<form method="get" style="margin:10px 0;text-align:right">
			<input type="hidden" name="page" value="navit-clientes">
			<input type="search" name="s" value="<?php echo esc_attr( $buscar ); ?>" placeholder="Nombre, teléfono, correo o RFC">
			<button class="button">Buscar</button>
		</form>
		<table class="widefat striped">
			<thead><tr><th>Cliente</th><th>Teléfono</th><th>Correo</th><th>Factura</th><th class="num">Compras</th><th class="num">Total comprado</th><th>Última compra</th></tr></thead>
			<tbody>
			<?php if ( ! $lista ) : ?><tr><td colspan="7">No hay clientes<?php echo $buscar ? ' con esa búsqueda' : ' todavía'; ?>.</td></tr><?php endif; ?>
			<?php foreach ( $lista as $k => $c ) : ?>
				<tr>
					<td><a href="<?php echo esc_url( add_query_arg( 'cliente', rawurlencode( $k ), $base ) ); ?>"><strong><?php echo esc_html( $c['nombre'] ); ?></strong></a><?php echo $c['publico'] ? ' <span class="nvc-tag gris">Mostrador</span>' : ''; ?></td>
					<td><?php echo esc_html( $c['publico'] ? '' : $c['tel'] ); ?></td>
					<td><?php echo esc_html( $c['publico'] ? '' : $c['correo'] ); ?></td>
					<td><?php echo $c['fiscal'] ? '<span class="nvc-tag">' . esc_html( $c['fiscal']['rfc'] ) . '</span>' : '—'; ?></td>
					<td class="num"><?php echo esc_html( $c['n'] ); ?></td>
					<td class="num"><?php echo wp_kses_post( wc_price( $c['total'] ) ); ?></td>
					<td><?php echo $c['ultima'] ? esc_html( $c['ultima']->date_i18n( 'd/m/Y' ) ) : '—'; ?></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		<p class="description">Los clientes salen de los pedidos: con cuenta, por correo o por teléfono. "Público en general" junta las ventas de mostrador sin datos.</p>
	</div>
	<?php
}
