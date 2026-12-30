/* NitroBuilder tools bundle: calculator (safe parser, no eval), livestats, currency, weather, crypto, chart. */
(function (w, d) {
	'use strict';
	var F = w.NitroFront; if (!F) { return; }
	var $ = function (s, r) { return (r || d).querySelector(s); };
	var $$ = F.qsa, reg = F.register;

	/** Recursive-descent arithmetic parser: numbers, variables, + - * / ^ %, parentheses, a few functions. */
	function calc(src, vars) {
		var t = src.match(/\d*\.?\d+(?:e[+-]?\d+)?|[a-z_][a-z0-9_]*|[-+*\/^%(),]/gi) || [], p = 0;
		var fn = { min: Math.min, max: Math.max, round: Math.round, floor: Math.floor, ceil: Math.ceil, abs: Math.abs, sqrt: Math.sqrt, pow: Math.pow };
		function peek() { return t[p]; }
		function next() { return t[p++]; }
		function expr() { var v = term(); while (peek() === '+' || peek() === '-') { var o = next(), r = term(); v = o === '+' ? v + r : v - r; } return v; }
		function term() { var v = pow(); while (peek() === '*' || peek() === '/' || peek() === '%') { var o = next(), r = pow(); v = o === '*' ? v * r : o === '/' ? v / r : v % r; } return v; }
		function pow() { var b = unary(); if (peek() === '^') { next(); return Math.pow(b, pow()); } return b; }
		function unary() { if (peek() === '-') { next(); return -unary(); } if (peek() === '+') { next(); return unary(); } return atom(); }
		function atom() {
			var k = next();
			if (k === undefined) { throw new Error('syntax'); }
			if (k === '(') { var v = expr(); if (next() !== ')') { throw new Error('paren'); } return v; }
			if (/^[\d.]/.test(k)) { return parseFloat(k); }
			var lk = k.toLowerCase();
			if (peek() === '(' && Object.prototype.hasOwnProperty.call(fn, lk)) { next(); var a = []; if (peek() !== ')') { do { a.push(expr()); } while (peek() === ',' && next()); } if (next() !== ')') { throw new Error('paren'); } return fn[lk].apply(null, a); }
			if (Object.prototype.hasOwnProperty.call(vars, k)) { return vars[k]; }
			throw new Error('unknown ' + k);
		}
		var r = expr(); if (p < t.length) { throw new Error('trailing'); } return r;
	}
	F.calc = calc;

	reg('calculator', function (el, cfg) {
		var out = $('.nitro-calc-val', el), ins = $$('[data-var]', el), dec = cfg.decimals == null ? 2 : parseInt(cfg.decimals, 10);
		function run() {
			var v = {}; ins.forEach(function (i) { v[i.getAttribute('data-var')] = parseFloat(i.value) || 0; });
			try { var r = calc(String(cfg.formula || ''), v); out.textContent = isFinite(r) ? (cfg.prefix || '') + r.toLocaleString(undefined, { minimumFractionDigits: dec, maximumFractionDigits: dec }) + (cfg.suffix || '') : '—'; } catch (e) { out.textContent = '—'; }
		}
		ins.forEach(function (i) { i.addEventListener('input', run); }); run();
	});

	reg('livestats', function (el, cfg) {
		var url = cfg.endpoint; if (!/^https:\/\//.test(url || '')) { return; }
		function load() { fetch(url).then(function (r) { return r.json(); }).then(function (j) { $$('.nitro-live-i', el).forEach(function (i) { var k = i.getAttribute('data-key'); if (j && j[k] != null) { $('.nitro-live-v', i).textContent = Number(j[k]).toLocaleString(); } }); }).catch(function () {}); }
		load(); setInterval(load, Math.max(5, parseInt(cfg.interval, 10) || 30) * 1000);
	});

	reg('currency', function (el, cfg) {
		var box = $('.nitro-cur', el) || el, list = (box.getAttribute('data-list') || '').split(',').map(function (s) { return s.trim().toUpperCase(); }).filter(Boolean), rates = {};
		try { rates = JSON.parse(cfg.rates || '{}'); } catch (e) {}
		var amt = $('input', box), from = $('select.nitro-cur-from', box), to = $('select.nitro-cur-to', box), out = $('.nitro-cur-out', box);
		function conv() { var a = parseFloat(amt.value) || 0, f = rates[from.value], t = rates[to.value]; out.textContent = f && t ? (a / f * t).toLocaleString(undefined, { maximumFractionDigits: 2 }) + ' ' + to.value : '—'; }
		[amt, from, to].forEach(function (x) { if (x) { x.addEventListener('input', conv); x.addEventListener('change', conv); } });
		if (/^https:\/\//.test(cfg.endpoint || '')) { fetch(cfg.endpoint + (cfg.base || 'USD')).then(function (r) { return r.json(); }).then(function (j) { if (j && j.rates) { rates = j.rates; conv(); } }).catch(function () {}); }
		if (amt && from && to) { conv(); }
	});

	reg('weather', function (el, cfg) {
		var city = cfg.city; if (!city) { return; }
		var f = cfg.unit === 'fahrenheit', T = $('.nitro-w-temp', el), D = $('.nitro-w-desc', el);
		var codes = { 0: 'Clear', 1: 'Mostly clear', 2: 'Partly cloudy', 3: 'Overcast', 45: 'Fog', 51: 'Drizzle', 61: 'Rain', 71: 'Snow', 80: 'Showers', 95: 'Thunderstorm' };
		F.inView(el, function () {
			fetch('https://geocoding-api.open-meteo.com/v1/search?count=1&name=' + encodeURIComponent(city)).then(function (r) { return r.json(); }).then(function (g) {
				var p = g.results && g.results[0]; if (!p) { throw 0; }
				return fetch('https://api.open-meteo.com/v1/forecast?latitude=' + p.latitude + '&longitude=' + p.longitude + '&current=temperature_2m,weather_code&temperature_unit=' + (f ? 'fahrenheit' : 'celsius')).then(function (r) { return r.json(); });
			}).then(function (j) { var c = j.current; T.textContent = Math.round(c.temperature_2m) + (f ? '°F' : '°C'); var k = c.weather_code, best = 0; Object.keys(codes).forEach(function (x) { if (+x <= k) { best = +x; } }); D.textContent = codes[best] || ''; }).catch(function () {});
		});
	});

	reg('crypto', function (el, cfg) {
		var box = $('.nitro-crypto', el) || el, coins = String(cfg.coins || 'bitcoin').replace(/[^a-z0-9,-]/gi, ''), cur = String(cfg.currency || 'usd').replace(/[^a-z]/gi, '').toLowerCase();
		function load() {
			fetch('https://api.coingecko.com/api/v3/simple/price?include_24hr_change=true&ids=' + coins + '&vs_currencies=' + cur).then(function (r) { return r.json(); }).then(function (j) {
				box.innerHTML = Object.keys(j).map(function (k) { var ch = j[k][cur + '_24h_change'] || 0; return '<div class="nitro-coin"><b>' + F.esc(k) + '</b><span>' + F.esc(Number(j[k][cur]).toLocaleString()) + ' ' + F.esc(cur.toUpperCase()) + '</span><small class="' + (ch >= 0 ? 'up' : 'down') + '">' + (ch >= 0 ? '▲' : '▼') + ' ' + Math.abs(ch).toFixed(2) + '%</small></div>'; }).join('');
			}).catch(function () {});
		}
		load(); setInterval(load, 60000);
	});

	reg('chart', function (el, cfg) {
		var box = $('.nitro-chart', el) || el, raw = cfg.data || box.getAttribute('data-data') || '', rows = String(raw).split(/\n|;/).map(function (l) { var a = l.split(/[,:|]/); return [(a[0] || '').trim(), parseFloat(a[1])]; }).filter(function (r) { return r[0] && !isNaN(r[1]); });
		if (!rows.length) { return; }
		var max = Math.max.apply(null, rows.map(function (r) { return r[1]; })) || 1, bw = 100 / rows.length, svg = '<svg viewBox="0 0 100 60" role="img" aria-label="Chart" preserveAspectRatio="none">';
		rows.forEach(function (r, i) { var h = r[1] / max * 48; svg += '<rect class="bar" x="' + (i * bw + bw * 0.15).toFixed(2) + '" y="' + (50 - h).toFixed(2) + '" width="' + (bw * 0.7).toFixed(2) + '" height="' + h.toFixed(2) + '" rx="1"><title>' + F.esc(r[0] + ': ' + r[1]) + '</title></rect><text x="' + (i * bw + bw / 2).toFixed(2) + '" y="57" font-size="3" text-anchor="middle" fill="currentColor">' + F.esc(r[0]) + '</text>'; });
		box.innerHTML = svg + '</svg>';
	});
})(window, document);
