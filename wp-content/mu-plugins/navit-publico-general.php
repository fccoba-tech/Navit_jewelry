<?php
/* Plugin Name: Navit – Cliente Público en general
 * Description: Ventas rápidas de mostrador: un pedido creado a mano en el admin sin cliente se asigna a "Público en general". Este cliente no recibe correos. */
function navit_publico_general_id(){ return (int)get_option('navit_cliente_publico_general'); }
// Pedido manual sin cliente -> Público en general
add_action('woocommerce_process_shop_order_meta',function($order_id){
  $pg=navit_publico_general_id(); if(!$pg) return;
  $o=wc_get_order($order_id); if(!$o||$o->get_customer_id()) return;
  if($o->get_billing_email()) return; // tiene datos de un cliente real
  $o->set_customer_id($pg);
  if(!$o->get_billing_first_name()){ $o->set_billing_first_name('Público'); $o->set_billing_last_name('en general'); }
  $o->set_billing_email(get_userdata($pg)->user_email);
  $o->save();
},100);
// No mandar correos al cliente genérico
foreach(['customer_processing_order','customer_completed_order','customer_on_hold_order','customer_invoice','customer_note','customer_refunded_order','customer_cancelled_order','customer_failed_order'] as $e){
  add_filter('woocommerce_email_recipient_'.$e,function($r,$o){ $pg=navit_publico_general_id(); if($o instanceof WC_Order && $pg && $o->get_customer_id()==$pg) return ''; return $r; },10,2);
}