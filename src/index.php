<?php

/**
 * Front Controller - index.php
 * Entry point unico per l'intera API.
 *
 * Aggiunti "hints" nel payload della rotta GET "/" per aiutare il FE.
 */

declare(strict_types=1);
require_once(__DIR__ . '/lib/helpers.php');

// --------- CORS ---------
$allowedOrigins = ["*"]; // in produzione, sostituisci con la whitelist
$origin = $_SERVER["HTTP_ORIGIN"] ?? "*";
if (!in_array($origin, $allowedOrigins, true) && $allowedOrigins !== ["*"]) {
	$origin = $allowedOrigins[0];
}
header("Access-Control-Allow-Origin: " . $origin);
header("Vary: Origin");
header("Access-Control-Allow-Credentials: true");
header(
	"Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With, X-HTTP-Method-Override"
);
header("Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS");

// Set Content-Type based on request path and Accept header
$htmlRoutes = ['/', '/admin', '/dashboard', '/eventi', '/archivio-eventi', '/admin/archivio-eventi', '/iscrizioni', '/utenti','/admin/iscrizioni', '/admin/utenti'];
$requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$accept = $_SERVER['HTTP_ACCEPT'] ?? '';
$wantsJson = stripos($accept, 'application/json') !== false;
if (preg_match('#^/views/assets/.+\.(css|js|png|jpg|jpeg|gif|ico)$#', $requestPath)) {
    // Don't set content-type for static assets - will be handled by the route
} elseif (in_array($requestPath, ['/eventi','/admin', '/archivio-eventi', '/admin/archivio-eventi', '/iscrizioni','/admin/iscrizioni', '/utenti', '/admin/utenti'], true) && $wantsJson) {
	header("Content-Type: application/json; charset=utf-8");
} elseif (in_array($requestPath, $htmlRoutes)) {
	header("Content-Type: text/html; charset=utf-8");
} else {
    header("Content-Type: application/json; charset=utf-8");
}

if ($_SERVER["REQUEST_METHOD"] === "OPTIONS") {
	http_response_code(204);
	exit();
}



function method(): string
{
	$m = $_SERVER["REQUEST_METHOD"] ?? "GET";
	if (
		isset($_SERVER["HTTP_X_HTTP_METHOD_OVERRIDE"]) &&
		in_array(
			$_SERVER["HTTP_X_HTTP_METHOD_OVERRIDE"],
			["PUT", "PATCH", "DELETE"],
			true
		)
	) {
		$m = $_SERVER["HTTP_X_HTTP_METHOD_OVERRIDE"];
	}
	return strtoupper($m);
}

function path(): string
{
	$uri = $_SERVER["REQUEST_URI"] ?? "/";
	$uri = strtok($uri, "?") ?: "/";
	$uri = preg_replace("#//+#", "/", $uri);
	if ($uri !== "/" && substr($uri, -1) === "/") {
		$uri = rtrim($uri, "/");
	}
	return $uri;
}

function registration_export_filters(): array
{
	$search  = isset($_GET['search']) ? (string)$_GET['search'] : null;
	$eventId = isset($_GET['eventId']) ? (int)$_GET['eventId'] : null;
	$checkin = isset($_GET['checkin']) ? (string)$_GET['checkin'] : null;
	$date    = isset($_GET['date']) ? (string)$_GET['date'] : null;
	$userId  = isset($_GET['user']) ? (int)$_GET['user'] : null;
	$status  = isset($_GET['status']) ? (string)$_GET['status'] : null;

	return [$search, $eventId, $checkin, $date, $userId, $status];
}

function registration_export_datetime(?string $value): string
{
	if ($value === null || $value === '') {
		return '';
	}

	try {
		return (new DateTime($value))->format('d/m/Y H:i');
	} catch (Throwable $e) {
		return (string)$value;
	}
}

// Parse JSON body (retrocompatibilità: riversa su $_POST)
$rawBody = file_get_contents("php://input");
if ($rawBody !== "" && $rawBody !== false) {
	$contentType =
		$_SERVER["CONTENT_TYPE"] ?? ($_SERVER["HTTP_CONTENT_TYPE"] ?? "");
	if (stripos($contentType, "application/json") !== false) {
		$json = json_decode($rawBody, true);
		if (json_last_error() !== JSON_ERROR_NONE) {
			send_json(400, [
				"success" => false,
				"error" => "JSON non valido: " . json_last_error_msg(),
			]);
		}
		if (is_array($json)) {
			foreach ($json as $k => $v) {
				$_POST[$k] = $v;
			}
		}
	}
}

// --------- Routing ---------
$routes = [
	[
		"GET",
		'#^/$#',
		function () {
			require __DIR__ . '/controllers/eventi.php';
			//require __DIR__ . '/controllers/dashboard.php';
		},
	],
	[
		"GET",
		'#^/admin$#',
		function () {
			$query = $_SERVER['QUERY_STRING'] ?? '';
			$target = '/admin/archivio-eventi' . ($query !== '' ? ('?' . $query) : '');
			header('Location: ' . $target, true, 301);
			exit;
		},
	],
	[
		"GET",
		'#^/docs$#',
		function () {
			send_json(200, [
				"name" => "ADNKronos Event API",
				"version" => "1.0",
				"time" => date("c"),
				"endpoints" => [
					["POST", "/event-registration"],
					["GET", "/events/{eventId}/checkins"],
					["POST", "/event-checkin-update"],
					["PUT", "/event-checkin-update"],
					["PATCH", "/event-checkin-update"],
					["POST", "/events"],
					["POST", "/mailchimp/webhook"],
					["GET", "/mailchimp/webhook"],
					["GET", "/iscrizioni/confirm"],
				],
				"hints" => [
					[
						"endpoint" => "POST /event-registration",
						"expects" => [
							"headers" => ["Content-Type: application/json"],
							"body" => [
								"evento_id (int, required)",
								"nome (string, required)",
								"cognome (string, required)",
								"email (string, required, valid email)",
								"azienda (string, required)",
								"telefono (string, optional, digits/+/-/() allowed)",
								"ruolo (string, optional)",
								"checkin (string, optional: NA|presenza|virtuale; default NA)",
							],
						],
						"returns" => [
							'200 OK -> {"success":true,"message":"Iscrizione ricevuta...","idIscrizione":987}',
							'400 Bad Request -> {"success":false,"error":"...", "fieldErrors":{"email":"..."}}',
						],
						"curl" =>
						'curl -X POST https://<host>/event-registration -H "Content-Type: application/json" -d \'{"evento_id":123,"nome":"Mario","cognome":"Rossi","email":"mario.rossi@example.com","azienda":"ACME S.p.A.","telefono":"3331234567","ruolo":"Marketing","checkin":"NA"}\'',
					],
					[
						"endpoint" => "GET /events/{eventId}/checkins",
						"expects" => [
							"path" => ["eventId (int, Eventi.ID)"],
						],
						"returns" => [
							'200 OK -> [{"idIscrizione":987,"utente":{"id":456,"nome":"Mario","cognome":"Rossi","email":"..."}, "checkin":"NA","ruolo":"Marketing"}]',
							'404 Not Found -> {"success":false,"error":"Nessuna iscrizione trovata..."}',
						],
						"curl" => "curl https://<host>/events/123/checkins",
					],
					[
						"endpoint" => "GET /iscrizioni/confirm",
						"expects" => [
							"query" => [
								"confirm=ok|ko",
								"hash (string, required, userEventHash)"
							],
						],
						"returns" => [
							'200 OK -> {"success":true,"message":"Iscrizione confermata con successo."}',
							'400 Bad Request -> {"success":false,"error":"Parametro confirm mancante o non valido."}',
							'404 Not Found -> {"success":false,"error":"Iscrizione non trovata per l\'hash indicato."}',
						],
						"curl" => 'curl "https://<host>/iscrizioni/confirm?confirm=ok&hash=<md5>"',
					],
					[
						"endpoint" => "POST|PUT|PATCH /event-checkin-update",
						"expects" => [
							"headers" => ["Content-Type: application/json"],
							"body" => [
								"registrationId (int, required, Iscrizione_Eventi.ID)",
								"userId (int, required, Utenti.ID)",
								"checkin (string, required: presenza|virtuale|NA)",
								"ruolo (string, required)",
							],
						],
						"returns" => [
							'200 OK -> {"success":true,"updated":{"registrationId":987,"userId":456,"checkin":"presenza","ruolo":"Responsabile"}}',
							"400 Bad Request / 404 Not Found / 500 Internal Server Error",
						],
						"curl" =>
						'curl -X POST https://<host>/event-checkin-update -H "Content-Type: application/json" -d \'{"registrationId":987,"userId":456,"checkin":"presenza","ruolo":"Responsabile"}\'',
					],
					[
						"endpoint" => "POST /events",
						"expects" => [
							"headers" => ["Content-Type: application/json"],
							"body" => [
								"nome (string, required)",
								"dataEvento (string, required, ISO-8601: YYYY-MM-DDTHH:mm)",
								"categoria (string, required)",
								'tipo (string, required: "in presenza"|"virtuale")',
							],
						],
						"returns" => [
							'201 Created/200 OK -> {"success":true,"idEvento":123}',
							"400 Bad Request",
						],
						"curl" =>
						'curl -X POST https://<host>/events -H "Content-Type: application/json" -d \'{"nome":"ADNK • Talk 2025","dataEvento":"2025-10-15T18:30","categoria":"convegno","tipo":"in presenza"}\'',
					],
					[
						"endpoint" => "GET|POST /mailchimp/webhook",
						"expects" => [
							"GET" => "usato da Mailchimp per verifica/echo",
							"POST" =>
							"payload webhook Mailchimp (conferme, aggiornamenti).",
						],
						"returns" => [
							'200 OK -> {"success":true} oppure eco di diagnostica',
							"400/500 su payload non valido",
						],
						"note" =>
						"Gli eventi sono loggati in Mailchimp_Webhook_Log con timestamp.",
					],
				],
				"schemas" => [
					"EventRegistrationRequest" => [
						"type" => "object",
						"required" => [
							"evento_id",
							"nome",
							"cognome",
							"email",
							"azienda",
						],
						"properties" => [
							"evento_id" => [
								"type" => "integer",
								"description" => "ID evento (Eventi.ID)",
							],
							"nome" => ["type" => "string", "maxLength" => 100],
							"cognome" => [
								"type" => "string",
								"maxLength" => 100,
							],
							"email" => [
								"type" => "string",
								"format" => "email",
								"maxLength" => 255,
							],
							"azienda" => [
								"type" => "string",
								"maxLength" => 255,
							],
							"telefono" => [
								"type" => "string",
								"maxLength" => 30,
								"pattern" => '^[0-9\\s\\+\\-\\(\\)]+$',
							],
							"ruolo" => [
								"type" => "string",
								"maxLength" => 100,
								"nullable" => true,
							],
							"checkin" => [
								"type" => "string",
								"enum" => ["NA", "presenza", "virtuale"],
								"default" => "NA",
							],
						],
						"example" => [
							"evento_id" => 123,
							"nome" => "Mario",
							"cognome" => "Rossi",
							"email" => "mario.rossi@example.com",
							"azienda" => "ACME S.p.A.",
							"telefono" => "3331234567",
							"ruolo" => "Marketing",
							"checkin" => "NA",
						],
					],

					"EventRegistrationSuccessResponse" => [
						"type" => "object",
						"properties" => [
							"success" => ["type" => "boolean", "const" => true],
							"message" => ["type" => "string"],
							"idIscrizione" => ["type" => "integer"],
						],
						"example" => [
							"success" => true,
							"message" =>
							"Iscrizione ricevuta. Controlla l’email per confermare.",
							"idIscrizione" => 987,
						],
					],

					"ValidationErrorResponse" => [
						"type" => "object",
						"properties" => [
							"success" => [
								"type" => "boolean",
								"const" => false,
							],
							"error" => ["type" => "string"],
							"fieldErrors" => [
								"type" => "object",
								"additionalProperties" => ["type" => "string"],
							],
						],
						"example" => [
							"success" => false,
							"error" => "Validazione fallita",
							"fieldErrors" => [
								"email" =>
								"Inserisci un indirizzo email valido.",
							],
						],
					],

					"CheckinsListResponse" => [
						"type" => "array",
						"items" => ['$ref' => "#Schema:CheckinRecord"],
						"example" => [
							[
								"idIscrizione" => 987,
								"checkin" => "NA",
								"ruolo" => "Marketing",
								"utente" => [
									"id" => 456,
									"nome" => "Mario",
									"cognome" => "Rossi",
									"email" => "mario.rossi@example.com",
								],
							],
						],
					],

					"CheckinRecord" => [
						"type" => "object",
						"properties" => [
							"idIscrizione" => ["type" => "integer"],
							"checkin" => [
								"type" => "string",
								"enum" => ["NA", "presenza", "virtuale"],
							],
							"ruolo" => ["type" => "string", "nullable" => true],
							"utente" => ['$ref' => "#Schema:UserSummary"],
						],
					],

					"UserSummary" => [
						"type" => "object",
						"properties" => [
							"id" => ["type" => "integer"],
							"nome" => ["type" => "string"],
							"cognome" => ["type" => "string"],
							"email" => [
								"type" => "string",
								"format" => "email",
							],
						],
					],

					"CheckinUpdateRequest" => [
						"type" => "object",
						"required" => ["userId", "checkin", "ruolo"],
						"properties" => [
							// Preferito
							"registrationId" => [
								"type" => "integer",
								"description" => "Iscrizione_Eventi.ID",
							],
							// Legacy (accettato ma deprecato in favore di registrationId)
							"eventId" => [
								"type" => "integer",
								"deprecated" => true,
								"description" =>
								"Legacy alias di registrationId",
							],
							"userId" => [
								"type" => "integer",
								"description" => "Utenti.ID",
							],
							"checkin" => [
								"type" => "string",
								"enum" => ["presenza", "virtuale", "NA"],
							],
							"ruolo" => ["type" => "string", "maxLength" => 100],
						],
						"example" => [
							"registrationId" => 987,
							"userId" => 456,
							"checkin" => "presenza",
							"ruolo" => "Responsabile",
						],
					],

					"CheckinUpdateSuccessResponse" => [
						"type" => "object",
						"properties" => [
							"success" => ["type" => "boolean", "const" => true],
							"updated" => [
								"type" => "object",
								"properties" => [
									"registrationId" => ["type" => "integer"],
									"userId" => ["type" => "integer"],
									"checkin" => [
										"type" => "string",
										"enum" => [
											"presenza",
											"virtuale",
											"NA",
										],
									],
									"ruolo" => ["type" => "string"],
								],
							],
						],
						"example" => [
							"success" => true,
							"updated" => [
								"registrationId" => 987,
								"userId" => 456,
								"checkin" => "presenza",
								"ruolo" => "Responsabile",
							],
						],
					],

					"CreateEventRequest" => [
						"type" => "object",
						"required" => [
							"nome",
							"dataEvento",
							"categoria",
							"tipo",
						],
						"properties" => [
							"nome" => ["type" => "string", "maxLength" => 255],
							"dataEvento" => [
								"type" => "string",
								"format" => "date-time",
								"pattern" =>
								'^\\d{4}-\\d{2}-\\d{2}T\\d{2}:\\d{2}$',
							],
							"categoria" => [
								"type" => "string",
								"maxLength" => 100,
							],
							"tipo" => [
								"type" => "string",
								"enum" => ["in presenza", "virtuale"],
							],
						],
						"example" => [
							"nome" => "ADNK • Talk 2025",
							"dataEvento" => "2025-10-15T18:30",
							"categoria" => "convegno",
							"tipo" => "in presenza",
						],
					],

					"CreateEventResponse" => [
						"type" => "object",
						"properties" => [
							"success" => ["type" => "boolean"],
							"idEvento" => ["type" => "integer"],
						],
						"example" => ["success" => true, "idEvento" => 123],
					],

					"MailchimpWebhookEvent" => [
						"type" => "object",
						"description" =>
						"Payload generico webhook Mailchimp (subscribe/update/unsubscribe...)",
						"properties" => [
							"type" => ["type" => "string"],
							"email" => [
								"type" => "string",
								"format" => "email",
							],
							"mailchimp_id" => ["type" => "string"],
							"data" => [
								"type" => "object",
								"description" => "contenuto evento grezzo",
							],
						],
						"example" => [
							"type" => "subscribe",
							"email" => "mario.rossi@example.com",
							"mailchimp_id" => "a1b2c3d4",
							"data" => ["status" => "subscribed"],
						],
					],

					"StandardErrorResponse" => [
						"type" => "object",
						"properties" => [
							"success" => [
								"type" => "boolean",
								"const" => false,
							],
							"error" => ["type" => "string"],
						],
						"example" => [
							"success" => false,
							"error" => "Endpoint non trovato",
						],
					],
				],
			]);
		},
	],
	[
		"POST",
		'#^/event-registration$#',
		function () {
			require __DIR__ . "/event_registration.php";
		},
	],
	[
		"GET",
		'#^/events/(\d+)/checkins$#',
		function ($matches) {
			$_GET["eventId"] = $matches[0][0];
			require __DIR__ . "/event_list_checkin.php";
		},
	],
	[
		"GET",
		'#^/iscrizioni/confirm$#',
		function () {
			require __DIR__ . '/event_registration_confirm.php';
		},
	],
	[
		"POST",
		'#^/event-checkin-update$#',
		function () {
			require __DIR__ . "/event_checkin_update.php";
		},
	],
	[
		"PUT",
		'#^/event-checkin-update$#',
		function () {
			require __DIR__ . "/event_checkin_update.php";
		},
	],
	[
		"PATCH",
		'#^/event-checkin-update$#',
		function () {
			require __DIR__ . "/event_checkin_update.php";
		},
	],
	[
		"POST",
		'#^/events$#',
		function () {
			require __DIR__ . "/salva_evento.php";
		},
	],
	[
		"PUT",
		'#^/events/(\\d+)$#',
		function ($matches) {
			// ID evento passato nel path (prima capture)
			$_GET['eventId'] = (int)($matches[0] ?? 0);
			require __DIR__ . "/controllers/eventi.php";
		},
	],
	[
		"PATCH",
		'#^/events/(\\d+)$#',
		function ($matches) {
			$_GET['eventId'] = (int)($matches[0] ?? 0);
			require __DIR__ . "/controllers/eventi.php";
		},
	],
	[
		"GET",
		'#^/mailchimp/webhook$#',
		function () {
			require __DIR__ . "/mailchimp_webhook.php";
		},
	],
	[
		"POST",
		'#^/mailchimp/webhook$#',
		function () {
			require __DIR__ . "/mailchimp_webhook.php";
		},
	],
	['GET',   '#^/mailchimp/tools$#', function () {
		require __DIR__ . '/mailchimp_tools.php';
	}],

	// Dashboard frontend routes
	['GET', '#^/dashboard$#', function () {
		require __DIR__ . '/controllers/dashboard.php';
	}],
	['GET', '#^/eventi$#', function () {
		$accept = $_SERVER['HTTP_ACCEPT'] ?? '';
		$wantsJson = stripos($accept, 'application/json') !== false;
		if ($wantsJson) {
			require_once __DIR__ . '/models/EventModel.php';
			$eventModel = new EventModel();
			$search = isset($_GET['search']) ? (string)$_GET['search'] : null;
			$type   = isset($_GET['type']) ? (string)$_GET['type'] : null;
			$sort   = isset($_GET['sort']) ? (string)$_GET['sort'] : null;
			$direction = isset($_GET['direction']) ? (string)$_GET['direction'] : null;
			$page   = max(1, (int)($_GET['page'] ?? 1));
			$per    = 10;
			$payload = $eventModel->filterEventsPaginated($search, $type, 'futuro', $page, $per, $sort, $direction);
			header('Content-Type: application/json; charset=utf-8');
			send_json(200, $payload);
		} else {
			require __DIR__ . '/controllers/eventi.php';
		}
	}],
	['GET', '#^/archivio-eventi$#', function () {
		$query = $_SERVER['QUERY_STRING'] ?? '';
		$target = '/admin/archivio-eventi' . ($query !== '' ? ('?' . $query) : '');
		header('Location: ' . $target, true, 301);
		exit;
	}],
	['GET', '#^/admin/archivio-eventi$#', function () {
		$accept = $_SERVER['HTTP_ACCEPT'] ?? '';
		$wantsJson = stripos($accept, 'application/json') !== false;
		if ($wantsJson) {
			require_once __DIR__ . '/models/EventModel.php';
			$eventModel = new EventModel();
			$search = isset($_GET['search']) ? (string)$_GET['search'] : null;
			$type   = isset($_GET['type']) ? (string)$_GET['type'] : null;
			$status = isset($_GET['status']) ? (string)$_GET['status'] : null;
			$sort   = isset($_GET['sort']) ? (string)$_GET['sort'] : null;
			$direction = isset($_GET['direction']) ? (string)$_GET['direction'] : null;
				$page   = max(1, (int)($_GET['page'] ?? 1));
				$per    = 10;
				$payload = $eventModel->filterEventsPaginated($search, $type, $status, $page, $per, $sort, $direction);
				header('Content-Type: application/json; charset=utf-8');
				send_json(200, $payload);
		} else {
			require __DIR__ . '/controllers/eventi.php';
		}
	}],
	['GET', '#^/utenti$#', function () {
		$query = $_SERVER['QUERY_STRING'] ?? '';
		$target = '/admin/utenti' . ($query !== '' ? ('?' . $query) : '');
		header('Location: ' . $target, true, 301);
		exit;
	}],
	['GET', '#^/admin/utenti$#', function () {
		$accept = $_SERVER['HTTP_ACCEPT'] ?? '';
		$wantsJson = stripos($accept, 'application/json') !== false;
		if ($wantsJson) {
			require_once __DIR__ . '/models/UserModel.php';
			$userModel = new UserModel();
			$search  = isset($_GET['search'])  ? (string)$_GET['search']  : null;
			$company = isset($_GET['company']) ? (string)$_GET['company'] : null;
			$status  = isset($_GET['status'])  ? (string)$_GET['status']  : null;
			$sort    = isset($_GET['sort'])    ? (string)$_GET['sort']    : null;
			$direction = isset($_GET['direction']) ? (string)$_GET['direction'] : null;
				$page   = max(1, (int)($_GET['page'] ?? 1));
				$per    = 10;
				$payload = $userModel->filterUsersPaginated($search, $company, $status, $page, $per, $sort, $direction);
			header('Content-Type: application/json; charset=utf-8');
			send_json(200, $payload);
		} else {
			require __DIR__ . '/controllers/utenti.php';
		}
	}],
	['GET', '#^/iscrizioni/export/csv$#', function () {
		require_once __DIR__ . '/models/RegistrationModel.php';
		[$search, $eventId, $checkin, $date, $userId, $status] = registration_export_filters();
		$regModel = new RegistrationModel();
		$items = $regModel->filterRegistrations($search, $eventId, $checkin, $date, $userId, $status);

		if (ob_get_length()) {
			ob_end_clean();
		}

		header('Content-Type: text/csv; charset=utf-8');
		header('Content-Disposition: attachment; filename="iscrizioni-' . date('Ymd-His') . '.csv"');

		$handle = fopen('php://output', 'wb');
		if ($handle === false) {
			send_json(500, ['success' => false, 'error' => 'Impossibile generare il file CSV']);
		}
		fprintf($handle, "\xEF\xBB\xBF");
		$headers = ['ID', 'Nome', 'Cognome', 'Email', 'Telefono', 'Azienda', 'Evento', 'Data evento', 'Ref', 'Ruolo', 'Status', 'Check-in', 'Data iscrizione'];
		fputcsv($handle, $headers, ';');

		foreach ($items as $item) {
			$utente = $item['utente'] ?? [];
			$evento = $item['evento'] ?? [];
			$row = [
				$item['id'] ?? '',
				$utente['nome'] ?? '',
				$utente['cognome'] ?? '',
				$utente['email'] ?? '',
				$utente['telefono'] ?? '',
				$utente['azienda'] ?? '',
				$evento['nome'] ?? '',
				registration_export_datetime($evento['dataEvento'] ?? null),
				$item['ref'] ?? '',
				$item['ruolo'] ?? '',
				$item['status'] ?? '',
				$item['checkin'] ?? '',
				registration_export_datetime($item['created_at'] ?? null),
			];
			fputcsv($handle, $row, ';');
		}

		fclose($handle);
		exit();
	}],
	['GET', '#^/iscrizioni/export/excel$#', function () {
		require_once __DIR__ . '/models/RegistrationModel.php';
		require_once __DIR__ . '/lib/PhpSpreadsheet/autoload.php';

		try {
			[$search, $eventId, $checkin, $date, $userId, $status] = registration_export_filters();
			$regModel = new RegistrationModel();
			$items = $regModel->filterRegistrations($search, $eventId, $checkin, $date, $userId, $status);

			$spreadsheet = new PhpOffice\PhpSpreadsheet\Spreadsheet();
			$sheet = $spreadsheet->getActiveSheet();
			$sheet->setTitle('Iscrizioni');

			$headers = ['ID', 'Nome', 'Cognome', 'Email', 'Telefono', 'Azienda', 'Evento', 'Data evento', 'Ref', 'Ruolo', 'Status', 'Check-in', 'Data iscrizione'];
			$sheet->fromArray($headers, null, 'A1');

			$rowIndex = 2;
			foreach ($items as $item) {
				$utente = $item['utente'] ?? [];
				$evento = $item['evento'] ?? [];
				$sheet->fromArray([
					$item['id'] ?? '',
					$utente['nome'] ?? '',
					$utente['cognome'] ?? '',
					$utente['email'] ?? '',
					$utente['telefono'] ?? '',
					$utente['azienda'] ?? '',
					$evento['nome'] ?? '',
					registration_export_datetime($evento['dataEvento'] ?? null),
					$item['ref'] ?? '',
					$item['ruolo'] ?? '',
					$item['status'] ?? '',
					$item['checkin'] ?? '',
					registration_export_datetime($item['created_at'] ?? null),
				], null, 'A' . $rowIndex);
				$rowIndex++;
			}

			$highestColumn = $sheet->getHighestColumn();
			$highestColumnIndex = PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($highestColumn);
			for ($colIndex = 1; $colIndex <= $highestColumnIndex; $colIndex++) {
				$sheet->getColumnDimensionByColumn($colIndex)->setAutoSize(true);
			}

			$filename = 'iscrizioni-' . date('Ymd-His') . '.xlsx';
			while (ob_get_level() > 0) {
				ob_end_clean();
			}
			if (function_exists('set_time_limit')) {
				@set_time_limit(0);
			}
			if (function_exists('ini_set')) {
				@ini_set('zlib.output_compression', '0');
			}
			if (function_exists('header_remove')) {
				@header_remove('Content-Type');
				@header_remove('Content-Length');
				@header_remove('Content-Encoding');
			}

			http_response_code(200);
			header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
			header('Content-Disposition: attachment; filename="' . $filename . '"');
			header('Cache-Control: max-age=0');
			header('Pragma: public');
			header('Content-Transfer-Encoding: binary');

			$writer = new PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
			$writer->setPreCalculateFormulas(false);
			$writer->save('php://output');
			$spreadsheet->disconnectWorksheets();
			exit();
		} catch (Throwable $e) {
			error_log(sprintf('iscrizioni/export/excel fatal: %s at %s:%d', $e->getMessage(), $e->getFile(), $e->getLine()));
			while (ob_get_level() > 0) {
				ob_end_clean();
			}
			if (!headers_sent()) {
				header('Content-Type: application/json; charset=utf-8');
				http_response_code(500);
				echo json_encode(['success' => false, 'error' => 'Impossibile generare il file Excel'], JSON_UNESCAPED_UNICODE);
			} else {
				echo json_encode(['success' => false, 'error' => 'Impossibile generare il file Excel'], JSON_UNESCAPED_UNICODE);
			}
			exit();
		}
	}],
	['GET', '#^/iscrizioni$#', function () {
		$accept = $_SERVER['HTTP_ACCEPT'] ?? '';
		$wantsJson = stripos($accept, 'application/json') !== false;
		if ($wantsJson) {
			require_once __DIR__ . '/models/RegistrationModel.php';
			$regModel = new RegistrationModel();
			$search     = isset($_GET['search'])     ? (string)$_GET['search']     : null;
			$eventId    = isset($_GET['eventId'])    ? (int)$_GET['eventId']       : null;
			$checkin    = isset($_GET['checkin'])    ? (string)$_GET['checkin']    : null;
			$date       = isset($_GET['date'])       ? (string)$_GET['date']       : null;
			$userId     = isset($_GET['user'])       ? (int)$_GET['user']          : null;
			$status     = isset($_GET['status'])     ? (string)$_GET['status']     : null;
			$sort       = isset($_GET['sort'])       ? (string)$_GET['sort']       : null;
			$direction  = isset($_GET['direction'])  ? (string)$_GET['direction']  : null;
				$page       = max(1, (int)($_GET['page'] ?? 1));
				$per        = 10;
				$payload    = $regModel->filterRegistrationsPaginated($search, $eventId, $checkin, $date, $userId, $status, $page, $per, $sort, $direction);
				send_json(200, $payload);
		} else {
			require __DIR__ . '/controllers/iscrizioni.php';
		}
	}],
	['GET', '#^/admin/iscrizioni$#', function () {
		$accept = $_SERVER['HTTP_ACCEPT'] ?? '';
		$wantsJson = stripos($accept, 'application/json') !== false;
		if ($wantsJson) {
			require_once __DIR__ . '/models/RegistrationModel.php';
			$regModel = new RegistrationModel();
			$search     = isset($_GET['search'])     ? (string)$_GET['search']     : null;
			$eventId    = isset($_GET['eventId'])    ? (int)$_GET['eventId']       : null;
			$checkin    = isset($_GET['checkin'])    ? (string)$_GET['checkin']    : null;
			$date       = isset($_GET['date'])       ? (string)$_GET['date']       : null;
			$userId     = isset($_GET['user'])       ? (int)$_GET['user']          : null;
			$status     = isset($_GET['status'])     ? (string)$_GET['status']     : null;
			$sort       = isset($_GET['sort'])       ? (string)$_GET['sort']       : null;
			$direction  = isset($_GET['direction'])  ? (string)$_GET['direction']  : null;
				$page       = max(1, (int)($_GET['page'] ?? 1));
				$per        = 10;
				$payload    = $regModel->filterRegistrationsPaginated($search, $eventId, $checkin, $date, $userId, $status, $page, $per, $sort, $direction);
				send_json(200, $payload);
		} else {
			require __DIR__ . '/controllers/iscrizioni.php';
		}
	}],
	// Update check-in for a registration (JSON)
	['POST', '#^/iscrizioni/checkin$#', function () {
		// Delegate to iscrizioni controller which handles JSON for this path
		require __DIR__ . '/controllers/iscrizioni.php';
	}],
	// Update user details (JSON)
	['POST', '#^/utenti/update$#', function () {
		require_once __DIR__ . '/models/UserModel.php';
		$body = $_POST;
		$userId  = isset($body['userId']) ? (int)$body['userId'] : 0;
		$nome    = isset($body['nome']) ? (string)$body['nome'] : '';
		$cognome = isset($body['cognome']) ? (string)$body['cognome'] : '';
		$email   = isset($body['email']) ? (string)$body['email'] : '';
		$telefono= isset($body['telefono']) ? (string)$body['telefono'] : '';
		$azienda = isset($body['azienda']) ? (string)$body['azienda'] : '';
		$ruolo   = isset($body['ruolo']) ? (string)$body['ruolo'] : '';
		$note    = isset($body['note']) ? (string)$body['note'] : '';

		if ($userId <= 0 || $nome === '' || $cognome === '' || $email === '' || $azienda === '') {
			send_json(400, [ 'success' => false, 'error' => 'Dati obbligatori mancanti' ]);
		}

		$telefono = trim($telefono);
		if ($telefono !== '') {
			if (strlen($telefono) > 30 || !preg_match('/^[0-9\s\+\-\(\)]+$/', $telefono)) {
				send_json(400, [ 'success' => false, 'error' => 'Il telefono può contenere solo numeri, spazi, +, -, ( ).' ]);
			}
		}

		try {
			$userModel = new UserModel();
			$ok = $userModel->updateUser($userId, [
				'nome' => $nome,
				'cognome' => $cognome,
				'email' => $email,
				'telefono' => $telefono,
				'ruolo' => $ruolo,
				'azienda' => $azienda,
				'note' => $note,
			]);
			if ($ok) {
				send_json(200, [ 'success' => true ]);
			}
			send_json(500, [ 'success' => false, 'error' => 'Aggiornamento non applicato' ]);
		} catch (InvalidArgumentException $e) {
			send_json(400, [ 'success' => false, 'error' => $e->getMessage() ]);
		} catch (Throwable $e) {
			error_log('utenti/update error: ' . $e->getMessage());
			send_json(500, [ 'success' => false, 'error' => 'Errore interno' ]);
		}
	}],
	['POST', '#^/admin/utenti/update$#', function () {
		require_once __DIR__ . '/models/UserModel.php';
		$body = $_POST;
		$userId  = isset($body['userId']) ? (int)$body['userId'] : 0;
		$nome    = isset($body['nome']) ? (string)$body['nome'] : '';
		$cognome = isset($body['cognome']) ? (string)$body['cognome'] : '';
		$email   = isset($body['email']) ? (string)$body['email'] : '';
		$telefono= isset($body['telefono']) ? (string)$body['telefono'] : '';
		$azienda = isset($body['azienda']) ? (string)$body['azienda'] : '';
		$ruolo   = isset($body['ruolo']) ? (string)$body['ruolo'] : '';
		$note    = isset($body['note']) ? (string)$body['note'] : '';

		if ($userId <= 0 || $nome === '' || $cognome === '' || $email === '' || $azienda === '') {
			send_json(400, [ 'success' => false, 'error' => 'Dati obbligatori mancanti' ]);
		}

		$telefono = trim($telefono);
		if ($telefono !== '') {
			if (strlen($telefono) > 30 || !preg_match('/^[0-9\s\+\-\(\)]+$/', $telefono)) {
				send_json(400, [ 'success' => false, 'error' => 'Il telefono può contenere solo numeri, spazi, +, -, ( ).' ]);
			}
		}

		try {
			$userModel = new UserModel();
			$ok = $userModel->updateUser($userId, [
				'nome' => $nome,
				'cognome' => $cognome,
				'email' => $email,
				'telefono' => $telefono,
				'ruolo' => $ruolo,
				'azienda' => $azienda,
				'note' => $note,
			]);
			if ($ok) {
				send_json(200, ['success' => true]);
			}
			send_json(500, ['success' => false, 'error' => 'Aggiornamento non applicato']);
		} catch (InvalidArgumentException $e) {
			send_json(400, ['success' => false, 'error' => $e->getMessage()]);
		} catch (Throwable $e) {
			error_log('user update error: ' . $e->getMessage());
			send_json(500, ['success' => false, 'error' => 'Errore interno']);
		}
	}],

	// Static assets route
	['GET', '#^/views/assets/(.+\.(css|js|png|jpg|jpeg|gif|ico))$#', function ($matches) {
		$fileName = $matches[0]; // First captured group
		$file = __DIR__ . '/views/assets/' . $fileName;

		if (file_exists($file)) {
			$extension = pathinfo($file, PATHINFO_EXTENSION);
			$mimeTypes = [
				'css' => 'text/css',
				'js' => 'application/javascript',
				'png' => 'image/png',
				'jpg' => 'image/jpeg',
				'jpeg' => 'image/jpeg',
				'gif' => 'image/gif',
				'ico' => 'image/x-icon'
			];

			header('Content-Type: ' . ($mimeTypes[$extension] ?? 'application/octet-stream'));
			header('Cache-Control: public, max-age=86400');
			readfile($file);
			exit();
		}
		http_response_code(404);
		echo "File not found: " . $file;
		exit();
	}],

];

$reqMethod = method();
$reqPath = path();

require_once __DIR__ . '/lib/auth.php';

try {
	// Definisci quali percorsi NON richiedono Bearer
	/**
	 * Si protegge automaticamente:
	 *	POST /event-registration
	 *  GET /events/{id}/checkins
	 *	POST|PUT|PATCH /event-checkin-update
	 *	POST /events (creazione evento)
	 * e si lascia pubblico GET|POST /mailchimp/webhook e GET /. --> verificare se è cosa..
	 */

	$public = false
	    || $reqMethod === 'OPTIONS'           // preflight
	    || ($reqMethod === 'GET' && $reqPath === '/') // landing/health
	    || ($reqMethod === 'GET' && $reqPath === '/dashboard') // dashboard frontend
	    || ($reqMethod === 'GET' && in_array($reqPath, ['/eventi', '/admin', '/archivio-eventi', '/admin/archivio-eventi'], true) && !(stripos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false))
	    || ($reqMethod === 'GET' && in_array($reqPath, ['/iscrizioni', '/admin/iscrizioni'], true) && !(stripos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false)) // iscrizioni HTML
	    || ($reqMethod === 'GET' && in_array($reqPath, ['/utenti', '/admin/utenti'], true) && !(stripos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false)) // utenti HTML
	    || ($reqMethod === 'GET' && $reqPath === '/docs') // API docs
	    || preg_match('#^/views/assets/.+\.(css|js|png|jpg|jpeg|gif|ico)$#', $reqPath) // static assets
	    || preg_match('#^/mailchimp/webhook$#', $reqPath) // webhook Mailchimp (niente Authorization)
	;

	// In tutti gli altri casi, richiedi il Bearer
	if (!$public) {
		requireBearerSingleToken();
	}

	foreach ($routes as [$m, $regex, $handler]) {
		if ($reqMethod === $m && preg_match($regex, $reqPath, $matches)) {
			array_shift($matches);
			$handler($matches);
			// Don't send default JSON response for assets and frontend routes
			if (!preg_match('#^/views/assets/.+#', $reqPath) &&
			    !in_array($reqPath, ['/', '/admin', '/dashboard', '/eventi', '/archivio-eventi', '/admin/archivio-eventi', '/iscrizioni', '/utenti', '/admin/utenti'], true)) {
				send_json(200, ["success" => true]);
			}
			exit(); // Always exit after handling a route
		}
	}

	// Fallback legacy
	if (preg_match('#^/([a-zA-Z0-9_\-]+)\.php$#', $reqPath, $m)) {
		$file = __DIR__ . "/" . $m[1] . ".php";
		if (is_file($file)) {
			require $file;
			exit();
		}
	}

	send_json(404, [
		"success" => false,
		"error" => "Endpoint non trovato",
		"method" => $reqMethod,
		"path" => $reqPath,
	]);
} catch (Throwable $e) {
	error_log(sprintf('Unhandled exception: %s in %s:%d', $e->getMessage(), $e->getFile(), $e->getLine()));
	$acceptHeader = $_SERVER['HTTP_ACCEPT'] ?? '';
	if (!headers_sent()) {
		if (stripos($acceptHeader, 'application/json') !== false) {
			header('Content-Type: application/json; charset=utf-8');
		} else {
			header('Content-Type: text/html; charset=utf-8');
		}
	}
	http_response_code(500);
	if (stripos($acceptHeader, 'application/json') !== false) {
		echo json_encode(['success' => false, 'error' => 'Errore interno del server.'], JSON_UNESCAPED_UNICODE);
	} else {
		echo 'Errore interno del server.';
	}
	exit;
}
