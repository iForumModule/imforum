<?php
/**
 * Helpers shared by the admin scripts
 *
 * Only function definitions: including this file has no side effects, so the
 * request checks can be unit tested.
 *
 * @copyright	The iForum project
 * @license		GNU GPL v2, see LICENSE
 * @package		imforum
 * @since		1.0
 */

defined('ICMS_ROOT_PATH') || die('ImpressCMS root path not defined');

/**
 * Why a request may not run an admin operation, or null when it may
 *
 * Operations that write run only on POST with a valid security token. A POST
 * that confirms a deletion needs a valid token as well:
 * icms_ipf_Controller::handleObjectDeletion() and storeFromDefaultForm() do
 * not check it themselves.
 *
 * @param list<string> $writeOps operations that change data
 * @param callable(): bool $tokenValid checks (and spends) the token
 */
function imforum_admin_refusal(string $op, array $writeOps, string $method, bool $confirming, callable $tokenValid): ?string {
	$writes = in_array($op, $writeOps, true);
	if ($writes && $method !== 'POST') {
		return _AM_IMFORUM_POST_ONLY;
	}
	if (($writes || ($method === 'POST' && $confirming)) && !$tokenValid()) {
		return _AM_IMFORUM_BAD_TOKEN;
	}
	return null;
}

/**
 * The requested operation, after the checks of imforum_admin_refusal()
 *
 * A refused request goes back to the list of the current script.
 *
 * @param list<string> $writeOps
 */
function imforum_admin_op(array $writeOps): string {
	$op = strtolower((string) ($_POST['op'] ?? $_GET['op'] ?? ''));
	$op = (string) preg_replace('/[^a-z_]/', '', $op);

	$refusal = imforum_admin_refusal(
		$op,
		$writeOps,
		strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')),
		isset($_POST['confirm']),
		static fn (): bool => (bool) icms::$security->check()
	);
	if ($refusal !== null) {
		redirect_header(imforum_admin_url(basename((string) $_SERVER['SCRIPT_NAME'])), 3, $refusal);
		exit;
	}
	return $op;
}

function imforum_admin_url(string $script, string $query = ''): string {
	return IMFORUM_URL . 'admin/' . $script . ($query !== '' ? '?' . $query : '');
}

/**
 * An integer from the query string or the posted form
 */
function imforum_admin_int(string $name): int {
	return (int) ($_POST[$name] ?? $_GET[$name] ?? 0);
}

/**
 * Store the object posted from its IPF form, then redirect
 *
 * A multi-select with nothing chosen is not posted at all, and
 * icms_ipf_permission_Handler::saveItem_Permissions() fails on count(null)
 * when a permission is missing. Those fields become empty arrays first.
 *
 * @param list<string> $multiSelects other multi-select fields of the form
 */
function imforum_admin_store(icms_ipf_Handler $handler, string $created, string $modified, string $redirect, array $multiSelects = []): void {
	$fields = array_merge(array_column($handler->getPermissions() ?: [], 'perm_name'), $multiSelects);
	foreach ($fields as $field) {
		$_POST[$field] = array_map('intval', (array) ($_POST[$field] ?? []));
	}
	$controller = new icms_ipf_Controller($handler);
	$controller->storeFromDefaultForm($created, $modified, $redirect);
}

/**
 * Show the module's admin menu with one entry selected
 *
 * When the admin control panel rebuilds its menu cache it include_once's the
 * menu.php of every module into another module object, so on that first
 * request icms::$module ends up without a menu and displayAdminMenu() fails
 * on count(null). Including the file ourselves avoids that.
 */
function imforum_admin_menu(int $menuIndex, string $title): void {
	$module = icms::$module;
	// the core declares both as arrays, but they are null here
	if (empty($module->adminmenu) || empty($module->adminheadermenu)) {
		// in a scope of its own, so the file's loop variables stay there
		[$module->adminmenu, $module->adminheadermenu] = (static function (): array {
			$adminmenu = $headermenu = [];
			include dirname(__DIR__) . '/admin/menu.php';
			return [$adminmenu, $headermenu];
		})();
	}
	$module->displayAdminMenu($menuIndex, $title);
}

/**
 * Render one admin page: menu, title, optional intro and the content
 *
 * Pass a form as a closure: form elements such as the date picker add their
 * scripts to the theme, which exists only once icms_cp_header() has run.
 *
 * @param int $menuIndex position of the page in admin/menu.php
 * @param string|Closure(): string $content
 */
function imforum_admin_page(int $menuIndex, string $title, $content, string $intro = ''): void {
	global $icmsAdminTpl;

	icms_cp_header();
	imforum_admin_menu($menuIndex, $title);
	$icmsAdminTpl->assign('imforum_title', $title);
	$icmsAdminTpl->assign('imforum_intro', $intro);
	$icmsAdminTpl->assign('imforum_content', $content instanceof Closure ? $content() : $content);
	$icmsAdminTpl->display('db:imforum_admin.html.tpl');
	icms_cp_footer();
}

/**
 * Add an element to a form
 *
 * icms_form_Base::addElement() keeps a reference to the variable it was
 * given, so reusing that variable for the next element would replace the
 * earlier one. Passing through this function gives every element its own.
 */
function imforum_form_add(icms_form_Base $form, icms_form_Element $element, bool $required = false): void {
	$form->addElement($element, $required);
}

/**
 * The report of the importer as HTML: errors, warnings, the overview and the log
 *
 * @param array{ok: bool, errors: list<string>, warnings: list<string>, rows: list<array{label: string, source: int|string, target: int|string, note: string}>, log: list<string>} $report
 */
function imforum_import_report_html(array $report): string {
	$e = static fn ($text): string => htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
	$html = '';
	if ($report['errors']) {
		$html .= '<div class="errorMsg"><strong>' . $e(_AM_IMFORUM_IMPORT_RESULT_ERRORS) . '</strong><ul>';
		foreach ($report['errors'] as $message) {
			$html .= '<li>' . $e($message) . '</li>';
		}
		$html .= '</ul></div>';
	} else {
		$html .= '<div class="resultMsg">' . $e(_AM_IMFORUM_IMPORT_RESULT_OK) . '</div>';
	}
	if ($report['warnings']) {
		$html .= '<div class="confirmMsg"><strong>' . $e(_AM_IMFORUM_IMPORT_RESULT_WARNINGS) . '</strong><ul>';
		foreach ($report['warnings'] as $message) {
			$html .= '<li>' . $e($message) . '</li>';
		}
		$html .= '</ul></div>';
	}
	if ($report['rows']) {
		$html .= '<h3>' . $e(_AM_IMFORUM_IMPORT_RESULT_ROWS) . '</h3><table class="outer" cellspacing="1"><tr>'
			. '<th>' . $e(_AM_IMFORUM_IMPORT_COL_ITEM) . '</th><th>' . $e(_AM_IMFORUM_IMPORT_COL_SOURCE) . '</th><th>' . $e(_AM_IMFORUM_IMPORT_COL_TARGET) . '</th><th>' . $e(_AM_IMFORUM_IMPORT_COL_NOTE) . '</th></tr>';
		foreach ($report['rows'] as $i => $row) {
			$html .= '<tr class="' . ($i % 2 ? 'odd' : 'even') . '"><td>' . $e($row['label']) . '</td><td>' . $e($row['source']) . '</td><td>' . $e($row['target']) . '</td><td>' . $e($row['note']) . '</td></tr>';
		}
		$html .= '</table>';
	}
	if ($report['log']) {
		$html .= '<h3>' . $e(_AM_IMFORUM_IMPORT_RESULT_LOG) . '</h3><ul>';
		foreach ($report['log'] as $line) {
			$html .= '<li>' . $e($line) . '</li>';
		}
		$html .= '</ul>';
	}
	return $html;
}

/**
 * The progress bar of a stepped import and the script that drives it
 *
 * The script posts op=step until the answer says done; every answer brings the next
 * security token. When a request fails the bar stops and offers to resume from the
 * state kept in the session.
 *
 * @param array{percent?: int, label?: string, step?: int, steps?: int, done?: bool} $state
 */
function imforum_import_progress_html(array $state, string $url, string $token, string $tokenField): string {
	$e = static fn ($text): string => htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
	$percent = empty($state['done']) ? (int) floor(100 * ($state['step'] ?? 0) / max(1, $state['steps'] ?? 1)) : 100;
	$config = json_encode(['url' => $url, 'token' => $token, 'field' => $tokenField, 'failed' => _AM_IMFORUM_IMPORT_STEP_FAILED]);
	return '<div id="imforum-import" data-config="' . $e($config) . '">'
		. '<p><progress id="imforum-import-bar" max="100" value="' . $percent . '" style="width:60%"></progress> '
		. '<span id="imforum-import-percent">' . $percent . '%</span></p>'
		. '<p id="imforum-import-label">' . $e($state['label'] ?? '') . '</p>'
		. '<p id="imforum-import-error" class="errorMsg" style="display:none"></p>'
		. '<p id="imforum-import-retry" style="display:none"><a href="' . $e($url . '?op=resume') . '">' . $e(_AM_IMFORUM_IMPORT_RESUME) . '</a></p>'
		. '<noscript><p class="errorMsg">' . $e(_AM_IMFORUM_IMPORT_NEEDS_JS) . '</p></noscript></div>'
		. '<script src="' . $e(IMFORUM_URL . 'assets/js/import.js') . '"></script>';
}

/**
 * The hierarchy of categories, forums and subforums as nested, collapsible lists
 *
 * Each category lists its top level forums; a forum lists its subforums, to
 * any depth. A forum whose parent does not exist counts as top level, a forum
 * of a category that does not exist goes under a group of its own, and a
 * loop in the parent links is cut instead of followed. Every text is escaped.
 *
 * Each node is a <details> element, so the browser does the collapsing. The
 * nodes carry data-type and data-id for assets/js/tree.js, which handles
 * drag and drop when $moveUrl is given.
 *
 * @param list<array{id: int, title: string, url: string}> $categories in display order
 * @param list<array{id: int, cat_id: int, parent: int, name: string, url: string, active: bool, topics: int, posts: int}> $forums in display order
 * @param string $moveUrl where the script posts the new order; empty for a plain, read-only tree
 * @param string $token security token for that post
 * @param string $tokenField name of the form field the core reads the token from
 */
function imforum_admin_tree_html(array $categories, array $forums, string $moveUrl = '', string $token = '', string $tokenField = 'XOOPS_TOKEN_REQUEST'): string {
	$e = static fn ($text): string => htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');

	$byId = [];
	foreach ($forums as $forum) {
		$byId[$forum['id']] = $forum;
	}
	// children per parent, top level forums per category
	$children = [];
	$roots = [];
	foreach ($forums as $forum) {
		if ($forum['parent'] > 0 && $forum['parent'] !== $forum['id'] && isset($byId[$forum['parent']])) {
			$children[$forum['parent']][] = $forum;
		} else {
			$roots[$forum['cat_id']][] = $forum;
		}
	}

	$known = [];
	foreach ($categories as $category) {
		$known[$category['id']] = true;
	}

	$seen = [];
	$list = static function (array $items) use (&$list, &$seen, $children, $e): string {
		$html = '';
		foreach ($items as $forum) {
			if (isset($seen[$forum['id']])) {
				continue;
			}
			$seen[$forum['id']] = true;
			$sub = $list($children[$forum['id']] ?? []);
			$html .= '<li class="imforum-tree-forum' . ($forum['active'] ? '' : ' imforum-tree-inactive') . ($sub === '' ? ' imforum-tree-leaf' : '') . '" data-type="forum" data-id="' . (int) $forum['id'] . '">'
				. '<details open><summary>'
				. '<a href="' . $e($forum['url']) . '">' . $e($forum['name']) . '</a>'
				. ' <span class="imforum-tree-meta">'
				. $e(sprintf(_AM_IMFORUM_TREE_COUNTS, $forum['topics'], $forum['posts']))
				. ($forum['active'] ? '' : ' &middot; ' . $e(_AM_IMFORUM_TREE_INACTIVE))
				. '</span></summary><ul>' . $sub . '</ul></details></li>';
		}
		return $html;
	};

	$movable = $moveUrl !== '';
	$html = '<style>'
		. '.imforum-tree,.imforum-tree ul{list-style:none;margin:0;padding-left:1.5em}'
		. '.imforum-tree{padding-left:0}'
		. '.imforum-tree li{margin:.25em 0;padding-left:.5em;border-left:1px solid #bbb}'
		. '.imforum-tree-category>details>summary{font-weight:bold;margin-top:.5em}'
		. '.imforum-tree summary{cursor:pointer;padding:.15em .25em}'
		. '.imforum-tree-leaf>details>summary{list-style:none;cursor:default}'
		. '.imforum-tree-leaf>details>summary::-webkit-details-marker{display:none}'
		. '.imforum-tree-meta{color:#777;font-size:.9em;font-weight:normal}'
		. '.imforum-tree-inactive>details>summary>a{text-decoration:line-through}'
		. '.imforum-tree-tools{margin:0 0 .75em}'
		. '.imforum-tree-dragging{opacity:.4}'
		. '.imforum-tree-before>details>summary{box-shadow:0 -2px 0 #36c}'
		. '.imforum-tree-after>details>summary{box-shadow:0 2px 0 #36c}'
		. '.imforum-tree-inside>details>summary{background:#dfe9ff}'
		. '.imforum-tree-status{margin-left:.75em}'
		. '</style>'
		. '<p class="imforum-tree-tools"><button type="button" data-tree="expand">' . $e(_AM_IMFORUM_TREE_EXPAND) . '</button> '
		. '<button type="button" data-tree="collapse">' . $e(_AM_IMFORUM_TREE_COLLAPSE) . '</button>'
		. '<span class="imforum-tree-status" role="status"></span></p>'
		. '<ul class="imforum-tree"'
		. ($movable ? ' data-move-url="' . $e($moveUrl) . '" data-token="' . $e($token) . '" data-token-field="' . $e($tokenField) . '"'
			. ' data-msg-saved="' . $e(_AM_IMFORUM_TREE_SAVED) . '" data-msg-failed="' . $e(_AM_IMFORUM_TREE_SAVE_FAILED) . '"' : '')
		. '>';

	foreach ($categories as $category) {
		$html .= '<li class="imforum-tree-category" data-type="category" data-id="' . (int) $category['id'] . '"><details open><summary>'
			. '<a href="' . $e($category['url']) . '">' . $e($category['title']) . '</a></summary><ul>'
			. $list($roots[$category['id']] ?? []) . '</ul></details></li>';
	}

	// forums of a category that no longer exists
	$lost = '';
	foreach ($roots as $categoryId => $items) {
		if (!isset($known[$categoryId])) {
			$lost .= $list($items);
		}
	}
	// whatever is left belongs to a loop of parents without a way in
	$left = array_filter($forums, static fn (array $forum): bool => !isset($seen[$forum['id']]));
	if ($left) {
		$lost .= $list(array_values($left));
	}
	if ($lost !== '') {
		$html .= '<li class="imforum-tree-category" data-type="orphans"><details open><summary>' . $e(_AM_IMFORUM_TREE_NO_CATEGORY) . '</summary><ul>' . $lost . '</ul></details></li>';
	}

	$html .= '</ul>';
	if ($movable) {
		$html .= '<script src="' . $e(IMFORUM_URL . 'assets/js/tree.js') . '"></script>';
	} else {
		$html .= '<script>document.querySelectorAll("[data-tree]").forEach(function(b){b.onclick=function(){document.querySelectorAll(".imforum-tree details").forEach(function(d){d.open=b.dataset.tree==="expand"})}})</script>';
	}
	return $html;
}
