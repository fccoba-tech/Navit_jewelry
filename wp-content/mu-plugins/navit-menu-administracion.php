<?php
/**
 * Plugin Name: Navit – Menú Administración (barra superior)
 * Description: Menú "Administración" en la barra superior del sitio para todo el equipo (admin, gerente y vendedor); cada quien ve solo las opciones que puede abrir. Panel agrupado con iconos y animación.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/* ¿Quién ve el menú? Todo el equipo. */
function navit_menu_adm_visible() {
	return is_user_logged_in() && ( current_user_can( 'manage_options' ) || current_user_can( 'manage_woocommerce' ) || current_user_can( 'navit_vender' ) );
}

/* Permiso que pide cada opción (el mismo con que se registró su página en wp-admin). */
function navit_menu_adm_puede( $it ) {
	$caps = array(
		'navit-dashboard'    => 'manage_options',
		'navit-venta-rapida' => 'navit_vender',
		'navit-corte-caja'   => 'navit_vender',
		'navit-utilidades'   => 'manage_woocommerce',
		'navit-compras'      => 'manage_woocommerce',
		'navit-redes'        => 'manage_woocommerce',
		'pedidos'            => 'edit_shop_orders',
		'productos'          => 'edit_products',
		'navit-clientes'     => 'manage_options',
		'navit-alta-rapida'  => 'manage_options',
		'navit-inventario'   => 'manage_options',
	);
	$cap = isset( $caps[ $it[0] ] ) ? $caps[ $it[0] ] : 'manage_options';
	return current_user_can( $cap );
}

/* Grupo, icono y descripción corta de cada opción. */
function navit_menu_adm_meta( $slug ) {
	$i = array(
		'chart'  => '<path d="M4 20V10h3v10H4Zm6.5 0V4h3v16h-3ZM17 20v-7h3v7h-3Z"/>',
		'bolt'   => '<path d="M13 2 4 14h6l-1 8 9-12h-6l1-8Z"/>',
		'cash'   => '<path d="M3 6h18v12H3V6Zm2 2v8h14V8H5Zm7 1.5a2.5 2.5 0 1 1 0 5 2.5 2.5 0 0 1 0-5Z"/>',
		'trend'  => '<path d="m3 17 6-6 4 4 7-7v5h2V4h-9v2h5.6L13 12.6l-4-4-7.4 7.4L3 17Z"/>',
		'cart'   => '<path d="M7 18a2 2 0 1 0 0 4 2 2 0 0 0 0-4Zm10 0a2 2 0 1 0 0 4 2 2 0 0 0 0-4ZM1 2v2h2l3.6 7.6L5.2 14A2 2 0 0 0 7 17h12v-2H7.4l1.1-2h7.4a2 2 0 0 0 1.8-1l3.6-6.5L19.6 4H5.2l-.9-2H1Z"/>',
		'box'    => '<path d="M12 2 3 7v10l9 5 9-5V7l-9-5Zm0 2.3L18.6 8 12 11.7 5.4 8 12 4.3ZM5 9.7l6 3.4v6.6l-6-3.3V9.7Zm8 10v-6.6l6-3.4v6.7l-6 3.3Z"/>',
		'users'  => '<path d="M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm0 2c-3.3 0-7 1.7-7 4.5V20h14v-2.5C16 14.7 12.3 13 9 13Zm8-2a3 3 0 1 0 0-6 3 3 0 0 0 0 6Zm1.5 2.2c1.6.8 2.5 2 2.5 3.3V20h-3v-2.5c0-1.7-.7-3.1-1.9-4.2.8 0 1.6 0 2.4-.1Z"/>',
		'tag'    => '<path d="M21.4 11.6 12.4 2.6A2 2 0 0 0 11 2H4a2 2 0 0 0-2 2v7c0 .6.2 1.1.6 1.4l9 9a2 2 0 0 0 2.8 0l7-7a2 2 0 0 0 0-2.8ZM6.5 8a1.5 1.5 0 1 1 0-3 1.5 1.5 0 0 1 0 3Z"/>',
		'plus'   => '<path d="M11 4h2v7h7v2h-7v7h-2v-7H4v-2h7V4Z"/>',
		'stack'  => '<path d="M4 5h16v3H4V5Zm0 5.5h16v3H4v-3ZM4 16h16v3H4v-3Z"/>',
		'share'  => '<path d="M18 16a3 3 0 0 0-2.4 1.2l-6.7-3.4a3 3 0 0 0 0-1.6l6.7-3.4A3 3 0 1 0 15 7l-6.7 3.4a3 3 0 1 0 0 3.2L15 17a3 3 0 1 0 3-1Z"/>',
		'dot'    => '<circle cx="12" cy="12" r="4"/>',
	);
	$m = array(
		'navit-dashboard'    => array( 'Reportes', 'chart', 'Ventas y resultados del día' ),
		'navit-utilidades'   => array( 'Reportes', 'trend', 'Ganancia por producto' ),
		'navit-venta-rapida' => array( 'Ventas', 'bolt', 'Cobrar en mostrador' ),
		'navit-corte-caja'   => array( 'Ventas', 'cash', 'Cierre del día' ),
		'pedidos'            => array( 'Ventas', 'cart', 'Pedidos de tienda y web' ),
		'navit-clientes'     => array( 'Ventas', 'users', 'Directorio de clientes' ),
		'productos'          => array( 'Tienda', 'tag', 'Catálogo y precios' ),
		'navit-alta-rapida'  => array( 'Tienda', 'plus', 'Nuevo artículo con foto' ),
		'navit-inventario'   => array( 'Tienda', 'stack', 'Existencias' ),
		'navit-compras'      => array( 'Tienda', 'box', 'Mercancía y costos' ),
		'navit-redes'        => array( 'Marketing', 'share', 'Facebook e Instagram' ),
	);
	$r = isset( $m[ $slug ] ) ? $m[ $slug ] : array( 'Más', 'dot', '' );
	$r[1] = '<svg viewBox="0 0 24 24" aria-hidden="true">' . $i[ $r[1] ] . '</svg>';
	return $r;
}

add_action( 'navit_acceso_menu', function () {
	if ( ! navit_menu_adm_visible() || ! function_exists( 'navit_admin_menu_items' ) ) {
		return;
	}
	$items = array_values( array_filter( navit_admin_menu_items(), 'navit_menu_adm_puede' ) );
	if ( ! $items ) {
		return;
	}
	$orden  = array( 'Ventas' => array(), 'Tienda' => array(), 'Reportes' => array(), 'Marketing' => array(), 'Más' => array() );
	foreach ( $items as $it ) {
		$meta = navit_menu_adm_meta( $it[0] );
		$orden[ $meta[0] ][] = array( $it, $meta );
	}
	$u = wp_get_current_user();
	$rol = current_user_can( 'manage_options' ) ? 'Administrador' : ( current_user_can( 'manage_woocommerce' ) ? 'Gerente de tienda' : 'Vendedor' );
	echo '<div class="nvh-adm"><button type="button" class="nvh-adm-btn" aria-expanded="false" aria-controls="nvh-adm-panel"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 20V10h3v10H4Zm6.5 0V4h3v16h-3ZM17 20v-7h3v7h-3Z"/></svg><span>Administración</span><i aria-hidden="true"></i></button>';
	echo '<div class="nvh-adm-panel" id="nvh-adm-panel" role="menu">';
	echo '<div class="nvh-adm-head"><span class="nvh-adm-av">' . esc_html( mb_strtoupper( mb_substr( $u->display_name, 0, 1 ) ) ) . '</span><span><b>' . esc_html( $u->display_name ) . '</b><small>' . esc_html( $rol ) . '</small></span><button type="button" class="nvh-adm-x" aria-label="Cerrar">&times;</button></div>';
	echo '<div class="nvh-adm-body">';
	$n = 0;
	foreach ( $orden as $grupo => $lista ) {
		if ( ! $lista ) { continue; }
		echo '<div class="nvh-adm-grp"><p>' . esc_html( $grupo ) . '</p><ul>';
		foreach ( $lista as $x ) {
			list( $it, $meta ) = $x;
			printf( '<li style="--d:%d"><a role="menuitem" href="%s"><span class="nvh-adm-ic">%s</span><span class="nvh-adm-tx"><b>%s</b>%s</span></a></li>',
				$n++, esc_url( admin_url( $it[2] ) ), $meta[1], esc_html( $it[1] ), $meta[2] ? '<small>' . esc_html( $meta[2] ) . '</small>' : '' );
		}
		echo '</ul></div>';
	}
	echo '</div></div></div>';
} );

add_action( 'wp_head', function () {
	if ( ! navit_menu_adm_visible() ) {
		return;
	} ?>
<style id="navit-menu-administracion">
.nvh-adm{position:relative}
.nvh-adm-btn{display:inline-flex;align-items:center;gap:7px;cursor:pointer;color:#fff;font:600 13px/1 inherit;font-family:inherit;padding:7px 13px;background:transparent;border:1px solid rgba(245,197,66,.6);border-radius:999px;transition:background .2s,color .2s,border-color .2s}
.nvh-adm-btn svg{width:15px;height:15px;fill:currentColor}
.nvh-adm-btn i{width:7px;height:7px;border-right:2px solid currentColor;border-bottom:2px solid currentColor;transform:translateY(-2px) rotate(45deg);transition:transform .25s}
.nvh-adm-btn:focus{outline:0}.nvh-adm-btn:focus-visible{outline:2px solid #F5C542;outline-offset:2px}
.nvh-adm-btn:hover,.nvh-adm.is-open .nvh-adm-btn{color:#0E1D4F;background:#F5C542;border-color:#F5C542}
.nvh-adm.is-open .nvh-adm-btn i{transform:translateY(2px) rotate(-135deg)}
.nvh-adm-panel{position:absolute;right:0;top:calc(100% + 12px);z-index:10001;width:540px;max-width:calc(100vw - 24px);background:#fff;border-radius:16px;box-shadow:0 24px 60px rgba(14,29,79,.28),0 2px 6px rgba(14,29,79,.12);overflow:hidden;opacity:0;visibility:hidden;transform:translateY(-10px) scale(.97);transform-origin:top right;transition:opacity .22s ease,transform .28s cubic-bezier(.2,.9,.3,1.2),visibility 0s linear .28s;text-align:left}
.nvh-adm-panel::before{content:"";position:absolute;inset:0 0 auto 0;height:4px;background:linear-gradient(90deg,#C9A227,#F5C542,#C9A227)}
.nvh-adm.is-open .nvh-adm-panel{opacity:1;visibility:visible;transform:none;transition:opacity .22s ease,transform .32s cubic-bezier(.2,.9,.3,1.2),visibility 0s}
.nvh-adm-head{display:flex;align-items:center;gap:12px;padding:18px 20px 14px;background:linear-gradient(135deg,#0E1D4F,#1b2f73);color:#fff}
.nvh-adm-head b{display:block;font-size:15px;line-height:1.2}
.nvh-adm-head small{display:block;color:#F5C542;font-size:12px;letter-spacing:.06em;text-transform:uppercase;margin-top:3px}
.nvh-adm-av{width:38px;height:38px;border-radius:50%;background:#F5C542;color:#0E1D4F;display:grid;place-items:center;font-weight:800;font-size:16px;flex:none}
.nvh-adm-x{margin-left:auto;background:rgba(255,255,255,.12);border:0;color:#fff;width:30px;height:30px;border-radius:50%;font-size:20px;line-height:1;cursor:pointer;padding:0}
.nvh-adm-x:hover{background:#F5C542;color:#0E1D4F}
.nvh-adm-body{display:grid;grid-template-columns:1fr 1fr;gap:6px 14px;padding:14px 14px 16px;max-height:calc(100vh - 190px);overflow-y:auto;-webkit-overflow-scrolling:touch}
.nvh-adm-grp p{margin:6px 8px 6px;font-size:11px;font-weight:700;letter-spacing:.14em;text-transform:uppercase;color:#C9A227}
.nvh-adm-grp ul{list-style:none;margin:0;padding:0}
.nvh-adm-grp li{margin:0;opacity:0;transform:translateY(6px);transition:opacity .25s ease,transform .3s ease;transition-delay:0s}
.nvh-adm.is-open .nvh-adm-grp li{opacity:1;transform:none;transition-delay:calc(60ms + var(--d) * 30ms)}
.nvh-acc .nvh-adm-grp a{display:flex;align-items:center;gap:11px;padding:8px;border-radius:11px;color:#1b2440;font-weight:400;white-space:normal;transition:background .18s,transform .18s}
.nvh-acc .nvh-adm-grp a:hover,.nvh-acc .nvh-adm-grp a:focus-visible{background:#F6F1E0;transform:translateX(3px);color:#0E1D4F;outline:0}
.nvh-adm-ic{width:36px;height:36px;border-radius:10px;background:#EEF1F8;color:#0E1D4F;display:grid;place-items:center;flex:none;transition:background .18s,color .18s}
.nvh-adm-ic svg{width:18px;height:18px;fill:currentColor}
.nvh-acc .nvh-adm-grp a:hover .nvh-adm-ic{background:#0E1D4F;color:#F5C542}
.nvh-adm-tx b{display:block;font-size:14px;font-weight:600;color:#0E1D4F;line-height:1.25}
.nvh-adm-tx small{display:block;font-size:12px;color:#6b7390;line-height:1.3;margin-top:1px}
.nvh-adm-veil{position:fixed;inset:0;background:rgba(14,29,79,.35);opacity:0;visibility:hidden;transition:opacity .25s,visibility 0s linear .25s;z-index:9999}
.nvh-adm-veil.is-on{opacity:1;visibility:visible;transition:opacity .25s}
@media (min-width:768px) and (max-width:1199px){.nvh-adm-panel{position:fixed;right:16px;top:var(--nvh-adm-top,56px)}}
@media (max-width:767px){
 .nvh-adm-btn span{display:none}.nvh-adm-btn{padding:6px 10px}
 .nvh-adm-panel{position:fixed;left:10px;right:10px;width:auto;max-width:none;top:var(--nvh-adm-top,56px);transform-origin:top center}
 .nvh-adm-body{grid-template-columns:1fr;max-height:calc(100vh - var(--nvh-adm-top,56px) - 110px)}
}
@media (prefers-reduced-motion:reduce){.nvh-adm-panel,.nvh-adm-grp li,.nvh-adm-btn i{transition:none!important}}
</style>
<script>
document.addEventListener('DOMContentLoaded',function(){
 var w=document.querySelector('.nvh-adm'); if(!w) return;
 var b=w.querySelector('.nvh-adm-btn'), x=w.querySelector('.nvh-adm-x');
 var v=document.createElement('div'); v.className='nvh-adm-veil'; document.body.appendChild(v);
 function set(o){ w.classList.toggle('is-open',o); b.setAttribute('aria-expanded',o?'true':'false');
  v.classList.toggle('is-on',o && window.innerWidth<768);
  if(o){ var r=b.getBoundingClientRect(); w.style.setProperty('--nvh-adm-top',(r.bottom+10)+'px'); } }
 b.addEventListener('click',function(e){ e.stopPropagation(); set(!w.classList.contains('is-open')); });
 x.addEventListener('click',function(){ set(false); b.focus(); });
 v.addEventListener('click',function(){ set(false); });
 document.addEventListener('click',function(e){ if(!w.contains(e.target)) set(false); });
 document.addEventListener('keydown',function(e){ if(e.key==='Escape' && w.classList.contains('is-open')){ set(false); b.focus(); } });
 window.addEventListener('resize',function(){ if(w.classList.contains('is-open')) set(true); });
});
</script>
<?php } );
