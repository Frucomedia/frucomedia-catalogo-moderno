# Cambios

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
