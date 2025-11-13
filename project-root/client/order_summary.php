<?php
$page_title = 'Podsumowanie Zamówienia';
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';

require_role(['client']);

$current_user_id = $_SESSION['user_id'];
$draft = $_SESSION['order_draft'] ?? null;
$error = '';

if (!$draft) {
    $_SESSION['error'] = 'Brak danych zamówienia. Rozpocznij proces od początku.';
    redirect('client/order_form.php');
}

// Obsługa etapu 2: Finalizacja zamówienia i zapis do bazy
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] == 'finalize_order') {
    try {
        $pdo = get_db_connection();
        
        // Rozpoczynamy transakcję dla bezpieczeństwa
        $pdo->beginTransaction();

        $stmt = $pdo->prepare("
            INSERT INTO orders (user_id, type, options, length, description, price, status, payment_status)
            VALUES (?, ?, ?, ?, ?, ?, 'pending', 'unpaid')
        ");
        
        $stmt->execute([
            $current_user_id,
            $draft['type'],
            $draft['options'], // Już JSON
            $draft['length'],
            $draft['description'],
            $draft['final_price']
        ]);
        
        $new_order_id = $pdo->lastInsertId();

        // 1. Logowanie statusu
        log_status_change($new_order_id, 'NULL', 'pending', $current_user_id);
        
        // 2. Tworzenie folderu zamówienia
        $folder_name = create_order_folder($new_order_id);
        
        if (empty($folder_name)) {
            throw new Exception("Błąd serwera. Nie udało się utworzyć folderu zamówienia.");
        }
        
        // 3. Aktualizacja bazy o nazwę folderu
        $update_stmt = $pdo->prepare("UPDATE orders SET order_folder = ? WHERE id = ?");
        $update_stmt->execute([$folder_name, $new_order_id]);

        $pdo->commit();
        
        // Wyczyść draft
        unset($_SESSION['order_draft']);
        
        // Przekierowanie do płatności/uploadu
        $_SESSION['message'] = 'Zamówienie nr ' . $new_order_id . ' zostało złożone! Przejdź do płatności i prześlij materiały źródłowe.';
        redirect('client/payment.php?order_id=' . $new_order_id);
        
    } catch (\PDOException $e) {
        $pdo->rollBack();
        error_log("Błąd finalizacji zamówienia: " . $e->getMessage());
        $error = "Błąd bazy danych. Nie udało się zapisać zamówienia. Spróbuj ponownie. Błąd: " . $e->getMessage();
    } catch (Exception $e) {
        $pdo->rollBack();
        error_log($e->getMessage());
        $error = $e->getMessage();
    }
}

$options_display = json_decode($draft['options'], true);

include '../includes/header.php';
include '../includes/client_nav.php'; 
?>

<h1 class="text-3xl font-bold mb-6 text-white">Podsumowanie i Finalizacja Zamówienia</h1>

<?php if ($error): ?>
    <div class="bg-red-900/50 border border-red-700 text-red-300 p-4 rounded-lg mb-6"><?php echo htmlspecialchars($error); ?></div>
<?php endif; ?>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
    
    <!-- Kolumna z podsumowaniem -->
    <div class="lg:col-span-2 bg-dark p-6 rounded-xl shadow-xl border border-gray-800 space-y-6">
        <h2 class="text-2xl font-semibold mb-4 text-primary">Szczegóły Twojego Projektu</h2>
        
        <!-- Podstawowe informacje -->
        <div class="space-y-4">
            <div class="flex justify-between items-center border-b border-gray-700 pb-2">
                <span class="text-gray-400 font-medium">Typ Usługi:</span>
                <span class="text-lg font-bold text-white"><?php echo htmlspecialchars($draft['type']); ?></span>
            </div>
            <div class="flex justify-between items-center border-b border-gray-700 pb-2">
                <span class="text-gray-400 font-medium">Oczekiwana Długość:</span>
                <span class="text-lg font-bold text-white"><?php echo htmlspecialchars($draft['length']); ?></span>
            </div>
            <div class="pt-4">
                <p class="text-gray-400 font-medium mb-2">Opis Kreatywny:</p>
                <div class="bg-darker p-4 rounded-lg border border-gray-700">
                    <p class="text-gray-300 whitespace-pre-wrap"><?php echo htmlspecialchars($draft['description']); ?></p>
                </div>
            </div>
        </div>
        
        <!-- Opcje Dodatkowe -->
        <div class="pt-6 border-t border-gray-700">
            <h3 class="text-xl font-semibold mb-4 text-secondary">Wybrane Opcje Dodatkowe</h3>
            <?php if (!empty($options_display)): ?>
                <ul class="space-y-2">
                    <?php foreach ($options_display as $key => $price): ?>
                        <li class="flex justify-between items-center text-gray-300">
                            <span><?php echo ucfirst(str_replace('_', ' ', $key)); ?></span>
                            <span class="font-semibold text-secondary">+<?php echo number_format($price, 2, ',', ' '); ?> PLN</span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p class="text-gray-500">Brak wybranych opcji dodatkowych.</p>
            <?php endif; ?>
        </div>
        
    </div>
    
    <!-- Kolumna z ceną i przyciskiem -->
    <div class="lg:col-span-1">
        <div class="bg-dark p-6 rounded-xl shadow-2xl border-4 border-primary/50">
            <h3 class="text-2xl font-bold text-center mb-6 gradient-text">Podsumowanie Cenowe</h3>
            
            <div class="space-y-3 mb-6">
                <div class="flex justify-between text-gray-300">
                    <span>Cena Bazowa (<?php echo htmlspecialchars($draft['type']); ?>):</span>
                    <span class="font-medium"><?php echo number_format((float)$draft['base_price'], 2, ',', ' '); ?> PLN</span>
                </div>
                
                <div class="flex justify-between text-gray-300">
                    <span>Cena Opcji Dodatkowych:</span>
                    <span class="font-medium text-secondary"><?php echo number_format($draft['final_price'] - $draft['base_price'], 2, ',', ' '); ?> PLN</span>
                </div>
                
                <div class="border-t border-gray-600 pt-4 flex justify-between items-center">
                    <span class="text-xl font-bold">Łączna Kwota:</span>
                    <span class="text-3xl font-extrabold gradient-text"><?php echo number_format($draft['final_price'], 2, ',', ' '); ?> PLN</span>
                </div>
            </div>
            
            <form method="POST" action="order_summary.php">
                <input type="hidden" name="action" value="finalize_order">
                <button type="submit" 
                        class="w-full py-4 bg-primary hover:bg-primary/80 rounded-lg text-white font-extrabold transition duration-200 text-lg shadow-xl shadow-primary/40 transform hover:scale-[1.02]">
                    <i class="ri-money-dollar-circle-line mr-2"></i> Złóż Zamówienie i Przejdź do Płatności
                </button>
            </form>

            <a href="order_form.php" class="mt-4 block text-center text-sm text-gray-500 hover:text-gray-300 transition duration-200">
                <i class="ri-arrow-left-line mr-1"></i> Wróć i Edytuj
            </a>
        </div>
    </div>
    
</div>

<?php include '../includes/footer.php'; ?>