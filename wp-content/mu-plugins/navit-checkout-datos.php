<?php
/* Plugin Name: Navit – Datos del checkout y factura opcional
 * Description: Recoger en tienda: solo pide nombre, correo y teléfono. La factura es opcional: casilla "Requiero factura" que muestra RFC, razón social, régimen, uso de CFDI y C.P. fiscal. */
defined( 'ABSPATH' ) || exit;

// Sin envíos: no pedir dirección.
add_filter( 'woocommerce_get_country_locale', function ( $l ) {
	// Clientes: sin dirección. Tienda ("Cliente con datos"): dirección visible y opcional, para guardarla.
	$tienda = navit_cd_es_tienda();
	foreach ( array( 'address_1', 'address_2', 'city', 'postcode', 'state', 'company' ) as $f ) {
		$l['MX'][ $f ] = array( 'required' => false, 'hidden' => ! $tienda || 'company' === $f );
	}
	if ( navit_cd_es_tienda() ) { // La tienda puede vender a Público en general sin capturar datos.
		$l['MX']['first_name'] = array( 'required' => false );
		$l['MX']['last_name']  = array( 'required' => false );
	}
	return $l;
}, 99 );

function navit_cd_es_tienda() {
	return is_user_logged_in() && ( current_user_can( 'manage_woocommerce' ) || current_user_can( 'navit_vender' ) );
}
add_filter( 'option_woocommerce_checkout_phone_field', function ( $v ) {
	return navit_cd_es_tienda() ? 'optional' : $v;
} );

function navit_cd_es_publico( $order = null ) {
	return WC()->session && 'yes' === WC()->session->get( 'navit_publico' );
}
// El selector de la página guarda la elección en la sesión (extensionCartUpdate).
add_action( 'woocommerce_blocks_loaded', function () {
	if ( function_exists( 'woocommerce_store_api_register_update_callback' ) ) {
		woocommerce_store_api_register_update_callback( array(
			'namespace' => 'navit',
			'callback'  => function ( $data ) {
				if ( WC()->session ) {
					if ( isset( $data['publico'] ) ) {
						WC()->session->set( 'navit_publico', ( navit_cd_es_tienda() && ! empty( $data['publico'] ) ) ? 'yes' : 'no' );
					}
					if ( isset( $data['recibido'] ) ) {
						WC()->session->set( 'navit_recibido', max( 0, (float) $data['recibido'] ) );
					}
				}
			},
		) );
	}
} );

// Al pagar: Público en general -> cliente genérico; si no, nombre y teléfono obligatorios.
add_action( 'woocommerce_store_api_checkout_update_order_from_request', function ( $order ) {
	if ( navit_cd_es_tienda() && navit_cd_es_publico( $order ) ) {
		$pg = (int) get_option( 'navit_cliente_publico_general' );
		$order->set_customer_id( $pg );
		$order->set_billing_first_name( 'Público' );
		$order->set_billing_last_name( 'en general' );
		$order->set_billing_email( $pg ? get_userdata( $pg )->user_email : '' );
		$order->set_shipping_first_name( 'Público' );
		$order->set_shipping_last_name( 'en general' );
		$order->update_meta_data( '_navit_venta_rapida', 'yes' );
		$rec   = (float) WC()->session->get( 'navit_recibido' );
		$total = (float) $order->get_total();
		if ( $rec > 0 && $rec + 0.001 < $total ) {
			throw new Automattic\WooCommerce\StoreApi\Exceptions\RouteException( 'navit_efectivo', sprintf( 'El efectivo recibido (%s) es menor que el total (%s).', html_entity_decode( wp_strip_all_tags( wc_price( $rec ) ) ), html_entity_decode( wp_strip_all_tags( wc_price( $total ) ) ) ), 400 );
		}
		$order->update_meta_data( '_navit_recibido', $rec > 0 ? $rec : $total );
		WC()->session->set( 'navit_recibido', 0 );
		return;
	}
	if ( navit_cd_es_tienda() && ( '' === trim( $order->get_billing_first_name() ) || '' === trim( $order->get_billing_phone() ) ) ) {
		throw new Automattic\WooCommerce\StoreApi\Exceptions\RouteException( 'navit_datos', 'Escribe nombre y teléfono del cliente, o elige "Público en general".', 400 );
	}
}, 20 );

// Al cerrar una venta de mostrador, ir a la pantalla de venta cerrada (total, recibido, cambio, nota).
$navit_cd_redir = function ( $url, $order = null ) {
	if ( $order instanceof WC_Order && 'yes' === $order->get_meta( '_navit_venta_rapida' ) && navit_cd_es_tienda() ) {
		return admin_url( 'admin.php?page=navit-venta-rapida&hecho=' . $order->get_id() );
	}
	return $url;
};
add_filter( 'woocommerce_get_checkout_order_received_url', $navit_cd_redir, 20, 2 );
add_filter( 'woocommerce_get_return_url', $navit_cd_redir, 20, 2 );

add_action( 'woocommerce_store_api_checkout_order_processed', function ( $order ) {
	if ( 'yes' !== $order->get_meta( '_navit_venta_rapida' ) ) {
		return;
	}
	$rec = (float) $order->get_meta( '_navit_recibido' );
	$tot = (float) $order->get_total();
	$order->add_order_note( sprintf( 'Venta de mostrador (Público en general), pagada en efectivo. Recibido: %s. Cambio: %s.', html_entity_decode( wp_strip_all_tags( wc_price( $rec ) ) ), html_entity_decode( wp_strip_all_tags( wc_price( max( 0, $rec - $tot ) ) ) ) ) );
} );

// Venta a Público en general: se cobra en el momento, queda Completada.
add_filter( 'woocommerce_cod_process_payment_order_status', function ( $status, $order ) {
	return ( $order instanceof WC_Order && 'yes' === $order->get_meta( '_navit_venta_rapida' ) ) ? 'completed' : $status;
}, 10, 2 );

add_action( 'wp_head', function () {
	if ( function_exists( 'is_checkout' ) && is_checkout() ) {
		echo '<style>.wc-block-checkout__billing-fields .wc-block-components-address-form__country{display:none!important}</style>';
	}
} );

add_action( 'woocommerce_init', function () {
	if ( ! function_exists( 'woocommerce_register_additional_checkout_field' ) ) {
		return;
	}
	$si   = array( 'checkout' => array( 'properties' => array( 'additional_fields' => array( 'properties' => array( 'navit/factura' => array( 'const' => true ) ), 'required' => array( 'navit/factura' ) ) ) ) );
	$no   = array( 'checkout' => array( 'properties' => array( 'additional_fields' => array( 'properties' => array( 'navit/factura' => array( 'not' => array( 'const' => true ) ) ) ) ) ) );
	$base = array( 'location' => 'order', 'required' => $si, 'hidden' => $no );

	woocommerce_register_additional_checkout_field( array(
		'id'       => 'navit/factura',
		'label'    => 'Requiero factura',
		'location' => 'order',
		'type'     => 'checkbox',
	) );
	woocommerce_register_additional_checkout_field( $base + array(
		'id'                => 'navit/rfc',
		'label'             => 'RFC',
		'type'              => 'text',
		'sanitize_callback' => function ( $v ) { return strtoupper( preg_replace( '/\s+/', '', (string) $v ) ); },
		'validate_callback' => function ( $v ) {
			if ( '' !== $v && ! preg_match( '/^[A-ZÑ&]{3,4}\d{6}[A-Z0-9]{3}$/u', $v ) ) {
				return new WP_Error( 'navit_rfc', 'El RFC no es válido. Revisa que tenga 12 o 13 caracteres.' );
			}
		},
	) );
	woocommerce_register_additional_checkout_field( $base + array(
		'id'    => 'navit/razon-social',
		'label' => 'Nombre o razón social (como en tu constancia fiscal)',
		'type'  => 'text',
	) );
	woocommerce_register_additional_checkout_field( $base + array(
		'id'                => 'navit/cp-fiscal',
		'label'             => 'Código postal fiscal',
		'type'              => 'text',
		'validate_callback' => function ( $v ) {
			if ( '' !== $v && ! preg_match( '/^\d{5}$/', $v ) ) {
				return new WP_Error( 'navit_cp', 'El código postal fiscal debe tener 5 dígitos.' );
			}
		},
	) );
	$reg = array( '605' => '605 Sueldos y salarios', '612' => '612 Personas físicas con actividad empresarial y profesional', '626' => '626 Régimen Simplificado de Confianza (RESICO)', '606' => '606 Arrendamiento', '601' => '601 General de ley personas morales', '603' => '603 Personas morales con fines no lucrativos', '616' => '616 Sin obligaciones fiscales', '621' => '621 Incorporación fiscal' );
	$uso = array( 'G03' => 'G03 Gastos en general', 'G01' => 'G01 Adquisición de mercancías', 'S01' => 'S01 Sin efectos fiscales', 'CP01' => 'CP01 Pagos' );
	$opts = function ( $a ) { $o = array(); foreach ( $a as $k => $v ) { $o[] = array( 'value' => (string) $k, 'label' => $v ); } return $o; };
	woocommerce_register_additional_checkout_field( $base + array(
		'id'      => 'navit/regimen',
		'label'   => 'Régimen fiscal',
		'type'    => 'select',
		'options' => $opts( $reg ),
	) );
	woocommerce_register_additional_checkout_field( $base + array(
		'id'      => 'navit/uso-cfdi',
		'label'   => 'Uso del CFDI',
		'type'    => 'select',
		'options' => $opts( $uso ),
	) );
} );

// Selector visible para la tienda: "Público en general" / "Cliente con datos".
add_action( 'wp_footer', function () {
	if ( ! function_exists( 'is_checkout' ) || ! is_checkout() || ! navit_cd_es_tienda() ) {
		return;
	} ?>
<style>
#nvpg{margin:0 0 18px;padding:14px 16px;border:2px solid #0E1D4F;border-radius:10px;background:#FFF8E1}
#nvpg p{margin:0 0 10px;font-weight:700;color:#0E1D4F}
#nvpg .nvpg-b{display:flex;gap:10px;flex-wrap:wrap}
#nvpg button{flex:1;min-width:150px;padding:12px;border:2px solid #0E1D4F;border-radius:8px;background:#fff;color:#0E1D4F;font-weight:700;font-size:16px;cursor:pointer}
#nvpg button.on{background:#0E1D4F;color:#F5C542}
#nvpg small{display:block;margin-top:8px;color:#0E1D4F}
.nvpg-ocultar{display:none!important}
#nvpg .nvpg-ef{margin-top:14px;padding-top:12px;border-top:1px dashed #0E1D4F}
#nvpg .nvpg-ef label{display:block;font-weight:700;color:#0E1D4F;margin-bottom:6px}
#nvpg .nvpg-ef-r{display:flex;align-items:center;gap:6px;font-size:22px;font-weight:700;color:#0E1D4F}
#nvpg .nvpg-ef-r input{flex:1;font-size:22px;padding:8px 10px;border:2px solid #0E1D4F;border-radius:8px}
#nvpg .nvpg-bill{display:flex;flex-wrap:wrap;gap:6px;margin-top:8px}
#nvpg .nvpg-bill button{flex:1;min-width:70px;padding:8px;font-size:15px}
#nvpg .nvpg-tot{display:flex;justify-content:space-between;margin-top:12px;font-size:18px;color:#0E1D4F}
#nvpg .nvpg-tot b{font-size:24px;margin-left:6px}
.nvpg-pg .wp-block-woocommerce-checkout-contact-information-block,.nvpg-pg .wp-block-woocommerce-checkout-billing-address-block .wc-block-components-address-form,.nvpg-pg .wp-block-woocommerce-checkout-billing-address-block .wc-block-components-address-card,.nvpg-pg .wp-block-woocommerce-checkout-billing-address-block .wc-block-components-address-address-wrapper,.nvpg-pg .wp-block-woocommerce-checkout-billing-address-block .wc-block-components-checkout-step__description{display:none!important}
</style>
<script>
(function(){
 var on=true, enviado=null;
 function guardar(){ if(enviado===on) return; var w=window.wc&&wc.blocksCheckout; if(!w||!w.extensionCartUpdate) return setTimeout(guardar,300); enviado=on; w.extensionCartUpdate({namespace:'navit',data:{publico:on}}); }
 function total(){try{var c=wp.data.select('wc/store/cart').getCartTotals();return parseInt(c.total_price,10)/Math.pow(10,c.currency_minor_unit||2);}catch(e){return 0;}}
 function fmt(n){return '$'+n.toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g,',');}
 var rt; function recibir(){clearTimeout(rt);rt=setTimeout(function(){var w=window.wc&&wc.blocksCheckout; var v=parseFloat(document.querySelector('#nvpg .nvpg-ef input').value)||0; if(w&&w.extensionCartUpdate) w.extensionCartUpdate({namespace:'navit',data:{recibido:v}});},400);}
 function pintar(){
  var b=document.querySelector('.wp-block-woocommerce-checkout-billing-address-block'); if(!b) return;
  var p=document.getElementById('nvpg');
  if(!p){
   var ref=b.querySelector('.wc-block-components-checkout-step__content'); if(!ref) return;
   p=document.createElement('div'); p.id='nvpg';
   p.innerHTML='<p>¿A quién se le vende?</p><div class="nvpg-b"><button type="button" data-v="1">Público en general</button><button type="button" data-v="0">Cliente con datos</button></div><small></small><div class="nvpg-ef"><label>Efectivo recibido</label><div class="nvpg-ef-r"><span>$</span><input type="number" inputmode="decimal" min="0" step="0.01" placeholder="0.00"></div><div class="nvpg-bill"><button type="button" data-b="exacto">Exacto</button><button type="button" data-b="50">$50</button><button type="button" data-b="100">$100</button><button type="button" data-b="200">$200</button><button type="button" data-b="500">$500</button><button type="button" data-b="1000">$1,000</button></div><div class="nvpg-tot"><div>Total <b class="t"></b></div><div>Cambio <b class="c"></b></div></div></div>';
   p.addEventListener('click',function(e){var t=e.target.closest('button'); if(!t) return; e.preventDefault();
    if(t.dataset.b){var i=p.querySelector('.nvpg-ef input'); i.value=t.dataset.b==='exacto'?total().toFixed(2):t.dataset.b; recibir(); pintar(); return;}
    on=(t.dataset.v==='1'); guardar(); pintar();});
   p.querySelector('.nvpg-ef input').addEventListener('input',function(){recibir(); pintar();});
   ref.insertBefore(p,ref.firstChild);
  }
  p.querySelectorAll('button').forEach(function(x){var q=(x.dataset.v==='1')===on; if(x.classList.contains('on')!==q) x.classList.toggle('on',q);});
  var txt=on?'Venta de mostrador: no se piden datos. Captura el efectivo recibido y luego Realizar el pedido para cerrar la venta.':'Escribe nombre, apellidos y teléfono del cliente.';
  var sm=p.querySelector('small'); if(sm.textContent!==txt) sm.textContent=txt;
  var ef=p.querySelector('.nvpg-ef'); if(ef){ ef.style.display=on?'':'none'; var T=total(), R=parseFloat(ef.querySelector('input').value)||0;
   var tt=fmt(T), cc=R? (R>=T? fmt(R-T) : 'faltan '+fmt(T-R)) : '—';
   if(ef.querySelector('.t').textContent!==tt) ef.querySelector('.t').textContent=tt;
   if(ef.querySelector('.c').textContent!==cc){ ef.querySelector('.c').textContent=cc; ef.querySelector('.c').style.color=(R&&R<T)?'#b32d2e':''; } }
  if(document.body.classList.contains('nvpg-pg')!==on) document.body.classList.toggle('nvpg-pg',on);
  b.querySelectorAll('.wc-block-components-address-form label').forEach(function(l){ if(/\s\(opcional\)$/.test(l.textContent)) l.textContent=l.textContent.replace(/\s\(opcional\)$/,''); });
 }
 var t; new MutationObserver(function(){clearTimeout(t);t=setTimeout(pintar,60);}).observe(document.body,{childList:true,subtree:true});
 pintar(); guardar();
})();
</script>
<?php }, 120 );
