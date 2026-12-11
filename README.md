# Navit Jewelry & Gifts

Tienda en línea, panel administrativo y app de **Navit Jewelry & Gifts** — [navit.com.mx](https://navit.com.mx).

## Estructura

```
.
├── wp-content/
│   ├── themes/navit/            # Tema activo: hijo de Storefront con la identidad de Navit
│   ├── mu-plugins/              # navit-marca (colores y redes), navit-home (portada), navit-ai-visibility (SEO/IA)
│   └── plugins/navit-admin/     # Panel administrativo propio: costos, utilidades e inventario
├── app-ios/                     # App de iPhone (clientes + administración) — pendiente
├── .github/workflows/deploy.yml # Despliegue automático a Hostinger al hacer push a main
└── CLAUDE.md                    # Instrucciones para Claude (todo el código se modifica vía Claude)
```

## Stack

- **WordPress + WooCommerce** en Hostinger (plan Unlimited).
- **Tema:** `navit`, tema hijo de [Storefront](https://wordpress.org/themes/storefront/) (Storefront debe quedar instalado). Los mu-plugins `navit-*` agregan la portada, los datos para buscadores y las redes.
- **Plugin:** `navit-admin` agrega el menú **Navit** en el escritorio de WordPress:
  - Campo **Costo** en cada producto de WooCommerce.
  - Tabla de **Utilidades**: precio, costo, margen, existencias y valor del inventario.

## Despliegue

Cada push a `main` copia `wp-content/themes/navit`, `wp-content/plugins/navit-admin` y `wp-content/mu-plugins/navit-*.php` al servidor por SSH.
Configura estos *secrets* en GitHub → Settings → Secrets and variables → Actions:

| Secret | Ejemplo | Dónde obtenerlo |
|---|---|---|
| `HOSTINGER_SSH_HOST` | `145.xx.xx.xx` | hPanel → Avanzado → Acceso SSH |
| `HOSTINGER_SSH_PORT` | `65002` | hPanel → Acceso SSH |
| `HOSTINGER_SSH_USER` | `u123456789` | hPanel → Acceso SSH |
| `HOSTINGER_SSH_KEY` | clave privada | genera un par de llaves y agrega la pública en hPanel |
| `HOSTINGER_WP_PATH` | `domains/navit.com.mx/public_html` | ruta de WordPress en el servidor |

Si los secrets no están configurados, el workflow se salta el despliegue sin fallar.
