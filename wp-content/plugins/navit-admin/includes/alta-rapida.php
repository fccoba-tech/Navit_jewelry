<?php
/**
 * Navit Admin → Alta rápida de producto.
 * 1) Subes o tomas la foto. 2) La IA (Claude) propone nombre, material, categorías y descripciones
 * con la convención de alta de Navit. 3) Revisas precio, costo y existencia y se crea el producto.
 * 4) Se publica en Facebook e Instagram con el flujo de "Publicar en redes" (redes.php).
 */
defined( 'ABSPATH' ) || exit;

define( 'NAVIT_IA_OPCION', 'navit_ia_config' );

function navit_ia_config() {
	$c = get_option( NAVIT_IA_OPCION, array() );
	return wp_parse_args( is_array( $c ) ? $c : array(), array(
		'clave'  => '',
		'modelo' => 'claude-opus-5-5',
	) );
}

/* ------------------------------------------------------------------
 * Datos de apoyo
 * ------------------------------------------------------------------ */

function navit_alta_materiales() {
	$t = get_terms( array( 'taxonomy' => 'pa_material', 'hide_empty' => false ) );
	return is_wp_error( $t ) ? array() : $t;
}

/** Categorías como "id: Padre › Hija" para la IA. */
function navit_alta_cats_texto() {
	$cats = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false ) );
	if ( is_wp_error( $cats ) ) {
		return '';
	}
	$por_id = array();
	foreach ( $cats as $c ) {
		$por_id[ $c->term_id ] = $c;
	}
	$lin = array();
	foreach ( $cats as $c ) {
		if ( 'sin-categoria' === $c->slug || 'uncategorized' === $c->slug ) {
			continue;
		}
		$n = $c->name;
		if ( $c->parent && isset( $por_id[ $c->parent ] ) ) {
			$n = $por_id[ $c->parent ]->name . ' › ' . $n;
		}
		$lin[] = $c->term_id . ': ' . $n;
	}
	sort( $lin );
	return implode( "\n", $lin );
}

function navit_alta_cat_id( $slug ) {
	$t = get_term_by( 'slug', $slug, 'product_cat' );
	return $t ? (int) $t->term_id : 0;
}

/** Clave de tipo para el SKU según la categoría principal. */
function navit_alta_tipo_sku( $cat_ids ) {
	$mapa = array( 'juego' => 'SET', 'set' => 'SET', 'collar' => 'COL', 'arete' => 'ARE', 'pulso' => 'PUL', 'pulsera' => 'PUL', 'anillo' => 'ANI', 'dije' => 'DIJ', 'cadena' => 'CAD', 'peluche' => 'PEL', 'taza' => 'TAZ', 'caja' => 'EMP', 'bolsa' => 'EMP', 'reloj' => 'REL' );
	foreach ( (array) $cat_ids as $id ) {
		$t = get_term( (int) $id, 'product_cat' );
		while ( $t && ! is_wp_error( $t ) ) {
			foreach ( $mapa as $k => $v ) {
				if ( false !== strpos( $t->slug, $k ) ) {
					return $v;
				}
			}
			$t = $t->parent ? get_term( $t->parent, 'product_cat' ) : null;
		}
	}
	return 'GEN';
}

function navit_alta_sku_libre( $base ) {
	$base = strtoupper( preg_replace( '/[^A-Za-z0-9\-]/', '', $base ) );
	$base = preg_replace( '/-\d{3}$/', '', $base );
	for ( $i = 1; $i < 1000; $i++ ) {
		$sku = $base . '-' . str_pad( (string) $i, 3, '0', STR_PAD_LEFT );
		if ( ! wc_get_product_id_by_sku( $sku ) ) {
			return $sku;
		}
	}
	return $base . '-' . wp_rand( 100, 999 );
}

/* ------------------------------------------------------------------
 * Ajustes de IA
 * ------------------------------------------------------------------ */

add_action( 'admin_post_navit_alta_config', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Sin permiso.' );
	}
	check_admin_referer( 'navit_alta_config' );
	$c = navit_ia_config();
	$k = isset( $_POST['clave'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['clave'] ) ) ) : '';
	if ( '' !== $k ) {
		$c['clave'] = $k;
	}
	if ( ! empty( $_POST['borrar'] ) ) {
		$c['clave'] = '';
	}
	$m = isset( $_POST['modelo'] ) ? sanitize_text_field( wp_unslash( $_POST['modelo'] ) ) : '';
	if ( preg_match( '/^claude-[a-z0-9\-]+$/', $m ) ) {
		$c['modelo'] = $m;
	}
	update_option( NAVIT_IA_OPCION, $c, false );
	wp_safe_redirect( admin_url( 'admin.php?page=navit-alta-rapida&ia=guardado' ) );
	exit;
} );

/* ------------------------------------------------------------------
 * AJAX: subir foto
 * ------------------------------------------------------------------ */

add_action( 'wp_ajax_navit_alta_subir', function () {
	check_ajax_referer( 'navit_alta', 'nonce' );
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( array( 'mensaje' => 'Sin permiso.' ), 403 );
	}
	if ( empty( $_FILES['foto'] ) ) {
		wp_send_json_error( array( 'mensaje' => 'No llegó la foto.' ) );
	}
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';
	$id = media_handle_upload( 'foto', 0, array(), array( 'test_form' => false, 'mimes' => array( 'jpg|jpeg|jpe' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp', 'heic' => 'image/heic' ) ) );
	if ( is_wp_error( $id ) ) {
		wp_send_json_error( array( 'mensaje' => 'No se pudo subir: ' . $id->get_error_message() ) );
	}
	$img = wp_get_attachment_image_src( $id, 'medium_large' );
	wp_send_json_success( array( 'id' => $id, 'url' => $img ? $img[0] : wp_get_attachment_url( $id ) ) );
} );

/* ------------------------------------------------------------------
 * AJAX: la IA llena los datos
 * ------------------------------------------------------------------ */

function navit_alta_imagen_b64( $att_id ) {
	$ruta = get_attached_file( $att_id );
	if ( ! $ruta || ! file_exists( $ruta ) ) {
		return new WP_Error( 'navit_ia', 'No se encontró el archivo de la foto.' );
	}
	$ed = wp_get_image_editor( $ruta );
	if ( is_wp_error( $ed ) ) {
		return $ed;
	}
	$t = $ed->get_size();
	if ( max( $t['width'], $t['height'] ) > 1568 ) {
		$ed->resize( 1568, 1568 );
	}
	$ed->set_quality( 85 );
	$tmp = wp_tempnam( 'navit-ia' ) . '.jpg';
	$r   = $ed->save( $tmp, 'image/jpeg' );
	if ( is_wp_error( $r ) ) {
		return $r;
	}
	$b64 = base64_encode( file_get_contents( $r['path'] ) ); // phpcs:ignore
	@unlink( $r['path'] ); // phpcs:ignore
	return $b64;
}

function navit_alta_ia( $att_id, $nota ) {
	$c = navit_ia_config();
	if ( '' === $c['clave'] ) {
		return new WP_Error( 'navit_ia', 'Falta la clave de la API de Claude (abajo, en "Ajustes de la IA").' );
	}
	$b64 = navit_alta_imagen_b64( $att_id );
	if ( is_wp_error( $b64 ) ) {
		return $b64;
	}
	$materiales = wp_list_pluck( navit_alta_materiales(), 'name' );

	$sistema = 'Eres quien da de alta los productos de Navit Jewelry & Gifts, una tienda de joyería y regalos en Mérida, Yucatán. '
		. 'Escribes en español de México, cálido y claro, sin exagerar ni inventar datos que no se ven en la foto. '
		. 'Reglas de la tienda: el material se llama tal cual ("Chapa de oro", "Acero inoxidable", "Plata", "Rodio"); nunca escribas "Plata 925". '
		. 'Si no puedes saber el material por la foto, usa el que diga la nota de la tienda; si no hay nota, elige el más probable de la lista.';

	$pedido = "Mira la foto del artículo y propón sus datos para la tienda en línea.\n\n"
		. 'Nota de la tienda: ' . ( '' !== $nota ? $nota : '(ninguna)' ) . "\n\n"
		. 'Materiales existentes: ' . implode( ', ', $materiales ) . "\n\n"
		. "Categorías (id: nombre). Elige la categoría del tipo de pieza y su subcategoría si aplica; agrega siempre Regalos y Para ella (o Para él si es claramente para hombre):\n"
		. navit_alta_cats_texto() . "\n\n"
		. "Convención:\n"
		. "- nombre_base: nombre corto y descriptivo SIN el material, p. ej. \"Collar Largo de Cuadros\" o \"Set Collar y Aretes de Esferas\".\n"
		. "- clave_sku: 3 letras mayúsculas que identifiquen el diseño (p. ej. CUA para cuadros, GAT para gatito).\n"
		. "- descripcion_corta: 1 o 2 frases para la ficha del producto.\n"
		. "- descripcion_larga: HTML simple: un párrafo <p> de presentación, luego <h3>Características</h3><ul> con material, tipo de pieza, diseño y medidas solo si se ven o vienen en la nota, y <h3>Cuidados</h3><ul> con 3 o 4 cuidados propios del material.\n"
		. "- linea_dorada: opcional, 1 a 3 palabras del nombre que lucen en letra manuscrita dorada (p. ej. \"Pavo Real\", \"Decorativo\"); si se usa, quítalas de titulo_pieza. Puede ir vacía.\n"
		. "- titulo_pieza: el nombre para la imagen publicitaria, corto (máx. 4 palabras), sin material.\n"
		. "- vinetas: 3 o 4 beneficios cortos (máx. 38 caracteres cada uno) para la imagen, con un ícono de la lista.\n"
		. "- fondo: el fondo que mejor luce el artículo: satin-crema (joyería dorada), satin-champan (regalos para ella, tonos rosados), marmol (plata o acero, minimalista), satin-azul (piezas elegantes o de noche), terciopelo (piezas con brillo o pedrería), navidad (artículos navideños).\n"
		. "- gancho: 2 o 3 frases cálidas para la publicación de Facebook e Instagram, con 1 o 2 emojis, sin precio, sin links y sin hashtags.\n"
		. "- hashtags: 4 a 6 hashtags propios del artículo (sin repetir #NavitJewelry).\n"
		. "- faltan: preguntas cortas para la tienda sobre datos que no puedes saber con certeza y hacen falta (sobre todo el material si la nota no lo dice y no es evidente). Vacía si no falta nada.\n";

	$schema = array(
		'type'                 => 'object',
		'properties'           => array(
			'nombre_base'       => array( 'type' => 'string' ),
			'material'          => array( 'type' => 'string' ),
			'categorias'        => array( 'type' => 'array', 'items' => array( 'type' => 'integer' ) ),
			'clave_sku'         => array( 'type' => 'string' ),
			'descripcion_corta' => array( 'type' => 'string' ),
			'descripcion_larga' => array( 'type' => 'string' ),
			'titulo_pieza'      => array( 'type' => 'string' ),
			'linea_dorada'      => array( 'type' => 'string' ),
			'vinetas'           => array(
				'type'  => 'array',
				'items' => array(
					'type'                 => 'object',
					'properties'           => array(
						'icono' => array( 'type' => 'string', 'enum' => array( 'diamante', 'brillo', 'corazon', 'regalo', 'estrella', 'copo', 'casa', 'anillo', 'flor', 'escudo' ) ),
						'texto' => array( 'type' => 'string' ),
					),
					'required'             => array( 'icono', 'texto' ),
					'additionalProperties' => false,
				),
			),
			'fondo'             => array( 'type' => 'string', 'enum' => array( 'satin-crema', 'satin-champan', 'marmol', 'satin-azul', 'terciopelo', 'navidad' ) ),
			'gancho'            => array( 'type' => 'string' ),
			'hashtags'          => array( 'type' => 'array', 'items' => array( 'type' => 'string' ) ),
			'faltan'            => array( 'type' => 'array', 'items' => array( 'type' => 'string' ) ),
		),
		'required'             => array( 'nombre_base', 'material', 'categorias', 'clave_sku', 'descripcion_corta', 'descripcion_larga', 'titulo_pieza', 'linea_dorada', 'vinetas', 'fondo', 'gancho', 'hashtags', 'faltan' ),
		'additionalProperties' => false,
	);

	$cuerpo = array(
		'model'         => $c['modelo'],
		'max_tokens'    => 6000,
		'system'        => $sistema,
		'output_config' => array(
			'effort' => 'low',
			'format' => array( 'type' => 'json_schema', 'schema' => $schema ),
		),
		'messages'      => array(
			array(
				'role'    => 'user',
				'content' => array(
					array( 'type' => 'image', 'source' => array( 'type' => 'base64', 'media_type' => 'image/jpeg', 'data' => $b64 ) ),
					array( 'type' => 'text', 'text' => $pedido ),
				),
			),
		),
	);
	$cabeceras = array(
		'content-type'      => 'application/json',
		'x-api-key'         => $c['clave'],
		'anthropic-version' => '2026-10-21',
	);
	// Si el filtro de seguridad rechaza la foto, el servidor reintenta con el modelo de respaldo.
	if ( in_array( $c['modelo'], array( 'claude-opus-5-5', 'claude-sonnet-5-5', 'claude-opus-5', 'claude-fable-5-1', 'claude-fable-5-2' ), true ) ) {
		$cuerpo['fallbacks']          = 'default';
		$cabeceras['anthropic-beta'] = 'server-side-fallback-2026-07-01';
	}

	$resp = wp_remote_post( 'https://api.anthropic.com/v1/messages', array(
		'timeout' => 120,
		'headers' => $cabeceras,
		'body'    => wp_json_encode( $cuerpo ),
	) );
	if ( is_wp_error( $resp ) ) {
		return new WP_Error( 'navit_ia', 'No se pudo contactar a la IA: ' . $resp->get_error_message() );
	}
	$code = wp_remote_retrieve_response_code( $resp );
	$data = json_decode( wp_remote_retrieve_body( $resp ), true );
	if ( 200 !== (int) $code || ! is_array( $data ) ) {
		$m = isset( $data['error']['message'] ) ? $data['error']['message'] : 'HTTP ' . $code;
		if ( 401 === (int) $code ) {
			$m = 'La clave de la API no es válida.';
		}
		return new WP_Error( 'navit_ia', 'La IA respondió con error: ' . $m );
	}
	if ( isset( $data['stop_reason'] ) && 'refusal' === $data['stop_reason'] ) {
		return new WP_Error( 'navit_ia', 'La IA no quiso describir esta foto. Llena los datos a mano.' );
	}
	$texto = '';
	foreach ( (array) $data['content'] as $b ) {
		if ( isset( $b['type'] ) && 'text' === $b['type'] ) {
			$texto .= $b['text'];
		}
	}
	$i = strpos( $texto, '{' );
	$f = strrpos( $texto, '}' );
	$j = ( false !== $i && false !== $f ) ? json_decode( substr( $texto, $i, $f - $i + 1 ), true ) : null;
	if ( ! is_array( $j ) || empty( $j['nombre_base'] ) ) {
		return new WP_Error( 'navit_ia', 'La IA no devolvió datos completos. Intenta de nuevo o llénalos a mano.' );
	}
	return $j;
}

add_action( 'wp_ajax_navit_alta_ia', function () {
	check_ajax_referer( 'navit_alta', 'nonce' );
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( array( 'mensaje' => 'Sin permiso.' ), 403 );
	}
	@set_time_limit( 180 ); // phpcs:ignore
	$att  = isset( $_POST['foto'] ) ? absint( $_POST['foto'] ) : 0;
	$nota = isset( $_POST['nota'] ) ? sanitize_textarea_field( wp_unslash( $_POST['nota'] ) ) : '';
	if ( ! $att || 'attachment' !== get_post_type( $att ) ) {
		wp_send_json_error( array( 'mensaje' => 'Primero sube la foto.' ) );
	}
	$j = navit_alta_ia( $att, $nota );
	if ( is_wp_error( $j ) ) {
		wp_send_json_error( array( 'mensaje' => $j->get_error_message() ) );
	}
	$cats = array_values( array_filter( array_map( 'absint', (array) $j['categorias'] ), function ( $id ) {
		return term_exists( $id, 'product_cat' );
	} ) );
	$tipo = navit_alta_tipo_sku( $cats );
	wp_send_json_success( array(
		'nombre_base' => sanitize_text_field( $j['nombre_base'] ),
		'material'    => sanitize_text_field( $j['material'] ),
		'categorias'  => $cats,
		'sku'         => navit_alta_sku_libre( 'NAV-' . $tipo . '-' . substr( strtoupper( preg_replace( '/[^A-Za-z]/', '', remove_accents( $j['clave_sku'] ) ) ), 0, 3 ) ),
		'corta'       => sanitize_textarea_field( $j['descripcion_corta'] ),
		'larga'       => wp_kses_post( $j['descripcion_larga'] ),
		'titulo'      => sanitize_text_field( isset( $j['titulo_pieza'] ) ? $j['titulo_pieza'] : $j['nombre_base'] ),
		'script'      => sanitize_text_field( isset( $j['linea_dorada'] ) ? $j['linea_dorada'] : '' ),
		'vinetas'     => array_map( function ( $v ) { return array( 'icono' => sanitize_key( $v['icono'] ), 'texto' => sanitize_text_field( $v['texto'] ) ); }, array_slice( (array) ( isset( $j['vinetas'] ) ? $j['vinetas'] : array() ), 0, 4 ) ),
		'fondo'       => sanitize_key( isset( $j['fondo'] ) ? $j['fondo'] : 'satin-crema' ),
		'gancho'      => sanitize_textarea_field( isset( $j['gancho'] ) ? $j['gancho'] : '' ),
		'hashtags'    => implode( ' ', array_map( function ( $h ) { return '#' . ltrim( sanitize_text_field( $h ), '#' ); }, (array) ( isset( $j['hashtags'] ) ? $j['hashtags'] : array() ) ) ),
		'faltan'      => array_map( 'sanitize_text_field', (array) ( isset( $j['faltan'] ) ? $j['faltan'] : array() ) ),
	) );
} );

/* ------------------------------------------------------------------
 * AJAX: crear el producto
 * ------------------------------------------------------------------ */

/** "chapa de oro" → "Chapa de Oro" (las preposiciones en minúscula). */
function navit_alta_titulo_material( $m ) {
	$pal = explode( ' ', mb_strtolower( trim( $m ) ) );
	foreach ( $pal as $i => $p ) {
		if ( 0 === $i || ! in_array( $p, array( 'de', 'del', 'y', 'la', 'el', 'en' ), true ) ) {
			$pal[ $i ] = mb_strtoupper( mb_substr( $p, 0, 1 ) ) . mb_substr( $p, 1 );
		}
	}
	return implode( ' ', $pal );
}

add_action( 'wp_ajax_navit_alta_guardar', function () {
	check_ajax_referer( 'navit_alta', 'nonce' );
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( array( 'mensaje' => 'Sin permiso.' ), 403 );
	}
	// phpcs:disable WordPress.Security.NonceVerification.Missing
	$g      = function ( $n ) { return isset( $_POST[ $n ] ) ? sanitize_text_field( wp_unslash( $_POST[ $n ] ) ) : ''; };
	$att    = absint( $g( 'foto' ) );
	$base   = $g( 'nombre_base' );
	$mat    = $g( 'material' );
	$precio = wc_format_decimal( $g( 'precio' ) );
	$costo  = wc_format_decimal( $g( 'costo' ) );
	$stock  = '' === $g( 'existencia' ) ? 1 : max( 0, (int) $g( 'existencia' ) );
	$sku    = strtoupper( $g( 'sku' ) );
	$estado = 'borrador' === $g( 'estado' ) ? 'draft' : 'publish';
	$corta  = isset( $_POST['corta'] ) ? wp_kses_post( wp_unslash( $_POST['corta'] ) ) : '';
	$larga  = isset( $_POST['larga'] ) ? wp_kses_post( wp_unslash( $_POST['larga'] ) ) : '';
	$cats   = isset( $_POST['cats'] ) ? array_map( 'absint', (array) $_POST['cats'] ) : array();
	// phpcs:enable

	if ( '' === $base || '' === $precio || (float) $precio <= 0 ) {
		wp_send_json_error( array( 'mensaje' => 'Faltan el nombre o el precio.' ) );
	}
	if ( ! $att || 'attachment' !== get_post_type( $att ) ) {
		wp_send_json_error( array( 'mensaje' => 'Falta la foto.' ) );
	}
	$base = preg_replace( '/\s+[–-]\s+.*$/u', '', $base ); // Por si ya traía el material.
	$nombre = $mat ? $base . ' – ' . navit_alta_titulo_material( $mat ) : $base;
	if ( '' === $sku ) {
		$sku = navit_alta_sku_libre( 'NAV-' . navit_alta_tipo_sku( $cats ) . '-' . strtoupper( substr( preg_replace( '/[^A-Za-z]/', '', remove_accents( $base ) ), 0, 3 ) ) );
	} elseif ( wc_get_product_id_by_sku( $sku ) ) {
		wp_send_json_error( array( 'mensaje' => 'El SKU ' . $sku . ' ya existe. Cámbialo o déjalo vacío para generar uno.' ) );
	}

	$p = new WC_Product_Simple();
	$p->set_name( $nombre );
	$p->set_status( $estado );
	$p->set_regular_price( $precio );
	try {
		$p->set_sku( $sku );
	} catch ( Exception $e ) {
		wp_send_json_error( array( 'mensaje' => 'SKU no válido: ' . $e->getMessage() ) );
	}
	$p->set_manage_stock( true );
	$p->set_stock_quantity( $stock );
	$p->set_short_description( $corta );
	$p->set_description( $larga );
	$p->set_category_ids( $cats );
	$p->set_image_id( $att );
	if ( '' !== $costo ) {
		$p->update_meta_data( NAVIT_ADMIN_COSTO_META, $costo );
	}
	// Atributo global Material, visible en la ficha.
	if ( $mat && taxonomy_exists( 'pa_material' ) ) {
		$term = get_term_by( 'name', $mat, 'pa_material' );
		if ( ! $term ) {
			$nuevo = wp_insert_term( mb_strtoupper( mb_substr( $mat, 0, 1 ) ) . mb_substr( mb_strtolower( $mat ), 1 ), 'pa_material' );
			$term  = is_wp_error( $nuevo ) ? null : get_term( $nuevo['term_id'], 'pa_material' );
		}
		if ( $term ) {
			$a = new WC_Product_Attribute();
			$a->set_id( wc_attribute_taxonomy_id_by_name( 'pa_material' ) );
			$a->set_name( 'pa_material' );
			$a->set_options( array( (int) $term->term_id ) );
			$a->set_visible( true );
			$a->set_variation( false );
			$p->set_attributes( array( $a ) );
		}
	}
	$pid = $p->save();
	if ( ! $pid ) {
		wp_send_json_error( array( 'mensaje' => 'No se pudo crear el producto.' ) );
	}
	wp_update_post( array( 'ID' => $att, 'post_parent' => $pid, 'post_title' => $nombre ) );
	update_post_meta( $att, '_wp_attachment_image_alt', $nombre );

	$p = wc_get_product( $pid );
	$c = function_exists( 'navit_redes_config' ) ? navit_redes_config() : array( 'ig_id' => '' );
	wp_send_json_success( array(
		'id'        => $pid,
		'nombre'    => $nombre,
		'sku'       => $sku,
		'estado'    => $estado,
		'editar'    => get_edit_post_link( $pid, 'raw' ),
		'ver'       => get_permalink( $pid ),
		'redes_ok'  => function_exists( 'navit_redes_configurado' ) && navit_redes_configurado(),
		'ig'        => ! empty( $c['ig_id'] ),
		'texto'     => 'publish' === $estado ? navit_alta_texto_redes(
			$p,
			isset( $_POST['gancho'] ) ? sanitize_textarea_field( wp_unslash( $_POST['gancho'] ) ) : '', // phpcs:ignore
			isset( $_POST['vinetas'] ) ? json_decode( wp_unslash( $_POST['vinetas'] ), true ) : array(), // phpcs:ignore
			isset( $_POST['hashtags'] ) ? sanitize_text_field( wp_unslash( $_POST['hashtags'] ) ) : '' // phpcs:ignore
		) : '',
		'nonce'     => wp_create_nonce( 'navit_publicar_redes' ),
	) );
} );

/** Texto de la publicación: nombre, gancho, viñetas, precio, link, WhatsApp y hashtags. */
function navit_alta_texto_redes( $p, $gancho, $vinetas, $tags ) {
	if ( '' === trim( $gancho ) && function_exists( 'navit_redes_texto' ) && empty( $vinetas ) ) {
		return navit_redes_texto( $p );
	}
	$c      = function_exists( 'navit_redes_config' ) ? navit_redes_config() : array( 'hashtags' => '' );
	$precio = html_entity_decode( wp_strip_all_tags( wc_price( $p->get_price() ) ), ENT_QUOTES, 'UTF-8' );
	$emo    = array( 'diamante' => '💎', 'brillo' => '✨', 'corazon' => '💛', 'regalo' => '🎁', 'estrella' => '⭐', 'copo' => '❄️', 'casa' => '🏡', 'anillo' => '💍', 'flor' => '🌺', 'escudo' => '✅' );
	$l      = array( '✨ ' . $p->get_name() . ' ✨', '' );
	if ( trim( $gancho ) ) {
		$l[] = trim( $gancho );
		$l[] = '';
	}
	foreach ( (array) $vinetas as $v ) {
		if ( ! empty( $v['texto'] ) ) {
			$l[] = ( isset( $emo[ $v['icono'] ] ) ? $emo[ $v['icono'] ] : '✨' ) . ' ' . sanitize_text_field( $v['texto'] );
		}
	}
	$l[] = '';
	$l[] = '💰 Precio: ' . $precio . ' MXN';
	$l[] = '🛍️ Cómpralo en ' . get_permalink( $p->get_id() );
	$l[] = '📲 Pedidos por WhatsApp: https://wa.me/529211612934';
	// Recoger en tienda quitado por ahora (Yoel, 2026-12-11).
	$l[] = '';
	$l[] = trim( $c['hashtags'] . ' ' . $tags );
	return implode( "\n", $l );
}

/* ------------------------------------------------------------------
 * AJAX: guardar la imagen publicitaria y publicarla en redes
 * ------------------------------------------------------------------ */

add_action( 'wp_ajax_navit_alta_pieza', function () {
	check_ajax_referer( 'navit_alta', 'nonce' );
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( array( 'mensaje' => 'Sin permiso.' ), 403 );
	}
	$pid = isset( $_POST['producto'] ) ? absint( $_POST['producto'] ) : 0;
	if ( ! $pid || ! wc_get_product( $pid ) || empty( $_FILES['pieza'] ) ) {
		wp_send_json_error( array( 'mensaje' => 'Falta el producto o la imagen.' ) );
	}
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';
	$id = media_handle_upload( 'pieza', $pid, array( 'post_title' => 'Publicidad – ' . get_the_title( $pid ) ), array( 'test_form' => false, 'mimes' => array( 'jpg|jpeg|jpe' => 'image/jpeg' ) ) );
	if ( is_wp_error( $id ) ) {
		wp_send_json_error( array( 'mensaje' => 'No se pudo guardar la imagen: ' . $id->get_error_message() ) );
	}
	update_post_meta( $pid, '_navit_publicidad', $id );
	// Yoel: en la tienda solo va la imagen publicitaria (la foto sin fondo no se muestra).
	$prod = wc_get_product( $pid );
	$foto = (int) $prod->get_image_id();
	$prod->set_image_id( $id );
	$prod->set_gallery_image_ids( array_values( array_diff( $prod->get_gallery_image_ids(), array( $foto ) ) ) );
	$prod->save();
	wp_send_json_success( array( 'id' => $id, 'url' => wp_get_attachment_url( $id ) ) );
} );

add_action( 'wp_ajax_navit_alta_publicar', function () {
	check_ajax_referer( 'navit_alta', 'nonce' );
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( array( 'mensaje' => 'Sin permiso.' ), 403 );
	}
	@set_time_limit( 300 ); // phpcs:ignore
	$pid   = isset( $_POST['producto'] ) ? absint( $_POST['producto'] ) : 0;
	$p     = $pid ? wc_get_product( $pid ) : null;
	$pieza = $p ? (int) $p->get_meta( '_navit_publicidad' ) : 0;
	$texto = isset( $_POST['texto'] ) ? sanitize_textarea_field( wp_unslash( $_POST['texto'] ) ) : '';
	$redes = isset( $_POST['redes'] ) ? array_intersect( array_map( 'sanitize_key', (array) wp_unslash( $_POST['redes'] ) ), array( 'facebook', 'instagram' ) ) : array();
	if ( ! $p || ! $pieza ) {
		wp_send_json_error( array( 'mensaje' => 'Falta la imagen publicitaria.' ) );
	}
	if ( ! function_exists( 'navit_redes_configurado' ) || ! navit_redes_configurado() ) {
		wp_send_json_error( array( 'mensaje' => 'Primero conecta Facebook e Instagram en Redes sociales.' ) );
	}
	if ( 'publish' !== $p->get_status() ) {
		wp_send_json_error( array( 'mensaje' => 'Publica el producto en la tienda antes de compartirlo.' ) );
	}
	if ( ! $redes || '' === $texto ) {
		wp_send_json_error( array( 'mensaje' => 'Elige al menos una red y escribe el texto.' ) );
	}
	if ( mb_strlen( $texto ) > 2200 ) {
		wp_send_json_error( array( 'mensaje' => 'El texto pasa de 2,200 caracteres, el límite de Instagram.' ) );
	}
	$img = wp_get_attachment_url( $pieza );
	$out = array();
	foreach ( $redes as $red ) {
		$res = 'facebook' === $red ? navit_redes_publicar_facebook( $img, $texto ) : navit_redes_publicar_instagram( $img, function_exists( 'navit_linkbio_texto_ig' ) ? navit_linkbio_texto_ig( $texto, $p ) : $texto );
		navit_redes_registrar( $pid, $red, $res );
		$out[] = array( 'red' => 'facebook' === $red ? 'Facebook' : 'Instagram', 'ok' => ! is_wp_error( $res ), 'url' => is_wp_error( $res ) ? '' : $res['url'], 'error' => is_wp_error( $res ) ? $res->get_error_message() : '' );
	}
	wp_send_json_success( array( 'resultados' => $out ) );
} );

add_action( 'admin_enqueue_scripts', function ( $hook ) {
	if ( false === strpos( (string) $hook, 'navit-alta-rapida' ) ) {
		return;
	}
	$base = plugins_url( 'assets/', dirname( __FILE__ ) );
	$css = '';
	foreach ( array( array( 'Playfair Display', 'PlayfairDisplay-700', '700', 'normal' ), array( 'Playfair Display', 'PlayfairDisplay-700i', '700', 'italic' ), array( 'Great Vibes', 'GreatVibes-400', '400', 'normal' ), array( 'Lato', 'Lato-400', '400', 'normal' ), array( 'Lato', 'Lato-700', '700', 'normal' ) ) as $f ) {
		$css .= "@font-face{font-family:'{$f[0]}';src:url('{$base}fonts/{$f[1]}.woff2') format('woff2');font-weight:{$f[2]};font-style:{$f[3]};font-display:block}";
	}
	wp_register_style( 'navit-publicidad-fuentes', false, array(), '1.0.0' );
	wp_enqueue_style( 'navit-publicidad-fuentes' );
	wp_add_inline_style( 'navit-publicidad-fuentes', $css );
} );

/* ------------------------------------------------------------------
 * Página
 * ------------------------------------------------------------------ */

function navit_alta_pagina() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'No tienes permiso para ver esta página.' );
	}
	require_once ABSPATH . 'wp-admin/includes/template.php';
	$ia     = navit_ia_config();
	$con_ia = '' !== $ia['clave'];
	$mats   = navit_alta_materiales();
	$def    = array_filter( array( navit_alta_cat_id( 'regalos' ), ( navit_alta_cat_id( 'regalos-para-ella' ) ?: navit_alta_cat_id( 'para-ella' ) ) ) );
	$logo   = plugins_url( 'assets/navit-logo-v1.jpg', dirname( __FILE__ ) );
	$iconos = array( 'diamante' => 'Diamante', 'brillo' => 'Destello', 'corazon' => 'Corazón', 'regalo' => 'Regalo', 'estrella' => 'Estrella', 'copo' => 'Copo de nieve', 'casa' => 'Casa', 'anillo' => 'Anillo', 'flor' => 'Flor', 'escudo' => 'Escudo (durable)' );
	$fondos = array( 'satin-crema' => 'Satín crema (joyería dorada)', 'satin-champan' => 'Satín champán (para ella)', 'marmol' => 'Mármol blanco (plata, acero)', 'satin-azul' => 'Satín azul marino', 'terciopelo' => 'Terciopelo noche con destellos', 'navidad' => 'Navidad (luces cálidas)' );
	?>
	<style>
		.nva h1,.nva h2{color:#0E1D4F}
		.nva-pasos{display:grid;grid-template-columns:minmax(280px,380px) minmax(320px,1fr) minmax(320px,560px);gap:18px;align-items:start}
		@media(max-width:1400px){.nva-pasos{grid-template-columns:minmax(280px,380px) 1fr}.nva-dis{grid-column:1/-1}}
		@media(max-width:900px){.nva-pasos{grid-template-columns:1fr}}
		.nva-box{background:#fff;border:1px solid #dcdfe8;border-top:4px solid #0E1D4F;border-radius:10px;padding:16px}
		.nva-foto{display:flex;align-items:center;justify-content:center;min-height:240px;border:2px dashed #0E1D4F;border-radius:10px;background:#F6F1E0 repeating-conic-gradient(#f3ead2 0 25%,#fbf6ea 0 50%) 0 0/24px 24px;cursor:pointer;text-align:center;color:#0E1D4F;font-weight:600;overflow:hidden}
		.nva-foto img{max-width:100%;max-height:380px;display:block}
		.nva label{display:block;font-weight:600;margin:10px 0 4px}
		.nva input[type=text],.nva input[type=number],.nva select,.nva textarea{width:100%}
		.nva .fila{display:grid;grid-template-columns:repeat(auto-fit,minmax(120px,1fr));gap:10px}
		.nva-cats{max-height:200px;overflow:auto;border:1px solid #dcdfe8;border-radius:6px;padding:6px 10px;background:#fafafa}
		.nva-cats ul.children{margin-left:18px}.nva-cats li{margin:2px 0}
		.nva-msg{margin:10px 0;padding:10px 12px;border-radius:8px;background:#eef3ff;color:#0E1D4F}
		.nva-msg.error{background:#fbe9e9;color:#b32d2e}.nva-msg.ok{background:#e6f4ea;color:#1e6b34}
		.nva-faltan{margin:10px 0;padding:10px 12px;border-radius:8px;background:#fff4d1;color:#5c4400;border:1px solid #F5C542}
		.nva-faltan b{display:block;margin-bottom:4px}
		.nva .button-hero{width:100%;text-align:center}
		.nva-ia-btn{background:#F5C542!important;border-color:#d9a92a!important;color:#0E1D4F!important;font-weight:700}
		.nva-oculto{display:none!important}
		.nva-canvas{width:100%;aspect-ratio:1;border-radius:10px;box-shadow:0 8px 28px rgba(14,29,79,.18);background:#f3ead2}
		.nva-vin{display:grid;grid-template-columns:130px 1fr;gap:6px;margin-bottom:6px}
		.nva-rng{display:grid;grid-template-columns:70px 1fr;gap:8px;align-items:center;margin:4px 0}
		.nva-rng label{margin:0;font-weight:400}
		.nva-req{border-color:#b32d2e!important;box-shadow:0 0 0 1px #b32d2e!important}
	</style>
	<div class="wrap nva">
		<h1>Alta rápida de producto <small style="font-size:12px;color:#888;font-weight:400">v1.1.4</small></h1>
		<?php if ( isset( $_GET['ia'] ) ) : // phpcs:ignore ?>
			<div class="notice notice-success is-dismissible"><p>Ajustes de la IA guardados.</p></div>
		<?php endif; ?>
		<p>1) Sube la foto (de preferencia sin fondo, recortada con el iPhone). 2) La IA llena los datos. 3) Revisa la imagen publicitaria. 4) Crea el producto y publícalo en Facebook e Instagram.</p>

		<div class="nva-pasos">
			<div class="nva-box">
				<h2>1. Foto</h2>
				<label class="nva-foto" id="nva-foto"><span>📷 Toca para elegir la foto<br><small style="font-weight:400">Sin fondo: «Seleccionar archivo» y el PNG recortado</small></span>
					<input type="file" id="nva-file" accept="image/*" style="display:none">
				</label>
				<div id="nva-info-foto" class="description"></div>
				<label for="nva-nota">Nota para la IA (material, medidas, para quién…)</label>
				<textarea id="nva-nota" rows="3" placeholder="Ej. chapa de oro, collar largo 60 cm, ideal para mamá"></textarea>
				<p><button type="button" class="button button-hero nva-ia-btn" id="nva-ia" disabled><?php echo $con_ia ? '✨ Llenar datos con IA' : '✨ Llenar con IA (falta la clave)'; ?></button></p>
				<div id="nva-msg1"></div>
				<div id="nva-faltan" class="nva-faltan nva-oculto"></div>
			</div>

			<div class="nva-box">
				<h2>2. Datos para la tienda</h2>
				<form id="nva-form">
					<label for="nva-nombre">Nombre (sin material)</label>
					<input type="text" id="nva-nombre" name="nombre_base" required placeholder="Collar Largo de Cuadros">
					<div class="fila">
						<div>
							<label for="nva-mat">Material *</label>
							<input type="text" id="nva-mat" name="material" list="nva-mats" placeholder="Chapa de oro">
							<datalist id="nva-mats"><?php foreach ( $mats as $m ) { echo '<option value="' . esc_attr( $m->name ) . '">'; } ?></datalist>
						</div>
						<div><label for="nva-precio">Precio *</label><input type="number" id="nva-precio" name="precio" min="0" step="0.01" required></div>
						<div><label for="nva-costo">Costo</label><input type="number" id="nva-costo" name="costo" min="0" step="0.01"></div>
						<div><label for="nva-stock">Existencia</label><input type="number" id="nva-stock" name="existencia" min="0" step="1" value="1"></div>
					</div>
					<label for="nva-sku">SKU <span class="description">(vacío = se genera, p. ej. NAV-COL-CUA-001)</span></label>
					<input type="text" id="nva-sku" name="sku" style="text-transform:uppercase">
					<label>Categorías</label>
					<div class="nva-cats" id="nva-cats"><ul style="margin:0">
						<?php wp_terms_checklist( 0, array( 'taxonomy' => 'product_cat', 'selected_cats' => $def, 'checked_ontop' => false ) ); ?>
					</ul></div>
					<label for="nva-corta">Descripción corta</label>
					<textarea id="nva-corta" name="corta" rows="3"></textarea>
					<label for="nva-larga">Descripción larga (Características y Cuidados)</label>
					<textarea id="nva-larga" name="larga" rows="7"></textarea>
					<label for="nva-gancho">Texto para Facebook e Instagram</label>
					<textarea id="nva-gancho" name="gancho" rows="3" placeholder="2 o 3 frases cálidas; el precio, el link, WhatsApp y los hashtags se agregan solos"></textarea>
					<label for="nva-tags">Hashtags del artículo</label>
					<input type="text" id="nva-tags" name="hashtags" placeholder="#CollarDorado #RegaloParaElla">
					<label for="nva-estado">Al guardar</label>
					<select id="nva-estado" name="estado">
						<option value="publicar">Publicar en la tienda</option>
						<option value="borrador">Guardar como borrador</option>
					</select>
				</form>
			</div>

			<div class="nva-box nva-dis">
				<h2>3. Imagen publicitaria</h2>
				<canvas id="nva-canvas" class="nva-canvas" width="1080" height="1080"></canvas>
				<div class="fila">
					<div><label for="nva-fondo">Fondo</label><select id="nva-fondo"><?php foreach ( $fondos as $k => $v ) { printf( '<option value="%s">%s</option>', esc_attr( $k ), esc_html( $v ) ); } ?></select></div>
					<div><label for="nva-acomodo">Acomodo</label><select id="nva-acomodo"><option value="clasico">Clásico (artículo a la izquierda)</option><option value="espejo">Espejo (artículo a la derecha)</option><option value="centro">Centro con banda dorada</option><option value="etiqueta">Etiqueta (logo con moño)</option><option value="minimal">Minimalista</option></select></div>
					<div><label for="nva-pforma">Precio</label><select id="nva-pforma"><option value="sello">Sello con moño</option><option value="pastilla">Pastilla</option><option value="circulo">Círculo «Precio»</option></select></div>
				</div>
				<p><button type="button" class="button" id="nva-azar">🎲 Otro estilo</button> <span class="description">Combina acomodo, fondo y precio sin repetir el anterior.</span></p>
				</div>
				<label for="nva-titulo">Título en la imagen</label>
				<input type="text" id="nva-titulo" placeholder="Collar">
				<label for="nva-script">Línea dorada manuscrita (opcional)</label>
				<input type="text" id="nva-script" placeholder="Pavo Real">
				<label>Viñetas (hasta 4)</label>
				<?php for ( $i = 0; $i < 4; $i++ ) : ?>
					<div class="nva-vin">
						<select class="nva-vic"><?php foreach ( $iconos as $k => $v ) { printf( '<option value="%s"%s>%s</option>', esc_attr( $k ), selected( $k, array( 'diamante', 'brillo', 'corazon', 'regalo' )[ $i ], false ), esc_html( $v ) ); } ?></select>
						<input type="text" class="nva-vit" maxlength="44">
					</div>
				<?php endfor; ?>
				<label>Acomodo del artículo</label>
				<div class="nva-rng"><label for="nva-zoom">Tamaño</label><input type="range" id="nva-zoom" min="0.5" max="2" step="0.02" value="1"></div>
				<div class="nva-rng"><label for="nva-x">Izq./der.</label><input type="range" id="nva-x" min="-40" max="40" step="1" value="0"></div>
				<div class="nva-rng"><label for="nva-y">Arriba/abajo</label><input type="range" id="nva-y" min="-40" max="40" step="1" value="0"></div>
				<p><button type="button" class="button" id="nva-bajar">Descargar imagen</button></p>
				<p style="margin-top:14px"><button type="button" class="button button-primary button-hero" id="nva-guardar">Crear producto y guardar la imagen</button></p>
				<div id="nva-msg2"></div>

				<div id="nva-redes" class="nva-oculto">
					<h2>4. Publicar en redes</h2>
					<p>
						<label style="display:inline;font-weight:400"><input type="checkbox" class="nva-red" value="facebook" checked> Facebook</label> &nbsp;
						<label style="display:inline;font-weight:400"><input type="checkbox" class="nva-red" value="instagram" id="nva-ig" checked> Instagram</label>
					</p>
					<textarea id="nva-texto" rows="12"></textarea>
					<p class="description">Se publica la imagen publicitaria. En Instagram la línea del link se cambia sola por «toca el link en nuestra bio o entra a navit.com.mx/ig».</p>
					<p><button type="button" class="button button-primary" id="nva-publicar">Publicar en redes</button> <a href="<?php echo esc_url( admin_url( 'admin.php?page=navit-alta-rapida' ) ); ?>" class="button">Dar de alta otro</a></p>
					<div id="nva-msg3"></div>
				</div>
			</div>
		</div>

		<details class="nva-box" style="margin-top:20px;max-width:760px" <?php echo $con_ia ? '' : 'open'; ?>>
			<summary style="cursor:pointer;font-weight:700;color:#0E1D4F">Ajustes de la IA</summary>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<?php wp_nonce_field( 'navit_alta_config' ); ?>
				<input type="hidden" name="action" value="navit_alta_config">
				<p>Estado: <?php echo $con_ia ? '✅ Clave guardada (termina en …' . esc_html( substr( $ia['clave'], -4 ) ) . ')' : '❌ Sin clave: la IA no puede llenar los datos, pero puedes dar de alta a mano.'; ?></p>
				<label for="nva-clave">Clave de la API de Claude</label>
				<input type="password" id="nva-clave" name="clave" autocomplete="off" placeholder="<?php echo $con_ia ? 'Déjalo vacío para conservar la actual' : 'sk-ant-…'; ?>">
				<p class="description">Se crea en console.anthropic.com → API Keys. Cada producto cuesta unos centavos de dólar.</p>
				<label for="nva-modelo">Modelo</label>
				<input type="text" id="nva-modelo" name="modelo" value="<?php echo esc_attr( $ia['modelo'] ); ?>">
				<p><button class="button button-primary">Guardar</button>
				<?php if ( $con_ia ) : ?> <label style="display:inline;font-weight:400"><input type="checkbox" name="borrar" value="1"> Borrar la clave</label><?php endif; ?></p>
			</form>
		</details>
	</div>
	<script id="navit-publicidad-js">
	<?php echo file_get_contents( dirname( __DIR__ ) . '/assets/publicidad.js' ); // phpcs:ignore -- archivo propio del plugin. ?>
	</script>
	<script>
	function navitAltaInicio() {
		var nonce = <?php echo wp_json_encode( wp_create_nonce( 'navit_alta' ) ); ?>, conIA = <?php echo $con_ia ? 'true' : 'false'; ?>;
		var $ = function ( id ) { return document.getElementById( id ); };
		var foto = 0, fotoImg = null, recorte = false, logo = new Image(), producto = 0;
		var canvas = $( 'nva-canvas' );
		logo.onload = dibujar; logo.src = <?php echo wp_json_encode( $logo ); ?>;

		function msg( id, txt, tipo ) { var el = $( id ); el.innerHTML = ''; if ( ! txt ) { return null; } var d = document.createElement( 'div' ); d.className = 'nva-msg ' + ( tipo || '' ); d.textContent = txt; el.appendChild( d ); return d; }
		function post( datos ) {
			datos.append( 'nonce', nonce );
			return fetch( window.ajaxurl, { method: 'POST', credentials: 'same-origin', body: datos } ).then( function ( r ) {
				return r.text().then( function ( t ) {
					try { return JSON.parse( t ); } catch ( e ) { throw new Error( 'El servidor respondió ' + r.status + ': ' + t.replace( /<[^>]+>/g, ' ' ).replace( /\s+/g, ' ' ).trim().slice( 0, 160 ) ); }
				} );
			} );
		}
		window.addEventListener( 'error', function ( e ) { msg( 'nva-msg1', '❌ Error en la página: ' + e.message, 'error' ); } );
		function kb( n ) { return n > 1048576 ? ( n / 1048576 ).toFixed( 1 ) + ' MB' : Math.round( n / 1024 ) + ' KB'; }
		function titulo( m ) { return m.toLowerCase().replace( /(^|\s)(\S+)/g, function ( a, s, w, i ) { return s + ( i > 0 && /^(de|del|y|la|el|en)$/.test( w ) ? w : w.charAt( 0 ).toUpperCase() + w.slice( 1 ) ); } ); }

		function datos() {
			var vin = [];
			document.querySelectorAll( '.nva-vin' ).forEach( function ( r ) { var t = r.querySelector( '.nva-vit' ).value.trim(); if ( t ) { vin.push( { icono: r.querySelector( '.nva-vic' ).value, texto: t } ); } } );
			return {
				foto: fotoImg, recorte: recorte, logo: logo.complete ? logo : null, fondo: $( 'nva-fondo' ).value,
				titulo: $( 'nva-titulo' ).value.trim() || $( 'nva-nombre' ).value.trim() || 'Nombre del artículo',
				script: $( 'nva-script' ).value.trim(), material: $( 'nva-mat' ).value.trim() ? titulo( $( 'nva-mat' ).value.trim() ) : '',
				precio: $( 'nva-precio' ).value, vinetas: vin,
				acomodo: $( 'nva-acomodo' ).value, precioForma: $( 'nva-pforma' ).value,
				zoom: parseFloat( $( 'nva-zoom' ).value ), offX: parseFloat( $( 'nva-x' ).value ), offY: parseFloat( $( 'nva-y' ).value )
			};
		}
		var pendiente = false;
		function dibujar() {
			if ( pendiente ) { return; } pendiente = true;
			requestAnimationFrame( function () { pendiente = false; window.NavitPubli.render( canvas, datos() ); } );
		}
		document.fonts && Promise.all( [ '700 20px "Playfair Display"', 'italic 700 20px "Playfair Display"', '20px "Great Vibes"', '400 20px Lato', '700 20px Lato' ].map( function ( f ) { return document.fonts.load( f ); } ) ).then( dibujar );
		document.querySelectorAll( '.nva-dis input, .nva-dis select, #nva-nombre, #nva-mat, #nva-precio' ).forEach( function ( e ) { e.addEventListener( 'input', dibujar ); e.addEventListener( 'change', dibujar ); } );
		$( 'nva-nombre' ).addEventListener( 'input', function () { if ( ! $( 'nva-titulo' ).dataset.tocado ) { $( 'nva-titulo' ).value = this.value; dibujar(); } } );
		$( 'nva-titulo' ).addEventListener( 'input', function () { this.dataset.tocado = '1'; } );
		$( 'nva-mat' ).addEventListener( 'input', function () { this.classList.remove( 'nva-req' ); } );

		$( 'nva-file' ).addEventListener( 'change', function () {
			var f = this.files[0]; if ( ! f ) { return; }
			foto = 0; $( 'nva-ia' ).disabled = true;
			msg( 'nva-msg1', 'Optimizando la foto… (' + kb( f.size ) + ', ' + ( f.type || 'sin tipo' ) + ')' );
			function mostrar( blob, info ) {
				var url = URL.createObjectURL( blob ), box = $( 'nva-foto' ), img = new Image();
				img.onload = function () { fotoImg = img; dibujar(); };
				img.src = url;
				var vista = box.querySelector( 'img' ) || document.createElement( 'img' ); vista.src = url;
				var sp = box.querySelector( 'span' ); if ( sp ) { sp.remove(); }
				if ( ! vista.parentNode ) { box.insertBefore( vista, $( 'nva-file' ) ); }
				$( 'nva-info-foto' ).textContent = info;
			}
			window.NavitPubli.comprimir( f, 2048, 0.88 ).then( function ( r ) {
				recorte = r.alfa;
				mostrar( r.blob, ( recorte ? '✂️ Foto sin fondo. ' : '📷 Foto con fondo (para fondo elegante, recórtala en el iPhone). ' ) + kb( f.size ) + ' → ' + kb( r.blob.size ) + ', ' + r.ancho + '×' + r.alto + ' px.' );
				return { blob: r.blob, nombre: ( f.name || 'foto' ).replace( /\.[^.]+$/, '' ) + ( recorte ? '.png' : '.jpg' ) };
			}, function ( err ) {
				// No se pudo optimizar en este navegador: se sube la original y el servidor la procesa.
				recorte = /png/i.test( f.type );
				mostrar( f, '📷 Se sube la foto original (' + kb( f.size ) + '); este navegador no pudo optimizarla.' );
				return { blob: f, nombre: f.name || 'foto.jpg' };
			} ).then( function ( x ) {
				msg( 'nva-msg1', 'Subiendo foto… (' + kb( x.blob.size ) + ')' );
				var d = new FormData(); d.append( 'action', 'navit_alta_subir' ); d.append( 'foto', x.blob, x.nombre );
				return post( d );
			} ).then( function ( r ) {
				if ( ! r.success ) { msg( 'nva-msg1', '❌ ' + ( r.data && r.data.mensaje ? r.data.mensaje : 'El servidor no aceptó la foto.' ), 'error' ); return; }
				foto = r.data.id; $( 'nva-ia' ).disabled = ! conIA;
				msg( 'nva-msg1', conIA ? '✅ Foto lista.' : '✅ Foto lista. Llena los datos a mano (la IA aún no tiene clave).', 'ok' );
				if ( conIA ) { $( 'nva-ia' ).click(); } // Con clave, la IA arranca sola.
			} ).catch( function ( e ) { msg( 'nva-msg1', '❌ No se pudo subir la foto: ' + ( e && e.message ? e.message : e ), 'error' ); } );
		} );

		$( 'nva-ia' ).addEventListener( 'click', function () {
			if ( ! foto ) { return; }
			var b = this; b.disabled = true; msg( 'nva-msg1', '✨ La IA está viendo la foto… (10 a 40 segundos)' );
			var d = new FormData(); d.append( 'action', 'navit_alta_ia' ); d.append( 'foto', foto ); d.append( 'nota', $( 'nva-nota' ).value );
			post( d ).then( function ( r ) {
				b.disabled = false;
				if ( ! r.success ) { msg( 'nva-msg1', '❌ ' + r.data.mensaje, 'error' ); return; }
				var x = r.data;
				$( 'nva-nombre' ).value = x.nombre_base; $( 'nva-mat' ).value = x.material; $( 'nva-sku' ).value = x.sku;
				$( 'nva-corta' ).value = x.corta; $( 'nva-larga' ).value = x.larga; $( 'nva-gancho' ).value = x.gancho; $( 'nva-tags' ).value = x.hashtags;
				$( 'nva-titulo' ).value = x.titulo; $( 'nva-titulo' ).dataset.tocado = '1'; $( 'nva-script' ).value = x.script;
				if ( x.fondo ) { sugerido = x.fondo; var e = window.NavitPubli.estiloAzar( ultimo(), x.fondo ); e.fondo = window.NavitPubli.fondos[ x.fondo ] && Math.random() < 0.6 ? x.fondo : e.fondo; estilo( e ); }
				document.querySelectorAll( '.nva-vin' ).forEach( function ( row, i ) { var v = x.vinetas[ i ]; row.querySelector( '.nva-vit' ).value = v ? v.texto : ''; if ( v ) { row.querySelector( '.nva-vic' ).value = v.icono; } } );
				if ( x.categorias.length ) { document.querySelectorAll( '#nva-cats input[type=checkbox]' ).forEach( function ( c ) { c.checked = x.categorias.indexOf( parseInt( c.value, 10 ) ) !== -1; } ); }
				var fb = $( 'nva-faltan' );
				if ( x.faltan && x.faltan.length ) {
					fb.innerHTML = '<b>Me falta saber:</b>'; var ul = document.createElement( 'ul' ); ul.style.margin = '0 0 0 18px'; ul.style.listStyle = 'disc';
					x.faltan.forEach( function ( q ) { var li = document.createElement( 'li' ); li.textContent = q; ul.appendChild( li ); } );
					fb.appendChild( ul ); var p = document.createElement( 'p' ); p.textContent = 'Agrégalo en la nota y vuelve a tocar «Llenar datos con IA», o corrígelo directo en los campos.'; fb.appendChild( p );
					fb.classList.remove( 'nva-oculto' );
				} else { fb.classList.add( 'nva-oculto' ); }
				dibujar();
				msg( 'nva-msg1', '✅ Listo. Revisa los datos y la imagen, pon precio y costo.', 'ok' );
				$( 'nva-precio' ).focus();
			} ).catch( function () { b.disabled = false; msg( 'nva-msg1', '❌ No se pudo contactar al servidor.', 'error' ); } );
		} );

		var sugerido = '';
		function estilo( e ) { $( 'nva-acomodo' ).value = e.acomodo; $( 'nva-pforma' ).value = e.precioForma; $( 'nva-fondo' ).value = e.fondo; dibujar(); }
		function ultimo() { try { return JSON.parse( localStorage.getItem( 'navitEstilo' ) || 'null' ); } catch ( e ) { return null; } }
		function otroEstilo() { estilo( window.NavitPubli.estiloAzar( { acomodo: $( 'nva-acomodo' ).value, fondo: $( 'nva-fondo' ).value, precioForma: $( 'nva-pforma' ).value }, sugerido ) ); }
		$( 'nva-azar' ).addEventListener( 'click', otroEstilo );
		estilo( window.NavitPubli.estiloAzar( ultimo(), '' ) );

		$( 'nva-bajar' ).addEventListener( 'click', function () {
			window.NavitPubli.render( canvas, datos() );
			var a = document.createElement( 'a' ); a.download = ( $( 'nva-nombre' ).value || 'navit' ).replace( /\s+/g, '-' ) + '.jpg'; a.href = canvas.toDataURL( 'image/jpeg', 0.92 ); a.click();
		} );

		$( 'nva-guardar' ).addEventListener( 'click', function () {
			var b = this;
			if ( ! foto ) { msg( 'nva-msg2', '❌ Primero sube la foto.', 'error' ); return; }
			if ( ! $( 'nva-mat' ).value.trim() ) { $( 'nva-mat' ).classList.add( 'nva-req' ); $( 'nva-mat' ).focus(); msg( 'nva-msg2', '¿De qué material es el artículo? Escríbelo en «Material» para continuar.', 'error' ); return; }
			if ( ! ( parseFloat( $( 'nva-precio' ).value ) > 0 ) ) { $( 'nva-precio' ).classList.add( 'nva-req' ); $( 'nva-precio' ).focus(); msg( 'nva-msg2', '¿Cuál es el precio de venta?', 'error' ); return; }
			if ( ! $( 'nva-nombre' ).value.trim() ) { $( 'nva-nombre' ).focus(); msg( 'nva-msg2', 'Falta el nombre del artículo.', 'error' ); return; }
			var d = new FormData( $( 'nva-form' ) ); d.append( 'action', 'navit_alta_guardar' ); d.append( 'foto', foto );
			document.querySelectorAll( '#nva-cats input:checked' ).forEach( function ( c ) { d.append( 'cats[]', c.value ); } );
			d.append( 'vinetas', JSON.stringify( datos().vinetas ) );
			b.disabled = true; msg( 'nva-msg2', 'Creando producto…' );
			post( d ).then( function ( r ) {
				if ( ! r.success ) { throw new Error( r.data.mensaje ); }
				var x = r.data; producto = x.id;
				var m = msg( 'nva-msg2', '✅ ' + x.nombre + ' (' + x.sku + ') ' + ( x.estado === 'publish' ? 'publicado en la tienda. ' : 'guardado como borrador. ' ), 'ok' );
				var a1 = document.createElement( 'a' ); a1.href = x.ver; a1.target = '_blank'; a1.textContent = 'Ver en la tienda'; m.appendChild( a1 );
				m.appendChild( document.createTextNode( ' · ' ) );
				var a2 = document.createElement( 'a' ); a2.href = x.editar; a2.textContent = 'Editar'; m.appendChild( a2 );
				$( 'nva-texto' ).value = x.texto;
				if ( ! x.ig ) { $( 'nva-ig' ).checked = false; $( 'nva-ig' ).disabled = true; }
				window.NavitPubli.render( canvas, datos() );
				return new Promise( function ( ok ) { canvas.toBlob( ok, 'image/jpeg', 0.92 ); } ).then( function ( blob ) {
					var p = new FormData(); p.append( 'action', 'navit_alta_pieza' ); p.append( 'producto', producto ); p.append( 'pieza', blob, 'publicidad-' + x.sku.toLowerCase() + '.jpg' );
					return post( p );
				} ).then( function ( r2 ) {
					if ( ! r2.success ) { throw new Error( r2.data.mensaje ); }
					m.appendChild( document.createTextNode( ' · ' ) );
					var a3 = document.createElement( 'a' ); a3.href = r2.data.url; a3.target = '_blank'; a3.textContent = 'Imagen publicitaria'; m.appendChild( a3 );
					document.querySelectorAll( '#nva-form input, #nva-form textarea, #nva-form select' ).forEach( function ( i ) { i.disabled = true; } );
					try { localStorage.setItem( 'navitEstilo', JSON.stringify( { acomodo: $( 'nva-acomodo' ).value, fondo: $( 'nva-fondo' ).value, precioForma: $( 'nva-pforma' ).value } ) ); } catch ( e ) {}
					if ( x.estado === 'publish' && x.redes_ok ) { $( 'nva-redes' ).classList.remove( 'nva-oculto' ); }
				} );
			} ).catch( function ( e ) { b.disabled = false; msg( 'nva-msg2', '❌ ' + ( e && e.message ? e.message : 'No se pudo contactar al servidor.' ), 'error' ); } );
		} );

		$( 'nva-publicar' ).addEventListener( 'click', function () {
			var b = this, redes = Array.prototype.map.call( document.querySelectorAll( '.nva-red:checked' ), function ( c ) { return c.value; } );
			if ( ! redes.length ) { msg( 'nva-msg3', 'Elige al menos una red.', 'error' ); return; }
			if ( ! window.confirm( '¿Publicar la imagen publicitaria ahora en ' + redes.join( ' e ' ) + '?' ) ) { return; }
			var d = new FormData(); d.append( 'action', 'navit_alta_publicar' ); d.append( 'producto', producto ); d.append( 'texto', $( 'nva-texto' ).value );
			redes.forEach( function ( r ) { d.append( 'redes[]', r ); } );
			b.disabled = true; msg( 'nva-msg3', 'Publicando… puede tardar hasta un minuto.' );
			post( d ).then( function ( r ) {
				var out = $( 'nva-msg3' ); out.innerHTML = '';
				if ( ! r.success ) { b.disabled = false; msg( 'nva-msg3', '❌ ' + ( r.data && r.data.mensaje ? r.data.mensaje : 'Error' ), 'error' ); return; }
				r.data.resultados.forEach( function ( x ) {
					var p = document.createElement( 'div' ); p.className = 'nva-msg ' + ( x.ok ? 'ok' : 'error' );
					p.textContent = x.ok ? '✅ ' + x.red + ': publicado ' : '❌ ' + x.red + ': ' + x.error;
					if ( x.ok && x.url ) { var a = document.createElement( 'a' ); a.href = x.url; a.target = '_blank'; a.textContent = 'ver'; p.appendChild( a ); }
					out.appendChild( p );
				} );
			} ).catch( function () { b.disabled = false; msg( 'nva-msg3', '❌ No se pudo contactar al servidor.', 'error' ); } );
		} );
		dibujar();
	}
	if ( window.NavitPubli ) { navitAltaInicio(); } else { window.addEventListener( 'load', navitAltaInicio ); }
	</script>
	<?php
}
