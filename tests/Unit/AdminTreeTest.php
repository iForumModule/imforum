<?php

declare(strict_types=1);

namespace Imforum\Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * The hierarchy page of the admin: categories, forums and subforums
 */
final class AdminTreeTest extends TestCase
{
	public static function setUpBeforeClass(): void
	{
		require_once IMFORUM_TEST_MODULE_PATH . '/include/common.php';
		require_once IMFORUM_TEST_MODULE_PATH . '/include/admin.php';
		require_once IMFORUM_TEST_MODULE_PATH . '/language/english/admin.php';
	}

	/**
	 * @return array{id: int, cat_id: int, parent: int, name: string, url: string, active: bool, topics: int, posts: int}
	 */
	private static function forum(int $id, int $cat, int $parent, string $name, bool $active = true): array
	{
		return ['id' => $id, 'cat_id' => $cat, 'parent' => $parent, 'name' => $name, 'url' => "forum.php?forum_id=$id", 'active' => $active, 'topics' => 2, 'posts' => 5];
	}

	/** @return list<array{id: int, title: string, url: string}> */
	private static function categories(): array
	{
		return [['id' => 1, 'title' => 'General', 'url' => 'category.php?cat_id=1'], ['id' => 2, 'title' => 'Other', 'url' => 'category.php?cat_id=2']];
	}

	public function testSubforumsNestUnderTheirParent(): void
	{
		$html = imforum_admin_tree_html(self::categories(), [
			self::forum(10, 1, 0, 'News'),
			self::forum(11, 1, 10, 'Archive of news'),
			self::forum(12, 1, 11, 'Deep'),
			self::forum(20, 2, 0, 'Chat'),
		]);
		self::assertMatchesRegularExpression('~General</a></summary><ul><li[^>]*><details open><summary><a[^>]*>News</a>.*<ul><li[^>]*><details open><summary><a[^>]*>Archive of news</a>.*<ul><li[^>]*><details open><summary><a[^>]*>Deep</a>~s', $html);
		self::assertMatchesRegularExpression('~Other</a></summary><ul><li[^>]*><details open><summary><a[^>]*>Chat</a>~', $html);
		self::assertSame(1, substr_count($html, '>Deep<'));
	}

	public function testBranchesCollapseAndRowsCarryTheirId(): void
	{
		$html = imforum_admin_tree_html(self::categories(), [self::forum(10, 1, 0, 'News')]);
		self::assertStringContainsString('<details open><summary>', $html);
		self::assertStringContainsString('data-type="category" data-id="1"', $html);
		self::assertStringContainsString('data-type="forum" data-id="10"', $html);
		self::assertStringNotContainsString('data-move-url', $html);
	}

	public function testMoveAddressAndTokenAreEscapedAndLoadTheScript(): void
	{
		$html = imforum_admin_tree_html(self::categories(), [], 'http://x/tree.php?a=1&b=2', 'to"ken');
		self::assertStringContainsString('data-move-url="http://x/tree.php?a=1&amp;b=2"', $html);
		self::assertStringContainsString('data-token="to&quot;ken"', $html);
		self::assertStringContainsString('assets/js/tree.js', $html);
	}

	public function testInactiveForumIsMarked(): void
	{
		$html = imforum_admin_tree_html(self::categories(), [self::forum(10, 1, 0, 'Quiet', false)]);
		self::assertStringContainsString('imforum-tree-inactive', $html);
		self::assertStringContainsString(_AM_IMFORUM_TREE_INACTIVE, $html);
	}

	public function testTextsAreEscaped(): void
	{
		$categories = [['id' => 1, 'title' => '<b>x</b>', 'url' => 'a.php?x=1&y=2']];
		$html = imforum_admin_tree_html($categories, [self::forum(10, 1, 0, '<script>alert(1)</script>')]);
		self::assertStringNotContainsString('<script>alert', $html);
		self::assertStringNotContainsString('<b>x</b>', $html);
		self::assertStringContainsString('a.php?x=1&amp;y=2', $html);
	}

	public function testForumsWithoutCategoryAreStillShown(): void
	{
		$html = imforum_admin_tree_html(self::categories(), [self::forum(10, 99, 0, 'Lost'), self::forum(11, 99, 10, 'Lost child')]);
		self::assertStringContainsString(_AM_IMFORUM_TREE_NO_CATEGORY, $html);
		self::assertStringContainsString('>Lost<', $html);
		self::assertStringContainsString('>Lost child<', $html);
	}

	public function testMissingParentCountsAsTopLevel(): void
	{
		$html = imforum_admin_tree_html(self::categories(), [self::forum(10, 1, 777, 'Orphan')]);
		self::assertMatchesRegularExpression('~General</a></summary><ul><li[^>]*><details open><summary><a[^>]*>Orphan</a>~', $html);
	}

	public function testLoopInParentLinksTerminatesAndShowsEveryForumOnce(): void
	{
		$html = imforum_admin_tree_html(self::categories(), [self::forum(10, 1, 11, 'A'), self::forum(11, 1, 10, 'B'), self::forum(12, 1, 12, 'Self')]);
		self::assertSame(1, substr_count($html, '>A<'));
		self::assertSame(1, substr_count($html, '>B<'));
		self::assertSame(1, substr_count($html, '>Self<'));
	}
}
