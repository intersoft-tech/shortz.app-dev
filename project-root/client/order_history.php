<?php
$page_title = 'Historia Zamówień';
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';

require_role(['client']);

$current_user_id = $_SESSION['user_id'];
$orders = [];
$error = '';

try {
    $pdo = get_db_connection();
    // Pobieranie zamówień klienta wraz z nazwą montażysty
    $stmt = $pdo->prepare("
        SELECT 
            o.*, 
            e.name AS editor_name,
            (SELECT COUNT(*) FROM messages m WHERE m.order_id = o.id) AS message_count
        FROM orders o
        LEFT JOIN users e ON o.editor_id = e.id
        WHERE o.user_id = ?
        ORDER BY o.created_at DESC
    ");
    $stmt->execute([$current_user_id]);
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (\PDOException $e) {
    error_log("Błąd ładowania historii zamówień: " . $e->getMessage());
    $error = "Błąd serwera. Nie można załadować historii zamówień.";
}

// Funkcja do mapowania statusów na klasy CSS
function get_status_class(string $status): array {
    return match ($status) {
        'pending' => ['label' => 'Oczekuje na płatność', 'color' => 'bg-red-500/20 text-red-400'],
        'paid' => ['label' => 'Opłacone', 'color' => 'bg-yellow-500/20 text-yellow-400'],
        'in_progress' => ['label' => 'W Realizacji', 'color' => 'bg-blue-500/20 text-blue-400'],
        'review' => ['label' => 'Do Weryfikacji', 'color' => 'bg-primary/20 text-primary'],
        'done' => ['label' => 'Zakończone', 'color' => 'bg-green-500/20 text-green-400'],
        'cancelled' => ['label' => 'Anulowane', 'color' => 'bg-gray-500/20 text-gray-400'],
        default => ['label' => 'Nieznany', 'color' => 'bg-gray-500/20 text-gray-400'],
    };
}


include '../includes/header.php';
include '../includes/client_nav.php'; 
?>

<h1 class="text-3xl font-bold mb-8 text-white">Twoja Historia Zamówień</h1>

<?php if ($error): ?>
    <div class="bg-red-900/50 border border-red-700 text-red-300 p-4 rounded-lg mb-6"><?php echo htmlspecialchars($error); ?></div>
<?php endif; ?>

<?php if (empty($orders)): ?>
    <div class="p-10 text-center bg-dark rounded-xl border border-gray-800">
        <i class="ri-folder-open-line ri-4x text-gray-600 mb-4"></i>
        <p class="text-xl text-gray-400">Nie masz jeszcze żadnych zamówień.</p>
        <a href="order_form.php" class="mt-4 inline-flex items-center text-primary hover:text-primary/80 font-semibold">
            <i class="ri-add-box-line mr-2"></i> Złóż pierwsze zamówienie
        </a>
    </div>
<?php else: ?>
    <div class="space-y-6">
        <?php foreach ($orders as $order): 
            $status_info = get_status_class($order['status']);
        ?>
            <div class="bg-dark p-6 rounded-xl shadow-xl border border-gray-800 hover:border-primary/50 transition duration-200">
                <div class="md:flex justify-between items-center mb-4 border-b border-gray-700 pb-4">
                    <h2 class="text-xl font-bold text-white mb-2 md:mb-0">Zamówienie #<?php echo $order['id']; ?> - <?php echo htmlspecialchars($order['type']); ?></h2>
                    <div class="flex items-center space-x-3">
                        <span class="px-3 py-1 text-xs font-semibold rounded-full <?php echo $status_info['color']; ?>">
                            <?php echo $status_info['label']; ?>
                        </span>
                        <a href="payment.php?order_id=<?php echo $order['id']; ?>" class="text-sm text-gray-400 hover:text-primary transition duration-200">
                            <i class="ri-file-line mr-1"></i> Szczegóły
                        </a>
                        <a href="#" class="text-sm text-gray-400 hover:text-primary transition duration-200 relative">
                            <i class="ri-message-2-line mr-1"></i> Chat 
                            <?php if ($order['message_count'] > 0): ?>
                                <span class="absolute -top-1 -right-1 h-3 w-3 bg-red-500 rounded-full text-xs flex items-center justify-center text-white"></span>
                            <?php endif; ?>
                        </a>
                    </div>
                </div>

                <div class="grid grid-cols-2 md:grid-cols-4 gap-4 text-sm text-gray-400">
                    <div>
                        <p class="font-medium text-gray-300">Łączna Kwota:</p>
                        <p class="text-lg font-extrabold gradient-text"><?php echo number_format($order['price'], 2, ',', ' '); ?> PLN</p>
                    </div>
                    <div>
                        <p class="font-medium text-gray-300">Data Złożenia:</p>
                        <p><?php echo date('Y-m-d', strtotime($order['created_at'])); ?></p>
                    </div>
                    <div>
                        <p class="font-medium text-gray-300">Montażysta:</p>
                        <p class="text-secondary"><?php echo htmlspecialchars($order['editor_name'] ?? 'Nieprzydzielony'); ?></p>
                    </div>
                    <div>
                        <p class="font-medium text-gray-300">Status Płatności:</p>
                        <p class="<?php echo $order['payment_status'] === 'paid' ? 'text-green-400' : 'text-red-400'; ?> font-semibold"><?php echo $order['payment_status'] === 'paid' ? 'OPŁACONE' : 'NIEOPŁACONE'; ?></p>
                    </div>
                </div>

                <p class="mt-4 text-sm text-gray-500 truncate">
                    Opis: <?php echo htmlspecialchars($order['description']); ?>
                </p>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php include '../includes/footer.php'; ?>