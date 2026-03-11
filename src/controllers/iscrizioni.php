<?php

declare(strict_types=1);

require_once __DIR__ . '/../models/RegistrationModel.php';
require_once __DIR__ . '/../models/EventModel.php';
require_once __DIR__ . '/../classes/MailchimpService.php';
require_once __DIR__ . '/../lib/TemplateEngine.php';
require_once __DIR__ . '/../lib/mailchimp_event_helpers.php';
// Assicura accesso ad env()
if (!function_exists('env')) {
	require_once __DIR__ . '/../lib/bootstrap.php';
}

function mailchimpHelperStrlen(string $value): int
{
	return function_exists('mb_strlen') ? (int)mb_strlen($value, 'UTF-8') : strlen($value);
}

function mailchimpHelperSubstr(string $value, int $start, int $length): string
{
	return function_exists('mb_substr') ? (string)mb_substr($value, $start, $length, 'UTF-8') : substr($value, $start, $length);
}

function mailchimpNormalizeTagValue($value, ?int $maxLength = 90): ?string
{
	if ($value === null || is_array($value)) {
		return null;
	}

	$stringValue = trim((string)$value);
	if ($stringValue === '') {
		return null;
	}

	$stringValue = preg_replace('/\s+/', ' ', $stringValue);
	if (function_exists('mb_strtolower')) {
		$stringValue = mb_strtolower($stringValue, 'UTF-8');
	} else {
		$stringValue = strtolower($stringValue);
	}

	if ($maxLength !== null && $maxLength > 0 && mailchimpHelperStrlen($stringValue) > $maxLength) {
		$stringValue = mailchimpHelperSubstr($stringValue, 0, $maxLength);
	}

	return $stringValue;
}

function mailchimpBuildFieldTag($eventIdRaw, string $fieldName, $value): ?string
{
	$eventIdNorm = mailchimpNormalizeTagValue($eventIdRaw, null);
	if ($eventIdNorm === null || $eventIdNorm === '') {
		return null;
	}

	$fieldNameNorm = mailchimpNormalizeTagValue($fieldName, null);
	if ($fieldNameNorm === null || $fieldNameNorm === '') {
		return null;
	}

	$base = $eventIdNorm . '_' . $fieldNameNorm . '_';
	$baseLength = mailchimpHelperStrlen($base);
	$maxValueLength = 100 - $baseLength;
	if ($maxValueLength <= 0) {
		return null;
	}

	$valueNorm = mailchimpNormalizeTagValue($value, $maxValueLength);
	if ($valueNorm === null || $valueNorm === '') {
		return null;
	}

	return $base . $valueNorm;
}

function mailchimpBuildCheckinTags($eventId, array $fields): array
{
	if ($eventId === null || $eventId === '') {
		return [];
	}

	$tags = [];
	$skipForMerge = ['nome', 'cognome', 'email', 'azienda'];
	foreach ($fields as $field => $value) {
		if (in_array($field, $skipForMerge, true)) {
			continue;
		}
		$tag = mailchimpBuildFieldTag($eventId, $field, $value);
		if ($tag !== null) {
			$tags[] = $tag;
		}
	}

	return array_values(array_unique($tags));
}

// API: POST /iscrizioni/checkin → aggiorna check-in tramite Model
try {
	$reqMethod = $_SERVER['REQUEST_METHOD'] ?? 'GET';
	$reqPath   = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
} catch (Throwable $e) {
	$reqMethod = 'GET';
	$reqPath = '/';
}

if ($reqMethod === 'POST' && $reqPath === '/iscrizioni/checkin') {
	header('Content-Type: application/json; charset=utf-8');

	// Leggi input JSON o form-encoded
	$ct  = $_SERVER['CONTENT_TYPE'] ?? '';
	$raw = file_get_contents('php://input');
	if (stripos($ct, 'application/json') !== false) {
		$data = json_decode($raw ?: 'null', true);
		if (!is_array($data)) {
			http_response_code(400);
			echo json_encode(['success' => false, 'error' => 'JSON non valido']);
			exit;
		}
	} else {
		$data = $_POST;
	}

	$registrationId = isset($data['registrationId']) ? (int)$data['registrationId'] : 0;
	$checkin        = isset($data['checkin']) ? (string)$data['checkin'] : '';
	$ruolo          = isset($data['ruolo']) ? (string)$data['ruolo'] : null; // opzionale
	$noteProvided   = array_key_exists('note', $data);
	$noteValue      = null;
	if ($noteProvided) {
		$noteValue = trim((string)$data['note']);
		if ($noteValue === '') {
			$noteValue = null; // permette di azzerare le note
		}
	}

	if ($registrationId <= 0) {
		http_response_code(400);
		echo json_encode(['success' => false, 'error' => 'registrationId mancante o non valido']);
		exit;
	}

	$ck = strtolower(trim($checkin));
	if ($ck === 'na') {
		$ck = 'NA';
	}
	$allowed = ['presenza', 'virtuale', 'NA'];
	if ($ck === '' || !in_array($ck, $allowed, true)) {
		http_response_code(400);
		echo json_encode(['success' => false, 'error' => 'checkin non valido (presenza|virtuale)']);
		exit;
	}

	try {
		$regModel = new RegistrationModel();
		$registrationBefore = $regModel->getRegistrationForMailchimp($registrationId);

		$previousStatusRaw = $registrationBefore['event_register_status'] ?? null;
		$previousStatus = is_string($previousStatusRaw) ? strtolower($previousStatusRaw) : null;
		$shouldForceStatus = $previousStatus === 'pending';
		$statusToApply = $shouldForceStatus ? 'forced' : null;

		$ok = $regModel->updateCheckin($registrationId, $ck, $ruolo, $noteValue, $noteProvided, $statusToApply);
		if ($ok) {
			if ($shouldForceStatus) {
				$regModel->logStatusChange(
					$registrationId,
					$registrationBefore['event_register_status'] ?? null,
					'forced',
					'manual_checkin',
					'Check-in manuale impostato a ' . strtolower((string)$ck)
				);
			}

			$registrationAfter = $regModel->getRegistrationForMailchimp($registrationId);

			if ($registrationAfter && !empty($registrationAfter['email'])) {
				try {
					$mailchimp = new MailchimpService();
					$subscriber = $mailchimp->getSubscriber($registrationAfter['email']);
					$mailchimpStatusToPersist = null;

					if ($subscriber && !empty($subscriber['success'])) {
						$utenteAfter = is_array($registrationAfter['utente'] ?? null)
							? $registrationAfter['utente']
							: [];
						$subscriberEmail = $registrationAfter['email']
							?? ($utenteAfter['email'] ?? null);

						$emailForHashing = is_string($subscriberEmail)
							? trim($subscriberEmail)
							: '';
						if ($emailForHashing === '' && isset($utenteAfter['email']) && is_string($utenteAfter['email'])) {
							$emailForHashing = trim($utenteAfter['email']);
						}
						$emailHash = $emailForHashing !== ''
							? md5(strtolower($emailForHashing))
							: null;

						if ($shouldForceStatus) {
							$currentSubscriberStatus = strtolower((string)($subscriber['status'] ?? ''));
							$mergeFieldsForResub = [
								'FNAME' => $registrationAfter['nome'] ?? ($utenteAfter['nome'] ?? null),
								'LNAME' => $registrationAfter['cognome'] ?? ($utenteAfter['cognome'] ?? null),
								'COMPANY' => $registrationAfter['azienda'] ?? ($utenteAfter['azienda'] ?? null),
							];

							if ($currentSubscriberStatus !== 'subscribed') {
								$resubscribeResult = $mailchimp->resubscribeMember(
									$registrationAfter['email'],
									$mergeFieldsForResub,
									false
								);

								if (!empty($resubscribeResult['success'])) {
									$resStatus = strtolower((string)($resubscribeResult['status'] ?? ''));
									if ($resStatus === 'subscribed') {
										$mailchimpStatusToPersist = 'subscribed';
									} elseif ($resStatus !== '') {
										$mailchimpStatusToPersist = $resStatus;
									}
								} else {
									error_log('Mailchimp resubscribe failed for forced check-in: ' . ($resubscribeResult['error'] ?? 'unknown'));
								}
							} else {
								$mailchimpStatusToPersist = 'subscribed';
							}
						}

						if ($subscriberEmail) {
							$mailchimp->updateSubscriberMergeFields($subscriberEmail, [
								'nome' => $registrationAfter['nome'] ?? ($utenteAfter['nome'] ?? null),
								'cognome' => $registrationAfter['cognome'] ?? ($utenteAfter['cognome'] ?? null),
								'email' => $registrationAfter['email'] ?? ($utenteAfter['email'] ?? null),
								'azienda' => $registrationAfter['azienda'] ?? ($utenteAfter['azienda'] ?? null),
							]);
						}

						$eventIdForTags = $registrationAfter['evento_adnkronos_id']
							?? ($registrationAfter['evento']['adnkronos_id'] ?? null)
							?? ($registrationAfter['evento_id'] ?? null)
							?? ($registrationAfter['evento']['id'] ?? null);

						$newTags = mailchimpBuildCheckinTags($eventIdForTags, [
							'checkin' => $registrationAfter['checkin'] ?? null,
							'ruolo' => $registrationAfter['ruolo'] ?? null,
						]);

						$oldTags = [];
						$noteTagsToDeactivate = [];
						if ($registrationBefore) {
							$oldEventId = $registrationBefore['evento_adnkronos_id']
								?? ($registrationBefore['evento']['adnkronos_id'] ?? null)
								?? ($registrationBefore['evento_id'] ?? null)
								?? ($registrationBefore['evento']['id'] ?? null);
							$oldTags = mailchimpBuildCheckinTags($oldEventId, [
								'checkin' => $registrationBefore['checkin'] ?? null,
								'ruolo' => $registrationBefore['ruolo'] ?? null,
							]);

							$noteTagsToDeactivate = mailchimpBuildCheckinTags($oldEventId, [
								'note' => $registrationBefore['note'] ?? null,
							]);
						}

						$tagsToActivate = array_values(array_diff($newTags, $oldTags));
						$tagsToDeactivate = array_values(array_diff($oldTags, $newTags));

						$tagsToActivate = array_values(array_unique(array_filter($tagsToActivate, static function ($tag) {
							return is_string($tag) && $tag !== '';
						})));
						$tagsToDeactivate = array_values(array_unique(array_filter($tagsToDeactivate, static function ($tag) {
							return is_string($tag) && $tag !== '';
						})));

						if (!empty($noteTagsToDeactivate)) {
							$tagsToDeactivate = array_values(array_unique(array_merge($tagsToDeactivate, $noteTagsToDeactivate)));
						}

						if (!empty($tagsToActivate) || !empty($tagsToDeactivate)) {
							if ($emailHash !== null) {
								$mailchimp->syncTagsForSubscriber($emailHash, $tagsToActivate, $tagsToDeactivate);
							} else {
								error_log('Mailchimp: email hash mancante per sincronizzazione tag check-in forzato ID ' . $registrationId);
							}
						}

						if ($shouldForceStatus) {
							if ($emailHash !== null) {
								$statusSynced = mailchimpSyncStatusTag($mailchimp, $emailHash, $eventIdForTags, 'forced');
								if (!$statusSynced) {
									error_log('Mailchimp: sincronizzazione tag forced non riuscita per check-in forzato ID ' . $registrationId);
								}
							} else {
								error_log('Mailchimp: impossibile sincronizzare tag forced per check-in forzato ID ' . $registrationId . ' (email hash non disponibile)');
							}
						}

						if ($mailchimpStatusToPersist !== null) {
							$statusLower = strtolower($mailchimpStatusToPersist);
							$allowedMailchimpStatuses = ['pending', 'subscribed', 'unsubscribed', 'cleaned', 'not_synced'];
							if (in_array($statusLower, $allowedMailchimpStatuses, true)) {
								if (($registrationAfter['event_mailchimp_status'] ?? null) !== $statusLower) {
									$regModel->updateMailchimpStatus($registrationId, $statusLower);
									$registrationAfter['event_mailchimp_status'] = $statusLower;
								}
							}
						} elseif ($shouldForceStatus) {
							$currentSubscriberStatus = strtolower((string)($subscriber['status'] ?? ''));
							if (
								$currentSubscriberStatus === 'subscribed'
								&& ($registrationAfter['event_mailchimp_status'] ?? null) !== 'subscribed'
							) {
								if ($regModel->updateMailchimpStatus($registrationId, 'subscribed')) {
									$registrationAfter['event_mailchimp_status'] = 'subscribed';
								}
							}
						}
					} elseif ($shouldForceStatus) {
						error_log('Mailchimp subscriber non trovato per check-in forzato ID ' . $registrationId);
					}
				} catch (Throwable $mailchimpEx) {
					error_log('Mailchimp check-in tag sync error: ' . $mailchimpEx->getMessage());
				}
			}

			echo json_encode([
				'success' => true,
				'updated' => [
					'registrationId' => $registrationId,
					'checkin' => $ck,
					'ruolo' => $ruolo,
					'note' => $noteProvided ? $noteValue : null,
					'status' => $shouldForceStatus ? 'forced' : ($registrationAfter['event_register_status'] ?? null),
				],
			], JSON_UNESCAPED_UNICODE);
			exit;
		}
		http_response_code(500);
		echo json_encode(['success' => false, 'error' => 'Aggiornamento non applicato']);
		exit;
	} catch (Throwable $e) {
		error_log('iscrizioni checkin update error: ' . $e->getMessage());
		http_response_code(500);
		echo json_encode(['success' => false, 'error' => 'Errore interno durante aggiornamento']);
		exit;
	}
}

// Inietta cookie apiToken dal server (leggibile dal FE)
$token = env('API_TOKEN_PLAIN', '');
if ($token !== '') {
	$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['SERVER_PORT'] ?? '') == 443);
	$opts = [
		'expires'  => time() + 365 * 24 * 60 * 60,
		'path'     => '/',
		'secure'   => $isHttps,
		'httponly' => false,
		'samesite' => 'Lax',
	];
	$current = $_COOKIE['apiToken'] ?? null;
	if ($current !== $token) {
		setcookie('apiToken', $token, $opts);
		$_COOKIE['apiToken'] = $token;
	}
}

// Initialize models
$eventModel = new EventModel();
$registrationModel = new RegistrationModel();

// Initialize template engine
$template = new TemplateEngine(__DIR__ . '/../views');
$template->setLayout('main');

// Get eventId filter from URL parameters
$eventIdFilter = isset($_GET['eventId']) ? (int)$_GET['eventId'] : null;

// Get real data from database
try {
	$events = $eventModel->getAllEvents();

	// Filter registrations by eventId if specified
	if ($eventIdFilter) {
		$registrations = $registrationModel->getRegistrationsByEventId($eventIdFilter);
	} else {
		$registrations = $registrationModel->getAllRegistrations();
	}
} catch (Exception $e) {
	error_log("Registrations page error: " . $e->getMessage());
	$events = [];
	$registrations = [];
}

// Determine base path to drive frontend behaviour (admin vs pubblico)
$apiBasePath = (strpos($reqPath ?? '', '/admin') === 0) ? '/admin/iscrizioni' : '/iscrizioni';

// Render the iscrizioni page
$template->display('pages/iscrizioni', [
	'title' => 'Gestione Iscrizioni',
	'current_page' => 'iscrizioni',
	'events' => $events,
	'registrations' => $registrations,
	'eventIdFilter' => $eventIdFilter,
	'apiBasePath' => $apiBasePath,
]);
