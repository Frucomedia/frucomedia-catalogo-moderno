# Cambios

## 1.4.4
- Mega menú editorial: las fotos tienen el mismo tamaño que en un panel de cinco fotos (los paneles quedan igual de altos) y los enlaces usan la misma letra que los enlaces de texto del resto de paneles.

## 1.4.3
- Mega menú en formato editorial cuando un elemento tiene de 1 a 3 fotos (por ejemplo El Proyecto): los subelementos en grande a la izquierda y las fotos, todas del mismo tamaño (4:5), a la derecha.
- Las fotos pueden llevar un segundo texto debajo (el campo "Segundo texto" del elemento del menú).

## 1.4.2
- Mega menú: en el móvil ya no cambia el menú del tema (vuelve a ser la lista de texto de siempre). Se puede activar con la casilla "También en el menú móvil".

## 1.4.1
- Mega menú: el panel se abría dentro de la cabecera en lugar de flotar debajo cuando la página carga los estilos del editor de bloques (su regla [role=region] le cambiaba la posición). El panel ya no usa ese rol y su regla tiene más peso.

## 1.4.0
- **SEO y feeds de producto** (opción nueva, WooCommerce → Catálogo moderno):
  - Marca del producto en los datos estructurados y en Google Merchant Center (el nombre del sitio, o la que se escriba en el ajuste).
  - Con Yoast SEO activo se quitan las migas de pan en datos estructurados de WooCommerce, que duplicaban las de Yoast.
  - Descripción del producto en los datos estructurados sin saltos de línea sueltos, y estado "nuevo" en la oferta.
  - Open Graph de producto para Facebook e Instagram: og:type product, precio, moneda, disponibilidad, estado y marca.
  - Google Merchant Center: fecha de disponibilidad para los productos en reserva (hoy + los días de fabricación del ajuste, 15 por defecto), que Google exige, y "sin identificador" para las prendas sin GTIN ni MPN.
- **Mega menú** (opción nueva, con vista previa solo para gestores): un elemento principal del menú se abre como un panel a todo el ancho con fotos de las categorías, enlaces de texto y un botón destacado. Se configura en Apariencia → Menús (casilla "Abrir como mega menú", y foto, tipo y texto del botón en cada subelemento). En el menú móvil, las fotos se deslizan en horizontal y el botón destacado va al final. El menú del tema se mantiene en el HTML, así que los buscadores siguen leyendo los mismos enlaces.
- La versión guardada del plugin se carga con las opciones de WordPress (una consulta menos en cada página).

## 1.3.3
- Añadir rápido también en productos que solo varían por talla (sin color), como los calcetines: el + muestra las tallas y añade la elegida al carrito.
- Al actualizar el plugin se rehace la caché de colores y tallas, para que los cambios se vean sin tener que guardar los ajustes.

## 1.3.2
- Ficha de producto: la franja de título de Bridge se quita del HTML de la ficha (Bridge no hacía caso del ajuste por página en las fichas), así que solo queda el H1 del nombre del producto.

## 1.3.1
- Misma versión que la 1.3.0 (ficha de producto), con el número de versión corregido: la 1.3.0 se publicó con 1.2.5 en el código y no generó el ZIP.

## 1.3.0
- **Ficha de producto** (opción nueva): el nombre del producto es el único H1 de la página. Con el tema Bridge se quita la franja de título de la tienda ("Tienda", otro H1) en las fichas y las migas de pan pasan encima del producto.

## 1.2.5
- Diseño del listado compatible con el marcado estándar de WooCommerce (Elementor Pro, Hello, Storefront): líneas finas entre productos y márgenes interiores del nombre y el precio, como con el tema de Pataliebres.
- Panel de filtros: el fondo oscuro semitransparente ya no lo tapan los estilos globales de botón de Elementor o del tema.

## 1.2.4
- Móvil: «Añadir rápido» (+) muestra y añade de verdad las tallas del color elegido. En la 1.2.2 el navegador simulaba «salir de la tarjeta» tras el toque y volvía al color por defecto, así que se añadía al carrito el color equivocado.

## 1.2.3
- Móvil: después de tocar un color, tocar la foto o el nombre del producto abre la ficha con ese color (antes abría el color por defecto).

## 1.2.2
- Móvil: al tocar un color en la tienda o en una categoría cambia la foto del producto a ese color. Un segundo toque en el mismo color abre la ficha con ese color elegido.
- Añadir rápido (+) muestra siempre las tallas del color elegido en la tarjeta, también en móvil: color y talla añaden esa variación al carrito sin salir del listado.
- Si una visita llega justo mientras WordPress actualiza el plugin (con la carpeta a medio copiar), el plugin se salta esa petición en lugar de dar un error fatal.

## 1.2.1
- La barra de Filtrar, categorías y Ordenar se coloca bien debajo de la cabecera fija del tema cuando esta entra o sale con animación (antes podía quedar tapada por la cabecera hasta volver a hacer scroll).
- Móvil: el menú Ordenar ocupa todo el ancho.

## 1.2.0
- **Diseño del listado** (WooCommerce → Catálogo moderno → Diseño de la tienda y las categorías). Opciones: desactivado, vista previa solo para gestores de la tienda o activado para todos. En la tienda, las categorías, las etiquetas y las búsquedas:
  - Rejilla a ancho completo (4 columnas en ordenador, 3 en tableta, 2 en móvil) con fotos verticales 4:5 y líneas finas entre productos. Se oculta la columna lateral del tema.
  - Barra fija con Filtrar, las categorías principales (en móvil se deslizan, con flecha) y "Ordenar (N)" con las opciones de orden de WooCommerce.
  - Tarjeta nueva: nombre y precio en la misma línea y los colores debajo. Al pasar el ratón sale la segunda foto de la galería.
  - Altura del título de la página opcional (por defecto, la del tema).
- **Filtros propios**: panel lateral en ordenador y desde abajo en móvil, con color (muestras de Variation Swatches), talla, otros atributos a elegir, etiquetas (colección) y "En oferta". Usan los filtros nativos de WooCommerce (`filter_color=a,b`), así que respetan el stock y "Ocultar productos agotados". Solo se ofrecen los valores que existen en la categoría que se está viendo. Filtros activos con botón para quitarlos.
- **Fotos verticales con fondo de color**: de cada foto con fondo blanco se hace una copia WebP sin el fondo (las sombras se mantienen) en `uploads/fcat-fotos/`, en segundo plano. Se muestra entera y centrada sobre un color que se va alternando (4 colores editables). Las fotos con fondo propio van a sangre y las prendas claras siempre sobre blanco. En cada producto se puede fijar el color o "Foto a sangre". Los originales no se tocan. La foto de cada color al pasar por los cuadritos también usa la copia.
- Al desinstalar se borran también las copias de las fotos y sus datos.

## 1.1.2
- Añadir rápido: tallas en una sola línea, como texto (sin cajas), repartidas a lo ancho; subrayado al pasar el ratón y tachadas si están agotadas. Tamaños de letra protegidos frente a los estilos del tema.

## 1.1.1
- Añadir rápido: el evento `added_to_cart` lleva el ID del producto, así Google Analytics for WooCommerce registra el `add_to_cart` (antes lo descartaba).
- Título del panel en español y catalán: «Elige tu talla» / «Tria la teva talla».

## 1.1.0
- **Añadir rápido** (tipo Shopify / Nude Project): en productos variables con color y talla, al pasar el ratón por la tarjeta salen las tallas encima de la foto y se añade al carrito con un clic (en móvil, con un botón «+»). Toma el color del cuadrito por el que se pasa; las tallas agotadas salen tachadas. Abre el carrito lateral de Frucomedia Carrito Moderno si está activo y respeta «Redirigir al carrito tras añadir».
- Opción para **ocultar «Seleccionar opciones»** de los productos variables en el listado.
- Opción para **centrar los colores**.
- La foto del color se mantiene mientras el ratón sigue en la tarjeta.
- Correcciones de la revisión: sin cambiar de color si el elegido no tiene tallas, sin enlace «Ver carrito» entre las tallas, la caché se borra también al cambiar las tallas, solo productos con exactamente color + talla, estilos del botón «+» a salvo de los del tema, y la desinstalación borra todas las cachés.

## 1.0.0
- Primera versión: **colores en el listado** (tienda, categorías, búsquedas y widgets de productos de Elementor), con foto del color al pasar el ratón, enlace a la ficha con el color elegido, opción de solo colores con stock, máximo visible y shortcode `[fcat_colores]` para plantillas Loop.
- Viene del módulo que se preparó para Frucomedia Carrito Moderno 1.7.0 (no publicado), con las correcciones de la revisión: sin enlaces anidados en la tarjeta, caché que se invalida al borrar variaciones y al cambiar términos, solo variaciones visibles, imagen propia de cada variación, compatibilidad con lazy-load y `<picture>`, zona táctil de 24 px.
