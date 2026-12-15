# Frucomedia Catálogo Moderno

Plugin de WordPress/WooCommerce hecho por Frucomedia con mejoras del catálogo (tienda, categorías y listados de productos).

Requisitos: WordPress 6.0+, WooCommerce 7.0+, PHP 7.4+.

## Colores en el listado
Opción en **WooCommerce → Catálogo moderno** (desactivada por defecto). Debajo de cada producto variable de la tienda, las categorías, las búsquedas y los widgets «Productos» y «Archivo de productos» de Elementor salen los colores disponibles como cuadritos:
- Usa la imagen o el color de cada término del atributo (metas `product_attribute_image` y `product_attribute_color`, las mismas que Variation Swatches). Si no tiene, muestra el nombre.
- Cada color enlaza a la ficha con ese color ya elegido (`?attribute_pa_color=…`).
- En ordenador, al pasar el ratón por un color se ve la foto de esa variación. En móvil, el primer toque en un color cambia la foto y el segundo abre la ficha con ese color.
- Opciones: atributo (por defecto «Color»), solo colores con stock y máximo visible (+N para el resto).
- Solo variaciones publicadas y con precio, como en la ficha. Las variaciones «cualquier color» se ignoran.
- Plantillas Loop de Elementor: shortcode `[fcat_colores]` (o `[fcat_colores id="123"]`).
- Aspecto con variables CSS: `--fcat-sw-size` (16px), `--fcat-sw-radius` (2px), `--fcat-sw-align` (flex-start).
- Caché por producto que se borra sola al guardar el producto, sus variaciones o el stock, y al cambiar los términos del atributo o los ajustes.

No funciona con los bloques de WooCommerce «Product Collection» / «All Products» (no usan el listado clásico) ni con atributos propios de un solo producto (no globales).

## Diseño del listado
Opción en **WooCommerce → Catálogo moderno → Diseño de la tienda y las categorías**:
- **Vista previa: solo gestores de la tienda**: lo ven quienes pueden gestionar WooCommerce; los clientes siguen viendo la tienda de siempre. Para revisarlo antes de activarlo.
- **Activado para todos**.

Qué cambia en la tienda, las categorías, las etiquetas y las búsquedas:
- Rejilla a ancho completo con fotos verticales 4:5 (4/3/2 columnas) y sin la columna lateral del tema.
- Barra fija con **Filtrar**, las categorías principales y **Ordenar (N)**. Se coloca debajo de la cabecera fija del tema.
- Segunda foto de la galería al pasar el ratón (solo en ordenador).
- Panel de filtros: color, talla, los atributos que marques, etiquetas de producto (con el título que pongas, p. ej. "Colección") y "En oferta". Usa los parámetros nativos de WooCommerce (`?filter_color=negro,azul-marino&query_type_color=or`), así que respeta el stock y la opción "Ocultar productos agotados". Solo salen los valores que hay en la categoría actual.
- Pensado para el listado clásico de WooCommerce (probado con Bridge). Si el tema no usa `woocommerce_before_shop_loop` o `$product->get_image()` en el listado, la barra o las fotos no aparecerán.

### Fotos verticales con fondo de color
Con la opción activada, de cada foto con fondo blanco se hace en segundo plano (Action Scheduler) una copia WebP sin el blanco, con las sombras semitransparentes, en `wp-content/uploads/fcat-fotos/`. En el listado se ve entera y centrada sobre uno de los 4 colores de fondo:
- Automático: se alternan los 3 primeros colores sin repetir al lado ni encima (con 4, 3 y 2 columnas; lo hace el CSS según la posición). Las prendas claras (camisetas blancas) van siempre sobre el 4º (blanco).
- Las fotos con fondo propio (modelos, ambiente) se muestran a sangre, tal cual.
- En cada producto (pestaña General) se puede elegir uno de los 4 colores o "Foto a sangre, sin fondo".
- Si se cambia el archivo de una foto, su copia se rehace sola (regenerar miniaturas no la toca). El botón "Preparar todas las fotos ahora" de los ajustes las encarga todas de una vez.
- Mientras una copia no está hecha, se ve la foto normal a sangre.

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

## Ficha de producto
Opción "El nombre del producto como único título": con el tema Bridge quita de las fichas la franja de título de la tienda (otro H1, "Tienda") y pone las migas de pan de WooCommerce encima del producto.

## SEO y feeds de producto

En WooCommerce → Catálogo moderno → SEO y feeds de producto:

- **Marca**: se añade a los datos estructurados del producto (si WooCommerce no tiene ya una marca asignada) y al feed de Google for WooCommerce (si el producto no tiene marca propia). Vacío = el nombre del sitio.
- **Migas de pan**: con Yoast SEO activo, se quitan las de WooCommerce de los datos estructurados para que solo quede un BreadcrumbList (las migas visibles no cambian).
- **Open Graph**: en las fichas, `og:type` pasa a `product` y se añaden `product:price:amount`, `product:price:currency`, `product:availability`, `product:condition` y `product:brand` (necesita Yoast SEO).
- **Merchant Center**: los productos en reserva necesitan una fecha de disponibilidad. Si el producto no la tiene puesta a mano en la pestaña de Google, se envía hoy + los días del ajuste. Los productos sin GTIN ni MPN se envían como "sin identificador".

Para que Merchant Center reciba los cambios, el producto tiene que volver a sincronizarse (al guardarlo o en la siguiente sincronización de Google for WooCommerce).

## Mega menú

1. En WooCommerce → Catálogo moderno → Mega menú, elige "Vista previa: solo gestores de la tienda" para probarlo, o "Activado para todos".
2. En Apariencia → Menús, abre el elemento principal (por ejemplo "Colección") y marca "Abrir como mega menú".
3. En cada subelemento:
   - **Foto**: se elige de la biblioteca de medios. "Prenda con fondo blanco" la muestra entera sobre el color de fondo (los mismos tonos de las fotos de la tienda); "Foto a sangre" la recorta para llenar la caja 4:5.
   - **Mostrar como**: automático (foto si tiene, si no texto), enlace de texto o botón destacado.
   - **Segundo texto del botón**: opcional, por ejemplo "Ver rebajas".

En ordenador, el panel sustituye al desplegable del tema. En el móvil, por defecto se mantiene el menú del tema. Con la casilla "También en el menú móvil", las fotos van en una fila que se desliza en horizontal y el botón destacado va al final.
