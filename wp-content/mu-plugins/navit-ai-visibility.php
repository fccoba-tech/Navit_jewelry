<?php
/**
 * Plugin Name: Navit – Visibilidad para IA
 * Description: Content-Signal en robots.txt, <lastmod> en el sitemap nativo y JSON-LD de respaldo (solo si Rank Math no emite schema).
 * Version: 1.2.0
 *
 * No contiene credenciales ni secretos. Todos los datos salen de Ajustes de WordPress.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'NAVIT_BRAND_NAME', 'Navit Jewelry & Gifts' );
define( 'NAVIT_BRAND_DIR', '/wp-content/uploads/navit/' );
define( 'NAVIT_EMAIL', 'contacto@navit.com.mx' );
define( 'NAVIT_PHONE', '+529211612934' );

/** Nombre de marca: usa el título del sitio salvo que siga siendo el dominio. */
function navit_brand_name() {
	$name = trim( wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) );
	if ( '' === $name || false !== stripos( $name, 'navit.com.mx' ) ) {
		return NAVIT_BRAND_NAME;
	}
	return $name;
}

/** Logo: el "Icono del sitio" de Ajustes (512 px). Vacío si aún no se ha subido. */
function navit_brand_logo() {
	return get_site_icon_url( 512 );
}

/**
 * 0) Favicon mientras no haya "Icono del sitio" en Ajustes.
 */
add_action(
	'wp_head',
	function () {
		if ( has_site_icon() ) {
			return;
		}
		echo '<link rel="icon" type="image/png" sizes="32x32" href="' . esc_url( home_url( NAVIT_BRAND_DIR . 'navit-logo-32.png' ) ) . '" />' . PHP_EOL;
	},
	2
);

/**
 * 1) robots.txt: declara cómo puede usarse el contenido (Content-Signal).
 *    Se inserta dentro del grupo "User-agent: *" existente.
 */
add_filter(
	'robots_txt',
	function ( $output, $public ) {
		if ( ! $public || false !== stripos( $output, 'Content-Signal:' ) ) {
			return $output;
		}
		$signal = 'Content-Signal: search=yes, ai-input=yes, ai-train=no';
		$new    = preg_replace( '/^(User-agent:\s*\*\s*)$/mi', "$1\n" . $signal, $output, 1, $count );
		if ( ! $count ) {
			$new = "User-agent: *\n" . $signal . "\n\n" . $output;
		}
		return $new;
	},
	999,
	2
);

/**
 * 2) Sitemap nativo de WordPress (wp-sitemap.xml): añade <lastmod>.
 *    Si Rank Math gestiona el sitemap, este filtro no se usa.
 */
add_filter(
	'wp_sitemaps_posts_entry',
	function ( $entry, $post ) {
		$entry['lastmod'] = get_post_modified_time( 'c', true, $post );
		return $entry;
	},
	10,
	2
);

/**
 * 3) JSON-LD de respaldo (Organization + WebSite) en la portada.
 *    Se omite si el módulo de Schema de Rank Math está activo, para no duplicar.
 */
add_action(
	'wp_head',
	function () {
		if ( ! ( is_front_page() || is_home() ) ) {
			return;
		}
		if ( class_exists( '\RankMath\Helper' ) && \RankMath\Helper::is_module_active( 'rich-snippet' ) ) {
			return;
		}

		$home = home_url( '/' );
		$name = navit_brand_name();
		$desc = get_bloginfo( 'description' );

		$org = array(
			'@type' => 'Organization',
			'@id'   => $home . '#organization',
			'name'  => $name,
			'url'   => $home,
		);
		$logo = navit_brand_logo();
		if ( $logo ) {
			$org['logo'] = $logo;
		}
		if ( NAVIT_BRAND_NAME !== $name ) {
			$org['alternateName'] = NAVIT_BRAND_NAME;
		}
		$org['email']        = NAVIT_EMAIL;
		$org['telephone']    = NAVIT_PHONE;
		$org['contactPoint'] = array(
			'@type'             => 'ContactPoint',
			'contactType'       => 'customer service',
			'telephone'         => NAVIT_PHONE,
			'email'             => NAVIT_EMAIL,
			'url'               => 'https://wa.me/' . ltrim( NAVIT_PHONE, '+' ),
			'availableLanguage' => 'es',
			'areaServed'        => 'MX',
		);
		$same_as = apply_filters( 'navit_schema_same_as', array() );
		if ( ! empty( $same_as ) ) {
			$org['sameAs'] = array_values( $same_as );
		}

		$site = array(
			'@type'     => 'WebSite',
			'@id'       => $home . '#website',
			'url'       => $home,
			'name'      => $name,
			'publisher' => array( '@id' => $home . '#organization' ),
			'inLanguage' => get_bloginfo( 'language' ),
		);
		if ( $desc ) {
			$site['description'] = $desc;
		}

		$graph = array(
			'@context' => 'https://schema.org',
			'@graph'   => array( $org, $site ),
		);

		echo "\n<script type=\"application/ld+json\">" . wp_json_encode( $graph, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . "</script>\n";

		if ( $desc && ! has_action( 'wp_head', 'rank_math/head' ) && ! did_action( 'rank_math/head' ) ) {
			echo '<meta name="description" content="' . esc_attr( $desc ) . '" />' . PHP_EOL;
		}
	},
	5
);
