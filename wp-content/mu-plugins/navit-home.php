<?php
/**
 * Plugin Name: Navit – Estilo de portada
 * Description: Estilos de la portada con los colores del logo (azul marino, azul real y dorado) y el shortcode [navit_novedades], que muestra productos con precio solo cuando existen.
 * Version: 1.0.0
 *
 * No contiene credenciales ni secretos.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** [navit_novedades]: últimos productos con precio; no muestra nada si la tienda está vacía. */
add_shortcode(
	'navit_novedades',
	function () {
		if ( ! function_exists( 'wc_get_products' ) ) {
			return '';
		}
		$ids = wc_get_products(
			array(
				'status' => 'publish',
				'limit'  => 1,
				'return' => 'ids',
			)
		);
		if ( empty( $ids ) ) {
			return '';
		}
		$shop = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' );
		return '<div class="nv-sec nv-white nv-novedades"><div class="nv-wrap">'
			. '<p class="nv-eyebrow">Recién llegados</p>'
			. '<h2 class="nv-h2">Novedades</h2>'
			. do_shortcode( '[products limit="8" columns="4" orderby="date" order="DESC"]' )
			. '<p class="nv-center"><a class="nv-link" href="' . esc_url( $shop ) . '">Ver toda la tienda →</a></p>'
			. '</div></div>';
	}
);

add_action(
	'wp_head',
	function () {
		if ( ! is_front_page() ) {
			return;
		}
		?>
<style id="navit-home">
:root{--nv-navy:#0E1D4F;--nv-royal:#1F3FA8;--nv-gold:#C8A04A;--nv-gold-l:#E6C77A;--nv-ivory:#FAF6EE;--nv-ink:#1B1B1F;--nv-serif:var(--wp--preset--font-family--dmserif-display,Georgia,serif)}
.nv-home{color:var(--nv-ink)}
.nv-home h1,.nv-home h2,.nv-home h3{font-family:var(--nv-serif);font-weight:400;letter-spacing:.2px}
.nv-eyebrow{font-size:.8rem;letter-spacing:.22em;text-transform:uppercase;color:var(--nv-gold);font-weight:600;margin:0 0 .6rem}
.nv-h2{font-size:clamp(1.9rem,3.2vw,2.6rem);color:var(--nv-navy);margin:0 0 .6rem;text-align:center}
.nv-sub{max-width:620px;margin:0 auto 2.4rem;text-align:center;color:#4a4f63}
.nv-center{text-align:center}
.nv-sec{padding:clamp(56px,8vw,96px) 20px;margin:0!important}
.nv-wrap{max-width:1100px;margin:0 auto}
.nv-ivory{background:var(--nv-ivory)}
.nv-white{background:#fff}
.nv-navy{background:var(--nv-navy);color:#fff}
.nv-navy .nv-h2,.nv-navy h3{color:#fff}
.nv-navy .nv-sub{color:#cfd6ee}
.nv-hero{margin:0!important;min-height:min(86vh,720px)!important}
.nv-hero .wp-block-cover__background{background:linear-gradient(90deg,rgba(14,29,79,.94) 0%,rgba(14,29,79,.75) 38%,rgba(14,29,79,.1) 72%,rgba(14,29,79,0) 100%)!important;opacity:1!important}
.nv-hero .wp-block-cover__inner-container{max-width:1100px!important;width:100%;margin:0 auto;padding:0 20px}
.nv-hero-box{max-width:540px}
.nv-hero h1{font-size:clamp(2.3rem,5vw,3.8rem);line-height:1.08;color:#fff;margin:0 0 1rem}
.nv-hero h1 em{font-style:normal;color:var(--nv-gold-l)}
.nv-hero p.nv-lead{font-size:1.15rem;color:#e3e7f5;margin:0 0 2rem;line-height:1.6}
.nv-home .wp-block-button__link{border-radius:999px;padding:.95em 2em;font-weight:600;letter-spacing:.02em;transition:transform .2s,box-shadow .2s,background .2s}
.nv-home .wp-block-button__link:hover{transform:translateY(-2px);box-shadow:0 10px 24px rgba(14,29,79,.25)}
.nv-btn-gold .wp-block-button__link{background:var(--nv-gold);color:var(--nv-navy)}
.nv-btn-gold .wp-block-button__link:hover{background:var(--nv-gold-l)}
.nv-btn-outline .wp-block-button__link{background:transparent;border:1.5px solid rgba(255,255,255,.85);color:#fff}
.nv-btn-navy .wp-block-button__link{background:var(--nv-navy);color:#fff}
.nv-btn-wa .wp-block-button__link{background:#1FAF5A;color:#fff}
.nv-perks{gap:24px!important;margin:0!important}
.nv-perks p{margin:0;font-size:.95rem;color:var(--nv-navy);text-align:center}
.nv-perks strong{display:block;font-family:var(--nv-serif);font-weight:400;font-size:1.15rem;margin-bottom:.2rem}
.nv-perks .nv-dot{display:block;color:var(--nv-gold);font-size:1.1rem;margin-bottom:.4rem}
.nv-cats{gap:22px!important}
.nv-card{background:#fff;border-radius:14px;overflow:hidden;box-shadow:0 6px 20px rgba(14,29,79,.08);transition:transform .25s,box-shadow .25s;height:100%}
.nv-card:hover{transform:translateY(-4px);box-shadow:0 16px 34px rgba(14,29,79,.16)}
.nv-card figure{margin:0!important}
.nv-card img{width:100%;aspect-ratio:4/5;object-fit:cover;display:block}
.nv-card h3{font-size:1.35rem;color:var(--nv-navy);margin:1rem 1.1rem .2rem}
.nv-card p{margin:0 1.1rem 1.2rem;font-size:.92rem}
.nv-card a{text-decoration:none}
.nv-link{color:var(--nv-royal);font-weight:600;text-decoration:none}
.nv-link:hover{color:var(--nv-gold)}
.nv-duo{gap:22px!important;margin-top:22px!important}
.nv-band{border-radius:14px;padding:34px 30px!important;height:100%}
.nv-band h3{font-size:1.6rem;margin:0 0 .4rem}
.nv-band p{margin:0 0 1rem}
.nv-band-navy{background:linear-gradient(135deg,var(--nv-navy),var(--nv-royal));color:#fff}
.nv-band-navy h3{color:#fff}
.nv-band-navy a{color:var(--nv-gold-l)}
.nv-band-gold{background:linear-gradient(135deg,#F3E6C4,#E6C77A);color:var(--nv-navy)}
.nv-band-gold h3{color:var(--nv-navy)}
.nv-band-gold a{color:var(--nv-navy)}
.nv-mats{gap:26px!important}
.nv-mat{border:1px solid rgba(230,199,122,.35);border-radius:14px;padding:30px 26px!important;text-align:center;height:100%}
.nv-mat .nv-dot{color:var(--nv-gold-l);font-size:1.4rem;display:block;margin-bottom:.4rem}
.nv-mat h3{font-size:1.4rem;margin:0 0 .5rem}
.nv-mat p{color:#cfd6ee;margin:0;font-size:.95rem}
.nv-gift{border-top:3px solid var(--nv-gold)}
.nv-gift .nv-h2{margin-bottom:.4rem}
.nv-about{gap:40px!important;align-items:center!important}
.nv-about .nv-h2{text-align:left}
.nv-contact p{margin:.2rem 0}
.nv-contact a{color:var(--nv-royal);text-decoration:none;font-weight:600}
.nv-novedades .woocommerce ul.products li.product .price{color:var(--nv-navy);font-weight:600}
.nv-novedades .woocommerce ul.products li.product .button{background:var(--nv-navy);color:#fff;border-radius:999px}
.nv-home .wp-block-buttons{margin-top:1.6rem}
.nv-card h3 a{color:var(--nv-navy);text-decoration:none}
.nv-card h3 a:hover{color:var(--nv-royal)}
.nv-band a{font-weight:600;text-decoration:none}
@media (max-width:781px){
.nv-hero .wp-block-cover__image-background{object-position:78% center}
.nv-hero .wp-block-cover__background{background:linear-gradient(180deg,rgba(14,29,79,.05) 0%,rgba(14,29,79,.35) 30%,rgba(14,29,79,.9) 58%,rgba(14,29,79,.96) 100%)!important}
.nv-hero{align-items:flex-end!important;min-height:92vh!important}
.nv-hero-box{padding-bottom:28px}
.nv-perks,.nv-cats{flex-wrap:wrap!important}
.nv-perks>.wp-block-column,.nv-cats>.wp-block-column{flex-basis:calc(50% - 12px)!important;flex-grow:0!important}
.nv-perks p{font-size:.85rem}
.nv-card h3{font-size:1.15rem;margin:.8rem .8rem .2rem}
.nv-card p{margin:0 .8rem 1rem;font-size:.85rem}
.nv-about .nv-h2,.nv-about .nv-eyebrow{text-align:center}
}
</style>
		<?php
	},
	20
);
