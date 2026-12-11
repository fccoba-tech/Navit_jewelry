from reportlab.lib.pagesizes import letter
from reportlab.lib import colors
from reportlab.lib.units import cm
from reportlab.lib.styles import ParagraphStyle
from reportlab.lib.enums import TA_LEFT, TA_CENTER
from reportlab.platypus import (BaseDocTemplate, PageTemplate, Frame, Paragraph, Spacer,
                                Table, TableStyle, PageBreak, KeepTogether)

NAVY = colors.HexColor('#0E1D4F')
ROYAL = colors.HexColor('#1F3FA8')
GOLD = colors.HexColor('#C8A04A')
GOLD_L = colors.HexColor('#E6C77A')
IVORY = colors.HexColor('#FAF6EE')
INK = colors.HexColor('#1B1B1F')
MUTED = colors.HexColor('#4A4F63')
GRID = colors.HexColor('#D9D3C3')

W, H = letter
M = 2 * cm

st = {
    'h1': ParagraphStyle('h1', fontName='Helvetica-Bold', fontSize=17, leading=21, textColor=NAVY, spaceBefore=4, spaceAfter=8),
    'h2': ParagraphStyle('h2', fontName='Helvetica-Bold', fontSize=12.5, leading=16, textColor=ROYAL, spaceBefore=10, spaceAfter=5),
    'p': ParagraphStyle('p', fontName='Helvetica', fontSize=10.5, leading=14.5, textColor=INK, spaceAfter=6),
    'small': ParagraphStyle('small', fontName='Helvetica', fontSize=9, leading=12, textColor=MUTED, spaceAfter=4),
    'cell': ParagraphStyle('cell', fontName='Helvetica', fontSize=9, leading=11.5, textColor=INK),
    'cellb': ParagraphStyle('cellb', fontName='Helvetica-Bold', fontSize=9, leading=11.5, textColor=INK),
    'head': ParagraphStyle('head', fontName='Helvetica-Bold', fontSize=9, leading=11.5, textColor=colors.white),
    'bul': ParagraphStyle('bul', fontName='Helvetica', fontSize=10.5, leading=14.5, textColor=INK, leftIndent=14, bulletIndent=2, spaceAfter=3),
}


def P(t, s='p'):
    return Paragraph(t, st[s])


def bullets(items):
    return [Paragraph(i, st['bul'], bulletText='•') for i in items]


def table(rows, widths, bold_first=False, zebra=True):
    data = [[P(c, 'head') for c in rows[0]]]
    for r in rows[1:]:
        data.append([P(c, 'cellb' if (bold_first and i == 0) else 'cell') for i, c in enumerate(r)])
    t = Table(data, colWidths=widths, repeatRows=1)
    style = [
        ('BACKGROUND', (0, 0), (-1, 0), NAVY),
        ('VALIGN', (0, 0), (-1, -1), 'TOP'),
        ('LINEBELOW', (0, 0), (-1, -1), 0.4, GRID),
        ('TOPPADDING', (0, 0), (-1, -1), 4),
        ('BOTTOMPADDING', (0, 0), (-1, -1), 4),
        ('LEFTPADDING', (0, 0), (-1, -1), 5),
        ('RIGHTPADDING', (0, 0), (-1, -1), 5),
    ]
    if zebra:
        for i in range(1, len(data)):
            if i % 2 == 0:
                style.append(('BACKGROUND', (0, i), (-1, i), IVORY))
    t.setStyle(TableStyle(style))
    return t


def portada(c, d):
    c.saveState()
    c.setFillColor(NAVY)
    c.rect(0, 0, W, H, fill=1, stroke=0)
    c.setFillColor(GOLD)
    c.rect(M, H - 7.2 * cm, 3 * cm, 0.12 * cm, fill=1, stroke=0)
    c.setFillColor(GOLD_L)
    c.setFont('Helvetica-Bold', 11)
    c.drawString(M, H - 6.4 * cm, 'NAVIT JEWELRY & GIFTS')
    c.setFillColor(colors.white)
    c.setFont('Helvetica-Bold', 38)
    c.drawString(M, H - 9.6 * cm, 'Catálogo maestro')
    c.setFont('Helvetica', 20)
    c.setFillColor(GOLD_L)
    c.drawString(M, H - 11 * cm, 'NAVIT CATALOG MASTER v1.0')
    c.setFillColor(colors.HexColor('#CFD6EE'))
    c.setFont('Helvetica', 12)
    y = H - 13 * cm
    for line in ['Arquitectura del catálogo comercial y tecnológico',
                 'WooCommerce · navit.com.mx · Facebook · Instagram',
                 'Estado implementado al 10 de diciembre de 2026']:
        c.drawString(M, y, line)
        y -= 0.75 * cm
    c.setFillColor(GOLD)
    c.rect(0, 0, W, 0.35 * cm, fill=1, stroke=0)
    c.setFillColor(colors.HexColor('#CFD6EE'))
    c.setFont('Helvetica', 9)
    c.drawString(M, 1.2 * cm, 'Documento de control interno · Una sola fuente de información comercial, múltiples canales de venta.')
    c.restoreState()


def pagina(c, d):
    c.saveState()
    c.setFillColor(NAVY)
    c.rect(0, H - 1.25 * cm, W, 1.25 * cm, fill=1, stroke=0)
    c.setFillColor(GOLD_L)
    c.setFont('Helvetica-Bold', 9)
    c.drawString(M, H - 0.8 * cm, 'NAVIT · CATÁLOGO MAESTRO v1.0')
    c.setFillColor(colors.white)
    c.setFont('Helvetica', 9)
    c.drawRightString(W - M, H - 0.8 * cm, 'navit.com.mx')
    c.setStrokeColor(GOLD)
    c.setLineWidth(0.8)
    c.line(M, 1.5 * cm, W - M, 1.5 * cm)
    c.setFillColor(MUTED)
    c.setFont('Helvetica', 8.5)
    c.drawString(M, 1.0 * cm, 'Navit Jewelry & Gifts · Documento de control del catálogo')
    c.drawRightString(W - M, 1.0 * cm, 'Página %d' % d.page)
    c.restoreState()


doc = BaseDocTemplate('NAVIT Catalogo maestro v1.0.pdf', pagesize=letter,
                      leftMargin=M, rightMargin=M, topMargin=2 * cm, bottomMargin=2 * cm,
                      title='NAVIT Catálogo maestro v1.0', author='Navit Jewelry & Gifts',
                      subject='Arquitectura del catálogo comercial')
frame = Frame(M, 2 * cm, W - 2 * M, H - 4 * cm, id='f')
doc.addPageTemplates([
    PageTemplate(id='portada', frames=[Frame(M, M, W - 2 * M, H - 2 * M)], onPage=portada),
    PageTemplate(id='normal', frames=[frame], onPage=pagina),
])
CW = W - 2 * M
s = []

from reportlab.platypus import NextPageTemplate
s += [NextPageTemplate('normal'), PageBreak()]

# 1. Resumen
s.append(P('1. Resumen', 'h1'))
s.append(P('WooCommerce es el <b>catálogo maestro</b> de Navit. Facebook e Instagram son canales conectados a ese catálogo, no inventarios que se actualicen a mano. Este documento registra la estructura que ya está creada en navit.com.mx (Fase 1) y las reglas para cargar productos.'))
s.append(table([
    ['Componente', 'Estado', 'Detalle'],
    ['Categorías y subcategorías', 'Implementado', '7 categorías principales, 32 subcategorías y 9 de tercer nivel (en Regalos)'],
    ['Atributos globales', 'Implementado', '17 atributos con sus valores'],
    ['Menú y pie de página', 'Implementado', 'Generados desde el catálogo en el tema Navit'],
    ['Conexión con Meta', 'En proceso', 'Catálogo y píxel conectados; falta vincular la página de Facebook'],
    ['Publicar en redes', 'Implementado', 'Botón en Navit Admin; falta el token de Meta'],
    ['Colecciones y etiquetas', 'Pendiente', 'Falta definir el mecanismo'],
    ['Carga de productos', 'En curso', '1 producto publicado'],
], [4.6 * cm, 2.8 * cm, CW - 7.4 * cm], bold_first=True))
s.append(Spacer(1, 8))
s.append(P('Principios de diseño', 'h2'))
s += bullets([
    '<b>Categorías:</b> qué producto se vende. <b>Subcategorías:</b> qué tipo específico es.',
    '<b>Atributos:</b> material, acabado, color, estilo y características. <b>Etiquetas:</b> rasgos comerciales y temáticos.',
    '<b>Colecciones:</b> agrupaciones para campañas y escaparates. <b>Filtros:</b> herramientas para encontrar productos rápido.',
    'Un collar de plata 925 con baño de rodio es un <b>collar</b>; plata 925 es su <b>material</b> y rodio su <b>acabado</b>. No se crea una categoría por combinación.',
    'Una pieza de plata 925 va en <b>Joyería</b>; la pieza de fantasía, en <b>Bisutería</b>.',
])

# 2. Categorías
s.append(PageBreak())
s.append(P('2. Árbol de categorías', 'h1'))
s.append(P('Registrado en WooCommerce el 11 de diciembre de 2026 (UTC). La dirección de cada categoría es navit.com.mx/product-category/<i>slug</i>/. Las subcategorías de Bisutería llevan el sufijo -bisuteria porque WooCommerce no admite dos categorías con el mismo slug.', 'small'))
cats = [
    ('01 · Joyería', 'joyeria', 'Collares, aretes, pulseras, anillos, dijes y conjuntos.', [
        ('Collares', 'collares'), ('Aretes', 'aretes'), ('Pulseras', 'pulseras'), ('Anillos', 'anillos'),
        ('Dijes y colgantes', 'dijes-colgantes'), ('Tobilleras', 'tobilleras'), ('Sets y conjuntos', 'sets-joyeria'), ('Esclavas', 'esclavas')]),
    ('02 · Bisutería', 'bisuteria', 'Joyería de moda y accesorios de fantasía.', [
        ('Collares', 'collares-bisuteria'), ('Aretes', 'aretes-bisuteria'), ('Pulseras', 'pulseras-bisuteria'), ('Anillos', 'anillos-bisuteria'),
        ('Dijes y colgantes', 'dijes-colgantes-bisuteria'), ('Tobilleras', 'tobilleras-bisuteria'), ('Sets y conjuntos', 'sets-bisuteria'),
        ('Accesorios de bisutería', 'accesorios-bisuteria')]),
    ('03 · Regalos', 'regalos', 'Peluches, tazas, empaques y detalles especiales.', [
        ('Peluches', 'peluches'), ('   Peluches pequeños', 'peluches-pequenos'), ('   Peluches medianos', 'peluches-medianos'), ('   Peluches grandes', 'peluches-grandes'),
        ('Tazas', 'tazas'), ('   Tazas decorativas', 'tazas-decorativas'), ('   Tazas para regalo', 'tazas-regalo'), ('   Tazas personalizadas', 'tazas-personalizadas'),
        ('Cajas y empaques', 'cajas-empaques'), ('   Cajas para joyería', 'cajas-joyeria'), ('   Bolsas de regalo', 'bolsas-regalo'), ('   Empaques especiales', 'empaques-especiales'),
        ('Accesorios de regalo', 'accesorios-regalo'), ('Detalles especiales', 'detalles-especiales'), ('Otros regalos', 'otros-regalos')]),
    ('04 · Accesorios', 'accesorios', 'Complementos personales y accesorios de moda.', [
        ('Accesorios para cabello', 'accesorios-cabello'), ('Accesorios personales', 'accesorios-personales'),
        ('Accesorios de moda', 'accesorios-moda'), ('Accesorios complementarios', 'accesorios-complementarios')]),
    ('05 · Kits y conjuntos', 'kits-conjuntos', 'Paquetes comerciales y combinaciones de productos.', [
        ('Kits de joyería', 'kits-joyeria'), ('Kits de regalo', 'kits-regalo'), ('Sets de collares y aretes', 'sets-collares-aretes'),
        ('Sets de pulseras', 'sets-pulseras'), ('Paquetes especiales', 'paquetes-especiales'), ('Combos promocionales', 'combos-promocionales')]),
    ('06 · Nuevos ingresos', 'nuevos-ingresos', 'Productos recién incorporados al inventario.', []),
    ('07 · Ofertas', 'ofertas', 'Descuentos, promociones y últimas piezas.', []),
]
for nombre, slug, desc, hijos in cats:
    rows = [['Subcategoría', 'Slug']]
    for h, sl in hijos:
        nombre_h = h.strip()
        rows.append([('&nbsp;&nbsp;&nbsp;&nbsp;› ' + nombre_h) if h.startswith('   ') else '<b>%s</b>' % nombre_h, sl])
    bloque = [P('%s <font color="#4A4F63" size="9">· slug: %s</font>' % (nombre, slug), 'h2'), P(desc, 'small')]
    if hijos:
        bloque.append(table(rows, [CW * 0.55, CW * 0.45]))
    else:
        bloque.append(P('Categoría de navegación comercial. Conviene alimentarla con condiciones automáticas (fecha de alta o precio rebajado) en lugar de asignar productos a mano.', 'small'))
    s.append(KeepTogether(bloque))

# 3. Atributos
s.append(PageBreak())
s.append(P('3. Atributos globales', 'h1'))
s.append(P('Se administran en WordPress › Productos › Atributos y se reutilizan en todo el catálogo. Solo se asignan valores que el proveedor haya confirmado.', 'small'))
atr = [
    ['Atributo', 'Slug', 'Valores', 'Uso'],
    ['Material', 'pa_material', 'Plata 925, Acero inoxidable, Aleación de bisutería, Otros', 'Obligatorio en joyería'],
    ['Acabado', 'pa_acabado', 'Rodio, Plateado, Dorado, Oro rosa, Natural, Sin recubrimiento declarado', 'Obligatorio cuando aplique'],
    ['Público', 'pa_publico', 'Mujer, Hombre, Unisex', 'Obligatorio'],
    ['Color', 'pa_color', 'Plateado, Dorado, Oro rosa, Multicolor, Otros', 'Obligatorio'],
    ['Tipo de producto', 'pa_tipo-producto', 'Collar, Arete, Pulsera, Anillo, Dije, Tobillera, Esclava, Set', 'Obligatorio'],
    ['Estilo', 'pa_estilo', 'Clásico, Elegante, Minimalista, Moderno, Romántico, Casual', 'Obligatorio'],
    ['Ocasión', 'pa_ocasion', 'Diario, Cumpleaños, Aniversario, Celebración, Regalo', 'Obligatorio'],
    ['Disponibilidad', 'pa_disponibilidad', 'En existencia, Agotado, Bajo pedido', 'Obligatorio'],
    ['Piedra', 'pa_piedra', 'Zirconia, Cristal, Perla, Sin piedra, Otras', 'Complementario'],
    ['Color de piedra', 'pa_color-piedra', 'Blanco, Azul, Rojo, Verde, Multicolor', 'Complementario'],
    ['Largo', 'pa_largo', 'Según medidas reales de cada pieza', 'Complementario'],
    ['Talla', 'pa_talla', 'Según producto', 'Complementario'],
    ['Ajuste', 'pa_ajuste', 'Ajustable, Fijo', 'Complementario'],
    ['Tipo de cierre', 'pa_tipo-cierre', 'Broche, Presión, Gancho, Mosquetón', 'Complementario'],
    ['Presentación', 'pa_presentacion', 'Individual, Set, Paquete', 'Complementario'],
    ['Personalización', 'pa_personalizacion', 'Disponible, No disponible', 'Complementario'],
    ['Empaque de regalo', 'pa_empaque-regalo', 'Incluido, Opcional, No incluido', 'Complementario'],
]
s.append(table(atr, [3.2 * cm, 3.4 * cm, CW - 10.0 * cm, 3.4 * cm], bold_first=True))
s.append(Spacer(1, 6))
s.append(P('Plata y rodio', 'h2'))
s.append(P('Se guardan en dos campos: Material = Plata 925 y Acabado = Rodio. Así se distingue una pieza de plata rodiada de una de acero con baño dorado. Ninguna pieza se etiqueta solo como "rodio" si no se conoce su material base.'))
s.append(P('Nota: "Disponibilidad" convive con el control de existencias nativo de WooCommerce. La existencia real siempre se toma del inventario del producto.', 'small'))

# 4. Menú y filtros
s.append(PageBreak())
s.append(P('4. Menú, pie de página y filtros', 'h1'))
s.append(P('Menú principal (en funcionamiento)', 'h2'))
s.append(table([
    ['Elemento', 'Submenú'],
    ['Inicio', '—'],
    ['Joyería', 'Collares · Aretes · Pulseras · Anillos · Dijes · Sets'],
    ['Bisutería', 'Collares · Aretes · Pulseras · Anillos · Sets'],
    ['Regalos', 'Peluches · Tazas · Empaques · Detalles especiales'],
    ['Accesorios', '—'],
    ['Kits y conjuntos', '—'],
    ['Ofertas', '—'],
], [4.5 * cm, CW - 4.5 * cm], bold_first=True))
s.append(P('"Colecciones" se agregará al menú cuando exista su página. Si en WordPress › Apariencia › Menús se asigna un menú propio, ese reemplaza al generado.', 'small'))
s.append(P('Pie de página (en funcionamiento)', 'h2'))
s.append(table([
    ['Columna', 'Enlaces'],
    ['Atención al cliente', 'Contacto · WhatsApp · contacto@navit.com.mx (Preguntas frecuentes y Envíos aparecen al publicarse)'],
    ['NAVIT', 'Nuestra marca · Catálogo · Nuevos ingresos · Guía de materiales y cuidado'],
    ['Legal', 'Aviso de privacidad · Términos y condiciones (aparecen al publicarse)'],
    ['Redes', 'Facebook · Instagram @navit_jewelry'],
], [4.5 * cm, CW - 4.5 * cm], bold_first=True))
s.append(P('Filtros de la tienda (por implementar en Fase 3)', 'h2'))
s.append(table([
    ['Prioridad', 'Filtro', 'Aplicación'],
    ['Alta', 'Precio', 'Toda la tienda'],
    ['Alta', 'Material', 'Joyería y bisutería'],
    ['Alta', 'Público', 'Toda la tienda'],
    ['Alta', 'Disponibilidad', 'Toda la tienda'],
    ['Alta', 'Acabado', 'Joyería'],
    ['Media', 'Color', 'Joyería y accesorios'],
    ['Media', 'Estilo', 'Joyería y bisutería'],
    ['Media', 'Ocasión', 'Regalos y joyería'],
    ['Media', 'Tipo de piedra', 'Productos aplicables'],
    ['Media', 'Talla y medidas', 'Productos aplicables'],
], [2.6 * cm, 4.2 * cm, CW - 6.8 * cm]))
s.append(P('Se muestran cinco filtros al inicio y el resto en un desplegable, para no saturar la pantalla del celular.', 'small'))

# 5. Colecciones
col = [P('5. Colecciones comerciales', 'h1'), P('Sirven para escaparates y campañas. No cambian la categoría principal del producto. Mecanismo pendiente de definir (etiquetas de producto o taxonomía propia).', 'small'), table([
    ['Colección', 'Agrupa'],
    ['Nuevos ingresos', 'Productos recientes'], ['Más vendidos', 'Productos con mayor venta'], ['Favoritos NAVIT', 'Selección de la marca'],
    ['Elegancia clásica', 'Diseños clásicos'], ['Minimalista', 'Diseños discretos'], ['Para ella', 'Productos para mujer'],
    ['Para él', 'Productos para hombre'], ['Detalles para pareja', 'Regalos y joyería'], ['Regalos especiales', 'Kits, peluches y joyería'],
    ['Últimas piezas', 'Inventario próximo a agotarse'], ['Temporada especial', 'Productos de campaña'],
], [5 * cm, CW - 5 * cm], bold_first=True)]
s.append(KeepTogether(col))

# 6. Ficha y SKU
s.append(PageBreak())
s.append(P('6. Ficha maestra de producto y SKU', 'h1'))
s.append(table([
    ['Campo', 'Regla'],
    ['SKU', 'Obligatorio, único y permanente'], ['Nombre', 'Nombre comercial'], ['Marca', 'NAVIT'],
    ['Categoría', 'Categoría y subcategoría (sin "Sin categoría")'], ['Descripción corta', 'Presentación comercial'],
    ['Descripción larga', 'Características verificadas'], ['Precio', 'Precio de venta en MXN, IVA incluido'],
    ['Precio promocional', 'Cuando corresponda'], ['Costo', 'Costo de adquisición, privado (campo Costo de Navit Admin)'],
    ['Existencia', 'Unidades disponibles, con control de inventario activado'], ['Imagen principal', 'Cuadrada, fondo consistente, optimizada para celular'],
    ['Estado', 'Publicado, borrador o agotado'],
], [4.5 * cm, CW - 4.5 * cm], bold_first=True))
s.append(P('Convención de SKU', 'h2'))
s.append(P('<b>NAV-[FAMILIA]-[TIPO]-[MATERIAL]-[CONSECUTIVO]</b>. El consecutivo nunca se reutiliza, aunque el producto se descontinúe.'))
s.append(table([
    ['SKU de ejemplo', 'Producto'],
    ['NAV-JOY-COL-AG925-0001', 'Collar de plata 925'], ['NAV-JOY-ARE-ACIN-0001', 'Aretes de acero inoxidable'],
    ['NAV-JOY-PUL-AG925-0002', 'Pulsera de plata 925'], ['NAV-BIS-ANI-BIS-0001', 'Anillo de bisutería'],
    ['NAV-REG-PEL-GEN-0001', 'Peluche'], ['NAV-REG-TAZ-GEN-0001', 'Taza'], ['NAV-REG-CAJ-GEN-0001', 'Caja de regalo'],
], [6 * cm, CW - 6 * cm]))
s.append(Spacer(1, 6))
s.append(table([
    ['Abreviatura', 'Significado', 'Abreviatura', 'Significado'],
    ['JOY', 'Joyería', 'COL', 'Collar'], ['BIS', 'Bisutería', 'ARE', 'Aretes'], ['REG', 'Regalos', 'PUL', 'Pulsera'],
    ['ACC', 'Accesorios', 'ANI', 'Anillo'], ['AG925', 'Plata 925', 'PEL', 'Peluche'], ['ACIN', 'Acero inoxidable', 'TAZ', 'Taza'],
    ['GEN', 'General', 'CAJ', 'Caja'],
], [2.6 * cm, CW / 2 - 2.6 * cm, 2.6 * cm, CW / 2 - 2.6 * cm]))

# 7. Meta
s.append(PageBreak())
s.append(P('7. Integración con Facebook e Instagram', 'h1'))
s.append(P('Estado de la conexión', 'h2'))
s.append(table([
    ['Elemento', 'Estado'],
    ['Meta for WooCommerce', 'Instalado y activo (versión 3.7.9)'],
    ['Catálogo de Meta', 'Conectado · ID 1519886525131782'],
    ['Píxel de Meta', 'Conectado · ID 1036767942083463'],
    ['Página de Facebook', 'Pendiente de vincular al catálogo'],
    ['Instagram @navit_jewelry', 'Pendiente: cuenta profesional vinculada a la página'],
    ['Publicar en redes (Navit Admin)', 'Instalado; falta el token de página de Meta'],
    ['Tienda', 'En modo "Próximamente"; abrirla antes de sincronizar'],
], [5.5 * cm, CW - 5.5 * cm], bold_first=True))
s.append(P('Correspondencia de categorías', 'h2'))
s.append(table([
    ['WooCommerce', 'Facebook / Instagram (referencia)'],
    ['Joyería', 'Jewelry'], ['Collares', 'Necklaces'], ['Aretes', 'Earrings'], ['Pulseras', 'Bracelets'], ['Anillos', 'Rings'],
    ['Bisutería', 'Fashion jewelry'], ['Regalos', 'Gifts'], ['Peluches', 'Toys / Plush toys'], ['Tazas', 'Drinkware'],
    ['Cajas y empaques', 'Gift packaging'], ['Accesorios', 'Accessories'],
], [6 * cm, CW - 6 * cm], bold_first=True))
s.append(P('La categoría interna de WooCommerce no es la categoría normalizada de Meta. Al configurar la sincronización se asigna a cada categoría la categoría de Google más específica disponible.', 'small'))
s.append(P('Conjuntos de productos en Commerce Manager', 'h2'))
s.append(P('NAVIT – Plata 925 · NAVIT – Acero inoxidable · NAVIT – Acabados de rodio · NAVIT – Bisutería · NAVIT – Collares · NAVIT – Aretes · NAVIT – Pulseras · NAVIT – Anillos · NAVIT – Regalos · NAVIT – Peluches y tazas · NAVIT – Nuevos ingresos · NAVIT – Ofertas.'))
s.append(KeepTogether([P('Reglas de sincronización', 'h2')] + bullets(['Un SKU por producto y un identificador consistente entre WooCommerce y Meta.',
              'Precio en pesos mexicanos, imágenes válidas, URL individual y disponibilidad real.',
              'No se mantiene un catálogo manual paralelo en Meta.',
              'Las funciones de tienda y etiquetado dependen de la elegibilidad de la cuenta y las condiciones vigentes de Meta.'])))

# 8. Gobierno
s.append(P('8. Reglas de gobierno del catálogo', 'h1'))
s.append(table([
    ['Regla', 'Decisión NAVIT'],
    ['SKU', 'Obligatorio y único'], ['Categoría', 'Obligatoria'], ['Subcategoría', 'Obligatoria cuando corresponda'],
    ['Material base', 'Obligatorio en joyería'], ['Acabado', 'Obligatorio cuando corresponda'], ['Precio', 'Obligatorio'],
    ['Fotografía principal', 'Obligatoria'], ['Existencias', 'Controladas en WooCommerce'], ['Descripción', 'Obligatoria'],
    ['Estado del producto', 'Obligatorio'], ['Publicación en redes', 'Según estrategia comercial'],
], [5 * cm, CW - 5 * cm], bold_first=True))
s.append(Spacer(1, 6))
s += bullets(['No crear categorías por color, material o acabado.', 'No duplicar productos para Facebook o Instagram.',
              'No cambiar el SKU de un producto existente.', 'No publicar productos sin precio o sin información básica.',
              'No declarar plata 925, acero quirúrgico o baños metálicos sin respaldo del proveedor.',
              'Los productos agotados conservan su registro.', 'Las colecciones no modifican la clasificación original.'])

plan = [P('9. Plan de implementación', 'h1'), table([
    ['Fase', 'Contenido', 'Estado'],
    ['1. Estructura', 'Categorías, subcategorías, atributos y slugs', 'Completada'],
    ['2. Comercial', 'Ficha maestra, SKU, precios en MXN, inventario, productos simples y variables', 'En curso'],
    ['3. Diseño de tienda', 'Menú, páginas de categoría, filtros, fichas de producto', 'Menú y portada listos; faltan filtros'],
    ['4. Integración Meta', 'Meta for WooCommerce, Facebook, Instagram, sincronización', 'En proceso'],
    ['5. Pruebas', 'Búsqueda, filtros, precios, carrito, compra, móvil, Meta', 'Pendiente'],
    ['6. Inteligencia', 'Nuevos ingresos automáticos, más vendidos, rentabilidad, IA', 'Pendiente'],
], [3.6 * cm, CW - 8.2 * cm, 4.6 * cm], bold_first=True), Spacer(1, 6), P('Pendientes inmediatos', 'h2')] + bullets(['Vincular la página de Facebook y @navit_jewelry al catálogo de Meta.',
              'Abrir la tienda (quitar el modo "Próximamente") antes de sincronizar productos.',
              'Publicar el Aviso de privacidad y los Términos y condiciones (obligatorios para vender en México).',
              'Definir el mecanismo de colecciones.',
              'Capturar SKU y quitar "Sin categoría" en el primer producto (Esfera de galleta navideña).'])
s.append(KeepTogether(plan))

doc.build(s)
print('ok')
