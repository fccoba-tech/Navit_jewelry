# Instrucciones para Claude — Navit Jewelry & Gifts

- Proyecto: tienda en línea (WordPress + WooCommerce en Hostinger), panel administrativo propio y app de iPhone.
- Dominio: navit.com.mx. Todas las modificaciones de código se hacen por medio de Claude.
- Idioma de la interfaz, comentarios y commits: español.
- Tema activo: `navit` (`wp-content/themes/navit`), tema hijo de Storefront, con la paleta real en `style.css` (`--navit-*`). El usuario probó el tema Hostinger AI y eligió volver a Navit (Storefront).
- Portada (diseño v2, 2026-12-11): `front-page.php` solo imprime el contenido de la página Inicio (ID 25); el diseño (CSS `.nvx`) vive en ese contenido, no en Git. Menú principal y pie de página se generan en `functions.php` a partir de las categorías del catálogo; si se asigna un menú en Apariencia › Menús, ese manda. Imágenes de la portada: adjuntos 20 (hero), 21–24.
- `navit-marca.php` solo aplica la paleta y los íconos del pie cuando el tema activo es Hostinger AI; con Navit activo solo aporta las redes (sameAs) a los datos estructurados.
- Paleta del logo v2: azul marino `#0E1D4F`, azul rey `#1F3FA8`, dorado `#C8A04A`, dorado claro `#E6C77A`, marfil `#FAF6EE`, texto `#1B1B1F`. Fuente: `navit_marca_colores()`; en CSS usa las variables `--nv-*` de `navit-home.php`.
- Redes: Facebook (perfil id 100064290721303) e Instagram @navit_jewelry, en `navit_marca_redes()`.
- Catálogo: implementado al pie de la letra "NAVIT — Arquitectura maestra del catálogo" v1.0 (Fase 1, 2026-12-11): 7 categorías (joyeria, bisuteria, regalos, accesorios, kits-conjuntos, nuevos-ingresos, ofertas), sus subcategorías y 17 atributos globales. Script de un solo uso en `tools/catalogo/` (no se despliega). Las subcategorías de Bisutería usan slug `<tipo>-bisuteria`.
- Productos principales: regalos de temporada, artículos de plata, collares y aretes.
- Código PHP: prefijo `navit_` en funciones, escapar toda salida (`esc_html`, `esc_attr`), verificar nonces y permisos (`manage_woocommerce`).
- Lo que se despliega a producción es solo `wp-content/themes/navit`, `wp-content/plugins/navit-admin` y `wp-content/mu-plugins/navit-*.php` (ver `.github/workflows/deploy.yml`). Nunca borres otros archivos de `mu-plugins` (son de Hostinger). No subir credenciales ni `wp-config.php`.
- Despliegue actual (opción 1): tras cada push a `main`, Claude sube el tema, el plugin y los mu-plugins a Hostinger con el conector (`hosting_files_upload`, cuenta u641381083, WordPress id 32003442). El workflow por SSH queda pendiente hasta configurar los secrets.
- Publicar en redes: `navit-admin/includes/redes.php`. Ajustes en Navit › Redes sociales (token de página de Meta, no autoload, nunca en Git); caja "Publicar en redes" en cada producto publica en Facebook (`/{page}/photos`) e Instagram (`/{ig}/media` + `media_publish`) con la API Graph. Convierte la imagen principal a JPEG 4:5–1.91:1 en `uploads/navit/redes/`. Historial en el meta `_navit_redes_log`.
- Meta for WooCommerce (facebook-for-woocommerce 3.7.9) instalado y activo el 2026-12-11; la conexión con la cuenta de Meta la hace el usuario en Marketing › Facebook.
- Respaldo: el servidor es la fuente de verdad mientras se edita directo en Hostinger. Antes de subir un archivo, bajar la versión del servidor y fusionar; después, copiarlo a Git. Último respaldo completo del código del servidor a Git: 2026-12-12. Los `*.bak*` del servidor no se versionan.
- Pendiente: app de iPhone con fotos + descripción por IA, compras/ventas/costos más completos.
