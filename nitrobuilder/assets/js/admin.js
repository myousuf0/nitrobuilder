/* NitroBuilder dashboard: Theme Builder (headers, footers, templates). */
(function (w, d) {
	'use strict';
	const A = w.NitroAdmin || {}, root = d.getElementById('nitro-dash');
	if (!root) { return; }
	const h = (t, a, k) => {
		const e = d.createElement(t);
		Object.keys(a || {}).forEach((x) => { const v = a[x]; if (v == null || v === false) { return; } if (x === 'class') { e.className = v; } else if (x === 'text') { e.textContent = v; } else if (x.slice(0, 2) === 'on') { e.addEventListener(x.slice(2), v); } else { e.setAttribute(x, v === true ? '' : v); } });
		(Array.isArray(k) ? k : k == null ? [] : [k]).forEach((c) => { if (c != null) { e.appendChild(typeof c === 'string' ? d.createTextNode(c) : c); } });
		return e;
	};
	const api = (path, method, body) => fetch(A.rest + path, { method: method || 'GET', credentials: 'same-origin', headers: Object.assign({ 'X-WP-Nonce': A.nonce }, body ? { 'Content-Type': 'application/json' } : {}), body: body ? JSON.stringify(body) : undefined })
		.then((r) => r.json().then((j) => { if (!r.ok) { throw new Error(j.message || 'Error'); } return j; }));
	const toast = (m, bad) => { const t = h('div', { class: 'nd-toast' + (bad ? ' bad' : ''), text: m }); d.body.appendChild(t); setTimeout(() => t.remove(), 2800); };
	let S = null, tab = 'header';
	const TABS = { header: 'Headers', footer: 'Footers', section: 'Sections & Pages' };

	function modal(title, body, foot) {
		const bd = h('div', { class: 'nd-bd' }), box = h('div', { class: 'nd-modal', role: 'dialog', 'aria-modal': 'true', 'aria-label': title });
		const close = () => { d.removeEventListener('keydown', esc); bd.remove(); };
		const esc = (e) => { if (e.key === 'Escape') { close(); } };
		box.append(h('header', {}, [h('strong', { text: title }), h('button', { type: 'button', class: 'nd-x', 'aria-label': 'Close', onclick: close, text: '×' })]), h('div', { class: 'nd-mb' }, [body]), foot ? h('footer', {}, [foot(close)]) : null);
		bd.appendChild(box); bd.addEventListener('mousedown', (e) => { if (e.target === bd) { close(); } }); d.addEventListener('keydown', esc); d.body.appendChild(bd);
		return close;
	}

	function load() { return api('theme/templates').then((j) => { S = j; render(); }).catch((e) => { root.innerHTML = ''; root.appendChild(h('p', { class: 'nd-err', text: e.message })); }); }

	function render() {
		root.innerHTML = '';
		const t = S.theme, st = S.settings;
		root.append(
			h('div', { class: 'nd-hero' }, [h('div', {}, [h('h1', { text: 'Theme Builder' }), h('p', { text: 'Design your site header and footer visually and show them anywhere with display conditions. Works with any theme.' })]), h('button', { type: 'button', class: 'nd-btn primary', onclick: () => addModal(tab), text: '+ Add new' })]),
			h('div', { class: 'nd-steps' }, ['1. Add a header or footer', '2. Pick a starter design and customise it', '3. Set where it shows and publish'].map((x) => h('span', { text: x }))),
			compat(t, st)
		);
		const tabs = h('div', { class: 'nd-tabs' });
		Object.keys(TABS).forEach((k) => { const n = S.templates.filter((x) => (k === 'section' ? x.type !== 'header' && x.type !== 'footer' : x.type === k)).length; tabs.appendChild(h('button', { type: 'button', class: k === tab ? 'on' : '', onclick: () => { tab = k; render(); }, text: TABS[k] + ' (' + n + ')' })); });
		root.appendChild(tabs);
		const list = S.templates.filter((x) => (tab === 'section' ? x.type !== 'header' && x.type !== 'footer' : x.type === tab));
		const grid = h('div', { class: 'nd-grid' });
		if (!list.length) { grid.appendChild(h('div', { class: 'nd-empty' }, [h('p', { text: tab === 'section' ? 'Saved sections and page templates appear here.' : 'No ' + TABS[tab].toLowerCase() + ' yet.' }), tab === 'section' ? null : h('button', { type: 'button', class: 'nd-btn primary', onclick: () => addModal(tab), text: '+ Create your first ' + tab })])); }
		list.forEach((x) => grid.appendChild(card(x)));
		root.appendChild(grid);
	}

	function compat(t, st) {
		const sel = h('select', {}, [['auto', 'Automatic (recommended)'], ['hooks', 'Replace theme header/footer files'], ['inject', 'Keep theme markup, hide its header/footer with CSS']].map((o) => h('option', { value: o[0], text: o[1], selected: st.mode === o[0] ? true : null })));
		const ta = h('textarea', { rows: 3, placeholder: '.my-theme-header\n#custom-footer' }); ta.value = st.selectors || '';
		const box = h('details', { class: 'nd-compat' }, [
			h('summary', {}, [h('strong', { text: 'Theme compatibility' }), h('span', { class: 'nd-chip', text: t.name + (t.block ? ' · block theme' : '') + (t.heavy ? ' · uses safe mode' : '') }), h('span', { class: 'nd-chip ok', text: 'Active mode: ' + (st.effective === 'inject' ? 'CSS hide' : 'Replace') })]),
			h('div', { class: 'nd-compat-in' }, [
				h('label', {}, ['Placement mode', sel]),
				h('label', {}, ['Extra CSS selectors of your theme header/footer to hide (one per line)', ta]),
				h('p', { class: 'nd-note', text: 'Automatic works for almost every theme. If your theme header still shows next to the Nitro one, choose “Keep theme markup…” or add the theme\'s header selector above.' }),
				h('button', { type: 'button', class: 'nd-btn', text: 'Save compatibility', onclick: () => api('theme/settings', 'POST', { mode: sel.value, selectors: ta.value }).then((r) => { S.settings = r.settings; toast('Saved'); render(); }).catch((e) => toast(e.message, true)) }),
			]),
		]);
		return box;
	}

	function card(x) {
		const live = x.status === 'publish', auto = x.type === 'header' || x.type === 'footer';
		const el = h('div', { class: 'nd-card' }, [
			h('div', { class: 'nd-card-h' }, [h('strong', { text: x.title }), h('span', { class: 'nd-pill ' + (live ? 'on' : ''), text: auto ? (live ? 'Active' : 'Draft') : x.type })]),
			auto ? h('p', { class: 'nd-sum', text: x.summary }) : null,
			h('small', { text: 'Modified ' + x.modified }),
			h('div', { class: 'nd-actions' }, [
				h('a', { class: 'nd-btn primary', href: x.edit, text: 'Edit with NitroBuilder' }),
				auto ? h('button', { type: 'button', class: 'nd-btn', onclick: () => condModal(x), text: 'Conditions' }) : null,
				auto ? h('button', { type: 'button', class: 'nd-btn', onclick: () => api('theme/templates/' + x.id, 'POST', { status: live ? 'draft' : 'publish' }).then(() => { toast(live ? 'Deactivated' : 'Activated'); load(); }).catch((e) => toast(e.message, true)), text: live ? 'Deactivate' : 'Activate' }) : null,
				h('button', { type: 'button', class: 'nd-btn danger', onclick: () => { if (w.confirm(A.i18n.confirmDelete)) { api('theme/templates/' + x.id, 'DELETE').then(load); } }, text: 'Delete' }),
			]),
		]);
		return el;
	}

	function addModal(type) {
		let ptype = type === 'section' ? 'section' : type, preset = '';
		const name = h('input', { type: 'text', placeholder: 'e.g. Main header', class: 'nd-in' });
		const typeSel = h('select', { class: 'nd-in' }, ['header', 'footer', 'section', 'page'].map((k) => h('option', { value: k, text: { header: 'Header', footer: 'Footer', section: 'Section template', page: 'Page template' }[k], selected: k === ptype ? true : null })));
		const gal = h('div', { class: 'nd-presets' });
		const paint = () => {
			gal.innerHTML = '';
			const items = [{ id: '', title: 'Blank', desc: 'Start from scratch', type: ptype }].concat(S.presets.filter((p) => p.type === ptype));
			items.forEach((p) => gal.appendChild(h('button', { type: 'button', class: 'nd-preset' + (preset === p.id ? ' on' : ''), onclick: () => { preset = p.id; paint(); } }, [h('b', { text: p.title }), h('small', { text: p.desc || '' }), p.requires ? h('em', { text: 'Needs ' + p.requires }) : null])));
		};
		typeSel.addEventListener('change', () => { ptype = typeSel.value; preset = ''; paint(); });
		paint();
		modal('Add new template', h('div', { class: 'nd-form' }, [h('label', {}, ['Type', typeSel]), h('label', {}, ['Name', name]), h('label', {}, ['Starter design', gal])]), (close) => h('button', { type: 'button', class: 'nd-btn primary', text: 'Create & open editor', onclick: () => api('theme/templates', 'POST', { type: ptype, title: name.value || ({ header: 'Header', footer: 'Footer', section: 'Section', page: 'Page' }[ptype]), preset }).then((r) => { close(); w.location.href = r.edit; }).catch((e) => toast(e.message, true)) }));
	}

	function condModal(x) {
		const rows = x.conditions.map((c) => Object.assign({}, c)), box = h('div', { class: 'nd-conds' });
		const paint = () => {
			box.innerHTML = '';
			rows.forEach((c, i) => {
				const type = h('select', {}, [['include', 'Include'], ['exclude', 'Exclude']].map((o) => h('option', { value: o[0], text: o[1], selected: c.type === o[0] ? true : null })));
				const rule = h('select', {}, Object.keys(S.rules).map((k) => h('option', { value: k, text: S.rules[k], selected: c.rule === k ? true : null })));
				const val = h('input', { type: 'text', placeholder: c.rule === 'lang' ? 'en' : '12, 34', value: c.value || '', style: (c.rule === 'post' || c.rule === 'lang') ? '' : 'display:none' });
				type.addEventListener('change', () => { c.type = type.value; }); rule.addEventListener('change', () => { c.rule = rule.value; c.value = ''; paint(); }); val.addEventListener('input', () => { c.value = val.value; });
				box.appendChild(h('div', { class: 'nd-cond' }, [type, rule, val, h('button', { type: 'button', class: 'nd-x', title: 'Remove', onclick: () => { rows.splice(i, 1); paint(); }, text: '×' })]));
			});
			box.appendChild(h('button', { type: 'button', class: 'nd-btn', text: '+ Add condition', onclick: () => { rows.push({ type: 'include', rule: 'all', value: '' }); paint(); } }));
		};
		paint();
		modal('Display conditions · ' + x.title, h('div', {}, [h('p', { class: 'nd-note', text: 'Choose where this template appears. If several templates match a page, the most specific one wins.' }), box]), (close) => h('button', { type: 'button', class: 'nd-btn primary', text: 'Save conditions', onclick: () => api('theme/templates/' + x.id, 'POST', { conditions: rows }).then(() => { close(); toast('Saved'); load(); }).catch((e) => toast(e.message, true)) }));
	}

	load();
})(window, document);
