<?php

declare(strict_types=1);

namespace Imforum\Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * Checking the tree that the admin page posts after a drag and drop
 */
final class TreeLayoutTest extends TestCase
{
	public static function setUpBeforeClass(): void
	{
		require_once IMFORUM_TEST_MODULE_PATH . '/class/TreeLayout.php';
	}

	public function testChildrenFollowTheirParentToANewCategory(): void
	{
		$layout = \mod_imforum_TreeLayout::flatten(
			[['id' => 2, 'forums' => [['id' => 10, 'forums' => [['id' => 11, 'forums' => [['id' => 12]]]]]]], ['id' => 1, 'forums' => [['id' => 20], ['id' => 21]]]],
			[1, 2],
			[10, 11, 12, 20, 21]
		);
		self::assertNotNull($layout);
		self::assertSame([2 => 0, 1 => 1], $layout['categories']);
		self::assertSame(['cat_id' => 2, 'parent_forum' => 0, 'weight' => 0], $layout['forums'][10]);
		self::assertSame(['cat_id' => 2, 'parent_forum' => 10, 'weight' => 0], $layout['forums'][11]);
		self::assertSame(['cat_id' => 2, 'parent_forum' => 11, 'weight' => 0], $layout['forums'][12]);
		self::assertSame(['cat_id' => 1, 'parent_forum' => 0, 'weight' => 1], $layout['forums'][21]);
	}

	public function testStringIdsFromJsonAreAccepted(): void
	{
		self::assertNotNull(\mod_imforum_TreeLayout::flatten([['id' => '1', 'forums' => [['id' => '5']]]], [1], [5]));
	}

	/** @return array<string, array{mixed}> */
	public static function refused(): array
	{
		return [
			'not a list' => ['x'],
			'unknown category' => [[['id' => 9]]],
			'unknown forum' => [[['id' => 1, 'forums' => [['id' => 99]]]]],
			'forum twice' => [[['id' => 1, 'forums' => [['id' => 5], ['id' => 5]]]]],
			'forum in two places' => [[['id' => 1, 'forums' => [['id' => 5]]], ['id' => 2, 'forums' => [['id' => 5]]]]],
			'category twice' => [[['id' => 1], ['id' => 1]]],
			'id is not a number' => [[['id' => 1, 'forums' => [['id' => '5; DROP']]]]],
			'forums is not a list' => [[['id' => 1, 'forums' => 'x']]],
		];
	}

	#[\PHPUnit\Framework\Attributes\DataProvider('refused')]
	public function testRefusedInput(mixed $tree): void
	{
		self::assertNull(\mod_imforum_TreeLayout::flatten($tree, [1, 2], [5]));
	}

	public function testTooDeepIsRefused(): void
	{
		$ids = range(1, 40);
		$node = ['id' => 40];
		for ($i = 39; $i >= 1; $i--) {
			$node = ['id' => $i, 'forums' => [$node]];
		}
		self::assertNull(\mod_imforum_TreeLayout::flatten([['id' => 1, 'forums' => [$node]]], [1], array_slice($ids, 0)));
	}
}
