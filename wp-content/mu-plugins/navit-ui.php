<?php
/**
 * Plugin Name: Navit – Diseño global (UI)
 * Description: Encabezados animados, tarjetas de producto, ficha de producto, carrito, pago, Mi cuenta, búsqueda y 404 con el estilo Navit (2026-12-11).
 */
defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'navit_ui_assets' ) ) {

	define( 'NAVIT_UI_VER', '1.1.1' );

	add_action( 'wp_enqueue_scripts', 'navit_ui_assets', 30 );
	function navit_ui_assets() {
		if ( is_admin() ) {
			return;
		}
		$base = WPMU_PLUGIN_URL . '/navit-ui/';
		wp_enqueue_style( 'navit-ui', $base . 'navit-ui.css', array(), NAVIT_UI_VER );
		wp_enqueue_script( 'navit-ui', $base . 'navit-ui.js', array(), NAVIT_UI_VER, true );
	}

	add_action( 'wp_head', 'navit_ui_head_flag', 1 );
	function navit_ui_head_flag() {
		echo "<script>document.documentElement.classList.add('nvu-js');</script>\n";
	}

	/** Íconos de línea (24x24). */
	function navit_ui_icon( $n ) {
		$i = array(
			'gem'    => '<path d="M6 3h12l4 6-10 12L2 9z"/><path d="M11 3 8 9l4 12 4-12-3-6M2 9h20"/>',
			'cart'   => '<circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.7 13.4a2 2 0 0 0 2 1.6h9.7a2 2 0 0 0 2-1.6L23 6H6"/>',
			'lock'   => '<rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>',
			'user'   => '<circle cx="12" cy="8" r="4.5"/><path d="M4 21a8 8 0 0 1 16 0"/>',
			'search' => '<circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/>',
			'spark'  => '<path d="M12 3l1.9 5.8L20 11l-6.1 2.2L12 19l-1.9-5.8L4 11l6.1-2.2z"/><path d="M19 3v4M17 5h4"/>',
			'tag'    => '<path d="M20.6 13.4 13.4 20.6a2 2 0 0 1-2.8 0L2 12V2h10l8.6 8.6a2 2 0 0 1 0 2.8z"/><path d="M7 7h.01"/>',
			'compass'=> '<circle cx="12" cy="12" r="9"/><path d="m16 8-2.5 5.5L8 16l2.5-5.5z"/>',
			'home'   => '<path d="m3 10 9-7 9 7v10a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><path d="M9 22V12h6v10"/>',
			'shield' => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/>',
			'gift'   => '<rect x="3" y="8" width="18" height="4" rx="1"/><path d="M12 8v13M19 12v7a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2v-7M7.5 8a2.5 2.5 0 0 1 0-5C10 3 12 8 12 8s2-5 4.5-5a2.5 2.5 0 0 1 0 5"/>',
			'chat'   => '<path d="M21 11.5a8.4 8.4 0 0 1-9 8.4 8.5 8.5 0 0 1-3.8-.9L3 21l1.9-5.2a8.4 8.4 0 0 1-.9-3.8A8.5 8.5 0 0 1 12.5 3h.5a8.5 8.5 0 0 1 8 8z"/>',
			'store'  => '<path d="M3 9l1.5-5h15L21 9"/><path d="M3 9a3 3 0 0 0 6 0 3 3 0 0 0 6 0 3 3 0 0 0 6 0"/><path d="M5 12v9h14v-9M10 21v-5h4v5"/>',
		);
		$p = isset( $i[ $n ] ) ? $i[ $n ] : $i['gem'];
		return '<svg viewBox="0 0 24 24" aria-hidden="true"><g fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">' . $p . '</g></svg>';
	}

	/** Datos del encabezado según la página. */
	function navit_ui_hero_data() {
		if ( function_exists( 'is_shop' ) && is_shop() && ! is_search() ) {
			return array( 'gem', 'Colección Navit', 'Nuestra <em>tienda</em>', 'Joyería en plata, acero inoxidable, rodio y chapa de oro, y regalos para cada ocasión.', true );
		}
		if ( is_search() ) {
			$q = get_search_query();
			return array( 'search', 'Búsqueda', 'Resultados para <em>“' . esc_html( $q ) . '”</em>', 'Estas son las piezas que encontramos para ti.', true );
		}
		if ( is_tax( array( 'product_cat', 'product_tag' ) ) || ( function_exists( 'taxonomy_is_product_attribute' ) && is_tax() && taxonomy_is_product_attribute( get_queried_object()->taxonomy ) ) ) {
			$t    = get_queried_object();
			$desc = trim( wp_strip_all_tags( term_description( $t ) ) );
			if ( ! $desc ) {
				$desc = 0 === (int) $t->count ? 'Muy pronto tendremos piezas nuevas aquí.' : sprintf( _n( '%d pieza disponible para ti.', '%d piezas seleccionadas para ti.', (int) $t->count, 'navit' ), (int) $t->count );
			}
			$eb = 'product_cat' === $t->taxonomy ? 'Colección' : ( 'product_tag' === $t->taxonomy ? 'Etiqueta' : 'Material' );
			return array( 'gem', $eb, '<em>' . esc_html( $t->name ) . '</em>', esc_html( $desc ), true );
		}
		if ( function_exists( 'is_cart' ) && is_cart() ) {
			return array( 'cart', 'Tu selección', 'Tu <em>carrito</em>', 'Revisa tus piezas antes de finalizar tu pedido.', false );
		}
		if ( function_exists( 'is_checkout' ) && is_checkout() ) {
			return array( 'lock', 'Último paso', 'Finalizar <em>compra</em>', 'Completa tus datos y confirma tu pedido.', false );
		}
		if ( function_exists( 'is_account_page' ) && is_account_page() ) {
			return is_user_logged_in()
				? array( 'user', 'Bienvenida de nuevo', 'Mi <em>cuenta</em>', 'Consulta tus pedidos y actualiza tus datos.', false )
				: array( 'user', 'Clientes Navit', 'Mi <em>cuenta</em>', 'Inicia sesión para ver tus pedidos y comprar más rápido.', false );
		}
		if ( is_404() ) {
			return array( 'compass', 'Error 404', 'Esta página <em>no existe</em>', 'Quizá la liga cambió. Busca una pieza o explora nuestras colecciones.', true );
		}
		if ( is_page( 'novedades' ) ) {
			return array( 'spark', 'Recién llegados', '<em>Novedades</em>', 'Lo más nuevo de nuestra colección, listo para ti.', true );
		}
		if ( is_page( 'ofertas' ) ) {
			return array( 'tag', 'Precios especiales', '<em>Ofertas</em>', 'Piezas con precio especial por tiempo limitado.', true );
		}
		return null;
	}

	add_filter( 'body_class', 'navit_ui_body_class' );
	function navit_ui_body_class( $c ) {
		if ( ! is_admin() && navit_ui_hero_data() ) {
			$c[] = 'nvu-con-hero';
		}
		return $c;
	}

	add_action( 'storefront_before_content', 'navit_ui_hero', 5 );
	function navit_ui_hero() {
		if ( function_exists( 'is_product' ) && is_product() ) {
			navit_ui_hero_producto();
			return;
		}
		$d = navit_ui_hero_data();
		if ( ! $d ) {
			return;
		}
		list( $ico, $eb, $titulo, $sub, $chips ) = $d;
		echo '<section class="nvu-hero">';
		echo '<i class="nvu-b" style="top:24%;left:12%"></i><i class="nvu-b" style="top:30%;right:15%;animation-delay:1.1s"></i><i class="nvu-b" style="top:66%;left:28%;animation-delay:2s"></i><i class="nvu-b" style="top:58%;right:9%;animation-delay:.6s"></i>';
		echo '<div class="nvu-hero-in">';
		echo '<span class="nvu-ico nvu-up">' . navit_ui_icon( $ico ) . '</span>'; // phpcs:ignore
		echo '<span class="nvu-eb nvu-up d2">' . esc_html( $eb ) . '</span>';
		echo '<h1 class="nvu-h1 nvu-up d3">' . wp_kses( $titulo, array( 'em' => array() ) ) . '</h1>';
		echo '<p class="nvu-sub nvu-up d4">' . wp_kses_post( $sub ) . '</p>';
		if ( is_404() || is_search() ) {
			echo '<form class="nvu-buscar nvu-up d4" role="search" method="get" action="' . esc_url( home_url( '/' ) ) . '"><input type="search" name="s" placeholder="Busca collares, aretes, regalos…" value="' . esc_attr( get_search_query() ) . '" aria-label="Buscar productos"><input type="hidden" name="post_type" value="product"><button type="submit" aria-label="Buscar">' . navit_ui_icon( 'search' ) . '</button></form>'; // phpcs:ignore
		}
		if ( $chips ) {
			navit_ui_chips();
		}
		echo '</div></section>';
	}

	/** Ficha de producto: franja azul compacta (estrellas + categoría + chips), igual que tienda y categorías (2026-12-12). */
	add_filter( 'body_class', 'navit_ui_body_class_producto' );
	function navit_ui_body_class_producto( $c ) {
		if ( ! is_admin() && function_exists( 'is_product' ) && is_product() ) {
			$c[] = 'nvu-con-hero';
			$c[] = 'nvu-ficha';
		}
		return $c;
	}
	function navit_ui_hero_producto() {
		$cat   = '';
		$terms = get_the_terms( get_queried_object_id(), 'product_cat' );
		if ( $terms && ! is_wp_error( $terms ) ) {
			foreach ( $terms as $t ) {
				if ( 0 === (int) $t->parent ) {
					$cat = $t->name;
					break;
				}
			}
			if ( ! $cat ) {
				$cat = $terms[0]->name;
			}
		}
		echo '<section class="nvu-hero nvu-hero-sm">';
		echo '<i class="nvu-b" style="top:30%;left:10%"></i><i class="nvu-b" style="top:24%;right:14%;animation-delay:1.1s"></i><i class="nvu-b" style="top:62%;right:30%;animation-delay:.6s"></i>';
		echo '<div class="nvu-hero-in">';
		echo '<span class="nvu-eb nvu-up">' . navit_ui_icon( 'gem' ) . esc_html( $cat ? 'Colección ' . $cat : 'Colección Navit' ) . '</span>'; // phpcs:ignore
		navit_ui_chips();
		echo '</div></section>';
	}

	/** Accesos rápidos a las categorías principales. */
	function navit_ui_chips() {
		$terms = get_terms( array( 'taxonomy' => 'product_cat', 'parent' => 0, 'hide_empty' => true, 'exclude' => array( (int) get_option( 'default_product_cat' ) ) ) );
		if ( is_wp_error( $terms ) || empty( $terms ) ) {
			return;
		}
		$actual = is_tax( 'product_cat' ) ? get_queried_object_id() : 0;
		if ( ! $actual && function_exists( 'is_product' ) && is_product() && function_exists( 'wc_get_product_term_ids' ) ) {
			$ids    = wc_get_product_term_ids( get_queried_object_id(), 'product_cat' );
			$actual = $ids ? (int) $ids[0] : 0;
		}
		$shop   = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' );
		echo '<nav class="nvu-chips nvu-up d4" aria-label="Categorías">';
		printf( '<a class="%s" href="%s">Todo</a>', ( function_exists( 'is_shop' ) && is_shop() && ! is_search() ) ? 'on' : '', esc_url( $shop ) );
		foreach ( $terms as $t ) {
			$on = ( $actual === $t->term_id || ( $actual && term_is_ancestor_of( $t->term_id, $actual, 'product_cat' ) ) ) ? 'on' : '';
			printf( '<a class="%s" href="%s">%s</a>', esc_attr( $on ), esc_url( get_term_link( $t ) ), esc_html( $t->name ) );
		}
		echo '</nav>';
	}

	/** Ofertas sin productos: mensaje en lugar de página vacía. */
	add_filter( 'the_content', 'navit_ui_ofertas_vacias', 20 );
	function navit_ui_ofertas_vacias( $html ) {
		if ( ! is_page( 'ofertas' ) || ! in_the_loop() || ! function_exists( 'wc_get_product_ids_on_sale' ) ) {
			return $html;
		}
		if ( ! empty( wc_get_product_ids_on_sale() ) ) {
			return $html;
		}
		$shop = wc_get_page_permalink( 'shop' );
		return '<div class="nvu-vacio nvu-rev">' . navit_ui_icon( 'tag' ) . '<h2>Pronto tendremos ofertas</h2><p>Síguenos en Instagram para enterarte primero de nuestras promociones.</p><div class="nvu-vacio-b"><a class="nvu-btn" href="' . esc_url( $shop ) . '">Ver la tienda</a><a class="nvu-btn nvu-btn-l" href="https://www.instagram.com/navit_jewelry/" target="_blank" rel="noopener">Seguir en Instagram</a></div></div>';
	}

	/** Beneficios en la ficha de producto. */
	add_action( 'woocommerce_single_product_summary', 'navit_ui_beneficios', 45 );
	function navit_ui_beneficios() {
		$b = array(
			array( 'store', 'Recoge en tienda', 'Mérida, sin costo' ),
			array( 'shield', 'Garantía', '90 días por defecto de fábrica' ),
			array( 'gift', 'Listo para regalar', 'Cajas y bolsas de regalo' ),
			array( 'chat', 'Asesoría', 'Te ayudamos por WhatsApp' ),
		);
		echo '<ul class="nvu-benef">';
		foreach ( $b as $x ) {
			echo '<li><span>' . navit_ui_icon( $x[0] ) . '</span><div><strong>' . esc_html( $x[1] ) . '</strong><small>' . esc_html( $x[2] ) . '</small></div></li>'; // phpcs:ignore
		}
		echo '</ul>';
		$guia = get_page_by_path( 'guia-de-materiales-y-cuidado' );
		if ( $guia ) {
			echo '<p class="nvu-guia"><a href="' . esc_url( get_permalink( $guia ) ) . '">' . navit_ui_icon( 'gem' ) . 'Cómo cuidar tu pieza</a></p>'; // phpcs:ignore
		}
	}
}
