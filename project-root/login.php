<?php
require_once 'includes/auth.php';
require_once 'includes/db.php';

$page_title = 'Logowanie';
$error = '';

if (is_logged_in()) {
    $role = get_user_role();
    if ($role === 'admin') redirect('admin/dashboard.php');
    if ($role === 'editor') redirect('editor/assigned_orders.php');
    redirect('client/order_history.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitize_input($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = 'Wypełnij wszystkie pola.';
    } elseif (!validate_email($email)) {
        $error = 'Nieprawidłowy format email.';
    } else {
        try {
            $pdo = get_db_connection();
            $stmt = $pdo->prepare("SELECT id, name, email, password_hash, role FROM users WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user && verify_password($password, $user['password_hash'])) {
                login_user($user);
                
                $redirect_url = $_SESSION['redirect_to'] ?? '';
                unset($_SESSION['redirect_to']);

                if (!empty($redirect_url)) {
                    header("Location: " . $redirect_url);
                    exit();
                }

                // Domyślne przekierowanie po zalogowaniu
                if ($user['role'] === 'admin') redirect('admin/dashboard.php');
                if ($user['role'] === 'editor') redirect('editor/assigned_orders.php');
                redirect('client/order_history.php');

            } else {
                $error = 'Nieprawidłowy email lub hasło.';
            }
        } catch (\PDOException $e) {
            error_log("Błąd logowania: " . $e->getMessage());
            $error = 'Wystąpił błąd serwera. Spróbuj ponownie.';
        }
    }
}

include 'includes/header.php';
?>

<div class="flex flex-col items-center justify-center min-h-screen w-full">
    <div class="w-full max-w-md p-8 space-y-6 bg-dark rounded-xl shadow-2xl border border-gray-700">
        <h1 class="text-3xl font-bold text-center gradient-text">Zaloguj się do VideoMaster</h1>
        <p class="text-center text-gray-400">Panel klienta, montażysty lub administratora.</p>

        <?php if ($error): ?>
            <div class="bg-red-900/50 border border-red-700 text-red-300 px-4 py-3 rounded-lg text-sm" role="alert">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="login.php" class="space-y-6">
            <div>
                <label for="email" class="block text-sm font-medium text-gray-300 mb-1">Adres Email</label>
                <input type="email" name="email" id="email" required 
                       class="w-full px-4 py-2 bg-darker border border-gray-700 rounded-lg focus:ring-primary focus:border-primary transition duration-200"
                       value="<?php echo htmlspecialchars($email ?? ''); ?>" autocomplete="email">
            </div>
            <div>
                <label for="password" class="block text-sm font-medium text-gray-300 mb-1">Hasło</label>
                <input type="password" name="password" id="password" required 
                       class="w-full px-4 py-2 bg-darker border border-gray-700 rounded-lg focus:ring-primary focus:border-primary transition duration-200"
                       autocomplete="current-password">
            </div>
            <button type="submit" 
                    class="w-full py-3 bg-primary hover:bg-primary/80 rounded-lg text-white font-semibold transition duration-200 shadow-lg shadow-primary/30">
                Zaloguj
            </button>
        </form>

        <p class="text-center text-sm text-gray-400">
            Nie masz konta? <a href="<?php echo BASE_URL; ?>register.php" class="text-secondary hover:underline">Zarejestruj się</a>
        </p>
    </div>
</div>

<?php include 'includes/footer.php'; ?>