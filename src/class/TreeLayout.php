<?php
/**
 * The order and nesting of categories and forums, as the admin tree sends it
 *
 * The browser sends the whole tree after a drag: categories in order, each
 * with its forums, each forum with its subforums. Moving a forum therefore
 * moves its subforums with it, because they stay in its list, and every
 * forum below a category gets that category as its cat_id.
 *
 * @copyright	The iForum project
 * @license		GNU GPL v2, see LICENSE
 * @package		imforum
 * @since		1.0
 */

defined('ICMS_ROOT_PATH') || die('ImpressCMS root path not defined');

include_once dirname(__DIR__) . '/include/common.php';

class mod_imforum_TreeLayout {

	/** Deeper than any sensible forum tree; stops a hostile payload early */
	public const MAX_DEPTH = 20;

	/**
	 * Check a posted tree and turn it into the values to store
	 *
	 * Refuses unknown ids, an id that appears twice and a tree that is too
	 * deep, so a parent loop cannot be stored.
	 *
	 * @param mixed $tree decoded JSON: list of {id, forums: list of {id, forums: ...}}
	 * @param list<int> $categoryIds ids that exist
	 * @param list<int> $forumIds ids that exist
	 * @return array{categories: array<int, int>, forums: array<int, array{cat_id: int, parent_forum: int, weight: int}>}|null id => weight, id => values; null when refused
	 */
	public static function flatten(mixed $tree, array $categoryIds, array $forumIds): ?array {
		if (!is_array($tree)) {
			return null;
		}
		$knownCategories = array_flip($categoryIds);
		$knownForums = array_flip($forumIds);
		$categories = [];
		$forums = [];

		$walk = static function (mixed $nodes, int $categoryId, int $parent, int $depth) use (&$walk, $knownForums, &$forums): bool {
			if (!is_array($nodes) || $depth > self::MAX_DEPTH) {
				return false;
			}
			$weight = 0;
			foreach ($nodes as $node) {
				$id = is_array($node) ? self::id($node['id'] ?? null) : 0;
				if ($id === 0 || !isset($knownForums[$id]) || isset($forums[$id])) {
					return false;
				}
				$forums[$id] = ['cat_id' => $categoryId, 'parent_forum' => $parent, 'weight' => $weight++];
				if (!$walk($node['forums'] ?? [], $categoryId, $id, $depth + 1)) {
					return false;
				}
			}
			return true;
		};

		$weight = 0;
		foreach ($tree as $node) {
			$id = is_array($node) ? self::id($node['id'] ?? null) : 0;
			if ($id === 0 || !isset($knownCategories[$id]) || isset($categories[$id])) {
				return null;
			}
			$categories[$id] = $weight++;
			if (!$walk($node['forums'] ?? [], $id, 0, 1)) {
				return null;
			}
		}
		return ['categories' => $categories, 'forums' => $forums];
	}

	private static function id(mixed $value): int {
		return (is_int($value) || (is_string($value) && ctype_digit($value))) ? (int) $value : 0;
	}

	/**
	 * Store a checked layout; the counters of the forums do not change
	 *
	 * @param array{categories: array<int, int>, forums: array<int, array{cat_id: int, parent_forum: int, weight: int}>} $layout
	 */
	public static function store(array $layout): bool {
		$ok = true;
		foreach ($layout['categories'] as $id => $weight) {
			$ok = mod_imforum_Db::ok('UPDATE ' . mod_imforum_Db::table('category') . ' SET weight = ? WHERE cat_id = ?', [$weight, $id]) && $ok;
		}
		foreach ($layout['forums'] as $id => $values) {
			$ok = mod_imforum_Db::ok(
				'UPDATE ' . mod_imforum_Db::table('forum') . ' SET cat_id = ?, parent_forum = ?, weight = ? WHERE forum_id = ?',
				[$values['cat_id'], $values['parent_forum'], $values['weight'], $id]
			) && $ok;
		}
		return $ok;
	}
}
