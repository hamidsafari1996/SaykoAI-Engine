/**
 * Copy post permalink from share buttons.
 */
(function () {
	'use strict';

	function getCopiedLabel() {
		if (window.saykoaiCopy && window.saykoaiCopy.copiedText) {
			return window.saykoaiCopy.copiedText;
		}
		return 'Copied!';
	}

	function copyText(text) {
		if (navigator.clipboard && navigator.clipboard.writeText) {
			return navigator.clipboard.writeText(text);
		}

		return new Promise(function (resolve, reject) {
			var input = document.createElement('textarea');
			input.value = text;
			input.setAttribute('readonly', '');
			input.style.position = 'absolute';
			input.style.left = '-9999px';
			document.body.appendChild(input);
			input.select();
			try {
				document.execCommand('copy');
				resolve();
			} catch (err) {
				reject(err);
			}
			document.body.removeChild(input);
		});
	}

	function onCopyClick(event) {
		var button = event.currentTarget;
		var url = button.getAttribute('data-post-link') || button.getAttribute('data-url');
		if (!url) {
			return;
		}

		event.preventDefault();

		copyText(url).then(function () {
			var originalHtml = button.innerHTML;
			button.innerHTML = getCopiedLabel();
			window.setTimeout(function () {
				button.innerHTML = originalHtml;
			}, 2000);
		});
	}

	document.addEventListener('DOMContentLoaded', function () {
		var buttons = document.querySelectorAll('.sa-copy-post-link, .copy-link-btn');
		buttons.forEach(function (button) {
			button.addEventListener('click', onCopyClick);
		});
	});
})();
