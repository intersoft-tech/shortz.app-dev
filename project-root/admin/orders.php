<?php
$page_title = 'Zarządzanie Zamówieniami';
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';

require_role(['admin']);

$error = '';
$orders = [];
$editors = [];

$admin_id = $_SESSION['user_id'];

try {
    $pdo = get_db_connection();

    // Pobierz listę montażystów
    $stmt = $pdo->query("SELECT id, name FROM users WHERE role = 'editor' ORDER BY name");
    $editors = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Pobierz listę wszystkich zamówień
    $stmt = $pdo->query("
        SELECT 
            o.*, 
            u.name AS client_name,
            e.name AS editor_name
        FROM orders o
        JOIN users u ON o.user_id = u.id
        LEFT JOIN users e ON o.editor_id = e.id
        ORDER BY o.created_at DESC
    ");
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (\PDOException $e) {
    error_log("Błąd ładowania zamówień: " . $e->getMessage());
    $error = "Błąd serwera. Nie można załadować listy zamówień.";
}

// Obsługa zmiany statusu lub przypisania montażysty
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['order_id'], $_POST['action'])) {
    $order_id = (int)$_POST['order_id'];
    $action = sanitize_input($_POST['action']);

    try {
        $pdo = get_db_connection();
        
        // Pobierz aktualny status przed zmianą
        $stmt_current = $pdo->prepare("SELECT status FROM orders WHERE id = ?");
        $stmt_current->execute([$order_id]);
        $current_status = $stmt_current->fetchColumn();

        if ($action === 'assign_editor' && isset($_POST['editor_id'])) {
            $editor_id = (int)$_POST['editor_id'];
            
            // Walidacja czy to na pewno montażysta
            $stmt_check = $pdo->prepare("SELECT role FROM users WHERE id = ?");
            $stmt_check->execute([$editor_id]);
            if ($stmt_check->fetchColumn() !== 'editor') {
                throw new Exception("Nieprawidłowy ID montażysty.");
            }

            $stmt_update = $pdo->prepare("UPDATE orders SET editor_id = ?, status = 'in_progress' WHERE id = ? AND payment_status = 'paid'");
            $stmt_update->execute([$editor_id, $order_id]);
            
            // Logowanie zmiany statusu (jeśli status się zmienił)
            if ($current_status !== 'in_progress') {
                log_status_change($order_id, $current_status, 'in_progress', $admin_id);
            }
            $_SESSION['message'] = "Zamówienie #{$order_id} zostało przypisane do montażysty i status zmieniono na W Realizacji.";

        } elseif ($action === 'change_status' && isset($_POST['new_status'])) {
            $new_status = sanitize_input($_POST['new_status']);
            
            if (!in_array($new_status, array_keys(ORDER_STATUSES))) {
                 throw new Exception("Nieprawidłowy status.");
            }

            $stmt_update = $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?");
            $stmt_update->execute([$new_status, $order_id]);
            
            log_status_change($order_id, $current_status, $new_status, $admin_id);
            $_SESSION['message'] = "Status zamówienia #{$order_id} zmieniono na {$new_status}.";
        }
        
    } catch (Exception $e) {
        $_SESSION['error'] = "Błąd operacji: " . $e->getMessage();
    }
    redirect('admin/orders.php');
}


// Funkcja do mapowania statusów na klasy CSS (powtórzone dla kontekstu)
function get_admin_status_class(string $status): array {
    return match ($status) {
        'pending' => ['label' => 'PŁATNOŚĆ', 'color' => 'bg-red-500/20 text-red-400', 'icon' => 'ri-alarm-line'],
        'paid' => ['label' => 'DO PRZYDZ.', 'color' => 'bg-yellow-500/20 text-yellow-400', 'icon' => 'ri-time-line'],
        'in_progress' => ['label' => 'W REALIZACJI', 'color' => 'bg-blue-500/20 text-blue-400', 'icon' => 'ri-loader-4-line'],
        'review' => ['label' => 'DO WERYFIKACJI', 'color' => 'bg-primary/20 text-primary', 'icon' => 'ri-eye-line'],
        'done' => ['label' => 'ZAKOŃCZONE', 'color' => 'bg-green-500/20 text-green-400', 'icon' => 'ri-check-double-line'],
        'cancelled' => ['label' => 'ANULOWANE', 'color' => 'bg-gray-500/20 text-gray-400', 'icon' => 'ri-close-line'],
        default => ['label' => 'Nieznany', 'color' => 'bg-gray-500/20 text-gray-400', 'icon' => 'ri-question-line'],
    };
}


include '../includes/header.php';
include '../includes/admin_nav.php'; 
?>

<h1 class="text-3xl font-bold mb-8 text-white">Zarządzanie zamówieniami</h1>

<?php if ($error): ?>
    <div class="bg-red-900/50 border border-red-700 text-red-300 p-4 rounded-lg mb-6"><?php echo htmlspecialchars($error); ?></div>
<?php endif; ?>

<div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-6">
    <?php if (empty($orders)): ?>
        <div class="md:col-span-3 p-10 text-center bg-dark rounded-xl border border-gray-800">
            <i class="ri-box-3-line ri-4x text-gray-600 mb-4"></i>
            <p class="text-xl text-gray-400">Brak zamówień w systemie.</p>
        </div>
    <?php endif; ?>

    <?php foreach ($orders as $order): 
        $status_info = get_admin_status_class($order['status']);
        $is_paid = $order['payment_status'] === 'paid';
    ?>
        <div class="bg-dark p-6 rounded-xl shadow-xl border border-gray-700">
            <div class="flex justify-between items-start mb-3">
                <h2 class="text-xl font-bold text-white"><?php echo htmlspecialchars($order['type']); ?> #<?php echo $order['id']; ?></h2>
                <span class="px-3 py-1 text-xs leading-5 font-semibold rounded-full <?php echo $status_info['color']; ?>">
                    <i class="<?php echo $status_info['icon']; ?> mr-1"></i> <?php echo $status_info['label']; ?>
                </span>
            </div>
            
            <p class="text-gray-400 text-sm mb-4 truncate" title="<?php echo htmlspecialchars($order['description']); ?>">
                <?php echo htmlspecialchars($order['description']); ?>
            </p>
            
            <div class="space-y-2 text-sm mb-4 pt-3 border-t border-gray-800">
                <p class="flex items-center text-gray-300">
                    <i class="ri-user-line mr-2 text-primary"></i> Klient: <?php echo htmlspecialchars($order['client_name']); ?>
                </p>
                <p class="flex items-center text-gray-300">
                    <i class="ri-edit-2-line mr-2 text-secondary"></i> Montażysta: <span class="<?php echo $order['editor_name'] ? 'text-secondary font-semibold' : 'text-gray-500'; ?>"><?php echo htmlspecialchars($order['editor_name'] ?? 'Nieprzydzielony'); ?></span>
                </p>
                <p class="flex items-center text-gray-300">
                    <i class="ri-calendar-line mr-2 text-primary"></i> Data: <?php echo date('Y-m-d', strtotime($order['created_at'])); ?>
                </p>
                <p class="flex items-center text-gray-300">
                    <i class="ri-money-dollar-circle-line mr-2 text-primary"></i> Cena: <span class="text-green-400 font-semibold"><?php echo number_format($order['price'], 2, ',', ' '); ?> PLN</span>
                </p>
            </div>

            <!-- Panel Akcji -->
            <div class="mt-4 pt-4 border-t border-gray-800 space-y-3">
                
                <!-- Akcja: Przypisz/Zmień Montażystę -->
                <?php if ($is_paid && $order['status'] !== 'done' && $order['status'] !== 'cancelled'): ?>
                    <form method="POST" action="orders.php" class="flex space-x-2 items-center">
                        <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                        <input type="hidden" name="action" value="assign_editor">
                        
                        <select name="editor_id" required class="flex-grow bg-darker border border-gray-700 text-sm rounded-lg py-2 px-3 focus:ring-secondary focus:border-secondary">
                            <option value="">Wybierz montażystę</option>
                            <?php foreach ($editors as $editor): ?>
                                <option value="<?php echo $editor['id']; ?>" <?php echo $order['editor_id'] == $editor['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($editor['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        
                        <button type="submit" class="p-2 bg-secondary hover:bg-secondary/80 text-white rounded-lg text-sm transition duration-200" title="Przypisz/Zmień">
                            <i class="ri-user-add-line"></i>
                        </button>
                    </form>
                <?php endif; ?>

                <!-- Akcja: Zmień Status -->
                <form method="POST" action="orders.php" class="flex space-x-2 items-center">
                    <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                    <input type="hidden" name="action" value="change_status">
                    
                    <select name="new_status" required class="flex-grow bg-darker border border-gray-700 text-sm rounded-lg py-2 px-3 focus:ring-primary focus:border-primary">
                        <option value="">Zmień status</option>
                        <?php foreach (ORDER_STATUSES as $key => $label): ?>
                            <option value="<?php echo $key; ?>" <?php echo $order['status'] === $key ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($label); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    
                    <button type="submit" class="p-2 bg-primary hover:bg-primary/80 text-white rounded-lg text-sm transition duration-200" title="Zapisz Status">
                        <i class="ri-save-line"></i>
                    </button>
                </form>

                <!-- Dodatkowy Link: Pliki i Komunikacja -->
                 <div class="text-right">
                    <a href="<?php echo BASE_URL; ?>client/payment.php?order_id=<?php echo $order['id']; ?>" target="_blank" class="text-sm font-medium text-gray-500 hover:text-primary transition duration-200">
                        Podgląd plików/szczegółów <i class="ri-external-link-line ml-1"></i>
                    </a>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<?php include '../includes/footer.php'; ?>