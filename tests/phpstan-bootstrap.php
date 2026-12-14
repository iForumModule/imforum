<?php
/**
 * Constants that the core defines at runtime, so PHPStan can resolve them
 */

declare(strict_types=1);

$core = getenv('ICMS_CORE_PATH') ?: '';

define('ICMS_ROOT_PATH', $core);
define('ICMS_URL', 'http://localhost');
define('ICMS_UPLOAD_PATH', $core . '/uploads');
define('ICMS_UPLOAD_URL', 'http://localhost/uploads');
define('XOOPS_DB_PREFIX', 'icms');
define('ICMS_GROUP_ADMIN', 1);
define('ICMS_GROUP_USERS', 2);
define('ICMS_GROUP_ANONYMOUS', 3);

// ImpressCMS main renamed the classes to Icms\...; the legacy icms_* names the module uses are aliases that
// the core's autoloader bridge creates when they are first asked for, so ask for all of them
if (is_file($core . '/libraries/Autoloader.php')) {
	require_once $core . '/libraries/Autoloader.php';
	require_once $core . '/include/functions.php';
	icms_legacy_autoloader_register();
	foreach (array_keys(require $core . '/libraries/Icms/aliases.php') as $legacy) {
		try {
			class_exists($legacy) || interface_exists($legacy) || trait_exists($legacy);
		} catch (\Throwable $e) {
			// a class that needs the core's vendor folder stays unresolved
		}
	}
}

// set by the core's include/common.php at runtime
define('_GLOBAL_LEFT', 'left');
define('XOOPS_CACHE_PATH', '/tmp/cache');
// from the core's language/<language>/global.php
define('_NOPERM', 'Sorry, you don\'t have the permission to access this area.');
// the _CO_ICMS_* strings of the IPF forms and tables
require_once $core . '/modules/system/language/english/common.php';

require_once dirname(__DIR__) . '/src/include/common.php';

foreach (['modinfo', 'main', 'admin', 'common'] as $file) {
	require_once dirname(__DIR__) . '/src/language/english/' . $file . '.php';
}
