<?php
require_once 'config.php';

/**
 * Nawiązuje połączenie z bazą danych MySQL za pomocą PDO.
 * * @return PDO Obiekt połączenia PDO.
 */
function get_db_connection(): PDO {
    $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];
    
    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        return $pdo;
    } catch (\PDOException $e) {
        // W przypadku błędu połączenia, logujemy błąd i kończymy działanie
        error_log("Błąd połączenia z bazą danych: " . $e->getMessage());
        // Zabezpieczenie przed wyświetlaniem szczegółów bazy danych użytkownikom
        die("Wystąpił błąd serwera. Prosimy spróbować później.");
    }
}