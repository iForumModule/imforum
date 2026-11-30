/**
 * Hierarchy page: collapse, expand and drag and drop with browser APIs only
 *
 * Dropping on the top or bottom quarter of a row puts the dragged item before
 * or after it; dropping on the middle makes a forum a child of the row. A
 * category can only be placed among the categories. The script posts
 * only the move after every drop (item, new parent or category, next sibling);
 * moving a parent keeps its children with it, and the server decides what is
 * stored.
 *
 * @license GNU GPL v2, see LICENSE
 */
(function () {
	'use strict';

	var root = document.querySelector('.imforum-tree');
	if (!root) {
		return;
	}
	var status = document.querySelector('.imforum-tree-status');
	var dragged = null;
	var busy = false;

	function say(text) {
		if (status) {
			status.textContent = text;
		}
	}

	function details(open) {
		root.querySelectorAll('details').forEach(function (d) { d.open = open; });
	}
	document.querySelectorAll('[data-tree]').forEach(function (button) {
		button.addEventListener('click', function () { details(button.dataset.tree === 'expand'); });
	});

	function listOf(li) {
		return li.querySelector(':scope > details > ul');
	}

	function refreshLeaves() {
		root.querySelectorAll('li[data-type]').forEach(function (li) {
			var list = listOf(li);
			li.classList.toggle('imforum-tree-leaf', li.dataset.type === 'forum' && !!list && !list.children.length);
		});
	}

	/** The move to send: the item, its new parent or category and the sibling after it */
	function describe(li) {
		var move = {type: li.dataset.type, id: li.dataset.id, parent: '0', category: '0', before: '0'};
		var holder = li.parentNode.closest('li[data-type]');
		if (holder && holder.dataset.type === 'forum') {
			move.parent = holder.dataset.id;
		}
		var category = li.parentNode.closest('li[data-type="category"]');
		if (category) {
			move.category = category.dataset.id;
		}
		if (li.dataset.type === 'category') {
			move.category = '0';
		}
		var next = li.nextElementSibling;
		if (next && next.dataset.id) {
			move.before = next.dataset.id;
		}
		return move;
	}

	function save(move, reload) {
		if (!root.dataset.moveUrl || busy) {
			return;
		}
		busy = true;
		var body = new URLSearchParams();
		body.set('op', 'move');
		Object.keys(move).forEach(function (key) { body.set(key, move[key]); });
		body.set(root.dataset.tokenField, root.dataset.token);
		fetch(root.dataset.moveUrl, {method: 'POST', body: body, credentials: 'same-origin', headers: {'Accept': 'application/json'}})
			.then(function (response) { return response.json(); })
			.then(function (data) {
				if (data.token) {
					root.dataset.token = data.token;
				}
				if (!data.ok) {
					throw new Error(data.message || 'failed');
				}
				say(root.dataset.msgSaved);
			})
			.catch(function () {
				say(root.dataset.msgFailed);
				reload();
			})
			.then(function () { busy = false; });
	}

	function zone(event, row) {
		var box = row.getBoundingClientRect();
		var y = (event.clientY - box.top) / Math.max(1, box.height);
		return y < 0.25 ? 'before' : (y > 0.75 ? 'after' : 'inside');
	}

	function clear() {
		root.querySelectorAll('.imforum-tree-before, .imforum-tree-after, .imforum-tree-inside').forEach(function (li) {
			li.classList.remove('imforum-tree-before', 'imforum-tree-after', 'imforum-tree-inside');
		});
	}

	/** Where the dragged item would go, or null when that is not allowed */
	function target(event) {
		var row = event.target.closest ? event.target.closest('li[data-type]') : null;
		if (!dragged || !row || row === dragged || dragged.contains(row)) {
			return null;
		}
		var kind = row.dataset.type;
		var where = zone(event, row.querySelector(':scope > details > summary'));
		if (kind === 'orphans' || row.closest('li[data-type="orphans"]')) {
			// the group of forums without a category is only a place to drag them out of
			return null;
		}
		if (dragged.dataset.type === 'category') {
			// categories only go between categories
			return kind === 'category' ? {row: row, where: where === 'after' ? 'after' : 'before'} : null;
		}
		if (kind === 'category' && where !== 'inside') {
			where = 'inside';
		}
		return {row: row, where: where};
	}

	root.querySelectorAll('li[data-type="forum"], li[data-type="category"]').forEach(function (li) {
		var summary = li.querySelector(':scope > details > summary');
		summary.draggable = true;
		summary.addEventListener('dragstart', function (event) {
			dragged = li;
			li.classList.add('imforum-tree-dragging');
			event.dataTransfer.effectAllowed = 'move';
			event.dataTransfer.setData('text/plain', li.dataset.type + ':' + li.dataset.id);
			event.stopPropagation();
		});
		summary.addEventListener('dragend', function () {
			if (dragged) {
				dragged.classList.remove('imforum-tree-dragging');
			}
			dragged = null;
			clear();
		});
	});

	root.addEventListener('dragover', function (event) {
		var t = target(event);
		clear();
		if (t) {
			event.preventDefault();
			event.dataTransfer.dropEffect = 'move';
			t.row.classList.add('imforum-tree-' + t.where);
		}
	});

	root.addEventListener('drop', function (event) {
		var t = target(event);
		clear();
		if (!t) {
			return;
		}
		event.preventDefault();
		var item = dragged;
		if (t.where === 'inside') {
			var list = listOf(t.row);
			list.appendChild(item);
			t.row.querySelector(':scope > details').open = true;
		} else if (t.where === 'before') {
			t.row.parentNode.insertBefore(item, t.row);
		} else {
			t.row.parentNode.insertBefore(item, t.row.nextSibling);
		}
		refreshLeaves();
		say('…');
		save(describe(item), function () { window.location.reload(); });
		item.classList.remove('imforum-tree-dragging');
	});
}());
