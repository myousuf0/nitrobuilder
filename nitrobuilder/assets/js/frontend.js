/* NitroBuilder frontend core: module registry, entrance animations, parallax, helpers. */
(function (w, d) {
	'use strict';
	var CFG = w.NitroCfg || {};
	var reg = {}, loaded = {}, done = typeof WeakSet === 'function' ? new WeakSet() : null;
	d.documentElement.classList.add('nitro-js');

	function qsa(s, r) { return Array.prototype.slice.call((r || d).querySelectorAll(s)); }
	function json(s) { try { return JSON.parse(s || '{}') || {}; } catch (e) { return {}; } }

	var F = w.NitroFront = {
		cfg: CFG,
		qsa: qsa,
		reg: reg,
		/** Register a module: fn(el, cfg). Already-present elements are initialised immediately. */
		register: function (name, fn) { reg[name] = fn; F.scan(d, name); },
		/** Run all registered modules in a root (also used by the editor canvas after every re-render). */
		scan: function (root, only) {
			qsa('[data-nitro-js]', root || d).forEach(function (el) {
				var names = (el.getAttribute('data-nitro-js') || '').split(/[\s,]+/);
				names.forEach(function (n) {
					if (!n || (only && n !== only) || !reg[n]) { return; }
					var key = '__nitro_' + n;
					if (el[key]) { return; }
					el[key] = 1;
					try { reg[n](el, json(el.getAttribute('data-nitro-cfg'))); } catch (e) { if (w.console) { console.warn('[Nitro] ' + n, e); } }
				});
			});
		},
		/** Load a script once; resolves callback when ready. */
		loadScript: function (src, cb, test) {
			if (test && test()) { cb && cb(); return; }
			var l = loaded[src];
			if (l) { l.cb.push(cb); if (l.ready) { cb && cb(); } return; }
			l = loaded[src] = { cb: [cb], ready: false };
			var s = d.createElement('script');
			s.src = src; s.async = true; s.setAttribute('data-no-optimize', '1');
			s.onload = function () { l.ready = true; l.cb.forEach(function (f) { f && f(); }); };
			s.onerror = function () { if (w.console) { console.warn('[Nitro] failed to load ' + src); } };
			d.head.appendChild(s);
		},
		gsap: function (cb) {
			F.loadScript(CFG.gsap, function () {
				F.loadScript(CFG.st, function () { if (w.gsap && w.ScrollTrigger) { w.gsap.registerPlugin(w.ScrollTrigger); } cb && cb(w.gsap, w.ScrollTrigger); }, function () { return !!w.ScrollTrigger; });
			}, function () { return !!w.gsap; });
		},
		/** Scroll listener that works with Lenis and native scrolling. */
		onScroll: function (fn) {
			var run = function () { fn(F.scrollY()); };
			if (w.NitroScroll) { w.NitroScroll.on(run); }
			w.addEventListener('scroll', run, { passive: true });
			w.addEventListener('resize', run);
			run();
		},
		scrollY: function () { return w.NitroScroll ? w.NitroScroll.y() : (w.pageYOffset || 0); },
		inView: function (el, cb, opts) {
			if (!('IntersectionObserver' in w)) { cb(el); return; }
			var o = new IntersectionObserver(function (es) {
				es.forEach(function (e) { if (e.isIntersecting) { cb(e.target); if (!opts || !opts.repeat) { o.unobserve(e.target); } } });
			}, { threshold: (opts && opts.threshold) || 0.15, rootMargin: (opts && opts.margin) || '0px 0px -6% 0px' });
			o.observe(el);
		},
		esc: function (s) { var x = d.createElement('div'); x.textContent = s == null ? '' : s; return x.innerHTML; },
		rest: function (path, init) { return fetch((CFG.rest || '/wp-json/nitro/v1/') + path, init).then(function (r) { return r.json(); }); }
	};

	function anim(root) {
		qsa('[data-nitro-anim]', root).forEach(function (el) {
			if (el.__nitroAnim) { return; }
			el.__nitroAnim = 1;
			el.style.setProperty('--d', (parseInt(el.getAttribute('data-nitro-dur'), 10) || 800) + 'ms');
			var delay = parseInt(el.getAttribute('data-nitro-delay'), 10) || 0;
			F.inView(el, function () { setTimeout(function () { el.classList.add('is-in'); }, delay); });
		});
	}

	function parallax(root) {
		var items = qsa('[data-nitro-parallax]', root);
		if (!items.length || (w.matchMedia && w.matchMedia('(prefers-reduced-motion: reduce)').matches)) { return; }
		var tick = function () {
			var vh = w.innerHeight;
			items.forEach(function (el) {
				var r = el.getBoundingClientRect();
				if (r.bottom < -200 || r.top > vh + 200) { return; }
				var k = parseFloat(el.getAttribute('data-nitro-parallax')) || 0;
				var c = (r.top + r.height / 2 - vh / 2) * k * -0.3;
				el.style.transform = 'translate3d(0,' + c.toFixed(1) + 'px,0)';
			});
		};
		F.onScroll(tick);
	}

	function lightbox() {
		d.addEventListener('click', function (e) {
			var a = e.target.closest && e.target.closest('[data-nitro-lightbox]');
			if (!a || d.documentElement.classList.contains('nitro-editing')) { return; }
			var href = a.getAttribute('href') || a.getAttribute('data-src');
			if (!href) { return; }
			e.preventDefault();
			var group = a.getAttribute('data-nitro-lightbox');
			var list = qsa('[data-nitro-lightbox="' + group + '"]');
			var i = Math.max(0, list.indexOf(a));
			F.lightbox(list.map(function (x) { return x.getAttribute('href') || x.getAttribute('data-src'); }), i);
		});
	}
	F.lightbox = function (urls, i) {
		var box = d.createElement('div'); box.className = 'nitro-lb'; box.setAttribute('role', 'dialog'); box.setAttribute('aria-modal', 'true');
		var close = d.createElement('button'); close.setAttribute('aria-label', 'Close'); close.innerHTML = '&times;';
		var holder = d.createElement('div'); box.appendChild(holder); box.appendChild(close);
		function show() {
			var u = urls[i]; holder.innerHTML = '';
			var yt = /(?:youtube\.com\/watch\?v=|youtu\.be\/)([\w-]{6,})/.exec(u), vm = /vimeo\.com\/(\d+)/.exec(u), el;
			if (yt || vm) { el = d.createElement('iframe'); el.src = yt ? 'https://www.youtube-nocookie.com/embed/' + yt[1] + '?autoplay=1' : 'https://player.vimeo.com/video/' + vm[1] + '?autoplay=1'; el.allow = 'autoplay; fullscreen'; } else { el = d.createElement('img'); el.src = u; el.alt = ''; }
			holder.appendChild(el);
		}
		function end() { d.removeEventListener('keydown', key); box.remove(); if (w.NitroScroll) { w.NitroScroll.start(); } }
		function key(e) { if (e.key === 'Escape') { end(); } else if (e.key === 'ArrowRight') { i = (i + 1) % urls.length; show(); } else if (e.key === 'ArrowLeft') { i = (i - 1 + urls.length) % urls.length; show(); } }
		close.onclick = end; box.onclick = function (e) { if (e.target === box) { end(); } };
		d.addEventListener('keydown', key); box.setAttribute('data-lenis-prevent', '');
		d.body.appendChild(box); show(); if (w.NitroScroll) { w.NitroScroll.stop(); } close.focus();
	};

	function init(root) { anim(root); parallax(root); F.scan(root); }
	F.init = init;
	if (d.readyState === 'loading') { d.addEventListener('DOMContentLoaded', function () { init(d); lightbox(); }); } else { init(d); lightbox(); }
})(window, document);
