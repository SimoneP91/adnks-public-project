<?php

declare(strict_types=1);

// Se la richiesta è PUT/PATCH per aggiornare un evento, gestiscila qui e rispondi JSON
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if (($method === 'PUT' || $method === 'PATCH') && isset($_GET['eventId'])) {
    header('Content-Type: application/json; charset=utf-8');

    try {
        require_once __DIR__ . '/../classes/Database.php';
    } catch (Throwable $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => 'Errore bootstrap DB']);
        exit;
    }

    $eventId = (int)($_GET['eventId'] ?? 0);
    if ($eventId <= 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'ID evento non valido.']);
        exit;
    }

    $raw = file_get_contents('php://input');
    $ct  = $_SERVER['CONTENT_TYPE'] ?? '';
    $data = null;
    if (stripos($ct, 'application/json') !== false) {
        $data = json_decode($raw, true);
        if (!is_array($data)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'JSON non valido o malformato.']);
            exit;
        }
    } else {
        $data = $_POST;
    }

    $errors = [];
    $nome = isset($data['nome']) ? trim((string)$data['nome']) : '';
    $categoria = isset($data['categoria']) ? trim((string)$data['categoria']) : '';
    $tipo = isset($data['tipo']) ? trim((string)$data['tipo']) : '';
    $dataEvento = isset($data['dataEvento']) ? (string)$data['dataEvento'] : '';

    if ($nome === '' || mb_strlen($nome) > 255) {
        $errors[] = "Nome obbligatorio (max 255).";
    }
    if ($categoria === '' || mb_strlen($categoria) > 100) {
        $errors[] = "Categoria obbligatoria (max 100).";
    }
    if ($tipo === '' || !in_array($tipo, ['presenza','virtuale'], true)) {
        $errors[] = "Tipo non valido (presenza|virtuale).";
    }
    if ($dataEvento === '') {
        $errors[] = "Data e ora obbligatorie.";
    }

    // Normalizza formato data in MySQL DATETIME
    $dataEventoMySQL = null;
    if ($dataEvento !== '') {
        if (strpos($dataEvento, 'T') !== false) {
            $dt = DateTime::createFromFormat('Y-m-d\TH:i', $dataEvento);
            if ($dt instanceof DateTime) {
                $dataEventoMySQL = $dt->format('Y-m-d H:i:s');
            }
        } else {
            $dt = DateTime::createFromFormat('Y-m-d H:i:s', $dataEvento) ?: DateTime::createFromFormat('Y-m-d H:i', $dataEvento);
            if ($dt instanceof DateTime) {
                $dataEventoMySQL = $dt->format('Y-m-d H:i:s');
            }
        }
        if ($dataEventoMySQL === null) {
            $errors[] = "Formato data non valido.";
        }
    }

    if ($errors) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => implode(' ', $errors)]);
        exit;
    }

    try {
        $pdo = getDB();

        // Prova ad aggiornare per ID interno; se non tocca righe, riprova per adnkronosId
        $sqlId = "UPDATE Eventi
                  SET nome = :nome, dataEvento = :dataEvento, categoria = :categoria, tipo = :tipo, updatedAt = CURRENT_TIMESTAMP
                  WHERE ID = :id AND deletedAt IS NULL";
        $stmt = $pdo->prepare($sqlId);
        $stmt->bindValue(':nome', $nome, PDO::PARAM_STR);
        $stmt->bindValue(':dataEvento', $dataEventoMySQL, PDO::PARAM_STR);
        $stmt->bindValue(':categoria', $categoria, PDO::PARAM_STR);
        $stmt->bindValue(':tipo', $tipo, PDO::PARAM_STR);
        $stmt->bindValue(':id', $eventId, PDO::PARAM_INT);
        $stmt->execute();

        if ($stmt->rowCount() === 0) {
            // Fallback: aggiorna per adnkronosId
            $sqlAdn = "UPDATE Eventi
                       SET nome = :nome, dataEvento = :dataEvento, categoria = :categoria, tipo = :tipo, updatedAt = CURRENT_TIMESTAMP
                       WHERE adnkronosId = :id AND deletedAt IS NULL";
            $stmt2 = $pdo->prepare($sqlAdn);
            $stmt2->bindValue(':nome', $nome, PDO::PARAM_STR);
            $stmt2->bindValue(':dataEvento', $dataEventoMySQL, PDO::PARAM_STR);
            $stmt2->bindValue(':categoria', $categoria, PDO::PARAM_STR);
            $stmt2->bindValue(':tipo', $tipo, PDO::PARAM_STR);
            $stmt2->bindValue(':id', $eventId, PDO::PARAM_INT);
            $stmt2->execute();

            if ($stmt2->rowCount() === 0) {
                echo json_encode(['success' => true, 'message' => 'Nessuna modifica applicata.']);
                exit;
            }
        }

        echo json_encode(['success' => true, 'idEvento' => $eventId]);
        exit;
    } catch (Throwable $e) {
        error_log('Errore update evento (controller): ' . $e->getMessage());
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => 'Errore durante l\'aggiornamento dell\'evento.']);
        exit;
    }
}

// Altrimenti (GET HTML) renderizza la pagina eventi
require_once __DIR__ . '/../lib/TemplateEngine.php';
require_once __DIR__ . '/../models/EventModel.php';
// Assicura accesso alla funzione env()
if (!function_exists('env')) {
    require_once __DIR__ . '/../lib/bootstrap.php';
}

// Inietta il token come cookie lato FE (non HttpOnly perché il FE deve leggerlo)
$token = env('API_TOKEN_PLAIN', '');
if ($token !== '') {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['SERVER_PORT'] ?? '') == 443);
    $opts = [
        'expires'  => time() + 365*24*60*60,
        'path'     => '/',
        'secure'   => $isHttps,
        'httponly' => false,
        'samesite' => 'Lax',
    ];
    // Evita reset continuo se già presente con stesso valore
    $current = $_COOKIE['apiToken'] ?? null;
    if ($current !== $token) {
        setcookie('apiToken', $token, $opts);
        $_COOKIE['apiToken'] = $token; // per la request corrente
    }
}

// Initialize models
$eventModel = new EventModel();

// Initialize template engine
$template = new TemplateEngine(__DIR__ . '/../views');
$template->setLayout('main');

// Determina il template in base al path richiesto
$requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/eventi';
$isArchivio = in_array($requestPath, ['/archivio-eventi', '/admin/archivio-eventi'], true);

// Get real data from database
try {
    if ($isArchivio) {
        $events = $eventModel->getAllEvents();
    } else {
        $events = $eventModel->filterEvents(null, null, 'futuro');
    }
} catch (Exception $e) {
    error_log("Events page error: " . $e->getMessage());
    $events = [];
}

// Render the eventi page
$template->display($isArchivio ? 'pages/archivio-eventi' : 'pages/eventi', [
    'title' => $isArchivio ? 'Gestione Eventi' : 'Prossimi Eventi',
    'current_page' => $isArchivio ? 'admin-archivio-eventi' : 'eventi',
    'events' => $events,
    'apiBasePath' => $isArchivio ? '/admin/archivio-eventi' : '/eventi'
]);
