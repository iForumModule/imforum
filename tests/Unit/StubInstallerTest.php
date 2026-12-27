<?php

declare(strict_types=1);

namespace Imforum\Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * The stub may only replace iForum after the import and once iForum is no longer active
 */
final class StubInstallerTest extends TestCase
{
	private string $dir;

	public static function setUpBeforeClass(): void
	{
		require_once IMFORUM_TEST_MODULE_PATH . '/language/english/admin.php';
		require_once IMFORUM_TEST_MODULE_PATH . '/class/StubInstaller.php';
	}

	protected function setUp(): void
	{
		$this->dir = sys_get_temp_dir() . '/imforum-stub-' . bin2hex(random_bytes(4));
		mkdir($this->dir . '/modules/iforum', 0777, true);
		file_put_contents($this->dir . '/modules/iforum/icms_version.php', "<?php // the real iForum\n");
		file_put_contents($this->dir . '/modules/iforum/viewtopic.php', '<?php // old');
	}

	protected function tearDown(): void
	{
		foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($this->dir, \FilesystemIterator::SKIP_DOTS), \RecursiveIteratorIterator::CHILD_FIRST) as $item) {
			$item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname());
		}
		rmdir($this->dir);
	}

	private function installer(): \mod_imforum_StubInstaller
	{
		return new \mod_imforum_StubInstaller(IMFORUM_TEST_MODULE_PATH . '/stub/iforum', $this->dir . '/modules/iforum', $this->dir . '/backup', 1_800_000_000);
	}

	public function testNothingBlocksAfterTheImportOnceIforumIsGone(): void
	{
		self::assertSame([], \mod_imforum_StubInstaller::blockers(10, null));
		self::assertSame([], \mod_imforum_StubInstaller::blockers(10, false), 'a deactivated module is no longer active');
	}

	public function testAnActiveIforumBlocks(): void
	{
		self::assertSame([_AM_IMFORUM_STUB_ERR_ACTIVE], \mod_imforum_StubInstaller::blockers(10, true));
	}

	public function testWithoutAnImportItBlocks(): void
	{
		self::assertSame([_AM_IMFORUM_STUB_ERR_NO_IMPORT], \mod_imforum_StubInstaller::blockers(0, null));
		self::assertCount(2, \mod_imforum_StubInstaller::blockers(0, true));
	}

	public function testTheOldFolderIsMovedAsideAndTheStubTakesItsPlace(): void
	{
		$installer = $this->installer();
		self::assertFalse($installer->isInstalled());

		$report = $installer->install();

		self::assertTrue($report['ok'], implode(' ', $report['errors']));
		self::assertTrue($installer->isInstalled());
		self::assertFileExists($this->dir . '/modules/iforum/viewtopic.php');
		self::assertStringContainsString('LegacyUrl', (string) file_get_contents($this->dir . '/modules/iforum/viewtopic.php'));
		self::assertFileDoesNotExist($this->dir . '/modules/iforum/icms_version.php', 'the core would take the folder for a module');
		$backup = $this->dir . '/backup/iforum-backup-' . date('Ymd-His', 1_800_000_000);
		self::assertSame('<?php // old', file_get_contents($backup . '/viewtopic.php'), 'nothing is deleted');
	}

	public function testAnOlderStubWithAModuleDefinitionLosesIt(): void
	{
		self::assertTrue($this->installer()->install()['ok']);
		file_put_contents($this->dir . '/modules/iforum/icms_version.php', '<?php // from the first stub');

		self::assertTrue($this->installer()->install()['ok']);
		self::assertFileDoesNotExist($this->dir . '/modules/iforum/icms_version.php');
	}

	public function testInstallingTwiceKeepsTheFirstBackup(): void
	{
		self::assertTrue($this->installer()->install()['ok']);
		$again = $this->installer()->install();

		self::assertTrue($again['ok']);
		self::assertCount(1, glob($this->dir . '/backup/*') ?: []);
		self::assertSame('<?php // old', file_get_contents(glob($this->dir . '/backup/*')[0] . '/viewtopic.php'));
	}

	public function testMissingStubFilesAreReported(): void
	{
		$report = (new \mod_imforum_StubInstaller($this->dir . '/nothing', $this->dir . '/modules/iforum', $this->dir . '/backup'))->install();

		self::assertFalse($report['ok']);
		self::assertFileExists($this->dir . '/modules/iforum/viewtopic.php', 'the old folder stays where it was');
	}
}
