<?php
/**
 * Hierarchy: categories, forums and subforums as a tree
 *
 * Read only; each name links to its edit form.
 *
 * @copyright	The iForum project
 * @license		GNU GPL v2, see LICENSE
 * @package		imforum
 * @since		1.0
 */

include_once __DIR__ . '/admin_header.php';

$categoryHandler = icms_getModuleHandler('category', IMFORUM_DIRNAME);
$forumHandler = icms_getModuleHandler('forum', IMFORUM_DIRNAME);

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

imforum_admin_page(10, _AM_IMFORUM_TREE, $categories || $forums ? imforum_admin_tree_html($categories, $forums) : '<p>' . _AM_IMFORUM_TREE_EMPTY . '</p>', _AM_IMFORUM_TREE_DSC);
