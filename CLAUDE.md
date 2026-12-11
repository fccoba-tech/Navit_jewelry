# Instrucciones para Claude — Navit Jewelry & Gifts

- Proyecto: tienda en línea (WordPress + WooCommerce en Hostinger), panel administrativo propio y app de iPhone.
- Dominio: navit.com.mx. Todas las modificaciones de código se hacen por medio de Claude.
- Idioma de la interfaz, comentarios y commits: español.
- Tema: Hostinger AI (`hostinger-ai-theme`, tema de bloques) es el tema de Navit; no se modifica. La marca se aplica encima con `wp-content/mu-plugins/navit-marca.php`.
- Paleta del logo v2: azul marino `#0E1D4F`, azul rey `#1F3FA8`, dorado `#C8A04A`, dorado claro `#E6C77A`, marfil `#FAF6EE`, texto `#1B1B1F`. Fuente: `navit_marca_colores()`; en CSS usa las variables `--nv-*` de `navit-home.php`.
- Redes: Facebook (perfil id 100064290721303) e Instagram @navit_jewelry, en `navit_marca_redes()`.
- Portada: página Inicio (ID 25) hecha con bloques y clases `nv-*`; estilos en `navit-home.php`.
- Productos principales: regalos de temporada, artículos de plata, collares y aretes.
- Código PHP: prefijo `navit_` en funciones, escapar toda salida (`esc_html`, `esc_attr`), verificar nonces y permisos (`manage_woocommerce`).
- Lo que se despliega a producción es solo `wp-content/plugins/navit-admin` y `wp-content/mu-plugins/navit-*.php` (ver `.github/workflows/deploy.yml`). Nunca borres otros archivos de `mu-plugins` (son de Hostinger). No subir credenciales ni `wp-config.php`.
- Despliegue actual (opción 1): tras cada push a `main`, Claude sube el plugin y los mu-plugins a Hostinger con el conector (`hosting_files_upload`, cuenta u641381083, WordPress id 32003442). El workflow por SSH queda pendiente hasta configurar los secrets.
- Pendiente: sincronización de productos con Facebook/Instagram, app de iPhone con fotos + descripción por IA, compras/ventas/costos más completos.
