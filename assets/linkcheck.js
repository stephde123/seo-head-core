(function () {
	var old = document.getElementById('sh-linkcheck');
	if (old) { old.remove(); }
	document.querySelectorAll('[data-sh-linkcheck]').forEach(function (a) { a.style.outline = a.dataset.shLinkcheck; delete a.dataset.shLinkcheck; });

	var colors = { follow: '#12b76a', nofollow: '#d92d20', ugc: '#f79009', sponsored: '#7a5af8' };
	var meta = document.querySelector('meta[name="robots" i]'), metaNf = meta && /nofollow|none/i.test(meta.content);
	var rows = [], count = { follow: 0, nofollow: 0, ugc: 0, sponsored: 0 }, ext = 0;
	Array.prototype.forEach.call(document.querySelectorAll('a[href]'), function (a) {
		var u;
		try { u = new URL(a.getAttribute('href'), location.href); } catch (e) { return; }
		if (!/^https?:$/.test(u.protocol)) { return; }
		var rel = (a.getAttribute('rel') || '').toLowerCase().split(/\s+/).filter(Boolean);
		var type = rel.indexOf('sponsored') > -1 ? 'sponsored' : rel.indexOf('ugc') > -1 ? 'ugc' : rel.indexOf('nofollow') > -1 ? 'nofollow' : 'follow';
		var external = u.hostname.replace(/^www\./, '') !== location.hostname.replace(/^www\./, '');
		if (external) { ext++; }
		count[type]++;
		a.dataset.shLinkcheck = a.style.outline || '';
		a.style.outline = '3px solid ' + colors[type];
		var text = (a.textContent || '').replace(/\s+/g, ' ').trim() || (a.querySelector('img') ? '[Bild] ' + (a.querySelector('img').alt || '') : '');
		rows.push({ a: a, type: type, rel: rel.join(' '), external: external, host: u.hostname, href: u.href, text: text, bad: rel.indexOf('dofollow') > -1 });
	});

	var host = document.createElement('div');
	host.id = 'sh-linkcheck';
	host.style.cssText = 'position:fixed;top:12px;right:12px;z-index:2147483647;width:min(620px,calc(100vw - 24px));max-height:80vh';
	var root = host.attachShadow ? host.attachShadow({ mode: 'open' }) : host;
	function esc(s) { return String(s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); }
	function label(t) { return t === 'follow' ? 'ohne Attribut' : t; }
	var html = '<style>*{box-sizing:border-box}.p{font:13px/1.4 system-ui,sans-serif;color:#111;background:#fff;border:2px solid #111;box-shadow:0 8px 24px rgba(0,0,0,.25);max-height:80vh;overflow:auto}'
		+ '.h{display:flex;justify-content:space-between;align-items:center;padding:10px 12px;background:#111;color:#fff;position:sticky;top:0}.h b{font-size:14px}'
		+ 'button{font:inherit;background:#fff;color:#111;border:0;padding:3px 9px;cursor:pointer}.s{padding:10px 12px;border-bottom:1px solid #ddd}.s label{display:block;margin-top:6px}'
		+ 'table{width:100%;border-collapse:collapse}td,th{padding:5px 8px;border-bottom:1px solid #eee;text-align:left;vertical-align:top}th{background:#f5f5f5;position:sticky;top:40px}'
		+ 'tr{cursor:pointer}tr:hover td{background:#fafafa}.d{display:inline-block;width:10px;height:10px;margin-right:6px}.w{color:#d92d20;font-weight:600}'
		+ '.f{word-break:break-all}.z{font-size:11px;color:#555;word-break:break-all}.foot{padding:8px 12px;font-size:11px;color:#555}a{color:#111}.hide{display:none}</style>'
		+ '<div class="p"><div class="h"><b>Link-Check</b><button type="button">Schließen</button></div>'
		+ '<div class="s">' + rows.length + ' Links, davon ' + ext + ' extern. '
		+ ['follow', 'nofollow', 'ugc', 'sponsored'].map(function (t) { return '<span class="d" style="background:' + colors[t] + '"></span>' + label(t) + ': <b>' + count[t] + '</b>'; }).join(' &nbsp; ')
		+ (metaNf ? '<div class="w">Meta-Robots enthält nofollow: Google folgt keinem Link dieser Seite, egal welches Attribut er trägt.</div>' : '')
		+ '<label><input type="checkbox" checked> nur externe Links anzeigen</label></div>'
		+ '<table><thead><tr><th>Ziel und Ankertext</th><th>rel</th></tr></thead><tbody>';
	rows.forEach(function (r, n) {
		html += '<tr data-n="' + n + '"' + (r.external ? '' : ' class="int hide"') + '><td><span class="d" style="background:' + colors[r.type] + '"></span><span class="f">' + esc(r.host) + '</span>'
			+ '<div class="z">' + esc(r.text.slice(0, 90) || '(ohne Text)') + '</div></td>'
			+ '<td>' + (r.rel ? esc(r.rel) : '–') + (r.bad ? '<div class="w">„dofollow“ gibt es nicht, der Wert wird ignoriert</div>' : '') + '</td></tr>';
	});
	html += '</tbody></table><div class="foot">Grün heißt: kein nofollow, ugc oder sponsored. Werte wie noopener oder noreferrer haben keinen Einfluss auf Google. '
		+ 'Links, die erst nach einem Klick oder per JavaScript erscheinen, fehlen hier. Es werden keine Daten übertragen. '
		+ '<a href="https://www.seo-head.de/dofollow-liste/" target="_blank" rel="noopener">seo-head.de</a></div></div>';
	root.innerHTML = html;
	root.querySelector('button').addEventListener('click', function () {
		host.remove();
		rows.forEach(function (r) { r.a.style.outline = r.a.dataset.shLinkcheck; delete r.a.dataset.shLinkcheck; });
	});
	root.querySelector('input').addEventListener('change', function (e) {
		root.querySelectorAll('tr.int').forEach(function (tr) { tr.classList.toggle('hide', e.target.checked); });
	});
	root.querySelectorAll('tr[data-n]').forEach(function (tr) {
		tr.addEventListener('click', function () { rows[tr.dataset.n].a.scrollIntoView({ behavior: 'smooth', block: 'center' }); });
	});
	document.body.appendChild(host);
})();
