<?php
$page_title = 'Historia Ukończonych';
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';

require_role(['editor']);

$current_editor_id = $_SESSION['user_id'];
$orders = [];
$error = '';

try {
    $pdo = get_db_connection();
    // Pobierz wszystkie ukończone zamówienia przypisane do tego montażysty
    $stmt = $pdo->prepare("
        SELECT 
            o.*, 
            u.name AS client_name,
            f.rating,
            f.comment
        FROM orders o
        JOIN users u ON o.user_id = u.id
        LEFT JOIN feedback f ON o.id = f.order_id
        WHERE o.editor_id = ? AND o.status = 'done'
        ORDER BY o.updated_at DESC
    ");
    $stmt->execute([$current_editor_id]);
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (\PDOException $e) {
    error_log("Błąd ładowania historii zleceń: " . $e->getMessage());
    $error = "Błąd serwera. Nie można załadować historii zleceń.";
}

// Funkcja do wyświetlania gwiazdek
function get_rating_stars($rating) {
    $html = '';
    $rating = (int)$rating;
    for ($i = 1; $i <= 5; $i++) {
        if ($i <= $rating) {
            $html .= '<i class="ri-star-fill text-yellow-400"></i>';
        } else {
            $html .= '<i class="ri-star-line text-gray-500"></i>';
        }
    }
    return $html;
}


include '../includes/header.php';
include '../includes/editor_nav.php'; 
?>

<h1 class="text-3xl font-bold mb-8 text-white">Historia Ukończonych Zleceń</h1>

<?php if ($error): ?>
    <div class="bg-red-900/50 border border-red-700 text-red-300 p-4 rounded-lg mb-6"><?php echo htmlspecialchars($error); ?></div>
<?php endif; ?>

<div class="space-y-6">
    <?php if (empty($orders)): ?>
        <div class="p-10 text-center bg-dark rounded-xl border border-gray-800">
            <i class="ri-check-double-line ri-4x text-gray-600 mb-4"></i>
            <p class="text-xl text-gray-400">Nie ukończyłeś jeszcze żadnych zleceń.</p>
        </div>
    <?php endif; ?>

    <?php foreach ($orders as $order): ?>
        <div class="bg-dark p-6 rounded-xl shadow-xl border border-gray-700">
            <div class="flex justify-between items-center mb-4 border-b border-gray-700 pb-4">
                <h2 class="text-xl font-bold text-white">Zakończone #<?php echo $order['id']; ?> - <?php echo htmlspecialchars($order['type']); ?></h2>
                <span class="px-3 py-1 text-xs font-semibold rounded-full bg-green-500/20 text-green-400">
                    <i class="ri-check-double-line mr-1"></i> ZAKOŃCZONE
                </span>
            </div>

            <div class="grid grid-cols-2 md:grid-cols-4 gap-4 text-sm text-gray-400">
                <div>
                    <p class="font-medium text-gray-300">Klient:</p>
                    <p class="text-white font-semibold"><?php echo htmlspecialchars($order['client_name']); ?></p>
                </div>
                <div>
                    <p class="font-medium text-gray-300">Data Zakończenia:</p>
                    <p><?php echo date('Y-m-d', strtotime($order['updated_at'])); ?></p>
                </div>
                <div>
                    <p class="font-medium text-gray-300">Długość Wideo:</p>
                    <p><?php echo htmlspecialchars($order['length']); ?></p>
                </div>
                <div>
                    <p class="font-medium text-gray-300">Zarobek:</p>
                    <p class="text-green-400 font-bold"><?php echo number_format($order['price'], 2, ',', ' '); ?> PLN</p>
                </div>
            </div>
            
            <!-- Sekcja Opinii -->
            <div class="mt-6 pt-4 border-t border-gray-800">
                <h3 class="text-lg font-semibold mb-2 text-gray-200">Opinia Klienta:</h3>
                <?php if ($order['rating']): ?>
                    <div class="flex items-center space-x-2 mb-2">
                        <span class="text-xl"><?php echo get_rating_stars($order['rating']); ?></span>
                        <span class="text-sm text-gray-400">(<?php echo $order['rating']; ?>/5)</span>
                    </div>
                    <p class="text-gray-400 italic bg-darker p-3 rounded-lg border border-gray-700">
                        "<?php echo htmlspecialchars($order['comment']); ?>"
                    </p>
                <?php else: ?>
                    <p class="text-gray-500 text-sm">Klient nie zostawił jeszcze opinii.</p>
                <?php endif; ?>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<?php include '../includes/footer.php'; ?>