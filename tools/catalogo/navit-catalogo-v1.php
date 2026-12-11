<?php
/**
 * Plugin Name: Navit – Catálogo maestro v1.0 (un solo uso)
 * Description: Crea categorías, subcategorías y atributos globales de "NAVIT — Arquitectura maestra del catálogo" y retira la estructura anterior. Se ejecuta una sola vez y registra todo en wp-content/uploads/navit/catalogo-v1-log.txt.
 *
 * Se guarda en GitHub en tools/catalogo/. En el servidor vive en mu-plugins solo mientras se ejecuta.
 */

defined( 'ABSPATH' ) || exit;

add_action( 'init', 'navit_catalogo_v1_run', 99 );

function navit_catalogo_v1_log( $msg ) {
	$dir = WP_CONTENT_DIR . '/uploads/navit';
	if ( ! is_dir( $dir ) ) {
		wp_mkdir_p( $dir );
	}
	file_put_contents( $dir . '/catalogo-v1-log.txt', $msg . "\n", FILE_APPEND );
}

/** Árbol de categorías (sección 2.2). nombre => [slug, descripción, hijos]. */
function navit_catalogo_v1_arbol() {
	return array(
		array( 'Joyería', 'joyeria', 'Collares, aretes, pulseras, anillos, dijes y conjuntos.', array(
			array( 'Collares', 'collares' ),
			array( 'Aretes', 'aretes' ),
			array( 'Pulseras', 'pulseras' ),
			array( 'Anillos', 'anillos' ),
			array( 'Dijes y colgantes', 'dijes-colgantes' ),
			array( 'Tobilleras', 'tobilleras' ),
			array( 'Sets y conjuntos', 'sets-joyeria' ),
			array( 'Esclavas', 'esclavas' ),
		) ),
		array( 'Bisutería', 'bisuteria', 'Joyería de moda y accesorios de fantasía.', array(
			array( 'Collares', 'collares-bisuteria' ),
			array( 'Aretes', 'aretes-bisuteria' ),
			array( 'Pulseras', 'pulseras-bisuteria' ),
			array( 'Anillos', 'anillos-bisuteria' ),
			array( 'Dijes y colgantes', 'dijes-colgantes-bisuteria' ),
			array( 'Tobilleras', 'tobilleras-bisuteria' ),
			array( 'Sets y conjuntos', 'sets-bisuteria' ),
			array( 'Accesorios de bisutería', 'accesorios-bisuteria' ),
		) ),
		array( 'Regalos', 'regalos', 'Peluches, tazas, empaques y detalles especiales.', array(
			array( 'Peluches', 'peluches', array(
				array( 'Peluches pequeños', 'peluches-pequenos' ),
				array( 'Peluches medianos', 'peluches-medianos' ),
				array( 'Peluches grandes', 'peluches-grandes' ),
			) ),
			array( 'Tazas', 'tazas', array(
				array( 'Tazas decorativas', 'tazas-decorativas' ),
				array( 'Tazas para regalo', 'tazas-regalo' ),
				array( 'Tazas personalizadas', 'tazas-personalizadas' ),
			) ),
			array( 'Cajas y empaques', 'cajas-empaques', array(
				array( 'Cajas para joyería', 'cajas-joyeria' ),
				array( 'Bolsas de regalo', 'bolsas-regalo' ),
				array( 'Empaques especiales', 'empaques-especiales' ),
			) ),
			array( 'Accesorios de regalo', 'accesorios-regalo' ),
			array( 'Detalles especiales', 'detalles-especiales' ),
			array( 'Otros regalos', 'otros-regalos' ),
		) ),
		array( 'Accesorios', 'accesorios', 'Complementos personales y accesorios de moda.', array(
			array( 'Accesorios para cabello', 'accesorios-cabello' ),
			array( 'Accesorios personales', 'accesorios-personales' ),
			array( 'Accesorios de moda', 'accesorios-moda' ),
			array( 'Accesorios complementarios', 'accesorios-complementarios' ),
		) ),
		array( 'Kits y conjuntos', 'kits-conjuntos', 'Paquetes comerciales y combinaciones de productos.', array(
			array( 'Kits de joyería', 'kits-joyeria' ),
			array( 'Kits de regalo', 'kits-regalo' ),
			array( 'Sets de collares y aretes', 'sets-collares-aretes' ),
			array( 'Sets de pulseras', 'sets-pulseras' ),
			array( 'Paquetes especiales', 'paquetes-especiales' ),
			array( 'Combos promocionales', 'combos-promocionales' ),
		) ),
		array( 'Nuevos ingresos', 'nuevos-ingresos', 'Productos recién incorporados al inventario.', array() ),
		array( 'Ofertas', 'ofertas', 'Descuentos, promociones y últimas piezas.', array() ),
	);
}

/** Atributos globales (secciones 3.1, 3.2 y 3.4). [nombre, slug, valores]. */
function navit_catalogo_v1_atributos() {
	return array(
		array( 'Material', 'material', array( 'Plata 925', 'Acero inoxidable', 'Aleación de bisutería', 'Otros' ) ),
		array( 'Acabado', 'acabado', array( 'Rodio', 'Plateado', 'Dorado', 'Oro rosa', 'Natural', 'Sin recubrimiento declarado' ) ),
		array( 'Público', 'publico', array( 'Mujer', 'Hombre', 'Unisex' ) ),
		array( 'Color', 'color', array( 'Plateado', 'Dorado', 'Oro rosa', 'Multicolor', 'Otros' ) ),
		array( 'Tipo de producto', 'tipo-producto', array( 'Collar', 'Arete', 'Pulsera', 'Anillo', 'Dije', 'Tobillera', 'Esclava', 'Set' ) ),
		array( 'Estilo', 'estilo', array( 'Clásico', 'Elegante', 'Minimalista', 'Moderno', 'Romántico', 'Casual' ) ),
		array( 'Ocasión', 'ocasion', array( 'Diario', 'Cumpleaños', 'Aniversario', 'Celebración', 'Regalo' ) ),
		array( 'Disponibilidad', 'disponibilidad', array( 'En existencia', 'Agotado', 'Bajo pedido' ) ),
		array( 'Piedra', 'piedra', array( 'Zirconia', 'Cristal', 'Perla', 'Sin piedra', 'Otras' ) ),
		array( 'Color de piedra', 'color-piedra', array( 'Blanco', 'Azul', 'Rojo', 'Verde', 'Multicolor' ) ),
		array( 'Largo', 'largo', array() ),
		array( 'Talla', 'talla', array() ),
		array( 'Ajuste', 'ajuste', array( 'Ajustable', 'Fijo' ) ),
		array( 'Tipo de cierre', 'tipo-cierre', array( 'Broche', 'Presión', 'Gancho', 'Mosquetón' ) ),
		array( 'Presentación', 'presentacion', array( 'Individual', 'Set', 'Paquete' ) ),
		array( 'Personalización', 'personalizacion', array( 'Disponible', 'No disponible' ) ),
		array( 'Empaque de regalo', 'empaque-regalo', array( 'Incluido', 'Opcional', 'No incluido' ) ),
	);
}

/** Crea o actualiza una categoría por slug y devuelve su ID. */
function navit_catalogo_v1_cat( $nombre, $slug, $padre, $orden, $desc = '' ) {
	$t = get_term_by( 'slug', $slug, 'product_cat' );
	if ( $t ) {
		wp_update_term( $t->term_id, 'product_cat', array( 'name' => $nombre, 'parent' => $padre, 'description' => $desc ) );
		$id = (int) $t->term_id;
		navit_catalogo_v1_log( "Actualizada: $nombre ($slug)" );
	} else {
		$r = wp_insert_term( $nombre, 'product_cat', array( 'slug' => $slug, 'parent' => $padre, 'description' => $desc ) );
		if ( is_wp_error( $r ) ) {
			navit_catalogo_v1_log( "ERROR categoría $nombre ($slug): " . $r->get_error_message() );
			return 0;
		}
		$id = (int) $r['term_id'];
		navit_catalogo_v1_log( "Creada: $nombre ($slug)" );
	}
	update_term_meta( $id, 'order', $orden );
	return $id;
}

function navit_catalogo_v1_run() {
	if ( ! function_exists( 'wc_create_attribute' ) || get_option( 'navit_catalogo_v1_done' ) ) {
		return;
	}
	if ( ! add_option( 'navit_catalogo_v1_lock', time(), '', 'no' ) ) {
		return; // Otra petición ya lo está ejecutando.
	}

	navit_catalogo_v1_log( 'Inicio: ' . gmdate( 'c' ) );

	// 0) Seguridad: no tocar nada si ya hay productos.
	$conteo = 0;
	foreach ( (array) wp_count_posts( 'product' ) as $n ) {
		$conteo += (int) $n;
	}
	if ( $conteo > 0 ) {
		navit_catalogo_v1_log( "ALTO: hay $conteo productos. No se cambió nada." );
		update_option( 'navit_catalogo_v1_done', 'abortado-productos' );
		return;
	}

	// 1) Categorías: crear/actualizar el árbol nuevo.
	$conservar = array( (int) get_option( 'default_product_cat' ) );
	$orden     = 0;
	foreach ( navit_catalogo_v1_arbol() as $c ) {
		$id1         = navit_catalogo_v1_cat( $c[0], $c[1], 0, $orden++, $c[2] );
		$conservar[] = $id1;
		$o2          = 0;
		foreach ( $c[3] as $s ) {
			$id2         = navit_catalogo_v1_cat( $s[0], $s[1], $id1, $o2++ );
			$conservar[] = $id2;
			$o3          = 0;
			foreach ( isset( $s[2] ) ? $s[2] : array() as $n ) {
				$conservar[] = navit_catalogo_v1_cat( $n[0], $n[1], $id2, $o3++ );
			}
		}
	}

	// 2) Categorías anteriores que no están en la propuesta: se borran (hijas primero).
	$viejas = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false, 'exclude' => $conservar, 'orderby' => 'parent', 'order' => 'DESC' ) );
	foreach ( (array) $viejas as $t ) {
		wp_delete_term( $t->term_id, 'product_cat' );
		navit_catalogo_v1_log( "Borrada categoría anterior: {$t->name} ({$t->slug})" );
	}

	// 3) Atributos globales.
	$existentes = array();
	foreach ( wc_get_attribute_taxonomies() as $a ) {
		$existentes[ $a->attribute_name ] = (int) $a->attribute_id;
	}
	$nuevos = array();
	foreach ( navit_catalogo_v1_atributos() as $a ) {
		list( $nombre, $slug, $valores ) = $a;
		$nuevos[] = $slug;
		$args     = array( 'name' => $nombre, 'slug' => $slug, 'type' => 'select', 'order_by' => 'menu_order', 'has_archives' => false );
		if ( isset( $existentes[ $slug ] ) ) {
			wc_update_attribute( $existentes[ $slug ], $args );
			navit_catalogo_v1_log( "Atributo actualizado: $nombre (pa_$slug)" );
		} else {
			$r = wc_create_attribute( $args );
			if ( is_wp_error( $r ) ) {
				navit_catalogo_v1_log( "ERROR atributo $nombre: " . $r->get_error_message() );
				continue;
			}
			navit_catalogo_v1_log( "Atributo creado: $nombre (pa_$slug)" );
		}
		$tax = 'pa_' . $slug;
		if ( ! taxonomy_exists( $tax ) ) {
			register_taxonomy( $tax, array( 'product' ), array( 'hierarchical' => false, 'show_ui' => false, 'query_var' => true, 'rewrite' => false ) );
		}
		// Valores: borra los que no estén en la propuesta, crea los que falten, en orden.
		$quedan = array();
		foreach ( $valores as $i => $v ) {
			$t = get_term_by( 'name', $v, $tax );
			if ( ! $t ) {
				$r = wp_insert_term( $v, $tax );
				if ( is_wp_error( $r ) ) {
					navit_catalogo_v1_log( "  ERROR valor $v: " . $r->get_error_message() );
					continue;
				}
				$tid = (int) $r['term_id'];
				navit_catalogo_v1_log( "  + $v" );
			} else {
				$tid = (int) $t->term_id;
			}
			update_term_meta( $tid, 'order', $i );
			$quedan[] = $tid;
		}
		foreach ( (array) get_terms( array( 'taxonomy' => $tax, 'hide_empty' => false, 'exclude' => $quedan ) ) as $t ) {
			wp_delete_term( $t->term_id, $tax );
			navit_catalogo_v1_log( "  - borrado valor anterior: {$t->name}" );
		}
	}

	// 4) Atributos anteriores que no están en la propuesta.
	foreach ( $existentes as $slug => $id ) {
		if ( ! in_array( $slug, $nuevos, true ) ) {
			wc_delete_attribute( $id );
			navit_catalogo_v1_log( "Atributo anterior borrado: pa_$slug" );
		}
	}

	delete_transient( 'wc_attribute_taxonomies' );
	flush_rewrite_rules( false );
	update_option( 'navit_catalogo_v1_done', gmdate( 'c' ) );
	delete_option( 'navit_catalogo_v1_lock' );
	navit_catalogo_v1_log( 'OK: catálogo maestro v1.0 creado. Fin: ' . gmdate( 'c' ) );
}
