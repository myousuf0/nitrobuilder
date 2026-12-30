/* NitroBuilder editor core: state, history, operations, REST, canvas rendering, drag & drop, inline editing. */
(function (w, d) {
	'use strict';
	const CFG = w.NitroConfig || {};
	const NE = (w.NE = {
		cfg: CFG,
		defs: {}, cats: {},
		els: [], page: { lenis: 'default', hide_title: true, bg_color: '', custom_css: '' },
		title: CFG.title || '', status: '', sel: null, device: 'desktop', dirty: false, saving: false,
		hist: [], hpos: -1, listeners: {}, drag: null,
	});

	/* ---------- tiny helpers ---------- */
	NE.h = function (tag, attrs, kids) {
		const e = d.createElement(tag);
		if (attrs) {
			Object.keys(attrs).forEach((k) => {
				const v = attrs[k];
				if (v == null || v === false) { return; }
				if (k === 'class') { e.className = v; } else if (k === 'text') { e.textContent = v; } else if (k === 'html') { e.innerHTML = v; } else if (k.slice(0, 2) === 'on') { e.addEventListener(k.slice(2), v); } else if (k === 'style' && typeof v === 'object') { Object.assign(e.style, v); } else { e.setAttribute(k, v === true ? '' : v); }
			});
		}
		(Array.isArray(kids) ? kids : kids == null ? [] : [kids]).forEach((c) => { if (c != null) { e.appendChild(typeof c === 'string' ? d.createTextNode(c) : c); } });
		return e;
	};
	NE.on = function (ev, fn) { (NE.listeners[ev] = NE.listeners[ev] || []).push(fn); };
	NE.emit = function (ev, a) { (NE.listeners[ev] || []).forEach((f) => { try { f(a); } catch (e) { console.error(e); } }); };
	NE.clone = (o) => JSON.parse(JSON.stringify(o));
	/** PHP encodes empty maps as []; make sure settings are always plain objects. */
	NE.fix = function (list) { (list || []).forEach((e) => { if (Array.isArray(e.settings)) { e.settings = {}; } if (e.children) { NE.fix(e.children); } }); return list; };
	NE.obj = (o) => (Array.isArray(o) ? {} : o || {});
	NE.uid = () => Math.random().toString(36).slice(2, 10);
	NE.debounce = function (fn, ms) { let t; return function () { const a = arguments; clearTimeout(t); t = setTimeout(() => fn.apply(null, a), ms); }; };
	NE.icon = function (name, size) {
		const s = (CFG.icons || {})[name];
		if (!s) { return ''; }
		const z = size || 18;
		return '<svg width="' + z + '" height="' + z + '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + s + '</svg>';
	};
	NE.toast = function (msg, type) {
		let box = d.getElementById('ne-toasts');
		if (!box) { box = NE.h('div', { id: 'ne-toasts', 'aria-live': 'polite' }); d.body.appendChild(box); }
		const t = NE.h('div', { class: 'ne-toast ' + (type || ''), text: msg }); box.appendChild(t);
		setTimeout(() => { t.classList.add('out'); setTimeout(() => t.remove(), 300); }, 2600);
	};

	/* ---------- REST ---------- */
	NE.api = function (path, method, body) {
		return fetch(CFG.rest + path, {
			method: method || 'GET',
			credentials: 'same-origin',
			headers: Object.assign({ 'X-WP-Nonce': CFG.nonce }, body ? { 'Content-Type': 'application/json' } : {}),
			body: body ? JSON.stringify(body) : undefined,
		}).then((r) => r.json().then((j) => { if (!r.ok) { throw new Error(j && j.message ? j.message : 'Request failed'); } return j; }));
	};

	/* ---------- tree ops ---------- */
	NE.find = function (id, list, parent) {
		list = list || NE.els;
		for (let i = 0; i < list.length; i++) {
			if (list[i].id === id) { return { el: list[i], list: list, index: i, parent: parent || null }; }
			if (list[i].children) { const r = NE.find(id, list[i].children, list[i]); if (r) { return r; } }
		}
		return null;
	};
	NE.def = (n) => NE.defs[n] || null;
	NE.defOf = (el) => (el.type === 'container' ? NE.defs.container : NE.defs[el.widget]) || { controls: [], defaults: {}, title: el.widget || 'Widget' };
	NE.make = function (kind, widget, preset) {
		if (kind === 'container') {
			const def = NE.defs.container;
			return { id: NE.uid(), type: 'container', settings: Object.assign({}, def ? NE.obj(NE.clone(def.defaults)) : {}, preset || {}), children: [] };
		}
		const df = NE.defs[widget];
		return { id: NE.uid(), type: 'widget', widget, settings: df ? NE.obj(NE.clone(df.defaults)) : {} };
	};
	NE.reid = function (el) { el.id = NE.uid(); (el.children || []).forEach(NE.reid); return el; };
	NE.isDesc = function (id, ofId) { const r = NE.find(ofId); return !!(r && r.el.children && NE.find(id, r.el.children)); };

	NE.commit = function (label) {
		NE.hist = NE.hist.slice(0, NE.hpos + 1);
		NE.hist.push(JSON.stringify({ els: NE.els, page: NE.page, label: label || '' }));
		if (NE.hist.length > 120) { NE.hist.shift(); }
		NE.hpos = NE.hist.length - 1;
		NE.dirty = true;
		NE.emit('change'); NE.render();
	};
	NE.restore = function () {
		const s = JSON.parse(NE.hist[NE.hpos]);
		NE.els = s.els; NE.page = s.page; NE.dirty = true;
		if (NE.sel && !NE.find(NE.sel)) { NE.sel = null; }
		NE.emit('change'); NE.emit('select'); NE.render();
	};
	NE.undo = function () { if (NE.hpos > 0) { NE.hpos--; NE.restore(); } };
	NE.redo = function () { if (NE.hpos < NE.hist.length - 1) { NE.hpos++; NE.restore(); } };

	NE.insert = function (el, parentId, index) {
		const list = parentId ? NE.find(parentId).el.children : NE.els;
		list.splice(index == null || index > list.length ? list.length : index, 0, el);
		NE.sel = el.id; NE.commit('Add ' + (el.widget || 'container')); NE.emit('select');
		return el;
	};
	NE.remove = function (id) {
		const r = NE.find(id); if (!r) { return; }
		r.list.splice(r.index, 1); if (NE.sel === id) { NE.sel = null; }
		NE.commit('Delete'); NE.emit('select');
	};
	NE.duplicate = function (id) {
		const r = NE.find(id); if (!r) { return; }
		const c = NE.reid(NE.clone(r.el)); r.list.splice(r.index + 1, 0, c); NE.sel = c.id; NE.commit('Duplicate'); NE.emit('select');
	};
	NE.move = function (id, parentId, index) {
		const r = NE.find(id); if (!r || id === parentId || (parentId && NE.isDesc(parentId, id))) { return; }
		const target = parentId ? NE.find(parentId).el.children : NE.els;
		r.list.splice(r.index, 1);
		if (target === r.list && r.index < index) { index--; }
		target.splice(Math.max(0, Math.min(index, target.length)), 0, r.el);
		NE.sel = id; NE.commit('Move'); NE.emit('select');
	};
	NE.wrap = function (id) { const r = NE.find(id); if (!r) { return; } const c = NE.make('container'); c.children = [r.el]; r.list.splice(r.index, 1, c); NE.sel = c.id; NE.commit('Wrap'); NE.emit('select'); };
	NE.select = function (id) { NE.sel = id; NE.emit('select'); };

	/** Set a value at a settings path (supports a.b.0.c). Pass commit=false while typing to skip history. */
	NE.setPath = function (obj, path, val) {
		const p = String(path).split('.'); let o = obj;
		for (let i = 0; i < p.length - 1; i++) { if (o[p[i]] == null || typeof o[p[i]] !== 'object') { o[p[i]] = /^\d+$/.test(p[i + 1]) ? [] : {}; } o = o[p[i]]; }
		o[p[p.length - 1]] = val;
	};
	NE.getPath = function (obj, path) { return String(path).split('.').reduce((o, k) => (o == null ? o : o[k]), obj); };
	NE.set = function (id, key, val, quiet) {
		const r = NE.find(id); if (!r) { return; }
		NE.setPath(r.el.settings, key, val);
		if (quiet) { NE.dirty = true; NE.renderSoft(); } else { NE.commit('Edit ' + key); }
	};

	/* ---------- clipboard ---------- */
	NE.copy = function (id) { const r = NE.find(id); if (r) { NE.clip = NE.clone(r.el); NE.toast('Copied'); } };
	NE.paste = function (id) {
		if (!NE.clip) { return; }
		const c = NE.reid(NE.fix([NE.clone(NE.clip)])[0]), r = id ? NE.find(id) : null;
		if (r && r.el.type === 'container') { r.el.children.push(c); } else if (r) { r.list.splice(r.index + 1, 0, c); } else { NE.els.push(c); }
		NE.sel = c.id; NE.commit('Paste'); NE.emit('select');
	};

	/* ---------- canvas ---------- */
	const C = (NE.canvas = { frame: null, doc: null, win: null, root: null, css: null, over: null, ready: false, token: 0, pending: false });

	NE.buildCanvas = function (host) {
		const f = NE.h('iframe', { id: 'ne-frame', title: 'Canvas' });
		host.appendChild(f); C.frame = f;
		const doc = f.contentDocument; C.doc = doc; C.win = f.contentWindow;
		doc.open();
		doc.write('<!doctype html><html class="nitro-editing"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">' +
			'<link rel="stylesheet" href="' + CFG.frontendCss + '"><link rel="stylesheet" href="' + CFG.canvasCss + '">' +
			'<style id="ne-vars"></style><link id="ne-fonts" rel="stylesheet" href=""><style id="ne-css"></style><style id="ne-page"></style></head>' +
			'<body><div class="nitro-page" id="ne-root"></div><div id="ne-ui"></div></body></html>');
		doc.close();
		C.root = doc.getElementById('ne-root'); C.css = doc.getElementById('ne-css'); C.ui = doc.getElementById('ne-ui');
		C.win.NitroCfg = { assets: '', gsap: '', st: '', lottie: '', rest: CFG.rest };
		const load = (src) => new Promise((ok) => { const s = doc.createElement('script'); s.src = src; s.onload = ok; s.onerror = ok; doc.body.appendChild(s); });
		load(CFG.frontendJs).then(() => Promise.all((CFG.moduleJs || []).map(load))).then(() => { C.ready = true; if (C.pending) { NE.render(); } });
		bindCanvas();
		NE.setDevice(NE.device);
	};

	NE.setDevice = function (dev) {
		NE.device = dev;
		if (!C.frame) { return; }
		const wd = { desktop: '100%', tablet: '820px', mobile: '390px' }[dev];
		C.frame.style.width = wd; C.frame.parentNode.setAttribute('data-device', dev);
		setTimeout(NE.placeOverlay, 320);
		NE.emit('device');
	};

	let rtoken = 0;
	NE.render = NE.debounce(function () { doRender(); }, 220);
	NE.renderSoft = NE.debounce(function () { doRender(); }, 450);

	function doRender() {
		if (!C.root) { return; }
		if (!C.ready) { C.pending = true; return; }
		const tok = ++rtoken;
		NE.emit('rendering', true);
		NE.api('render', 'POST', { post: CFG.postId, elements: NE.els }).then((r) => {
			if (tok !== rtoken) { return; }
			const win = C.win, sy = win.pageYOffset;
			C.doc.getElementById('ne-vars').textContent = r.vars || '';
			const fl = C.doc.getElementById('ne-fonts'); if (r.fonts && fl.getAttribute('href') !== r.fonts) { fl.setAttribute('href', r.fonts); }
			let css = ''; Object.keys(r.css || {}).forEach((k) => { const v = r.css[k]; css += typeof v === 'string' ? v : Object.keys(v).map((m) => v[m]).join(''); });
			C.css.textContent = css;
			C.doc.getElementById('ne-page').textContent = pageCss();
			C.root.innerHTML = r.html || '';
			C.root.classList.toggle('is-empty', !NE.els.length);
			markEmpty();
			try { win.NitroFront && win.NitroFront.init(C.root); } catch (e) { console.warn(e); }
			win.scrollTo(0, sy);
			NE.placeOverlay();
			NE.emit('rendering', false); NE.emit('rendered');
		}).catch((e) => { NE.toast(e.message, 'err'); NE.emit('rendering', false); });
	}
	function pageCss() {
		let c = ''; if (NE.page.bg_color) { c += 'body{background:' + NE.page.bg_color + '}'; }
		return c + (NE.page.custom_css || '').replace(/<\/?style[^>]*>/gi, '');
	}
	function markEmpty() {
		C.doc.querySelectorAll('.nitro-container[data-id]').forEach((n) => { const r = NE.find(n.getAttribute('data-id')); n.classList.toggle('ne-empty', !!(r && r.el.children && !r.el.children.length)); });
	}

	/* ---------- overlay (hover/selection box + toolbar), lives in iframe ---------- */
	function elOf(node) { return node && node.closest ? node.closest('[data-id]') : null; }
	function ensureOverlay() {
		if (C.over) { return; }
		const mk = (c) => C.doc.createElement('div');
		C.over = { hover: mk(), sel: mk(), bar: mk(), line: mk() };
		C.over.hover.className = 'ne-hover'; C.over.sel.className = 'ne-sel'; C.over.bar.className = 'ne-bar'; C.over.line.className = 'ne-line';
		[C.over.hover, C.over.sel, C.over.bar, C.over.line].forEach((n) => C.ui.appendChild(n));
		const b = (ico, tip, fn, extra) => { const x = C.doc.createElement('button'); x.type = 'button'; x.title = tip; x.innerHTML = NE.icon(ico, 14); x.className = extra || ''; x.addEventListener('click', (e) => { e.stopPropagation(); fn(); }); return x; };
		const grip = C.doc.createElement('span'); grip.className = 'ne-grip'; grip.draggable = true; grip.title = 'Drag to move'; grip.innerHTML = NE.icon('move', 14) || '⠿';
		grip.addEventListener('dragstart', (e) => { if (!NE.sel) { return; } NE.drag = { kind: 'move', id: NE.sel }; e.dataTransfer.setData('text/plain', 'nitro'); e.dataTransfer.effectAllowed = 'move'; C.doc.documentElement.classList.add('ne-dragging'); NE.emit('dragstart'); });
		grip.addEventListener('dragend', endDrag);
		C.over.label = C.doc.createElement('span'); C.over.label.className = 'ne-lbl';
		C.over.bar.append(grip, C.over.label,
			b('plus', 'Add container above', () => { const r = NE.find(NE.sel); if (r) { NE.insert(NE.make('container'), r.parent && r.parent.id, r.index); } }),
			b('copy', 'Duplicate', () => NE.duplicate(NE.sel)),
			b('layers', 'Wrap in container', () => NE.wrap(NE.sel)),
			b('trash', 'Delete', () => NE.remove(NE.sel), 'del'));
	}
	NE.placeOverlay = function () {
		if (!C.doc) { return; }
		ensureOverlay();
		const box = (n, id) => {
			const t = id && C.root.querySelector('[data-id="' + id + '"]');
			if (!t) { n.style.display = 'none'; return null; }
			const r = t.getBoundingClientRect(), s = C.win;
			Object.assign(n.style, { display: 'block', top: r.top + s.pageYOffset + 'px', left: r.left + s.pageXOffset + 'px', width: r.width + 'px', height: r.height + 'px' });
			return r;
		};
		const r = box(C.over.sel, NE.sel);
		if (r) {
			const bar = C.over.bar, rr = NE.find(NE.sel); bar.style.display = 'flex';
			C.over.label.textContent = rr ? NE.defOf(rr.el).title : '';
			bar.style.top = Math.max(2, r.top + C.win.pageYOffset - 28) + 'px'; bar.style.left = Math.max(2, r.left + C.win.pageXOffset) + 'px';
			bar.classList.toggle('is-container', !!(rr && rr.el.type === 'container'));
		} else { C.over.bar.style.display = 'none'; }
	};

	function bindCanvas() {
		const doc = C.doc;
		doc.addEventListener('mouseover', (e) => { ensureOverlay(); const el = elOf(e.target); const id = el && el.getAttribute('data-id'); const t = id && C.root.querySelector('[data-id="' + id + '"]'); if (!t || id === NE.sel) { C.over.hover.style.display = 'none'; return; } const r = t.getBoundingClientRect(); Object.assign(C.over.hover.style, { display: 'block', top: r.top + C.win.pageYOffset + 'px', left: r.left + C.win.pageXOffset + 'px', width: r.width + 'px', height: r.height + 'px' }); });
		doc.addEventListener('mouseleave', () => { if (C.over) { C.over.hover.style.display = 'none'; } });
		doc.addEventListener('click', (e) => {
			if (e.target.closest('#ne-ui')) { return; }
			const a = e.target.closest('a'); if (a) { e.preventDefault(); }
			if (e.target.closest('[contenteditable=true]')) { return; }
			const el = elOf(e.target);
			if (el) { NE.select(el.getAttribute('data-id')); } else { NE.select(null); }
		}, true);
		doc.addEventListener('submit', (e) => e.preventDefault(), true);
		doc.addEventListener('dblclick', (e) => { const t = e.target.closest('[data-nitro-edit]'); if (t) { startInline(t); } });
		C.win.addEventListener('scroll', NE.debounce(NE.placeOverlay, 10), { passive: true });
		C.win.addEventListener('resize', NE.placeOverlay);
		doc.addEventListener('keydown', (e) => NE.emit('key', e));
		doc.addEventListener('dragover', onDragOver); doc.addEventListener('drop', onDrop); doc.addEventListener('dragleave', (e) => { if (!e.relatedTarget) { hideLine(); } });
		NE.on('select', NE.placeOverlay);
	}

	/* ---------- inline editing ---------- */
	function startInline(t) {
		const host = elOf(t); if (!host) { return; }
		const id = host.getAttribute('data-id'), path = t.getAttribute('data-nitro-edit'), rich = t.hasAttribute('data-nitro-rich');
		NE.select(id);
		t.contentEditable = 'true'; t.focus();
		const sel = C.win.getSelection(); const rg = C.doc.createRange(); rg.selectNodeContents(t); rg.collapse(false); sel.removeAllRanges(); sel.addRange(rg);
		const done = () => {
			t.removeEventListener('blur', done); t.removeAttribute('contenteditable');
			const val = rich ? t.innerHTML : t.innerText.replace(/\n+$/, '');
			if (val !== NE.getPath(NE.find(id).el.settings, path)) { NE.set(id, path, val); }
		};
		t.addEventListener('blur', done);
		t.addEventListener('keydown', (e) => { if (e.key === 'Escape' || (e.key === 'Enter' && !rich)) { e.preventDefault(); t.blur(); } e.stopPropagation(); if ((e.ctrlKey || e.metaKey) && !'sSzZ'.includes(e.key)) { return; } });
		t.addEventListener('paste', (e) => { if (!rich) { e.preventDefault(); const tx = (e.clipboardData || w.clipboardData).getData('text/plain'); C.doc.execCommand('insertText', false, tx); } });
	}

	/* ---------- drag & drop ---------- */
	NE.startDragNew = function (e, widget, preset) {
		NE.drag = { kind: 'new', widget, preset };
		e.dataTransfer.setData('text/plain', 'nitro'); e.dataTransfer.effectAllowed = 'copy';
		if (C.doc) { C.doc.documentElement.classList.add('ne-dragging'); }
	};
	function endDrag() { NE.drag = null; hideLine(); if (C.doc) { C.doc.documentElement.classList.remove('ne-dragging'); } NE.emit('dragend'); }
	NE.endDrag = endDrag;
	function hideLine() { if (C.over) { C.over.line.style.display = 'none'; } C.drop = null; }

	/** Work out where a drop at pointer (x,y) would land. */
	function target(e) {
		let el = elOf(e.target);
		if (!el) {
			// Below content or between: append at root end.
			return { parent: null, index: NE.els.length, rect: lastRect(), mode: 'end' };
		}
		let id = el.getAttribute('data-id'), r = NE.find(id);
		if (!r) { return null; }
		if (NE.drag && NE.drag.kind === 'move' && (id === NE.drag.id || NE.isDesc(id, NE.drag.id))) { return null; }
		const rect = el.getBoundingClientRect();
		if (r.el.type === 'container') {
			const kids = Array.prototype.filter.call(el.children, (c) => c.hasAttribute('data-id'));
			const row = C.win.getComputedStyle(el).flexDirection.indexOf('row') === 0;
			// Edge zones place the item beside the container instead of inside it.
			const edge = row ? Math.min(14, rect.width * 0.1) : Math.min(14, rect.height * 0.12);
			const pos = row ? e.clientX - rect.left : e.clientY - rect.top, size = row ? rect.width : rect.height;
			if (r.parent !== undefined && (pos < edge || pos > size - edge) && kids.length) {
				return { parent: r.parent && r.parent.id, index: r.index + (pos < edge ? 0 : 1), rect, mode: 'edge', row: !row, outer: true };
			}
			if (!kids.length) { return { parent: id, index: 0, rect, mode: 'in' }; }
			let idx = kids.length, mark = null;
			for (let i = 0; i < kids.length; i++) { const kr = kids[i].getBoundingClientRect(); const mid = row ? kr.left + kr.width / 2 : kr.top + kr.height / 2; if ((row ? e.clientX : e.clientY) < mid) { idx = i; mark = kr; break; } }
			const lr = kids[kids.length - 1].getBoundingClientRect();
			return { parent: id, index: idx, rect: mark || lr, mode: mark ? 'before' : 'after', row };
		}
		// Widget: before/after depending on pointer vs its midpoint, in the axis of its parent.
		const prow = r.parent ? C.win.getComputedStyle(el.parentNode).flexDirection.indexOf('row') === 0 : false;
		const after = prow ? e.clientX > rect.left + rect.width / 2 : e.clientY > rect.top + rect.height / 2;
		return { parent: r.parent && r.parent.id, index: r.index + (after ? 1 : 0), rect, mode: after ? 'after' : 'before', row: prow };
	}
	function lastRect() { const n = C.root.lastElementChild; return n ? n.getBoundingClientRect() : C.root.getBoundingClientRect(); }

	function onDragOver(e) {
		if (!NE.drag) { return; }
		e.preventDefault(); e.dataTransfer.dropEffect = NE.drag.kind === 'move' ? 'move' : 'copy';
		const t = target(e); ensureOverlay();
		if (!t) { hideLine(); return; }
		C.drop = t;
		const L = C.over.line, s = C.win, r = t.rect;
		L.style.display = 'block';
		if (t.mode === 'in') { Object.assign(L.style, { top: r.top + s.pageYOffset + 6 + 'px', left: r.left + s.pageXOffset + 6 + 'px', width: r.width - 12 + 'px', height: '4px' }); return; }
		const horiz = t.row === true ? false : true; // row layout → vertical line between items.
		const before = t.mode === 'before' || (t.mode === 'edge' && t.index <= (NE.find(t.parent || '') || { index: 0 }).index);
		if (horiz) { Object.assign(L.style, { top: (before ? r.top : r.bottom) + s.pageYOffset - 2 + 'px', left: r.left + s.pageXOffset + 'px', width: r.width + 'px', height: '4px' }); } else { Object.assign(L.style, { top: r.top + s.pageYOffset + 'px', left: (before ? r.left : r.right) + s.pageXOffset - 2 + 'px', width: '4px', height: r.height + 'px' }); }
	}
	function onDrop(e) {
		if (!NE.drag) { return; }
		e.preventDefault();
		const t = C.drop || target(e), dr = NE.drag; endDrag();
		if (!t) { return; }
		if (dr.kind === 'move') { NE.move(dr.id, t.parent, t.index); return; }
		let el;
		if (dr.widget === 'container') { el = NE.make('container', null, dr.preset); } else if (dr.widget === '__template') { el = null; NE.insertTemplate(dr.data, t.parent, t.index); return; } else {
			el = NE.make('widget', dr.widget);
			// A widget dropped at root level gets a container so layout is always valid.
			if (!t.parent) { const c = NE.make('container'); c.children = [el]; NE.insert(c, null, t.index); NE.select(el.id); return; }
		}
		NE.insert(el, t.parent, t.index);
	}
	NE.insertTemplate = function (data, parentId, index) {
		const items = NE.fix(NE.clone(Array.isArray(data) ? data : [data])); items.forEach(NE.reid);
		const list = parentId ? NE.find(parentId).el.children : NE.els, at = index == null ? list.length : index;
		list.splice.apply(list, [at, 0].concat(items)); NE.sel = items[0] && items[0].id; NE.commit('Insert template'); NE.emit('select');
	};
	NE.addByClick = function (widget, preset) {
		const sel = NE.sel && NE.find(NE.sel);
		if (widget === 'container') { NE.insert(NE.make('container', null, preset), sel && sel.el.type === 'container' ? sel.el.id : sel && sel.parent ? sel.parent.id : null, sel && sel.el.type !== 'container' ? sel.index + 1 : null); return; }
		const el = NE.make('widget', widget);
		if (sel && sel.el.type === 'container') { NE.insert(el, sel.el.id); } else if (sel && sel.parent) { NE.insert(el, sel.parent.id, sel.index + 1); } else if (NE.els.length) { const last = NE.els[NE.els.length - 1]; NE.insert(el, last.id); } else { const c = NE.make('container'); c.children = [el]; NE.insert(c, null, 0); NE.select(el.id); }
	};

	/* ---------- save / load ---------- */
	NE.load = function () {
		return Promise.all([NE.api('widgets'), NE.api('document/' + CFG.postId)]).then((a) => {
			NE.defs = a[0].widgets; NE.cats = a[0].categories;
			NE.els = NE.fix(a[1].elements || []); NE.page = Object.assign(NE.page, a[1].page || {}); NE.title = a[1].title; NE.status = a[1].status; NE.link = a[1].link;
			NE.hist = [JSON.stringify({ els: NE.els, page: NE.page, label: 'Open' })]; NE.hpos = 0; NE.dirty = false;
		});
	};
	NE.save = function (mode) {
		if (NE.saving) { return Promise.resolve(); }
		NE.saving = true; NE.emit('saving', mode);
		return NE.api('document/' + CFG.postId, 'POST', { elements: NE.els, page: NE.page, title: NE.title, mode: mode || 'draft' }).then((r) => {
			NE.saving = false; NE.dirty = false; NE.status = r.status; NE.previewUrl = r.preview; NE.link = r.link;
			NE.emit('saved', r); return r;
		}).catch((e) => { NE.saving = false; NE.emit('saved', null); NE.toast(e.message, 'err'); throw e; });
	};
	w.addEventListener('beforeunload', (e) => { if (NE.dirty) { e.preventDefault(); e.returnValue = ''; } });
	setInterval(() => { if (NE.dirty && !NE.saving && NE.status !== 'publish') { NE.save('draft').catch(() => {}); } }, 45000);
})(window, document);
