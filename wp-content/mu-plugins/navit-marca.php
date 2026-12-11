<?php
/**
 * Plugin Name: Navit – Marca
 * Description: Identidad de Navit sobre el tema Hostinger AI: paleta del logo, redes sociales en el pie de página y en los datos estructurados.
 * Version: 1.0.0
 *
 * Se versiona en GitHub (fccoba-tech/Navit_jewelry). No contiene credenciales.
 */

defined( 'ABSPATH' ) || exit;

/** Paleta del logo v2 (misma que usa navit-home.php). */
function navit_marca_colores() {
	return array(
		'navy'   => '#0E1D4F', // Azul marino.
		'royal'  => '#1F3FA8', // Azul rey (hibisco).
		'gold'   => '#C8A04A', // Dorado (aro y moño).
		'gold_l' => '#E6C77A', // Dorado claro.
		'ivory'  => '#FAF6EE', // Marfil.
		'ink'    => '#1B1B1F', // Texto.
	);
}

/** Redes sociales de Navit. Deja vacía una URL para ocultarla. */
function navit_marca_redes() {
	return array(
		'facebook'  => array(
			'nombre' => 'Facebook',
			'url'    => 'https://www.facebook.com/profile.php?id=100064290721303',
			'icono'  => '<path d="M22 12a10 10 0 1 0-11.56 9.88v-6.99H7.9V12h2.54V9.8c0-2.5 1.49-3.89 3.78-3.89 1.09 0 2.24.2 2.24.2v2.46h-1.26c-1.24 0-1.63.77-1.63 1.56V12h2.78l-.44 2.89h-2.34v6.99A10 10 0 0 0 22 12z"/>',
		),
		'instagram' => array(
			'nombre' => 'Instagram',
			'url'    => 'https://www.instagram.com/navit_jewelry/',
			'icono'  => '<path d="M12 2.2c3.2 0 3.58 0 4.85.07 1.17.05 1.8.25 2.23.41.56.22.96.48 1.38.9.42.42.68.82.9 1.38.16.42.36 1.06.41 2.23.06 1.27.07 1.65.07 4.85s0 3.58-.07 4.85c-.05 1.17-.25 1.8-.41 2.23-.22.56-.48.96-.9 1.38-.42.42-.82.68-1.38.9-.42.16-1.06.36-2.23.41-1.27.06-1.65.07-4.85.07s-3.58 0-4.85-.07c-1.17-.05-1.8-.25-2.23-.41a3.7 3.7 0 0 1-1.38-.9 3.7 3.7 0 0 1-.9-1.38c-.16-.42-.36-1.06-.41-2.23C2.21 15.58 2.2 15.2 2.2 12s0-3.58.07-4.85c.05-1.17.25-1.8.41-2.23.22-.56.48-.96.9-1.38.42-.42.82-.68 1.38-.9.42-.16 1.06-.36 2.23-.41C8.42 2.21 8.8 2.2 12 2.2zm0 4.86a4.94 4.94 0 1 0 0 9.88 4.94 4.94 0 0 0 0-9.88zm0 8.15a3.21 3.21 0 1 1 0-6.42 3.21 3.21 0 0 1 0 6.42zm5.14-9.5a1.15 1.15 0 1 0 0 2.3 1.15 1.15 0 0 0 0-2.3z"/>',
		),
	);
}

/**
 * 1) Paleta: reemplaza los colores base del tema Hostinger AI por los de Navit.
 *    Si en el Editor del sitio se eligieron otros colores, esos siguen mandando.
 */
add_filter( 'wp_theme_json_data_theme', 'navit_marca_paleta' );
function navit_marca_paleta( $theme_json ) {
	if ( 'hostinger-ai-theme' !== get_template() ) {
		return $theme_json;
	}
	$c = navit_marca_colores();
	return $theme_json->update_with( array(
		'version'  => 2,
		'settings' => array(
			'color' => array(
				'palette'   => array(
					array( 'slug' => 'color1', 'color' => $c['ivory'], 'name' => 'Marfil (fondos de sección)' ),
					array( 'slug' => 'color2', 'color' => $c['navy'], 'name' => 'Azul marino (fondos de sección)' ),
					array( 'slug' => 'color3', 'color' => $c['royal'], 'name' => 'Azul rey (botones)' ),
					array( 'slug' => 'light', 'color' => '#FFFFFF', 'name' => 'Claro' ),
					array( 'slug' => 'dark', 'color' => $c['ink'], 'name' => 'Oscuro' ),
					array( 'slug' => 'grey', 'color' => '#B8C0CC', 'name' => 'Gris (bordes)' ),
					array( 'slug' => 'header-background', 'color' => '#FFFFFF', 'name' => 'Fondo de cabecera' ),
					array( 'slug' => 'header-text', 'color' => $c['navy'], 'name' => 'Texto de cabecera' ),
					array( 'slug' => 'page-background', 'color' => '#FFFFFF', 'name' => 'Fondo de página' ),
					array( 'slug' => 'page-text', 'color' => $c['ink'], 'name' => 'Texto de página' ),
					array( 'slug' => 'button-text', 'color' => '#FFFFFF', 'name' => 'Texto de botón' ),
					array( 'slug' => 'navit-gold', 'color' => $c['gold'], 'name' => 'Dorado Navit' ),
					array( 'slug' => 'navit-gold-light', 'color' => $c['gold_l'], 'name' => 'Dorado claro Navit' ),
				),
				'gradients' => array(
					array(
						'slug'     => 'gradient-one',
						'gradient' => 'linear-gradient(135deg, ' . $c['ivory'] . ' 0%, ' . $c['gold_l'] . ' 100%)',
						'name'     => 'Marfil a dorado',
					),
				),
			),
		),
	) );
}

/** 2) Íconos de redes sociales al final del pie de página del tema. */
add_filter( 'render_block', 'navit_marca_redes_footer', 10, 2 );
function navit_marca_redes_footer( $html, $block ) {
	if ( 'core/template-part' !== $block['blockName'] || empty( $block['attrs']['slug'] ) || 0 !== strpos( $block['attrs']['slug'], 'footer' ) ) {
		return $html;
	}
	static $hecho = false;
	if ( $hecho ) {
		return $html;
	}
	$hecho = true;

	$links = '';
	foreach ( navit_marca_redes() as $clave => $red ) {
		if ( empty( $red['url'] ) ) {
			continue;
		}
		$links .= sprintf(
			'<a class="navit-red navit-red--%1$s" href="%2$s" target="_blank" rel="noopener" aria-label="%3$s"><svg viewBox="0 0 24 24" width="22" height="22" fill="currentColor" aria-hidden="true">%4$s</svg></a>',
			esc_attr( $clave ),
			esc_url( $red['url'] ),
			esc_attr( 'Navit en ' . $red['nombre'] ),
			$red['icono'] // SVG fijo definido arriba.
		);
	}
	if ( '' === $links ) {
		return $html;
	}
	return $html . '<nav class="navit-redes" aria-label="Redes sociales">' . $links . '</nav>';
}

add_action( 'wp_head', 'navit_marca_estilos', 30 );
function navit_marca_estilos() {
	$c = navit_marca_colores();
	?>
<style id="navit-marca">
.navit-redes{display:flex;justify-content:center;gap:14px;padding:18px 20px 26px;background:<?php echo esc_attr( $c['navy'] ); ?>}
.navit-redes .navit-red{display:inline-flex;align-items:center;justify-content:center;width:42px;height:42px;border:1px solid <?php echo esc_attr( $c['gold'] ); ?>;border-radius:50%;color:<?php echo esc_attr( $c['gold_l'] ); ?>;transition:background .2s,color .2s}
.navit-redes .navit-red:hover{background:<?php echo esc_attr( $c['gold'] ); ?>;color:<?php echo esc_attr( $c['navy'] ); ?>}
</style>
	<?php
}

/** 3) Redes en los datos estructurados (sameAs) que emite navit-ai-visibility.php. */
add_filter( 'navit_schema_same_as', 'navit_marca_same_as' );
function navit_marca_same_as( $urls ) {
	foreach ( navit_marca_redes() as $red ) {
		if ( ! empty( $red['url'] ) ) {
			$urls[] = $red['url'];
		}
	}
	return array_values( array_unique( $urls ) );
}
