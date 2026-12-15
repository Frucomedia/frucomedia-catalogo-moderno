/* Frucomedia Catálogo Moderno · Colores en el listado: cambia la foto del producto al pasar por un color (ratón) o al tocarlo (móvil). */
(function () {
	'use strict';

	// Con ratón la foto cambia al pasar por el color. En pantallas táctiles, el primer toque cambia la foto
	// y el segundo toque en el mismo color abre la ficha con ese color.
	var canHover = !!(window.matchMedia && window.matchMedia('(hover: hover)').matches);

	var CARD = 'li.product, .e-loop-item, .product';
	// Por orden de preferencia: la imagen principal de la tarjeta, nunca un icono o una etiqueta.
	var IMGS = ['img.attachment-woocommerce_thumbnail', 'img.wp-post-image', '.woocommerce-LoopProduct-link img', '.elementor-widget-image img', 'img'];

	function cardImage(el) {
		var card = el.closest(CARD);
		if (!card) { return null; }
		for (var i = 0; i < IMGS.length; i++) {
			var img = card.querySelector(IMGS[i]);
			if (img) { return img; }
		}
		return null;
	}

	// Imagen aún sin cargar por un lazy-load (a3 Lazy Load, WP Rocket…): no se toca.
	function isPending(img) {
		return img.classList.contains('lazy-hidden') || img.classList.contains('lazyload') ||
			((img.hasAttribute('data-src') || img.hasAttribute('data-lazy-src')) && !img.complete);
	}

	function sources(img) {
		var pic = img.parentNode && img.parentNode.tagName === 'PICTURE' ? img.parentNode : null;
		return pic ? pic.querySelectorAll('source') : [];
	}

	function save(img) {
		if (img.hasAttribute('data-fcat-src')) { return; }
		img.setAttribute('data-fcat-src', img.getAttribute('src') || '');
		img.setAttribute('data-fcat-srcset', img.getAttribute('srcset') || '');
		img.setAttribute('data-fcat-sizes', img.getAttribute('sizes') || '');
		img.setAttribute('data-fcat-tile', img.classList.contains('fcat-tile') ? '1' : '');
		img.setAttribute('data-fcat-bg', img.style.backgroundColor || '');
		var s = sources(img);
		for (var i = 0; i < s.length; i++) { s[i].setAttribute('data-fcat-srcset', s[i].getAttribute('srcset') || ''); }
	}

	function setAttr(el, name, val) {
		if (val) { el.setAttribute(name, val); } else { el.removeAttribute(name); }
	}

	function setActive(box, sw) {
		var group = box.querySelectorAll('.fcat-swatch');
		for (var i = 0; i < group.length; i++) { group[i].classList.toggle('is-active', group[i] === sw); }
	}

	function restore(box) {
		var img = cardImage(box);
		setActive(box, null);
		if (!img || !img.hasAttribute('data-fcat-src')) { return; }
		var s = sources(img);
		for (var i = 0; i < s.length; i++) { setAttr(s[i], 'srcset', s[i].getAttribute('data-fcat-srcset')); }
		setAttr(img, 'srcset', img.getAttribute('data-fcat-srcset'));
		setAttr(img, 'sizes', img.getAttribute('data-fcat-sizes'));
		img.setAttribute('src', img.getAttribute('data-fcat-src'));
		img.classList.toggle('fcat-tile', img.getAttribute('data-fcat-tile') === '1');
		img.style.backgroundColor = img.getAttribute('data-fcat-bg') || '';
	}

	function swap(sw) {
		var box = sw.closest('.fcat-swatches');
		var src = sw.getAttribute('data-img');
		var img = cardImage(sw);
		if (!img || isPending(img)) { return; }
		if (!src) { restore(box); setActive(box, sw); return; }
		save(img);
		// Con <picture> (WebP) mandan los <source>: se vacían mientras se ve el color.
		var s = sources(img);
		for (var i = 0; i < s.length; i++) { s[i].removeAttribute('srcset'); }
		setAttr(img, 'srcset', sw.getAttribute('data-srcset'));
		setAttr(img, 'sizes', sw.getAttribute('data-sizes') || img.getAttribute('data-fcat-sizes'));
		img.setAttribute('src', src);
		// Diseño nuevo: foto sin fondo blanco (entera, sobre el color) o foto normal (a sangre).
		img.classList.toggle('fcat-tile', sw.getAttribute('data-tile') === '1');
		img.style.backgroundColor = sw.getAttribute('data-bg') || img.getAttribute('data-fcat-bg') || '';
		setActive(box, sw);
	}

	// Móvil: los enlaces de la tarjeta a la ficha pasan a llevar el color elegido (tocar la foto o el nombre lo abre en ese color).
	function relink(sw) {
		var card = sw.closest(CARD);
		var href = sw.getAttribute('href');
		if (!card || !href) { return; }
		var base = href.split('?')[0];
		var links = card.querySelectorAll('a[href]');
		for (var i = 0; i < links.length; i++) {
			var a = links[i];
			if (a.classList.contains('fcat-swatch') || a.closest('.fcat-qa')) { continue; }
			var orig = a.getAttribute('data-fcat-href') || a.getAttribute('href');
			if (orig.split('?')[0].split('#')[0] !== base) { continue; }
			if (!a.hasAttribute('data-fcat-href')) { a.setAttribute('data-fcat-href', orig); }
			a.setAttribute('href', href);
		}
	}

	if (!canHover) {
		document.addEventListener('click', function (e) {
			var sw = e.target.closest && e.target.closest('.fcat-swatch');
			// Sin foto propia (o ya activo): el toque abre la ficha directamente.
			if (!sw || sw.classList.contains('is-active') || !sw.getAttribute('data-img')) { return; }
			var img = cardImage(sw);
			if (!img || isPending(img)) { return; }
			e.preventDefault();
			swap(sw);
			relink(sw);
		});
		return;
	}

	document.addEventListener('mouseover', function (e) {
		var sw = e.target.closest && e.target.closest('.fcat-swatch');
		if (sw) { swap(sw); }
	});
	// La foto del color se mantiene mientras el ratón siga en la tarjeta (para poder elegir talla con «Añadir rápido»)
	// y vuelve a la original al salir de ella.
	document.addEventListener('mouseout', function (e) {
		if (!e.target.closest) { return; }
		var card = e.target.closest(CARD);
		if (!card || (e.relatedTarget && card.contains(e.relatedTarget))) { return; }
		var boxes = card.querySelectorAll('.fcat-swatches');
		for (var i = 0; i < boxes.length; i++) { restore(boxes[i]); }
	});
}());
