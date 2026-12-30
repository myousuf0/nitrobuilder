/* NitroBuilder editor controls: builds an input for every control type. */
(function (w, d) {
	'use strict';
	const NE = w.NE, h = NE.h;
	const CT = (NE.ctl = {});
	const DEVS = ['desktop', 'tablet', 'mobile'];
	const DICON = { desktop: 'monitor', tablet: 'tablet', mobile: 'smartphone' };

	/* ctx = { get(key), set(key, value, quiet), refresh() }  — keys may be dotted paths. */

	function isEmpty(v) { return v == null || v === '' || (typeof v === 'object' && !Array.isArray(v) && !Object.keys(v).length); }

	CT.condOk = function (f, ctx) {
		const c = f.cond; if (!c) { return true; }
		return Object.keys(c).every((k) => {
			const want = c[k], v = ctx.get(k);
			if (Array.isArray(want)) { return want.indexOf(v) > -1; }
			if (typeof want === 'string' && want.charAt(0) === '!') { return String(v) !== want.slice(1); }
			return typeof want === 'boolean' ? !!v === want : String(v == null ? '' : v) === String(want);
		});
	};

	/** Value for the current device for responsive fields. */
	function rget(f, ctx) {
		const v = ctx.get(f.key);
		if (!f.responsive) { return v; }
		const m = v && typeof v === 'object' ? v : {};
		return m[NE.device] != null ? m[NE.device] : '';
	}
	function rset(f, ctx, val, quiet) {
		if (!f.responsive) { ctx.set(f.key, val, quiet); return; }
		const cur = ctx.get(f.key), m = cur && typeof cur === 'object' ? Object.assign({}, cur) : {};
		if (val === '' || val == null) { delete m[NE.device]; } else { m[NE.device] = val; }
		ctx.set(f.key, m, quiet);
	}
	function inherited(f, ctx) {
		if (!f.responsive || NE.device === 'desktop') { return ''; }
		const m = ctx.get(f.key) || {};
		return NE.device === 'mobile' ? (m.tablet != null ? m.tablet : m.desktop) : m.desktop;
	}

	function wrap(f, ctx, input, opts) {
		opts = opts || {};
		const lab = h('label', { class: 'ne-lab' }, [f.label || '']);
		if (f.responsive) {
			const sw = h('span', { class: 'ne-resp', title: 'Responsive: edits apply to the ' + NE.device + ' device' }, [h('span', { html: NE.icon(DICON[NE.device], 13) })]);
			sw.addEventListener('click', () => NE.setDevice(DEVS[(DEVS.indexOf(NE.device) + 1) % 3]));
			lab.appendChild(sw);
		}
		const root = h('div', { class: 'ne-field ne-t-' + f.type + (opts.inline ? ' inline' : '') + (f.type === 'switch' ? ' inline' : ''), 'data-key': f.key });
		if (f.type === 'switch') { root.append(input, lab); } else { root.append(lab, input); }
		if (f.help) { root.appendChild(h('small', { class: 'ne-help', text: f.help })); }
		return root;
	}

	const B = {};

	B.text = (f, ctx) => { const i = h('input', { type: 'text', value: ctx.get(f.key) || '', placeholder: f.placeholder || '' }); i.addEventListener('input', () => ctx.set(f.key, i.value, true)); i.addEventListener('change', () => ctx.set(f.key, i.value)); return i; };
	B.textarea = (f, ctx) => { const i = h('textarea', { rows: 4, placeholder: f.placeholder || '' }); i.value = ctx.get(f.key) || ''; i.addEventListener('input', () => ctx.set(f.key, i.value, true)); i.addEventListener('change', () => ctx.set(f.key, i.value)); return i; };
	B.code = (f, ctx) => { const i = B.textarea(f, ctx); i.rows = 8; i.spellcheck = false; i.classList.add('ne-code'); i.addEventListener('keydown', (e) => { if (e.key === 'Tab') { e.preventDefault(); const s = i.selectionStart; i.setRangeText('\t', s, i.selectionEnd, 'end'); i.dispatchEvent(new Event('input')); } }); return i; };
	B.svg = B.code;
	B.number = (f, ctx) => { const i = h('input', { type: 'number', step: f.step || 'any', value: ctx.get(f.key) == null ? '' : ctx.get(f.key), min: f.min, max: f.max }); i.addEventListener('input', () => ctx.set(f.key, i.value === '' ? '' : parseFloat(i.value), true)); i.addEventListener('change', () => ctx.set(f.key, i.value === '' ? '' : parseFloat(i.value))); return i; };

	B.wysiwyg = (f, ctx) => {
		const ta = h('textarea', { rows: 6 }); ta.value = ctx.get(f.key) || '';
		const wrapSel = (a, b) => { const s = ta.selectionStart, e = ta.selectionEnd; ta.setRangeText(a + ta.value.slice(s, e) + b, s, e, 'end'); ta.dispatchEvent(new Event('input')); ta.dispatchEvent(new Event('change')); };
		const bar = h('div', { class: 'ne-tb' }, [
			h('button', { type: 'button', html: '<b>B</b>', title: 'Bold', onclick: () => wrapSel('<strong>', '</strong>') }),
			h('button', { type: 'button', html: '<i>I</i>', title: 'Italic', onclick: () => wrapSel('<em>', '</em>') }),
			h('button', { type: 'button', text: 'Link', onclick: () => { const u = prompt('URL', 'https://'); if (u) { wrapSel('<a href="' + u.replace(/"/g, '') + '">', '</a>'); } } }),
			h('button', { type: 'button', text: 'H3', onclick: () => wrapSel('<h3>', '</h3>') }),
			h('button', { type: 'button', text: 'UL', onclick: () => wrapSel('<ul><li>', '</li></ul>') }),
			h('button', { type: 'button', text: '¶', onclick: () => wrapSel('<p>', '</p>') }),
		]);
		ta.addEventListener('input', () => ctx.set(f.key, ta.value, true)); ta.addEventListener('change', () => ctx.set(f.key, ta.value));
		return h('div', { class: 'ne-rich' }, [bar, ta]);
	};

	B.select = (f, ctx) => {
		const s = h('select'), opts = f.options || {};
		(Array.isArray(opts) ? opts.map((o) => [o.value, o.label]) : Object.keys(opts).map((k) => [k, opts[k]])).forEach((p) => s.appendChild(h('option', { value: p[0], text: p[1] })));
		const v = ctx.get(f.key); s.value = v == null ? (f.default != null ? f.default : '') : v;
		if (s.value !== String(v == null ? '' : v) && v != null) { s.insertBefore(h('option', { value: v, text: v }), s.firstChild); s.value = v; }
		s.addEventListener('change', () => ctx.set(f.key, s.value));
		return s;
	};
	B.choose = (f, ctx) => {
		const g = h('div', { class: 'ne-choose' }), cur = ctx.get(f.key) == null ? f.default : ctx.get(f.key);
		Object.keys(f.options || {}).forEach((k) => {
			const b = h('button', { type: 'button', class: String(cur) === k ? 'on' : '', title: f.options[k], text: f.options[k] });
			b.addEventListener('click', () => { ctx.set(f.key, k); });
			g.appendChild(b);
		});
		return g;
	};
	B.switch = (f, ctx) => {
		const i = h('input', { type: 'checkbox', class: 'ne-switch' }); i.checked = !!ctx.get(f.key);
		i.addEventListener('change', () => ctx.set(f.key, i.checked)); return i;
	};

	B.color = (f, ctx) => {
		const v = ctx.get(f.key) || '', wrapEl = h('div', { class: 'ne-color' });
		const pick = h('input', { type: 'color', value: /^#[0-9a-f]{6}$/i.test(v) ? v : '#000000' });
		const txt = h('input', { type: 'text', value: v, placeholder: 'inherit', spellcheck: false });
		const clr = h('button', { type: 'button', class: 'ne-x', title: 'Clear', html: '&times;' });
		pick.addEventListener('input', () => { txt.value = pick.value; ctx.set(f.key, pick.value, true); });
		pick.addEventListener('change', () => ctx.set(f.key, pick.value));
		txt.addEventListener('change', () => { ctx.set(f.key, txt.value.trim()); });
		clr.addEventListener('click', () => ctx.set(f.key, ''));
		const sw = h('div', { class: 'ne-swatches' });
		const gc = ((NE.cfg.settings || {}).colors) || [];
		(Array.isArray(gc) ? gc : []).forEach((c) => { if (c && /^#|^rgb|^hsl/i.test(c.color || '')) { sw.appendChild(h('button', { type: 'button', title: c.name, style: { background: c.color }, onclick: () => ctx.set(f.key, c.color) })); } });
		wrapEl.append(pick, txt, clr, sw); return wrapEl;
	};

	B.slider = (f, ctx) => {
		const raw = rget(f, ctx), inh = inherited(f, ctx);
		const min = f.min != null ? f.min : 0, max = f.max != null ? f.max : 100, step = f.step || 1;
		const r = h('input', { type: 'range', min, max, step, value: raw === '' ? (inh !== '' && inh != null ? inh : min) : raw });
		const n = h('input', { type: 'number', step: 'any', value: raw, placeholder: inh !== '' && inh != null ? String(inh) : '' });
		r.addEventListener('input', () => { n.value = r.value; rset(f, ctx, parseFloat(r.value), true); });
		r.addEventListener('change', () => rset(f, ctx, parseFloat(r.value)));
		n.addEventListener('input', () => { if (n.value !== '') { r.value = n.value; } rset(f, ctx, n.value === '' ? '' : parseFloat(n.value), true); });
		n.addEventListener('change', () => rset(f, ctx, n.value === '' ? '' : parseFloat(n.value)));
		return h('div', { class: 'ne-slider' }, [r, n, h('span', { class: 'ne-unit', text: f.unit || '' })]);
	};

	B.dims = (f, ctx) => {
		const cur = rget(f, ctx) || {}, inh = inherited(f, ctx) || {};
		const sides = ['top', 'right', 'bottom', 'left'], inputs = {};
		let linked = cur.linked !== false && cur.linked !== undefined ? !!cur.linked : false;
		const box = h('div', { class: 'ne-dims' });
		const push = (quiet) => { const o = { linked }; sides.forEach((s) => { o[s] = inputs[s].value === '' ? '' : parseFloat(inputs[s].value); }); rset(f, ctx, sides.some((s) => o[s] !== '') ? o : '', quiet); };
		sides.forEach((s) => {
			const i = h('input', { type: 'number', step: 'any', value: cur[s] == null ? '' : cur[s], placeholder: inh[s] != null && inh[s] !== '' ? String(inh[s]) : '', 'aria-label': s }); inputs[s] = i;
			i.addEventListener('input', () => { if (linked) { sides.forEach((o) => { inputs[o].value = i.value; }); } push(true); });
			i.addEventListener('change', () => push(false));
			box.appendChild(h('label', {}, [i, h('small', { text: s[0].toUpperCase() })]));
		});
		const lk = h('button', { type: 'button', class: 'ne-link' + (linked ? ' on' : ''), title: 'Link values', html: NE.icon('link', 14) || '🔗' });
		lk.addEventListener('click', () => { linked = !linked; lk.classList.toggle('on', linked); if (linked && inputs.top.value !== '') { sides.forEach((s) => { inputs[s].value = inputs.top.value; }); } push(false); });
		box.appendChild(lk); return box;
	};

	B.typo = (f, ctx) => {
		const v = Object.assign({ family: '', weight: '', transform: '', style: '', size: {}, lh: {}, ls: {} }, ctx.get(f.key) || {});
		const put = (k, val, quiet) => { const o = Object.assign({}, ctx.get(f.key) || {}); o[k] = val; ctx.set(f.key, o, quiet); };
		const mapPut = (k, val, quiet) => { const m = Object.assign({}, (ctx.get(f.key) || {})[k] || {}); if (val === '') { delete m[NE.device]; } else { m[NE.device] = val; } put(k, m, quiet); };
		const box = h('div', { class: 'ne-typo' });
		const fonts = ['', 'Inter', 'Poppins', 'Roboto', 'Open Sans', 'Montserrat', 'Lato', 'Playfair Display', 'Merriweather', 'Space Grotesk', 'DM Sans', 'Manrope', 'Outfit', 'Raleway', 'Nunito', 'Oswald', 'Bebas Neue', 'Source Sans 3', 'Work Sans', 'Fira Sans', 'Rubik'];
		const fam = h('input', { type: 'text', list: 'ne-fonts', value: v.family, placeholder: 'Font family (default)' });
		fam.addEventListener('change', () => put('family', fam.value.trim()));
		if (!d.getElementById('ne-fonts')) { d.body.appendChild(h('datalist', { id: 'ne-fonts' }, fonts.filter(Boolean).map((x) => h('option', { value: x })))); }
		const num = (k, ph, step) => { const cur = (v[k] || {})[NE.device]; const i = h('input', { type: 'number', step: step || 'any', value: cur == null ? '' : cur, placeholder: ph }); i.addEventListener('input', () => mapPut(k, i.value === '' ? '' : parseFloat(i.value), true)); i.addEventListener('change', () => mapPut(k, i.value === '' ? '' : parseFloat(i.value))); return i; };
		const sel = (k, o) => { const s = h('select', {}, Object.keys(o).map((x) => h('option', { value: x, text: o[x] }))); s.value = v[k] || ''; s.addEventListener('change', () => put(k, s.value)); return s; };
		box.append(fam,
			h('div', { class: 'ne-row3' }, [h('label', {}, ['Size', num('size', 'px')]), h('label', {}, ['Line', num('lh', 'em', 0.05)]), h('label', {}, ['Spacing', num('ls', 'px', 0.1)])]),
			h('div', { class: 'ne-row3' }, [h('label', {}, ['Weight', sel('weight', { '': '—', 300: 'Light', 400: 'Regular', 500: 'Medium', 600: 'Semi', 700: 'Bold', 800: 'XBold', 900: 'Black' })]), h('label', {}, ['Case', sel('transform', { '': '—', uppercase: 'AA', lowercase: 'aa', capitalize: 'Aa', none: 'None' })]), h('label', {}, ['Style', sel('style', { '': '—', normal: 'Normal', italic: 'Italic' })])]));
		return box;
	};

	/* media */
	function pickMedia(opts, cb) {
		if (!w.wp || !wp.media) { const u = prompt('Image URL'); if (u) { cb([{ id: 0, url: u, alt: '' }]); } return; }
		const fr = wp.media({ title: opts.title || 'Select media', multiple: !!opts.multiple, library: opts.type ? { type: opts.type } : {} });
		fr.on('select', () => { const sel = fr.state().get('selection').toJSON(); cb(sel.map((a) => ({ id: a.id, url: a.url, alt: a.alt || '' }))); });
		fr.open();
	}
	B.media = (f, ctx) => {
		const v = ctx.get(f.key) || {}, type = f.mt || 'image';
		const prev = h('div', { class: 'ne-media' + (v.url ? ' has' : '') });
		if (v.url) {
			if (type === 'image') { prev.appendChild(h('img', { src: v.url, alt: '' })); } else { prev.appendChild(h('span', { class: 'ne-fn', text: v.url.split('/').pop() })); }
		} else { prev.appendChild(h('span', { class: 'ne-ph', text: 'Choose ' + type })); }
		prev.addEventListener('click', () => pickMedia({ type: type === 'image' ? 'image' : type }, (a) => ctx.set(f.key, a[0])));
		const box = h('div', {}, [prev]);
		if (v.url) {
			box.appendChild(h('div', { class: 'ne-mrow' }, [
				h('input', { type: 'text', value: v.alt || '', placeholder: 'Alt text', onchange: (e) => ctx.set(f.key, Object.assign({}, v, { alt: e.target.value })) }),
				h('button', { type: 'button', class: 'ne-x', title: 'Remove', html: '&times;', onclick: () => ctx.set(f.key, { id: 0, url: '', alt: '' }) })]));
		}
		return box;
	};
	B.gallery = (f, ctx) => {
		const list = ctx.get(f.key) || [], box = h('div', { class: 'ne-gallery' });
		list.forEach((m, i) => { const t = h('div', { class: 'ne-thumb' }, [h('img', { src: m.url, alt: '' }), h('button', { type: 'button', class: 'ne-x', html: '&times;', onclick: () => { const n = list.slice(); n.splice(i, 1); ctx.set(f.key, n, false, true); } })]); box.appendChild(t); });
		box.appendChild(h('button', { type: 'button', class: 'ne-add', html: '+', title: 'Add images', onclick: () => pickMedia({ multiple: true, type: 'image' }, (a) => ctx.set(f.key, list.concat(a))) }));
		return box;
	};
	B.url = (f, ctx) => {
		const v = Object.assign({ url: '', blank: false, nofollow: false }, typeof ctx.get(f.key) === 'string' ? { url: ctx.get(f.key) } : ctx.get(f.key) || {});
		const i = h('input', { type: 'text', value: v.url, placeholder: 'https://', 'aria-label': f.label });
		const put = (o, q) => ctx.set(f.key, Object.assign({}, v, o), q);
		i.addEventListener('input', () => put({ url: i.value }, true)); i.addEventListener('change', () => put({ url: i.value }));
		const cb = (k, t) => h('label', { class: 'ne-mini' }, [h('input', { type: 'checkbox', checked: v[k] ? true : null, onchange: (e) => put({ [k]: e.target.checked }) }), t]);
		return h('div', { class: 'ne-url' }, [i, cb('blank', 'New tab'), cb('nofollow', 'nofollow')]);
	};

	B.icon = (f, ctx) => {
		const v = ctx.get(f.key) || '';
		const btn = h('button', { type: 'button', class: 'ne-iconbtn' }, [h('span', { html: v && (NE.cfg.icons || {})[v] ? NE.icon(v, 20) : '', class: 'ne-ico' }), h('span', { text: v || 'Choose icon' })]);
		btn.addEventListener('click', () => iconModal(v, (n) => ctx.set(f.key, n)));
		return btn;
	};
	function iconModal(cur, cb) {
		const names = Object.keys(NE.cfg.icons || {}), grid = h('div', { class: 'ne-igrid' });
		const draw = (q) => { grid.innerHTML = ''; names.filter((n) => !q || n.indexOf(q.toLowerCase()) > -1).forEach((n) => grid.appendChild(h('button', { type: 'button', title: n, class: n === cur ? 'on' : '', html: NE.icon(n, 22), onclick: () => { close(); cb(n); } }))); };
		const s = h('input', { type: 'search', placeholder: 'Search icons…' }); s.addEventListener('input', () => draw(s.value));
		const fa = h('input', { type: 'text', placeholder: 'or Font Awesome class, e.g. fa-solid fa-star' }); fa.addEventListener('change', () => { if (fa.value.trim()) { close(); cb(fa.value.trim()); } });
		const close = NE.modal('Icons', h('div', {}, [s, grid, fa, h('button', { type: 'button', class: 'ne-btn ghost', text: 'No icon', onclick: () => { close(); cb(''); } })]));
		draw(''); s.focus();
	}

	/* repeater */
	B.repeater = (f, ctx) => {
		const list = ctx.get(f.key) || [], box = h('div', { class: 'ne-rep' });
		const commit = (n, q, st) => ctx.set(f.key, n, q, st);
		list.forEach((item, i) => {
			const t = f.title_key && item[f.title_key] ? String(item[f.title_key]).replace(/<[^>]+>/g, '').slice(0, 40) : (f.label || 'Item') + ' ' + (i + 1);
			const body = h('div', { class: 'ne-rep-body' }), head = h('div', { class: 'ne-rep-head' });
			const icons = h('span', { class: 'ne-rep-btns' }, [
				h('button', { type: 'button', title: 'Move up', html: '↑', disabled: i === 0 ? true : null, onclick: (e) => { e.stopPropagation(); const n = list.slice(); n.splice(i - 1, 0, n.splice(i, 1)[0]); commit(n, false, true); } }),
				h('button', { type: 'button', title: 'Move down', html: '↓', disabled: i === list.length - 1 ? true : null, onclick: (e) => { e.stopPropagation(); const n = list.slice(); n.splice(i + 1, 0, n.splice(i, 1)[0]); commit(n, false, true); } }),
				h('button', { type: 'button', title: 'Duplicate', html: NE.icon('copy', 13) || '⎘', onclick: (e) => { e.stopPropagation(); const n = list.slice(); n.splice(i + 1, 0, NE.clone(item)); commit(n, false, true); } }),
				h('button', { type: 'button', title: 'Delete', class: 'del', html: '&times;', onclick: (e) => { e.stopPropagation(); const n = list.slice(); n.splice(i, 1); commit(n, false, true); } })]);
			head.append(h('span', { class: 'ne-rep-t', text: t }), icons);
			const open = NE.repOpen[f.key + ':' + i];
			if (!open) { body.hidden = true; }
			head.addEventListener('click', () => { body.hidden = !body.hidden; NE.repOpen[f.key + ':' + i] = !body.hidden; });
			const sub = { get: (k) => item[k], set: (k, v, q, st) => { const n = list.slice(); n[i] = Object.assign({}, item, { [k]: v }); if (q) { list[i] = n[i]; ctx.set(f.key, n, true); } else { commit(n, false, st); } }, refresh: ctx.refresh };
			(f.fields || []).forEach((sf) => { if (sf.type !== 'hidden' && CT.condOk(sf, sub)) { body.appendChild(CT.field(sf, sub)); } });
			box.appendChild(h('div', { class: 'ne-rep-item' }, [head, body]));
		});
		const dflt = () => { const o = {}; (f.fields || []).forEach((sf) => { if (sf.default !== undefined) { o[sf.key] = NE.clone(sf.default); } else { o[sf.key] = sf.type === 'switch' ? false : sf.type === 'media' ? { id: 0, url: '', alt: '' } : sf.type === 'url' ? { url: '', blank: false, nofollow: false } : ''; } }); return o; };
		box.appendChild(h('button', { type: 'button', class: 'ne-btn ghost', html: '+ Add ' + (f.item_label || 'item'), onclick: () => { const n = list.concat([list.length ? Object.assign(dflt(), NE.clone(list[list.length - 1])) : dflt()]); NE.repOpen[f.key + ':' + (n.length - 1)] = true; commit(n, false, true); } }));
		return box;
	};
	NE.repOpen = {};

	B.background = (f, ctx) => {
		const v = Object.assign({ type: '', color: '', color2: '', color3: '', angle: 135, image: { id: 0, url: '', alt: '' }, size: 'cover', position: 'center center', fixed: false, overlay: '', overlay_opacity: 0.5 }, ctx.get(f.key) || {});
		const put = (o, q) => ctx.set(f.key, Object.assign({}, v, o), q);
		const sub = { get: (k) => v[k], set: (k, val, q) => put({ [k]: val }, q), refresh: ctx.refresh };
		const mk = (type, label, extra) => Object.assign({ key: type, type, label }, extra || {});
		const box = h('div', { class: 'ne-bg' });
		box.appendChild(B.choose({ key: 'type', options: { '': 'None', color: 'Color', gradient: 'Gradient', image: 'Image', animated: 'Animated' }, default: '' }, sub));
		const add = (x) => box.appendChild(CT.field(x, sub));
		if (v.type === 'color') { add(mk('color', 'Color')); }
		if (v.type === 'gradient' || v.type === 'animated') { add(mk('color', 'Color 1')); add(mk('color2', 'Color 2')); add(mk('color3', 'Color 3')); if (v.type === 'gradient') { add({ key: 'angle', type: 'slider', label: 'Angle', min: 0, max: 360, unit: '°' }); } }
		if (v.type === 'image') {
			add(mk('media', 'Image', { key: 'image' }));
			add({ key: 'size', type: 'select', label: 'Size', options: { cover: 'Cover', contain: 'Contain', auto: 'Auto' } });
			add({ key: 'position', type: 'select', label: 'Position', options: { 'center center': 'Center', 'top center': 'Top', 'bottom center': 'Bottom', 'left center': 'Left', 'right center': 'Right' } });
			add({ key: 'fixed', type: 'switch', label: 'Fixed (parallax-like)' });
			add(mk('color', 'Overlay', { key: 'overlay' })); add({ key: 'overlay_opacity', type: 'slider', label: 'Overlay opacity', min: 0, max: 1, step: 0.05 });
		}
		return box;
	};

	B.hidden = () => null;

	/** Build one field. */
	const REDRAW = { media: 1, gallery: 1, icon: 1, choose: 1, background: 1, color: 1 };
	CT.field = function (f, ctx) {
		if (REDRAW[f.type]) { const base = ctx; ctx = { get: base.get, refresh: base.refresh, set: (k, v, q, st) => base.set(k, v, q, q ? st : true) }; }
		const fn = B[f.type] || B.text;
		const input = fn(f, ctx); if (!input) { return d.createComment(''); }
		const root = wrap(f, ctx, input);
		return root;
	};

	/** Render a list of controls (one tab) grouped into collapsible sections. */
	CT.panel = function (controls, tab, ctx) {
		const box = h('div', { class: 'ne-sections' }), secs = {}, order = [];
		controls.forEach((f) => {
			if ((f.tab || 'content') !== tab || f.type === 'hidden' || !CT.condOk(f, ctx)) { return; }
			const s = f.section || 'Content';
			if (!secs[s]) { secs[s] = []; order.push(s); }
			secs[s].push(f);
		});
		order.forEach((s, idx) => {
			const key = tab + ':' + s, body = h('div', { class: 'ne-sec-body' });
			secs[s].forEach((f) => body.appendChild(CT.field(f, ctx)));
			const open = NE.secOpen[key] != null ? NE.secOpen[key] : idx === 0;
			const sec = h('section', { class: 'ne-sec' + (open ? ' open' : '') }, [h('header', { class: 'ne-sec-h', tabindex: 0, role: 'button', 'aria-expanded': String(open) }, [h('span', { text: s }), h('i', { class: 'ne-caret' })]), body]);
			const tg = () => { sec.classList.toggle('open'); NE.secOpen[key] = sec.classList.contains('open'); sec.firstChild.setAttribute('aria-expanded', NE.secOpen[key]); };
			sec.firstChild.addEventListener('click', tg); sec.firstChild.addEventListener('keydown', (e) => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); tg(); } });
			box.appendChild(sec);
		});
		if (!order.length) { box.appendChild(h('p', { class: 'ne-empty', text: 'No options here.' })); }
		return box;
	};
	NE.secOpen = {};

	/** Which keys do other controls depend on (so changing them refreshes the panel). */
	CT.condKeys = function (controls) { const k = {}; (function walk(l) { l.forEach((f) => { if (f.cond) { Object.keys(f.cond).forEach((x) => { k[x] = 1; }); } if (f.fields) { walk(f.fields); } }); })(controls); return k; };
	CT.responsiveKeys = function (controls) { return controls.filter((f) => f.responsive).length; };
})(window, document);
