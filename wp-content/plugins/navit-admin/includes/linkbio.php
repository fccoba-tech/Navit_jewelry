<?php
/**
 * Navit Admin – "Link en bio" para Instagram.
 *
 * Instagram no hace clicables los links en el texto de las publicaciones.
 * Por eso:
 *  1) navit.com.mx/ig muestra una cuadrícula con los productos publicados en
 *     Instagram (el más reciente primero), cada uno con link a su página.
 *     Esa dirección va en el sitio web del perfil de @navit_jewelry.
 *  2) Al publicar en Instagram, la línea "Cómpralo en https://..." se cambia
 *     por "Cómpralo: toca el link en nuestra bio o entra a navit.com.mx/ig".
 *     Facebook sigue recibiendo el link directo, que ahí sí es clicable.
 */

defined( 'ABSPATH' ) || exit;

function navit_linkbio_url() {
	return home_url( '/ig/' );
}

/** Dirección corta y legible, p. ej. navit.com.mx/ig */
function navit_linkbio_corto() {
	return preg_replace( '#^https?://(www\.)?#i', '', untrailingslashit( navit_linkbio_url() ) );
}

/** Adapta el texto para Instagram. */
function navit_linkbio_texto_ig( $texto, $product ) {
	$linea  = "\u{1F6CD}\u{FE0F} Cómpralo: toca el link en nuestra bio o entra a " . navit_linkbio_corto();
	$url    = $product ? untrailingslashit( get_permalink( $product->get_id() ) ) : '';
	$lineas = preg_split( "/\r\n|\n|\r/", (string) $texto );
	$hecho  = false;
	foreach ( $lineas as $i => $l ) {
		if ( $url && false !== strpos( $l, $url ) ) {
			$lineas[ $i ] = $linea;
			$hecho        = true;
		} elseif ( false !== stripos( $l, 'wa.me/' ) || ( false !== stripos( $l, 'whatsapp' ) && preg_match( '/921\D?161\D?2934/', $l ) ) ) {
			// En Instagram los links del texto no se pueden tocar: el botón está en navit.com.mx/ig.
			$lineas[ $i ] = "\u{1F4AC} Pedidos por WhatsApp: +52 921 161 2934 (botón en el link de nuestra bio)";
		}
	}
	if ( ! $hecho && false === stripos( $texto, 'bio' ) && false === stripos( $texto, navit_linkbio_corto() ) ) {
		// Se agrega antes del bloque final de hashtags, o al final.
		$pos = count( $lineas );
		for ( $i = count( $lineas ) - 1; $i >= 0; $i-- ) {
			$t = trim( $lineas[ $i ] );
			if ( '' === $t ) {
				continue;
			}
			if ( 0 === strpos( $t, '#' ) ) {
				$pos = $i;
			}
			break;
		}
		if ( $pos < count( $lineas ) ) {
			array_splice( $lineas, $pos, 0, array( $linea, '' ) );
		} else {
			$lineas[] = '';
			$lineas[] = $linea;
		}
	}
	return implode( "\n", $lineas );
}

/** Productos publicados en Instagram, del más reciente al más antiguo. */
function navit_linkbio_productos( $max = 60 ) {
	global $wpdb;
	$filas = $wpdb->get_results( $wpdb->prepare( "SELECT post_id, meta_value FROM {$wpdb->postmeta} WHERE meta_key = %s", '_navit_redes_log' ) );
	$lista = array();
	foreach ( $filas as $f ) {
		$log = maybe_unserialize( $f->meta_value );
		if ( ! is_array( $log ) ) {
			continue;
		}
		foreach ( $log as $e ) {
			if ( isset( $e['red'], $e['ok'], $e['fecha'] ) && 'instagram' === $e['red'] && $e['ok'] ) {
				$lista[ (int) $f->post_id ] = $e['fecha'];
				break; // El registro va del más nuevo al más viejo.
			}
		}
	}
	arsort( $lista );
	$productos = array();
	foreach ( array_keys( $lista ) as $id ) {
		$p = wc_get_product( $id );
		if ( $p && 'publish' === $p->get_status() && 'hidden' !== $p->get_catalog_visibility() ) {
			$productos[] = $p;
		}
		if ( count( $productos ) >= $max ) {
			break;
		}
	}
	if ( ! $productos ) {
		$productos = wc_get_products( array( 'status' => 'publish', 'limit' => 24, 'orderby' => 'date', 'order' => 'DESC', 'visibility' => 'catalog' ) );
	}
	return $productos;
}

add_action( 'wp_loaded', 'navit_linkbio_servir' );
function navit_linkbio_servir() {
	if ( is_admin() || wp_doing_ajax() || ! function_exists( 'wc_get_product' ) || empty( $_SERVER['REQUEST_URI'] ) ) {
		return;
	}
	$ruta = wp_parse_url( wp_unslash( $_SERVER['REQUEST_URI'] ), PHP_URL_PATH ); // phpcs:ignore
	$base = wp_parse_url( home_url( '/' ), PHP_URL_PATH );
	$base = $base ? $base : '/';
	if ( ! is_string( $ruta ) || untrailingslashit( $ruta ) !== untrailingslashit( $base ) . '/ig' ) {
		return;
	}
	do_action( 'litespeed_control_set_nocache', 'navit link en bio' );
	nocache_headers();
	status_header( 200 );
	header( 'Content-Type: text/html; charset=UTF-8' );
	navit_linkbio_html();
	exit;
}

function navit_linkbio_html() {
	$c = function_exists( 'navit_marca_colores' ) ? navit_marca_colores() : array( 'navy' => '#0E1D4F', 'royal' => '#1F3FA8', 'gold' => '#C8A04A', 'gold_l' => '#E6C77A', 'ivory' => '#FAF6EE', 'ink' => '#1B1B1F' );
	$productos = navit_linkbio_productos();
	$tienda    = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' );
	$utm       = array( 'utm_source' => 'instagram', 'utm_medium' => 'social', 'utm_campaign' => 'link_en_bio' );
	$logo      = get_theme_mod( 'custom_logo' ) ? wp_get_attachment_image_url( get_theme_mod( 'custom_logo' ), 'medium' ) : '';
	?><!DOCTYPE html>
<html lang="es-MX">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, follow">
<title>Navit Jewelry &amp; Gifts · Compra lo que viste en Instagram</title>
<link rel="icon" href="<?php echo esc_url( get_site_icon_url( 64 ) ); ?>">
<style>
*{box-sizing:border-box}
body{margin:0;background:<?php echo esc_attr( $c['ivory'] ); ?>;color:<?php echo esc_attr( $c['ink'] ); ?>;font:16px/1.4 -apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,Helvetica,Arial,sans-serif}
header{background:<?php echo esc_attr( $c['navy'] ); ?>;color:#fff;text-align:center;padding:22px 16px 18px}
header img{max-height:64px;max-width:70%;display:block;margin:0 auto 8px}
header h1{margin:0;font-size:20px;letter-spacing:.04em}
header h1 span{color:<?php echo esc_attr( $c['gold_l'] ); ?>}
header p{margin:6px 0 0;font-size:14px;opacity:.85}
main{max-width:720px;margin:0 auto;padding:14px 10px 28px}
.btns{display:flex;gap:8px;margin:0 0 14px}
.btn{flex:1;display:block;text-align:center;padding:12px 8px;border-radius:10px;font-weight:600;text-decoration:none;font-size:15px}
.b1{background:<?php echo esc_attr( $c['royal'] ); ?>;color:#fff}
.b2{background:#25D366;color:#fff}
.grid{display:grid;grid-template-columns:repeat(3,1fr);gap:6px}
@media(max-width:380px){.grid{grid-template-columns:repeat(2,1fr)}}
.card{display:block;text-decoration:none;color:inherit;background:#fff;border-radius:8px;overflow:hidden;box-shadow:0 1px 3px rgba(0,0,0,.08)}
.ph{position:relative;aspect-ratio:1/1;background:#eee}
.ph img{width:100%;height:100%;object-fit:cover;display:block}
.ag{position:absolute;top:6px;left:6px;background:<?php echo esc_attr( $c['ink'] ); ?>;color:#fff;font-size:11px;padding:2px 6px;border-radius:4px}
.in{padding:6px 7px 8px}
.nm{font-size:13px;line-height:1.25;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;min-height:2.5em}
.pr{font-size:14px;font-weight:700;color:<?php echo esc_attr( $c['royal'] ); ?>;margin-top:3px}
footer{text-align:center;font-size:13px;padding:0 16px 30px;color:#666}
footer a{color:<?php echo esc_attr( $c['royal'] ); ?>}
</style>
</head>
<body>
<header>
	<?php if ( $logo ) : ?><img src="<?php echo esc_url( $logo ); ?>" alt="Navit Jewelry &amp; Gifts"><?php endif; ?>
	<h1>NAVIT <span>Jewelry &amp; Gifts</span></h1>
	<p>Toca el producto que viste en Instagram para comprarlo</p>
</header>
<main>
	<div class="btns">
		<a class="btn b1" href="<?php echo esc_url( add_query_arg( $utm, $tienda ) ); ?>">Ver toda la tienda</a>
		<a class="btn b2" href="https://wa.me/529211612934">Pedir por WhatsApp</a>
	</div>
	<div class="grid">
	<?php foreach ( $productos as $p ) :
		$img    = $p->get_image_id() ? wp_get_attachment_image_url( $p->get_image_id(), 'woocommerce_thumbnail' ) : wc_placeholder_img_src();
		$precio = html_entity_decode( wp_strip_all_tags( wc_price( $p->get_price() ) ), ENT_QUOTES, 'UTF-8' );
		?>
		<a class="card" href="<?php echo esc_url( add_query_arg( $utm, get_permalink( $p->get_id() ) ) ); ?>">
			<div class="ph"><img src="<?php echo esc_url( $img ); ?>" alt="<?php echo esc_attr( $p->get_name() ); ?>" loading="lazy"><?php if ( ! $p->is_in_stock() ) : ?><span class="ag">Agotado</span><?php endif; ?></div>
			<div class="in"><div class="nm"><?php echo esc_html( $p->get_name() ); ?></div><?php if ( '' !== $p->get_price() ) : ?><div class="pr"><?php echo esc_html( $precio ); ?></div><?php endif; ?></div>
		</a>
	<?php endforeach; ?>
	</div>
</main>
<footer><a href="<?php echo esc_url( home_url( '/' ) ); ?>">navit.com.mx</a> · <a href="https://www.instagram.com/navit_jewelry/">@navit_jewelry</a></footer>
</body>
</html>
	<?php
}
