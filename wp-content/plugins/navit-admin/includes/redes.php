<?php
/**
 * Navit Admin – Publicar en redes.
 *
 * Publica un producto de WooCommerce en la página de Facebook y en la cuenta
 * profesional de Instagram de Navit con la API Graph de Meta.
 */

defined( 'ABSPATH' ) || exit;

define( 'NAVIT_REDES_OPCION', 'navit_redes_config' );
define( 'NAVIT_REDES_LOG', '_navit_redes_log' );

/* ------------------------------------------------------------------
 * Configuración
 * ------------------------------------------------------------------ */

function navit_redes_config() {
	$c = get_option( NAVIT_REDES_OPCION, array() );
	return wp_parse_args( is_array( $c ) ? $c : array(), array(
		'token'     => '',
		'page_id'   => '',
		'page_name' => '',
		'ig_id'     => '',
		'ig_user'   => '',
		'version'   => 'v26.0',
		'hashtags'  => '#NavitJewelry #Joyería #Regalos',
	) );
}

function navit_redes_configurado() {
	$c = navit_redes_config();
	return '' !== $c['token'] && '' !== $c['page_id'];
}

/** Llamada a la API Graph. Devuelve el arreglo de respuesta o WP_Error. */
function navit_redes_graph( $metodo, $ruta, $params = array(), $token = null ) {
	$c   = navit_redes_config();
	$url = 'https://graph.facebook.com/' . rawurlencode( $c['version'] ) . '/' . ltrim( $ruta, '/' );
	$params['access_token'] = null === $token ? $c['token'] : $token;
	$args = array( 'timeout' => 45 );
	if ( 'GET' === $metodo ) {
		$resp = wp_remote_get( add_query_arg( array_map( 'rawurlencode', $params ), $url ), $args );
	} else {
		$args['body'] = $params;
		$resp         = wp_remote_post( $url, $args );
	}
	if ( is_wp_error( $resp ) ) {
		return $resp;
	}
	$data = json_decode( wp_remote_retrieve_body( $resp ), true );
	if ( ! is_array( $data ) ) {
		return new WP_Error( 'navit_redes', 'Respuesta no válida de Meta (HTTP ' . wp_remote_retrieve_response_code( $resp ) . ').' );
	}
	if ( isset( $data['error'] ) ) {
		$m = isset( $data['error']['message'] ) ? $data['error']['message'] : 'Error desconocido';
		return new WP_Error( 'navit_redes', $m );
	}
	return $data;
}

/* ------------------------------------------------------------------
 * Página de ajustes: Navit › Redes sociales
 * ------------------------------------------------------------------ */

add_action( 'admin_menu', 'navit_redes_menu', 20 );
function navit_redes_menu() {
	add_submenu_page( 'navit-utilidades', 'Redes sociales', 'Redes sociales', 'manage_woocommerce', 'navit-redes', 'navit_redes_pagina' );
}

add_action( 'admin_post_navit_redes_guardar', 'navit_redes_guardar' );
function navit_redes_guardar() {
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		wp_die( 'Sin permiso.' );
	}
	check_admin_referer( 'navit_redes_guardar' );
	$c     = navit_redes_config();
	$token = isset( $_POST['token'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['token'] ) ) ) : '';
	if ( '' !== $token ) {
		$c['token'] = $token;
	}
	if ( isset( $_POST['version'] ) ) {
		$v = sanitize_text_field( wp_unslash( $_POST['version'] ) );
		if ( preg_match( '/^v\d+\.\d+$/', $v ) ) {
			$c['version'] = $v;
		}
	}
	if ( isset( $_POST['hashtags'] ) ) {
		$c['hashtags'] = sanitize_text_field( wp_unslash( $_POST['hashtags'] ) );
	}
	if ( ! empty( $_POST['borrar'] ) ) {
		$c['token'] = $c['page_id'] = $c['page_name'] = $c['ig_id'] = $c['ig_user'] = '';
	}

	$aviso = 'guardado';
	if ( '' !== $c['token'] ) {
		// Detecta la página y su Instagram a partir del token de página.
		update_option( NAVIT_REDES_OPCION, $c, false );
		$me = navit_redes_graph( 'GET', 'me', array( 'fields' => 'id,name,instagram_business_account{id,username}' ) );
		if ( is_wp_error( $me ) ) {
			$aviso = 'error:' . $me->get_error_message();
		} else {
			$c['page_id']   = isset( $me['id'] ) ? $me['id'] : '';
			$c['page_name'] = isset( $me['name'] ) ? $me['name'] : '';
			$c['ig_id']     = isset( $me['instagram_business_account']['id'] ) ? $me['instagram_business_account']['id'] : '';
			$c['ig_user']   = isset( $me['instagram_business_account']['username'] ) ? $me['instagram_business_account']['username'] : '';
		}
	}
	update_option( NAVIT_REDES_OPCION, $c, false );
	wp_safe_redirect( add_query_arg( array( 'page' => 'navit-redes', 'aviso' => rawurlencode( $aviso ) ), admin_url( 'admin.php' ) ) );
	exit;
}

function navit_redes_pagina() {
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		wp_die( 'Sin permiso.' );
	}
	$c     = navit_redes_config();
	$aviso = isset( $_GET['aviso'] ) ? sanitize_text_field( wp_unslash( $_GET['aviso'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	?>
	<div class="wrap">
		<h1>Redes sociales</h1>
		<?php if ( 'guardado' === $aviso ) : ?>
			<div class="notice notice-success"><p>Ajustes guardados.</p></div>
		<?php elseif ( 0 === strpos( $aviso, 'error:' ) ) : ?>
			<div class="notice notice-error"><p>Meta respondió: <?php echo esc_html( substr( $aviso, 6 ) ); ?></p></div>
		<?php endif; ?>

		<h2>Estado de la conexión</h2>
		<table class="widefat striped" style="max-width:640px">
			<tbody>
				<tr><th>Página de Facebook</th><td><?php echo $c['page_id'] ? '✅ ' . esc_html( $c['page_name'] . ' (' . $c['page_id'] . ')' ) : '❌ Sin conectar'; ?></td></tr>
				<tr><th>Instagram</th><td><?php echo $c['ig_id'] ? '✅ @' . esc_html( $c['ig_user'] . ' (' . $c['ig_id'] . ')' ) : '❌ Sin conectar (la cuenta debe ser profesional y estar vinculada a la página)'; ?></td></tr>
				<tr><th>Token</th><td><?php echo $c['token'] ? 'Guardado (termina en …' . esc_html( substr( $c['token'], -6 ) ) . ')' : 'Sin token'; ?></td></tr>
			</tbody>
		</table>

		<h2>Configurar</h2>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<?php wp_nonce_field( 'navit_redes_guardar' ); ?>
			<input type="hidden" name="action" value="navit_redes_guardar">
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="navit-token">Token de acceso de la página</label></th>
					<td>
						<input type="password" id="navit-token" name="token" class="large-text" autocomplete="off" placeholder="<?php echo $c['token'] ? 'Déjalo vacío para conservar el actual' : 'Pega aquí el token de la página de Facebook'; ?>">
						<p class="description">Token de página de larga duración con los permisos pages_manage_posts, pages_read_engagement, instagram_basic e instagram_content_publish. Al guardar se detectan solos la página y su Instagram.</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="navit-hashtags">Hashtags</label></th>
					<td><input type="text" id="navit-hashtags" name="hashtags" class="large-text" value="<?php echo esc_attr( $c['hashtags'] ); ?>"></td>
				</tr>
				<tr>
					<th scope="row"><label for="navit-version">Versión de la API</label></th>
					<td><input type="text" id="navit-version" name="version" class="small-text" value="<?php echo esc_attr( $c['version'] ); ?>"></td>
				</tr>
			</table>
			<?php submit_button( 'Guardar y probar conexión' ); ?>
			<?php if ( $c['token'] ) : ?>
				<p><label><input type="checkbox" name="borrar" value="1"> Desconectar y borrar el token</label></p>
			<?php endif; ?>
		</form>
	</div>
	<?php
}

/* ------------------------------------------------------------------
 * Texto e imagen de la publicación
 * ------------------------------------------------------------------ */

function navit_redes_texto( $product ) {
	$c      = navit_redes_config();
	$precio = html_entity_decode( wp_strip_all_tags( wc_price( $product->get_price() ) ), ENT_QUOTES, 'UTF-8' );
	$desc   = trim( wp_strip_all_tags( $product->get_short_description() ? $product->get_short_description() : $product->get_description() ) );
	if ( function_exists( 'mb_strlen' ) && mb_strlen( $desc ) > 400 ) {
		$desc = rtrim( mb_substr( $desc, 0, 400 ) ) . '…';
	}
	$lineas   = array( $product->get_name() );
	if ( $desc ) {
		$lineas[] = '';
		$lineas[] = $desc;
	}
	$lineas[] = '';
	$lineas[] = 'Precio: ' . $precio . ' MXN';
	$lineas[] = 'Cómpralo en ' . get_permalink( $product->get_id() );
	$lineas[] = 'Pedidos por WhatsApp: https://wa.me/529211612934';
	if ( $c['hashtags'] ) {
		$lineas[] = '';
		$lineas[] = $c['hashtags'];
	}
	return implode( "\n", $lineas );
}

/**
 * Copia JPEG de la imagen principal, entre 4:5 y 1.91:1 y máx. 1440 px de ancho,
 * como pide Instagram. Devuelve la URL pública o WP_Error.
 */
function navit_redes_imagen( $product ) {
	$img_id = $product->get_image_id();
	if ( ! $img_id ) {
		return new WP_Error( 'navit_redes', 'El producto no tiene imagen principal.' );
	}
	$ruta = get_attached_file( $img_id );
	if ( ! $ruta || ! file_exists( $ruta ) ) {
		return new WP_Error( 'navit_redes', 'No se encontró el archivo de la imagen.' );
	}
	$up      = wp_upload_dir();
	$dir     = trailingslashit( $up['basedir'] ) . 'navit/redes';
	$nombre  = 'p' . $product->get_id() . '-i' . $img_id . '-' . substr( md5( $ruta . filemtime( $ruta ) ), 0, 8 ) . '.jpg';
	$destino = $dir . '/' . $nombre;
	$url     = trailingslashit( $up['baseurl'] ) . 'navit/redes/' . $nombre;
	if ( file_exists( $destino ) ) {
		return $url;
	}
	wp_mkdir_p( $dir );
	$ed = wp_get_image_editor( $ruta );
	if ( is_wp_error( $ed ) ) {
		return $ed;
	}
	$t = $ed->get_size();
	$w = (int) $t['width'];
	$h = (int) $t['height'];
	if ( $w < 1 || $h < 1 ) {
		return new WP_Error( 'navit_redes', 'Tamaño de imagen no válido.' );
	}
	$r = $w / $h;
	if ( $r < 0.8 ) { // Más alta que 4:5: recorta arriba y abajo.
		$nh = (int) round( $w / 0.8 );
		$ed->crop( 0, (int) round( ( $h - $nh ) / 2 ), $w, $nh );
	} elseif ( $r > 1.91 ) { // Más ancha que 1.91:1: recorta los lados.
		$nw = (int) round( $h * 1.91 );
		$ed->crop( (int) round( ( $w - $nw ) / 2 ), 0, $nw, $h );
	}
	$t = $ed->get_size();
	if ( $t['width'] > 1440 ) {
		$ed->resize( 1440, null );
	}
	$ed->set_quality( 90 );
	$res = $ed->save( $destino, 'image/jpeg' );
	if ( is_wp_error( $res ) ) {
		return $res;
	}
	return $url;
}

/* ------------------------------------------------------------------
 * Publicación
 * ------------------------------------------------------------------ */

function navit_redes_publicar_facebook( $img_url, $texto ) {
	$c = navit_redes_config();
	$r = navit_redes_graph( 'POST', $c['page_id'] . '/photos', array( 'url' => $img_url, 'caption' => $texto, 'published' => 'true' ) );
	if ( is_wp_error( $r ) ) {
		return $r;
	}
	$post_id = isset( $r['post_id'] ) ? $r['post_id'] : ( isset( $r['id'] ) ? $r['id'] : '' );
	return array( 'id' => $post_id, 'url' => $post_id ? 'https://www.facebook.com/' . $post_id : '' );
}

function navit_redes_publicar_instagram( $img_url, $texto ) {
	$c = navit_redes_config();
	if ( '' === $c['ig_id'] ) {
		return new WP_Error( 'navit_redes', 'Instagram no está conectado.' );
	}
	$cont = navit_redes_graph( 'POST', $c['ig_id'] . '/media', array( 'image_url' => $img_url, 'caption' => $texto ) );
	if ( is_wp_error( $cont ) ) {
		return $cont;
	}
	$cid = $cont['id'];
	for ( $i = 0; $i < 30; $i++ ) {
		$st = navit_redes_graph( 'GET', $cid, array( 'fields' => 'status_code' ) );
		if ( ! is_wp_error( $st ) && isset( $st['status_code'] ) ) {
			if ( 'FINISHED' === $st['status_code'] ) {
				break;
			}
			if ( 'ERROR' === $st['status_code'] || 'EXPIRED' === $st['status_code'] ) {
				return new WP_Error( 'navit_redes', 'Instagram no pudo procesar la imagen (' . $st['status_code'] . ').' );
			}
		}
		sleep( 2 );
	}
	$pub = null;
	for ( $j = 0; $j < 6; $j++ ) {
		$pub = navit_redes_graph( 'POST', $c['ig_id'] . '/media_publish', array( 'creation_id' => $cid ) );
		if ( ! is_wp_error( $pub ) || false === stripos( $pub->get_error_message(), 'not available' ) ) {
			break;
		}
		sleep( 5 );
	}
	if ( is_wp_error( $pub ) ) {
		return $pub;
	}
	$link = navit_redes_graph( 'GET', $pub['id'], array( 'fields' => 'permalink' ) );
	return array( 'id' => $pub['id'], 'url' => ( ! is_wp_error( $link ) && isset( $link['permalink'] ) ) ? $link['permalink'] : '' );
}

function navit_redes_registrar( $product_id, $red, $res ) {
	$log = get_post_meta( $product_id, NAVIT_REDES_LOG, true );
	$log = is_array( $log ) ? $log : array();
	array_unshift( $log, array(
		'fecha' => current_time( 'mysql' ),
		'red'   => $red,
		'ok'    => ! is_wp_error( $res ),
		'url'   => is_wp_error( $res ) ? '' : $res['url'],
		'error' => is_wp_error( $res ) ? $res->get_error_message() : '',
	) );
	update_post_meta( $product_id, NAVIT_REDES_LOG, array_slice( $log, 0, 20 ) );
}

add_action( 'wp_ajax_navit_publicar_redes', 'navit_redes_ajax' );
function navit_redes_ajax() {
	check_ajax_referer( 'navit_publicar_redes', 'nonce' );
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		wp_send_json_error( array( 'mensaje' => 'Sin permiso.' ), 403 );
	}
	@set_time_limit( 300 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
	$pid     = isset( $_POST['producto'] ) ? absint( $_POST['producto'] ) : 0;
	$product = $pid ? wc_get_product( $pid ) : null;
	if ( ! $product ) {
		wp_send_json_error( array( 'mensaje' => 'Producto no encontrado.' ) );
	}
	if ( ! navit_redes_configurado() ) {
		wp_send_json_error( array( 'mensaje' => 'Primero conecta Facebook e Instagram en Navit › Redes sociales.' ) );
	}
	if ( 'publish' !== $product->get_status() ) {
		wp_send_json_error( array( 'mensaje' => 'Publica el producto en la tienda antes de compartirlo.' ) );
	}
	if ( '' === $product->get_price() ) {
		wp_send_json_error( array( 'mensaje' => 'El producto no tiene precio.' ) );
	}
	$texto = isset( $_POST['texto'] ) ? sanitize_textarea_field( wp_unslash( $_POST['texto'] ) ) : '';
	if ( '' === $texto ) {
		$texto = navit_redes_texto( $product );
	}
	if ( function_exists( 'mb_strlen' ) && mb_strlen( $texto ) > 2200 ) {
		wp_send_json_error( array( 'mensaje' => 'El texto pasa de 2,200 caracteres, el límite de Instagram.' ) );
	}
	$redes = isset( $_POST['redes'] ) ? array_map( 'sanitize_key', (array) wp_unslash( $_POST['redes'] ) ) : array();
	$redes = array_intersect( $redes, array( 'facebook', 'instagram' ) );
	if ( empty( $redes ) ) {
		wp_send_json_error( array( 'mensaje' => 'Elige al menos una red.' ) );
	}
	$img = navit_redes_imagen( $product );
	if ( is_wp_error( $img ) ) {
		wp_send_json_error( array( 'mensaje' => $img->get_error_message() ) );
	}
	$resultados = array();
	foreach ( $redes as $red ) {
		$res = 'facebook' === $red ? navit_redes_publicar_facebook( $img, $texto ) : navit_redes_publicar_instagram( $img, function_exists( 'navit_linkbio_texto_ig' ) ? navit_linkbio_texto_ig( $texto, $product ) : $texto );
		navit_redes_registrar( $pid, $red, $res );
		$resultados[] = array(
			'red'   => 'facebook' === $red ? 'Facebook' : 'Instagram',
			'ok'    => ! is_wp_error( $res ),
			'url'   => is_wp_error( $res ) ? '' : $res['url'],
			'error' => is_wp_error( $res ) ? $res->get_error_message() : '',
		);
	}
	wp_send_json_success( array( 'resultados' => $resultados ) );
}

/* ------------------------------------------------------------------
 * Caja "Publicar en redes" en la edición del producto
 * ------------------------------------------------------------------ */

add_action( 'add_meta_boxes_product', 'navit_redes_caja' );
function navit_redes_caja() {
	add_meta_box( 'navit-redes', 'Publicar en redes', 'navit_redes_caja_html', 'product', 'side', 'high' );
}

function navit_redes_caja_html( $post ) {
	$product = wc_get_product( $post->ID );
	if ( ! $product ) {
		return;
	}
	$c = navit_redes_config();
	if ( ! navit_redes_configurado() ) {
		echo '<p>Conecta primero tus cuentas en <a href="' . esc_url( admin_url( 'admin.php?page=navit-redes' ) ) . '">Navit › Redes sociales</a>.</p>';
		return;
	}
	$log = get_post_meta( $post->ID, NAVIT_REDES_LOG, true );
	?>
	<p>
		<label><input type="checkbox" class="navit-red" value="facebook" checked> Facebook</label><br>
		<label><input type="checkbox" class="navit-red" value="instagram" <?php checked( (bool) $c['ig_id'] ); ?> <?php disabled( ! $c['ig_id'] ); ?>> Instagram<?php echo $c['ig_user'] ? ' (@' . esc_html( $c['ig_user'] ) . ')' : ''; ?></label>
	</p>
	<p><label for="navit-redes-texto"><strong>Texto</strong></label></p>
	<textarea id="navit-redes-texto" rows="9" style="width:100%"><?php echo esc_textarea( 'publish' === $product->get_status() ? navit_redes_texto( $product ) : '' ); ?></textarea>
	<p class="description">Se usa la imagen principal del producto. Guarda los cambios del producto antes de publicar. En Instagram el link no es clicable: ahí la línea del link se cambia sola por «toca el link en nuestra bio o entra a navit.com.mx/ig».</p>
	<p><button type="button" class="button button-primary" id="navit-redes-btn" data-producto="<?php echo esc_attr( $post->ID ); ?>" data-nonce="<?php echo esc_attr( wp_create_nonce( 'navit_publicar_redes' ) ); ?>">Publicar en redes</button></p>
	<div id="navit-redes-res"></div>
	<?php if ( is_array( $log ) && $log ) : ?>
		<p><strong>Historial</strong></p>
		<ul style="margin:0">
			<?php foreach ( array_slice( $log, 0, 5 ) as $l ) : ?>
				<li><?php echo esc_html( mysql2date( 'd/m/Y H:i', $l['fecha'] ) . ' · ' . ucfirst( $l['red'] ) . ' · ' ); ?>
					<?php if ( $l['ok'] ) : ?>
						<?php echo $l['url'] ? '<a href="' . esc_url( $l['url'] ) . '" target="_blank" rel="noopener">publicado</a>' : 'publicado'; ?>
					<?php else : ?>
						<span style="color:#b32d2e"><?php echo esc_html( 'error: ' . $l['error'] ); ?></span>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>
	<script>
	( function () {
		var btn = document.getElementById( 'navit-redes-btn' );
		if ( ! btn ) { return; }
		btn.addEventListener( 'click', function () {
			var redes = Array.prototype.slice.call( document.querySelectorAll( '#navit-redes .navit-red:checked' ) ).map( function ( c ) { return c.value; } );
			var out = document.getElementById( 'navit-redes-res' );
			if ( ! redes.length ) { out.textContent = 'Elige al menos una red.'; return; }
			if ( ! window.confirm( '¿Publicar este producto ahora en ' + redes.join( ' e ' ) + '?' ) ) { return; }
			var datos = new FormData();
			datos.append( 'action', 'navit_publicar_redes' );
			datos.append( 'nonce', btn.dataset.nonce );
			datos.append( 'producto', btn.dataset.producto );
			datos.append( 'texto', document.getElementById( 'navit-redes-texto' ).value );
			redes.forEach( function ( r ) { datos.append( 'redes[]', r ); } );
			btn.disabled = true;
			out.textContent = 'Publicando… puede tardar hasta un minuto.';
			fetch( window.ajaxurl, { method: 'POST', credentials: 'same-origin', body: datos } )
				.then( function ( r ) { return r.json(); } )
				.then( function ( r ) {
					out.textContent = '';
					if ( ! r.success ) { out.textContent = '❌ ' + ( r.data && r.data.mensaje ? r.data.mensaje : 'Error' ); return; }
					r.data.resultados.forEach( function ( x ) {
						var p = document.createElement( 'p' );
						if ( x.ok ) {
							p.textContent = '✅ ' + x.red + ': publicado ';
							if ( x.url ) { var a = document.createElement( 'a' ); a.href = x.url; a.target = '_blank'; a.rel = 'noopener'; a.textContent = 'ver'; p.appendChild( a ); }
						} else {
							p.textContent = '❌ ' + x.red + ': ' + x.error;
						}
						out.appendChild( p );
					} );
				} )
				.catch( function () { out.textContent = '❌ No se pudo contactar al servidor.'; } )
				.finally( function () { btn.disabled = false; } );
		} );
	} )();
	</script>
	<?php
}

/* Acceso rápido desde la lista de productos. */
add_filter( 'post_row_actions', 'navit_redes_accion_lista', 10, 2 );
function navit_redes_accion_lista( $acciones, $post ) {
	if ( 'product' === $post->post_type && 'publish' === $post->post_status && current_user_can( 'manage_woocommerce' ) ) {
		$acciones['navit_redes'] = '<a href="' . esc_url( get_edit_post_link( $post->ID ) . '#navit-redes' ) . '">Publicar en redes</a>';
	}
	return $acciones;
}
