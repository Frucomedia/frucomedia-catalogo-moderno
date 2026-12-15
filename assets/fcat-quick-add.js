/* Frucomedia Catálogo Moderno · Añadir rápido: tallas sobre la foto y añadir al carrito sin entrar en la ficha. */
(function () {
	'use strict';

	var cfg = window.fcatQuickAdd || {};
	var CARD = 'li.product, .e-loop-item';
	var IMGS = ['img.attachment-woocommerce_thumbnail', 'img.wp-post-image', '.woocommerce-LoopProduct-link img', '.elementor-widget-image img', 'img'];

	function cardOf(el) { return el.closest(CARD); }

	function cardImage(card) {
		for (var i = 0; i < IMGS.length; i++) {
			var img = card.querySelector(IMGS[i]);
			if (img && !img.closest('.fcat-qa')) { return img; }
		}
		return null;
	}

	function parse(qa) {
		if (!qa._map) {
			try { qa._map = JSON.parse(qa.getAttribute('data-map') || '{}'); } catch (e) { qa._map = {}; }
			try { qa._names = JSON.parse(qa.getAttribute('data-names') || '{}'); } catch (e) { qa._names = {}; }
			qa._default = qa.getAttribute('data-color') || '';
		}
		return qa._map;
	}

	// Coloca el bloque justo encima del borde inferior de la foto (ocupa su ancho).
	function place(qa) {
		var card = cardOf(qa);
		var img = card && cardImage(card);
		if (!img) { return; }
		var c = card.getBoundingClientRect();
		var r = img.getBoundingClientRect();
		if (!r.height) { return; }
		qa.style.left = (r.left - c.left) + 'px';
		qa.style.width = r.width + 'px';
		qa.style.top = (r.bottom - c.top) + 'px';
		qa.classList.add('is-ready');
	}

	function render(qa, color) {
		var map = parse(qa);
		if (qa._color === color && qa._rendered) { return; }
		qa._color = color;
		qa._rendered = true;
		var box = qa.querySelector('.fcat-qa__sizes');
		box.textContent = '';
		// Color sin tallas que se puedan añadir desde aquí: no se ofrece nada (nunca se cambia a otro color).
		qa.classList.toggle('is-empty', !map[color]);
		var label = qa.querySelector('.fcat-qa__color');
		if (label) { label.textContent = (qa._names && qa._names[color]) || ''; }
		(map[color] || []).forEach(function (s) {
			var b = document.createElement('button');
			b.type = 'button';
			b.className = 'fcat-qa__size';
			b.textContent = s[0];
			b.setAttribute('data-id', s[1]);
			if (!s[2]) {
				b.disabled = true;
				b.setAttribute('aria-label', s[0] + ' · ' + (cfg.soldOut || ''));
			}
			box.appendChild(b);
		});
	}

	function setup(card) {
		var qa = card.querySelector('.fcat-qa');
		if (!qa) { return null; }
		parse(qa);
		render(qa, qa._color || qa._default);
		place(qa);
		return qa;
	}

	function msg(qa, text) {
		var m = qa.querySelector('.fcat-qa__msg');
		if (m) { m.textContent = text || ''; }
	}

	function add(btn) {
		var qa = btn.closest('.fcat-qa');
		var id = btn.getAttribute('data-id');
		if (!id || btn.disabled || btn.classList.contains('is-loading')) { return; }
		btn.classList.add('is-loading');
		btn.setAttribute('aria-busy', 'true');
		var body = new URLSearchParams();
		body.append('product_id', id);
		body.append('quantity', '1');
		fetch(cfg.ajaxUrl || '/?wc-ajax=add_to_cart', {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
			body: body.toString()
		}).then(function (r) { return r.json(); }).then(function (data) {
			btn.classList.remove('is-loading');
			btn.removeAttribute('aria-busy');
			if (!data || data.error) {
				msg(qa, cfg.error || '');
				var url = (data && data.product_url) || qa.getAttribute('data-url');
				if (url) { setTimeout(function () { window.location.href = url; }, 900); }
				return;
			}
			var $ = window.jQuery;
			if ($) {
				if (data.fragments) {
					$.each(data.fragments, function (key, value) { $(key).replaceWith(value); });
				}
				// Botón suelto (fuera de la página): así WooCommerce no añade su enlace «Ver carrito» entre las tallas.
				// Lleva el ID del producto para que Google Analytics for WooCommerce registre el add_to_cart.
				var ghost = $(document.createElement('a')).attr({ 'data-product_id': qa.getAttribute('data-product') || '', 'data-quantity': '1' });
				$(document.body).trigger('added_to_cart', [data.fragments, data.cart_hash, ghost]);
			}
			if (cfg.cartUrl) { window.location.href = cfg.cartUrl; return; }
			msg(qa, cfg.added || '');
			setTimeout(function () { msg(qa, ''); }, 2200);
			if (qa.classList.contains('is-open')) { toggle(qa, false); }
		}).catch(function () {
			btn.classList.remove('is-loading');
			btn.removeAttribute('aria-busy');
			var url = qa.getAttribute('data-url');
			if (url) { window.location.href = url; }
		});
	}

	function toggle(qa, open) {
		qa.classList.toggle('is-open', open);
		var t = qa.querySelector('.fcat-qa__toggle');
		if (t) { t.setAttribute('aria-expanded', open ? 'true' : 'false'); }
	}

	document.addEventListener('mouseover', function (e) {
		var t = e.target;
		if (!t.closest) { return; }
		var card = cardOf(t);
		if (!card) { return; }
		var qa = card.querySelector('.fcat-qa');
		if (!qa) { return; }
		if (!qa.classList.contains('is-ready')) { setup(card); } else { place(qa); }
		// El color sigue al cuadrito por el que se pasa (la foto también cambia a ese color).
		var sw = t.closest('.fcat-swatch');
		if (sw && sw.getAttribute('data-slug')) { render(qa, sw.getAttribute('data-slug')); }
	});

	// En táctil el navegador simula «salir de la tarjeta» tras cada toque: se ignora para no perder el color elegido.
	var canHover = !!(window.matchMedia && window.matchMedia('(hover: hover)').matches);
	document.addEventListener('mouseout', function (e) {
		if (!canHover) { return; }
		var card = e.target.closest && cardOf(e.target);
		if (!card || (e.relatedTarget && card.contains(e.relatedTarget))) { return; }
		var qa = card.querySelector('.fcat-qa');
		if (qa && qa._map) { render(qa, qa._default); }
	});

	document.addEventListener('click', function (e) {
		var t = e.target;
		if (!t.closest) { return; }
		var size = t.closest('.fcat-qa__size');
		if (size) { e.preventDefault(); add(size); return; }
		var tg = t.closest('.fcat-qa__toggle');
		if (tg) {
			e.preventDefault();
			var qa = tg.closest('.fcat-qa');
			var card = cardOf(qa);
			setup(card);
			// Tallas del color elegido en la tarjeta (en móvil, el color se elige con un toque).
			var act = card && card.querySelector('.fcat-swatch.is-active[data-slug]');
			if (act) { render(qa, act.getAttribute('data-slug')); }
			toggle(qa, !qa.classList.contains('is-open'));
			return;
		}
		// Tocar fuera cierra los que estén abiertos.
		var open = document.querySelectorAll('.fcat-qa.is-open');
		for (var i = 0; i < open.length; i++) { if (!open[i].contains(t)) { toggle(open[i], false); } }
	});

	document.addEventListener('keydown', function (e) {
		if (e.key !== 'Escape') { return; }
		var open = document.querySelectorAll('.fcat-qa.is-open');
		for (var i = 0; i < open.length; i++) { toggle(open[i], false); }
	});

	function placeAll() {
		var all = document.querySelectorAll('.fcat-qa');
		for (var i = 0; i < all.length; i++) {
			var card = cardOf(all[i]);
			if (card) { setup(card); }
		}
	}
	var timer;
	window.addEventListener('resize', function () { clearTimeout(timer); timer = setTimeout(placeAll, 150); });
	window.addEventListener('load', placeAll);
	if (document.readyState !== 'loading') { placeAll(); } else { document.addEventListener('DOMContentLoaded', placeAll); }
	// Imágenes que terminan de cargar tarde (lazy-load) cambian la altura de la tarjeta.
	document.addEventListener('load', function (e) {
		if (e.target && e.target.tagName === 'IMG') {
			var card = cardOf(e.target);
			var qa = card && card.querySelector('.fcat-qa');
			if (qa) { place(qa); }
		}
	}, true);
	// Listados que se cargan por AJAX (filtros, paginación infinita).
	if (window.jQuery) { window.jQuery(document.body).on('updated_wc_div post-load', placeAll); }
}());
