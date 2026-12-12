<?php
/**
 * Plugin Name: Navit – Diagnóstico de redes
 * Description: Con ?navitdiag=1 revisa la conexión con Meta y la caducidad del token (sin mostrarlo). Registro en uploads/navit/diag-redes.txt.
 */

defined( 'ABSPATH' ) || exit;

add_action( 'init', function () {
	if ( ! isset( $_GET['navitdiag'] ) || get_transient( 'navit_diag_redes_lock' ) || ! function_exists( 'navit_redes_config' ) ) { // phpcs:ignore
		return;
	}
	set_transient( 'navit_diag_redes_lock', 1, 30 );
	$c = navit_redes_config();
	$l = 'Diagnóstico: ' . gmdate( 'c' ) . "\n";
	$l .= '  Página: ' . ( $c['page_id'] ? $c['page_name'] : 'no' ) . ' | Instagram: ' . ( $c['ig_id'] ? '@' . $c['ig_user'] : 'no' ) . "\n";
	if ( $c['token'] ) {
		$d = navit_redes_graph( 'GET', 'debug_token', array( 'input_token' => $c['token'] ) );
		if ( is_wp_error( $d ) ) {
			$l .= '  debug_token: ERROR ' . $d->get_error_message() . "\n";
		} else {
			$x = isset( $d['data'] ) ? $d['data'] : array();
			$l .= '  Tipo: ' . ( isset( $x['type'] ) ? $x['type'] : '?' ) . ' | Válido: ' . ( ! empty( $x['is_valid'] ) ? 'sí' : 'no' ) . ' | Expira: ' . ( isset( $x['expires_at'] ) ? ( 0 === (int) $x['expires_at'] ? 'nunca' : gmdate( 'c', (int) $x['expires_at'] ) ) : '?' ) . ' | Acceso a datos hasta: ' . ( isset( $x['data_access_expires_at'] ) ? gmdate( 'c', (int) $x['data_access_expires_at'] ) : '?' ) . "\n";
			$l .= '  Permisos: ' . ( isset( $x['scopes'] ) ? implode( ', ', $x['scopes'] ) : '?' ) . "\n";
		}
	}
	file_put_contents( wp_upload_dir()['basedir'] . '/navit/diag-redes.txt', $l, FILE_APPEND );
}, 99 );
