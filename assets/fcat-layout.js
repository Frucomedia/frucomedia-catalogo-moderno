/* Frucomedia Catálogo Moderno · Diseño del listado: panel de filtros, menú Ordenar, categorías deslizables y barra fija. */
(function () {
	'use strict';

	var doc = document;
	var panel = doc.getElementById('fcat-filters');
	var lastFocus = null;

	/* ---------- Panel de filtros ---------- */
	function focusables(el) {
		return Array.prototype.filter.call(
			el.querySelectorAll('a[href],button:not([disabled]),input:not([disabled]):not([type="hidden"]),select,textarea,[tabindex]:not([tabindex="-1"])'),
			function (n) { return n.offsetParent !== null || n === doc.activeElement; }
		);
	}

	function setExpanded(open) {
		var btns = doc.querySelectorAll('.fcat-bar__filter');
		for (var i = 0; i < btns.length; i++) { btns[i].setAttribute('aria-expanded', open ? 'true' : 'false'); }
	}

	function openPanel() {
		if (!panel) { return; }
		lastFocus = doc.activeElement;
		panel.hidden = false;
		doc.documentElement.classList.add('fcat-noscroll');
		setExpanded(true);
		// Un fotograma para que la transición arranque desde fuera.
		requestAnimationFrame(function () {
			requestAnimationFrame(function () {
				panel.classList.add('is-open');
				var f = focusables(panel.querySelector('.fcat-filters__panel'));
				if (f.length) { f[0].focus(); }
			});
		});
	}

	function closePanel() {
		if (!panel || panel.hidden) { return; }
		panel.classList.remove('is-open');
		doc.documentElement.classList.remove('fcat-noscroll');
		setExpanded(false);
		var done = false;
		var box = panel.querySelector('.fcat-filters__panel');
		var finish = function (e) {
			if (done || (e && e.target !== box)) { return; }
			done = true;
			box.removeEventListener('transitionend', finish);
			// Si se ha vuelto a abrir mientras se cerraba, no se oculta.
			if (panel.classList.contains('is-open')) { return; }
			panel.hidden = true;
			if (lastFocus && lastFocus.focus) { lastFocus.focus(); }
		};
		box.addEventListener('transitionend', finish);
		setTimeout(finish, 350);
	}

	/* Enviar: listas «a,b» como espera WooCommerce y sin parámetros vacíos (URL limpia). */
	function submit(form) {
		var groups = {};
		var order = [];
		var els = form.elements;
		for (var i = 0; i < els.length; i++) {
			var el = els[i];
			if (!el.name || el.disabled) { continue; }
			if ((el.type === 'checkbox' || el.type === 'radio') && !el.checked) { continue; }
			var name = el.name.replace(/\[\]$/, '');
			if (!(name in groups)) { groups[name] = []; order.push(name); }
			if (el.value !== '') { groups[name].push(el.value); }
		}
		var parts = [];
		order.forEach(function (name) {
			var vals = groups[name];
			if (!vals.length) { return; }
			// «query_type_x=or» solo si hay algo elegido en ese atributo.
			if (name.indexOf('query_type_') === 0) {
				var f = 'filter_' + name.slice(11);
				if (!groups[f] || !groups[f].length) { return; }
			}
			parts.push(encodeURIComponent(name) + '=' + vals.map(encodeURIComponent).join(','));
		});
		var action = form.getAttribute('action') || window.location.pathname;
		window.location.href = action + (parts.length ? (action.indexOf('?') > -1 ? '&' : '?') + parts.join('&') : '');
	}

	if (panel) {
		var form = panel.querySelector('form');
		if (form) {
			form.addEventListener('submit', function (e) { e.preventDefault(); submit(form); });
		}
		panel.addEventListener('click', function (e) {
			if (e.target.closest && e.target.closest('[data-fcat-close]')) { e.preventDefault(); closePanel(); }
		});
		panel.addEventListener('keydown', function (e) {
			if (e.key === 'Escape') { e.preventDefault(); closePanel(); return; }
			if (e.key !== 'Tab') { return; }
			var f = focusables(panel.querySelector('.fcat-filters__panel'));
			if (!f.length) { return; }
			var first = f[0];
			var last = f[f.length - 1];
			if (e.shiftKey && doc.activeElement === first) { e.preventDefault(); last.focus(); }
			else if (!e.shiftKey && doc.activeElement === last) { e.preventDefault(); first.focus(); }
		});
	}

	/* ---------- Ordenar ---------- */
	function closeSort(except) {
		var all = doc.querySelectorAll('.fcat-sort.is-open');
		for (var i = 0; i < all.length; i++) {
			if (all[i] === except) { continue; }
			all[i].classList.remove('is-open');
			all[i].querySelector('.fcat-sort__btn').setAttribute('aria-expanded', 'false');
			all[i].querySelector('.fcat-sort__menu').hidden = true;
		}
	}

	doc.addEventListener('click', function (e) {
		var t = e.target;
		if (!t.closest) { return; }
		if (t.closest('.fcat-bar__filter')) { e.preventDefault(); openPanel(); return; }
		var sb = t.closest('.fcat-sort__btn');
		if (sb) {
			e.preventDefault();
			var box = sb.closest('.fcat-sort');
			var open = !box.classList.contains('is-open');
			closeSort(box);
			box.classList.toggle('is-open', open);
			sb.setAttribute('aria-expanded', open ? 'true' : 'false');
			box.querySelector('.fcat-sort__menu').hidden = !open;
			if (open) {
				var cur = box.querySelector('[aria-current]') || box.querySelector('.fcat-sort__menu a');
				if (cur) { cur.focus(); }
			}
			return;
		}
		if (!t.closest('.fcat-sort')) { closeSort(null); }
		var more = t.closest('.fcat-cats__more');
		if (more) {
			var nav = more.parentNode.querySelector('.fcat-cats');
			nav.scrollBy({ left: Math.max(120, nav.clientWidth * 0.6), behavior: 'smooth' });
		}
	});

	doc.addEventListener('keydown', function (e) {
		if (e.key === 'Escape') {
			var open = doc.querySelector('.fcat-sort.is-open');
			if (open) { closeSort(null); open.querySelector('.fcat-sort__btn').focus(); }
		}
		var menu = e.target.closest && e.target.closest('.fcat-sort__menu');
		if (menu && (e.key === 'ArrowDown' || e.key === 'ArrowUp')) {
			e.preventDefault();
			var links = menu.querySelectorAll('a');
			var idx = Array.prototype.indexOf.call(links, doc.activeElement);
			var next = e.key === 'ArrowDown' ? Math.min(links.length - 1, idx + 1) : Math.max(0, idx - 1);
			links[next].focus();
		}
	});

	/* ---------- Categorías: flecha si hay más a la derecha y la activa a la vista ---------- */
	function checkCats() {
		var wraps = doc.querySelectorAll('.fcat-cats-wrap');
		for (var i = 0; i < wraps.length; i++) {
			var nav = wraps[i].querySelector('.fcat-cats');
			var more = nav.scrollWidth - nav.clientWidth - nav.scrollLeft > 6;
			wraps[i].classList.toggle('has-more', more);
		}
	}
	var cats = doc.querySelectorAll('.fcat-cats');
	for (var c = 0; c < cats.length; c++) {
		cats[c].addEventListener('scroll', checkCats, { passive: true });
		var act = cats[c].querySelector('.is-active');
		if (act && act.offsetLeft + act.offsetWidth > cats[c].clientWidth) {
			cats[c].scrollLeft = act.offsetLeft - 16;
		}
	}

	/* ---------- Barra fija por debajo de la cabecera fija del tema y de la barra de admin ---------- */
	var bar = doc.querySelector('.fcat-bar');
	function stickyTop() {
		if (!bar) { return; }
		var top = 0;
		var admin = doc.getElementById('wpadminbar');
		if (admin && getComputedStyle(admin).position === 'fixed') { top = admin.getBoundingClientRect().bottom; }
		var hdr = doc.querySelector('header.page_header, header.site-header, .elementor-location-header');
		if (hdr) {
			var cs = getComputedStyle(hdr);
			var r = hdr.getBoundingClientRect();
			// Solo si la cabecera está fija y se ve (no cuando el tema la esconde al bajar).
			if ((cs.position === 'fixed' || cs.position === 'sticky') && r.bottom > top && r.top <= top + 2 && cs.visibility !== 'hidden' && cs.display !== 'none') {
				top = Math.max(top, r.bottom);
			}
		}
		bar.style.setProperty('--fcat-sticky-top', Math.max(0, Math.round(top)) + 'px');
	}
	var ticking = false;
	var late = [];
	function onScroll() {
		// La cabecera del tema cambia (se fija, entra deslizándose o se esconde) en su propio evento de scroll y con
		// una animación: se mide ahora y otra vez cuando ha tenido tiempo de terminar.
		late.forEach(clearTimeout);
		late = [setTimeout(stickyTop, 250), setTimeout(stickyTop, 600)];
		if (ticking) { return; }
		ticking = true;
		requestAnimationFrame(function () { ticking = false; stickyTop(); });
	}
	window.addEventListener('scroll', onScroll, { passive: true });
	var themeHeader = doc.querySelector('header.page_header, header.site-header, .elementor-location-header');
	if (themeHeader) {
		themeHeader.addEventListener('transitionend', stickyTop);
		themeHeader.addEventListener('animationend', stickyTop);
	}
	var rt;
	window.addEventListener('resize', function () { clearTimeout(rt); rt = setTimeout(function () { checkCats(); stickyTop(); }, 120); });
	window.addEventListener('load', function () { checkCats(); stickyTop(); });
	checkCats();
	stickyTop();
}());
