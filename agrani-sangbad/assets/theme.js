(function () {
	'use strict';
	document.documentElement.classList.add('js');

	var toggle = document.querySelector('.menu-toggle'), nav = document.getElementById('site-nav');
	if (toggle && nav) {
		toggle.addEventListener('click', function () {
			toggle.setAttribute('aria-expanded', String(nav.classList.toggle('is-open')));
		});
	}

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
				function () { say('লিংক কপি হয়েছে'); },
				function () { say('কপি করা যায়নি'); }
			);
		});
	});
})();
