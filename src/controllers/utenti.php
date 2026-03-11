<?php

declare(strict_types=1);

require_once __DIR__ . '/../lib/TemplateEngine.php';
require_once __DIR__ . '/../models/UserModel.php';
// Assicura accesso ad env()
if (!function_exists('env')) {
    require_once __DIR__ . '/../lib/bootstrap.php';
}

// Inietta cookie apiToken dal server (leggibile dal FE)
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
    $current = $_COOKIE['apiToken'] ?? null;
    if ($current !== $token) {
        setcookie('apiToken', $token, $opts);
        $_COOKIE['apiToken'] = $token;
    }
}

// Initialize models
$userModel = new UserModel();

// Initialize template engine
$template = new TemplateEngine(__DIR__ . '/../views');
$template->setLayout('main');

// Get real data from database
try {
    $users = $userModel->getAllUsers();
    $companies = $userModel->getUniqueCompanies();

    // Calculate stats
    $stats = [
        'active_users' => $userModel->getActiveUsersCount(),
        'new_users' => $userModel->getNewUsersCount(30),
        'users_with_registrations' => $userModel->getUsersWithRegistrationsCount(),
        'unactive_users' => $userModel->getInactiveUsersCount()
    ];

    // Transform data for template compatibility
    $users = array_map(function($user) {
        $user['last_access'] = $user['last_registration'] ?? null;
        return $user;
    }, $users);

} catch (Exception $e) {
    error_log("Users page error: " . $e->getMessage());
    $users = [];
    $companies = [];
    $stats = [
        'active_users' => 0,
        'new_users' => 0,
        'users_with_registrations' => 0,
        'unactive_users' => 0
    ];
}

// Determina path corrente per gestire area admin
$requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/admin/utenti';
$isAdmin = in_array($requestPath, ['/admin/utenti'], true);

// Render the utenti page
$template->display('pages/utenti', [
    'title' => 'Gestione Utenti',
    'current_page' => $isAdmin ? 'admin-utenti' : 'utenti',
    'users' => $users,
    'companies' => $companies,
    'stats' => $stats,
    'usersApiBasePath' => $isAdmin ? '/admin/utenti' : '/utenti',
    'usersUpdatePath' => $isAdmin ? '/admin/utenti/update' : '/utenti/update'
]);
