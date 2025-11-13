<?php
require_once 'db.php';

/**
 * Waliduje i filtruje dane wejściowe.
 * Zabezpiecza przed XSS.
 * * @param string $data Dane do przetworzenia.
 * @return string Przetworzone dane.
 */
function sanitize_input(string $data): string {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

/**
 * Waliduje adres e-mail.
 * * @param string $email Adres e-mail.
 * @return bool
 */
function validate_email(string $email): bool {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

/**
 * Haszuje hasło za pomocą bcrypt.
 * * @param string $password Hasło do zahaszowania.
 * @return string Zahaszowane hasło.
 */
function hash_password(string $password): string {
    return password_hash($password, PASSWORD_DEFAULT);
}

/**
 * Sprawdza hasło.
 * * @param string $password Hasło podane przez użytkownika.
 * @param string $hash Hasz z bazy danych.
 * @return bool
 */
function verify_password(string $password, string $hash): bool {
    return password_verify($password, $hash);
}

/**
 * Przekierowuje użytkownika.
 * * @param string $path Ścieżka do przekierowania.
 */
function redirect(string $path): void {
    header("Location: " . BASE_URL . $path);
    exit();
}

/**
 * Placeholder funkcji wysyłającej email.
 * * @param string $to Adresat.
 * @param string $subject Temat.
 * @param string $body Treść wiadomości.
 */
function send_email_placeholder(string $to, string $subject, string $body): void {
    // W prawdziwej aplikacji użyłbyś biblioteki takiej jak PHPMailer
    error_log("EMAIL PLACEHOLDER: To: $to, Subject: $subject, Body: $body");
    // Wypisanie na ekranie (tylko do celów testowych, w produkcji usunąć)
    // echo "<script>console.log('EMAIL SENT: To: $to, Subject: $subject');</script>";
}

/**
 * Funkcja do logowania zmian statusu zamówienia.
 *
 * @param int $order_id ID zamówienia.
 * @param string $old_status Stary status.
 * @param string $new_status Nowy status.
 * @param int $user_id ID użytkownika dokonującego zmiany.
 */
function log_status_change(int $order_id, string $old_status, string $new_status, ?int $user_id = null): void {
    if ($old_status === $new_status) {
        return; // Nie logujemy, jeśli status się nie zmienił
    }
    
    try {
        $pdo = get_db_connection();
        $stmt = $pdo->prepare("INSERT INTO status_history (order_id, old_status, new_status, changed_by) VALUES (?, ?, ?, ?)");
        $stmt->execute([$order_id, $old_status, $new_status, $user_id]);
    } catch (\PDOException $e) {
        error_log("Błąd logowania statusu: " . $e->getMessage());
    }
}

/**
 * Tworzy unikalny folder dla zamówienia.
 *
 * @param int $order_id ID zamówienia.
 * @return string Ścieżka do folderu lub pusty string w przypadku błędu.
 */
function create_order_folder(int $order_id): string {
    $folder_name = 'order_' . $order_id . '_' . time();
    $full_path = UPLOADS_DIR . $folder_name;

    if (!is_dir($full_path) && !mkdir($full_path, 0777, true)) {
        error_log("Błąd: Nie można utworzyć folderu: " . $full_path);
        return '';
    }
    
    // Dodajemy też podfoldery na pliki źródłowe i wynikowe
    mkdir($full_path . DIRECTORY_SEPARATOR . 'source', 0777, true);
    mkdir($full_path . DIRECTORY_SEPARATOR . 'result', 0777, true);
    
    return $folder_name;
}