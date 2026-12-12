<?php
/**
 * Plugin Name: Navit – Estándar de menús
 * Description: Aplica a todos los menús el estándar del panel "Administración" (navit-menu-administracion.php): tarjeta blanca redondeada con línea dorada, animación de entrada, iconos en recuadro azul claro (azul marino + dorado al pasar el mouse), etiquetas doradas en mayúsculas. Cubre: submenús del menú principal, menú del celular, carrito desplegable, Mi cuenta, barra inferior del celular, barra de WordPress y menú lateral de wp-admin. Para regresar al diseño anterior: renombrar este archivo a .off.
 * Version: 1.0.0
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

define( 'NAVIT_MENUS_VER', '1.0.0' );

/* ---------- Iconos (24×24, relleno) ---------- */
function navit_menus_iconos() {
	return array(
		'home'    => 'M12 3 2 12h3v8h5v-5h4v5h5v-8h3L12 3Z',
		'gem'     => 'M6 3h12l4 6-10 12L2 9l4-6Zm1.1 2L5 8.2h4.3L10.7 5H7.1Zm6.2 0 1.4 3.2H19L16.9 5h-3.6ZM12 5.6l-1.1 2.6h2.2L12 5.6ZM5.3 10.2l5.3 6.4-1.7-6.4H5.3Zm5.7 0 1 7.4 1-7.4h-2Zm4.1 0-1.7 6.4 5.3-6.4h-3.6Z',
		'arete'   => 'M12 2a3.5 3.5 0 0 0-3.5 3.5h2a1.5 1.5 0 1 1 3 0c0 .9-.6 1.5-1.4 2.1l-1.1.8v2.2a4.5 4.5 0 1 0 2 0V9.4c1-.8 2.5-1.9 2.5-3.9A3.5 3.5 0 0 0 12 2Zm0 10.4a2.6 2.6 0 1 1 0 5.2 2.6 2.6 0 0 1 0-5.2Z',
		'collar'  => 'M4 3h2c0 4.4 2.7 8 6 8s6-3.6 6-8h2c0 5.1-3.1 9.3-7 9.9V14l2.2 3.2L12 21l-3.2-3.8L11 14v-1.1C7.1 12.3 4 8.1 4 3Z',
		'cadena'  => 'M8.5 7h3a1 1 0 0 1 0 2h-3a3 3 0 0 0 0 6h3a1 1 0 0 1 0 2h-3a5 5 0 0 1 0-10Zm4 0h3a5 5 0 0 1 0 10h-3a1 1 0 0 1 0-2h3a3 3 0 0 0 0-6h-3a1 1 0 0 1 0-2ZM8 11h8v2H8v-2Z',
		'heart'   => 'M12 21c-3.6-3.6-9-7.2-9-11.7C3 6.4 5.2 4 8 4c1.7 0 3.1.9 4 2.2C12.9 4.9 14.3 4 16 4c2.8 0 5 2.4 5 5.3 0 4.5-5.4 8.1-9 11.7Z',
		'pulsera' => 'M12 5c5 0 9 3.1 9 7s-4 7-9 7-9-3.1-9-7 4-7 9-7Zm0 2c-3.9 0-7 2.2-7 5s3.1 5 7 5 7-2.2 7-5-3.1-5-7-5Z',
		'stack'   => 'M4 5h16v3H4V5Zm0 5.5h16v3H4v-3ZM4 16h16v3H4v-3Z',
		'anillo'  => 'M9 2h6l1.5 2.5L12 8 7.5 4.5 9 2Zm3 7a6.5 6.5 0 1 1 0 13 6.5 6.5 0 0 1 0-13Zm0 2a4.5 4.5 0 1 0 0 9 4.5 4.5 0 0 0 0-9Z',
		'grid'    => 'M4 4h7v7H4V4Zm9 0h7v7h-7V4ZM4 13h7v7H4v-7Zm9 0h7v7h-7v-7Z',
		'dot'     => 'M12 5a7 7 0 1 1 0 14 7 7 0 0 1 0-14Z',
		'gift'    => 'M20 7h-2.2A3 3 0 0 0 12 4.4 3 3 0 0 0 6.2 7H4v5h1v8h14v-8h1V7Zm-5-2a1 1 0 1 1 0 2h-2a2 2 0 0 1 2-2ZM9 5a2 2 0 0 1 2 2H9a1 1 0 1 1 0-2ZM6 9h5v1H6V9Zm7 0h5v1h-5V9Zm-6 3h4v6H7v-6Zm6 0h4v6h-4v-6Z',
		'oso'     => 'M7 3a3 3 0 0 0-2.2 5 7.5 7.5 0 0 0-.3 5c0 4.4 3.4 8 7.5 8s7.5-3.6 7.5-8a7.5 7.5 0 0 0-.3-5A3 3 0 1 0 15 4.4 7.3 7.3 0 0 0 12 4c-1 0-2 .2-3 .5A3 3 0 0 0 7 3Zm2.5 8a1.2 1.2 0 1 1 0 2.4 1.2 1.2 0 0 1 0-2.4Zm5 0a1.2 1.2 0 1 1 0 2.4 1.2 1.2 0 0 1 0-2.4ZM12 14.5c1.4 0 2.5.8 2.5 1.8S13.4 18 12 18s-2.5-.7-2.5-1.7.9-1.8 2.5-1.8Z',
		'taza'    => 'M3 6h14v3h1.5a3.5 3.5 0 0 1 0 7h-1.9A6 6 0 0 1 11 20H9a6 6 0 0 1-6-6V6Zm14 5v3h1.5a1.5 1.5 0 0 0 0-3H17Z',
		'flor'    => 'M12 2a3 3 0 0 1 3 3v.3a3 3 0 1 1 2.8 4.7 3 3 0 1 1-2.6 4.6 3 3 0 1 1-6.4 0A3 3 0 1 1 6.2 10 3 3 0 1 1 9 5.3V5a3 3 0 0 1 3-3Zm0 7a2 2 0 1 0 0 4 2 2 0 0 0 0-4Zm-1 9.5h2V22h-2v-3.5Z',
		'birrete' => 'M12 3 1 8l11 5 9-4.1V15h2V8L12 3ZM5 12.2V16c0 1.7 3.1 3 7 3s7-1.3 7-3v-3.8l-7 3.2-7-3.2Z',
		'arbol'   => 'M12 2 7 8h3l-4 5h3.5L5 19h6v3h2v-3h6l-4.5-6H18l-4-5h3l-5-6Z',
		'pastel'  => 'M12 2c1 1.2 1.5 2 1.5 2.8a1.5 1.5 0 0 1-3 0C10.5 4 11 3.2 12 2Zm-1 5h2v3h5a2 2 0 0 1 2 2v2.5c-1 0-1.5-.8-2.5-.8s-1.5.8-2.5.8-1.5-.8-2.5-.8-1.5.8-2.5.8-1.5-.8-2.5-.8-1.5.8-2.5.8V12a2 2 0 0 1 2-2h5V7Zm-7 9.4c1 0 1.6-.8 2.5-.8s1.5.8 2.5.8 1.6-.8 2.5-.8 1.5.8 2.5.8 1.6-.8 2.5-.8 1.5.8 2.5.8V21H4v-4.6Z',
		'anillos' => 'M9 8a6 6 0 1 1 0 12A6 6 0 0 1 9 8Zm0 2a4 4 0 1 0 0 8 4 4 0 0 0 0-8Zm6-6a6 6 0 1 1-1.3 11.9 7.9 7.9 0 0 0 .3-2A4 4 0 1 0 11 8.3a8 8 0 0 0-2-.3A6 6 0 0 1 15 4Z',
		'user'    => 'M12 12a4.5 4.5 0 1 0 0-9 4.5 4.5 0 0 0 0 9Zm0 2.2c-4.3 0-8 2.2-8 5.3V21h16v-1.5c0-3.1-3.7-5.3-8-5.3Z',
		'tag'     => 'M21.4 11.6 12.4 2.6A2 2 0 0 0 11 2H4a2 2 0 0 0-2 2v7c0 .6.2 1.1.6 1.4l9 9a2 2 0 0 0 2.8 0l7-7a2 2 0 0 0 0-2.8ZM6.5 8a1.5 1.5 0 1 1 0-3 1.5 1.5 0 0 1 0 3Z',
		'spark'   => 'M12 2l2.2 6.3L20 10l-5.8 1.7L12 18l-2.2-6.3L4 10l5.8-1.7L12 2Zm7 12 1 2.8 2.8 1.2-2.8 1-1 3-1-3-2.8-1 2.8-1.2L19 14Z',
		'mano'    => 'M8 11V5a1.5 1.5 0 0 1 3 0v5h1V3.5a1.5 1.5 0 0 1 3 0V10h1V5a1.5 1.5 0 0 1 3 0v9c0 4.4-3.1 8-7 8-2.5 0-4.4-1.3-5.7-3.3L3.6 14a1.5 1.5 0 0 1 2.5-1.7L8 15v-4Z',
		'cart'    => 'M7 18a2 2 0 1 0 0 4 2 2 0 0 0 0-4Zm10 0a2 2 0 1 0 0 4 2 2 0 0 0 0-4ZM1 2v2h2l3.6 7.6L5.2 14A2 2 0 0 0 7 17h12v-2H7.4l1.1-2h7.4a2 2 0 0 0 1.8-1l3.6-6.5L19.6 4H5.2l-.9-2H1Z',
		'down'    => 'M11 3h2v9.2l3.3-3.3 1.4 1.4L12 16l-5.7-5.7 1.4-1.4 3.3 3.3V3ZM4 18h16v2H4v-2Z',
		'pin'     => 'M12 2a7 7 0 0 0-7 7c0 5.2 7 13 7 13s7-7.8 7-13a7 7 0 0 0-7-7Zm0 9.5A2.5 2.5 0 1 1 12 6.5a2.5 2.5 0 0 1 0 5Z',
		'card'    => 'M2 5h20v14H2V5Zm2 2v2h16V7H4Zm0 5v5h16v-5H4Z',
		'salir'   => 'M10 3h9a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-9v-2h9V5h-9V3Zm.6 4.6L12 9l-2 2h8v2h-8l2 2-1.4 1.4L6.2 12l4.4-4.4Z',
	);
}

function navit_menus_svg( $k, $extra = '' ) {
	$i = navit_menus_iconos();
	$d = isset( $i[ $k ] ) ? $i[ $k ] : $i['gem'];
	return '<svg viewBox="0 0 24 24" aria-hidden="true"' . $extra . '><path fill-rule="evenodd" d="' . $d . '"/></svg>';
}

/* SVG como data URI (para CSS), con color de relleno. */
function navit_menus_uri( $k, $color ) {
	$i = navit_menus_iconos();
	$d = isset( $i[ $k ] ) ? $i[ $k ] : $i['gem'];
	$svg = "<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24'><path fill='" . $color . "' fill-rule='evenodd' d='" . $d . "'/></svg>";
	return 'url("data:image/svg+xml,' . rawurlencode( $svg ) . '")';
}

/* Icono de cada opción del menú principal (por nombre o por la última parte de la URL). */
function navit_menus_icono_item( $item ) {
	$t    = sanitize_title( wp_strip_all_tags( $item->title ) );
	$path = trim( (string) wp_parse_url( $item->url, PHP_URL_PATH ), '/' );
	$slug = $path ? basename( $path ) : 'inicio';
	$map  = array(
		'inicio' => 'home', 'joyeria' => 'gem', 'material' => 'dot', 'tienda' => 'gem',
		'aretes' => 'arete', 'collares' => 'collar', 'cadenas' => 'cadena', 'dijes' => 'heart', 'pulseras' => 'pulsera',
		'semanarios' => 'stack', 'anillos' => 'anillo', 'juegos-sets' => 'grid', 'juegos-y-sets' => 'grid',
		'plata' => 'dot', 'acero-inoxidable' => 'dot', 'bano-de-rodio' => 'dot', 'chapa-de-oro' => 'dot',
		'joyeria-artesanal' => 'mano', 'artesanal' => 'mano', 'bisuteria' => 'spark', 'regalos' => 'gift',
		'regalos-peluches' => 'oso', 'regalos-tazas' => 'taza', 'tazas' => 'taza', 'regalos-cajas-bolsas' => 'gift',
		'regalos-san-valentin' => 'heart', 'regalos-dia-madres' => 'flor', 'regalos-graduacion' => 'birrete',
		'regalos-navidad' => 'arbol', 'regalos-cumpleanos' => 'pastel', 'regalos-xv-bodas' => 'anillos',
		'regalos-para-ella' => 'user', 'regalos-para-el' => 'user', 'novedades' => 'spark', 'ofertas' => 'tag',
		'contacto' => 'pin', 'nosotros' => 'heart', 'carrito' => 'cart', 'mi-cuenta' => 'user',
	);
	if ( isset( $map[ $t ] ) ) { return $map[ $t ]; }
	if ( isset( $map[ $slug ] ) ) { return $map[ $slug ]; }
	return 'gem';
}

/* Agrega icono + texto a las opciones del menú principal (submenús) y del menú del celular (todas). */
add_filter( 'nav_menu_item_title', function ( $title, $item, $args, $depth ) {
	if ( is_admin() || empty( $args->theme_location ) ) { return $title; }
	$loc = $args->theme_location;
	if ( ! ( ( 'primary' === $loc && $depth >= 1 ) || 'handheld' === $loc ) ) { return $title; }
	$ic   = navit_menus_icono_item( $item );
	$mat  = '';
	$path = basename( trim( (string) wp_parse_url( $item->url, PHP_URL_PATH ), '/' ) );
	if ( 'dot' === $ic ) {
		$mat = ' nvm-mat nvm-mat-' . sanitize_html_class( $path );
	}
	return '<span class="nvm-ic' . $mat . '">' . navit_menus_svg( $ic ) . '</span><span class="nvm-tx">' . $title . '</span>';
}, 20, 4 );

/* ---------- Sitio ---------- */
add_action( 'wp_head', 'navit_menus_css_sitio', 100 );
function navit_menus_css_sitio() {
	$nv = '#0E1D4F';
	$go = '#F5C542';
	$cuenta = array(
		'dashboard' => 'home', 'orders' => 'cart', 'downloads' => 'down', 'edit-address' => 'pin',
		'payment-methods' => 'card', 'edit-account' => 'user', 'customer-logout' => 'salir',
	);
	$css_cuenta = '';
	foreach ( $cuenta as $ep => $ic ) {
		$sel = 'body.woocommerce-account .woocommerce-MyAccount-navigation ul li.woocommerce-MyAccount-navigation-link--' . $ep . ' a';
		$css_cuenta .= $sel . '::before{background-image:' . navit_menus_uri( $ic, $nv ) . '!important}';
		$css_cuenta .= $sel . ':hover::before,' . str_replace( 'li.woocommerce', 'li.is-active.woocommerce', $sel ) . '::before{background-image:' . navit_menus_uri( $ic, $go ) . '!important}';
	}
	?>
<style id="navit-menus-estandar">
/* Estándar de menús Navit v<?php echo esc_html( NAVIT_MENUS_VER ); ?> — mismo lenguaje que el panel "Administración" */
@keyframes nvmUp{from{opacity:0;transform:translateY(6px)}to{opacity:1;transform:none}}
@keyframes nvmIn{from{opacity:0;transform:translateY(-8px) scale(.97)}to{opacity:1;transform:none}}
.nvm-ic{width:36px;height:36px;border-radius:10px;background:#EEF1F8;color:#0E1D4F;display:inline-grid;place-items:center;flex:none;transition:background .18s,color .18s}
.nvm-ic svg{width:18px;height:18px;fill:currentColor}
.nvm-tx{display:block;min-width:0}
.nvm-mat-plata svg{color:#AEB4BF}.nvm-mat-acero-inoxidable svg{color:#7D8799}.nvm-mat-bano-de-rodio svg{color:#C9D3DE}.nvm-mat-chapa-de-oro svg{color:#D4AF37}
.nvm-mat svg{fill:currentColor;filter:drop-shadow(0 1px 1px rgba(14,29,79,.25))}

/* ===== Menú principal: submenús (escritorio y iPad) ===== */
@media (min-width:768px){
 .site-header .main-navigation ul.menu>li.menu-item-has-children>a::after{display:inline-block;transition:transform .25s}
 .site-header .main-navigation ul.menu>li.menu-item-has-children:hover>a::after,.site-header .main-navigation ul.menu>li.menu-item-has-children.focus>a::after{transform:rotate(180deg)}
 .site-header .main-navigation ul.menu>li>ul.sub-menu{display:block!important;left:var(--nvm-x,0px)!important;right:auto;top:calc(100% + 10px);width:280px;min-width:0!important;padding:16px 10px 12px!important;margin:0!important;background:#fff!important;border:0!important;border-radius:16px!important;box-shadow:0 24px 60px rgba(14,29,79,.28),0 2px 6px rgba(14,29,79,.12)!important;overflow:hidden;opacity:0;visibility:hidden;transform:translateY(-10px) scale(.97);transform-origin:top left;transition:opacity .22s ease,transform .28s cubic-bezier(.2,.9,.3,1.2),visibility 0s linear .28s;z-index:10001}
 .site-header .main-navigation ul.menu>li>ul.sub-menu::before{content:"";position:absolute;inset:0 0 auto 0;height:4px;background:linear-gradient(90deg,#C9A227,#F5C542,#C9A227)}
 .site-header .main-navigation ul.menu>li>ul.sub-menu.nvm-wide{width:540px;display:grid!important;grid-template-columns:1fr 1fr;column-gap:8px}
 .site-header .main-navigation ul.menu>li>ul.sub-menu.nvm-right{transform-origin:top right}
 .site-header .main-navigation ul.menu>li:hover>ul.sub-menu,.site-header .main-navigation ul.menu>li.focus>ul.sub-menu{opacity:1;visibility:visible;transform:none;transition:opacity .22s ease,transform .32s cubic-bezier(.2,.9,.3,1.2),visibility 0s}
 .site-header .main-navigation ul.menu>li>ul.sub-menu>li{float:none;opacity:0;transform:translateY(6px);transition:opacity .25s ease,transform .3s ease;transition-delay:0s}
 .site-header .main-navigation ul.menu>li:hover>ul.sub-menu>li,.site-header .main-navigation ul.menu>li.focus>ul.sub-menu>li{opacity:1;transform:none;transition-delay:calc(60ms + var(--d,0) * 30ms)}
 .site-header .main-navigation ul.menu>li>ul.sub-menu>li.nvm-lbl{grid-column:1/-1;margin:2px 8px 6px;font-size:11px;font-weight:700;letter-spacing:.14em;text-transform:uppercase;color:#C9A227;line-height:1.4}
 .site-header .main-navigation ul.menu>li>ul.sub-menu>li>a{display:flex!important;align-items:center;gap:11px;padding:8px!important;border-radius:11px;color:#0E1D4F!important;background:transparent!important;font-size:14px!important;font-weight:600;line-height:1.25;text-transform:none!important;letter-spacing:0!important;white-space:normal;text-decoration:none!important;transition:background .18s,transform .18s}
 .site-header .main-navigation ul.menu>li>ul.sub-menu>li>a:hover,.site-header .main-navigation ul.menu>li>ul.sub-menu>li>a:focus-visible,.site-header .main-navigation ul.menu>li>ul.sub-menu>li.current-menu-item>a{background:#F6F1E0!important;transform:translateX(3px);outline:0}
 .site-header .main-navigation ul.menu>li>ul.sub-menu>li>a:hover .nvm-ic,.site-header .main-navigation ul.menu>li>ul.sub-menu>li.current-menu-item>a .nvm-ic{background:#0E1D4F;color:#F5C542}
 .site-header .main-navigation ul.menu>li>ul.sub-menu>li.nvm-all{grid-column:1/-1;border-top:1px solid #EFE7D6;margin-top:8px;padding-top:6px}
 .site-header .main-navigation ul.menu>li>ul.sub-menu>li.nvm-all>a{justify-content:space-between;font-size:13px!important;color:#C9A227!important;font-weight:700;letter-spacing:.04em!important}
 .site-header .main-navigation ul.menu>li>ul.sub-menu>li.nvm-all>a:hover{color:#0E1D4F!important}
 /* Carrito desplegable */
 .site-header .site-header-cart{position:relative}
 .site-header .site-header-cart .widget_shopping_cart{left:auto!important;right:0;top:calc(100% + 10px);width:340px!important;padding:16px 16px 14px;background:#fff!important;border-radius:16px;box-shadow:0 24px 60px rgba(14,29,79,.28),0 2px 6px rgba(14,29,79,.12);overflow:hidden;opacity:0;visibility:hidden;transform:translateY(-10px) scale(.97);transform-origin:top right;transition:opacity .22s ease,transform .28s cubic-bezier(.2,.9,.3,1.2),visibility 0s linear .28s;z-index:10001;color:#1b2440}
 .site-header .site-header-cart .widget_shopping_cart::before{content:"";position:absolute;inset:0 0 auto 0;height:4px;background:linear-gradient(90deg,#C9A227,#F5C542,#C9A227)}
 .site-header .site-header-cart:hover .widget_shopping_cart,.site-header .site-header-cart.focus .widget_shopping_cart{opacity:1;visibility:visible;transform:none;transition:opacity .22s ease,transform .32s cubic-bezier(.2,.9,.3,1.2),visibility 0s}
 .site-header .site-header-cart .widget_shopping_cart .woocommerce-mini-cart__empty-message{margin:6px 4px;color:#6b7390}
 .site-header .site-header-cart .widget_shopping_cart a{color:#0E1D4F}
 .site-header .site-header-cart .widget_shopping_cart .buttons .button{border-radius:999px;background:#0E1D4F;color:#fff}
 .site-header .site-header-cart .widget_shopping_cart .buttons .button.checkout{background:#F5C542;color:#0E1D4F}
}
@media (min-width:768px) and (max-width:1199px){.site-header .main-navigation ul.menu>li>ul.sub-menu.nvm-wide{width:480px}}

/* ===== Celular: botón Menú + menú desplegable ===== */
@media (max-width:767px){
 .site-header .menu-toggle{border:1px solid #F5C542!important;border-radius:999px!important;background:#0E1D4F!important;color:#fff!important;font-weight:600;transition:background .2s,color .2s}
 .site-header .main-navigation.toggled .menu-toggle{background:#F5C542!important;color:#0E1D4F!important}
 .site-header .main-navigation.toggled .menu-toggle span::before,.site-header .main-navigation.toggled .menu-toggle::before,.site-header .main-navigation.toggled .menu-toggle::after{background-color:#0E1D4F!important}
 .site-header .handheld-navigation{position:relative;background:#fff!important;border-radius:16px;margin-top:12px}
 .site-header .main-navigation.toggled .handheld-navigation{box-shadow:0 24px 60px rgba(14,29,79,.22),0 2px 6px rgba(14,29,79,.1);padding:14px 10px 10px}
 .site-header .main-navigation.toggled .handheld-navigation::before{content:"";position:absolute;inset:0 0 auto 0;height:4px;border-radius:16px 16px 0 0;background:linear-gradient(90deg,#C9A227,#F5C542,#C9A227)}
 .site-header .handheld-navigation ul.menu>li{position:relative;border:0!important}
 .site-header .main-navigation.toggled .handheld-navigation ul.menu>li{animation:nvmUp .3s ease both;animation-delay:calc(60ms + var(--d,0) * 35ms)}
 .site-header .handheld-navigation ul.menu li a{display:flex!important;align-items:center;gap:11px;padding:7px 8px!important;border:0!important;border-radius:11px;color:#0E1D4F!important;font-weight:600;font-size:15px;text-decoration:none;transition:background .18s}
 .site-header .handheld-navigation ul.menu li a:hover,.site-header .handheld-navigation ul.menu li a:active,.site-header .handheld-navigation ul.menu li.current-menu-item>a{background:#F6F1E0}
 .site-header .handheld-navigation ul.menu li a:hover .nvm-ic,.site-header .handheld-navigation ul.menu li.current-menu-item>a .nvm-ic{background:#0E1D4F;color:#F5C542}
 .site-header .handheld-navigation ul.sub-menu{margin:2px 0 6px 22px!important;padding:0 0 0 10px!important;border:0!important;border-left:2px solid #EFE7D6!important;box-shadow:none!important;background:transparent!important;border-radius:0!important;min-width:0!important}
 .site-header .handheld-navigation ul.sub-menu li a{font-size:14px;padding:5px 8px!important}
 .site-header .handheld-navigation ul.sub-menu .nvm-ic{width:30px;height:30px;border-radius:9px}
 .site-header .handheld-navigation ul.sub-menu .nvm-ic svg{width:16px;height:16px}
 .site-header .handheld-navigation ul.sub-menu.toggled-on>li{animation:nvmUp .28s ease both;animation-delay:calc(var(--d,0) * 25ms)}
 .site-header .handheld-navigation .dropdown-toggle{top:6px!important;right:4px!important;width:34px;height:34px;padding:0!important;background:#EEF1F8!important;color:#0E1D4F!important;border:0!important;border-radius:50%!important;transition:background .18s,color .18s,transform .25s}
 .site-header .handheld-navigation .dropdown-toggle:focus{outline:0}.site-header .handheld-navigation .dropdown-toggle:focus-visible{outline:2px solid #F5C542;outline-offset:2px}
 .site-header .handheld-navigation .dropdown-toggle.toggled-on{background:#0E1D4F!important;color:#F5C542!important}
 /* Barra inferior del celular (Cuenta / Buscar / Carrito) */
 .storefront-handheld-footer-bar{background:#0E1D4F!important;border-top:3px solid #C9A227!important;box-shadow:0 -6px 20px rgba(14,29,79,.18)}
 .storefront-handheld-footer-bar ul li{border:0!important}.storefront-handheld-footer-bar ul li>a{border-right:1px solid rgba(255,255,255,.12)!important}.storefront-handheld-footer-bar ul li:last-child>a{border-right:0!important}
 .storefront-handheld-footer-bar ul li>a{background-color:#0E1D4F!important;color:#fff!important;transition:color .18s,background .18s}
 .storefront-handheld-footer-bar ul li>a::before{color:#fff;transition:color .18s,transform .2s}
 .storefront-handheld-footer-bar ul li>a:hover::before,.storefront-handheld-footer-bar ul li.active>a::before{color:#F5C542;transform:translateY(-2px)}
 .storefront-handheld-footer-bar ul li.cart .count{background:#F5C542!important;color:#0E1D4F!important;border-color:#0E1D4F!important}
 .storefront-handheld-footer-bar ul li.search .site-search{background:#0E1D4F!important;border-radius:16px 16px 0 0}
}

/* ===== Mi cuenta ===== */
body.woocommerce-account .woocommerce-MyAccount-navigation ul{background:#fff!important;border:0!important;border-radius:16px!important;box-shadow:0 14px 40px rgba(14,29,79,.14),0 2px 6px rgba(14,29,79,.08);padding:16px 10px 10px!important;position:relative;overflow:hidden}
body.woocommerce-account .woocommerce-MyAccount-navigation ul::before{content:"";position:absolute;inset:0 0 auto 0;height:4px;background:linear-gradient(90deg,#C9A227,#F5C542,#C9A227)}
body.woocommerce-account .woocommerce-MyAccount-navigation ul li{border:0!important;animation:nvmUp .3s ease both}
<?php for ( $n = 1; $n <= 9; $n++ ) { echo 'body.woocommerce-account .woocommerce-MyAccount-navigation ul li:nth-child(' . $n . '){animation-delay:' . ( 60 + ( $n - 1 ) * 30 ) . 'ms}'; } ?>

body.woocommerce-account .woocommerce-MyAccount-navigation ul li a{display:flex!important;align-items:center;gap:11px;padding:8px!important;border-radius:11px!important;background:transparent!important;color:#0E1D4F!important;font-weight:600;font-size:14.5px;text-decoration:none;transition:background .18s,transform .18s}
body.woocommerce-account .woocommerce-MyAccount-navigation ul li a::before{content:""!important;float:none!important;width:36px;height:36px;margin:0!important;border-radius:10px;background-color:#EEF1F8;background-repeat:no-repeat;background-position:center;background-size:18px 18px;flex:none;opacity:1!important;font-family:inherit!important;line-height:0!important;transition:background-color .18s}
body.woocommerce-account .woocommerce-MyAccount-navigation ul li a:hover,body.woocommerce-account .woocommerce-MyAccount-navigation ul li.is-active a{background:#F6F1E0!important;color:#0E1D4F!important;transform:translateX(3px)}
body.woocommerce-account .woocommerce-MyAccount-navigation ul li a:hover::before,body.woocommerce-account .woocommerce-MyAccount-navigation ul li.is-active a::before{background-color:#0E1D4F}
<?php echo $css_cuenta; // phpcs:ignore ?>

/* ===== Barra de WordPress (equipo conectado) ===== */
<?php echo navit_menus_css_barra_wp(); // phpcs:ignore ?>

@media (prefers-reduced-motion:reduce){.site-header .main-navigation ul.menu>li>ul.sub-menu,.site-header .main-navigation ul.menu>li>ul.sub-menu>li,.site-header .site-header-cart .widget_shopping_cart,.site-header .handheld-navigation ul.menu>li,body.woocommerce-account .woocommerce-MyAccount-navigation ul li{transition:none!important;animation:none!important}}
</style>
<?php
}

add_action( 'wp_footer', function () { ?>
<script id="navit-menus-estandar-js">
(function(){
 var nav=document.querySelector('.site-header .primary-navigation ul.menu');
 if(nav){
  nav.querySelectorAll(':scope>li>ul.sub-menu').forEach(function(ul){
   var li=ul.parentNode, a=li.querySelector(':scope>a'), items=ul.querySelectorAll(':scope>li');
   var lbl=document.createElement('li'); lbl.className='nvm-lbl'; lbl.setAttribute('aria-hidden','true'); lbl.textContent=a?a.textContent.trim():''; ul.insertBefore(lbl,ul.firstChild);
   if(a && a.getAttribute('href') && a.getAttribute('href')!=='#'){
    var all=document.createElement('li'); all.className='nvm-all';
    all.innerHTML='<a href="'+a.href+'"><span>Ver todo en '+lbl.textContent+'</span><span aria-hidden="true">&rarr;</span></a>';
    ul.appendChild(all); }
   if(items.length>6) ul.classList.add('nvm-wide');
   ul.querySelectorAll(':scope>li').forEach(function(x,i){ x.style.setProperty('--d',i); });
   function lado(){ var vw=document.documentElement.clientWidth, w=ul.classList.contains('nvm-wide')?(window.innerWidth<1200?480:540):280, r=li.getBoundingClientRect(), x=0;
    if(r.left+w>vw-12){ x=Math.max(vw-12-w-r.left, 12-r.left); }
    ul.style.setProperty('--nvm-x',Math.round(x)+'px'); ul.classList.toggle('nvm-right',x<0); }
   li.addEventListener('mouseenter',lado); li.addEventListener('focusin',lado); lado();
  });
 }
 document.querySelectorAll('.site-header .handheld-navigation ul.menu>li, .site-header .handheld-navigation ul.sub-menu').forEach(function(el){
  if(el.tagName==='UL'){ el.querySelectorAll(':scope>li').forEach(function(x,i){ x.style.setProperty('--d',i); }); }
  else { el.style.setProperty('--d',Array.prototype.indexOf.call(el.parentNode.children,el)); }
 });
})();
</script>
<?php }, 100 );

/* ---------- Barra de WordPress (sitio y wp-admin) ---------- */
function navit_menus_css_barra_wp() {
	return '#wpadminbar{background:#0E1D4F!important}'
		. '#wpadminbar .ab-item,#wpadminbar a.ab-item,#wpadminbar>#wp-toolbar span.ab-label,#wpadminbar>#wp-toolbar span.noticon{color:#E8ECF7!important}'
		. '#wpadminbar .ab-icon:before,#wpadminbar .ab-item:before,#wpadminbar .ab-item:after{color:#aeb7d6!important}'
		. '#wpadminbar .ab-top-menu>li:hover>.ab-item,#wpadminbar .ab-top-menu>li.hover>.ab-item,#wpadminbar:not(.mobile) .ab-top-menu>li>.ab-item:focus{background:#162a6b!important;color:#F5C542!important}'
		. '#wpadminbar .ab-top-menu>li:hover>.ab-item:before,#wpadminbar .ab-top-menu>li.hover>.ab-item .ab-icon:before,#wpadminbar li:hover .ab-icon:before,#wpadminbar li:hover .ab-item:before{color:#F5C542!important}'
		. '#wpadminbar .menupop .ab-sub-wrapper,#wpadminbar .shortlink-input{background:#fff!important;border-radius:0 0 12px 12px;box-shadow:0 14px 34px rgba(14,29,79,.25)!important;overflow:hidden;animation:nvmIn .22s ease both;border-top:3px solid #C9A227}'
		. '#wpadminbar .menupop .ab-sub-wrapper .ab-item,#wpadminbar .menupop .ab-submenu .ab-item{color:#0E1D4F!important}'
		. '#wpadminbar .menupop .ab-sub-wrapper .ab-item:hover,#wpadminbar .menupop .ab-sub-wrapper a:focus{background:#F6F1E0!important;color:#0E1D4F!important}'
		. '#wpadminbar .quicklinks .menupop ul.ab-sub-secondary,#wpadminbar .quicklinks .menupop ul.ab-sub-secondary .ab-submenu{background:#F7F8FC!important}'
		. '#wpadminbar #adminbarsearch:before{color:#aeb7d6!important}';
}

/* ---------- wp-admin: menú lateral con el mismo estándar ---------- */
add_action( 'admin_head', function () {
	$sub = '';
	if ( function_exists( 'navit_admin_menu_items' ) && function_exists( 'navit_menu_adm_meta' ) ) {
		$iconos_panel = array(
			'chart' => 'M4 20V10h3v10H4Zm6.5 0V4h3v16h-3ZM17 20v-7h3v7h-3Z',
			'bolt'  => 'M13 2 4 14h6l-1 8 9-12h-6l1-8Z',
			'cash'  => 'M3 6h18v12H3V6Zm2 2v8h14V8H5Zm7 1.5a2.5 2.5 0 1 1 0 5 2.5 2.5 0 0 1 0-5Z',
			'trend' => 'm3 17 6-6 4 4 7-7v5h2V4h-9v2h5.6L13 12.6l-4-4-7.4 7.4L3 17Z',
			'box'   => 'M12 2 3 7v10l9 5 9-5V7l-9-5Zm0 2.3L18.6 8 12 11.7 5.4 8 12 4.3ZM5 9.7l6 3.4v6.6l-6-3.3V9.7Zm8 10v-6.6l6-3.4v6.7l-6 3.3Z',
			'share' => 'M18 16a3 3 0 0 0-2.4 1.2l-6.7-3.4a3 3 0 0 0 0-1.6l6.7-3.4A3 3 0 1 0 15 7l-6.7 3.4a3 3 0 1 0 0 3.2L15 17a3 3 0 1 0 3-1Z',
			'plus'  => 'M11 4h2v7h7v2h-7v7h-2v-7H4v-2h7V4Z',
			'users' => 'M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm0 2c-3.3 0-7 1.7-7 4.5V20h14v-2.5C16 14.7 12.3 13 9 13Zm8-2a3 3 0 1 0 0-6 3 3 0 0 0 0 6Zm1.5 2.2c1.6.8 2.5 2 2.5 3.3V20h-3v-2.5c0-1.7-.7-3.1-1.9-4.2.8 0 1.6 0 2.4-.1Z',
		);
		$base = navit_menus_iconos();
		foreach ( navit_admin_menu_items() as $it ) {
			$meta = navit_menu_adm_meta( $it[0] );
			// Sacamos el path del icono que usa el panel (misma fuente).
			$d = '';
			if ( preg_match( '/<path d="([^"]+)"/', $meta[1], $m ) ) { $d = $m[1]; }
			elseif ( false !== strpos( $meta[1], '<circle' ) ) { $d = $base['dot']; }
			if ( ! $d ) { continue; }
			$svg = "<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24'><path d='" . $d . "'/></svg>";
			$u   = 'url("data:image/svg+xml,' . rawurlencode( $svg ) . '")';
			$h   = esc_attr( $it[2] );
			$sub .= '#adminmenu .wp-submenu a[href="' . $h . '"]::before,#adminmenu .wp-submenu a[href$="/' . $h . '"]::before{display:block;-webkit-mask-image:' . $u . ';mask-image:' . $u . '}';
		}
	}
	?>
<style id="navit-menus-estandar-admin">
@keyframes nvmIn{from{opacity:0;transform:translateX(-6px)}to{opacity:1;transform:none}}
#adminmenuback,#adminmenuwrap,#adminmenu{background:#0E1D4F!important}
#adminmenu a{color:#E8ECF7}
#adminmenu div.wp-menu-image:before{color:#aeb7d6!important;transition:color .18s}
#adminmenu li.menu-top>a{transition:background .18s,color .18s}
#adminmenu li.menu-top:hover,#adminmenu li.opensub>a.menu-top,#adminmenu li>a.menu-top:focus{background:#162a6b!important;color:#F5C542!important}
#adminmenu li.menu-top:hover div.wp-menu-image:before,#adminmenu li.opensub div.wp-menu-image:before,#adminmenu li>a.menu-top:focus div.wp-menu-image:before{color:#F5C542!important}
#adminmenu li.wp-has-current-submenu a.wp-has-current-submenu,#adminmenu li.current a.menu-top,#adminmenu .wp-menu-arrow,#adminmenu .wp-menu-arrow div,#adminmenu li.wp-has-current-submenu .wp-submenu .wp-submenu-head{background:#F5C542!important;color:#0E1D4F!important}
#adminmenu li.wp-has-current-submenu div.wp-menu-image:before,#adminmenu li.current div.wp-menu-image:before,#adminmenu a.current:hover div.wp-menu-image:before,#adminmenu li.wp-has-current-submenu a:focus div.wp-menu-image:before,#adminmenu li.wp-has-current-submenu.opensub div.wp-menu-image:before,#adminmenu li:hover.wp-has-current-submenu div.wp-menu-image:before{color:#0E1D4F!important}
#adminmenu .wp-submenu,#adminmenu .wp-has-current-submenu .wp-submenu,#adminmenu .wp-has-current-submenu.opensub .wp-submenu,#adminmenu a.wp-has-current-submenu:focus+.wp-submenu,.folded #adminmenu .wp-has-current-submenu .wp-submenu{background:#0a1640!important}
#adminmenu .wp-submenu a{color:#c5cbe0!important;display:flex!important;align-items:center;gap:9px;border-radius:8px;margin:1px 8px 1px 6px;padding:6px 8px!important;transition:background .18s,color .18s,transform .18s}
#adminmenu .wp-submenu a:hover,#adminmenu .wp-submenu a:focus{color:#F5C542!important;background:rgba(245,197,66,.08);transform:translateX(3px)}
#adminmenu .wp-submenu li.current a,#adminmenu .wp-submenu li.current a:hover{color:#fff!important;font-weight:600;background:rgba(245,197,66,.14);box-shadow:inset 3px 0 0 #F5C542}
#adminmenu .wp-not-current-submenu .wp-submenu,.folded #adminmenu .wp-has-current-submenu .wp-submenu{border-radius:0 12px 12px 0;box-shadow:0 18px 40px rgba(0,0,0,.35)!important;border-top:3px solid #C9A227;padding:8px 0!important}
#adminmenu li.menu-top:hover .wp-not-current-submenu.wp-submenu,#adminmenu li.opensub>.wp-submenu,#adminmenu li.menu-top.wp-not-current-submenu:hover>.wp-submenu{animation:nvmIn .22s ease both}
#adminmenu .wp-not-current-submenu li>a{padding-left:8px!important}
#adminmenu .wp-submenu-head,#adminmenu .wp-submenu .wp-submenu-head{color:#F5C542!important;font-size:11px!important;font-weight:700!important;letter-spacing:.14em;text-transform:uppercase}
#adminmenu li.wp-has-submenu.wp-not-current-submenu.opensub:hover:after,#adminmenu li.wp-has-submenu.wp-not-current-submenu:focus-within:after{border-right-color:#0a1640!important}
#adminmenu .awaiting-mod,#adminmenu .update-plugins{background:#F5C542!important;color:#0E1D4F!important}
#collapse-button,#collapse-button .collapse-button-icon:after{color:#aeb7d6!important}
#collapse-button:hover,#collapse-button:hover .collapse-button-icon:after{color:#F5C542!important}
#adminmenu .wp-submenu a::before{content:"";width:16px;height:16px;flex:none;background:currentColor;-webkit-mask:no-repeat center/16px 16px;mask:no-repeat center/16px 16px;display:none}
<?php echo $sub; // phpcs:ignore ?>
<?php echo navit_menus_css_barra_wp(); // phpcs:ignore ?>
@media (prefers-reduced-motion:reduce){#adminmenu .wp-submenu,#adminmenu .wp-submenu a{animation:none!important;transition:none!important}}
</style>
<?php
}, 100 );
