<?php
/**
 * Navit Admin → Dashboard de ventas y utilidades.
 * Periodos: hoy, esta semana, este mes, este año, mes y año elegidos, rango libre.
 * Gráficas (Chart.js), impresión y exportación a Excel (ExcelJS) de tablas y gráficas.
 * Solo cuenta pedidos pagados (wc_get_is_paid_statuses), igual que Utilidades.
 */
defined( 'ABSPATH' ) || exit;

define( 'NAVIT_DASH_VER', '1.0.5' );

/**
 * Zona horaria del reporte. Si el sitio sigue en UTC (sin zona configurada), usa la de la tienda (Mérida)
 * para que "hoy" y "esta semana" correspondan al día real de la tienda.
 */
function navit_dash_tz() {
	if ( '' === (string) get_option( 'timezone_string' ) && 0.0 === (float) get_option( 'gmt_offset' ) ) {
		return new DateTimeZone( 'America/Merida' );
	}
	return wp_timezone();
}

/**
 * Mermas y faltantes de inventario (Navit → Inventario) a costo, entre $ini y $fin.
 * Solo cuentan los ajustes que bajaron existencias (cambio negativo × costo unitario guardado).
 */
function navit_dash_mermas( $ini, $fin ) {
	if ( ! function_exists( 'navit_inv_movimientos' ) ) {
		return array( 'monto' => 0, 'piezas' => 0 );
	}
	$tz  = navit_dash_tz();
	$r   = array( 'monto' => 0, 'piezas' => 0 );
	$a   = $ini->getTimestamp();
	$b   = $fin->getTimestamp();
	foreach ( navit_inv_movimientos() as $m ) {
		if ( empty( $m['fecha'] ) || ! isset( $m['cambio'] ) || (int) $m['cambio'] >= 0 ) {
			continue;
		}
		try {
			$t = ( new DateTimeImmutable( $m['fecha'], $tz ) )->getTimestamp();
		} catch ( Exception $e ) {
			continue;
		}
		if ( $t < $a || $t > $b ) {
			continue;
		}
		$r['piezas'] += - (int) $m['cambio'];
		$r['monto']  += - (int) $m['cambio'] * (float) ( isset( $m['costo'] ) ? $m['costo'] : 0 );
	}
	$r['monto'] = round( $r['monto'], 2 );
	return $r;
}

/** Quién puede ver el dashboard y el menú Administración: solo administradores. */
function navit_dash_puede() {
	return current_user_can( 'manage_options' );
}

/** Páginas del menú Administración (wp-admin y barra superior del sitio). Dashboard siempre primero. */
function navit_admin_menu_items() {
	$pedidos = ( class_exists( '\\Automattic\\WooCommerce\\Utilities\\OrderUtil' ) && \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled() )
		? 'admin.php?page=wc-orders' : 'edit.php?post_type=shop_order';
	$items = array(
		array( 'navit-dashboard', 'Panel de ventas', 'admin.php?page=navit-dashboard' ),
		array( 'navit-venta-rapida', 'Venta rápida', 'admin.php?page=navit-venta-rapida' ),
		array( 'navit-corte-caja', 'Corte de caja', 'admin.php?page=navit-corte-caja' ),
		array( 'navit-utilidades', 'Utilidades', 'admin.php?page=navit-utilidades' ),
		array( 'navit-compras', 'Compras', 'admin.php?page=navit-compras' ),
		array( 'pedidos', 'Pedidos', $pedidos ),
		array( 'productos', 'Productos', 'edit.php?post_type=product' ),
		array( 'navit-redes', 'Redes sociales', 'admin.php?page=navit-redes' ),
	);
	// Otros módulos (navit-admin-extra: Clientes, Alta rápida, Inventario) se agregan con este filtro.
	return apply_filters( 'navit_admin_menu_items', $items );
}

/*
 * wp-admin: menú "Administración" solo para administradores, con Dashboard como primer submenú.
 * Para ellos se oculta el menú "Navit" (sus páginas siguen abiertas desde Administración).
 * Gerente y Vendedor siguen viendo "Navit" como antes, sin Dashboard.
 */
add_action( 'admin_menu', function () {
	if ( ! navit_dash_puede() ) {
		return;
	}
	add_menu_page( 'Administración', 'Administración', 'manage_options', 'navit-dashboard', 'navit_dash_pagina', 'dashicons-chart-area', 2 );
	add_submenu_page( 'navit-dashboard', 'Panel de ventas', 'Panel de ventas', 'manage_options', 'navit-dashboard', 'navit_dash_pagina' );
	foreach ( array_slice( navit_admin_menu_items(), 1 ) as $it ) {
		add_submenu_page( 'navit-dashboard', $it[1], $it[1], 'manage_options', $it[2] );
	}
}, 30 );
// Solo se oculta a la vista (no se quita), para no afectar el acceso a sus páginas.
add_action( 'admin_head', function () {
	if ( navit_dash_puede() ) {
		echo '<style>#toplevel_page_navit-utilidades{display:none!important}</style>';
	}
} );
// Resalta "Administración" cuando el administrador está en Venta rápida, Utilidades o Redes.
add_filter( 'parent_file', function ( $parent ) {
	global $plugin_page;
	if ( navit_dash_puede() && in_array( $plugin_page, array( 'navit-venta-rapida', 'navit-corte-caja', 'navit-utilidades', 'navit-compras', 'navit-redes', 'navit-clientes', 'navit-alta-rapida', 'navit-inventario' ), true ) ) {
		return 'navit-dashboard';
	}
	return $parent;
} );
add_filter( 'submenu_file', function ( $sub ) {
	global $plugin_page;
	if ( navit_dash_puede() && in_array( $plugin_page, array( 'navit-venta-rapida', 'navit-corte-caja', 'navit-utilidades', 'navit-compras', 'navit-redes', 'navit-clientes', 'navit-alta-rapida', 'navit-inventario' ), true ) ) {
		return 'admin.php?page=' . $plugin_page;
	}
	return $sub;
} );

add_action( 'admin_enqueue_scripts', function ( $hook ) {
	if ( false === strpos( $hook, 'navit-dashboard' ) || ! navit_dash_puede() ) {
		return;
	}
	$base = plugins_url( 'assets/', dirname( __FILE__ ) ); // assets/ está junto a includes/.
	wp_enqueue_style( 'navit-dash', $base . 'dashboard.css', array(), NAVIT_DASH_VER );
	wp_enqueue_script( 'navit-chartjs', $base . 'chart.umd.min.js', array(), '4.6.3', true );
	wp_enqueue_script( 'navit-exceljs', $base . 'exceljs.min.js', array(), '4.4.0', true );
	// Si otro plugin carga un cargador AMD, las librerías no se registran en window: lo apartamos mientras cargan.
	wp_add_inline_script( 'navit-chartjs', 'window.__nvdDefine=window.define;window.define=undefined;', 'before' );
	wp_add_inline_script( 'navit-exceljs', 'if(window.__nvdDefine){window.define=window.__nvdDefine;}', 'after' );
	wp_enqueue_script( 'navit-dash', $base . 'dashboard.js', array( 'navit-chartjs', 'navit-exceljs' ), NAVIT_DASH_VER, true );
} );

/* ------------------------------------------------------------------
 * Periodo
 * ------------------------------------------------------------------ */

function navit_dash_meses() {
	return array( 1 => 'Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre' );
}

/** Fecha en español sin depender del idioma del sitio: "7 dic 2026" o "7 de diciembre de 2026". */
function navit_dash_fecha( $d, $larga = false, $anio = true ) {
	$m = navit_dash_meses();
	$n = (int) $d->format( 'n' );
	if ( $larga ) {
		return $d->format( 'j' ) . ' de ' . strtolower( $m[ $n ] ) . ( $anio ? ' de ' . $d->format( 'Y' ) : '' );
	}
	return $d->format( 'j' ) . ' ' . strtolower( mb_substr( $m[ $n ], 0, 3 ) ) . ( $anio ? ' ' . $d->format( 'Y' ) : '' );
}

/**
 * Lee el periodo de la URL. Devuelve ini/fin (fin = hasta donde hay datos), fin_vista
 * (hasta donde se dibujan las barras), el periodo anterior para comparar y la etiqueta.
 */
function navit_dash_periodo() {
	$tz    = navit_dash_tz();
	$ahora = new DateTimeImmutable( 'now', $tz );
	$hoy   = $ahora->setTime( 0, 0 );
	$meses = navit_dash_meses();

	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- solo lectura.
	$tipo = isset( $_GET['periodo'] ) ? sanitize_key( $_GET['periodo'] ) : 'mes';
	$mes  = isset( $_GET['mes'] ) ? max( 1, min( 12, absint( $_GET['mes'] ) ) ) : (int) $ahora->format( 'n' );
	$anio = isset( $_GET['anio'] ) ? max( 2020, min( 2100, absint( $_GET['anio'] ) ) ) : (int) $ahora->format( 'Y' );
	$d1   = isset( $_GET['desde'] ) ? sanitize_text_field( wp_unslash( $_GET['desde'] ) ) : '';
	$d2   = isset( $_GET['hasta'] ) ? sanitize_text_field( wp_unslash( $_GET['hasta'] ) ) : '';
	// phpcs:enable

	if ( 'mes_sel' === $tipo && isset( $_GET['mes'] ) && 0 === absint( $_GET['mes'] ) ) { // phpcs:ignore
		$tipo = 'anio_sel';
	}
	$inicio_semana = (int) get_option( 'start_of_week', 1 );

	switch ( $tipo ) {
		case 'hoy':
			$ini   = $hoy;
			$fin   = $ahora;
			$vista = $hoy->setTime( 23, 59, 59 );
			$prev  = array( $ini->modify( '-1 day' ), $fin->modify( '-1 day' ) );
			$etq   = 'Hoy, ' . navit_dash_fecha( $ahora, true );
			$cmp   = 'ayer a la misma hora';
			break;
		case 'semana':
			$dif   = ( (int) $hoy->format( 'w' ) - $inicio_semana + 7 ) % 7;
			$ini   = $hoy->modify( "-{$dif} days" );
			$fin   = $ahora;
			$vista = $ini->modify( '+6 days' )->setTime( 23, 59, 59 );
			$prev  = array( $ini->modify( '-7 days' ), $fin->modify( '-7 days' ) );
			$etq   = 'Esta semana: ' . navit_dash_fecha( $ini, false, false ) . ' – ' . navit_dash_fecha( $vista );
			$cmp   = 'los mismos días de la semana pasada';
			break;
		case 'anio':
			$ini   = $hoy->setDate( (int) $hoy->format( 'Y' ), 1, 1 );
			$fin   = $ahora;
			$vista = $ini->setDate( (int) $ini->format( 'Y' ), 12, 31 )->setTime( 23, 59, 59 );
			$prev  = array( $ini->modify( '-1 year' ), $fin->modify( '-1 year' ) );
			$etq   = 'Este año (' . $ini->format( 'Y' ) . ')';
			$cmp   = 'el mismo periodo del año pasado';
			break;
		case 'mes_sel':
			$ini   = $hoy->setDate( $anio, $mes, 1 );
			$vista = $ini->modify( 'last day of this month' )->setTime( 23, 59, 59 );
			$fin   = $vista;
			$p_ini = $ini->modify( 'first day of previous month' );
			$prev  = array( $p_ini, $p_ini->modify( 'last day of this month' )->setTime( 23, 59, 59 ) );
			$etq   = $meses[ $mes ] . ' ' . $anio;
			$cmp   = $meses[ (int) $p_ini->format( 'n' ) ] . ' ' . $p_ini->format( 'Y' );
			break;
		case 'anio_sel':
			$ini   = $hoy->setDate( $anio, 1, 1 );
			$vista = $ini->setDate( $anio, 12, 31 )->setTime( 23, 59, 59 );
			$fin   = $vista;
			$prev  = array( $ini->modify( '-1 year' ), $fin->modify( '-1 year' ) );
			$etq   = 'Año ' . $anio;
			$cmp   = 'el año ' . ( $anio - 1 );
			break;
		case 'rango':
			$a = DateTimeImmutable::createFromFormat( '!Y-m-d', $d1, $tz );
			$b = DateTimeImmutable::createFromFormat( '!Y-m-d', $d2, $tz );
			if ( $a && $b ) {
				if ( $b < $a ) {
					list( $a, $b ) = array( $b, $a );
				}
				$ini   = $a;
				$vista = $b->setTime( 23, 59, 59 );
				$fin   = $vista;
				$dias  = (int) $ini->diff( $b )->days + 1;
				$prev  = array( $ini->modify( "-{$dias} days" ), $fin->modify( "-{$dias} days" ) );
				$etq   = navit_dash_fecha( $ini ) . ' – ' . navit_dash_fecha( $vista );
				$cmp   = "los {$dias} días anteriores";
				break;
			}
			// Rango incompleto: cae a "este mes".
			$tipo = 'mes';
			// no break.
		case 'mes':
		default:
			$tipo  = 'mes';
			$ini   = $hoy->modify( 'first day of this month' );
			$fin   = $ahora;
			$vista = $ini->modify( 'last day of this month' )->setTime( 23, 59, 59 );
			$prev  = array( $ini->modify( 'first day of previous month' ), $fin->modify( '-1 month' ) );
			$etq   = 'Este mes: ' . $meses[ (int) $ini->format( 'n' ) ] . ' ' . $ini->format( 'Y' );
			$cmp   = 'los mismos días del mes pasado';
	}

	$dias_vista = (int) $ini->diff( $vista )->days + 1;
	if ( 'hoy' === $tipo || $dias_vista <= 1 ) {
		$gran = 'hora';
	} elseif ( $dias_vista <= 62 ) {
		$gran = 'dia';
	} else {
		$gran = 'mes';
	}

	return array(
		'tipo'  => $tipo,
		'mes'   => $mes,
		'anio'  => $anio,
		'desde' => $ini->format( 'Y-m-d' ),
		'hasta' => $vista->format( 'Y-m-d' ),
		'ini'   => $ini,
		'fin'   => $fin,
		'vista' => $vista,
		'prev'  => $prev,
		'gran'  => $gran,
		'etq'   => $etq,
		'cmp'   => $cmp,
	);
}

/* ------------------------------------------------------------------
 * Datos
 * ------------------------------------------------------------------ */

function navit_dash_canal( $order ) {
	if ( 'navit-venta-rapida' === $order->get_created_via() ) {
		return 'Venta rápida';
	}
	$pg = (int) get_option( 'navit_cliente_publico_general' );
	if ( ( $pg && (int) $order->get_customer_id() === $pg ) || 'admin' === $order->get_created_via() ) {
		return 'Mostrador';
	}
	return 'Tienda en línea';
}

/** Categoría principal del producto (la primera de primer nivel que no sea de temporada o público). */
function navit_dash_categoria( $product_id ) {
	static $cache = array();
	if ( isset( $cache[ $product_id ] ) ) {
		return $cache[ $product_id ];
	}
	$genericas = array( 'regalos', 'para-ella', 'para-el', 'para-ellos', 'novedades', 'ofertas', 'uncategorized', 'sin-categorizar' );
	$terms     = get_the_terms( $product_id, 'product_cat' );
	$nombre    = 'Sin categoría';
	$respaldo  = '';
	if ( $terms && ! is_wp_error( $terms ) ) {
		usort( $terms, function ( $a, $b ) {
			return $a->term_id <=> $b->term_id;
		} );
		foreach ( $terms as $t ) {
			$raiz = $t;
			while ( $raiz->parent ) {
				$padre = get_term( $raiz->parent, 'product_cat' );
				if ( ! $padre || is_wp_error( $padre ) ) {
					break;
				}
				$raiz = $padre;
			}
			if ( ! in_array( $raiz->slug, $genericas, true ) ) {
				$nombre = $raiz->name;
				break;
			}
			if ( ! $respaldo ) {
				$respaldo = $raiz->name;
			}
		}
		if ( 'Sin categoría' === $nombre && $respaldo ) {
			$nombre = $respaldo;
		}
	}
	$cache[ $product_id ] = html_entity_decode( $nombre, ENT_QUOTES, 'UTF-8' );
	return $cache[ $product_id ];
}

/** Lista vacía de cubetas (horas, días o meses) entre dos fechas. */
function navit_dash_cubetas( $ini, $vista, $gran ) {
	$out   = array();
	$meses = array( 1 => 'ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic' );
	$dias  = array( 'dom', 'lun', 'mar', 'mié', 'jue', 'vie', 'sáb' );
	if ( 'hora' === $gran ) {
		for ( $h = 0; $h < 24; $h++ ) {
			$out[ sprintf( '%02d', $h ) ] = sprintf( '%02d:00', $h );
		}
	} elseif ( 'dia' === $gran ) {
		for ( $d = $ini; $d <= $vista; $d = $d->modify( '+1 day' ) ) {
			$out[ $d->format( 'Y-m-d' ) ] = $dias[ (int) $d->format( 'w' ) ] . ' ' . $d->format( 'j' ) . ' ' . $meses[ (int) $d->format( 'n' ) ];
		}
	} else {
		for ( $d = $ini->modify( 'first day of this month' ); $d <= $vista; $d = $d->modify( 'first day of next month' ) ) {
			$out[ $d->format( 'Y-m' ) ] = $meses[ (int) $d->format( 'n' ) ] . ' ' . $d->format( 'Y' );
		}
	}
	return $out;
}

/**
 * Junta ventas, costo y utilidad del periodo. $canal = '' para todos.
 * Con $detalle = false solo devuelve los totales (para el periodo anterior).
 */
function navit_dash_datos( $ini, $fin, $gran, $vista, $canal = '', $detalle = true ) {
	$pedidos = wc_get_orders( array(
		'limit'        => -1,
		'status'       => wc_get_is_paid_statuses(),
		'type'         => 'shop_order',
		'date_created' => $ini->getTimestamp() . '...' . $fin->getTimestamp(),
		'orderby'      => 'date',
		'order'        => 'ASC',
	) );

	$tot = array( 'ventas' => 0, 'costo' => 0, 'util' => 0, 'pedidos' => 0, 'piezas' => 0 );
	$serie = array();
	$etqs  = array();
	if ( $detalle ) {
		$etqs = navit_dash_cubetas( $ini, $vista, $gran );
		foreach ( $etqs as $k => $l ) {
			$serie[ $k ] = array( 'ventas' => 0, 'costo' => 0, 'util' => 0, 'pedidos' => 0, 'piezas' => 0 );
		}
	}
	$canales = array();
	foreach ( array( 'Tienda en línea', 'Venta rápida', 'Mostrador' ) as $c ) {
		$canales[ $c ] = array( 'ventas' => 0, 'costo' => 0, 'util' => 0, 'pedidos' => 0, 'piezas' => 0 );
	}
	$prods = array();
	$cats  = array();
	$lista = array();
	$sin_costo = 0;

	foreach ( $pedidos as $order ) {
		$c = navit_dash_canal( $order );
		if ( $canal && $canal !== $c ) {
			continue;
		}
		$o_v = 0;
		$o_c = 0;
		$o_q = 0;
		foreach ( $order->get_items() as $item_id => $item ) {
			$pid = $item->get_variation_id() ?: $item->get_product_id();
			$qty = (int) $item->get_quantity() + (int) $order->get_qty_refunded_for_item( $item_id ); // reembolsado viene negativo.
			$vta = (float) $item->get_total() - (float) $order->get_total_refunded_for_item( $item_id );
			if ( $qty <= 0 && $vta <= 0 ) {
				continue;
			}
			$c_unit = $item->get_meta( NAVIT_ADMIN_COSTO_META, true );
			if ( '' === $c_unit || null === $c_unit ) {
				$prod   = $pid ? wc_get_product( $pid ) : null;
				$c_unit = $prod ? (float) $prod->get_meta( NAVIT_ADMIN_COSTO_META ) : 0;
			}
			$qty   = max( 0, $qty );
			$costo = (float) $c_unit * $qty;
			if ( $detalle && (float) $c_unit <= 0 && $qty > 0 ) {
				$sin_costo += $qty;
			}
			$o_v += $vta;
			$o_c += $costo;
			$o_q += $qty;

			if ( $detalle ) {
				$k = $pid ? $pid : 'x' . $item->get_name();
				if ( ! isset( $prods[ $k ] ) ) {
					$p = $pid ? wc_get_product( $pid ) : null;
					$prods[ $k ] = array(
						'nombre' => html_entity_decode( $p ? $p->get_name() : $item->get_name(), ENT_QUOTES, 'UTF-8' ),
						'sku'    => $p ? $p->get_sku() : '',
						'cat'    => navit_dash_categoria( $item->get_product_id() ),
						'piezas' => 0,
						'ventas' => 0,
						'costo'  => 0,
						'util'   => 0,
					);
				}
				$prods[ $k ]['piezas'] += $qty;
				$prods[ $k ]['ventas'] += $vta;
				$prods[ $k ]['costo']  += $costo;
				$prods[ $k ]['util']   += $vta - $costo;

				$cat = $prods[ $k ]['cat'];
				if ( ! isset( $cats[ $cat ] ) ) {
					$cats[ $cat ] = array( 'ventas' => 0, 'costo' => 0, 'util' => 0, 'piezas' => 0 );
				}
				$cats[ $cat ]['ventas'] += $vta;
				$cats[ $cat ]['costo']  += $costo;
				$cats[ $cat ]['util']   += $vta - $costo;
				$cats[ $cat ]['piezas'] += $qty;
			}
		}
		if ( $o_q <= 0 && $o_v <= 0 ) {
			continue;
		}
		$tot['ventas']  += $o_v;
		$tot['costo']   += $o_c;
		$tot['util']    += $o_v - $o_c;
		$tot['pedidos'] += 1;
		$tot['piezas']  += $o_q;

		if ( $detalle ) {
			$f = ( new DateTimeImmutable( '@' . $order->get_date_created()->getTimestamp() ) )->setTimezone( navit_dash_tz() );
			$k = 'hora' === $gran ? $f->format( 'H' ) : ( 'dia' === $gran ? $f->format( 'Y-m-d' ) : $f->format( 'Y-m' ) );
			if ( isset( $serie[ $k ] ) ) {
				$serie[ $k ]['ventas']  += $o_v;
				$serie[ $k ]['costo']   += $o_c;
				$serie[ $k ]['util']    += $o_v - $o_c;
				$serie[ $k ]['pedidos'] += 1;
				$serie[ $k ]['piezas']  += $o_q;
			}
			$canales[ $c ]['ventas']  += $o_v;
			$canales[ $c ]['costo']   += $o_c;
			$canales[ $c ]['util']    += $o_v - $o_c;
			$canales[ $c ]['pedidos'] += 1;
			$canales[ $c ]['piezas']  += $o_q;

			$cliente = trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() );
			$lista[] = array(
				'id'      => $order->get_id(),
				'numero'  => $order->get_order_number(),
				'fecha'   => $f->format( 'Y-m-d H:i' ),
				'canal'   => $c,
				'cliente' => html_entity_decode( $cliente ?: 'Público en general', ENT_QUOTES, 'UTF-8' ),
				'estado'  => wc_get_order_status_name( $order->get_status() ),
				'piezas'  => $o_q,
				'ventas'  => round( $o_v, 2 ),
				'costo'   => round( $o_c, 2 ),
				'util'    => round( $o_v - $o_c, 2 ),
				'url'     => $order->get_edit_order_url(),
			);
		}
	}

	// Mermas y faltantes del periodo (no pertenecen a un canal: solo se restan con "Todos").
	$mer                = '' === $canal ? navit_dash_mermas( $ini, $fin ) : array( 'monto' => 0, 'piezas' => 0 );
	$tot['merma']       = $mer['monto'];
	$tot['merma_pzas']  = $mer['piezas'];
	$tot['util_neta']   = round( $tot['util'] - $mer['monto'], 2 );

	if ( ! $detalle ) {
		return $tot;
	}

	$serie_out = array();
	$ahora     = new DateTimeImmutable( 'now', navit_dash_tz() );
	$hoy_k     = 'hora' === $gran ? $ahora->format( 'H' ) : ( 'dia' === $gran ? $ahora->format( 'Y-m-d' ) : $ahora->format( 'Y-m' ) );
	if ( 'hora' === $gran && $vista->format( 'Y-m-d' ) !== $ahora->format( 'Y-m-d' ) ) {
		$hoy_k = '99';
	}
	foreach ( $serie as $k => $v ) {
		$serie_out[] = array_merge( array( 'k' => $k, 'etq' => $etqs[ $k ], 'fut' => strcmp( $k, $hoy_k ) > 0 ), array_map( function ( $x ) {
			return round( $x, 2 );
		}, $v ) );
	}
	$prods = array_values( $prods );
	usort( $prods, function ( $a, $b ) {
		return $b['util'] <=> $a['util'];
	} );
	$cats_out = array();
	foreach ( $cats as $n => $v ) {
		$cats_out[] = array_merge( array( 'nombre' => $n ), $v );
	}
	usort( $cats_out, function ( $a, $b ) {
		return $b['ventas'] <=> $a['ventas'];
	} );
	$can_out = array();
	foreach ( $canales as $n => $v ) {
		$can_out[] = array_merge( array( 'nombre' => $n ), $v );
	}
	usort( $lista, function ( $a, $b ) {
		return strcmp( $b['fecha'], $a['fecha'] );
	} );

	return array(
		'tot'       => $tot,
		'serie'     => $serie_out,
		'canales'   => $can_out,
		'productos' => $prods,
		'cats'      => $cats_out,
		'pedidos'   => $lista,
		'sin_costo' => $sin_costo,
	);
}

/** Valor del inventario a costo y a precio de venta (hoy, no depende del periodo). */
function navit_dash_inventario() {
	$productos = wc_get_products( array(
		'limit'  => -1,
		'status' => array( 'publish', 'private' ),
		'type'   => array( 'simple', 'variation' ),
	) );
	$costo = 0;
	$venta = 0;
	$piezas = 0;
	foreach ( $productos as $p ) {
		if ( ! $p->managing_stock() ) {
			continue;
		}
		$s = (int) $p->get_stock_quantity();
		if ( $s <= 0 ) {
			continue;
		}
		$piezas += $s;
		$costo  += (float) $p->get_meta( NAVIT_ADMIN_COSTO_META ) * $s;
		$venta  += (float) $p->get_price() * $s;
	}
	return compact( 'costo', 'venta', 'piezas' );
}

/* ------------------------------------------------------------------
 * Página
 * ------------------------------------------------------------------ */

function navit_dash_pagina() {
	if ( ! navit_dash_puede() || ! function_exists( 'wc_get_orders' ) ) {
		wp_die( 'No tienes permiso para ver esta página.' );
	}
	$per   = navit_dash_periodo();
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$canal = isset( $_GET['canal'] ) ? sanitize_text_field( wp_unslash( $_GET['canal'] ) ) : '';
	if ( ! in_array( $canal, array( 'Tienda en línea', 'Venta rápida', 'Mostrador' ), true ) ) {
		$canal = '';
	}

	$datos = navit_dash_datos( $per['ini'], $per['fin'], $per['gran'], $per['vista'], $canal );
	$ant   = navit_dash_datos( $per['prev'][0], $per['prev'][1], $per['gran'], $per['vista'], $canal, false );
	$inv   = navit_dash_inventario();

	$logo_id  = get_theme_mod( 'custom_logo' );
	$logo_url = $logo_id ? wp_get_attachment_image_url( $logo_id, 'medium' ) : '';

	$payload = array(
		'periodo'    => array(
			'tipo'  => $per['tipo'],
			'etq'   => $per['etq'],
			'cmp'   => $per['cmp'],
			'gran'  => $per['gran'],
			'desde' => $per['desde'],
			'hasta' => $per['hasta'],
			'canal' => $canal ?: 'Todos los canales',
		),
		'datos'      => $datos,
		'anterior'   => $ant,
		'inventario' => $inv,
		'generado'   => wp_date( 'd/m/Y H:i', null, navit_dash_tz() ),
		'tienda'     => 'Navit Jewelry & Gifts',
		'usuario'    => wp_get_current_user()->display_name,
	);

	$url   = admin_url( 'admin.php' );
	$meses = navit_dash_meses();
	$anio0 = (int) wp_date( 'Y', null, navit_dash_tz() );
	$tipo  = $per['tipo'];
	$btn   = function ( $t, $label ) use ( $tipo, $url, $canal ) {
		$args = array( 'page' => 'navit-dashboard', 'periodo' => $t );
		if ( $canal ) {
			$args['canal'] = $canal;
		}
		printf(
			'<a class="nvd-seg%s" href="%s">%s</a>',
			$t === $tipo ? ' is-on' : '',
			esc_url( add_query_arg( $args, $url ) ),
			esc_html( $label )
		);
	};
	?>
	<div class="wrap nvd" id="nvd">
		<header class="nvd-head">
			<div class="nvd-brand">
				<?php if ( $logo_url ) : ?>
					<img src="<?php echo esc_url( $logo_url ); ?>" alt="" class="nvd-logo">
				<?php endif; ?>
				<div>
					<h1>Panel de ventas y utilidades</h1>
					<p class="nvd-sub"><span id="nvd-periodo"><?php echo esc_html( $per['etq'] ); ?></span><?php echo $canal ? ' · ' . esc_html( $canal ) : ''; ?></p>
				</div>
			</div>
			<div class="nvd-actions no-print">
				<button type="button" class="nvd-btn" data-act="print"><span class="dashicons dashicons-printer"></span> Imprimir</button>
				<button type="button" class="nvd-btn nvd-btn-primary" data-act="xlsx-all"><span class="dashicons dashicons-media-spreadsheet"></span> Exportar todo a Excel</button>
			</div>
			<div class="nvd-print-meta print-only">
				<?php echo esc_html( $payload['tienda'] ); ?> · Generado el <?php echo esc_html( $payload['generado'] ); ?> por <?php echo esc_html( $payload['usuario'] ); ?>
			</div>
		</header>

		<form class="nvd-filters no-print" method="get" action="<?php echo esc_url( $url ); ?>">
			<input type="hidden" name="page" value="navit-dashboard">
			<div class="nvd-segs" role="group" aria-label="Periodo">
				<?php
				$btn( 'hoy', 'Hoy' );
				$btn( 'semana', 'Esta semana' );
				$btn( 'mes', 'Este mes' );
				$btn( 'anio', 'Este año' );
				?>
			</div>
			<div class="nvd-pick<?php echo in_array( $tipo, array( 'mes_sel', 'anio_sel' ), true ) ? ' is-on' : ''; ?>">
				<label class="screen-reader-text" for="nvd-mes">Mes</label>
				<select id="nvd-mes" name="mes">
					<option value="0">Todo el año</option>
					<?php foreach ( $meses as $n => $m ) : ?>
						<option value="<?php echo (int) $n; ?>" <?php selected( 'anio_sel' !== $tipo && $per['mes'] === $n ); ?>><?php echo esc_html( $m ); ?></option>
					<?php endforeach; ?>
				</select>
				<label class="screen-reader-text" for="nvd-anio">Año</label>
				<select id="nvd-anio" name="anio">
					<?php for ( $y = $anio0; $y >= 2025; $y-- ) : ?>
						<option value="<?php echo (int) $y; ?>" <?php selected( $per['anio'], $y ); ?>><?php echo (int) $y; ?></option>
					<?php endfor; ?>
				</select>
				<button type="submit" class="nvd-btn" name="periodo" value="mes_sel" id="nvd-ver-mes">Ver</button>
			</div>
			<div class="nvd-pick<?php echo 'rango' === $tipo ? ' is-on' : ''; ?>">
				<label for="nvd-desde">Del</label>
				<input type="date" id="nvd-desde" name="desde" value="<?php echo 'rango' === $tipo ? esc_attr( $per['desde'] ) : ''; ?>">
				<label for="nvd-hasta">al</label>
				<input type="date" id="nvd-hasta" name="hasta" value="<?php echo 'rango' === $tipo ? esc_attr( $per['hasta'] ) : ''; ?>">
				<button type="submit" class="nvd-btn" name="periodo" value="rango">Ver</button>
			</div>
			<div class="nvd-pick">
				<label for="nvd-canal">Canal</label>
				<select id="nvd-canal" name="canal" data-autosubmit>
					<option value="">Todos</option>
					<?php foreach ( array( 'Tienda en línea', 'Venta rápida', 'Mostrador' ) as $c ) : ?>
						<option value="<?php echo esc_attr( $c ); ?>" <?php selected( $canal, $c ); ?>><?php echo esc_html( $c ); ?></option>
					<?php endforeach; ?>
				</select>
			</div>
		</form>

		<section class="nvd-kpis" id="nvd-kpis" aria-label="Indicadores"></section>
		<p class="nvd-note" id="nvd-note"></p>

		<section class="nvd-grid">
			<article class="nvd-card nvd-span-2" data-chart="tiempo">
				<header><h2>Ventas, costo y utilidad</h2><div class="nvd-card-act no-print"></div></header>
				<p class="nvd-hint">Cada barra es la venta total: la parte oscura es tu utilidad y la clara lo que te costó la mercancía.</p>
				<div class="nvd-canvas nvd-canvas-lg"><canvas id="nvd-c-tiempo" role="img" aria-label="Ventas, costo y utilidad por periodo"></canvas></div>
			</article>
			<article class="nvd-card" data-chart="productos">
				<header><h2>Los 10 productos con más utilidad</h2><div class="nvd-card-act no-print"></div></header>
				<div class="nvd-canvas"><canvas id="nvd-c-productos" role="img" aria-label="Productos con más utilidad"></canvas></div>
			</article>
			<article class="nvd-card" data-chart="canales">
				<header><h2>Ventas por canal</h2><div class="nvd-card-act no-print"></div></header>
				<div class="nvd-canvas"><canvas id="nvd-c-canales" role="img" aria-label="Ventas por canal"></canvas></div>
			</article>
			<article class="nvd-card" data-chart="cats">
				<header><h2>Ventas por categoría</h2><div class="nvd-card-act no-print"></div></header>
				<div class="nvd-canvas"><canvas id="nvd-c-cats" role="img" aria-label="Ventas por categoría"></canvas></div>
			</article>
			<article class="nvd-card" data-chart="margen">
				<header><h2>Margen de utilidad</h2><div class="nvd-card-act no-print"></div></header>
				<p class="nvd-hint">Qué porcentaje de cada peso vendido te queda como utilidad.</p>
				<div class="nvd-canvas"><canvas id="nvd-c-margen" role="img" aria-label="Margen de utilidad por periodo"></canvas></div>
			</article>
		</section>

		<section class="nvd-card nvd-table-card" data-table="productos">
			<header><h2>Utilidad por producto</h2><div class="nvd-card-act no-print"></div></header>
			<div class="nvd-table-wrap"><table class="nvd-table" id="nvd-t-productos"></table></div>
		</section>
		<section class="nvd-card nvd-table-card" data-table="serie">
			<header><h2 id="nvd-t-serie-title">Detalle por periodo</h2><div class="nvd-card-act no-print"></div></header>
			<div class="nvd-table-wrap"><table class="nvd-table" id="nvd-t-serie"></table></div>
		</section>
		<section class="nvd-grid nvd-grid-2">
			<div class="nvd-card nvd-table-card" data-table="canales">
				<header><h2>Por canal</h2><div class="nvd-card-act no-print"></div></header>
				<div class="nvd-table-wrap"><table class="nvd-table" id="nvd-t-canales"></table></div>
			</div>
			<div class="nvd-card nvd-table-card" data-table="cats">
				<header><h2>Por categoría</h2><div class="nvd-card-act no-print"></div></header>
				<div class="nvd-table-wrap"><table class="nvd-table" id="nvd-t-cats"></table></div>
			</div>
		</section>
		<section class="nvd-card nvd-table-card nvd-break" data-table="pedidos">
			<header><h2>Pedidos del periodo</h2><div class="nvd-card-act no-print"></div></header>
			<div class="nvd-table-wrap"><table class="nvd-table" id="nvd-t-pedidos"></table></div>
		</section>

		<p class="nvd-foot">Solo se cuentan pedidos pagados (en proceso o completados), descontando reembolsos. Utilidad = importe cobrado − costo guardado en cada venta. Ventas por fecha de creación del pedido.</p>
	</div>
	<script>window.NAVIT_DASH = <?php echo wp_json_encode( $payload ); ?>;</script>
	<?php
}
