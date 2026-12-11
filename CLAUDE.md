# Instrucciones para Claude — Navit Jewelry & Gifts

- Proyecto: tienda en línea (WordPress + WooCommerce en Hostinger), panel administrativo propio y app de iPhone.
- Dominio: navit.com.mx. Todas las modificaciones de código se hacen por medio de Claude.
- Idioma de la interfaz, comentarios y commits: español.
- Marca: logo v2 con hibisco azul, aro y moño dorados. Los colores viven como variables CSS en `wp-content/themes/navit/style.css` (`--navit-*`); úsalas en lugar de códigos sueltos.
- Productos principales: regalos de temporada, artículos de plata, collares y aretes.
- Código PHP: prefijo `navit_` en funciones, escapar toda salida (`esc_html`, `esc_attr`), verificar nonces y permisos (`manage_woocommerce`).
- Lo que se despliega a producción es solo `wp-content/themes/navit` y `wp-content/plugins/navit-admin` (ver `.github/workflows/deploy.yml`). No subir credenciales ni `wp-config.php`.
- Despliegue actual (opción 1): tras cada push a `main`, Claude sube el tema y el plugin a Hostinger con el conector (`hosting_files_upload`, cuenta u641381083, WordPress id 32003442). El workflow por SSH queda pendiente hasta configurar los secrets.
- Pendiente: sincronización de productos con Facebook/Instagram, app de iPhone con fotos + descripción por IA, compras/ventas/costos más completos.
