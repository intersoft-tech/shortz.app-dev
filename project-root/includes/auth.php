<?php
require_once 'functions.php';

/**
 * Loguje użytkownika do sesji.
 *
 * @param array $user Dane użytkownika (id, name, email, role).
 */
function login_user(array $user): void {
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['user_name'] = $user['name'];
    $_SESSION['user_email'] = $user['email'];
    $_SESSION['user_role'] = $user['role'];
    $_SESSION['logged_in'] = true;
}

/**
 * Wylogowuje użytkownika.
 */
function logout_user(): void {
    session_unset();
    session_destroy();
    // Odświeżenie sesji dla nowego, anonimowego użytku
    if (session_status() == PHP_SESSION_NONE) {
        session_start();
    }
}

/**
 * Sprawdza, czy użytkownik jest zalogowany.
 *
 * @return bool
 */
function is_logged_in(): bool {
    return isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;
}

/**
 * Pobiera rolę zalogowanego użytkownika.
 *
 * @return string|null
 */
function get_user_role(): ?string {
    return $_SESSION['user_role'] ?? null;
}

/**
 * Zabezpiecza dostęp do strony tylko dla określonych ról.
 * Wywołuje redirect do login.php, jeśli rola nie jest uprawniona.
 *
 * @param array $allowed_roles Tablica dozwolonych ról (np. ['admin', 'editor']).
 */
function require_role(array $allowed_roles): void {
    if (!is_logged_in()) {
        $_SESSION['redirect_to'] = $_SERVER['REQUEST_URI'];
        redirect('login.php');
    }
    
    $user_role = get_user_role();
    
    if (!in_array($user_role, $allowed_roles)) {
        // Logowanie próby nieautoryzowanego dostępu
        error_log("Nieautoryzowany dostęp: Użytkownik " . $_SESSION['user_email'] . " (" . $user_role . ") próbował uzyskać dostęp do " . $_SERVER['REQUEST_URI']);
        
        // Przekierowanie w zależności od roli
        switch ($user_role) {
            case 'client':
                redirect('client/order_history.php');
                break;
            case 'editor':
                redirect('editor/assigned_orders.php');
                break;
            case 'admin':
                redirect('admin/dashboard.php');
                break;
            default:
                // Wylogowanie w przypadku nieznanej roli
                logout_user();
                redirect('login.php');
                break;
        }
    }
}