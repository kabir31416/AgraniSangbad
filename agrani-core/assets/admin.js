(function () {
	'use strict';
	document.querySelectorAll('.agrani-photo').forEach(function (box) {
		var input = box.querySelector('input'), img = box.querySelector('img'), frame;
		function show(url) {
			img.hidden = !url;
			if (url) { img.src = url; }
		}
		box.addEventListener('click', function (event) {
			var action = event.target.getAttribute('data-photo');
			if (action === 'clear') {
				input.value = '';
				show(box.getAttribute('data-default'));
			} else if (action === 'choose') {
				if (!frame) {
					frame = wp.media({ title: 'Choose an image', library: { type: 'image' }, multiple: false });
					frame.on('select', function () {
						var image = frame.state().get('selection').first().toJSON();
						input.value = image.id;
						show(image.sizes && image.sizes.medium ? image.sizes.medium.url : image.url);
					});
				}
				frame.open();
			}
		});
	});
})();
