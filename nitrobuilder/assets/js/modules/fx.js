/* NitroBuilder FX bundle: headline, tilt, spotlight, reveal, scrollprogress, parallax, hscroll, gsapscene, svgdraw, highlight, chat, story, tour, ticker, hoverlist, portal. */
(function (w, d) {
	'use strict';
	var F = w.NitroFront; if (!F) { return; }
	var $ = function (s, r) { return (r || d).querySelector(s); };
	var $$ = F.qsa, reg = F.register;
	var reduce = w.matchMedia && w.matchMedia('(prefers-reduced-motion: reduce)').matches;
	var clamp = function (v, a, b) { return Math.max(a, Math.min(b, v)); };

	reg('headline', function (el, cfg) {
		var word = $('.nitro-ah-word', el); if (!word || reduce) { return; }
		var words = (word.getAttribute('data-words') || cfg.words || '').split('|').map(function (s) { return s.trim(); }).filter(Boolean);
		if (words.length < 2) { return; }
		var i = 0, typing = el.querySelector('.nitro-ah-typing') || el.classList.contains('nitro-ah-typing') || cfg.style === 'typing';
		function type(txt, done) { var n = 0; word.textContent = ''; (function k() { word.textContent = txt.slice(0, ++n); if (n < txt.length) { setTimeout(k, 70); } else { setTimeout(done, 1500); } })(); }
		function erase(done) { var t = word.textContent; (function k() { t = t.slice(0, -1); word.textContent = t; if (t) { setTimeout(k, 35); } else { done(); } })(); }
		function next() { i = (i + 1) % words.length; if (typing) { erase(function () { type(words[i], next); }); } else { word.classList.add('is-out'); setTimeout(function () { word.textContent = words[i]; word.classList.remove('is-out'); setTimeout(next, parseInt(cfg.delay, 10) || 2200); }, 320); } }
		if (typing) { type(words[0], next); } else { setTimeout(next, parseInt(cfg.delay, 10) || 2200); }
	});

	reg('tilt', function (el, cfg) {
		var box = $('.nitro-tilt', el) || el, inner = $('.nitro-tilt-in', box) || box.firstElementChild, max = parseFloat(cfg.max) || 12, glare = $('.nitro-glare', box);
		if (!inner || reduce || (w.matchMedia && w.matchMedia('(hover: none)').matches)) { return; }
		box.addEventListener('pointermove', function (e) {
			var r = box.getBoundingClientRect(), px = (e.clientX - r.left) / r.width, py = (e.clientY - r.top) / r.height;
			inner.style.transform = 'rotateY(' + ((px - 0.5) * 2 * max).toFixed(2) + 'deg) rotateX(' + ((0.5 - py) * 2 * max).toFixed(2) + 'deg)';
			if (glare) { glare.style.setProperty('--gx', px * 100 + '%'); glare.style.setProperty('--gy', py * 100 + '%'); }
		});
		box.addEventListener('pointerleave', function () { inner.style.transform = ''; });
	});

	reg('spotlight', function (el) {
		var box = $('.nitro-spot', el) || el;
		box.addEventListener('pointermove', function (e) { var r = box.getBoundingClientRect(); box.style.setProperty('--mx', e.clientX - r.left + 'px'); box.style.setProperty('--my', e.clientY - r.top + 'px'); });
	});

	reg('reveal', function (el) {
		var box = $('.nitro-reveal', el) || el, words = $$('.nitro-rw', box);
		if (!words.length) { var t = box.textContent.trim().split(/\s+/); box.innerHTML = t.map(function (x) { return '<span class="nitro-rw">' + F.esc(x) + '</span>'; }).join(' '); words = $$('.nitro-rw', box); }
		F.onScroll(function () {
			var r = box.getBoundingClientRect(), vh = w.innerHeight, p = clamp((vh * 0.85 - r.top) / (r.height + vh * 0.4), 0, 1), n = Math.round(p * words.length);
			words.forEach(function (x, i) { x.classList.toggle('is-on', i < n); });
		});
	});

	reg('scrollprogress', function (el) {
		var bar = $('i', el); if (!bar) { return; }
		F.onScroll(function (y) { var h = d.documentElement.scrollHeight - w.innerHeight; bar.style.width = (h > 0 ? clamp(y / h, 0, 1) * 100 : 0) + '%'; });
	});

	reg('parallax', function (el, cfg) {
		var layers = $$('.nitro-layer', el), img = $('.nitro-pbg-img', el), spd = parseFloat(cfg.speed) || 0.3;
		if (reduce) { return; }
		F.onScroll(function () {
			var r = el.getBoundingClientRect(), vh = w.innerHeight; if (r.bottom < 0 || r.top > vh) { return; }
			var c = (r.top + r.height / 2 - vh / 2);
			if (img) { img.style.transform = 'translate3d(0,' + (c * -spd).toFixed(1) + 'px,0)'; }
			layers.forEach(function (l) { var s = parseFloat(l.getAttribute('data-speed')) || 0.2; l.style.transform = 'translate3d(0,' + (c * -s).toFixed(1) + 'px,0)'; });
		});
	});

	reg('hscroll', function (el) {
		var wrap = $('.nitro-hs-wrap', el) || el, track = $('.nitro-hs-track', wrap); if (!track) { return; }
		function size() { wrap.style.height = Math.max(w.innerHeight, track.scrollWidth - w.innerWidth + w.innerHeight) + 'px'; }
		size(); w.addEventListener('resize', size);
		F.onScroll(function () {
			var r = wrap.getBoundingClientRect(), total = wrap.offsetHeight - w.innerHeight, p = total > 0 ? clamp(-r.top / total, 0, 1) : 0;
			track.style.transform = 'translate3d(' + (-p * (track.scrollWidth - w.innerWidth)).toFixed(1) + 'px,0,0)';
		});
	});

	reg('gsapscene', function (el, cfg) {
		var targets = $$('.nitro-scene, [data-nitro-gsap]', el); if (!targets.length) { targets = [el]; }
		F.gsap(function (g, ST) {
			var from = { opacity: 0 }, a = cfg.animation || 'fade-up';
			if (a === 'fade-up') { from.y = 60; } else if (a === 'fade-left') { from.x = 80; } else if (a === 'fade-right') { from.x = -80; } else if (a === 'zoom') { from.scale = 0.8; }
			g.from(targets, Object.assign({}, from, { duration: parseFloat(cfg.duration) || 1, stagger: 0.12, ease: 'power3.out', scrollTrigger: { trigger: el, start: cfg.start || 'top 80%', scrub: cfg.scrub ? 1 : false, once: !cfg.scrub } }));
		});
	});

	reg('svgdraw', function (el, cfg) {
		var paths = $$('path,line,polyline,polygon,circle,rect,ellipse', el); if (!paths.length) { return; }
		paths.forEach(function (p) { try { var l = p.getTotalLength(); p.style.strokeDasharray = l; p.style.strokeDashoffset = l; p.__l = l; } catch (e) {} });
		F.inView(el, function () { paths.forEach(function (p, i) { if (p.__l == null) { return; } p.style.transition = 'stroke-dashoffset ' + (parseFloat(cfg.duration) || 2) + 's ease ' + i * 0.1 + 's'; p.style.strokeDashoffset = 0; }); });
	});

	reg('highlight', function (el) { F.inView(el, function () { el.classList.add('is-on'); }); });

	reg('chat', function (el) {
		var msgs = $$('.nitro-msg', el); msgs.forEach(function (m) { m.hidden = true; });
		F.inView(el, function () { msgs.forEach(function (m, i) { setTimeout(function () { m.hidden = false; }, reduce ? 0 : 900 * (i + 1)); }); });
	});

	reg('story', function (el) {
		var steps = $$('.nitro-story-step', el), imgs = $$('.nitro-story-img', el); if (!steps.length) { return; }
		F.onScroll(function () {
			var mid = w.innerHeight / 2, cur = 0;
			steps.forEach(function (s, i) { if (s.getBoundingClientRect().top < mid) { cur = i; } });
			imgs.forEach(function (im, i) { im.classList.toggle('is-active', i === cur); });
		});
	});

	reg('tour', function (el) {
		var items = $$('li', el); if (!items.length) { return; }
		F.onScroll(function () { var mid = w.innerHeight * 0.55, cur = 0; items.forEach(function (li, i) { if (li.getBoundingClientRect().top < mid) { cur = i; } }); items.forEach(function (li, i) { li.classList.toggle('is-active', i === cur); }); });
	});

	reg('ticker', function (el, cfg) {
		var items = $$('.nitro-ticker-list a', el); if (items.length < 2) { if (items[0]) { items[0].classList.add('is-active'); } return; }
		var i = 0; items[0].classList.add('is-active');
		setInterval(function () { items[i].classList.remove('is-active'); i = (i + 1) % items.length; items[i].classList.add('is-active'); }, parseInt(cfg.delay, 10) || 3500);
	});

	reg('hoverlist', function (el) {
		var imgs = $$('.nitro-hl-img', el); if (!imgs.length || (w.matchMedia && w.matchMedia('(hover: none)').matches)) { return; }
		el.addEventListener('pointermove', function (e) {
			var li = e.target.closest && e.target.closest('li'); if (!li) { return; }
			var im = $('.nitro-hl-img', li); if (im) { var r = li.getBoundingClientRect(); im.style.right = 'auto'; im.style.left = e.clientX - r.left + 20 + 'px'; }
		});
	});

	reg('portal', function (el) {
		var box = $('.nitro-portal', el) || el, wrap = box.parentNode;
		box.style.height = '200vh';
		var inner = d.createElement('div'); inner.style.cssText = 'position:sticky;top:0;height:100vh;overflow:hidden';
		while (box.firstChild) { inner.appendChild(box.firstChild); } box.appendChild(inner);
		F.onScroll(function () { var r = box.getBoundingClientRect(), p = clamp(-r.top / (box.offsetHeight - w.innerHeight), 0, 1); box.style.setProperty('--r', (p * 75).toFixed(1) + '%'); inner.style.setProperty('--r', (p * 75).toFixed(1) + '%'); });
	});

	reg('reveal-items', function (el) {
		var items = $$('.nitro-tl-item', el);
		items.forEach(function (it, i) { it.style.opacity = 0; it.style.transform = 'translateY(24px)'; it.style.transition = 'opacity .6s ' + (i % 4) * 0.08 + 's, transform .6s ' + (i % 4) * 0.08 + 's'; F.inView(it, function () { it.style.opacity = 1; it.style.transform = 'none'; }); });
	});
})(window, document);
