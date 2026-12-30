/* NitroBuilder forms bundle: AJAX submit to the public REST endpoint + conditional logic. */
(function (w, d) {
	'use strict';
	var F = w.NitroFront; if (!F) { return; }
	var $ = function (s, r) { return (r || d).querySelector(s); };
	var $$ = F.qsa;

	F.register('form', function (el) {
		var form = el.tagName === 'FORM' ? el : $('form.nitro-form', el); if (!form) { return; }
		var msg = $('.nitro-form-msg', form), btn = $('button[type=submit]', form);

		function val(name) {
			var f = form.elements[name]; if (!f) { return ''; }
			if (f.type === 'checkbox') { return f.checked ? f.value : ''; }
			if (f.length && f[0] && f[0].type === 'radio') { var c = $$('input[name="' + name + '"]:checked', form)[0]; return c ? c.value : ''; }
			return f.value;
		}
		function logic() {
			$$('[data-show-if]', form).forEach(function (fl) {
				var dep = val(fl.getAttribute('data-show-if')), want = fl.getAttribute('data-show-val'), ok = want === '*' ? dep !== '' : dep === want;
				fl.hidden = !ok;
				$$('input,select,textarea', fl).forEach(function (i) { i.disabled = !ok; });
			});
		}
		form.addEventListener('input', logic); form.addEventListener('change', logic); logic();

		form.addEventListener('submit', function (e) {
			e.preventDefault();
			if (!form.checkValidity()) { form.reportValidity(); return; }
			var fields = {};
			$$('input,select,textarea', form).forEach(function (i) { if (!i.name || i.name === 'nitro_hp' || i.disabled) { return; } if (i.type === 'checkbox') { fields[i.name] = i.checked ? i.value : ''; } else if (i.type === 'radio') { if (i.checked) { fields[i.name] = i.value; } } else { fields[i.name] = i.value; } });
			var body = { post: parseInt(form.getAttribute('data-post'), 10) || 0, el: form.getAttribute('data-el'), ts: parseInt(form.getAttribute('data-ts'), 10) || 0, hp: (form.elements.nitro_hp || {}).value || '', fields: fields };
			if (btn) { btn.disabled = true; }
			if (msg) { msg.className = 'nitro-form-msg'; msg.textContent = '…'; }
			F.rest('submit', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body) }).then(function (j) {
				if (msg) { msg.className = 'nitro-form-msg ' + (j.ok ? 'is-ok' : 'is-err'); msg.textContent = j.ok ? (msg.getAttribute('data-ok') || j.msg || 'Thanks!') : (j.msg || 'Error'); }
				if (j.ok) { form.reset(); logic(); if (j.redirect && /^https?:\/\//.test(j.redirect)) { location.href = j.redirect; } d.dispatchEvent(new CustomEvent('nitro:form-sent', { detail: { form: form } })); }
			}).catch(function () { if (msg) { msg.className = 'nitro-form-msg is-err'; msg.textContent = 'Network error.'; } }).then(function () { if (btn) { btn.disabled = false; } });
		});
	});
})(window, document);
