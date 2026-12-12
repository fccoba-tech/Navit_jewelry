<?php
/**
 * Portada de Navit Jewelry & Gifts.
 *
 * Muestra el contenido de la página de inicio (editable en WordPress).
 * Diseño v2 (2026-12-11): el HTML/CSS vive en el contenido de la página "Inicio".
 * La versión anterior de este archivo quedó en front-page.php.v1.bak.
 */

defined( 'ABSPATH' ) || exit;

get_header();

while ( have_posts() ) :
	the_post();
	the_content();
endwhile;

get_footer();
