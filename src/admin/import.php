<?php
/**
 * Import the data of a running iForum installation
 *
 * The check reads and reports. Importing and rolling back first ask for a
 * confirmation and then run only on a POST with a security token.
 *
 * @copyright	The iForum project
 * @license		GNU GPL v2, see LICENSE
 * @package		imforum
 * @since		1.0
 */

include_once __DIR__ . '/admin_header.php';

/** Where the state of a running import waits between the requests */
const IMFORUM_IMPORT_SESSION = 'imforum_import';

/** The name of the form field the core reads its security token from */
$tokenField = (defined('_TOKEN') ? _TOKEN : 'XOOPS_TOKEN') . '_REQUEST';

if (strtolower((string) ($_POST['op'] ?? '')) === 'step') {
	// Called by the progress bar: one piece of the import per request, answered in JSON with a fresh token
	// with debugging on, the core's logger appends its dashboard to every page: an answer that is data gets none
	if (isset(icms::$logger) && is_object(icms::$logger) && method_exists(icms::$logger, 'disableLogger')) {
		icms::$logger->disableLogger();
	}
	// stray output (a notice, a warning) would break the JSON, so it is caught and dropped
	ob_start();
	$respond = static function (array $answer) use ($tokenField): void {
		$stray = ob_get_clean();
		if ($stray !== false && trim($stray) !== '') {
			error_log('imforum import: unexpected output in a step: ' . substr(trim($stray), 0, 500));
		}
		header('Content-Type: application/json; charset=UTF-8');
		// names from the old data may not be valid UTF-8; they must not make the whole answer empty
		echo json_encode($answer + ['token' => icms::$security->createToken(), 'field' => $tokenField], JSON_INVALID_UTF8_SUBSTITUTE | JSON_PARTIAL_OUTPUT_ON_ERROR);
		exit;
	};
	if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? '')) !== 'POST' || !icms::$security->check()) {
		http_response_code(403);
		$respond(['ok' => false, 'done' => false, 'message' => _AM_IMFORUM_BAD_TOKEN]);
	}
	// whatever goes wrong is answered as JSON with the reason, so the page can show it instead of a vague failure
	$fail = static function (string $reason) use ($respond): void {
		http_response_code(500);
		$respond(['ok' => false, 'done' => true, 'html' => '', 'message' => _AM_IMFORUM_IMPORT_STEP_FAILED . ' ' . $reason]);
	};
	register_shutdown_function(static function () use ($fail): void {
		$error = error_get_last();
		if ($error !== null && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR], true)) {
			$fail($error['message'] . ' (' . basename($error['file']) . ':' . $error['line'] . ')');
		}
	});
	try {
		$state = $_SESSION[IMFORUM_IMPORT_SESSION] ?? null;
		if (!is_array($state)) {
			http_response_code(409);
			$respond(['ok' => false, 'done' => true, 'message' => _AM_IMFORUM_IMPORT_NO_RUN]);
		}
		@set_time_limit(0);
		ignore_user_abort(true);
		$state = (new mod_imforum_Importer($state['encoding'], $state['now']))->advance($state);
		$answer = ['ok' => !$state['report']['errors'], 'done' => $state['done'], 'percent' => mod_imforum_Importer::percent($state), 'label' => $state['label'], 'html' => ''];
		// the finished state stays in the session: when this answer gets lost, asking again returns the same result
		$_SESSION[IMFORUM_IMPORT_SESSION] = $state;
		if ($state['done']) {
			$answer['html'] = imforum_import_report_html($state['report']);
			if ($state['report']['ok']) {
				$answer['html'] .= '<h2>' . htmlspecialchars(_AM_IMFORUM_IMPORT_VERIFY, ENT_QUOTES, 'UTF-8') . '</h2>'
					. imforum_import_report_html((new mod_imforum_Importer($state['encoding'], $state['now']))->verify());
				$answer['message'] = _AM_IMFORUM_IMPORT_DONE;
			}
		}
		$respond($answer);
	} catch (\Throwable $e) {
		$fail(get_class($e) . ': ' . $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')');
	}
}

$op = imforum_admin_op(['run', 'rollback', 'stub']);
$encoding = ($_POST['encoding'] ?? $_GET['encoding'] ?? '') === mod_imforum_Importer::ENCODING_UTF8_BYTES
	? mod_imforum_Importer::ENCODING_UTF8_BYTES
	: mod_imforum_Importer::ENCODING_AS_IS;
$importer = new mod_imforum_Importer($encoding);
$stub = new mod_imforum_StubInstaller(IMFORUM_ROOT_PATH . 'stub/iforum', ICMS_ROOT_PATH . '/modules/' . mod_imforum_StubInstaller::DIRNAME, IMFORUM_UPLOAD_PATH . 'iforum-backup');
/** What keeps the stub from being installed: nothing imported yet, or iForum still an active module */
$stubBlockers = static fn (): array => mod_imforum_StubInstaller::blockers(
	mod_imforum_Db::value('SELECT COUNT(*) FROM ' . mod_imforum_Db::table('post')),
	mod_imforum_StubInstaller::moduleActive(mod_imforum_StubInstaller::DIRNAME)
);

/** The form that starts every action; the choice of encoding travels with it */
$form = static function () use ($encoding): string {
	$e = static fn (string $text): string => htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
	$form = new icms_form_Theme(_AM_IMFORUM_IMPORT, 'import', imforum_admin_url('import.php'), 'post', true);
	$select = new icms_form_elements_Select(_AM_IMFORUM_IMPORT_ENCODING, 'encoding', $encoding);
	$select->addOptionArray([
		mod_imforum_Importer::ENCODING_AS_IS => _AM_IMFORUM_IMPORT_ENCODING_AS_IS,
		mod_imforum_Importer::ENCODING_UTF8_BYTES => _AM_IMFORUM_IMPORT_ENCODING_BYTES,
	]);
	imforum_form_add($form, new icms_form_elements_Label('', $e(_AM_IMFORUM_IMPORT_STEPS)));
	imforum_form_add($form, $select);
	$buttons = '';
	$last = $_SESSION[IMFORUM_IMPORT_SESSION] ?? null;
	$resume = is_array($last) ? ['resume' => !empty($last['done']) ? _AM_IMFORUM_IMPORT_LAST_RESULT : _AM_IMFORUM_IMPORT_RESUME] : [];
	foreach ($resume + ['check' => _AM_IMFORUM_IMPORT_CHECK, 'askrun' => _AM_IMFORUM_IMPORT_RUN, 'verify' => _AM_IMFORUM_IMPORT_VERIFY, 'askrollback' => _AM_IMFORUM_IMPORT_ROLLBACK, 'askstub' => _AM_IMFORUM_STUB_INSTALL] as $value => $label) {
		$buttons .= '<button type="submit" name="op" value="' . $value . '">' . $e($label) . '</button> ';
	}
	imforum_form_add($form, new icms_form_elements_Label('', $buttons));
	return $form->render();
};

switch ($op) {
	case 'askrun':
	case 'askrollback':
		icms_cp_header();
		imforum_admin_menu(9, _AM_IMFORUM_IMPORT);
		icms_core_Message::confirm(
			['op' => $op === 'askrun' ? 'run' : 'rollback', 'encoding' => $encoding, 'confirm' => 1],
			imforum_admin_url('import.php'),
			$op === 'askrun' ? _AM_IMFORUM_IMPORT_CONFIRM_RUN : _AM_IMFORUM_IMPORT_CONFIRM_ROLLBACK,
			_AM_IMFORUM_IMPORT_GO
		);
		icms_cp_footer();
		break;

	case 'askstub':
		$blockers = $stubBlockers();
		if ($blockers) {
			imforum_admin_page(9, _AM_IMFORUM_IMPORT, static fn (): string => $form() . imforum_import_report_html(['ok' => false, 'errors' => $blockers, 'warnings' => [], 'rows' => [], 'log' => []]));
			break;
		}
		icms_cp_header();
		imforum_admin_menu(9, _AM_IMFORUM_IMPORT);
		icms_core_Message::confirm(['op' => 'stub', 'encoding' => $encoding, 'confirm' => 1], imforum_admin_url('import.php'), _AM_IMFORUM_STUB_CONFIRM, _AM_IMFORUM_IMPORT_GO);
		icms_cp_footer();
		break;

	case 'stub':
		// the check is repeated here: the confirmation page may be old
		$report = ['ok' => false, 'errors' => $stubBlockers(), 'warnings' => [], 'rows' => [], 'log' => []];
		if (!$report['errors']) {
			$report = $stub->install() + ['warnings' => [], 'rows' => []];
		}
		imforum_admin_page(9, _AM_IMFORUM_IMPORT, static fn (): string => $form() . imforum_import_report_html($report), $report['ok'] ? _AM_IMFORUM_STUB_DONE : '');
		break;

	case 'run':
	case 'resume':
		// the import runs in small steps, each one a request of the progress bar
		if ($op === 'run') {
			@set_time_limit(0);
			$state = $importer->begin();
			if ($state['done']) {
				imforum_admin_page(9, _AM_IMFORUM_IMPORT, static fn (): string => $form() . imforum_import_report_html($state['report']));
				break;
			}
			$_SESSION[IMFORUM_IMPORT_SESSION] = $state;
		} elseif (!isset($_SESSION[IMFORUM_IMPORT_SESSION]) || !is_array($_SESSION[IMFORUM_IMPORT_SESSION])) {
			redirect_header(imforum_admin_url('import.php'), 3, _AM_IMFORUM_IMPORT_NO_RUN);
			exit;
		}
		$state = $_SESSION[IMFORUM_IMPORT_SESSION];
		imforum_admin_page(9, _AM_IMFORUM_IMPORT, static fn (): string => imforum_import_progress_html($state, imforum_admin_url('import.php'), icms::$security->createToken(), $tokenField) . '<div id="imforum-import-result"></div>');
		break;

	case 'rollback':
		imforum_admin_page(9, _AM_IMFORUM_IMPORT, static fn (): string => $form() . imforum_import_report_html($importer->rollback()), _AM_IMFORUM_IMPORT_ROLLED_BACK);
		break;

	case 'check':
		imforum_admin_page(9, _AM_IMFORUM_IMPORT, static fn (): string => $form() . imforum_import_report_html($importer->check()));
		break;

	case 'verify':
		imforum_admin_page(9, _AM_IMFORUM_IMPORT, static fn (): string => $form() . imforum_import_report_html($importer->verify()));
		break;

	default:
		imforum_admin_page(9, _AM_IMFORUM_IMPORT, $form, _AM_IMFORUM_IMPORT_DSC);
		break;
}
