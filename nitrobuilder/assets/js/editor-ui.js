/* NitroBuilder editor UI: shell, widget panel, inspector, navigator, template library, settings, shortcuts, boot. */
(function (w, d) {
	'use strict';
	const NE = w.NE, h = NE.h, CFG = NE.cfg;
	const store = {
		get(k, f) { try { const v = localStorage.getItem('nitro_' + k); return v == null ? f : v; } catch (e) { return f; } },
		set(k, v) { try { localStorage.setItem('nitro_' + k, v); } catch (e) { /* private mode */ } },
	};

	/* ---------- modal ---------- */
	NE.modal = function (title, body, opts) {
		opts = opts || {};
		const prev = d.activeElement;
		const bd = h('div', { class: 'ne-modal-bd' }), box = h('div', { class: 'ne-modal' + (opts.wide ? ' wide' : ''), role: 'dialog', 'aria-modal': 'true', 'aria-label': title });
		const close = () => { d.removeEventListener('keydown', esc, true); bd.remove(); if (prev && prev.focus) { prev.focus(); } if (opts.onclose) { opts.onclose(); } };
		const esc = (e) => { if (e.key === 'Escape') { e.stopPropagation(); close(); } };
		box.append(h('header', {}, [h('strong', { text: title }), h('button', { type: 'button', class: 'ne-x', html: '&times;', 'aria-label': 'Close', onclick: close })]), h('div', { class: 'ne-modal-body' }, [body]));
		bd.appendChild(box); bd.addEventListener('mousedown', (e) => { if (e.target === bd) { close(); } });
		d.addEventListener('keydown', esc, true); d.body.appendChild(bd);
		return close;
	};

	const btn = (ico, tip, fn, cls, label) => h('button', { type: 'button', class: 'ne-ib ' + (cls || ''), title: tip, 'aria-label': tip, onclick: fn, html: (ico ? NE.icon(ico, 18) : '') + (label ? '<span>' + label + '</span>' : '') });

	/* ---------- app shell ---------- */
	const UI = (NE.ui = {});
	function build() {
		const app = d.getElementById('nitro-app'); app.innerHTML = '';
		const theme = store.get('theme', w.matchMedia && w.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
		d.documentElement.setAttribute('data-ne-theme', theme);

		UI.title = h('input', { class: 'ne-title', value: NE.title, 'aria-label': 'Title' });
		UI.title.addEventListener('input', () => { NE.title = UI.title.value; NE.dirty = true; UI.status(); });
		UI.devs = ['desktop', 'tablet', 'mobile'].map((x) => { const b = btn({ desktop: 'monitor', tablet: 'tablet', mobile: 'smartphone' }[x], x[0].toUpperCase() + x.slice(1), () => NE.setDevice(x), 'dev'); b.dataset.dev = x; return b; });
		UI.undoB = btn('undo', 'Undo (Ctrl+Z)', NE.undo); UI.redoB = btn('redo', 'Redo (Ctrl+Shift+Z)', NE.redo);
		UI.stat = h('span', { class: 'ne-stat' });
		UI.saveB = h('button', { type: 'button', class: 'ne-btn', onclick: () => doSave('draft') }, ['Save']);
		UI.pubB = h('button', { type: 'button', class: 'ne-btn primary', onclick: () => doSave('publish') }, ['Publish']);
		const top = h('header', { class: 'ne-top' }, [
			h('a', { class: 'ne-ib ne-exit', href: CFG.exitUrl, title: 'Exit to WordPress', html: NE.icon('arrow-left', 18) }),
			h('span', { class: 'ne-logo', html: '<b>Nitro</b>Builder' }),
			UI.title,
			h('div', { class: 'ne-spacer' }),
			h('div', { class: 'ne-devs', role: 'group', 'aria-label': 'Device' }, UI.devs),
			h('div', { class: 'ne-spacer' }),
			UI.undoB, UI.redoB,
			btn('layers', 'Template library', openLibrary), btn('settings', 'Settings', openSettings),
			btn(theme === 'dark' ? 'sun' : 'moon', 'Dark / light mode', (e) => { const t = d.documentElement.getAttribute('data-ne-theme') === 'dark' ? 'light' : 'dark'; d.documentElement.setAttribute('data-ne-theme', t); store.set('theme', t); e.currentTarget.innerHTML = NE.icon(t === 'dark' ? 'sun' : 'moon', 18); }, 'theme'),
			UI.stat,
			btn('eye', 'Preview', doPreview, '', 'Preview'), UI.saveB, UI.pubB,
		]);

		UI.left = h('aside', { class: 'ne-left' });
		UI.stage = h('main', { class: 'ne-stage' }, [h('div', { class: 'ne-stage-in' })]);
		UI.right = h('aside', { class: 'ne-right' });
		UI.empty = h('div', { class: 'ne-empty-canvas' }, [h('p', { text: 'Drag a widget here, or start with a container.' }), h('button', { type: 'button', class: 'ne-btn primary', onclick: () => { NE.insert(NE.make('container'), null, 0); }, text: '+ Add container' }), h('button', { type: 'button', class: 'ne-btn', onclick: openLibrary, text: 'Browse templates' })]);
		UI.stage.appendChild(UI.empty);
		app.append(top, h('div', { class: 'ne-main' }, [UI.left, UI.stage, UI.right]));
		UI.splitter(UI.left, 'l'); UI.splitter(UI.right, 'r');

		NE.buildCanvas(UI.stage.firstChild);
		leftPanel(); inspector();
		UI.status(); syncDevice(); syncHistory();
	}

	UI.splitter = function (panel, side) {
		const wv = parseInt(store.get('w' + side, 0), 10); if (wv) { panel.style.width = wv + 'px'; }
		const g = h('div', { class: 'ne-split ' + side }); panel.appendChild(g);
		g.addEventListener('pointerdown', (e) => {
			e.preventDefault(); g.setPointerCapture(e.pointerId); const sx = e.clientX, sw = panel.offsetWidth; d.body.classList.add('ne-resizing');
			const mv = (ev) => { const nw = Math.max(240, Math.min(560, sw + (side === 'l' ? ev.clientX - sx : sx - ev.clientX))); panel.style.width = nw + 'px'; };
			const up = () => { g.removeEventListener('pointermove', mv); g.removeEventListener('pointerup', up); d.body.classList.remove('ne-resizing'); store.set('w' + side, panel.offsetWidth); NE.placeOverlay(); };
			g.addEventListener('pointermove', mv); g.addEventListener('pointerup', up);
		});
	};

	UI.status = function () {
		UI.stat.textContent = NE.saving ? 'Saving…' : NE.dirty ? 'Unsaved changes' : NE.status === 'publish' ? 'Published' : NE.status === 'pending' ? 'Pending review' : 'Draft';
		UI.stat.className = 'ne-stat' + (NE.dirty ? ' dirty' : '');
	};
	function syncDevice() { UI.devs.forEach((b) => b.classList.toggle('on', b.dataset.dev === NE.device)); }
	function syncHistory() { UI.undoB.disabled = NE.hpos <= 0; UI.redoB.disabled = NE.hpos >= NE.hist.length - 1; UI.empty.style.display = NE.els.length ? 'none' : ''; }

	function doSave(mode) {
		return NE.save(mode).then((r) => { if (r) { NE.toast(mode === 'publish' ? CFG.i18n.published : CFG.i18n.saved, 'ok'); } return r; }).catch(() => {});
	}
	function doPreview() {
		const win = w.open('', '_blank'); if (win) { win.document.title = 'Preview…'; }
		NE.save('draft').then((r) => { if (r && r.preview) { if (win) { win.location.href = r.preview; } else { w.open(r.preview, '_blank'); } } else if (win) { win.close(); } }).catch(() => { if (win) { win.close(); } });
	}

	/* ---------- left: widgets + navigator ---------- */
	function leftPanel() {
		const tabs = h('div', { class: 'ne-tabs' }), body = h('div', { class: 'ne-left-body' });
		const mk = (id, label, fn) => { const b = h('button', { type: 'button', text: label, onclick: () => show(id) }); b.dataset.id = id; tabs.appendChild(b); return fn; };
		const views = { widgets: mk('widgets', 'Widgets', widgetsView), navigator: mk('navigator', 'Navigator', navigatorView) };
		let cur = 'widgets';
		function show(id) { cur = id; Array.prototype.forEach.call(tabs.children, (b) => b.classList.toggle('on', b.dataset.id === id)); body.innerHTML = ''; body.appendChild(views[id]()); }
		UI.left.prepend(tabs, body); show('widgets');
		NE.on('change', () => { if (cur === 'navigator') { show('navigator'); } });
		NE.on('select', () => { if (cur === 'navigator') { show('navigator'); } });
		UI.showLeft = show;
	}

	const CONTAINER_PRESETS = [
		{ id: 'container', title: 'Container', icon: 'grid', make: () => NE.make('container') },
		{ id: 'row', title: 'Row (flex)', icon: 'list', make: () => NE.make('container', null, { direction: 'row' }) },
		{ id: 'cols2', title: '2 Columns', icon: 'layers', make: () => { const c = NE.make('container', null, { direction: 'row' }); c.children = [NE.make('container'), NE.make('container')]; return c; } },
		{ id: 'cols3', title: '3 Columns', icon: 'layers', make: () => { const c = NE.make('container', null, { direction: 'row' }); c.children = [NE.make('container'), NE.make('container'), NE.make('container')]; return c; } },
		{ id: 'boxed', title: 'Boxed Section', icon: 'home', make: () => NE.make('container', null, { content_width: 'boxed' }) },
	];

	function tile(opts) {
		const t = h('div', { class: 'ne-tile' + (opts.off ? ' off' : ''), draggable: opts.off ? null : 'true', tabindex: 0, role: 'button', title: opts.off ? 'Requires ' + opts.req : opts.title, 'aria-label': opts.title }, [h('span', { class: 'ne-tile-i', html: NE.icon(opts.icon, 22) || '<svg width="22" height="22" viewBox="0 0 24 24"><rect x="4" y="4" width="16" height="16" rx="3" fill="none" stroke="currentColor" stroke-width="2"/></svg>' }), h('span', { class: 'ne-tile-t', text: opts.title })]);
		if (!opts.off) {
			t.addEventListener('dragstart', opts.drag); t.addEventListener('dragend', () => NE.endDrag());
			t.addEventListener('click', opts.click); t.addEventListener('keydown', (e) => { if (e.key === 'Enter') { opts.click(); } });
		} else { t.appendChild(h('small', { class: 'ne-req', text: opts.req })); }
		return t;
	}

	function widgetsView() {
		const root = h('div', { class: 'ne-widgets' }), q = h('input', { type: 'search', class: 'ne-search', placeholder: 'Search ' + Object.keys(NE.defs).length + ' widgets…', 'aria-label': 'Search widgets' });
		const list = h('div', { class: 'ne-wlist' });
		const open = JSON.parse(store.get('cats', '{"layout":1,"basic":1}'));
		function draw() {
			const term = q.value.trim().toLowerCase(); list.innerHTML = '';
			const catKeys = ['layout_blocks'].concat(Object.keys(NE.cats));
			// Layout presets
			if (!term || 'container row column section layout'.indexOf(term) > -1) {
				const g = group('layout_blocks', 'Containers & Layout', CONTAINER_PRESETS.map((p) => tile({ title: p.title, icon: p.icon, click: () => { const el = p.make(); const sel = NE.sel && NE.find(NE.sel); const pid = sel ? (sel.el.type === 'container' ? sel.el.id : sel.parent && sel.parent.id) : null; NE.insert(el, pid || null); }, drag: (e) => { NE.startDragNew(e, '__template'); NE.drag.data = [p.make()]; } })), true);
				list.appendChild(g);
			}
			catKeys.slice(1).forEach((k) => {
				const defs = Object.keys(NE.defs).map((n) => NE.defs[n]).filter((x) => x.category === k && x.name !== 'container' && (!term || (x.title + ' ' + x.name + ' ' + (x.keywords || '')).toLowerCase().indexOf(term) > -1));
				if (!defs.length) { return; }
				defs.sort((a, b) => a.title.localeCompare(b.title));
				list.appendChild(group(k, NE.cats[k] + ' · ' + defs.length, defs.map((x) => tile({ title: x.title, icon: x.icon, off: !x.available, req: x.requires, click: () => NE.addByClick(x.name), drag: (e) => NE.startDragNew(e, x.name) })), !!term));
			});
			if (!list.children.length) { list.appendChild(h('p', { class: 'ne-empty', text: 'No widgets match.' })); }
		}
		function group(key, label, tiles, force) {
			const isOpen = force || open[key], g = h('section', { class: 'ne-wgroup' + (isOpen ? ' open' : '') }, [h('header', { tabindex: 0, role: 'button', 'aria-expanded': String(!!isOpen) }, [h('span', { text: label }), h('i', { class: 'ne-caret' })]), h('div', { class: 'ne-wgrid' }, tiles)]);
			const tg = () => { g.classList.toggle('open'); open[key] = g.classList.contains('open') ? 1 : 0; store.set('cats', JSON.stringify(open)); g.firstChild.setAttribute('aria-expanded', !!open[key]); };
			g.firstChild.addEventListener('click', tg); g.firstChild.addEventListener('keydown', (e) => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); tg(); } });
			return g;
		}
		q.addEventListener('input', NE.debounce(draw, 120)); root.append(q, list); draw(); return root;
	}

	function navigatorView() {
		const root = h('div', { class: 'ne-nav' });
		if (!NE.els.length) { root.appendChild(h('p', { class: 'ne-empty', text: 'Nothing on the page yet.' })); return root; }
		let dragId = null;
		function row(el, depth, parent) {
			const def = NE.defOf(el), kids = el.children || [];
			const open = NE.navClosed && NE.navClosed[el.id] ? false : true;
			const r = h('div', { class: 'ne-nrow' + (NE.sel === el.id ? ' on' : ''), style: { paddingLeft: 8 + depth * 14 + 'px' }, draggable: 'true', tabindex: 0, 'data-id': el.id }, [
				kids.length ? h('i', { class: 'ne-ncaret' + (open ? ' open' : ''), onclick: (e) => { e.stopPropagation(); NE.navClosed = NE.navClosed || {}; NE.navClosed[el.id] = open; UI.showLeft('navigator'); } }) : h('i', { class: 'ne-ncaret none' }),
				h('span', { class: 'ne-nico', html: NE.icon(el.type === 'container' ? 'grid' : def.icon, 14) }), h('span', { class: 'ne-nt', text: def.title }),
				h('span', { class: 'ne-nbtns' }, [h('button', { type: 'button', title: 'Duplicate', html: NE.icon('copy', 13), onclick: (e) => { e.stopPropagation(); NE.duplicate(el.id); } }), h('button', { type: 'button', title: 'Delete', html: NE.icon('trash', 13), onclick: (e) => { e.stopPropagation(); NE.remove(el.id); } })])]);
			r.addEventListener('click', () => NE.select(el.id));
			r.addEventListener('keydown', (e) => { if (e.key === 'Enter') { NE.select(el.id); } });
			r.addEventListener('dragstart', (e) => { dragId = el.id; e.dataTransfer.setData('text/plain', 'n'); e.dataTransfer.effectAllowed = 'move'; });
			r.addEventListener('dragover', (e) => { if (!dragId || dragId === el.id || NE.isDesc(el.id, dragId)) { return; } e.preventDefault(); const z = zone(e, r, el); r.dataset.zone = z; });
			r.addEventListener('dragleave', () => { delete r.dataset.zone; });
			r.addEventListener('drop', (e) => { e.preventDefault(); const z = zone(e, r, el); delete r.dataset.zone; if (!dragId) { return; } const id = dragId; dragId = null; const t = NE.find(el.id); if (z === 'in') { NE.move(id, el.id, el.children.length); } else { NE.move(id, parent && parent.id, t.index + (z === 'after' ? 1 : 0)); } });
			const frag = h('div', {}, [r]);
			if (kids.length && open) { kids.forEach((c) => frag.appendChild(row(c, depth + 1, el))); }
			return frag;
		}
		function zone(e, r, el) { const b = r.getBoundingClientRect(), y = (e.clientY - b.top) / b.height; if (el.type === 'container') { return y < 0.25 ? 'before' : y > 0.75 ? 'after' : 'in'; } return y < 0.5 ? 'before' : 'after'; }
		NE.els.forEach((el) => root.appendChild(row(el, 0, null)));
		return root;
	}

	/* ---------- right: inspector ---------- */
	let tab = 'content';
	function inspector() {
		draw();
		NE.on('select', draw);
		NE.on('device', () => { if (NE.sel) { draw(true); } syncDevice(); });
	}
	function draw(keepScroll) {
		const body = UI.right.querySelector('.ne-ins-body'), st = body && keepScroll ? body.scrollTop : 0;
		Array.prototype.slice.call(UI.right.children).forEach((c) => { if (!c.classList.contains('ne-split')) { c.remove(); } });
		const r = NE.sel && NE.find(NE.sel);
		if (!r) { UI.right.prepend(pageInspector()); return; }
		const el = r.el, def = NE.defOf(el), controls = def.controls || [], ck = NE.ctl.condKeys(controls);
		const fieldType = {}; controls.forEach((f) => { fieldType[f.key] = f.type; });
		const ctx = {
			get: (k) => NE.getPath(el.settings, k),
			set: (k, v, quiet, struct) => { NE.set(el.id, k, v, quiet); if (!quiet && (struct || ck[k])) { draw(true); } },
			refresh: () => draw(true),
		};
		const head = h('div', { class: 'ne-ins-head' }, [h('span', { class: 'ne-ins-ico', html: NE.icon(el.type === 'container' ? 'grid' : def.icon, 20) }), h('div', {}, [h('strong', { text: def.title }), h('small', { text: el.type === 'container' ? 'Container' : def.category })]),
			h('span', { class: 'ne-spacer' }), btn('copy', 'Copy', () => NE.copy(el.id)), btn('trash', 'Delete', () => NE.remove(el.id))]);
		const tabs = h('div', { class: 'ne-tabs' }, ['content', 'style', 'advanced'].map((t) => h('button', { type: 'button', class: tab === t ? 'on' : '', text: t[0].toUpperCase() + t.slice(1), onclick: () => { tab = t; draw(); } })));
		const bodyEl = h('div', { class: 'ne-ins-body' }, [NE.ctl.panel(controls, tab, ctx)]);
		UI.right.prepend(head, tabs, bodyEl); bodyEl.scrollTop = st;
	}
	function pageInspector() {
		const wrap = h('div', { class: 'ne-ins-body' }), P = NE.page;
		const ctx = { get: (k) => P[k], set: (k, v, q) => { P[k] = v; if (q) { NE.dirty = true; NE.renderSoft(); UI.status(); } else { NE.commit('Page'); } }, refresh: () => {} };
		const F = [
			{ key: 'lenis', type: 'select', label: 'Smooth scroll (Lenis) on this page', options: { default: 'Site default', on: 'Force on', off: 'Force off' }, help: 'Overrides the global NitroBuilder setting.' },
			{ key: 'hide_title', type: 'switch', label: 'Hide theme page title' },
			{ key: 'bg_color', type: 'color', label: 'Page background' },
			{ key: 'custom_css', type: 'code', label: 'Page CSS', help: 'Use .nitro-page as the scope.' },
		];
		wrap.append(h('div', { class: 'ne-ins-head' }, [h('strong', { text: 'Page settings' })]), h('p', { class: 'ne-hint', text: 'Select an element on the canvas to edit it. Double-click text to edit inline.' }));
		if (!CFG.isTemplate) {
			F.unshift({ key: 'layout', type: 'select', label: 'Page layout', options: { default: 'Theme default', full: 'Full width (keep theme header/footer)', canvas: 'Canvas (no theme header/footer)' }, help: 'Canvas gives a blank page, ideal for landing pages.' });
		} else if (CFG.tplType === 'header') {
			F.unshift({ key: 'hdr_sticky', type: 'switch', label: 'Sticky header' }, { key: 'hdr_overlay', type: 'switch', label: 'Transparent / overlay on content' }, { key: 'hdr_hide', type: 'switch', label: 'Hide on scroll down' });
		}
		F.forEach((f) => wrap.appendChild(NE.ctl.field(f, ctx)));
		if (CFG.isTemplate && (CFG.tplType === 'header' || CFG.tplType === 'footer')) { wrap.appendChild(h('button', { type: 'button', class: 'ne-btn', text: 'Display conditions…', onclick: openConditions })); }
		return wrap;
	}

	function openConditions() {
		const rows = (CFG.conditions || []).map((c) => Object.assign({}, c)), box = h('div', { class: 'ne-conds' });
		const paint = () => {
			box.innerHTML = '';
			rows.forEach((c, i) => {
				const t = h('select', {}, [['include', 'Include'], ['exclude', 'Exclude']].map((o) => h('option', { value: o[0], text: o[1], selected: c.type === o[0] ? true : null })));
				const r = h('select', {}, Object.keys(CFG.rules || {}).map((k) => h('option', { value: k, text: CFG.rules[k], selected: c.rule === k ? true : null })));
				const v = h('input', { type: 'text', value: c.value || '', placeholder: 'IDs / language' });
				t.onchange = () => { c.type = t.value; }; r.onchange = () => { c.rule = r.value; }; v.oninput = () => { c.value = v.value; };
				box.appendChild(h('div', { class: 'ne-cond' }, [t, r, v, h('button', { type: 'button', class: 'ne-btn', text: '×', onclick: () => { rows.splice(i, 1); paint(); } })]));
			});
			box.appendChild(h('button', { type: 'button', class: 'ne-btn', text: '+ Add condition', onclick: () => { rows.push({ type: 'include', rule: 'all', value: '' }); paint(); } }));
		};
		paint();
		let close;
		const sv = h('button', { type: 'button', class: 'ne-btn primary', text: 'Save conditions', onclick: () => NE.api('theme/templates/' + CFG.postId, 'POST', { conditions: rows }).then(() => { CFG.conditions = rows; close(); NE.toast('Saved', 'ok'); }).catch((e) => NE.toast(e.message, 'err')) });
		close = NE.modal('Display conditions', h('div', {}, [box, sv]));
	}

	/* ---------- template library ---------- */
	function openLibrary() {
		const body = h('div', { class: 'ne-lib' }), grid = h('div', { class: 'ne-lib-grid' });
		let close, mode = 'library', data = { library: null, mine: null }, cat = '';
		const tabs = h('div', { class: 'ne-tabs' }), cats = h('div', { class: 'ne-chips' });
		['library', 'mine'].forEach((m) => tabs.appendChild(h('button', { type: 'button', class: m === mode ? 'on' : '', text: m === 'library' ? 'Ready-made' : 'My templates', onclick: () => { mode = m; Array.prototype.forEach.call(tabs.children, (b, i) => b.classList.toggle('on', ['library', 'mine'][i] === m)); load(); } })));
		const save = h('button', { type: 'button', class: 'ne-btn', text: 'Save ' + (NE.sel ? 'selection' : 'page') + ' as template', onclick: () => {
			const t = prompt('Template name', NE.title || 'My section'); if (!t) { return; }
			const els = NE.sel ? [NE.find(NE.sel).el] : NE.els;
			NE.api('templates', 'POST', { title: t, type: NE.sel ? 'section' : 'page', elements: els }).then((r) => { data.mine = r.templates; NE.toast('Template saved', 'ok'); if (mode === 'mine') { paint(); } }).catch((e) => NE.toast(e.message, 'err'));
		} });
		body.append(h('div', { class: 'ne-lib-top' }, [tabs, h('span', { class: 'ne-spacer' }), save]), cats, grid);
		function load() {
			grid.innerHTML = '<p class="ne-empty">Loading…</p>';
			const p = mode === 'library' ? (data.library ? Promise.resolve(data.library) : NE.api('library').then((r) => (data.library = r))) : (data.mine ? Promise.resolve(data.mine) : NE.api('templates').then((r) => (data.mine = r.templates)));
			p.then(paint).catch((e) => { grid.innerHTML = ''; grid.appendChild(h('p', { class: 'ne-empty', text: e.message })); });
		}
		function paint() {
			const list = (mode === 'library' ? data.library : data.mine) || [];
			const set = {}; list.forEach((t) => { set[t.category || t.type || 'section'] = 1; });
			cats.innerHTML = ''; ['', ...Object.keys(set)].forEach((c) => cats.appendChild(h('button', { type: 'button', class: cat === c ? 'on' : '', text: c || 'All', onclick: () => { cat = c; paint(); } })));
			grid.innerHTML = '';
			const shown = list.filter((t) => !cat || (t.category || t.type || 'section') === cat);
			if (!shown.length) { grid.appendChild(h('p', { class: 'ne-empty', text: mode === 'mine' ? 'No saved templates yet. Select a section and click “Save selection as template”.' : 'No templates.' })); return; }
			shown.forEach((t) => {
				const els = t.elements || t.data || [];
				const card = h('div', { class: 'ne-card' }, [h('div', { class: 'ne-card-pv', html: NE.icon(t.icon || 'layers', 34) }), h('strong', { text: t.title }), h('small', { text: (t.category || t.type || 'section') + ' · ' + countEls(els) + ' elements' }),
					h('div', { class: 'ne-card-btns' }, [h('button', { type: 'button', class: 'ne-btn primary', text: 'Insert', onclick: () => { insert(t, els, false); } }),
						(t.type === 'page' || t.category === 'Pages') ? h('button', { type: 'button', class: 'ne-btn', text: 'Replace page', onclick: () => { if (!NE.els.length || confirm('Replace everything on this page?')) { insert(t, els, true); } } }) : null,
						mode === 'mine' ? h('button', { type: 'button', class: 'ne-btn ghost', title: 'Delete', html: NE.icon('trash', 14), onclick: () => { if (confirm('Delete this template?')) { NE.api('templates/' + t.id, 'DELETE').then((r) => { data.mine = r.templates; paint(); }); } } }) : null])]);
				grid.appendChild(card);
			});
		}
		function insert(t, els, replace) { if (replace) { NE.els = []; } NE.insertTemplate(els, null, replace ? 0 : null); close(); NE.toast('Inserted “' + t.title + '”', 'ok'); }
		function countEls(l) { return l.reduce((n, e) => n + 1 + countEls(e.children || []), 0); }
		close = NE.modal('Template library', body, { wide: true }); load();
	}

	/* ---------- global settings ---------- */
	function openSettings() {
		const S = NE.clone(CFG.settings), L = S.lenis;
		const body = h('div', { class: 'ne-settings' });
		const mk = (obj) => ({ get: (k) => obj[k], set: (k, v) => { obj[k] = v; }, refresh: () => {} });
		const lenisF = [
			{ key: 'enabled', type: 'switch', label: 'Enable Lenis smooth scroll site-wide' },
			{ key: 'scope', type: 'select', label: 'Scope', options: { all: 'All pages', builder: 'NitroBuilder pages only' } },
			{ key: 'mode', type: 'select', label: 'Easing mode', options: { duration: 'Duration', lerp: 'Lerp (inertia)' } },
			{ key: 'duration', type: 'number', label: 'Duration (s)', step: 0.1, cond: { mode: 'duration' } },
			{ key: 'lerp', type: 'number', label: 'Lerp (0.01–1)', step: 0.01, cond: { mode: 'lerp' } },
			{ key: 'wheel_multiplier', type: 'number', label: 'Wheel multiplier', step: 0.1 },
			{ key: 'touch_multiplier', type: 'number', label: 'Touch multiplier', step: 0.1 },
			{ key: 'smooth_touch', type: 'switch', label: 'Smooth touch devices' },
			{ key: 'anchors', type: 'switch', label: 'Smooth anchor links (#section)' },
			{ key: 'anchor_offset', type: 'number', label: 'Anchor offset (px, sticky header)' },
			{ key: 'gsap_sync', type: 'switch', label: 'Sync with GSAP ScrollTrigger' },
		];
		const gen = { get: (k) => S[k], set: (k, v) => { S[k] = v; }, refresh: () => {} };
		const sections = h('div');
		function redraw() {
			sections.innerHTML = '';
			const lc = { get: (k) => L[k], set: (k, v) => { L[k] = v; if (k === 'mode') { redraw(); } }, refresh: redraw };
			sections.appendChild(h('h4', { text: 'Smooth scroll (Lenis)' }));
			lenisF.forEach((f) => { if (NE.ctl.condOk(f, lc)) { sections.appendChild(NE.ctl.field(f, lc)); } });
			sections.appendChild(h('h4', { text: 'Layout' }));
			sections.appendChild(NE.ctl.field({ key: 'content_width', type: 'number', label: 'Default boxed width (px)' }, gen));
			sections.appendChild(h('h4', { text: 'Global colors' }));
			S.colors.forEach((c, i) => sections.appendChild(NE.ctl.field({ key: 'color', type: 'color', label: c.name }, { get: () => c.color, set: (k, v) => { c.color = v; }, refresh: () => {} })));
			sections.appendChild(h('h4', { text: 'Global fonts' }));
			['heading', 'body'].forEach((k) => sections.appendChild(NE.ctl.field({ key: k, type: 'text', label: k[0].toUpperCase() + k.slice(1) + ' font (Google Fonts name)' }, { get: () => S.fonts[k], set: (kk, v) => { S.fonts[k] = v; }, refresh: () => {} })));
			sections.appendChild(h('h4', { text: 'Performance' }));
			[['google_fonts', 'Load Google Fonts'], ['lazy_images', 'Lazy-load images'], ['load_fa', 'Load Font Awesome']].forEach((p) => sections.appendChild(NE.ctl.field({ key: p[0], type: 'switch', label: p[1] }, { get: (k) => S.performance[k], set: (k, v) => { S.performance[k] = v; }, refresh: () => {} })));
		}
		redraw();
		let close;
		const ok = h('button', { type: 'button', class: 'ne-btn primary', text: 'Save settings', onclick: () => { NE.api('settings', 'POST', S).then((r) => { CFG.settings = r; NE.toast('Settings saved', 'ok'); close(); }).catch((e) => NE.toast(e.message, 'err')); } });
		body.append(CFG.canManage ? sections : h('p', { text: 'Only administrators can change global settings.' }), CFG.canManage ? ok : null);
		close = NE.modal('Global settings', body);
	}

	/* ---------- shortcuts ---------- */
	function typing(t) { return t && (t.isContentEditable || /^(INPUT|TEXTAREA|SELECT)$/.test(t.tagName)); }
	function onKey(e) {
		const mod = e.ctrlKey || e.metaKey, k = e.key.toLowerCase();
		if (mod && k === 's') { e.preventDefault(); doSave(e.shiftKey ? 'publish' : 'draft'); return; }
		if (typing(e.target)) { return; }
		if (mod && k === 'z') { e.preventDefault(); e.shiftKey ? NE.redo() : NE.undo(); return; }
		if (mod && k === 'y') { e.preventDefault(); NE.redo(); return; }
		if (mod && k === 'c' && NE.sel) { NE.copy(NE.sel); return; }
		if (mod && k === 'v' && NE.clip) { e.preventDefault(); NE.paste(NE.sel); return; }
		if (mod && k === 'd' && NE.sel) { e.preventDefault(); NE.duplicate(NE.sel); return; }
		if ((e.key === 'Delete' || e.key === 'Backspace') && NE.sel) { e.preventDefault(); NE.remove(NE.sel); return; }
		if (e.key === 'Escape') { NE.select(null); }
	}
	d.addEventListener('keydown', onKey);
	NE.on('key', onKey);

	/* ---------- wiring ---------- */
	NE.on('change', () => { syncHistory(); UI.status(); });
	NE.on('saving', UI.status); NE.on('saved', UI.status);
	NE.on('device', syncDevice);
	NE.on('rendering', (on) => { d.body.classList.toggle('ne-busy', !!on); });
	NE.on('dragstart', () => {});

	function boot() {
		NE.load().then(build).catch((e) => {
			const app = d.getElementById('nitro-app'); app.innerHTML = '';
			app.appendChild(h('div', { class: 'ne-fatal' }, [h('h2', { text: 'Could not load the editor' }), h('p', { text: e.message }), h('a', { class: 'ne-btn', href: CFG.exitUrl, text: 'Back to WordPress' })]));
		}).then(() => { NE.render(); });
	}
	if (d.readyState === 'loading') { d.addEventListener('DOMContentLoaded', boot); } else { boot(); }
})(window, document);
