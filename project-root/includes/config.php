<?php
// Konfiguracja błędów (tylko na etapie developmentu)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Stałe bazy danych
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', ''); // Zmień na bezpieczne hasło
define('DB_NAME', 'shortzapp-dev');

// Konfiguracja ścieżek
define('BASE_URL', 'http://localhost:8080/shortz.app-dev/project-root/');
define('ROOT_PATH', dirname(__DIR__) . DIRECTORY_SEPARATOR);
define('UPLOADS_DIR', ROOT_PATH . 'uploads' . DIRECTORY_SEPARATOR);

// Konfiguracja Email (Placeholder)
define('MAIL_FROM_EMAIL', 'no-reply@videomaster.pl');
define('MAIL_FROM_NAME', 'VideoMaster System');

// Konfiguracja Sesji
session_set_cookie_params([
    'lifetime' => 3600, // 1 godzina
    'path' => '/',
    'domain' => $_SERVER['HTTP_HOST'],
    'secure' => false, // Zmień na true, jeśli używasz HTTPS
    'httponly' => true,
    'samesite' => 'Lax'
]);

// Lista dostępnych statusów zamówienia
define('ORDER_STATUSES', [
    'pending' => 'Oczekujące na płatność',
    'paid' => 'Opłacone, oczekuje na przydzielenie',
    'in_progress' => 'W trakcie realizacji',
    'review' => 'Do weryfikacji przez klienta',
    'done' => 'Zakończone',
    'cancelled' => 'Anulowane'
]);

// Lista ról użytkowników
define('USER_ROLES', [
    'client',
    'admin',
    'editor'
]);

// Start sesji
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}