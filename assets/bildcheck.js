(function () {
	var old = document.getElementById('sh-bildcheck');
	if (old) { old.remove(); }
	document.querySelectorAll('[data-sh-bildcheck]').forEach(function (i) { i.style.outline = i.dataset.shBildcheck; delete i.dataset.shBildcheck; });

	var dpr = window.devicePixelRatio || 1, rows = [], skipped = 0;
	Array.prototype.forEach.call(document.images, function (i) {
		var src = i.currentSrc;
		if (!i.complete || !i.naturalWidth || !src || src.indexOf('data:') === 0) { return; }
		var r = i.getBoundingClientRect();
		if (r.width < 60 || r.height < 40 || /\.svg([?#]|$)/i.test(src)) { return; }
		var pic = i.closest('picture'), sets = [i.srcset];
		if (pic) { pic.querySelectorAll('source').forEach(function (s) { sets.push(s.srcset); }); }
		var set = sets.filter(Boolean).join(', '), loaded = 0;
		set.split(/,\s+(?=\S)/).some(function (c) {
			var p = c.trim().split(/\s+/);
			if (p[1] && /w$/.test(p[1])) {
				try { if (new URL(p[0], location.href).href === src) { loaded = parseInt(p[1], 10); return true; } } catch (e) {}
			}
			return false;
		});
		if (!loaded && !set) { loaded = i.naturalWidth; }
		if (!loaded) { skipped++; return; }
		var need = Math.round(r.width * dpr);
		rows.push({ img: i, file: src.split('?')[0].split('/').pop(), shown: Math.round(r.width), need: need, loaded: loaded, f: loaded / need, sizes: i.getAttribute('sizes') || (set ? '(fehlt)' : 'kein srcset') });
	});
	rows.sort(function (a, b) { return b.f - a.f; });

	var red = 0, yellow = 0;
	rows.forEach(function (r) {
		var c = r.f > 2 ? '#d92d20' : r.f > 1.5 ? '#f79009' : '#12b76a';
		if (r.f > 2) { red++; } else if (r.f > 1.5) { yellow++; }
		r.img.dataset.shBildcheck = r.img.style.outline || '';
		r.img.style.outline = '4px solid ' + c;
		r.color = c;
	});

	var host = document.createElement('div');
	host.id = 'sh-bildcheck';
	host.style.cssText = 'position:fixed;top:12px;right:12px;z-index:2147483647;width:min(560px,calc(100vw - 24px));max-height:80vh';
	var root = host.attachShadow ? host.attachShadow({ mode: 'open' }) : host;
	function esc(s) { return String(s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); }
	var fmt = function (n) { return n.toFixed(1).replace('.', ','); };
	var html = '<style>*{box-sizing:border-box}.p{font:13px/1.4 system-ui,sans-serif;color:#111;background:#fff;border:2px solid #111;box-shadow:0 8px 24px rgba(0,0,0,.25);max-height:80vh;overflow:auto}'
		+ '.h{display:flex;justify-content:space-between;align-items:center;padding:10px 12px;background:#111;color:#fff;position:sticky;top:0}.h b{font-size:14px}'
		+ 'button{font:inherit;background:#fff;color:#111;border:0;padding:3px 9px;cursor:pointer}.s{padding:10px 12px;border-bottom:1px solid #ddd}'
		+ 'table{width:100%;border-collapse:collapse}td,th{padding:5px 8px;border-bottom:1px solid #eee;text-align:left;vertical-align:top}th{background:#f5f5f5;position:sticky;top:40px}'
		+ 'td.n{text-align:right;white-space:nowrap}tr{cursor:pointer}tr:hover td{background:#fafafa}.d{display:inline-block;width:10px;height:10px;margin-right:6px}'
		+ '.f{word-break:break-all}.z{font-size:11px;color:#555;word-break:break-all}.foot{padding:8px 12px;font-size:11px;color:#555}a{color:#111}</style>'
		+ '<div class="p"><div class="h"><b>Bildgrößen-Check</b><button type="button">Schließen</button></div>'
		+ '<div class="s">' + rows.length + ' Bilder geprüft bei ' + Math.round(window.innerWidth) + ' px Fensterbreite und Pixeldichte ' + fmt(dpr) + '. '
		+ '<b style="color:#d92d20">' + red + ' mehr als 2-mal zu groß</b>, <b style="color:#b54708">' + yellow + ' 1,5- bis 2-mal zu groß</b>.'
		+ (skipped ? ' ' + skipped + ' Bilder ohne messbare Breite übersprungen.' : '')
		+ (rows.length ? '' : ' Keine messbaren Bilder gefunden. Teste eine Seite mit Fotos und scroll vorher einmal nach unten.') + '</div>'
		+ '<table><thead><tr><th>Bild</th><th>angezeigt</th><th>nötig</th><th>geladen</th><th>Faktor</th></tr></thead><tbody>';
	rows.forEach(function (r, n) {
		html += '<tr data-n="' + n + '"><td><span class="d" style="background:' + r.color + '"></span><span class="f">' + esc(r.file.slice(0, 60)) + '</span><div class="z">' + (r.sizes === 'kein srcset' ? 'ohne srcset' : 'sizes: ' + esc(r.sizes.slice(0, 120))) + '</div></td>'
			+ '<td class="n">' + r.shown + ' px</td><td class="n">' + r.need + ' px</td><td class="n">' + r.loaded + ' px</td><td class="n">' + fmt(r.f) + '×</td></tr>';
	});
	html += '</tbody></table><div class="foot">Bilder mit Lazy Loading zählen erst, wenn sie geladen sind: einmal nach unten scrollen und den Check erneut starten. '
		+ 'Nach dem Ändern der Fenstergröße die Seite neu laden, sonst behält der Browser größere Dateien. '
		+ 'Es werden keine Daten übertragen. <a href="https://www.seo-head.de/bildgroessen-check/" target="_blank" rel="noopener">seo-head.de</a></div></div>';
	root.innerHTML = html;
	root.querySelector('button').addEventListener('click', function () {
		host.remove();
		rows.forEach(function (r) { r.img.style.outline = r.img.dataset.shBildcheck; delete r.img.dataset.shBildcheck; });
	});
	root.querySelectorAll('tr[data-n]').forEach(function (tr) {
		tr.addEventListener('click', function () { rows[tr.dataset.n].img.scrollIntoView({ behavior: 'smooth', block: 'center' }); });
	});
	document.body.appendChild(host);
})();
