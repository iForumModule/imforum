<?php

declare(strict_types=1);

namespace Imforum\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Which weights change when one category or forum is moved in the admin tree
 */
final class TreeLayoutTest extends TestCase
{
	public static function setUpBeforeClass(): void
	{
		require_once IMFORUM_TEST_MODULE_PATH . '/class/TreeLayout.php';
	}

	/** @return array<string, array{array<int, int>, int, int, array<int, int>|null}> */
	public static function moves(): array
	{
		$siblings = [1 => 0, 2 => 1, 3 => 2, 4 => 3];
		return [
			'in front of an earlier sibling' => [$siblings, 3, 2, [3 => 1, 2 => 2]],
			'to the first place' => [$siblings, 4, 1, [4 => 0, 1 => 1, 2 => 2, 3 => 3]],
			'to the last place' => [$siblings, 1, 0, [2 => 0, 3 => 1, 4 => 2, 1 => 3]],
			'in front of its own next sibling changes nothing' => [$siblings, 2, 3, []],
			'last when already last changes nothing' => [$siblings, 4, 0, []],
			'unknown sibling is refused' => [$siblings, 2, 99, null],
			'in front of itself is refused' => [$siblings, 2, 2, null],
			'into a new, empty list' => [[], 7, 0, [7 => 0]],
			'into a list it was not in' => [[5 => 0, 6 => 1], 7, 6, [7 => 1, 6 => 2]],
			'gaps are closed only where needed' => [[1 => 0, 2 => 5, 3 => 9], 3, 2, [3 => 1, 2 => 2]],
		];
	}

	/**
	 * @param array<int, int> $siblings
	 * @param array<int, int>|null $expected
	 */
	#[DataProvider('moves')]
	public function testReorder(array $siblings, int $id, int $before, ?array $expected): void
	{
		self::assertSame($expected, \mod_imforum_TreeLayout::reorder($siblings, $id, $before));
	}

	public function testOnlyChangedSiblingsAreReturnedInALongList(): void
	{
		$siblings = array_combine(range(1, 1000), range(0, 999));
		$changes = \mod_imforum_TreeLayout::reorder($siblings, 999, 998);
		self::assertSame([999 => 997, 998 => 998], $changes);
	}
}
