(function () {
	'use strict';
	document.documentElement.classList.add('js');

	var toggle = document.querySelector('.menu-toggle'), nav = document.getElementById('site-nav');
	if (toggle && nav) {
		toggle.addEventListener('click', function () {
			toggle.setAttribute('aria-expanded', String(nav.classList.toggle('is-open')));
		});
	}

	// Latest / Popular: two headed lists without script, tabs with it.
	document.querySelectorAll('[data-switcher]').forEach(function (box) {
		var panels = Array.prototype.slice.call(box.children), bar;
		if (panels.length < 2) { return; }
		bar = document.createElement('div');
		bar.className = 'switcher__tabs';
		bar.setAttribute('role', 'tablist');
		function show(index, focus) {
			panels.forEach(function (panel, i) {
				panel.hidden = i !== index;
				bar.children[i].setAttribute('aria-selected', String(i === index));
				bar.children[i].tabIndex = i === index ? 0 : -1;
			});
			if (focus) { bar.children[index].focus(); }
		}
		panels.forEach(function (panel, i) {
			var heading = panel.querySelector('h2'), tab = document.createElement('button');
			tab.type = 'button';
			tab.textContent = heading.textContent;
			tab.id = panel.id + '-tab';
			tab.setAttribute('role', 'tab');
			tab.setAttribute('aria-controls', panel.id);
			tab.addEventListener('click', function () { show(i); });
			tab.addEventListener('keydown', function (event) {
				if (event.key === 'ArrowRight' || event.key === 'ArrowLeft') {
					show((i + (event.key === 'ArrowRight' ? 1 : panels.length - 1)) % panels.length, true);
				}
			});
			bar.appendChild(tab);
			heading.remove();
			panel.setAttribute('role', 'tabpanel');
			panel.setAttribute('aria-labelledby', tab.id);
		});
		box.insertBefore(bar, box.firstChild);
		show(0);
	});

	function copyOld(text) {
		var area = document.createElement('textarea');
		area.value = text;
		area.setAttribute('readonly', '');
		area.style.cssText = 'position:fixed;top:0;opacity:0';
		document.body.appendChild(area);
		area.select();
		var ok = document.execCommand('copy');
		area.remove();
		return ok ? Promise.resolve() : Promise.reject();
	}

	function copy(text) {
		if (navigator.clipboard && window.isSecureContext) {
			return navigator.clipboard.writeText(text).catch(function () { return copyOld(text); });
		}
		return copyOld(text);
	}

	document.querySelectorAll('[data-copy]').forEach(function (button) {
		var status = button.parentNode.querySelector('.share__status'), timer;
		function say(text) {
			status.textContent = text;
			clearTimeout(timer);
			timer = setTimeout(function () { status.textContent = ''; }, 4000);
		}
		button.addEventListener('click', function () {
			copy(button.getAttribute('data-copy')).then(
				function () { say(window.agraniTheme.copied); },
				function () { say(window.agraniTheme.failed); }
			);
		});
	});
})();
