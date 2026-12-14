# Frucomedia Catálogo Moderno

Plugin de WordPress/WooCommerce hecho por Frucomedia con mejoras del catálogo (tienda, categorías y listados de productos).

Requisitos: WordPress 6.0+, WooCommerce 7.0+, PHP 7.4+.

## Colores en el listado
Opción en **WooCommerce → Catálogo moderno** (desactivada por defecto). Debajo de cada producto variable de la tienda, las categorías, las búsquedas y los widgets «Productos» y «Archivo de productos» de Elementor salen los colores disponibles como cuadritos:
- Usa la imagen o el color de cada término del atributo (metas `product_attribute_image` y `product_attribute_color`, las mismas que Variation Swatches). Si no tiene, muestra el nombre.
- Cada color enlaza a la ficha con ese color ya elegido (`?attribute_pa_color=…`).
- En ordenador, al pasar el ratón por un color se ve la foto de esa variación. En móvil el toque va directo a la ficha.
- Opciones: atributo (por defecto «Color»), solo colores con stock y máximo visible (+N para el resto).
- Solo variaciones publicadas y con precio, como en la ficha. Las variaciones «cualquier color» se ignoran.
- Plantillas Loop de Elementor: shortcode `[fcat_colores]` (o `[fcat_colores id="123"]`).
- Aspecto con variables CSS: `--fcat-sw-size` (16px), `--fcat-sw-radius` (2px), `--fcat-sw-align` (flex-start).
- Caché por producto que se borra sola al guardar el producto, sus variaciones o el stock, y al cambiar los términos del atributo o los ajustes.

No funciona con los bloques de WooCommerce «Product Collection» / «All Products» (no usan el listado clásico) ni con atributos propios de un solo producto (no globales).

## Instalar en una web nueva
1. Descarga `frucomedia-catalogo-moderno.zip` de la última versión en **Releases**.
2. WordPress → Plugins → Añadir nuevo → Subir plugin → activar.
3. Ajustes en **WooCommerce → Catálogo moderno**. Vacía la caché.

## Actualizaciones
Las webs consultan este repositorio cada 6 horas. Cuando hay una versión nueva aparece «Hay una nueva versión» en Plugins y se actualiza con el botón de siempre. Si el repositorio fuera privado: `define( 'FCAT_GITHUB_TOKEN', 'github_pat_…' );` en `wp-config.php`.

## Publicar una versión
1. Cambia la versión en `frucomedia-catalogo-moderno.php` (cabecera `Version` y `FCAT_VERSION`) y añade los cambios en `CHANGELOG.md`.
2. GitHub → **Releases → Draft a new release** → tag `vX.Y.Z` → **Publish release**. GitHub Actions comprueba versión y sintaxis, genera el ZIP y lo adjunta.

## Idiomas
Textos en inglés en el código, con traducciones de español (`es_ES`, vale para cualquier `es_*`) y catalán (`ca`) en `languages/`.
