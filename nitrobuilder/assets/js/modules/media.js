/* NitroBuilder media bundle: carousel, video, compare, lottie, view360, playlist, posts filter/carousel, flipbook, stickyvideo, audio. */
(function (w, d) {
	'use strict';
	var F = w.NitroFront; if (!F) { return; }
	var $ = function (s, r) { return (r || d).querySelector(s); };
	var $$ = F.qsa, reg = F.register;
	var flag = function (v) { return v === true || v === 1 || v === '1'; };

	function carousel(el, cfg, trackSel) {
		var track = $(trackSel || '.nitro-carousel-track', el) || el; if (!track) { return; }
		var slides = Array.prototype.slice.call(track.children).filter(function (c) { return !c.matches('.nitro-car-btn,.nitro-car-dots'); });
		if (slides.length < 2) { return; }
		var host = track.parentNode, idx = 0, timer;
		host.classList.add('nitro-carousel'); host.style.position = host.style.position || 'relative';
		function step() { var s = slides[0], gap = parseFloat(getComputedStyle(track).columnGap) || 16; return s.getBoundingClientRect().width + gap; }
		function cur() { return Math.round(track.scrollLeft / step()); }
		function go(i) { idx = (i + slides.length) % slides.length; track.scrollTo({ left: idx * step(), behavior: 'smooth' }); mark(); }
		var dots = null;
		function mark() { if (dots) { $$('button', dots).forEach(function (b, k) { b.classList.toggle('is-active', k === idx); }); } }
		if (flag(cfg.arrows) && !$('.nitro-car-btn', host)) {
			['prev', 'next'].forEach(function (k) {
				var b = d.createElement('button'); b.type = 'button'; b.className = 'nitro-car-btn nitro-car-' + k; b.setAttribute('aria-label', k === 'prev' ? 'Previous' : 'Next'); b.innerHTML = k === 'prev' ? '&#8249;' : '&#8250;';
				b.addEventListener('click', function () { go(cur() + (k === 'prev' ? -1 : 1)); }); host.appendChild(b);
			});
		}
		if (flag(cfg.dots)) {
			dots = d.createElement('div'); dots.className = 'nitro-car-dots';
			slides.forEach(function (s, i) { var b = d.createElement('button'); b.type = 'button'; b.setAttribute('aria-label', 'Slide ' + (i + 1)); b.addEventListener('click', function () { go(i); }); dots.appendChild(b); });
			host.appendChild(dots); mark();
		}
		var t; track.addEventListener('scroll', function () { clearTimeout(t); t = setTimeout(function () { idx = cur(); mark(); }, 80); }, { passive: true });
		if (flag(cfg.autoplay)) {
			var run = function () { clearInterval(timer); timer = setInterval(function () { go(idx + 1); }, parseInt(cfg.delay, 10) || 4000); };
			host.addEventListener('mouseenter', function () { clearInterval(timer); }); host.addEventListener('mouseleave', run);
			if (!(w.matchMedia && w.matchMedia('(prefers-reduced-motion: reduce)').matches)) { run(); }
		}
		track.setAttribute('data-lenis-prevent-touch', '');
		var down = false, sx = 0, sl = 0;
		track.addEventListener('pointerdown', function (e) { if (e.pointerType === 'mouse') { down = true; sx = e.clientX; sl = track.scrollLeft; track.style.scrollSnapType = 'none'; } });
		w.addEventListener('pointerup', function () { if (down) { down = false; track.style.scrollSnapType = ''; } });
		track.addEventListener('pointermove', function (e) { if (down) { track.scrollLeft = sl - (e.clientX - sx); } });
	}
	reg('carousel', function (el, cfg) {
		carousel(el, cfg, el.querySelector('.nitro-carousel-track') ? '.nitro-carousel-track' : '.nitro-posts-grid');
		if (flag(cfg.lightbox)) { $$('.nitro-slide a, .nitro-carousel-track a', el).forEach(function (a) { if (!a.hasAttribute('data-nitro-lightbox')) { a.setAttribute('data-nitro-lightbox', el.id || 'car'); } }); }
	});

	reg('video', function (el) {
		$$('.nitro-video-lazy', el).forEach(function (v) {
			function play() {
				var src = v.getAttribute('data-src'); if (!src) { return; }
				var yt = /(?:youtube\.com\/watch\?v=|youtu\.be\/|youtube\.com\/embed\/)([\w-]{6,})/.exec(src), vm = /vimeo\.com\/(?:video\/)?(\d+)/.exec(src), n;
				if (v.getAttribute('data-lightbox') === '1' && F.lightbox) { F.lightbox([src], 0); return; }
				if (yt || vm) { n = d.createElement('iframe'); n.src = yt ? 'https://www.youtube-nocookie.com/embed/' + yt[1] + '?autoplay=1&rel=0' : 'https://player.vimeo.com/video/' + vm[1] + '?autoplay=1'; n.allow = 'autoplay; fullscreen; picture-in-picture'; n.allowFullscreen = true; n.title = 'Video'; }
				else { n = d.createElement('video'); n.src = src; n.controls = true; n.autoplay = true; n.playsInline = true; }
				v.innerHTML = ''; v.classList.remove('nitro-video-lazy'); v.style.backgroundImage = ''; v.appendChild(n);
			}
			v.addEventListener('click', play);
			v.tabIndex = 0; v.setAttribute('role', 'button'); v.addEventListener('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); play(); } });
		});
	});

	reg('compare', function (el, cfg) {
		var c = $('.nitro-compare', el) || el, drag = false, vertical = flag(cfg.vertical);
		c.style.setProperty('--pos', (parseFloat(cfg.start) || 50) + '%');
		function set(e) { var r = c.getBoundingClientRect(), p = vertical ? (e.clientY - r.top) / r.height : (e.clientX - r.left) / r.width; c.style.setProperty('--pos', Math.max(0, Math.min(1, p)) * 100 + '%'); }
		c.addEventListener('pointerdown', function (e) { drag = true; set(e); try { c.setPointerCapture(e.pointerId); } catch (x) {} });
		c.addEventListener('pointermove', function (e) { if (drag) { set(e); } });
		c.addEventListener('pointerup', function () { drag = false; });
		var h = $('.nitro-compare-handle', c); if (h) { h.tabIndex = 0; h.setAttribute('role', 'slider'); h.addEventListener('keydown', function (e) { var p = parseFloat(c.style.getPropertyValue('--pos')) || 50; if (e.key === 'ArrowLeft') { c.style.setProperty('--pos', Math.max(0, p - 3) + '%'); } if (e.key === 'ArrowRight') { c.style.setProperty('--pos', Math.min(100, p + 3) + '%'); } }); }
	});

	reg('lottie', function (el, cfg) {
		var box = $('.nitro-lottie', el) || el, url = cfg.url || box.getAttribute('data-src'); if (!url) { return; }
		F.inView(box, function () {
			F.loadScript(F.cfg.lottie, function () {
				if (!w.lottie) { return; }
				w.lottie.loadAnimation({ container: box, renderer: 'svg', loop: cfg.loop !== false && cfg.loop !== 0, autoplay: cfg.autoplay !== false && cfg.autoplay !== 0, path: url });
			}, function () { return !!w.lottie; });
		});
	});

	reg('view360', function (el) {
		var box = $('.nitro-360', el) || el, img = $('img', box), list = [];
		try { list = JSON.parse(img.getAttribute('data-all') || '[]'); } catch (e) {}
		if (list.length < 2) { return; }
		list.forEach(function (u) { new Image().src = u; });
		var i = 0, drag = false, sx = 0, acc = 0;
		function show(n) { i = (n + list.length) % list.length; img.src = list[i]; }
		box.addEventListener('pointerdown', function (e) { drag = true; sx = e.clientX; acc = 0; box.style.cursor = 'grabbing'; try { box.setPointerCapture(e.pointerId); } catch (x) {} });
		box.addEventListener('pointermove', function (e) { if (!drag) { return; } acc += e.clientX - sx; sx = e.clientX; var st = Math.max(8, box.offsetWidth / list.length); while (Math.abs(acc) >= st) { show(i + (acc > 0 ? -1 : 1)); acc -= st * (acc > 0 ? 1 : -1); } });
		box.addEventListener('pointerup', function () { drag = false; box.style.cursor = ''; });
	});

	reg('playlist', function (el) {
		var frame = $('.nitro-playlist-frame', el) || $('.nitro-video', el), btns = $$('button[data-src]', el);
		btns.forEach(function (b) {
			b.addEventListener('click', function () {
				btns.forEach(function (x) { x.classList.toggle('is-active', x === b); });
				if (frame) { frame.className = 'nitro-video nitro-video-lazy nitro-playlist-frame'; frame.setAttribute('data-src', b.getAttribute('data-src')); frame.innerHTML = ''; frame.removeAttribute('data-lightbox'); frame.click(); }
			});
		});
	});

	reg('posts', function (el) {
		var bar = $('.nitro-posts-filter', el); if (!bar) { return; }
		var posts = $$('.nitro-post', el);
		$$('button[data-f]', bar).forEach(function (b) {
			b.addEventListener('click', function () {
				var f = b.getAttribute('data-f');
				$$('button', bar).forEach(function (x) { x.classList.toggle('is-active', x === b); });
				posts.forEach(function (p) { var c = (p.getAttribute('data-cats') || '').split(' '); p.classList.toggle('is-hidden', f !== '*' && c.indexOf(f) < 0); });
				if (w.NitroScroll) { w.NitroScroll.resize(); }
			});
		});
	});

	reg('flipbook', function (el) {
		var pages = $$('.nitro-bp', el), cur = 0; if (!pages.length) { return; }
		pages.forEach(function (p, i) { p.style.zIndex = pages.length - i; });
		function go(n) { cur = Math.max(0, Math.min(pages.length, n)); pages.forEach(function (p, i) { p.classList.toggle('is-flipped', i < cur); p.style.zIndex = i < cur ? i : pages.length - i; }); }
		var pv = $('.nitro-book-prev', el), nx = $('.nitro-book-next', el);
		if (pv) { pv.addEventListener('click', function () { go(cur - 1); }); } if (nx) { nx.addEventListener('click', function () { go(cur + 1); }); }
		pages.forEach(function (p, i) { p.addEventListener('click', function () { go(i < cur ? i : i + 1); }); });
	});

	reg('stickyvideo', function (el) {
		var box = $('.nitro-sticky-video', el) || el, x = $('.nitro-sv-x', box), off = false;
		if (!('IntersectionObserver' in w)) { return; }
		new IntersectionObserver(function (es) { box.classList.toggle('is-stuck', !es[0].isIntersecting && !off && es[0].boundingClientRect.top < 0); }, { threshold: 0.2 }).observe(box);
		if (x) { x.addEventListener('click', function () { off = true; box.classList.remove('is-stuck'); }); }
	});

	reg('audio', function (el) {
		var list = $('.nitro-ap-list', el), a = new Audio(), items = list ? $$('li', list) : [], i = 0;
		var play = $('.nitro-ap-play', el), seek = $('.nitro-ap-seek', el), title = $('.nitro-ap-title', el);
		function load(n, go) { i = (n + items.length) % items.length; var it = items[i]; if (!it) { return; } a.src = it.getAttribute('data-src'); items.forEach(function (x, k) { x.classList.toggle('is-active', k === i); }); if (title) { title.textContent = it.textContent; } if (go) { a.play(); } }
		if (items.length) { load(0); items.forEach(function (it, k) { it.addEventListener('click', function () { load(k, true); }); }); }
		if (play) { play.addEventListener('click', function () { a.paused ? a.play() : a.pause(); }); a.addEventListener('play', function () { play.textContent = '❚❚'; }); a.addEventListener('pause', function () { play.textContent = '▶'; }); }
		a.addEventListener('timeupdate', function () { if (seek && a.duration) { seek.value = a.currentTime / a.duration * 100; } });
		a.addEventListener('ended', function () { if (items.length > 1) { load(i + 1, true); } });
		if (seek) { seek.addEventListener('input', function () { if (a.duration) { a.currentTime = a.duration * seek.value / 100; } }); }
	});

	reg('lightbox', function (el) {
		var id = el.id || 'lb' + Math.random().toString(36).slice(2, 7);
		$$('a[href]', el).forEach(function (a) { if (/\.(jpe?g|png|gif|webp|avif|svg)(\?|$)/i.test(a.href) || /youtu|vimeo/.test(a.href)) { a.setAttribute('data-nitro-lightbox', id); } });
	});
})(window, document);
