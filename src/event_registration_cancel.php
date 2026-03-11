<?php

declare(strict_types=1);

require_once __DIR__ . '/classes/Database.php';
require_once __DIR__ . '/classes/MailchimpService.php';
require_once __DIR__ . '/models/RegistrationModel.php';
require_once __DIR__ . '/lib/mailchimp_event_helpers.php';

/**
 * Renderizza la pagina di esito per l'annullamento iscrizione.
 */
function renderCancellationResult(array $data): void
{
	$statusCode = isset($data['httpStatus']) && is_int($data['httpStatus']) ? $data['httpStatus'] : 200;
	http_response_code($statusCode);
	header('Content-Type: text/html; charset=utf-8');

	$viewData = array_merge([
		'status' => 'error',
		'title' => 'Esito annullamento',
		'message' => '',
		'details' => null,
		'eventName' => null,
	], $data);

	require __DIR__ . '/public/registration_cancel.php';
	exit;
}

$hash = isset($_GET['hash']) ? strtolower(trim((string) $_GET['hash'])) : '';

if ($hash === '' || !preg_match('/^[a-f0-9]{32}$/', $hash)) {
	renderCancellationResult([
		'httpStatus' => 400,
		'status' => 'error',
		'title' => 'Richiesta non valida',
		'message' => 'Qualcosa è andato storto, si prega di riprovare.',
	]);
}

try {
	$pdo = getDB();
	$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (Throwable $e) {
	renderCancellationResult([
		'httpStatus' => 500,
		'status' => 'error',
		'title' => 'Errore di sistema',
		'message' => 'Errore interno durante la connessione al database.',
	]);
}

try {
	$pdo->beginTransaction();

	$select = $pdo->prepare('SELECT * FROM Iscrizione_Eventi WHERE userEventHash = :hash LIMIT 1');
	$select->execute([':hash' => $hash]);
	$registration = $select->fetch(PDO::FETCH_ASSOC);

	if (!$registration) {
		$pdo->rollBack();
		renderCancellationResult([
			'httpStatus' => 404,
			'status' => 'error',
			'title' => 'Iscrizione non trovata',
			'message' => 'Iscrizione non trovata per l\'hash indicato.',
		]);
	}

	$registrationId = (int) $registration['ID'];
	$currentStatus = strtolower((string) ($registration['status'] ?? ''));
	$alreadyCancelled = $currentStatus === 'cancelled';

	if (!$alreadyCancelled) {
		$update = $pdo->prepare(
			'UPDATE Iscrizione_Eventi SET `status` = "cancelled", cancelledAt = COALESCE(cancelledAt, CURRENT_TIMESTAMP), updatedAt = CURRENT_TIMESTAMP WHERE ID = :id'
		);
		$update->execute([':id' => $registrationId]);
	}

	$pdo->commit();

	$registrationModel = new RegistrationModel();
	$registrationData = $registrationModel->getRegistrationForMailchimp($registrationId);
	$eventProperties = $registrationData ? buildMailchimpEventPropertiesFromRegistration($registrationData) : [];
	$eventName = null;
	if ($registrationData) {
		$eventName = $registrationData['nomeEvento']
			?? ($registrationData['evento']['nome'] ?? null);
	}

	if (!$alreadyCancelled && $registrationData) {
		$emailForTags = $registrationData['email'] ?? null;
		$eventIdForTags = $eventProperties['event_id'] ?? null;
		if (
			is_string($emailForTags) && trim($emailForTags) !== '' &&
			is_scalar($eventIdForTags) && trim((string)$eventIdForTags) !== ''
		) {
			try {
				$mailchimp = new MailchimpService();
				$emailHash = md5(strtolower(trim($emailForTags)));
				$cancelledTag = mailchimpBuildStatusTag($eventIdForTags, 'cancelled');
				error_log(sprintf('[Mailchimp][Tag] cancel start email=%s hash=%s tag=%s', $emailForTags, $emailHash, (string)$cancelledTag));
				$tagApplied = mailchimpSyncStatusTag($mailchimp, $emailHash, $eventIdForTags, 'cancelled');
				if (!$tagApplied) {
					error_log('Mailchimp: assegnazione tag cancelled fallita per ' . $emailForTags);
				} else {
					error_log('Mailchimp: tag cancelled sincronizzato correttamente per ' . $emailForTags);
				}
			} catch (Throwable $tagException) {
				error_log('Mailchimp: eccezione assegnazione tag cancelled per ID ' . $registrationId . ': ' . $tagException->getMessage());
			}
		}
	}

	$message = $alreadyCancelled
		? 'Iscrizione già annullata.'
		: 'Iscrizione annullata con successo.';

	renderCancellationResult([
		'httpStatus' => 200,
		'status' => 'cancelled',
		'title' => 'Iscrizione annullata',
		'message' => $message,
		'eventName' => $eventName,
	]);
} catch (Throwable $e) {
	if ($pdo->inTransaction()) {
		$pdo->rollBack();
	}

	renderCancellationResult([
		'httpStatus' => 500,
		'status' => 'error',
		'title' => 'Errore di sistema',
		'message' => 'Errore durante l\'aggiornamento dell\'iscrizione.',
	]);
}
