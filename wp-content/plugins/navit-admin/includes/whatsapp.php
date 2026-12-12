<?php
/**
 * Navit Admin – Botón "Pedir por WhatsApp" en la página de cada producto.
 * Abre WhatsApp con un mensaje que ya lleva el nombre y el link del producto.
 */

defined( 'ABSPATH' ) || exit;

define( 'NAVIT_ADMIN_WA', '529211612934' );

function navit_admin_wa_url( $mensaje = '' ) {
	$url = 'https://wa.me/' . NAVIT_ADMIN_WA;
	return '' === $mensaje ? $url : $url . '?text=' . rawurlencode( $mensaje );
}

add_action( 'woocommerce_single_product_summary', 'navit_admin_wa_boton', 35 );
function navit_admin_wa_boton() {
	global $product;
	if ( ! $product instanceof WC_Product ) {
		return;
	}
	$msg = 'Hola, me interesa este producto: ' . $product->get_name() . ' ' . get_permalink( $product->get_id() );
	?>
	<p class="navit-wa-wrap" style="margin:14px 0 18px">
		<a class="navit-wa" href="<?php echo esc_url( navit_admin_wa_url( $msg ) ); ?>" target="_blank" rel="noopener"
			style="display:inline-flex;align-items:center;gap:8px;background:#25D366;color:#fff;font-weight:600;padding:12px 20px;border-radius:8px;text-decoration:none">
			<svg width="20" height="20" viewBox="0 0 24 24" fill="#fff" aria-hidden="true"><path d="M17.5 14.4c-.3-.1-1.8-.9-2-1-.3-.1-.5-.1-.7.1-.2.3-.8 1-.9 1.2-.2.2-.3.2-.6.1-.3-.1-1.2-.5-2.4-1.5-.9-.8-1.5-1.8-1.6-2.1-.2-.3 0-.5.1-.6l.4-.5c.2-.2.2-.3.3-.5.1-.2 0-.4 0-.5l-.9-2.2c-.2-.6-.5-.5-.7-.5h-.6c-.2 0-.5.1-.8.4-.3.3-1 1-1 2.5s1.1 2.9 1.2 3.1c.1.2 2.1 3.2 5.1 4.5 2.5 1 3 .8 3.6.7.6-.1 1.8-.7 2-1.4.2-.7.2-1.3.2-1.4-.1-.2-.3-.2-.6-.4zM12 21.8c-1.8 0-3.5-.5-5-1.4l-.4-.2-3.7 1 1-3.6-.2-.4A9.8 9.8 0 1 1 12 21.8zM12 0a12 12 0 0 0-10.3 18.1L0 24l6.1-1.6A12 12 0 1 0 12 0z"/></svg>
			Pedir por WhatsApp
		</a>
	</p>
	<?php
}
