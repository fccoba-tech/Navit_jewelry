<?php
/**
 * Plugin Name: Navit – Traducciones al español (un solo uso)
 * Description: Descarga los paquetes de idioma oficiales (es_MX y, si falta, es_ES) de WordPress, plugins y temas. Registra todo en wp-content/uploads/navit/idioma-log.txt.
 *
 * Se guarda en GitHub en tools/idioma/. En el servidor vive en mu-plugins solo mientras se ejecuta.
 */

defined( 'ABSPATH' ) || exit;

add_action( 'init', 'navit_idioma_v1_run', 99 );

function navit_idioma_v1_log( $msg ) {
	$dir = WP_CONTENT_DIR . '/uploads/navit';
	if ( ! is_dir( $dir ) ) {
		wp_mkdir_p( $dir );
	}
	file_put_contents( $dir . '/idioma-log.txt', $msg . "\n", FILE_APPEND );
}

function navit_idioma_v1_run() {
	if ( get_option( 'navit_idioma_v1_done' ) || ! add_option( 'navit_idioma_v1_lock', time(), '', 'no' ) ) {
		return;
	}
	@set_time_limit( 300 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors

	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/misc.php';
	require_once ABSPATH . 'wp-admin/includes/plugin.php';
	require_once ABSPATH . 'wp-admin/includes/theme.php';
	require_once ABSPATH . 'wp-admin/includes/translation-install.php';
	require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';

	navit_idioma_v1_log( 'Inicio: ' . gmdate( 'c' ) . ' · idioma del sitio: ' . get_locale() );

	if ( ! WP_Filesystem() ) {
		navit_idioma_v1_log( 'ERROR: no se pudo usar el sistema de archivos.' );
		delete_option( 'navit_idioma_v1_lock' );
		return;
	}

	// 1) Paquetes es_MX que WordPress.org ofrece para lo instalado.
	wp_clean_update_cache();
	wp_update_plugins();
	wp_update_themes();
	$updates = wp_get_translation_updates();
	navit_idioma_v1_log( 'Paquetes disponibles para ' . get_locale() . ': ' . count( $updates ) );
	foreach ( $updates as $u ) {
		navit_idioma_v1_log( "  · {$u->type} {$u->slug} {$u->language} {$u->version}" );
	}
	$skin     = new Automatic_Upgrader_Skin();
	$upgrader = new Language_Pack_Upgrader( $skin );
	if ( $updates ) {
		$res = $upgrader->bulk_upgrade( $updates );
		navit_idioma_v1_log( 'Instalación es_MX: ' . ( is_array( $res ) ? count( array_filter( $res ) ) . ' de ' . count( $res ) . ' correctos' : 'sin resultado' ) );
	}

	// 2) Respaldo es_ES para WooCommerce y Storefront si no quedó archivo es_MX.
	$objetivos = array(
		array( 'plugins', 'woocommerce', defined( 'WC_VERSION' ) ? WC_VERSION : '' ),
		array( 'themes', 'storefront', wp_get_theme( 'storefront' )->get( 'Version' ) ),
	);
	$respaldo  = array();
	foreach ( $objetivos as $o ) {
		list( $tipo, $slug, $ver ) = $o;
		$dir = WP_LANG_DIR . '/' . $tipo . '/';
		$mx  = glob( $dir . $slug . '-es_MX*' );
		navit_idioma_v1_log( "$slug $ver: archivos es_MX = " . count( (array) $mx ) );
		if ( ! empty( $mx ) ) {
			continue;
		}
		$api = translations_api( $tipo, array( 'slug' => $slug, 'version' => $ver ) );
		if ( is_wp_error( $api ) || empty( $api['translations'] ) ) {
			navit_idioma_v1_log( "  $slug: la API de traducciones no respondió." );
			continue;
		}
		foreach ( $api['translations'] as $t ) {
			if ( 'es_ES' === $t['language'] ) {
				$respaldo[] = (object) array(
					'type'       => 'plugins' === $tipo ? 'plugin' : 'theme',
					'slug'       => $slug,
					'language'   => 'es_ES',
					'version'    => $t['version'],
					'updated'    => $t['updated'],
					'package'    => $t['package'],
					'autoupdate' => true,
				);
				navit_idioma_v1_log( "  $slug: se instalará respaldo es_ES {$t['version']}" );
			}
		}
	}
	if ( $respaldo ) {
		$res = $upgrader->bulk_upgrade( $respaldo );
		navit_idioma_v1_log( 'Instalación es_ES: ' . ( is_array( $res ) ? count( array_filter( $res ) ) . ' de ' . count( $res ) . ' correctos' : 'sin resultado' ) );
		update_option( 'navit_idioma_respaldo_es', wp_list_pluck( $respaldo, 'slug' ), true );
	}

	// 3) Resultado.
	foreach ( array( 'plugins', 'themes' ) as $tipo ) {
		$archivos = glob( WP_LANG_DIR . '/' . $tipo . '/*-es_*.mo' );
		navit_idioma_v1_log( "Archivos .mo en languages/$tipo: " . implode( ', ', array_map( 'basename', (array) $archivos ) ) );
	}

	update_option( 'navit_idioma_v1_done', gmdate( 'c' ) );
	delete_option( 'navit_idioma_v1_lock' );
	navit_idioma_v1_log( 'Fin: ' . gmdate( 'c' ) );
}
