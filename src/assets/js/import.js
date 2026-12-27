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
	var token = config.token;
	var field = config.field;

	/**
	 * The JSON object at the start of an answer, without whatever follows it
	 *
	 * Some sites append debug output to every page; the answer is still valid up to the closing brace.
	 */
	function leadingJson(text) {
		var depth = 0, inString = false, i, c;
		text = text.replace(/^\s+/, '');
		for (i = 0; i < text.length; i++) {
			c = text.charAt(i);
			if (inString) {
				if (c === '\\') {
					i++;
				} else if (c === '"') {
					inString = false;
				}
			} else if (c === '"') {
				inString = true;
			} else if (c === '{') {
				depth++;
			} else if (c === '}' && --depth === 0) {
				return text.slice(0, i + 1);
			}
		}
		return text;
	}

	function fail(message, status, detail) {
		error.textContent = message + (status ? ' (HTTP ' + status + ')' : '') + (detail ? ' ' + detail : '');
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
				return response.text();
			})
			.then(function (text) {
				var answer;
				try {
					answer = JSON.parse(leadingJson(text));
				} catch (e) {
					// not JSON: show the start of what the server sent, without markup
					throw new Error(text.replace(/<[^>]*>/g, ' ').replace(/\s+/g, ' ').trim().slice(0, 300) || 'empty answer');
				}
				token = answer.token || token;
				field = answer.field || field;
				if (answer.percent !== undefined) {
					bar.value = answer.percent;
					percent.textContent = answer.percent + '%';
				}
				label.textContent = answer.label || '';
				if (answer.done) {
					// looked up now: the box follows this script on the page, so it did not exist when the script started
					var result = document.getElementById('imforum-import-result');
					if (answer.html && result) {
						result.innerHTML = answer.html;
					}
					if (!answer.ok && !answer.html) {
						fail(answer.message || config.failed, status);
					}
					return;
				}
				if (!answer.ok) {
					fail(answer.message || config.failed, status);
					return;
				}
				step();
			})
			.catch(function (e) {
				fail(config.failed, status, e && e.message ? '[' + e.message + ']' : '');
			});
	}

	step();
})();
