/**
 * Import page: drives the import one small step per request and shows the progress
 *
 * Posts op=step until the answer says done. Every answer carries the security
 * token for the next request. When a request fails the loop stops; the page then
 * offers to resume from the state kept in the session. The finished state stays there too, so a lost last answer can be asked for again.
 *
 * @license GNU GPL v2, see LICENSE
 */
(function () {
	'use strict';

	var root = document.getElementById('imforum-import');
	if (!root) {
		return;
	}
	var config = JSON.parse(root.getAttribute('data-config'));
	var bar = document.getElementById('imforum-import-bar');
	var percent = document.getElementById('imforum-import-percent');
	var label = document.getElementById('imforum-import-label');
	var error = document.getElementById('imforum-import-error');
	var retry = document.getElementById('imforum-import-retry');
	var result = document.getElementById('imforum-import-result');
	var token = config.token;
	var field = config.field;

	function fail(message, status) {
		error.textContent = message + (status ? ' (HTTP ' + status + ')' : '');
		error.style.display = '';
		retry.style.display = '';
	}

	function step() {
		var body = new URLSearchParams();
		body.set('op', 'step');
		body.set(field, token);
		var status = 0;
		fetch(config.url, {method: 'POST', body: body, credentials: 'same-origin', headers: {'Accept': 'application/json'}})
			.then(function (response) {
				status = response.status;
				return response.json().then(function (answer) {
					return {status: response.status, answer: answer};
				});
			})
			.then(function (reply) {
				var answer = reply.answer;
				token = answer.token || token;
				field = answer.field || field;
				if (answer.percent !== undefined) {
					bar.value = answer.percent;
					percent.textContent = answer.percent + '%';
				}
				label.textContent = answer.label || '';
				if (answer.done) {
					if (answer.html) {
						result.innerHTML = answer.html;
					}
					if (!answer.ok && !answer.html) {
						fail(answer.message || config.failed);
					}
					return;
				}
				if (!answer.ok) {
					fail(answer.message || config.failed);
					return;
				}
				step();
			})
			.catch(function () {
				fail(config.failed, status);
			});
	}

	step();
})();
