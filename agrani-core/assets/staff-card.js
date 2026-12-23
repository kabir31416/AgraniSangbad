/* QR card: download as PNG, print, copy the profile link. Nothing leaves the browser. */
(function () {
	'use strict';

	function loadImage(src) {
		return new Promise(function (resolve, reject) {
			var img = new Image();
			img.onload = function () { resolve(img); };
			img.onerror = reject;
			img.src = src;
		});
	}

	function wrap(ctx, text, width) {
		var lines = [''];
		text.split(/\s+/).forEach(function (word) {
			var last = lines[lines.length - 1], next = last ? last + ' ' + word : word;
			if (last && ctx.measureText(next).width > width) { lines.push(word); } else { lines[lines.length - 1] = next; }
		});
		return lines;
	}

	async function drawCard(panel, data) {
		var W = 900, M = 70, font = getComputedStyle(panel).fontFamily || 'sans-serif';
		var logo = null, y = 80;
		if (data.logo) {
			// A logo on another domain cannot be exported; use the site name instead.
			try {
				if (new URL(data.logo, location.href).origin === location.origin) { logo = await loadImage(data.logo); }
			} catch (e) { logo = null; }
		}
		if (document.fonts && document.fonts.load) {
			await Promise.all([document.fonts.load('700 52px ' + font, data.name), document.fonts.load('400 34px ' + font, data.designation || data.name)]).catch(function () {});
		}
		var svg = panel.querySelector('svg').cloneNode(true);
		svg.setAttribute('width', 620);
		svg.setAttribute('height', 620);
		var qr = await loadImage('data:image/svg+xml;charset=utf-8,' + encodeURIComponent(new XMLSerializer().serializeToString(svg)));

		var canvas = document.createElement('canvas'), ctx = canvas.getContext('2d');
		ctx.font = '700 52px ' + font;
		var names = wrap(ctx, data.name, W - M * 2);
		ctx.font = '400 34px ' + font;
		var jobs = data.designation ? wrap(ctx, data.designation, W - M * 2) : [];
		canvas.width = W;
		canvas.height = 80 + 130 + 50 + names.length * 76 + jobs.length * 52 + 20 + 620 + 100;

		ctx.fillStyle = '#fff';
		ctx.fillRect(0, 0, W, canvas.height);
		ctx.strokeStyle = '#c9d0d3';
		ctx.lineWidth = 4;
		ctx.strokeRect(2, 2, W - 4, canvas.height - 4);
		ctx.textAlign = 'center';
		ctx.textBaseline = 'middle';
		ctx.fillStyle = '#17232b';

		if (logo && logo.width) {
			var scale = Math.min((W - M * 2) / logo.width, 130 / logo.height);
			ctx.drawImage(logo, (W - logo.width * scale) / 2, y + (130 - logo.height * scale) / 2, logo.width * scale, logo.height * scale);
		} else {
			ctx.font = '700 60px ' + font;
			ctx.fillText(data.site, W / 2, y + 65, W - M * 2);
		}
		y += 180;
		ctx.font = '700 52px ' + font;
		names.forEach(function (line) { ctx.fillText(line, W / 2, y + 38, W - M * 2); y += 76; });
		ctx.font = '400 34px ' + font;
		jobs.forEach(function (line) { ctx.fillText(line, W / 2, y + 26, W - M * 2); y += 52; });
		y += 20;
		ctx.drawImage(qr, (W - 620) / 2, y, 620, 620);
		ctx.fillText(data.host, W / 2, y + 620 + 34, W - M * 2);
		return canvas.toDataURL('image/png');
	}

	async function copy(text) {
		if (navigator.clipboard && window.isSecureContext) {
			try { return await navigator.clipboard.writeText(text); } catch (e) { /* Permission refused: use the older method. */ }
		}
		var area = document.createElement('textarea');
		area.value = text;
		area.setAttribute('readonly', '');
		area.style.cssText = 'position:fixed;top:0;opacity:0';
		document.body.appendChild(area);
		area.select();
		var ok = document.execCommand('copy');
		area.remove();
		if (!ok) { throw new Error('copy failed'); }
	}

	function print(png, title) {
		var frame = document.createElement('iframe');
		frame.style.cssText = 'position:fixed;width:0;height:0;border:0';
		document.body.appendChild(frame);
		var doc = frame.contentDocument, img = doc.createElement('img');
		doc.title = title;
		img.style.cssText = 'display:block;margin:0 auto;width:90mm';
		img.onload = function () {
			frame.contentWindow.focus();
			frame.contentWindow.print();
			setTimeout(function () { frame.remove(); }, 60000);
		};
		doc.body.appendChild(img);
		img.src = png;
	}

	document.querySelectorAll('[data-agrani-qr]').forEach(function (panel) {
		var data = JSON.parse(panel.getAttribute('data-agrani-qr')), status = panel.querySelector('.agrani-qr__status');
		panel.addEventListener('click', async function (event) {
			var action = event.target.getAttribute('data-qr');
			if (!action) { return; }
			status.textContent = '';
			try {
				if (action === 'copy') {
					await copy(data.url);
					status.textContent = 'লিংক কপি হয়েছে';
					return;
				}
				var png = await drawCard(panel, data);
				if (action === 'print') { print(png, data.name); return; }
				var link = document.createElement('a');
				link.href = png;
				link.download = data.file + '.png';
				document.body.appendChild(link);
				link.click();
				link.remove();
			} catch (e) {
				status.textContent = 'কাজটি করা যায়নি। আবার চেষ্টা করুন।';
			}
		});
	});
})();
