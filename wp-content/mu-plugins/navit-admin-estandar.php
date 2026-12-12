<?php
/**
 * Plugin Name: Navit – Estándar de páginas de Administración
 * Description: Da a las páginas del menú Administración (Venta rápida, Corte de caja, Utilidades, Compras, Pedidos-Navit, Clientes, Alta rápida, Inventario, Redes) el mismo diseño profesional del panel: encabezado azul marino con icono dorado, tarjetas blancas redondeadas con línea dorada, tablas con encabezado azul, botones y campos redondeados, animación de entrada. Solo CSS/JS de presentación; no cambia datos ni funciones. Para regresar: renombrar a .off.
 * Version: 1.0.0
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function navit_adm_std_slug() {
	if ( ! is_admin() || empty( $_GET['page'] ) ) { return ''; } // phpcs:ignore
	$p = sanitize_key( wp_unslash( $_GET['page'] ) ); // phpcs:ignore
	$ok = array( 'navit-venta-rapida', 'navit-corte-caja', 'navit-utilidades', 'navit-compras', 'navit-redes', 'navit-clientes', 'navit-alta-rapida', 'navit-inventario' );
	return in_array( $p, $ok, true ) ? $p : '';
}

add_filter( 'admin_body_class', function ( $c ) {
	return navit_adm_std_slug() ? $c . ' nvs-pro' : $c;
} );

add_action( 'admin_head', function () {
	$slug = navit_adm_std_slug();
	if ( ! $slug ) { return; }
	$ic = '';
	$desc = '';
	if ( function_exists( 'navit_menu_adm_meta' ) ) {
		$m    = navit_menu_adm_meta( $slug );
		$ic   = $m[1];
		$desc = $m[2];
	}
	?>
<style id="navit-admin-estandar">
@keyframes nvsUp{from{opacity:0;transform:translateY(8px)}to{opacity:1;transform:none}}
body.nvs-pro,body.nvs-pro #wpwrap{background:#F5F7FB}
.nvs-pro #wpbody-content .wrap{color:#1b2440}
/* Encabezado */
.nvs-pro .nvs-head{display:flex;align-items:center;gap:16px;flex-wrap:wrap;background:linear-gradient(120deg,#0E1D4F 0%,#1b2f73 100%);color:#fff;border-radius:16px;padding:20px 24px;margin:12px 0 18px;border-bottom:4px solid #F5C542;box-shadow:0 14px 40px rgba(14,29,79,.18);position:relative;overflow:hidden;animation:nvsUp .35s ease both}
.nvs-pro .nvs-head::after{content:"";position:absolute;right:-60px;top:-60px;width:220px;height:220px;border-radius:50%;border:1px solid rgba(245,197,66,.25);pointer-events:none}
.nvs-pro .nvs-ic{width:48px;height:48px;border-radius:12px;background:#F5C542;color:#0E1D4F;display:grid;place-items:center;flex:none;box-shadow:0 4px 12px rgba(0,0,0,.18)}
.nvs-pro .nvs-ic svg{width:24px;height:24px;fill:currentColor}
.nvs-pro .nvs-tt{flex:1;min-width:200px}
.nvs-pro .nvs-head h1,.nvs-pro .nvs-head h1.wp-heading-inline{color:#fff!important;font-size:24px;font-weight:700;margin:0!important;padding:0!important;line-height:1.2;display:block}
.nvs-pro .nvs-head h1 small,.nvs-pro .nvs-head h1>span:not(.nvc-tag){color:#DCE3F5!important}
.nvs-pro .nvs-head p{margin:4px 0 0;color:#F5C542;font-size:12px;font-weight:700;letter-spacing:.12em;text-transform:uppercase}
.nvs-pro .nvs-act{display:flex;gap:8px;flex-wrap:wrap;position:relative;z-index:1}
.nvs-pro .nvs-act .page-title-action{position:static;top:auto;margin:0;background:#F5C542;border:1px solid #F5C542;color:#0E1D4F;border-radius:999px;padding:7px 16px;font-weight:600;font-size:13px;line-height:1.4}
.nvs-pro .nvs-act .page-title-action:hover{background:#fff;border-color:#fff;color:#0E1D4F}
.nvs-pro hr.wp-header-end{display:none}
/* Títulos */
.nvs-pro .wrap h2{color:#0E1D4F;font-weight:700}
/* Tarjetas */
.nvs-pro .wrap .card,.nvs-pro .wrap .nvc-box,.nvs-pro .wrap .nva-box,.nvs-pro .wrap .nvi-aj,.nvs-pro .wrap .nvc-ok,.nvs-pro .wrap .nvr-cerrada,.nvs-pro .wrap form.nvs-card{background:#fff;border:0!important;border-radius:16px!important;box-shadow:0 14px 40px rgba(14,29,79,.10),0 1px 3px rgba(14,29,79,.08);position:relative;overflow:hidden;padding-top:20px;animation:nvsUp .4s ease both}
.nvs-pro .wrap .card::before,.nvs-pro .wrap .nvc-box::before,.nvs-pro .wrap .nva-box::before,.nvs-pro .wrap .nvi-aj::before,.nvs-pro .wrap .nvc-ok::before,.nvs-pro .wrap .nvr-cerrada::before{content:"";position:absolute;inset:0 0 auto 0;height:4px;background:linear-gradient(90deg,#C9A227,#F5C542,#C9A227)}
.nvs-pro .wrap .nvc-card,.nvs-pro .wrap .nvi-card{border:0!important;border-radius:14px!important;box-shadow:0 8px 24px rgba(14,29,79,.08),0 1px 3px rgba(14,29,79,.06);border-left:4px solid #F5C542!important;animation:nvsUp .4s ease both;transition:transform .18s,box-shadow .18s}
.nvs-pro .wrap .nvi-card{border-left-color:#0E1D4F!important}
.nvs-pro .wrap .nvi-card.rojo{border-left-color:#b32d2e!important}.nvs-pro .wrap .nvi-card.amb{border-left-color:#F5C542!important}
.nvs-pro .wrap .nvc-card:hover,.nvs-pro .wrap .nvi-card:hover{transform:translateY(-2px);box-shadow:0 14px 34px rgba(14,29,79,.14)}
<?php for ( $n = 1; $n <= 8; $n++ ) { echo '.nvs-pro .wrap .nvc-cards>*:nth-child(' . $n . '),.nvs-pro .wrap .nvi-cards>*:nth-child(' . $n . '){animation-delay:' . ( 60 + $n * 40 ) . 'ms}'; } ?>

.nvs-pro .wrap .nvk .cifras div,.nvs-pro .wrap .nvr-cifras div{border-radius:14px}
/* Tablas */
.nvs-pro .wrap table.widefat{border:0;border-radius:14px;overflow:hidden;box-shadow:0 10px 30px rgba(14,29,79,.08),0 1px 3px rgba(14,29,79,.06);animation:nvsUp .45s ease both}
.nvs-pro .wrap table.widefat thead th,.nvs-pro .wrap table.widefat thead td{background:#0E1D4F;color:#fff;font-size:11.5px;font-weight:700;letter-spacing:.06em;text-transform:uppercase;border:0;padding:12px 10px}
.nvs-pro .wrap table.widefat thead th a,.nvs-pro .wrap table.widefat thead th a span{color:#fff}
.nvs-pro .wrap table.widefat td,.nvs-pro .wrap table.widefat tbody th{padding:10px;vertical-align:middle;border-top:1px solid #EEF1F6}
.nvs-pro .wrap table.widefat.striped>tbody>:nth-child(odd){background:#FAFBFD}
.nvs-pro .wrap table.widefat tbody tr{transition:background .15s}
.nvs-pro .wrap table.widefat td a:not(.button){color:#0E1D4F;font-weight:600;text-decoration:none}.nvs-pro .wrap table.widefat td a:not(.button):hover{color:#C9A227}
.nvs-pro .wrap table.widefat tbody tr:hover{background:#F6F1E0!important}
.nvs-pro .wrap table.widefat tfoot th,.nvs-pro .wrap table.widefat tfoot td{border-top:2px solid #0E1D4F}
/* Botones */
.nvs-pro .wrap .button{border-radius:999px;border-color:#C9D1E6;color:#0E1D4F;background:#fff;font-weight:600;padding:2px 16px;transition:background .18s,border-color .18s,color .18s}
.nvs-pro .wrap .button:hover,.nvs-pro .wrap .button:focus{background:#F6F1E0;border-color:#C9A227;color:#0E1D4F;box-shadow:none}
.nvs-pro .wrap .button-primary{background:#0E1D4F;border-color:#0E1D4F;color:#fff}
.nvs-pro .wrap .button-primary:hover,.nvs-pro .wrap .button-primary:focus{background:#F5C542;border-color:#F5C542;color:#0E1D4F}
.nvs-pro .wrap .button-link-delete,.nvs-pro .wrap .button.eliminar{color:#b32d2e}
/* Campos */
.nvs-pro .wrap input[type=text],.nvs-pro .wrap input[type=number],.nvs-pro .wrap input[type=email],.nvs-pro .wrap input[type=tel],.nvs-pro .wrap input[type=search],.nvs-pro .wrap input[type=date],.nvs-pro .wrap input[type=password],.nvs-pro .wrap input[type=url],.nvs-pro .wrap select,.nvs-pro .wrap textarea{border-radius:10px;border-color:#C9D1E6;min-height:36px;transition:border-color .15s,box-shadow .15s}
.nvs-pro .wrap input:focus,.nvs-pro .wrap select:focus,.nvs-pro .wrap textarea:focus{border-color:#C9A227!important;box-shadow:0 0 0 3px rgba(201,162,39,.2)!important;outline:0}
.nvs-pro .wrap .select2-container--default .select2-selection--single{border-radius:10px;border-color:#C9D1E6;min-height:36px}
.nvs-pro .wrap .select2-container--default .select2-selection--single .select2-selection__rendered{line-height:34px}
.nvs-pro .wrap .select2-container--default .select2-selection--single .select2-selection__arrow{height:34px}
/* Pestañas / filtros */
.nvs-pro .wrap .nvi-tabs a{border-color:#C9D1E6;transition:background .18s,color .18s,border-color .18s}
.nvs-pro .wrap .nvi-tabs a:hover{background:#F6F1E0;border-color:#C9A227}
.nvs-pro .wrap .nvi-tabs a.on{border-color:#0E1D4F}
.nvs-pro .wrap details summary{cursor:pointer;color:#0E1D4F;font-weight:600}
/* Avisos */
.nvs-pro .notice,.nvs-pro div.updated,.nvs-pro div.error{border-radius:12px;box-shadow:0 6px 18px rgba(14,29,79,.08)}
.nvs-pro .notice-success,.nvs-pro div.updated{border-left-color:#C9A227}
@media (max-width:782px){.nvs-pro .nvs-head{padding:16px;gap:12px}.nvs-pro .nvs-head h1{font-size:20px}.nvs-pro .nvs-ic{width:40px;height:40px}.nvs-pro .wrap table.widefat{border-radius:12px}}
@media print{.nvs-pro .nvs-head{background:#fff!important;color:#0E1D4F;box-shadow:none;border:0;border-bottom:3px solid #0E1D4F}.nvs-pro .nvs-head h1{color:#0E1D4F!important}.nvs-pro .nvs-ic{display:none}.nvs-pro .wrap table.widefat thead th{background:#fff;color:#0E1D4F}}
@media (prefers-reduced-motion:reduce){.nvs-pro *{animation:none!important;transition:none!important}}
</style>
<script>
document.addEventListener('DOMContentLoaded',function(){
 var wrap=document.querySelector('#wpbody-content .wrap'); if(!wrap) return;
 var h=wrap.querySelector(':scope > h1'); if(!h) return;
 var head=document.createElement('div'); head.className='nvs-head';
 var ic=document.createElement('span'); ic.className='nvs-ic'; ic.innerHTML=<?php echo wp_json_encode( $ic ); ?>;
 var tt=document.createElement('div'); tt.className='nvs-tt';
 h.parentNode.insertBefore(head,h);
 tt.appendChild(h);
 var d=<?php echo wp_json_encode( $desc ); ?>; if(d){ var p=document.createElement('p'); p.textContent=d; tt.appendChild(p); }
 if(ic.innerHTML) head.appendChild(ic);
 head.appendChild(tt);
 var acts=wrap.querySelectorAll(':scope > .page-title-action');
 if(acts.length){ var a=document.createElement('div'); a.className='nvs-act'; acts.forEach(function(x){a.appendChild(x);}); head.appendChild(a); }
});
</script>
<?php
}, 100 );
