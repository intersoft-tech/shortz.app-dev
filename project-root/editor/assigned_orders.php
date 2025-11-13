<?php
$page_title = 'Moje Zlecenia';
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';

require_role(['editor']);

$current_editor_id = $_SESSION['user_id'];
$orders = [];
$error = '';

try {
    $pdo = get_db_connection();
    // Pobierz tylko aktywne zamówienia przypisane do tego montażysty
    $stmt = $pdo->prepare("
        SELECT 
            o.*, 
            u.name AS client_name,
            (SELECT COUNT(*) FROM order_files of WHERE of.order_id = o.id AND of.file_type = 'source') AS source_files_count
        FROM orders o
        JOIN users u ON o.user_id = u.id
        WHERE o.editor_id = ? AND o.status IN ('in_progress', 'review', 'paid')
        ORDER BY o.status DESC, o.created_at ASC
    ");
    $stmt->execute([$current_editor_id]);
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (\PDOException $e) {
    error_log("Błąd ładowania zleceń montażysty: " . $e->getMessage());
    $error = "Błąd serwera. Nie można załadować listy zleceń.";
}

// Funkcja do mapowania statusów na klasy CSS (dla montażysty)
function get_editor_status_class(string $status): array {
    return match ($status) {
        'paid' => ['label' => 'Oczekuje na start', 'color' => 'bg-yellow-500/20 text-yellow-400', 'icon' => 'ri-time-line'],
        'in_progress' => ['label' => 'W TRAKCIE PRACY', 'color' => 'bg-blue-500/20 text-blue-400', 'icon' => 'ri-loader-4-line'],
        'review' => ['label' => 'Czeka na akceptację klienta', 'color' => 'bg-primary/20 text-primary', 'icon' => 'ri-eye-line'],
        default => ['label' => 'Nieznany', 'color' => 'bg-gray-500/20 text-gray-400', 'icon' => 'ri-question-line'],
    };
}


include '../includes/header.php';
include '../includes/editor_nav.php'; 
?>

<h1 class="text-3xl font-bold mb-8 text-white">Moje Przypisane Zlecenia</h1>

<?php if ($error): ?>
    <div class="bg-red-900/50 border border-red-700 text-red-300 p-4 rounded-lg mb-6"><?php echo htmlspecialchars($error); ?></div>
<?php endif; ?>

<div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-6">
    <?php if (empty($orders)): ?>
        <div class="md:col-span-3 p-10 text-center bg-dark rounded-xl border border-gray-800">
            <i class="ri-hard-drive-2-line ri-4x text-gray-600 mb-4"></i>
            <p class="text-xl text-gray-400">Nie masz obecnie przypisanych żadnych aktywnych zleceń.</p>
        </div>
    <?php endif; ?>

    <?php foreach ($orders as $order): 
        $status_info = get_editor_status_class($order['status']);
        $options_display = json_decode($order['options'], true);
    ?>
        <div class="bg-dark p-6 rounded-xl shadow-xl border border-gray-700 hover:shadow-secondary/30 transition duration-200">
            <div class="flex justify-between items-start mb-3">
                <h2 class="text-xl font-bold text-white"><?php echo htmlspecialchars($order['type']); ?> #<?php echo $order['id']; ?></h2>
                <span class="px-3 py-1 text-xs leading-5 font-semibold rounded-full <?php echo $status_info['color']; ?>">
                    <i class="<?php echo $status_info['icon']; ?> mr-1"></i> <?php echo $status_info['label']; ?>
                </span>
            </div>
            
            <p class="text-gray-400 text-sm mb-4 truncate" title="<?php echo htmlspecialchars($order['description']); ?>">
                <i class="ri-message-line mr-1 text-secondary"></i> <?php echo htmlspecialchars($order['description']); ?>
            </p>
            
            <div class="space-y-2 text-sm mb-4 pt-3 border-t border-gray-800">
                <p class="flex items-center text-gray-300">
                    <i class="ri-user-line mr-2 text-secondary"></i> Klient: <?php echo htmlspecialchars($order['client_name']); ?>
                </p>
                <p class="flex items-center text-gray-300">
                    <i class="ri-timer-line mr-2 text-secondary"></i> Długość: <?php echo htmlspecialchars($order['length']); ?>
                </p>
                <p class="flex items-center text-gray-300">
                    <i class="ri-folder-open-line mr-2 text-secondary"></i> Pliki Źródłowe: <span class="text-white font-semibold ml-1"><?php echo $order['source_files_count']; ?></span>
                </p>
            </div>
            
            <div class="mt-4 pt-4 border-t border-gray-800">
                <p class="text-xs font-semibold text-gray-400 mb-2">Opcje:</p>
                <ul class="flex flex-wrap gap-2">
                    <?php if (!empty($options_display)): ?>
                        <?php foreach ($options_display as $key => $price): ?>
                            <li class="text-xs bg-darker text-secondary border border-secondary/50 px-2 py-0.5 rounded-full">
                                <?php echo ucfirst(str_replace('_', ' ', $key)); ?>
                            </li>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <li class="text-xs text-gray-500">Brak opcji</li>
                    <?php endif; ?>
                </ul>
            </div>

            <!-- Akcje -->
            <div class="mt-6 text-right">
                <a href="<?php echo BASE_URL; ?>client/payment.php?order_id=<?php echo $order['id']; ?>" target="_blank" class="text-sm font-medium text-gray-500 hover:text-secondary transition duration-200 mr-4">
                    Podgląd szczegółów <i class="ri-external-link-line ml-1"></i>
                </a>
                <a href="submit_work.php?order_id=<?php echo $order['id']; ?>" class="inline-flex items-center py-2 px-4 bg-secondary hover:bg-secondary/80 text-white rounded-lg text-sm font-semibold transition duration-200 shadow-lg shadow-secondary/30">
                    <i class="ri-upload-cloud-2-line mr-2"></i> Prześlij/Zakończ
                </a>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<?php include '../includes/footer.php'; ?>