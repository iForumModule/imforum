<?php
/**
 * Moving one category or forum in the admin tree
 *
 * The browser sends only the move: which item, under which parent or
 * category, and in front of which sibling. Only the moved item and the
 * siblings whose weight has to change are written, so the cost does not grow
 * with the size of the tree. A forum keeps its subforums, and they take the
 * category of their parent along.
 *
 * @copyright	The iForum project
 * @license		GNU GPL v2, see LICENSE
 * @package		imforum
 * @since		1.0
 */

defined('ICMS_ROOT_PATH') || die('ImpressCMS root path not defined');

include_once dirname(__DIR__) . '/include/common.php';

class mod_imforum_TreeLayout {

	/** Stops a damaged parent chain from looping forever */
	private const MAX_DEPTH = 50;

	/**
	 * New weights for a list of siblings after one of them is put in front of another
	 *
	 * @param array<int, int> $siblings id => weight, in display order; the moved item may or may not be in it
	 * @param int $before the sibling the item goes in front of; 0 puts it last
	 * @return array<int, int>|null id => weight, only for entries that change; null when $before is not a sibling
	 */
	public static function reorder(array $siblings, int $id, int $before): ?array {
		$order = array_values(array_filter(array_keys($siblings), static fn (int $other): bool => $other !== $id));
		if ($before === 0) {
			$order[] = $id;
		} else {
			$position = array_search($before, $order, true);
			if ($position === false || $before === $id) {
				return null;
			}
			array_splice($order, $position, 0, [$id]);
		}
		$changes = [];
		foreach ($order as $weight => $other) {
			if (!isset($siblings[$other]) || $siblings[$other] !== $weight) {
				$changes[$other] = $weight;
			}
		}
		return $changes;
	}

	/**
	 * Move a category in front of another one (0: last)
	 */
	public static function moveCategory(int $id, int $before): bool {
		$table = mod_imforum_Db::table('category');
		$siblings = self::pairs(mod_imforum_Db::rows("SELECT cat_id, weight FROM $table ORDER BY weight, cat_id"));
		if (!isset($siblings[$id])) {
			return false;
		}
		$changes = self::reorder($siblings, $id, $before);
		return $changes !== null && self::writeWeights($table, 'cat_id', $changes);
	}

	/**
	 * Move a forum under a parent forum, or to the top level of a category
	 *
	 * @param int $parent the new parent forum; 0 for the top level of $category
	 * @param int $category used when $parent is 0; the category of the parent wins otherwise
	 * @param int $before the sibling it goes in front of; 0 puts it last
	 */
	public static function moveForum(int $id, int $parent, int $category, int $before): bool {
		$table = mod_imforum_Db::table('forum');
		$current = mod_imforum_Db::row("SELECT cat_id, parent_forum FROM $table WHERE forum_id = ?", [$id]);
		if (!$current) {
			return false;
		}
		if ($parent > 0) {
			// not under itself or one of its own subforums
			$walk = $parent;
			for ($depth = 0; $walk > 0; $depth++) {
				if ($walk === $id || $depth > self::MAX_DEPTH) {
					return false;
				}
				$walk = mod_imforum_Db::value("SELECT parent_forum FROM $table WHERE forum_id = ?", [$walk]);
			}
			$category = mod_imforum_Db::value("SELECT cat_id FROM $table WHERE forum_id = ?", [$parent]);
			if ($category === 0) {
				return false;
			}
		} elseif (mod_imforum_Db::value('SELECT COUNT(*) FROM ' . mod_imforum_Db::table('category') . ' WHERE cat_id = ?', [$category]) === 0) {
			return false;
		}

		$siblings = self::pairs(mod_imforum_Db::rows(
			"SELECT forum_id, weight FROM $table WHERE parent_forum = ? AND cat_id = ? AND forum_id <> ? ORDER BY weight, forum_id",
			[$parent, $category, $id]
		));
		$changes = self::reorder($siblings, $id, $before);
		if ($changes === null) {
			return false;
		}

		$ok = mod_imforum_Db::ok("UPDATE $table SET cat_id = ?, parent_forum = ? WHERE forum_id = ?", [$category, $parent, $id]);
		$ok = self::writeWeights($table, 'forum_id', $changes) && $ok;
		if ((int) $current[0] !== $category) {
			$ok = self::moveDescendants($table, $id, $category) && $ok;
		}
		return $ok;
	}

	/**
	 * Give every subforum below a forum the category of that forum, level by level
	 */
	private static function moveDescendants(string $table, int $id, int $category): bool {
		$ok = true;
		$level = [$id];
		for ($depth = 0; $level && $depth <= self::MAX_DEPTH; $depth++) {
			$marks = mod_imforum_Db::marks($level);
			$next = array_map('intval', array_column(mod_imforum_Db::rows("SELECT forum_id FROM $table WHERE parent_forum IN ($marks)", $level), 0));
			if ($next) {
				$ok = mod_imforum_Db::ok('UPDATE ' . $table . ' SET cat_id = ? WHERE forum_id IN (' . mod_imforum_Db::marks($next) . ')', array_merge([$category], $next)) && $ok;
			}
			$level = $next;
		}
		return $ok;
	}

	/**
	 * @param list<list<int|string|null>> $rows
	 * @return array<int, int> first column => second column
	 */
	private static function pairs(array $rows): array {
		$pairs = [];
		foreach ($rows as $row) {
			$pairs[(int) $row[0]] = (int) $row[1];
		}
		return $pairs;
	}

	/**
	 * @param array<int, int> $changes id => weight
	 */
	private static function writeWeights(string $table, string $key, array $changes): bool {
		$ok = true;
		foreach ($changes as $id => $weight) {
			$ok = mod_imforum_Db::ok("UPDATE $table SET weight = ? WHERE $key = ?", [$weight, $id]) && $ok;
		}
		return $ok;
	}
}
