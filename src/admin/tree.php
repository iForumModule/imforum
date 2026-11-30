<?php
/**
 * Hierarchy: categories, forums and subforums as a tree
 *
 * Each name links to its edit form. The tree can be collapsed, and a drag and
 * drop posts the new order to this script (op=move), which answers in JSON.
 *
 * @copyright	The iForum project
 * @license		GNU GPL v2, see LICENSE
 * @package		imforum
 * @since		1.0
 */

include_once __DIR__ . '/admin_header.php';

$categoryHandler = icms_getModuleHandler('category', IMFORUM_DIRNAME);
$forumHandler = icms_getModuleHandler('forum', IMFORUM_DIRNAME);

/** The name of the form field the core reads its security token from */
$tokenField = (defined('_TOKEN') ? _TOKEN : 'XOOPS_TOKEN') . '_REQUEST';

if (strtolower((string) ($_POST['op'] ?? '')) === 'move') {
	// Called by assets/js/tree.js: answers in JSON and hands out a fresh token
	$respond = static function (bool $ok, string $message = '') use ($tokenField): never {
		header('Content-Type: application/json; charset=UTF-8');
		echo json_encode(['ok' => $ok, 'message' => $message, 'token' => icms::$security->createToken(), 'field' => $tokenField]);
		exit;
	};
	if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? '')) !== 'POST' || !icms::$security->check()) {
		http_response_code(403);
		$respond(false, _AM_IMFORUM_BAD_TOKEN);
	}
	$layout = mod_imforum_TreeLayout::flatten(
		json_decode((string) ($_POST['tree'] ?? ''), true),
		array_map('intval', array_keys($categoryHandler->getObjects(null, true))),
		array_map('intval', array_keys($forumHandler->getObjects(null, true)))
	);
	if ($layout === null || !mod_imforum_TreeLayout::store($layout)) {
		http_response_code(400);
		$respond(false, _AM_IMFORUM_TREE_SAVE_FAILED);
	}
	$respond(true);
}

$criteria = new icms_db_criteria_Compo();
$criteria->setSort('weight');
$criteria->setOrder('ASC');
$categories = [];
foreach ($categoryHandler->getObjects($criteria, true) as $category) {
	$categories[] = [
		'id' => (int) $category->id(),
		'title' => (string) $category->getVar('cat_title', 'n'),
		'url' => imforum_admin_url('category.php', 'op=mod&cat_id=' . (int) $category->id()),
	];
}

$forums = [];
$criteria = new icms_db_criteria_Compo();
$criteria->setSort('weight');
$criteria->setOrder('ASC');
foreach ($forumHandler->getObjects($criteria, true) as $forum) {
	$forums[] = [
		'id' => (int) $forum->id(),
		'cat_id' => (int) $forum->getVar('cat_id', 'n'),
		'parent' => (int) $forum->getVar('parent_forum', 'n'),
		'name' => (string) $forum->getVar('forum_name', 'n'),
		'url' => imforum_admin_url('forum.php', 'op=mod&forum_id=' . (int) $forum->id()),
		'active' => (int) $forum->getVar('forum_active', 'n') === 1,
		'topics' => (int) $forum->getVar('forum_topics', 'n'),
		'posts' => (int) $forum->getVar('forum_posts', 'n'),
	];
}

imforum_admin_page(10, _AM_IMFORUM_TREE, $categories || $forums ? imforum_admin_tree_html($categories, $forums, imforum_admin_url('tree.php'), icms::$security->createToken(), $tokenField) : '<p>' . _AM_IMFORUM_TREE_EMPTY . '</p>', _AM_IMFORUM_TREE_DSC);
