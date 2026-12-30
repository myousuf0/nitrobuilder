/* NitroBuilder – Lenis smooth scroll bootstrap. Exposes window.NitroScroll. Falls back to native scrolling if Lenis is missing or the user prefers reduced motion. */
(function (w, d) {
	'use strict';
	var C = w.NitroLenis || {};
	var lenis = null, raf = null, listeners = [];
	var reduce = w.matchMedia && w.matchMedia('(prefers-reduced-motion: reduce)').matches;

	function offset() { return parseFloat(C.anchor_offset) || 0; }

	var API = {
		lenis: null,
		active: false,
		on: function (fn) { if (typeof fn === 'function') { listeners.push(fn); } },
		off: function (fn) { listeners = listeners.filter(function (f) { return f !== fn; }); },
		y: function () { return lenis ? lenis.scroll : (w.pageYOffset || d.documentElement.scrollTop || 0); },
		scrollTo: function (target, opts) {
			opts = opts || {};
			var off = typeof opts.offset === 'number' ? opts.offset : -offset();
			if (lenis) { lenis.scrollTo(target, { offset: off, duration: opts.duration, immediate: !!opts.immediate }); return; }
			var el = typeof target === 'string' ? d.querySelector(target) : target;
			var top = typeof el === 'number' ? el : el ? el.getBoundingClientRect().top + w.pageYOffset + off : 0;
			w.scrollTo({ top: top, behavior: opts.immediate || reduce ? 'auto' : 'smooth' });
		},
		stop: function () { if (lenis) { lenis.stop(); } },
		start: function () { if (lenis) { lenis.start(); } },
		resize: function () { if (lenis && lenis.resize) { lenis.resize(); } }
	};
	w.NitroScroll = API;

	function emit(e) { for (var i = 0; i < listeners.length; i++) { try { listeners[i](e); } catch (x) {} } }

	function bindAnchors() {
		if (C.anchors === false || C.anchors === '0') { return; }
		d.addEventListener('click', function (e) {
			if (e.defaultPrevented || e.button || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) { return; }
			var a = e.target.closest && e.target.closest('a[href*="#"]');
			if (!a || a.hasAttribute('data-nitro-noscroll') || a.hash.length < 2) { return; }
			if (a.pathname.replace(/^\//, '') !== w.location.pathname.replace(/^\//, '') || a.hostname !== w.location.hostname) { return; }
			var t;
			try { t = d.querySelector(decodeURIComponent(a.hash)); } catch (x) { return; }
			if (!t) { return; }
			e.preventDefault();
			API.scrollTo(t);
			if (w.history && history.pushState) { history.pushState(null, '', a.hash); }
			if (!t.hasAttribute('tabindex')) { t.setAttribute('tabindex', '-1'); }
			try { t.focus({ preventScroll: true }); } catch (x2) {}
		});
		if (w.location.hash.length > 1) {
			w.addEventListener('load', function () {
				var t; try { t = d.querySelector(decodeURIComponent(w.location.hash)); } catch (x) {}
				if (t) { setTimeout(function () { API.scrollTo(t, { immediate: true }); }, 60); }
			});
		}
	}

	function gsapSync() {
		var g = w.gsap, ST = w.ScrollTrigger;
		if (!g || !ST || C.gsap_sync === false) { return false; }
		lenis.on('scroll', ST.update);
		g.ticker.add(function (t) { lenis.raf(t * 1000); });
		g.ticker.lagSmoothing(0);
		return true;
	}

	function init() {
		bindAnchors();
		if (!C.enabled || reduce || typeof w.Lenis !== 'function') { API.active = false; d.documentElement.classList.add('nitro-native-scroll'); return; }
		var o = {
			duration: parseFloat(C.duration) || 1.2,
			wheelMultiplier: parseFloat(C.wheel_multiplier) || 1,
			touchMultiplier: parseFloat(C.touch_multiplier) || 1,
			smoothWheel: true,
			syncTouch: !!C.smooth_touch,
			anchors: false,
			easing: function (t) { return Math.min(1, 1.001 - Math.pow(2, -10 * t)); }
		};
		if (C.mode === 'lerp' && C.lerp) { o.lerp = parseFloat(C.lerp); delete o.duration; delete o.easing; }
		try { lenis = new w.Lenis(o); } catch (e) { d.documentElement.classList.add('nitro-native-scroll'); return; }
		API.lenis = lenis; API.active = true;
		w.nitroLenis = lenis;
		d.documentElement.classList.add('lenis', 'nitro-lenis');
		lenis.on('scroll', emit);
		if (!gsapSync()) {
			var loop = function (t) { lenis.raf(t); raf = w.requestAnimationFrame(loop); };
			raf = w.requestAnimationFrame(loop);
			// GSAP may load later (CDN): re-check once.
			w.addEventListener('load', function () {
				if (w.gsap && w.ScrollTrigger && C.gsap_sync !== false) { w.cancelAnimationFrame(raf); gsapSync(); }
			});
		}
		// Re-measure when layout changes (accordions, images, lazy content).
		if (w.ResizeObserver) { new ResizeObserver(function () { API.resize(); }).observe(d.body); }
		w.addEventListener('load', API.resize);
		d.dispatchEvent(new CustomEvent('nitro:lenis', { detail: lenis }));
	}

	if (d.readyState === 'loading') { d.addEventListener('DOMContentLoaded', init); } else { init(); }
})(window, document);
