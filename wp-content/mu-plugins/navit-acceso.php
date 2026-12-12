<?php
/**
 * Plugin Name: Navit – Acceso del equipo y encabezado
 * Description: Barra superior con Iniciar sesión / accesos del equipo, encabezado y menús rediseñados (escritorio, iPad y celular), y redirección del equipo a la página principal.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function navit_acceso_puede_vender() {
	return is_user_logged_in() && ( current_user_can( 'manage_woocommerce' ) || current_user_can( 'navit_vender' ) );
}

/* Barra superior (todas las pantallas). */
add_action( 'storefront_before_header', function () {
	$cuenta = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'myaccount' ) : wp_login_url();
	$ico_u  = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 12a4.5 4.5 0 1 0 0-9 4.5 4.5 0 0 0 0 9Zm0 2.2c-4.3 0-8 2.2-8 5.3V21h16v-1.5c0-3.1-3.7-5.3-8-5.3Z"/></svg>';
	$ico_p  = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2a7 7 0 0 0-7 7c0 5.2 7 13 7 13s7-7.8 7-13a7 7 0 0 0-7-7Zm0 9.5A2.5 2.5 0 1 1 12 6.5a2.5 2.5 0 0 1 0 5Z"/></svg>';
	echo '<div class="nvh-top"><div class="col-full nvh-top-in">';
	echo '<span class="nvh-msg">' . $ico_p . '<span>Recoge en tienda · Mérida, Yuc.</span></span>';
	echo '<nav class="nvh-acc" aria-label="Cuenta">';
	if ( ! is_user_logged_in() ) {
		echo '<a class="nvh-btn" href="' . esc_url( $cuenta ) . '">' . $ico_u . '<span>Iniciar sesión</span></a>';
	} else {
		echo '<span class="nvh-hola">Hola, ' . esc_html( wp_get_current_user()->display_name ) . '</span>';
		do_action( 'navit_acceso_menu' );
		echo '<a class="nvh-lnk nvh-cta" href="' . esc_url( $cuenta ) . '">' . $ico_u . '<span>Mi cuenta</span></a>';
		echo '<a class="nvh-lnk" href="' . esc_url( wp_logout_url( home_url( '/' ) ) ) . '">Salir</a>';
	}
	echo '</nav></div></div>';
} );

add_action( 'wp_head', function () { ?>
<style id="navit-encabezado">
:root{--nvh-navy:#0E1D4F;--nvh-navy2:#162a6b;--nvh-gold:#C9A227;--nvh-gold2:#F5C542;--nvh-ink:#1b2440}
/* Barra superior */
.nvh-top{background:var(--nvh-navy);color:#E8ECF7;font-size:16px;line-height:1;position:relative;z-index:10000}
.nvh-top-in>*{font-size:13px}
.nvh-top-in{display:flex;align-items:center;justify-content:space-between;gap:12px;min-height:40px}
.nvh-top-in::before,.nvh-top-in::after{display:none!important}
.nvh-top svg{width:15px;height:15px;fill:currentColor;flex:none}
.nvh-msg{display:inline-flex;align-items:center;gap:6px;color:var(--nvh-gold2);letter-spacing:.04em}
.nvh-acc{display:flex;align-items:center;gap:16px}
.nvh-acc a{display:inline-flex;align-items:center;gap:6px;color:#fff;text-decoration:none;font-weight:600}
.nvh-acc a:hover{color:var(--nvh-gold2)}
.nvh-acc .nvh-btn{background:var(--nvh-gold);color:var(--nvh-navy);padding:7px 14px;border-radius:999px}
.nvh-acc .nvh-btn:hover{background:var(--nvh-gold2);color:var(--nvh-navy)}
.nvh-hola{color:#c5cbe0}
@media (max-width:767px){
 .nvh-top-in{min-height:42px}
 .nvh-msg span{font-size:12px}
 .nvh-hola,.nvh-acc .nvh-lnk:not(.nvh-cta){display:none}
 .nvh-acc .nvh-cta span{display:none}
 .nvh-acc{gap:10px}
}
@media (max-width:1179px){#wpadminbar #wp-admin-bar-wpforms-menu,#wpadminbar #wp-admin-bar-hostinger_admin_bar,#wpadminbar #wp-admin-bar-hostinger-reach,#wpadminbar #wp-admin-bar-hostinger-ai-assistant-ai-suite,#wpadminbar #wp-admin-bar-litespeed-menu,#wpadminbar #wp-admin-bar-comments,#wpadminbar #wp-admin-bar-woocommerce-site-visibility-badge{display:none!important}}
@media (min-width:768px) and (max-width:1023px){.nvh-hola{display:none}.nvh-acc{gap:12px}}
@media (max-width:520px){.nvh-acc a{white-space:nowrap}.nvh-msg span{display:none}.nvh-msg::after{content:"Mérida, Yuc.";font-size:12px}}
/* Encabezado: escritorio y iPad */
@media (min-width:768px){
 .site-header{padding-top:0!important;border-bottom:0!important;background:#fff!important}
 .site-header>.col-full::before,.site-header>.col-full::after,.storefront-primary-navigation>.col-full::before,.storefront-primary-navigation>.col-full::after{display:none!important}
 .site-header>.col-full{display:flex;align-items:center;gap:32px;padding-top:18px;padding-bottom:18px}
 .site-header .site-branding{float:none!important;width:auto!important;margin:0!important;flex:none}
 .site-header .site-branding img,.site-header .custom-logo-link img{max-width:76px!important;height:auto}
 .site-header .site-search{float:none!important;width:auto!important;flex:1;max-width:560px;margin:0 0 0 auto!important;clear:none!important}
 .site-header .site-search .widget_product_search form input[type=search]{border-radius:999px;background:#F3F5FA;border:1px solid #dfe4f0;padding:12px 18px 12px 44px;font-size:15px;box-shadow:none}
 .site-header .site-search .widget_product_search form input[type=search]:focus{background:#fff;border-color:var(--nvh-gold);outline:0;box-shadow:0 0 0 3px rgba(201,162,39,.18)}
 .site-header .site-search .widget_product_search form::before{left:18px;top:50%;transform:translateY(-50%);color:var(--nvh-navy)}
 /* Fila del menú: azul marino */
 .storefront-primary-navigation{background:var(--nvh-navy);border-bottom:3px solid var(--nvh-gold);clear:both}
 .storefront-primary-navigation>.col-full{display:flex;align-items:center;justify-content:space-between}
 .site-header .main-navigation{float:none!important;width:auto!important;flex:1;margin:0!important;clear:none!important}
 .site-header .main-navigation ul.menu{display:flex;flex-wrap:nowrap;justify-content:flex-start;margin:0}
 .site-header .main-navigation ul.menu>li{float:none}
 .site-header .main-navigation ul.menu>li>a{color:#fff!important;font-size:13.5px;font-weight:600;letter-spacing:.08em;text-transform:uppercase;padding:17px 15px!important;position:relative;white-space:nowrap;text-decoration:none;text-underline-offset:9px;text-decoration-thickness:2px}
 .site-header .main-navigation ul.menu>li:hover>a,.site-header .main-navigation ul.menu>li.current-menu-item>a{text-decoration:underline;text-decoration-color:var(--nvh-gold2)}
 .site-header .main-navigation ul.menu>li.menu-item-has-children>a::after{color:var(--nvh-gold2)!important}
 .site-header .main-navigation ul.menu>li:hover>a,.site-header .main-navigation ul.menu>li.current-menu-item>a,.site-header .main-navigation ul.menu>li.focus>a{color:var(--nvh-gold2)!important}
 .site-header .main-navigation ul.menu ul.sub-menu{background:#fff!important;border-top:3px solid var(--nvh-gold);box-shadow:0 14px 34px rgba(14,29,79,.18);border-radius:0 0 10px 10px;padding:8px 0;min-width:220px}
 .site-header .main-navigation ul.menu ul.sub-menu li a{color:var(--nvh-ink)!important;background:transparent!important;font-size:14.5px;padding:9px 20px!important;width:auto;text-transform:none;letter-spacing:0}
 .site-header .main-navigation ul.menu ul.sub-menu li a:hover{color:var(--nvh-navy)!important;background:#F6F1E0!important}
 .site-header .main-navigation ul.menu ul.sub-menu li{background:transparent!important}
 /* Carrito */
 .site-header .site-header-cart{float:none!important;width:auto!important;margin:0 0 0 16px!important;flex:none}
 .site-header .site-header-cart .cart-contents{color:#fff!important;padding:17px 0!important;display:flex;align-items:center;gap:8px}
 .site-header .site-header-cart .cart-contents::after{color:var(--nvh-gold2)!important;position:static!important;order:-1;margin:0 4px 0 0}
 .site-header .site-header-cart .cart-contents .count{color:var(--nvh-navy);background:var(--nvh-gold2);border-radius:999px;padding:2px 8px;font-size:11px;opacity:1}
 .site-header .site-header-cart .widget_shopping_cart{background:#fff!important}
}
/* iPad (768–1199): más compacto para que todo quepa en una fila */
@media (min-width:768px) and (max-width:1199px){
 .site-header>.col-full,.storefront-primary-navigation>.col-full,.nvh-top-in{padding-left:24px!important;padding-right:24px!important;max-width:none!important;margin:0}
 .site-header .main-navigation ul.menu>li>a{font-size:12px;letter-spacing:.05em;padding:16px 9px!important}
 .site-header .site-header-cart .cart-contents .amount{display:none}
 .site-header .site-search{max-width:420px}
}
@media (min-width:768px) and (max-width:899px){
 .site-header .main-navigation ul.menu>li>a{font-size:11px;letter-spacing:.03em;padding:15px 7px!important}
}
/* Celular */
@media (max-width:767px){
 .site-header{padding-top:14px!important;border-bottom:3px solid var(--nvh-gold)!important}
 .site-header .site-branding img,.site-header .custom-logo-link img{max-width:64px!important}
 .site-header .menu-toggle{background:var(--nvh-navy)!important;color:#fff!important;border:0!important;border-radius:999px}
 .site-header .menu-toggle span::before,.site-header .menu-toggle::before,.site-header .menu-toggle::after{background-color:#fff!important}
 .site-header .handheld-navigation{background:#fff}
 .site-header .handheld-navigation ul.menu>li>a{color:var(--nvh-ink)!important;font-weight:600;border-bottom:1px solid #eef0f6}
 .site-header .handheld-navigation .dropdown-toggle{background:var(--nvh-navy)!important;color:#fff!important;border-radius:999px}
 .site-header .handheld-navigation li.navit-acceso{display:none}
}
</style>
<?php } );

/* Al iniciar sesión, todo el equipo llega a la página principal y elige su opción en la barra superior (pedido de Yoel, 2026-12-11). */
function navit_acceso_es_equipo( $user ) {
	return $user instanceof WP_User && ( user_can( $user, 'manage_options' ) || user_can( $user, 'manage_woocommerce' ) || user_can( $user, 'navit_vender' ) );
}
add_filter( 'woocommerce_login_redirect', function ( $to, $user ) {
	if ( navit_acceso_es_equipo( $user ) && empty( $_REQUEST['redirect'] ) ) {
		return home_url( '/' );
	}
	return $to;
}, 10, 2 );
add_filter( 'login_redirect', function ( $to, $requested, $user ) {
	if ( navit_acceso_es_equipo( $user ) && ( '' === $requested || false !== strpos( $requested, 'profile.php' ) || untrailingslashit( $requested ) === untrailingslashit( admin_url() ) ) ) {
		return home_url( '/' );
	}
	return $to;
}, 10, 3 );
