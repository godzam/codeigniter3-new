/*
 * REST API pages: copy buttons (API keys and docs) and the "Try it" forms of
 * /api/docs. The API key typed there is only kept in its input.
 */
(function () {
	'use strict';

	document.addEventListener('click', function (e) {
		var btn = e.target.closest('[data-copy]');
		if (!btn) { return; }
		var source = document.querySelector(btn.getAttribute('data-copy'));
		var text = source.value !== undefined ? source.value : source.textContent;

		// navigator.clipboard only exists on https and localhost.
		if (navigator.clipboard) {
			navigator.clipboard.writeText(text).then(function () { done(true); }, function () { done(false); });
		} else {
			if (source.select) { source.select(); } else { window.getSelection().selectAllChildren(source); }
			done(document.execCommand('copy'));
		}

		function done(ok) {
			window.App.toast(ok ? 'success' : 'error', ok ? 'Copied.' : 'Could not copy. Select the text and copy it.');
		}
	});

	var docs = document.getElementById('api-docs');
	if (!docs) { return; }

	docs.addEventListener('submit', function (e) {
		var form = e.target.closest('.api-try');
		if (!form) { return; }
		e.preventDefault();

		var key = document.getElementById('api-key');
		var result = form.querySelector('[data-role=result]');
		var button = form.querySelector('button[type=submit]');
		result.hidden = false;
		if (key.value.trim() === '') {
			result.textContent = 'Type your API key at the top of this page first.';
			return;
		}

		// credentials: omit, so what you see is what a client without a login sees.
		var options = { method: form.getAttribute('data-method'), credentials: 'omit', headers: { 'X-API-Key': key.value.trim() } };
		if (form.elements.body) {
			options.headers['Content-Type'] = 'application/json';
			options.body = form.elements.body.value;
		}
		button.disabled = true;
		result.textContent = 'Sending…';

		fetch(docs.getAttribute('data-base') + '/' + form.elements.path.value.trim().replace(/^\/+/, ''), options).then(function (r) {
			return r.text().then(function (text) {
				try { text = JSON.stringify(JSON.parse(text), null, 2); } catch (ignore) { /* not JSON: shown as it is */ }
				result.textContent = r.status + ' ' + r.statusText + (text ? '\n\n' + text : '');
			});
		}).catch(function () {
			result.textContent = 'The request could not be sent.';
		}).then(function () { button.disabled = false; });
	});
})();
