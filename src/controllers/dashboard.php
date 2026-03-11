<?php

declare(strict_types=1);

require_once __DIR__ . '/../lib/TemplateEngine.php';
require_once __DIR__ . '/../models/EventModel.php';
require_once __DIR__ . '/../models/UserModel.php';
require_once __DIR__ . '/../models/RegistrationModel.php';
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
$eventModel = new EventModel();
$userModel = new UserModel();
$registrationModel = new RegistrationModel();

// Initialize template engine
$template = new TemplateEngine(__DIR__ . '/../views');
$template->setLayout('main');

// Get real data from database
try {
    $stats = [
        'total_events' => $eventModel->getTotalEventsCount(),
        'total_registrations' => $registrationModel->getTotalRegistrationsCount(),
        'total_users' => $userModel->getTotalUsersCount(),
        'checkins_today' => $registrationModel->getTodayCheckinsCount()
    ];

    $upcoming_events = $eventModel->getUpcomingEvents(5);
    $recent_activities = $registrationModel->getRecentActivity(10);

} catch (Exception $e) {
    error_log("Dashboard error: " . $e->getMessage());

    // Fallback data in case of database error
    $stats = [
        'total_events' => 0,
        'total_registrations' => 0,
        'total_users' => 0,
        'checkins_today' => 0
    ];
    $upcoming_events = [];
    $recent_activities = [];
}

// Render the dashboard
$template->display('pages/dashboard', [
    'title' => 'Dashboard',
    'current_page' => 'dashboard',
    'stats' => $stats,
    'upcoming_events' => $upcoming_events,
    'recent_activities' => $recent_activities
]);
