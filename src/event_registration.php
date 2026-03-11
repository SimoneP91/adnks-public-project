<?php

session_start();

require_once __DIR__ . '/classes/Database.php';
require_once __DIR__ . '/classes/MailchimpService.php';
require_once __DIR__ . '/lib/mailchimp_event_helpers.php';

/**
 * Rileva se la richiesta è asincrona (AJAX)
 */
function isAjaxRequest()
{
	return (
		!empty($_SERVER['HTTP_X_REQUESTED_WITH']) &&
		strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest'
	) || (
		isset($_SERVER['HTTP_CONTENT_TYPE']) &&
		strpos($_SERVER['HTTP_CONTENT_TYPE'], 'application/json') !== false
	) || (
		isset($_SERVER['CONTENT_TYPE']) &&
		strpos($_SERVER['CONTENT_TYPE'], 'application/json') !== false
	);
}

/**
 * Invia risposta JSON per richieste asincrone
 */
function sendJsonResponse($success, $message, $data = null, $errors = null)
{
	header('Content-Type: application/json; charset=utf-8');

	$response = [
		'success' => $success,
		'message' => $message
	];

	if ($data !== null) {
		$response['data'] = $data;
	}

	if ($errors !== null) {
		$response['errors'] = $errors;
	}

	echo json_encode($response, JSON_UNESCAPED_UNICODE);
	exit;
}

/**
 * Invia risposta tradizionale con redirect
 */
function sendTraditionalResponse($success, $message, $formData = null)
{
	if ($success) {
		unset($_SESSION['form_data']);
		$_SESSION['success'] = $message;
	} else {
		if ($formData) {
			$_SESSION['form_data'] = $formData;
		}
		$_SESSION['error'] = $message;
	}

	header('Location: iscrizione.php');
	exit;
}

/**
 * Funzione per mappare i dati JSON in arrivo al formato interno
 */
function mapJsonToFormData($jsonData)
{
	$firstName   				= $jsonData['firstName'] ?? ($jsonData['nome'] ?? '');
	$lastName    				= $jsonData['lastName'] ?? ($jsonData['cognome'] ?? '');
	$email       				= $jsonData['email'] ?? '';
	$company     				= $jsonData['company'] ?? ($jsonData['azienda'] ?? '');
	$eventoId    				= $jsonData['eventId'] ?? ($jsonData['evento_id'] ?? '');
	$eventName	 				= $jsonData['eventName'] ?? '';
	$eventAddr   				= $jsonData['eventAddress'] ?? '';
	$eventData   				= $jsonData['eventData'] ?? ($jsonData['eventDate'] ?? null); // YYYY-MM-DD HH:MM:SS
	$registrationDate   		= $jsonData['registrationDate'] ?? ($jsonData['regDate'] ?? null); // YYYY-MM-DD
	$registrationType	 		= $jsonData['registrationType'] ?? null; // es. "standard", "vip", ecc.
	$eventCategory 				= $jsonData['eventCategory'] ?? null; // es. "webinar", "workshop", ecc.
	$eventType 					= $jsonData['eventType'] ?? null; // es. "webinar", "workshop", ecc.
	$organizer					= $jsonData['organizer'] ?? null;
	$sponsor 					= $jsonData['sponsor'] ?? null;
	$externalReference	= $jsonData['ref'] ?? null; // es. "webinar", "workshop", ecc.
	if ($externalReference === null) {
		$externalReference = 'adnkronos';
	} else {
		$externalReference = is_string($externalReference) ? trim($externalReference) : (string)$externalReference;
		if ($externalReference === '') {
			$externalReference = 'adnkronos';
		}
	}
	return [
		'evento_id'    			=> $eventoId, // done
		'nome'         			=> $firstName, // done
		'cognome'      			=> $lastName, // done
		'email'        			=> $email, // done
		'azienda'      			=> $company, // not needed
		'eventAddress' 			=> $eventAddr, // done
		'dataEvento'   			=> $eventData, // added
		'dataRegistrazione' => $registrationDate, // should be automatically set to NOW() on server side
		'tipoRegistrazione' => $registrationType, // added -> but this should be the same as tipoEvento... we're passing both
		'categoriaEvento'   => is_string($eventCategory) ? trim($eventCategory) : $eventCategory, // added
		'tipoEvento'        => $eventType,
		'nomeEvento'      	=> $eventName,
		'organizzatore'    	=> is_string($organizer) ? trim($organizer) : $organizer,
		'sponsor'          	=> is_string($sponsor) ? trim($sponsor) : $sponsor,
		'ref'           		=> $externalReference
	];
}

/**
 * Normalizza i valori da utilizzare nei tag Mailchimp.
 */
function normalizeMailchimpTagValue($value)
{
	if ($value === null) {
		return null;
	}

	if (is_array($value)) {
		return null;
	}

	$scalarValue = trim((string)$value);
	if ($scalarValue === '') {
		return null;
	}

	$scalarValue = preg_replace('/\s+/', ' ', $scalarValue);

	if (function_exists('mb_strtolower')) {
		return mb_strtolower($scalarValue, 'UTF-8');
	}

	return strtolower($scalarValue);
}

/**
 * Converte la data evento nel formato richiesto per i tag (dd/mm/yyyy hh:mm:ss).
 *
 * @throws InvalidArgumentException
 */
function formatMailchimpTagDate($dateValue)
{
	if ($dateValue === null) {
		throw new InvalidArgumentException('Impossibile completare l\'iscrizione: dataEvento mancante per i tag Mailchimp.');
	}

	$normalized = str_replace('T', ' ', trim((string)$dateValue));
	if ($normalized === '') {
		throw new InvalidArgumentException('Impossibile completare l\'iscrizione: dataEvento mancante per i tag Mailchimp.');
	}

	try {
		$dateTime = new DateTime($normalized);
	} catch (Exception $e) {
		throw new InvalidArgumentException('Impossibile completare l\'iscrizione: dataEvento non valida per i tag Mailchimp.');
	}

	return $dateTime->format('d/m/Y H:i:s');
}

/**
 * Costruisce l'elenco dei tag Mailchimp nel formato eventId_field_fieldValue.
 *
 * @param array $extraFields  Coppia campo => valore da includere solo in particolari flussi
 *
 * @throws InvalidArgumentException
 */
function buildMailchimpTags(array $userData, array $evento = [], array $extraFields = [])
{
	$rawEventId = $userData['evento_id'] ?? null;
	if (!is_scalar($rawEventId) || trim((string)$rawEventId) === '') {
		throw new InvalidArgumentException('Impossibile completare l\'iscrizione: evento_id mancante per i tag Mailchimp.');
	}

	$eventId = strtolower(trim((string)$rawEventId));

	$fieldValues = [];

	$fieldValues['evento_id'] = (string)$rawEventId;

	if (!empty($userData['azienda'])) {
		$fieldValues['azienda'] = $userData['azienda'];
	}

	$nomeEvento = $userData['nomeEvento'] ?? ($evento['nome'] ?? null);
	if (!empty($nomeEvento)) {
		$fieldValues['nomeEvento'] = $nomeEvento;
	}

	$dataEventoOrig = $userData['dataEvento'] ?? ($evento['dataEvento'] ?? null);
	$fieldValues['dataEvento'] = formatMailchimpTagDate($dataEventoOrig);

	if (!empty($userData['tipoRegistrazione'])) {
		$fieldValues['tipoRegistrazione'] = $userData['tipoRegistrazione'];
	}

	if (!empty($userData['ref'])) {
		$fieldValues['ref'] = $userData['ref'];
	}

	$organizerValue = $userData['organizzatore'] ?? $evento['organizzatore'] ?? null;
	if ($organizerValue !== null) {
		$fieldValues['organizzatore'] = $organizerValue;
	}

	$sponsorValue = $userData['sponsor'] ?? $evento['sponsor'] ?? null;
	if ($sponsorValue !== null) {
		$fieldValues['sponsor'] = $sponsorValue;
	}

	foreach ($extraFields as $fieldName => $value) {
		if ($fieldName === null || $fieldName === '') {
			continue;
		}

		if ($value === null) {
			continue;
		}

		$fieldValues[$fieldName] = $value;
	}

	$tags = [];
	$multiValueTagFields = ['categoriaEvento', 'organizzatore', 'sponsor'];

	foreach ($fieldValues as $fieldName => $value) {
		$valuesToProcess = [];

		if (is_array($value)) {
			$valuesToProcess = $value;
		} else {
			$valuesToProcess[] = $value;
		}

		if (in_array($fieldName, $multiValueTagFields, true)) {
			$expandedValues = [];
			foreach ($valuesToProcess as $candidate) {
				if (!is_string($candidate)) {
					$expandedValues[] = $candidate;
					continue;
				}

				if (strpos($candidate, ',') === false) {
					$expandedValues[] = $candidate;
					continue;
				}

				$parts = array_map('trim', explode(',', $candidate));
				foreach ($parts as $part) {
					if ($part === '') {
						continue;
					}
					$expandedValues[] = $part;
				}
			}
			$valuesToProcess = $expandedValues;
		}

		foreach ($valuesToProcess as $singleValue) {
			$normalizedValue = normalizeMailchimpTagValue($singleValue);
			if ($normalizedValue === null) {
				continue;
			}

			$tag = $eventId . '_' . strtolower($fieldName) . '_' . $normalizedValue;
			$tags[] = $tag;
		}
	}

	$uniqueTags = array_values(array_unique($tags));

	if (empty($uniqueTags)) {
		throw new InvalidArgumentException('Impossibile generare i tag Mailchimp per l\'evento specificato.');
	}

	return $uniqueTags;
}

/**
 * Prepara le proprietà da inviare con l'evento Mailchimp personalizzato.
 */
function buildMailchimpEventProperties(array $userData, array $evento = [], ?string $registrationRef = null, ?string $userEventHash = null): array
{
	$properties = [
		'event_id' => isset($userData['evento_id']) ? (string)$userData['evento_id'] : null,
		'event_name' => $userData['nomeEvento'] ?? ($evento['nome'] ?? null),
		'event_date' => $userData['dataEvento'] ?? ($evento['dataEvento'] ?? null),
		'registration_ref' => $registrationRef,
		'userEventHash' => $userEventHash
	];

	if (array_key_exists('event_date', $properties) && $properties['event_date'] !== null) {
		$formattedDate = formatHumanReadableEventDate($properties['event_date']);
		if ($formattedDate !== null) {
			$properties['event_date'] = $formattedDate;
		}
	}

	error_log(""."Raw event properties: " . json_encode($properties));
	$result = [];
	foreach ($properties as $key => $value) {
		if ($value === null) {
			continue;
		}

		if (is_string($value)) {
			$trimmed = trim($value);
			if ($trimmed === '') {
				continue;
			}
			$result[$key] = $trimmed;
			continue;
		}

		if (is_scalar($value)) {
			$result[$key] = $value;
		}
	}

	return $result;
}

/**
 * Funzione per validare i dati del form di iscrizione
 */
function validateIscrizioneData($data, $options = [])
{
	$errors = [];
	$fieldErrors = [];
	$eventExists = (bool)($options['event_exists'] ?? false);

	// Validazione evento_id
	if (empty($data['evento_id']) || !is_numeric($data['evento_id'])) {
		$errors[] = "Devi selezionare un evento valido.";
		$fieldErrors['evento_id'] = "Seleziona un evento valido.";
	}

	// Validazione nome
	if (empty(trim($data['nome']))) {
		$errors[] = "Il nome è obbligatorio.";
		$fieldErrors['nome'] = "Il nome è obbligatorio.";
	} elseif (strlen(trim($data['nome'])) > 100) {
		$errors[] = "Il nome non può superare i 100 caratteri.";
		$fieldErrors['nome'] = "Il nome non può superare i 100 caratteri.";
	}

	// Validazione cognome
	if (empty(trim($data['cognome']))) {
		$errors[] = "Il cognome è obbligatorio.";
		$fieldErrors['cognome'] = "Il cognome è obbligatorio.";
	} elseif (strlen(trim($data['cognome'])) > 100) {
		$errors[] = "Il cognome non può superare i 100 caratteri.";
		$fieldErrors['cognome'] = "Il cognome non può superare i 100 caratteri.";
	}

	// Validazione email
	if (empty(trim($data['email']))) {
		$errors[] = "L'email è obbligatoria.";
		$fieldErrors['email'] = "L'email è obbligatoria.";
	} elseif (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
		$errors[] = "Inserisci un indirizzo email valido.";
		$fieldErrors['email'] = "Inserisci un indirizzo email valido.";
	} elseif (strlen($data['email']) > 255) {
		$errors[] = "L'email non può superare i 255 caratteri.";
		$fieldErrors['email'] = "L'email non può superare i 255 caratteri.";
	}

	// Validazione telefono (opzionale)
	if (!empty($data['telefono'])) {
		if (strlen($data['telefono']) > 30) {
			$errors[] = "Il telefono non può superare i 30 caratteri.";
			$fieldErrors['telefono'] = "Il telefono non può superare i 30 caratteri.";
		} elseif (!preg_match('/^[0-9\s\+\-\(\)]+$/', $data['telefono'])) {
			$errors[] = "Il telefono può contenere solo numeri, spazi, +, -, (, ).";
			$fieldErrors['telefono'] = "Il telefono può contenere solo numeri, spazi, +, -, (, ).";
		}
	}

	// Validazione ruolo (opzionale)
	if (!empty($data['nomeEvento']) && strlen($data['nomeEvento']) > 100) {
		$errors[] = "Il nome dell'evento non può superare i 100 caratteri.";
		$fieldErrors['nomeEvento'] = "Il nome dell'evento non può superare i 100 caratteri.";
	}

	// Validazione campi evento: obbligatori solo se l'evento NON esiste già a DB
	// (se esiste, si usano i dati già presenti a sistema)
	if (!$eventExists) {
		if (empty(trim($data['eventAddress'] ?? ''))) {
			$errors[] = "L'eventAddress è obbligatoria.";
			$fieldErrors['eventAddress'] = "L'eventAddress è obbligatoria.";
		} elseif (strlen(trim($data['eventAddress'])) > 500) {
			$errors[] = "L'eventAddress non può superare i 500 caratteri.";
			$fieldErrors['eventAddress'] = "L'eventAddress non può superare i 500 caratteri.";
		}

		if (empty(trim($data['dataEvento'] ?? ''))) {
			$errors[] = "La data dell'evento è obbligatoria.";
			$fieldErrors['dataEvento'] = "La data dell'evento è obbligatoria.";
		} elseif (!preg_match('/^\d{4}-\d{2}-\d{2}[ T]\d{2}:\d{2}:\d{2}$/', $data['dataEvento'])) {
			$errors[] = "La data dell'evento deve essere nel formato YYYY-MM-DD HH:MM:SS.";
			$fieldErrors['dataEvento'] = "La data dell'evento deve essere nel formato YYYY-MM-DD HH:MM:SS.";
		}

		if (empty(trim($data['tipoRegistrazione'] ?? ''))) {
			$errors[] = "Il tipo di registrazione è obbligatorio.";
			$fieldErrors['tipoRegistrazione'] = "Il tipo di registrazione è obbligatorio.";
		} else {
			$validTypes = ['web', 'presenza', 'virtuale'];
			if (!in_array($data['tipoRegistrazione'], $validTypes)) {
				$errors[] = "Il tipo di registrazione non è valido.";
				$fieldErrors['tipoRegistrazione'] = "Il tipo di registrazione non è valido.";
			}
		}
	} else {
		// Se i campi sono presenti comunque, valida solo la forma quando non vuoti
		if (!empty($data['dataEvento']) && !preg_match('/^\d{4}-\d{2}-\d{2}[ T]\d{2}:\d{2}:\d{2}$/', $data['dataEvento'])) {
			$errors[] = "La data dell'evento deve essere nel formato YYYY-MM-DD HH:MM:SS.";
			$fieldErrors['dataEvento'] = "La data dell'evento deve essere nel formato YYYY-MM-DD HH:MM:SS.";
		}
		if (!empty($data['tipoRegistrazione'])) {
			$validTypes = ['web', 'presenza', 'virtuale'];
			if (!in_array($data['tipoRegistrazione'], $validTypes)) {
				$errors[] = "Il tipo di registrazione non è valido.";
				$fieldErrors['tipoRegistrazione'] = "Il tipo di registrazione non è valido.";
			}
		}
	}

	if (!empty($data['categoriaEvento']) && strlen($data['categoriaEvento']) > 100) {
		$errors[] = "La categoria dell'evento non può superare i 100 caratteri.";
		$fieldErrors['categoriaEvento'] = "La categoria dell'evento non può superare i 100 caratteri.";
	}

	if (!empty($data['categoriaEvento']) && strlen($data['categoriaEvento']) > 100) {
		$errors[] = "La categoria dell'evento non può superare i 100 caratteri.";
		$fieldErrors['categoriaEvento'] = "La categoria dell'evento non può superare i 100 caratteri.";
	}

	return [
		'errors' => $errors,
		'fieldErrors' => $fieldErrors,
		'hasErrors' => !empty($errors)
	];
}

/**
 * Recupera l'evento per ID; se non esiste, lo crea al volo con valori di default e lo restituisce.
 * Non impone più che l'evento sia nel futuro.
 */
function getOrCreateEvent(PDO $pdo, $evento_id, $eventAddress, $dataEvento, $eventCategory = null, $organizzatore = null, $sponsor = null)
{
	$id = (int)$evento_id;
	try {
		// 1) Prova a leggere l'evento esistente (non cancellato/archiviato)
		$sqlSel = "SELECT ID, adnkronosId, eventAddress, dataEvento, tipo, nome, categoria, organizzatore, sponsor FROM Eventi WHERE adnkronosId = :id AND archivedAt IS NULL AND deletedAt IS NULL";
		$stSel = $pdo->prepare($sqlSel);
		$stSel->execute([':id' => $id]);
		$row = $stSel->fetch(PDO::FETCH_ASSOC);
		if ($row) return $row;

		// Normalizza data evento (YYYY-MM-DD -> YYYY-MM-DD 00:00:00), se non fornita usa NOW()+1 giorno
		$normalizedDate = null;
		if (!empty($dataEvento)) {
			// accetta anche YYYY-MM-DDTHH:MM
			if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $dataEvento)) {
				$normalizedDate = $dataEvento . ' 00:00:00';
			} else {
				$dt = str_replace('T', ' ', $dataEvento);
				$normalizedDate = $dt;
			}
		}

		$sqlIns = "INSERT INTO Eventi (adnkronosId, nome, eventAddress, dataEvento, categoria, organizzatore, sponsor, createdAt, updatedAt)
                   VALUES (:id, :nome, :eventAddress, :dataEvento, :categoria, :organizzatore, :sponsor, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)";
		$stIns = $pdo->prepare($sqlIns);
		$stIns->execute([
			':id' => $id,
			':nome' => 'Evento ' . $id,
			':eventAddress' => $eventAddress,
			':dataEvento' => $normalizedDate ?? date('Y-m-d H:i:s', strtotime('+1 day')),
			':categoria' => $eventCategory,
			':organizzatore' => ($organizzatore !== null && trim((string)$organizzatore) !== '') ? trim((string)$organizzatore) : null,
			':sponsor' => ($sponsor !== null && trim((string)$sponsor) !== '') ? trim((string)$sponsor) : null
		]);

		// 3) Rileggi e ritorna
		$stSel->execute([':id' => $id]);
		$row = $stSel->fetch(PDO::FETCH_ASSOC);
		if ($row) return $row;

		throw new Exception("Impossibile creare o recuperare l'evento.");
	} catch (PDOException $e) {
		error_log("Errore getOrCreateEvent: " . $e->getMessage());
		throw new Exception("Errore durante la gestione dell'evento.");
	}
}

/**
 * Funzione per creare o ottenere un utente
 */
function createOrGetUser($pdo, $data)
{
	// Prima verifica se l'utente esiste già
	$sql = "SELECT ID FROM Utenti WHERE email = :email AND deletedAt IS NULL";

	try {
		$stmt = $pdo->prepare($sql);
		$stmt->execute([':email' => $data['email']]);
		$user = $stmt->fetch(PDO::FETCH_ASSOC);

		if ($user) {
			// Aggiorna i dati dell'utente esistente
			$updateSql = "UPDATE Utenti SET
                            nome = :nome,
                            cognome = :cognome,
                            ruolo = :ruolo,
                            telefono = :telefono,
                            note = :note,
                            Azienda = :azienda,
                            status = 'active',
                            updatedAt = CURRENT_TIMESTAMP
                          WHERE ID = :id";

			$updateStmt = $pdo->prepare($updateSql);
			$updateStmt->execute([
				':nome' => trim($data['nome']),
				':cognome' => trim($data['cognome']),
				':ruolo' => !empty($data['ruolo']) ? trim($data['ruolo']) : null,
				':telefono' => !empty($data['telefono']) ? trim($data['telefono']) : null,
				':note' => !empty($data['note']) ? trim($data['note']) : null,
				':azienda' => trim($data['azienda']),
				':id' => $user['ID']
			]);

			return [
				'id' => (int)$user['ID'],
				'exists' => true
			];
		}

		// Crea nuovo utente
		$insertSql = "INSERT INTO Utenti (email, nome, cognome, ruolo, telefono, note, status, Azienda, createdAt, updatedAt)
                          VALUES (:email, :nome, :cognome, :ruolo, :telefono, :note, 'active', :azienda, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)";

		$insertStmt = $pdo->prepare($insertSql);
		$insertStmt->execute([
			':email' => $data['email'],
			':nome' => trim($data['nome']),
			':cognome' => trim($data['cognome']),
			':ruolo' => !empty($data['ruolo']) ? trim($data['ruolo']) : null,
			':telefono' => !empty($data['telefono']) ? trim($data['telefono']) : null,
			':note' => !empty($data['note']) ? trim($data['note']) : null,
			':azienda' => trim($data['azienda'])
		]);

		return [
			'id' => (int)$pdo->lastInsertId(),
			'exists' => false
		];
	} catch (PDOException $e) {
		error_log("Errore creazione/aggiornamento utente: " . $e->getMessage());
		throw new Exception("Errore durante la gestione dell'utente.");
	}
}


/**
 * Funzione per verificare se l'utente è già iscritto all'evento
 */
function verificaIscrizioneEsistente($pdo, $evento_id, $utente_id)
{
	$sql = "SELECT ID FROM Iscrizione_Eventi WHERE idEvento = :evento_id AND idUtente = :utente_id AND status != 'cancelled'";
	try {
		$stmt = $pdo->prepare($sql);
		$stmt->execute([
			':evento_id' => $evento_id,
			':utente_id' => $utente_id
		]);
		return $stmt->fetch(PDO::FETCH_ASSOC) !== false;
	} catch (PDOException $e) {
		error_log("Errore verifica iscrizione esistente: " . $e->getMessage());
		throw new Exception("Errore durante la verifica dell'iscrizione.");
	}
}

/**
 * Funzione per salvare l'iscrizione nel database con integrazione Mailchimp
 */
function saveIscrizione($pdo, $evento_id, $utente_id, $evento, $userData)
{

	try {

		$status = checkEventSubscription($utente_id, $evento_id, $pdo);
		$registrationRef = $userData['ref'] ?? 'adnkronos';
		$registrationRef = is_string($registrationRef) ? trim($registrationRef) : (string)$registrationRef;
		if ($registrationRef === '') {
			$registrationRef = 'adnkronos';
		}
		$emailForHash = isset($userData['email']) ? strtolower(trim((string)$userData['email'])) : '';
		$userEventHash = md5((string)$evento_id . '|' . (string)$utente_id . '|' . $emailForHash);

		if ($status === 'confirmed' || $status === 'pending') {
			throw new Exception("Sei già iscritto a questo evento.");
		}

		error_log("Loading status for user" . $status);
		if ($status === 'cancelled') {
			$sql = "UPDATE Iscrizione_Eventi
							SET dataIscrizione = CURRENT_TIMESTAMP,
								status = 'pending',
								mailchimp_status = 'pending',
								ref = :ref,
								userEventHash = :user_event_hash,
								updatedAt = CURRENT_TIMESTAMP
							WHERE idUtente = :id_utente AND idEvento = :evento_id";
		} else {
			$sql = "INSERT INTO Iscrizione_Eventi (idUtente, idEvento, userEventHash, ref, dataIscrizione, status, mailchimp_status, createdAt, updatedAt)
							VALUES (:id_utente, :evento_id, :user_event_hash, :ref, CURRENT_TIMESTAMP, 'pending', 'pending', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)";
		}

		error_log("Salvataggio iscrizione per utente {$utente_id} all'evento {$evento_id}");
		$stmt = $pdo->prepare($sql);
		$params = [
			':evento_id' => (int)$evento_id,
			':id_utente' => (int)$utente_id,
			':ref' => $registrationRef,
			':user_event_hash' => $userEventHash,
		];

		$stmt->execute($params);
		$iscrizioneId = ($status === 'cancelled') ? 0 : (int)$pdo->lastInsertId();
		if ($status === 'cancelled') {
			$idStmt = $pdo->prepare("SELECT ID FROM Iscrizione_Eventi WHERE idUtente = :id_utente AND idEvento = :evento_id ORDER BY ID DESC LIMIT 1");
			$idStmt->execute([
				':id_utente' => (int)$utente_id,
				':evento_id' => (int)$evento_id,
			]);
			$iscrizioneId = (int)($idStmt->fetchColumn() ?: 0);
		}

		// Integrazione Mailchimp - Invio con double opt-in
		$mailchimpSuccess = false;
		$mailchimpMessage = '';

		try {
			$mailchimp = new MailchimpService();

			$exists = $mailchimp->getSubscriber($userData['email']);
			$emailHashForStatusTag = null;
			$statusEventIdForTag = $userData['evento_id'] ?? null;

			if ($exists && $exists['success'] && $exists['status'] === 'subscribed') {
				// Utente già iscritto, prova a garantire stato corretto e applica tag con valori esatti del POST
				$reactivateResult = $mailchimp->resubscribeMember($userData['email']);
				if (!$reactivateResult['success']) {
					throw new Exception("Errore riabilitazione utente Mailchimp: " . $reactivateResult['error']);
				}

				$mailchimp->updateSubscriberMergeFields($userData['email'], [
					'nome' => $userData['nome'] ?? null,
					'cognome' => $userData['cognome'] ?? null,
					'email' => $userData['email'] ?? null,
					'azienda' => $userData['azienda'] ?? null
				]);
				// Aggiunge/aggiorna i tag (non bloccante) usando i valori del POST
				$emailHash = md5(strtolower($userData['email']));
				$mailchimpTags = buildMailchimpTags($userData, $evento);
				$mailchimpTags = array_values(array_unique($mailchimpTags));
				$tagOk = $mailchimp->addTagsToSubscriber($emailHash, $mailchimpTags);
				if (!$tagOk) {
					error_log('Mailchimp: assegnazione tag fallita (reactivate path) per ' . $userData['email']);
				}

				$emailHashForStatusTag = $emailHash;

				$eventProperties = buildMailchimpEventProperties($userData, $evento, $registrationRef, $userEventHash);
				try {
					error_log("params for event trigger: " . json_encode($eventProperties));
					$eventResult = $mailchimp->recordMemberEvent(
						$userData['email'],
						'event_registration',
						$eventProperties,
					);
					if (!$eventResult['success']) {
						error_log('Mailchimp: trigger evento fallito (reactivate path) per ' . $userData['email'] . ': ' . ($eventResult['error'] ?? 'unknown'));
					}
				} catch (\Throwable $eventException) {
					error_log('Mailchimp: eccezione trigger evento (reactivate path) per ' . $userData['email'] . ': ' . $eventException->getMessage());
				}
			} elseif ($exists && in_array($exists['status'], ['pending', 'unsubscribed', 'cleaned'])) {
				// Utente esistente ma non confermato o disiscritto, gestisci reiscrizione
				$mergeFields = [
					'FNAME' => $userData['nome'],
					'LNAME' => $userData['cognome'],
					'COMPANY' => $userData['azienda']
				];

				$resendResult = $mailchimp->resubscribeMember(
					$userData['email'],
					$mergeFields,
					true // Forza pending per utenti unsubscribed
				);

				if ($resendResult['success']) {
					$mailchimpSuccess = true;
					if ($resendResult['confirmation_sent']) {
						$mailchimpMessage = "Email di conferma inviata. Verifica la tua casella email.";
					} else {
						$mailchimpMessage = "Reiscrizione completata con successo.";
					}

					$mailchimp->updateSubscriberMergeFields($userData['email'], [
						'nome' => $userData['nome'] ?? null,
						'cognome' => $userData['cognome'] ?? null,
						'email' => $userData['email'] ?? null,
						'azienda' => $userData['azienda'] ?? null,
					]);

					// Aggiunge/aggiorna i tag (non bloccante) usando i valori del POST
					$emailHash = md5(strtolower($userData['email']));
					$mailchimpTags = buildMailchimpTags($userData, $evento);
					$mailchimpTags = array_values(array_unique($mailchimpTags));
					$tagOk = $mailchimp->addTagsToSubscriber($emailHash, $mailchimpTags);
					if (!$tagOk) {
						error_log('Mailchimp: assegnazione tag fallita (resubscribe path) per ' . $userData['email']);
					}

					$emailHashForStatusTag = $emailHash;

					$eventProperties = buildMailchimpEventProperties($userData, $evento, $registrationRef, $userEventHash);
					try {
						error_log("params for event trigger: " . json_encode($eventProperties));
						$eventResult = $mailchimp->recordMemberEvent(
							$userData['email'],
							'event_registration',
							$eventProperties
						);
						if (!$eventResult['success']) {
							error_log('Mailchimp: trigger evento fallito (resubscribe path) per ' . $userData['email'] . ': ' . ($eventResult['error'] ?? 'unknown'));
						}
					} catch (\Throwable $eventException) {
						error_log('Mailchimp: eccezione trigger evento (resubscribe path) per ' . $userData['email'] . ': ' . $eventException->getMessage());
					}
				} else {
					if ($resendResult['error'] === 'compliance_state') {
						$mailchimpMessage = "Devi reiscriverti volontariamente tramite il form di iscrizione.";
						error_log("Utente in compliance state: " . $userData['email']);
					} else {
						throw new Exception("Errore reiscrizione: " . $resendResult['message']);
					}
				}
			} else {
				$oggi = date('Y-m-d');
				error_log('Nuovo utente, default subscription');
				$postTags = buildMailchimpTags(
					$userData,
					$evento,
					['categoriaEvento' => $userData['categoriaEvento'] ?? null]
				);

				// Per i merge/tags interni passiamo anche nome/data evento preferendo i valori del POST
				$eventoNomePerTags = !empty($userData['nomeEvento']) ? $userData['nomeEvento'] : $evento['nome'];
				$eventoDataPerTags = !empty($userData['dataEvento']) ? $userData['dataEvento'] : ($evento['dataEvento'] ?? $oggi);
				$postTags[]=(string)$evento_id.'_status_pending';
				$mailchimpResult = $mailchimp->addSubscriber(
					$userData['email'],
					$userData['nome'],
					$userData['cognome'],
					$userData['azienda'],
					$eventoNomePerTags,
					$eventoDataPerTags,
					$postTags
				);

				if ($mailchimpResult['success']) {
					$mailchimpSuccess = true;
					$mailchimpMessage = $mailchimpResult['message'];

					$mailchimp->updateSubscriberMergeFields($userData['email'], [
						'nome' => $userData['nome'] ?? null,
						'cognome' => $userData['cognome'] ?? null,
						'email' => $userData['email'] ?? null,
						'azienda' => $userData['azienda'] ?? null,
					]);

					// Aggiorna record con dati Mailchimp
					$updateSql = "UPDATE Iscrizione_Eventi
							SET mailchimp_id = :mailchimp_id,
								mailchimp_email_hash = :email_hash,
								mailchimp_synced_at = CURRENT_TIMESTAMP
							WHERE ID = :iscrizione_id";

					$updateStmt = $pdo->prepare($updateSql);
					$updateStmt->execute([
						':mailchimp_id' => $mailchimpResult['mailchimp_id'],
						':email_hash' => $mailchimpResult['email_hash'],
						':iscrizione_id' => $iscrizioneId
					]);

					// Log dell'operazione Mailchimp
					$logSql = "INSERT INTO Iscrizione_Eventi_Log
						(idIscrizione, oldStatus, newStatus, source, note, changedAt)
						VALUES (:id, NULL, 'pending', 'mailchimp', :note, CURRENT_TIMESTAMP)";

					$logStmt = $pdo->prepare($logSql);
					$logStmt->execute([
						':id' => $iscrizioneId,
						':note' => 'Iscrizione inviata a Mailchimp per double opt-in: ' . $mailchimpResult['message']
					]);

					error_log("Mailchimp integration success per iscrizione {$iscrizioneId}: " . $mailchimpResult['message']);

					$emailHashForStatusTag = $mailchimpResult['email_hash'] ?? null;
				} else {
					// Log errore Mailchimp ma non bloccare l'iscrizione
					$mailchimpMessage = $mailchimpResult['error'];
					error_log("Mailchimp integration failed per iscrizione {$iscrizioneId}: " . $mailchimpResult['error']);

					$logSql = "INSERT INTO Iscrizione_Eventi_Log
						(idIscrizione, oldStatus, newStatus, source, note, changedAt)
						VALUES (:id, NULL, 'pending', 'mailchimp_error', :note, CURRENT_TIMESTAMP)";

					$logStmt = $pdo->prepare($logSql);
					$logStmt->execute([
						':id' => $iscrizioneId,
						':note' => 'Errore integrazione Mailchimp: ' . $mailchimpResult['error']
					]);
				}
			}

			if ($emailHashForStatusTag !== null) {
				$statusSynced = mailchimpSyncStatusTag($mailchimp, $emailHashForStatusTag, $statusEventIdForTag, 'pending');
				if (!$statusSynced) {
					error_log('Mailchimp: sincronizzazione tag pending non riuscita per ' . $userData['email']);
				}
			}
		} catch (InvalidArgumentException $mailchimpDataException) {
			throw $mailchimpDataException;
		} catch (Exception $mailchimpException) {
			// Log errore ma non bloccare l'iscrizione
			$mailchimpMessage = $mailchimpException->getMessage();
			error_log("Errore Mailchimp integration: " . $mailchimpException->getMessage());

			$logSql = "INSERT INTO Iscrizione_Eventi_Log
                      (idIscrizione, oldStatus, newStatus, source, note, changedAt)
                      VALUES (:id, NULL, 'pending', 'mailchimp_exception', :note, CURRENT_TIMESTAMP)";

			$logStmt = $pdo->prepare($logSql);
			$logStmt->execute([
				':id' => $iscrizioneId,
				':note' => 'Eccezione Mailchimp: ' . $mailchimpException->getMessage()
			]);
		}

		return [
			'iscrizioneId' => $iscrizioneId,
			'mailchimpSuccess' => $mailchimpSuccess,
			'mailchimpMessage' => $mailchimpMessage
		];
	} catch (PDOException $e) {
		error_log("Errore inserimento iscrizione: " . $e->getMessage());
		throw new Exception("Errore durante il salvataggio dell'iscrizione. Riprova più tardi.");
	}
}

/**
 * Trova evento per adnkronosId se esiste (non archiviato/cancellato)
 */
function findEventByAdnkronosId(PDO $pdo, $adnkronosId)
{
	try {
		$sql = "SELECT ID, adnkronosId, eventAddress, dataEvento, tipo, nome, categoria, organizzatore, sponsor
                FROM Eventi
                WHERE adnkronosId = :id AND archivedAt IS NULL AND deletedAt IS NULL";
		$st = $pdo->prepare($sql);
		$st->execute([':id' => (int)$adnkronosId]);
		$row = $st->fetch(PDO::FETCH_ASSOC);
		return $row ?: null;
	} catch (Throwable $e) {
		error_log('findEventByAdnkronosId error: ' . $e->getMessage());
		return null;
	}
}

// ELABORAZIONE RICHIESTA
try {
	// Verifica che sia una richiesta POST
	if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
		$message = "Metodo di richiesta non valido.";
		if (isAjaxRequest()) {
			sendJsonResponse(false, $message);
		} else {
			sendTraditionalResponse(false, $message);
		}
	}

	// Recupera e sanitizza i dati
	$formData = [];

	// Verifica se la richiesta è JSON
	$contentType = $_SERVER['CONTENT_TYPE'] ?? $_SERVER['HTTP_CONTENT_TYPE'] ?? '';
	if (strpos($contentType, 'application/json') !== false) {
		// Leggi il body JSON
		$jsonInput = file_get_contents('php://input');
		$jsonData = json_decode($jsonInput, true);

		if (json_last_error() !== JSON_ERROR_NONE) {
			$message = "Formato JSON non valido.";
			sendJsonResponse(false, $message);
		}

		// Mappa i dati JSON al formato interno
		$formData = mapJsonToFormData($jsonData);
	} else {
		// Dati dal form tradizionale
		$rawRef = $_POST['ref'] ?? 'adnkronos';
		$normalizedRef = is_string($rawRef) ? trim($rawRef) : (string)$rawRef;
		if ($normalizedRef === '') {
			$normalizedRef = 'adnkronos';
		}

		$formData = [
			'evento_id' => $_POST['evento_id'] ?? '',
			'nome' => $_POST['nome'] ?? '',
			'cognome' => $_POST['cognome'] ?? '',
			'email' => $_POST['email'] ?? '',
			'telefono' => $_POST['telefono'] ?? '',
			'ruolo' => $_POST['ruolo'] ?? '',
			'azienda' => $_POST['azienda'] ?? '',
			'note' => $_POST['note'] ?? '',
			'privacy' => $_POST['privacy'] ?? '',
			'eventAddress' => $_POST['eventAddress'] ?? '',
			'categoriaEvento' => isset($_POST['eventCategory']) ? trim((string)$_POST['eventCategory']) : null,
			'organizzatore' => isset($_POST['organizer']) ? trim((string)$_POST['organizer']) : null,
			'sponsor' => isset($_POST['sponsor']) ? trim((string)$_POST['sponsor']) : null,
			'ref' => $normalizedRef
		];
	}

	// Connessione al database (necessaria per verificare se l'evento esiste già)
	$pdo = getDB();

	// Verifica se l'evento esiste già (condiziona la validazione dei campi evento)
	$existingEvent = null;
	$eventoIdForCheck = $formData['evento_id'] ?? null;
	if (!empty($eventoIdForCheck) && is_numeric($eventoIdForCheck)) {
		$existingEvent = findEventByAdnkronosId($pdo, (int)$eventoIdForCheck);
	}

	// Validazione dati
	$validation = validateIscrizioneData($formData, ['event_exists' => (bool)$existingEvent]);

	if ($validation['hasErrors']) {
		$message = implode('<br>', $validation['errors']);

		if (isAjaxRequest()) {
			sendJsonResponse(false, $message, null, $validation['fieldErrors']);
		} else {
			sendTraditionalResponse(false, $message, $formData);
		}
	}

	// Recupera l'evento, se non esiste viene creato automaticamente
	$evento = getOrCreateEvent(
		$pdo,
		$formData['evento_id'],
		$formData['eventAddress'] ?? '',
		$formData['dataEvento'] ?? null,
		$formData['categoriaEvento'] ?? null,
		$formData['organizzatore'] ?? null,
		$formData['sponsor'] ?? null
	);

	// Inizia transazione per garantire consistenza dei dati
	$pdo->beginTransaction();

	try {
		// Crea o aggiorna l'utente
		$userResult = createOrGetUser($pdo, $formData);
		$utenteId = $userResult['id'];
		// Impone un intervallo minimo di 5 minuti tra le iscrizioni dello stesso utente
		if ($userResult['exists']) {
			$cooldownMinutes = 5;
			$lastRegistrationStmt = $pdo->prepare("SELECT dataIscrizione FROM Iscrizione_Eventi WHERE idUtente = :idUtente AND status != 'cancelled' ORDER BY dataIscrizione DESC LIMIT 1");
			$lastRegistrationStmt->execute([':idUtente' => (int)$utenteId]);
			$lastRegistrationAt = $lastRegistrationStmt->fetchColumn();

			if ($lastRegistrationAt) {
				try {
					$lastRegistrationTime = new DateTime($lastRegistrationAt);
					$now = new DateTime('now', $lastRegistrationTime->getTimezone());
					$elapsedSeconds = $now->getTimestamp() - $lastRegistrationTime->getTimestamp();
					$cooldownSeconds = $cooldownMinutes * 60;
					error_log("Verifica cooldown iscrizione per utente {$utenteId}: ultimo " . $lastRegistrationAt . ", ora " . $now->format('Y-m-d H:i:s') . ", trascorsi {$elapsedSeconds} secondi.");

					if ($elapsedSeconds < $cooldownSeconds) {
						$remainingSeconds = $cooldownSeconds - $elapsedSeconds;
						$minutesPart = intdiv($remainingSeconds, 60);
						$secondsPart = $remainingSeconds % 60;

						$parts = [];
						if ($minutesPart > 0) {
							$parts[] = $minutesPart . ' ' . ($minutesPart === 1 ? 'minuto' : 'minuti');
						}
						if ($secondsPart > 0) {
							$parts[] = $secondsPart . ' ' . ($secondsPart === 1 ? 'secondo' : 'secondi');
						}
						if (empty($parts)) {
							$parts[] = 'pochi secondi';
						}

						$timeMessage = implode(' e ', $parts);
						$message = "Hai già effettuato un'iscrizione di recente. Attendi ancora {$timeMessage} prima di effettuare una nuova registrazione.";
						$pdo->rollBack();

						if (isAjaxRequest()) {
							sendJsonResponse(false, $message, null, ['email' => $message]);
						} else {
							sendTraditionalResponse(false, $message, $formData);
						}
					}
				} catch (Exception $cooldownException) {
					error_log('Errore verifica cooldown iscrizione: ' . $cooldownException->getMessage());
				}
			}
		}

		// Verifica se l'utente è già iscritto a questo evento
		if (verificaIscrizioneEsistente($pdo, $formData['evento_id'], $utenteId)) {
			$message = "Sei già iscritto a questo evento con questa email.";
			$pdo->rollBack();

			if (isAjaxRequest()) {
				sendJsonResponse(false, $message, null, ['email' => 'Email già registrata per questo evento']);
			} else {
				sendTraditionalResponse(false, $message, $formData);
			}
		}

		// Salvataggio iscrizione con integrazione Mailchimp
		$risultato = saveIscrizione($pdo, $formData['evento_id'], $utenteId, $evento, $formData);

		// Commit della transazione
		$pdo->commit();

		// Preparazione messaggio di successo
		$baseMessage = "Iscrizione completata con successo all'evento " . $evento['nome'] . "!";
		$numeroIscrizione = "Numero iscrizione: {$risultato['iscrizioneId']}";

		if ($risultato['mailchimpSuccess']) {
			$emailMessage = "<strong>Importante:</strong> Controlla la tua email per confermare la partecipazione. La tua iscrizione sarà attiva solo dopo la conferma via email.";
		} else {
			$emailMessage = "<strong>Nota:</strong> L'iscrizione è stata salvata ma potrebbero esserci stati problemi con l'invio dell'email di conferma. Contattaci se non ricevi comunicazioni.";
		}

		if (isAjaxRequest()) {
			$successMessage = $baseMessage;
			$additionalInfo = $numeroIscrizione . ". " . strip_tags($emailMessage);

			sendJsonResponse(true, $successMessage, [
				'iscrizioneId' => $risultato['iscrizioneId'],
				'eventoNome' => $evento['nome'],
				'numeroIscrizione' => $risultato['iscrizioneId'],
				'mailchimpSuccess' => $risultato['mailchimpSuccess'],
				'additionalInfo' => $additionalInfo
			]);
		} else {
			$fullMessage = $baseMessage . "<br>" . $numeroIscrizione . "<br>" . $emailMessage;
			sendTraditionalResponse(true, $fullMessage);
		}
	} catch (Exception $e) {
		$pdo->rollBack();
		throw $e;
	}
} catch (Exception $e) {
	// Gestione errori
	$errorMessage = $e->getMessage();
	error_log("Errore in event_registration.php: " . $errorMessage);

	if (isAjaxRequest()) {
		sendJsonResponse(false, $errorMessage);
	} else {
		sendTraditionalResponse(false, $errorMessage, $formData ?? null);
	}
}


function checkEventSubscription($userId, $eventId, $db = null)
{
	// FN CALL : checkEventSubscription($utente_id, $evento_id);

	$stmt = $db->prepare("SELECT `status` FROM Iscrizione_Eventi WHERE idUtente = ? AND idEvento = ?");
	$stmt->execute([$userId, $eventId]);

	if ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
		error_log("User {$userId} already has status {$row['status']} for event {$eventId}");
		return $row['status']; // Iscritto
	} else {
		error_log("User {$userId} not found for event {$eventId}");
		return 'not_found'; // Non iscritto
	}
}
