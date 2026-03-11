<?php

declare(strict_types=1);

require_once __DIR__ . '/classes/Database.php';
require_once __DIR__ . '/classes/MailchimpService.php';
require_once __DIR__ . '/classes/MailchimpWebhookLogger.php';
require_once __DIR__ . '/models/RegistrationModel.php';
require_once __DIR__ . '/lib/mailchimp_event_helpers.php';

/**
 * Renderizza la pagina di esito per la conferma iscrizione.
 */
function renderRegistrationResult(array $data): void
{
	$statusCode = isset($data['httpStatus']) && is_int($data['httpStatus']) ? $data['httpStatus'] : 200;
	http_response_code($statusCode);
	header('Content-Type: text/html; charset=utf-8');

	$viewData = array_merge([
		'status' => 'error',
		'title' => 'Esito registrazione',
		'message' => '',
		'details' => null,
		'eventName' => null,
	], $data);

	require __DIR__ . '/public/registration_confirm.php';
	exit;
}

$hash = isset($_GET['hash']) ? strtolower(trim((string)$_GET['hash'])) : '';


if ($hash === '' || !preg_match('/^[a-f0-9]{32}$/', $hash)) {
	try {
		$pdoForLog = getDB();
		MailchimpWebhookLogger::log(
			$pdoForLog,
			'registration_confirm_invalid_hash',
			null,
			['hash' => $hash],
			false,
			'Hash non valido ricevuto'
		);
	} catch (Throwable $logException) {
		error_log('Mailchimp: impossibile loggare hash non valido: ' . $logException->getMessage());
	}
	renderRegistrationResult([
		'httpStatus' => 400,
		'status' => 'error',
		'title' => 'Richiesta non valida',
		'message' => 'Qualcosa è andato storto, si prega di riprovare.',
	]);
}

$pdo = null;

try {
	$pdo = getDB();
	$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (Throwable $e) {
	renderRegistrationResult([
		'httpStatus' => 500,
		'status' => 'error',
		'title' => 'Errore di sistema',
		'message' => 'Errore interno durante la connessione al database.',
	]);
}


$registrationData = null;
$registrationId = null;
$alreadyConfirmed = false;
$shouldTriggerConfirmedEvent = false;
$mailchimpLogContext = [
	'tagging' => [
		'attempted' => false,
		'success' => null,
		'tag_value' => null,
		'error' => null,
		'email' => null,
	],
	'event' => [
		'attempted' => false,
		'success' => null,
		'error' => null,
		'properties' => null,
	],
];

try {
	$pdo->beginTransaction();

	$select = $pdo->prepare('SELECT * FROM Iscrizione_Eventi WHERE userEventHash = :hash LIMIT 1');
	$select->execute([':hash' => $hash]);
	$registration = $select->fetch(PDO::FETCH_ASSOC);

	if (!$registration) {
		MailchimpWebhookLogger::log(
			$pdo,
			'registration_confirm_not_found',
			null,
			['hash' => $hash],
			false,
			'Iscrizione non trovata per hash fornito'
		);
		$pdo->rollBack();
		renderRegistrationResult([
			'httpStatus' => 404,
			'status' => 'error',
			'title' => 'Iscrizione non trovata',
			'message' => 'Iscrizione non trovata per l\'hash indicato.',
		]);
	}

	$registrationId = (int)$registration['ID'];
	$statusBeforeUpdate = strtolower(trim((string)($registration['status'] ?? '')));
	$confirmedAtRaw = $registration['confirmedAt'] ?? null;
	$alreadyConfirmed = $confirmedAtRaw !== null && trim((string)$confirmedAtRaw) !== '';
	$shouldTriggerConfirmedEvent = false;

	if (!$alreadyConfirmed) {
		$update = $pdo->prepare('UPDATE Iscrizione_Eventi SET `status` = "confirmed", confirmedAt = COALESCE(confirmedAt, CURRENT_TIMESTAMP), updatedAt = CURRENT_TIMESTAMP WHERE ID = :id');
		$update->execute([':id' => $registrationId]);
		$shouldTriggerConfirmedEvent = true;
	}

	$pdo->commit();

	$registrationModel = new RegistrationModel();
	$registrationData = $registrationModel->getRegistrationForMailchimp($registrationId);
	$eventProperties = $registrationData ? buildMailchimpEventPropertiesFromRegistration($registrationData) : [];
	$eventName = null;
	if ($registrationData) {
		$mailchimpLogContext['tagging']['email'] = $registrationData['email'] ?? null;
		$eventName = $registrationData['nomeEvento']
			?? ($registrationData['evento']['nome'] ?? null);
	}
	if (!empty($eventProperties)) {
		$mailchimpLogContext['event']['properties'] = $eventProperties;
	}

	$mailchimpService = null;
	if ($shouldTriggerConfirmedEvent && $registrationData) {
		error_log('Mailchimp: assegnazione tag confirmed per ID ' . $registrationId);
		$emailForTags = $registrationData['email'] ?? null;
		$eventIdForTags = $eventProperties['event_id'] ?? null;
		if (
			is_string($emailForTags) && trim($emailForTags) !== '' &&
			is_scalar($eventIdForTags) && trim((string)$eventIdForTags) !== ''
		) {
			try {
				$mailchimpService = new MailchimpService();
				$emailHash = md5(strtolower(trim($emailForTags)));
				$tagValue = mailchimpBuildStatusTag($eventIdForTags, 'confirmed');
				$mailchimpLogContext['tagging']['attempted'] = true;
				$mailchimpLogContext['tagging']['tag_value'] = $tagValue;
				$tagApplied = mailchimpSyncStatusTag(
					$mailchimpService,
					$emailHash,
					$eventIdForTags,
					'confirmed',
					[],
					false
				);
				if (!$tagApplied) {
					error_log('Mailchimp: assegnazione tag confirmed fallita per ' . $emailForTags);
					$mailchimpLogContext['tagging']['success'] = false;
					$mailchimpLogContext['tagging']['error'] = 'Tag applicazione fallita';
				} else {
					error_log('Mailchimp: tag confirmed assegnato con successo per ' . $emailForTags);
					$mailchimpLogContext['tagging']['success'] = true;
					$mailchimpLogContext['tagging']['error'] = null;
				}
			} catch (Throwable $tagException) {
				error_log('Mailchimp: eccezione assegnazione tag confirmed per ID ' . $registrationId . ': ' . $tagException->getMessage());
				$mailchimpLogContext['tagging']['success'] = false;
				$mailchimpLogContext['tagging']['error'] = 'Eccezione tag: ' . $tagException->getMessage();
			}
		} else {
			$mailchimpLogContext['tagging']['error'] = 'Email o event_id non disponibili per il tagging';
		}
	}

	$message = $alreadyConfirmed
		? 'Iscrizione già confermata.'
		: 'Iscrizione confermata con successo.';

	if ($shouldTriggerConfirmedEvent) {
		error_log('Mailchimp: trigger evento confirmed_registration per ID ' . $registrationId);
		try {
			if ($registrationData && !empty($registrationData['email'])) {
				error_log('Mailchimp: dati registrazione trovati per trigger confirmed_registration ID ' . $registrationId);
				if (!empty($eventProperties)) {
					error_log(sprintf('[Mailchimp][Event] confirmed_registration properties=%s', json_encode($eventProperties)));
					$mailchimp = $mailchimpService instanceof MailchimpService
						? $mailchimpService
						: new MailchimpService();
					$eventResult = $mailchimp->recordMemberEvent(
						$registrationData['email'],
						'confirmed_registration',
						$eventProperties
					);
					$mailchimpLogContext['event']['attempted'] = true;
					$mailchimpLogContext['event']['success'] = (bool)($eventResult['success'] ?? false);
					if (!$eventResult['success']) {
						error_log('Mailchimp: trigger evento confirmed_registration fallito per ' . $registrationData['email'] . ': ' . ($eventResult['error'] ?? 'unknown'));
						$mailchimpLogContext['event']['error'] = $eventResult['error'] ?? 'unknown';
					} else {
						error_log('Mailchimp: evento confirmed_registration registrato per ' . $registrationData['email']);
						$mailchimpLogContext['event']['error'] = null;
					}
				} else {
					error_log('Mailchimp: proprietà evento vuote per confirmed_registration ID ' . $registrationId);
					$mailchimpLogContext['event']['success'] = false;
					$mailchimpLogContext['event']['error'] = 'Proprietà evento mancanti';
				}
			} else {
				error_log('Mailchimp: dati registrazione mancanti per trigger confirmed_registration ID ' . $registrationId);
				$mailchimpLogContext['event']['success'] = false;
				$mailchimpLogContext['event']['error'] = 'Dati registrazione mancanti';
			}
		} catch (Throwable $mailchimpException) {
			error_log('Mailchimp: eccezione trigger evento confirmed_registration per ID ' . $registrationId . ': ' . $mailchimpException->getMessage());
			$mailchimpLogContext['event']['success'] = false;
			$mailchimpLogContext['event']['error'] = 'Eccezione evento: ' . $mailchimpException->getMessage();
		}
	}

	$logEmail = is_array($registrationData) ? ($registrationData['email'] ?? null) : null;
	MailchimpWebhookLogger::log(
		$pdo,
		'registration_confirm',
		$logEmail,
		[
			'hash' => $hash,
			'registration_id' => $registrationId,
			'registration_status_before' => $registration['status'] ?? null,
			'already_confirmed' => $alreadyConfirmed,
			'should_trigger_mailchimp' => $shouldTriggerConfirmedEvent,
			'mailchimp' => $mailchimpLogContext,
			'status_message' => $message,
		],
		true
	);

	renderRegistrationResult([
		'httpStatus' => 200,
		'status' => 'confirmed',
		'title' => 'Iscrizione confermata',
		'message' => $message,
		'eventName' => $eventName,
	]);
} catch (Throwable $e) {
	if ($pdo->inTransaction()) {
		$pdo->rollBack();
	}

	if ($pdo instanceof PDO) {
		MailchimpWebhookLogger::log(
			$pdo,
			'registration_confirm_error',
			is_array($registrationData) ? ($registrationData['email'] ?? null) : null,
			[
				'hash' => $hash,
				'registration_id' => $registrationId,
				'error' => $e->getMessage(),
				'mailchimp' => $mailchimpLogContext,
			],
			false,
			$e->getMessage()
		);
	}

	renderRegistrationResult([
		'httpStatus' => 500,
		'status' => 'error',
		'title' => 'Errore di sistema',
		'message' => 'Errore durante l\'aggiornamento dell\'iscrizione.',
	]);
}
