<?php
$page_title = 'Zarządzanie Użytkownikami';
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';

require_role(['admin']);

$error = '';
$users = [];

try {
    $pdo = get_db_connection();
    
    // Pobierz wszystkich użytkowników
    $stmt = $pdo->query("SELECT id, name, email, role, created_at FROM users ORDER BY created_at DESC");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (\PDOException $e) {
    error_log("Błąd ładowania użytkowników: " . $e->getMessage());
    $error = "Błąd serwera. Nie można załadować listy użytkowników.";
}

// Obsługa zmiany roli
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['user_id'], $_POST['new_role'])) {
    $user_id = (int)$_POST['user_id'];
    $new_role = sanitize_input($_POST['new_role']);
    
    // Walidacja nowej roli
    if (!in_array($new_role, USER_ROLES)) {
        $_SESSION['error'] = 'Nieprawidłowa rola.';
        redirect('admin/manage_users.php');
    }
    
    // Zapobiegamy zmianie roli samego administratora
    if ($user_id === $_SESSION['user_id']) {
        $_SESSION['error'] = 'Nie możesz zmienić swojej własnej roli.';
        redirect('admin/manage_users.php');
    }

    try {
        $pdo = get_db_connection();
        $stmt = $pdo->prepare("UPDATE users SET role = ? WHERE id = ?");
        $stmt->execute([$new_role, $user_id]);
        
        $_SESSION['message'] = 'Rola użytkownika została pomyślnie zmieniona.';
    } catch (\PDOException $e) {
        error_log("Błąd zmiany roli: " . $e->getMessage());
        $_SESSION['error'] = 'Błąd bazy danych podczas zmiany roli.';
    }
    redirect('admin/manage_users.php');
}

// Funkcja pomocnicza do wyświetlania ról
function get_role_badge(string $role): string {
    return match ($role) {
        'admin' => '<span class="px-3 py-1 text-xs font-semibold rounded-full bg-red-500/20 text-red-400">ADMIN</span>',
        'editor' => '<span class="px-3 py-1 text-xs font-semibold rounded-full bg-secondary/20 text-secondary">MONTAŻYSTA</span>',
        'client' => '<span class="px-3 py-1 text-xs font-semibold rounded-full bg-primary/20 text-primary">KLIENT</span>',
        default => '<span class="px-3 py-1 text-xs font-semibold rounded-full bg-gray-500/20 text-gray-400">NIEZNANA</span>',
    };
}


include '../includes/header.php';
include '../includes/admin_nav.php'; 
?>

<h1 class="text-3xl font-bold mb-8 text-white">Zarządzanie Użytkownikami</h1>

<?php if ($error): ?>
    <div class="bg-red-900/50 border border-red-700 text-red-300 p-4 rounded-lg mb-6"><?php echo htmlspecialchars($error); ?></div>
<?php endif; ?>

<div class="bg-dark p-6 rounded-xl shadow-xl border border-gray-800">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-700">
            <thead class="bg-darker">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-400 uppercase tracking-wider">ID</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-400 uppercase tracking-wider">Nazwa</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-400 uppercase tracking-wider">Email</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-400 uppercase tracking-wider">Rola</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-400 uppercase tracking-wider">Utworzono</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-400 uppercase tracking-wider">Akcje</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-800">
                <?php if (empty($users)): ?>
                    <tr>
                        <td colspan="6" class="px-6 py-4 whitespace-nowrap text-center text-gray-500">Brak użytkowników.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($users as $user): ?>
                        <tr class="hover:bg-gray-800 transition duration-150">
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-300"><?php echo $user['id']; ?></td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-white"><?php echo htmlspecialchars($user['name']); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-400"><?php echo htmlspecialchars($user['email']); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm">
                                <?php echo get_role_badge($user['role']); ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?php echo date('Y-m-d', strtotime($user['created_at'])); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                <form method="POST" action="manage_users.php" class="flex space-x-2 items-center">
                                    <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                    <select name="new_role" required class="bg-darker border border-gray-700 text-sm rounded-lg py-2 px-2 focus:ring-primary focus:border-primary">
                                        <?php foreach (USER_ROLES as $role_option): ?>
                                            <option value="<?php echo $role_option; ?>" <?php echo $user['role'] === $role_option ? 'selected' : ''; ?>>
                                                <?php echo ucfirst($role_option); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit" class="p-2 bg-primary hover:bg-primary/80 text-white rounded-lg text-sm transition duration-200" title="Zmień Rolę"
                                            <?php echo $user['id'] === $_SESSION['user_id'] ? 'disabled class="opacity-50 cursor-not-allowed"' : ''; ?>>
                                        <i class="ri-refresh-line"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include '../includes/footer.php'; ?>