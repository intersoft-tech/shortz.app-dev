<?php
require_once 'includes/auth.php';
require_once 'includes/db.php';

$page_title = 'Rejestracja';
$error = '';
$name = $email = '';

if (is_logged_in()) {
    redirect('client/order_history.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = sanitize_input($_POST['name'] ?? '');
    $email = sanitize_input($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $password_confirm = $_POST['password_confirm'] ?? '';

    if (empty($name) || empty($email) || empty($password) || empty($password_confirm)) {
        $error = 'Wypełnij wszystkie pola.';
    } elseif (!validate_email($email)) {
        $error = 'Nieprawidłowy format email.';
    } elseif (strlen($password) < 8) {
        $error = 'Hasło musi mieć co najmniej 8 znaków.';
    } elseif ($password !== $password_confirm) {
        $error = 'Hasła nie pasują do siebie.';
    } else {
        try {
            $pdo = get_db_connection();
            
            // Sprawdzenie, czy email już istnieje
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $error = 'Konto o tym adresie email już istnieje.';
            } else {
                $password_hash = hash_password($password);
                
                $stmt = $pdo->prepare("INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, 'client')");
                $stmt->execute([$name, $email, $password_hash]);
                
                $user_id = $pdo->lastInsertId();
                $user = ['id' => $user_id, 'name' => $name, 'email' => $email, 'role' => 'client'];
                
                login_user($user);
                $_SESSION['message'] = 'Konto zostało pomyślnie utworzone! Witamy w VideoMaster.';
                redirect('client/order_form.php');
            }
        } catch (\PDOException $e) {
            error_log("Błąd rejestracji: " . $e->getMessage());
            $error = 'Wystąpił błąd serwera. Spróbuj ponownie.';
        }
    }
}

include 'includes/header.php';
?>

<div class="flex flex-col items-center justify-center min-h-screen w-full">
    <div class="w-full max-w-md p-8 space-y-6 bg-dark rounded-xl shadow-2xl border border-gray-700">
        <h1 class="text-3xl font-bold text-center gradient-text">Zarejestruj się</h1>
        <p class="text-center text-gray-400">Utwórz konto klienta, aby rozpocząć zamówienie.</p>

        <?php if ($error): ?>
            <div class="bg-red-900/50 border border-red-700 text-red-300 px-4 py-3 rounded-lg text-sm" role="alert">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="register.php" class="space-y-4">
            <div>
                <label for="name" class="block text-sm font-medium text-gray-300 mb-1">Imię i Nazwisko / Nazwa Firmy</label>
                <input type="text" name="name" id="name" required 
                       class="w-full px-4 py-2 bg-darker border border-gray-700 rounded-lg focus:ring-secondary focus:border-secondary transition duration-200"
                       value="<?php echo htmlspecialchars($name); ?>">
            </div>
            <div>
                <label for="email" class="block text-sm font-medium text-gray-300 mb-1">Adres Email</label>
                <input type="email" name="email" id="email" required 
                       class="w-full px-4 py-2 bg-darker border border-gray-700 rounded-lg focus:ring-secondary focus:border-secondary transition duration-200"
                       value="<?php echo htmlspecialchars($email); ?>" autocomplete="email">
            </div>
            <div>
                <label for="password" class="block text-sm font-medium text-gray-300 mb-1">Hasło (min. 8 znaków)</label>
                <input type="password" name="password" id="password" required 
                       class="w-full px-4 py-2 bg-darker border border-gray-700 rounded-lg focus:ring-secondary focus:border-secondary transition duration-200"
                       autocomplete="new-password">
            </div>
            <div>
                <label for="password_confirm" class="block text-sm font-medium text-gray-300 mb-1">Powtórz Hasło</label>
                <input type="password" name="password_confirm" id="password_confirm" required 
                       class="w-full px-4 py-2 bg-darker border border-gray-700 rounded-lg focus:ring-secondary focus:border-secondary transition duration-200"
                       autocomplete="new-password">
            </div>
            <button type="submit" 
                    class="w-full py-3 bg-secondary hover:bg-secondary/80 rounded-lg text-white font-semibold transition duration-200 shadow-lg shadow-secondary/30">
                Zarejestruj Konto
            </button>
        </form>

        <p class="text-center text-sm text-gray-400">
            Masz już konto? <a href="<?php echo BASE_URL; ?>login.php" class="text-primary hover:underline">Zaloguj się</a>
        </p>
    </div>
</div>

<?php include 'includes/footer.php'; ?>