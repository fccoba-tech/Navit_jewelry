<?php
/**
 * Portada de Navit Jewelry & Gifts.
 *
 * Se arma con las categorías del catálogo maestro v1.0 y las imágenes ya cargadas.
 * La sección de novedades aparece sola cuando haya productos publicados.
 */

defined( 'ABSPATH' ) || exit;

get_header();

$navit_wa    = navit_whatsapp_url( 'Hola Navit, busco un regalo. ¿Me ayudan a elegir?' );
$navit_email = defined( 'NAVIT_EMAIL' ) ? NAVIT_EMAIL : 'contacto@navit.com.mx';
?>
<div class="nvh">

	<section class="nvh-hero nvh-bleed" aria-labelledby="nvh-hero-title">
		<?php echo navit_img( 20, 'full', 'nvh-hero__img', '', true ); // phpcs:ignore WordPress.Security.EscapeOutput -- wp_get_attachment_image. ?>
		<div class="nvh-hero__shade"></div>
		<div class="nvh-wrap nvh-hero__box">
			<p class="nvh-eyebrow nvh-eyebrow--light">Navit Jewelry &amp; Gifts</p>
			<h1 id="nvh-hero-title" class="nvh-hero__title">Detalles que brillan, <em>regalos que se recuerdan</em></h1>
			<p class="nvh-hero__lead">Collares, aretes y pulseras en plata 925, acero inoxidable y bisutería, y regalos para cada ocasión.</p>
			<div class="nvh-actions">
				<a class="nvh-btn nvh-btn--gold" href="<?php echo esc_url( navit_cat_url( 'joyeria' ) ); ?>">Ver joyería</a>
				<a class="nvh-btn nvh-btn--ghost" href="<?php echo esc_url( navit_cat_url( 'regalos' ) ); ?>">Ideas de regalo</a>
			</div>
		</div>
	</section>

	<section class="nvh-perks nvh-bleed" aria-label="Por qué Navit">
		<ul class="nvh-wrap nvh-perks__list">
			<li><strong>Tres materiales</strong><span>Plata 925, acero inoxidable y bisutería</span></li>
			<li><strong>Asesoría personal</strong><span>Te ayudamos a elegir por WhatsApp</span></li>
			<li><strong>Listo para regalar</strong><span>Ideas para cada ocasión</span></li>
			<li><strong>Nuevos ingresos</strong><span>Piezas recién llegadas</span></li>
		</ul>
	</section>

	<section class="nvh-sec" aria-labelledby="nvh-cats-title">
		<div class="nvh-head">
			<p class="nvh-eyebrow">Catálogo</p>
			<h2 id="nvh-cats-title" class="nvh-h2">Encuentra la pieza ideal</h2>
			<p class="nvh-sub">Explora por categoría y descubre lo que tenemos para ti.</p>
		</div>
		<div class="nvh-cats">
			<?php
			$navit_cards = array(
				array( 'joyeria', 21, 'Joyería', 'Collares, aretes, pulseras, anillos y dijes.' ),
				array( 'bisuteria', 22, 'Bisutería', 'Joyería de moda y accesorios de fantasía.' ),
				array( 'regalos', 24, 'Regalos', 'Peluches, tazas, empaques y detalles especiales.' ),
				array( 'kits-conjuntos', 23, 'Kits y conjuntos', 'Sets y paquetes listos para regalar.' ),
			);
			foreach ( $navit_cards as $navit_card ) :
				?>
				<a class="nvh-card" href="<?php echo esc_url( navit_cat_url( $navit_card[0] ) ); ?>">
					<span class="nvh-card__media"><?php echo navit_img( $navit_card[1], 'woocommerce_single', 'nvh-card__img', $navit_card[2] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
					<span class="nvh-card__body">
						<span class="nvh-card__title"><?php echo esc_html( $navit_card[2] ); ?></span>
						<span class="nvh-card__text"><?php echo esc_html( $navit_card[3] ); ?></span>
						<span class="nvh-card__more">Ver categoría →</span>
					</span>
				</a>
			<?php endforeach; ?>
		</div>
		<nav class="nvh-chips" aria-label="Joyería por tipo">
			<span class="nvh-chips__label">Por tipo de joya:</span>
			<?php
			foreach ( array( 'collares' => 'Collares', 'aretes' => 'Aretes', 'pulseras' => 'Pulseras', 'anillos' => 'Anillos', 'dijes-colgantes' => 'Dijes', 'esclavas' => 'Esclavas', 'tobilleras' => 'Tobilleras', 'sets-joyeria' => 'Sets' ) as $navit_slug => $navit_label ) {
				printf( '<a class="nvh-chip" href="%s">%s</a>', esc_url( navit_cat_url( $navit_slug ) ), esc_html( $navit_label ) );
			}
			?>
			<a class="nvh-chip nvh-chip--accent" href="<?php echo esc_url( navit_cat_url( 'accesorios' ) ); ?>">Accesorios</a>
			<a class="nvh-chip nvh-chip--accent" href="<?php echo esc_url( navit_cat_url( 'ofertas' ) ); ?>">Ofertas</a>
		</nav>
	</section>

	<section class="nvh-materials nvh-bleed" aria-labelledby="nvh-mat-title">
		<div class="nvh-wrap">
			<div class="nvh-head">
				<p class="nvh-eyebrow nvh-eyebrow--light">Materiales</p>
				<h2 id="nvh-mat-title" class="nvh-h2 nvh-h2--light">Elige tu material</h2>
				<p class="nvh-sub nvh-sub--light">Cada pieza indica su material para que sepas exactamente qué te llevas.</p>
			</div>
			<div class="nvh-mats">
				<a class="nvh-mat" href="<?php echo esc_url( add_query_arg( 'filter_material', 'plata-925', navit_cat_url( 'joyeria' ) ) ); ?>">
					<span class="nvh-mat__dot" aria-hidden="true">◆</span>
					<span class="nvh-mat__title">Plata 925</span>
					<span class="nvh-mat__text">Un clásico que acompaña cada ocasión.</span>
				</a>
				<a class="nvh-mat" href="<?php echo esc_url( add_query_arg( 'filter_material', 'acero-inoxidable', navit_cat_url( 'joyeria' ) ) ); ?>">
					<span class="nvh-mat__dot" aria-hidden="true">◆</span>
					<span class="nvh-mat__title">Acero inoxidable</span>
					<span class="nvh-mat__text">Resistente y fácil de cuidar, para usar a diario.</span>
				</a>
				<a class="nvh-mat" href="<?php echo esc_url( navit_cat_url( 'bisuteria' ) ); ?>">
					<span class="nvh-mat__dot" aria-hidden="true">◆</span>
					<span class="nvh-mat__title">Bisutería</span>
					<span class="nvh-mat__text">Piezas de moda para renovar tu estilo.</span>
				</a>
			</div>
			<?php $navit_guia = navit_page_url( 'guia-de-materiales-y-cuidado' ); ?>
			<?php if ( $navit_guia ) : ?>
				<p class="nvh-center"><a class="nvh-link nvh-link--light" href="<?php echo esc_url( $navit_guia ); ?>">Guía de materiales y cuidado →</a></p>
			<?php endif; ?>
		</div>
	</section>

	<?php
	// Novedades: aparece sola cuando haya productos publicados (shortcode de navit-home.php).
	if ( shortcode_exists( 'navit_novedades' ) ) {
		echo do_shortcode( '[navit_novedades]' ); // phpcs:ignore WordPress.Security.EscapeOutput
	}
	?>

	<section class="nvh-sec nvh-gift" aria-labelledby="nvh-gift-title">
		<div class="nvh-gift__text">
			<p class="nvh-eyebrow">Asesoría</p>
			<h2 id="nvh-gift-title" class="nvh-h2 nvh-left">Te ayudamos a elegir el detalle perfecto</h2>
			<p>Cuéntanos para quién es y la ocasión. Te enviamos opciones por WhatsApp para que aciertes con tu regalo.</p>
			<div class="nvh-actions">
				<a class="nvh-btn nvh-btn--wa" href="<?php echo esc_url( $navit_wa ); ?>" target="_blank" rel="noopener">Escríbenos por WhatsApp</a>
				<a class="nvh-btn nvh-btn--navy" href="<?php echo esc_url( navit_cat_url( 'regalos' ) ); ?>">Ver regalos</a>
			</div>
		</div>
		<div class="nvh-gift__media"><?php echo navit_img( 24, 'woocommerce_single', 'nvh-gift__img', 'Ideas de regalo Navit' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
	</section>

	<section class="nvh-about nvh-bleed" aria-labelledby="nvh-about-title">
		<div class="nvh-wrap nvh-about__grid">
			<div>
				<p class="nvh-eyebrow">Nosotros</p>
				<h2 id="nvh-about-title" class="nvh-h2 nvh-left">Navit Jewelry &amp; Gifts</h2>
				<p>Somos una tienda de joyería y regalos. Elegimos cada pieza para que encuentres el detalle ideal, para ti o para alguien especial.</p>
				<?php $navit_nos = navit_page_url( 'nosotros' ); ?>
				<?php if ( $navit_nos ) : ?>
					<p><a class="nvh-link" href="<?php echo esc_url( $navit_nos ); ?>">Conoce Navit →</a></p>
				<?php endif; ?>
			</div>
			<div class="nvh-contact">
				<h3 class="nvh-h3">Contacto</h3>
				<p><span>WhatsApp</span><a href="<?php echo esc_url( navit_whatsapp_url() ); ?>" target="_blank" rel="noopener">+52 921 161 2934</a></p>
				<p><span>Correo</span><a href="<?php echo esc_url( 'mailto:' . $navit_email ); ?>"><?php echo esc_html( $navit_email ); ?></a></p>
				<?php $navit_contacto = navit_page_url( 'contacto' ); ?>
				<?php if ( $navit_contacto ) : ?>
					<p><a class="nvh-link" href="<?php echo esc_url( $navit_contacto ); ?>">Página de contacto →</a></p>
				<?php endif; ?>
			</div>
		</div>
	</section>

</div>
<?php
get_footer();
