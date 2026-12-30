/* NitroBuilder UI bundle: tabs, accordion, progress, counter, pie, countdown, switch, modal/offcanvas, table, toc, scrollnav, flip, alert, unfold, copy, random. */
(function (w, d) {
	'use strict';
	var F = w.NitroFront; if (!F) { return; }
	var $ = function (s, r) { return (r || d).querySelector(s); };
	var $$ = F.qsa;
	var reg = F.register;
	var reduce = w.matchMedia && w.matchMedia('(prefers-reduced-motion: reduce)').matches;

	reg('tabs', function (el) {
		var btns = $$('.nitro-tab-btn', el), panels = $$('.nitro-tab-panel', el);
		function go(i, focus) {
			btns.forEach(function (b, k) { var on = k === i; b.classList.toggle('is-active', on); b.setAttribute('aria-selected', on); b.tabIndex = on ? 0 : -1; if (panels[k]) { panels[k].classList.toggle('is-active', on); } });
			if (focus) { btns[i].focus(); }
		}
		btns.forEach(function (b, i) {
			b.addEventListener('click', function () { go(i); });
			b.addEventListener('keydown', function (e) {
				if (e.key === 'ArrowRight' || e.key === 'ArrowDown') { e.preventDefault(); go((i + 1) % btns.length, true); }
				if (e.key === 'ArrowLeft' || e.key === 'ArrowUp') { e.preventDefault(); go((i - 1 + btns.length) % btns.length, true); }
			});
		});
		go(0);
	});

	reg('accordion', function (el, cfg) {
		var items = $$('.nitro-acc-item', el), single = cfg.single !== false && cfg.single !== 0 && cfg.single !== '0';
		function set(it, open) {
			var h = $('.nitro-acc-head', it), b = $('.nitro-acc-body', it);
			h.setAttribute('aria-expanded', open ? 'true' : 'false');
			if (open) { b.hidden = false; b.style.height = '0px'; b.style.transition = reduce ? 'none' : 'height .3s'; requestAnimationFrame(function () { b.style.height = b.scrollHeight + 'px'; }); setTimeout(function () { b.style.height = ''; if (w.NitroScroll) { w.NitroScroll.resize(); } }, 320); }
			else { b.style.height = b.scrollHeight + 'px'; b.style.transition = reduce ? 'none' : 'height .3s'; requestAnimationFrame(function () { b.style.height = '0px'; }); setTimeout(function () { b.hidden = true; b.style.height = ''; if (w.NitroScroll) { w.NitroScroll.resize(); } }, 300); }
		}
		items.forEach(function (it) {
			$('.nitro-acc-head', it).addEventListener('click', function () {
				var open = this.getAttribute('aria-expanded') === 'true';
				if (single && !open) { items.forEach(function (o) { if (o !== it && $('.nitro-acc-head', o).getAttribute('aria-expanded') === 'true') { set(o, false); } }); }
				set(it, !open);
			});
		});
		if (cfg.open_first && items[0]) { var b = $('.nitro-acc-body', items[0]); $('.nitro-acc-head', items[0]).setAttribute('aria-expanded', 'true'); b.hidden = false; }
	});

	reg('progress', function (el) {
		$$('.nitro-bar-fill', el).forEach(function (f) { F.inView(f, function () { f.style.width = (parseFloat(f.getAttribute('data-w')) || 0) + '%'; }); });
	});

	function countTo(node, from, to, dur, dec) {
		if (reduce) { node.textContent = to; return; }
		var t0 = null;
		(function step(t) {
			if (t0 === null) { t0 = t; }
			var p = Math.min(1, (t - t0) / dur), e = 1 - Math.pow(1 - p, 3), v = from + (to - from) * e;
			node.textContent = dec ? v.toFixed(dec) : Math.round(v).toLocaleString();
			if (p < 1) { requestAnimationFrame(step); }
		})(performance.now());
	}
	reg('counter', function (el, cfg) {
		var n = $('.nitro-count-val', el); if (!n) { return; }
		var to = parseFloat(cfg.end != null ? cfg.end : cfg.to) || 0, from = parseFloat(cfg.start) || 0, dec = (String(to).split('.')[1] || '').length;
		F.inView(el, function () { countTo(n, from, to, (parseFloat(cfg.duration) || 2) * (parseFloat(cfg.duration) > 50 ? 1 : 1000), dec); });
	});

	reg('pie', function (el, cfg) {
		var fg = $('.nitro-pie-fg', el), num = $('.nitro-pie-num', el), v = Math.max(0, Math.min(100, parseFloat(cfg.percent) || 0));
		if (!fg) { return; }
		F.inView(el, function () { fg.setAttribute('stroke-dasharray', v + ' 100'); if (num) { countTo(num, 0, v, 1400, 0); } });
	});

	reg('countdown', function (el, cfg) {
		var box = $('.nitro-cd', el) || el, due = box.getAttribute('data-due'), ever = parseFloat(box.getAttribute('data-ever')) || parseFloat(cfg.evergreen) || 0, end;
		if (ever) {
			var key = 'nitro_cd_' + (el.id || location.pathname + '_' + $$('.nitro-cd').indexOf(box)), s = null;
			try { s = parseInt(localStorage.getItem(key), 10); } catch (e) {}
			if (!s || s < Date.now()) { s = Date.now() + ever * 3600000; try { localStorage.setItem(key, s); } catch (e2) {} }
			end = s;
		} else { end = new Date(due).getTime(); }
		if (isNaN(end)) { return; }
		var map = {}; $$('[data-u]', box).forEach(function (b) { map[b.getAttribute('data-u')] = b; });
		var timer;
		function tick() {
			var t = Math.max(0, end - Date.now()), v = { d: Math.floor(t / 864e5), h: Math.floor(t % 864e5 / 36e5), m: Math.floor(t % 36e5 / 6e4), s: Math.floor(t % 6e4 / 1e3) };
			Object.keys(map).forEach(function (k) { map[k].textContent = String(v[k]).padStart(2, '0'); });
			if (!t) { clearInterval(timer); if (cfg.expired) { box.innerHTML = '<p class="nitro-cd-done">' + F.esc(cfg.expired) + '</p>'; } }
		}
		tick(); timer = setInterval(tick, 1000);
	});

	reg('switch', function (el) {
		var btn = $('button[role=switch], .nitro-switch-ctl button', el), a = $('.nitro-switch-a', el), b = $('.nitro-switch-b', el);
		if (!btn || !a || !b) { return; }
		btn.addEventListener('click', function () { var on = btn.getAttribute('aria-checked') !== 'true'; btn.setAttribute('aria-checked', on); a.hidden = on; b.hidden = !on; });
	});

	function modalInit(el) {
		var panel = $('.nitro-modal, .nitro-offcanvas', el) || el, back = $('.nitro-backdrop', el), last;
		var opener = $$('[data-nitro-open]', el);
		function open() { last = d.activeElement; panel.hidden = false; if (back) { back.hidden = false; } if (w.NitroScroll) { w.NitroScroll.stop(); } d.addEventListener('keydown', esc); var f = $('button,a,input', panel); if (f) { f.focus(); } }
		function close() { panel.hidden = true; if (back) { back.hidden = true; } if (w.NitroScroll) { w.NitroScroll.start(); } d.removeEventListener('keydown', esc); if (last) { last.focus(); } }
		function esc(e) { if (e.key === 'Escape') { close(); } }
		opener.forEach(function (o) { o.addEventListener('click', open); });
		$$('[data-nitro-close]', el).forEach(function (c) { c.addEventListener('click', close); });
		if (back) { back.addEventListener('click', close); }
		panel.addEventListener('click', function (e) { if (e.target === panel && panel.classList.contains('nitro-modal')) { close(); } });
		return { open: open, close: close };
	}
	reg('modal', function (el, cfg) {
		var m = modalInit(el);
		if (cfg.trigger === 'load') { setTimeout(m.open, (parseFloat(cfg.delay) || 1) * 1000); }
		if (cfg.trigger === 'exit') { d.addEventListener('mouseout', function once(e) { if (e.clientY < 0) { m.open(); d.removeEventListener('mouseout', once); } }); }
		if (cfg.trigger === 'scroll') { F.onScroll(function (y) { if (y > (parseFloat(cfg.scroll) || 400) && !el.__s) { el.__s = 1; m.open(); } }); }
	});

	reg('table', function (el) {
		var t = $('table', el); if (!t || !t.classList.contains('is-sortable')) { return; }
		$$('th', t).forEach(function (th, i) {
			th.tabIndex = 0;
			function sort() {
				var dir = th.getAttribute('aria-sort') === 'ascending' ? -1 : 1, rows = $$('tbody tr', t);
				rows.sort(function (a, b) { var x = a.cells[i].textContent.trim(), y = b.cells[i].textContent.trim(), nx = parseFloat(x), ny = parseFloat(y); return (isNaN(nx) || isNaN(ny) ? x.localeCompare(y) : nx - ny) * dir; });
				$$('th', t).forEach(function (h) { h.removeAttribute('aria-sort'); });
				th.setAttribute('aria-sort', dir > 0 ? 'ascending' : 'descending');
				rows.forEach(function (r) { r.parentNode.appendChild(r); });
			}
			th.addEventListener('click', sort); th.addEventListener('keydown', function (e) { if (e.key === 'Enter') { sort(); } });
		});
	});

	reg('toc', function (el, cfg) {
		var list = $('.nitro-toc-list', el); if (!list) { return; }
		var root = d.querySelector(cfg.container || '.nitro-page, main, article') || d.body, tags = (cfg.tags || 'h2,h3'), used = {};
		var hs = $$(tags, root).filter(function (h) { return !el.contains(h) && h.textContent.trim(); });
		list.innerHTML = '';
		hs.forEach(function (h) {
			if (!h.id) { var s = h.textContent.trim().toLowerCase().replace(/[^\w]+/g, '-').replace(/^-|-$/g, '') || 'section'; used[s] = (used[s] || 0) + 1; h.id = used[s] > 1 ? s + '-' + used[s] : s; }
			var li = d.createElement('li'), a = d.createElement('a'); a.href = '#' + h.id; a.textContent = h.textContent; li.appendChild(a); if (h.tagName === 'H3') { li.style.marginLeft = '1em'; } list.appendChild(li);
		});
		if (!hs.length) { el.hidden = true; }
	});

	reg('scrollnav', function (el) {
		var links = $$('a[data-t]', el), map = [];
		links.forEach(function (a) { var t = d.getElementById(a.getAttribute('data-t')); if (t) { map.push([a, t]); } });
		F.onScroll(function () {
			var cur = null, mid = w.innerHeight * 0.4;
			map.forEach(function (p) { if (p[1].getBoundingClientRect().top <= mid) { cur = p[0]; } });
			links.forEach(function (a) { a.classList.toggle('is-active', a === cur); });
		});
	});

	reg('flip', function (el) {
		var f = $('.nitro-flip', el) || el; f.tabIndex = 0;
		f.addEventListener('click', function () { f.classList.toggle('is-flipped'); });
		f.addEventListener('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); f.classList.toggle('is-flipped'); } });
	});

	reg('alert', function (el) {
		var x = $('.nitro-alert-x', el), box = $('.nitro-alert', el);
		if (x && box) { x.addEventListener('click', function () { box.remove(); }); }
	});

	reg('unfold', function (el) {
		var u = $('.nitro-unfold', el) || el, b = $('.nitro-unfold-btn', el); if (!b) { return; }
		b.addEventListener('click', function () { var o = u.classList.toggle('is-open'); b.textContent = o ? b.getAttribute('data-less') : b.getAttribute('data-more'); if (w.NitroScroll) { w.NitroScroll.resize(); } });
	});

	reg('copy', function (el) {
		$$('[data-copy]', el).forEach(function (b) {
			b.addEventListener('click', function () {
				var txt = b.getAttribute('data-copy'), orig = b.textContent;
				var ok = function () { b.textContent = '✓'; setTimeout(function () { b.textContent = orig; }, 1400); };
				if (navigator.clipboard) { navigator.clipboard.writeText(txt).then(ok); } else { var t = d.createElement('textarea'); t.value = txt; d.body.appendChild(t); t.select(); try { d.execCommand('copy'); ok(); } catch (e) {} t.remove(); }
			});
		});
	});

	reg('random', function (el) {
		var kids = $$('[data-nitro-rand], .nitro-random > *', el); if (kids.length < 2) { return; }
		var pick = kids[Math.floor(Math.random() * kids.length)];
		kids.forEach(function (k) { k.hidden = k !== pick; });
	});

	/* ---- theme builder: header behaviour, responsive menu, back to top ---- */
	reg('header', function (el, cfg) {
		if (!el.classList.contains('nitro-tpl-header')) { return; }
		var last = 0;
		function upd(y) { el.classList.toggle('is-scrolled', y > 10); if (cfg.hide) { el.classList.toggle('is-hidden', y > last && y > 160); } last = y; }
		F.onScroll(upd);
		if (cfg.sticky || cfg.overlay) {
			var set = function () { d.documentElement.style.setProperty('--nitro-hdr-h', el.offsetHeight + 'px'); };
			set(); if (w.ResizeObserver) { new ResizeObserver(set).observe(el); }
		}
	});

	reg('hmenu', function (el) {
		var nav = $('.nitro-hm', el) || el, burger = $('.nitro-hm-burger', nav), drawer = $('.nitro-hm-drawer', nav), back = $('.nitro-hm-back', nav), close = $('.nitro-hm-close', nav), last;
		if (!burger || !drawer) { return; }
		function open() { last = d.activeElement; drawer.hidden = false; back.hidden = false; burger.setAttribute('aria-expanded', 'true'); d.documentElement.classList.add('nitro-hm-open'); requestAnimationFrame(function () { drawer.classList.add('is-open'); }); if (w.NitroScroll) { w.NitroScroll.stop(); } d.addEventListener('keydown', key); close.focus(); }
		function shut() { drawer.classList.remove('is-open'); burger.setAttribute('aria-expanded', 'false'); d.documentElement.classList.remove('nitro-hm-open'); if (w.NitroScroll) { w.NitroScroll.start(); } d.removeEventListener('keydown', key); setTimeout(function () { drawer.hidden = true; back.hidden = true; }, 260); if (last && last.focus) { last.focus(); } }
		function key(e) {
			if (e.key === 'Escape') { shut(); return; }
			if (e.key === 'Tab') { var f = $$('a,button', drawer).filter(function (x) { return x.offsetParent !== null; }); if (!f.length) { return; } var a = f[0], z = f[f.length - 1]; if (e.shiftKey && d.activeElement === a) { e.preventDefault(); z.focus(); } else if (!e.shiftKey && d.activeElement === z) { e.preventDefault(); a.focus(); } }
		}
		burger.addEventListener('click', open); close.addEventListener('click', shut); back.addEventListener('click', shut);
		$$('.menu-item-has-children', drawer).forEach(function (li) {
			var b = d.createElement('button'); b.type = 'button'; b.className = 'nitro-hm-sub'; b.setAttribute('aria-expanded', 'false'); b.setAttribute('aria-label', 'Toggle submenu'); b.innerHTML = '<i></i>';
			li.insertBefore(b, li.children[1] || null);
			b.addEventListener('click', function () { var o = li.classList.toggle('is-open'); b.setAttribute('aria-expanded', o); });
		});
		$$('a', drawer).forEach(function (a) { a.addEventListener('click', function () { if (a.getAttribute('href') && a.getAttribute('href').charAt(0) === '#') { shut(); } }); });
		w.addEventListener('resize', function () { if (!burger.offsetParent && !drawer.hidden) { shut(); } });
	});

	reg('backtotop', function (el) {
		var b = $('.nitro-btt', el); if (!b) { return; }
		var off = parseInt(b.getAttribute('data-offset'), 10) || 400;
		F.onScroll(function (y) { b.hidden = y < off; });
		b.addEventListener('click', function () { if (w.NitroScroll) { w.NitroScroll.scrollTo(0); } else { w.scrollTo({ top: 0, behavior: 'smooth' }); } });
	});
})(window, document);
