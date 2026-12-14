<?php
/**
 * Puts the redirect stub in the place of the old iForum module folder
 *
 * The stub has no icms_version.php on purpose: the core treats a folder with one as a module and only serves
 * its pages while that module is installed and active.
 *
 * After the import the old addresses (modules/iforum/viewtopic.php and so on)
 * keep working through a few small scripts that redirect to imforum. This class
 * does what docs/MIGRATION.md describes by hand: it checks that the import has
 * been done and that iForum is no longer an active module, moves the old folder
 * aside (nothing is deleted) and copies the stub in its place.
 *
 * @copyright	The iForum project
 * @license		GNU GPL v2, see LICENSE
 * @package		imforum
 * @since		1.0
 */

class mod_imforum_StubInstaller {

	/** The folder of the old module, and so the folder of the stub */
	public const DIRNAME = 'iforum';

	private string $source;
	private string $target;
	private string $backupRoot;
	private int $now;

	/**
	 * @param string   $source     the folder with the stub files, inside the imforum module
	 * @param string   $target     the folder of the old module, modules/iforum
	 * @param string   $backupRoot a writable folder where the old module folder is moved to
	 */
	public function __construct(string $source, string $target, string $backupRoot, ?int $now = null) {
		$this->source = rtrim($source, '/\\');
		$this->target = rtrim($target, '/\\');
		$this->backupRoot = rtrim($backupRoot, '/\\');
		$this->now = $now ?? time();
	}

	/**
	 * Why the stub may not be installed yet; an empty list means it may
	 *
	 * @param int       $importedPosts posts in imforum, 0 when nothing has been imported
	 * @param bool|null $iforumActive  null when iForum has no row in the module table (uninstalled), else whether it is active
	 * @return list<string>
	 */
	public static function blockers(int $importedPosts, ?bool $iforumActive): array {
		$errors = [];
		if ($importedPosts < 1) {
			$errors[] = _AM_IMFORUM_STUB_ERR_NO_IMPORT;
		}
		if ($iforumActive === true) {
			$errors[] = _AM_IMFORUM_STUB_ERR_ACTIVE;
		}
		return $errors;
	}

	/** Is the stub already in place (and not the real module)? */
	public function isInstalled(): bool {
		$file = $this->target . '/viewtopic.php';
		return is_file($file) && strpos((string) file_get_contents($file), 'mod_imforum_LegacyUrl') !== false;
	}

	/**
	 * Move the old folder aside and copy the stub in its place
	 *
	 * @return array{ok: bool, errors: list<string>, log: list<string>}
	 */
	public function install(): array {
		$report = ['ok' => false, 'errors' => [], 'log' => []];
		if (!is_dir($this->source) || !is_file($this->source . '/viewtopic.php')) {
			$report['errors'][] = sprintf(_AM_IMFORUM_STUB_ERR_SOURCE, $this->source);
			return $report;
		}
		$modules = dirname($this->target);
		if (!is_dir($modules) || !is_writable($modules)) {
			$report['errors'][] = sprintf(_AM_IMFORUM_STUB_ERR_WRITE, $modules);
			return $report;
		}

		$wasInstalled = $this->isInstalled();
		if (is_dir($this->target) && !$wasInstalled) {
			$backup = $this->backupRoot . '/' . self::DIRNAME . '-backup-' . date('Ymd-His', $this->now);
			if ((!is_dir($this->backupRoot) && !@mkdir($this->backupRoot, 0755, true)) || is_dir($backup) || !@rename($this->target, $backup)) {
				$report['errors'][] = sprintf(_AM_IMFORUM_STUB_ERR_MOVE, $this->target, $backup);
				return $report;
			}
			$report['log'][] = sprintf(_AM_IMFORUM_STUB_LOG_MOVED, $backup);
		}

		if (!is_dir($this->target) && !@mkdir($this->target, 0755, true)) {
			$report['errors'][] = sprintf(_AM_IMFORUM_STUB_ERR_WRITE, $this->target);
			return $report;
		}
		$copied = 0;
		foreach (scandir($this->source) ?: [] as $name) {
			$from = $this->source . '/' . $name;
			if (is_file($from)) {
				if (!@copy($from, $this->target . '/' . $name)) {
					$report['errors'][] = sprintf(_AM_IMFORUM_STUB_ERR_COPY, $name);
					return $report;
				}
				$copied++;
			}
		}
		// the core takes a folder with an icms_version.php for a module and refuses its pages while that module is not
		// active; the first stubs had one, so it goes (only from a folder that already holds the stub)
		foreach (['icms_version.php', 'xoops_version.php'] as $marker) {
			if ($wasInstalled && is_file($this->target . '/' . $marker) && !is_file($this->source . '/' . $marker)) {
				@unlink($this->target . '/' . $marker);
			}
		}
		$report['log'][] = sprintf(_AM_IMFORUM_STUB_LOG_COPIED, $copied);
		$report['ok'] = true;
		return $report;
	}

	/**
	 * Is the module with this folder name active? null when it has no row in the module table
	 */
	public static function moduleActive(string $dirname): ?bool {
		$rows = mod_imforum_Db::rows('SELECT isactive FROM ' . XOOPS_DB_PREFIX . '_modules WHERE dirname = ?', [$dirname]);
		return $rows ? (int) $rows[0][0] === 1 : null;
	}
}
