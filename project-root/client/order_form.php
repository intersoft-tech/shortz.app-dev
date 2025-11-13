<?php
$page_title = 'Nowe Zamówienie';
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';

require_role(['client']);

$current_user_id = $_SESSION['user_id'];
$pricing_data = [];
$error = '';
$success = '';

try {
    $pdo = get_db_connection();
    $stmt = $pdo->prepare("SELECT type, base_price, options_price FROM pricing WHERE is_active = TRUE");
    $stmt->execute();
    $pricing_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (\PDOException $e) {
    error_log("Błąd ładowania cennika: " . $e->getMessage());
    $error = "Błąd serwera. Nie można załadować opcji cennika.";
}

// Obsługa etapu 1: Obliczenie ceny
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['step']) && $_POST['step'] == 'calculate') {
    $selected_type = sanitize_input($_POST['type'] ?? '');
    $length = sanitize_input($_POST['length'] ?? '');
    $description = sanitize_input($_POST['description'] ?? '');
    $selected_options = $_POST['options'] ?? [];
    
    // Walidacja podstawowa
    if (empty($selected_type) || empty($length) || empty($description)) {
        $error = "Wszystkie pola są wymagane.";
    } else {
        $found_type = array_filter($pricing_data, function($item) use ($selected_type) {
            return $item['type'] === $selected_type;
        });
        
        $found_type = reset($found_type); // Pobierz pierwszy (i jedyny) element
        
        if (!$found_type) {
            $error = "Wybrany typ usługi jest nieprawidłowy.";
        } else {
            $base_price = (float)$found_type['base_price'];
            $options_prices = json_decode($found_type['options_price'], true);
            $total_options_price = 0.00;
            $final_options = [];
            
            // Obliczanie ceny opcji
            foreach ($selected_options as $option_key) {
                if (isset($options_prices[$option_key])) {
                    $option_price = (float)$options_prices[$option_key];
                    $total_options_price += $option_price;
                    $final_options[$option_key] = $option_price;
                }
            }
            
            $final_price = $base_price + $total_options_price;
            
            // Zapisanie danych do sesji i przekierowanie do podsumowania
            $_SESSION['order_draft'] = [
                'type' => $selected_type,
                'length' => $length,
                'description' => $description,
                'options' => json_encode($final_options), // Zapisujemy tylko wybrane i ich ceny
                'base_price' => $base_price,
                'final_price' => $final_price,
            ];
            
            redirect('client/order_summary.php');
        }
    }
}

// Przywracanie danych z draftu, jeśli użytkownik wrócił
$draft = $_SESSION['order_draft'] ?? [];

include '../includes/header.php';
include '../includes/client_nav.php'; 
?>

<h1 class="text-3xl font-bold mb-6 text-white">Złóż Nowe Zamówienie</h1>

<?php if ($error): ?>
    <div class="bg-red-900/50 border border-red-700 text-red-300 p-4 rounded-lg mb-6"><?php echo htmlspecialchars($error); ?></div>
<?php endif; ?>

<div class="bg-dark p-6 md:p-8 rounded-xl shadow-xl border border-gray-800">
    <form method="POST" action="order_form.php" class="space-y-6">
        <input type="hidden" name="step" value="calculate">
        
        <!-- Etap 1: Wybór Usługi -->
        <div class="border-b border-gray-700 pb-6">
            <h2 class="text-xl font-semibold mb-4 text-primary">1. Wybierz Typ Usługi</h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <?php foreach ($pricing_data as $item): 
                    $options_details = json_decode($item['options_price'], true);
                    $is_selected = ($draft['type'] ?? '') === $item['type'];
                ?>
                    <label class="block p-4 bg-darker rounded-lg border-2 cursor-pointer transition duration-200 <?php echo $is_selected ? 'border-primary shadow-lg shadow-primary/20' : 'border-gray-700 hover:border-primary/50'; ?>">
                        <input type="radio" name="type" value="<?php echo htmlspecialchars($item['type']); ?>" class="hidden peer" required <?php echo $is_selected ? 'checked' : ''; ?>>
                        <div class="flex flex-col h-full">
                            <h3 class="text-lg font-bold mb-1 flex items-center">
                                <i class="ri-video-line mr-2 text-secondary"></i>
                                <?php echo htmlspecialchars($item['type']); ?>
                            </h3>
                            <p class="text-2xl font-extrabold text-primary mb-2"><?php echo number_format((float)$item['base_price'], 2, ',', ' '); ?> PLN</p>
                            <p class="text-sm text-gray-400">Cena bazowa.</p>
                        </div>
                    </label>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Etap 2: Szczegóły i Opcje -->
        <div class="border-b border-gray-700 pb-6">
            <h2 class="text-xl font-semibold mb-4 text-primary">2. Wprowadź Szczegóły</h2>
            
            <div>
                <label for="length" class="block text-sm font-medium text-gray-300 mb-1">Oczekiwana Długość Materiału (np. "1-2 minuty", "całość 45 sekund")</label>
                <input type="text" name="length" id="length" required 
                       class="w-full px-4 py-2 bg-darker border border-gray-700 rounded-lg focus:ring-primary focus:border-primary transition duration-200"
                       value="<?php echo htmlspecialchars($draft['length'] ?? ''); ?>">
            </div>
            
            <div>
                <label for="description" class="block text-sm font-medium text-gray-300 mb-1">Opis Zlecenia / Wymagania Kreatywne</label>
                <textarea name="description" id="description" rows="5" required
                          class="w-full px-4 py-2 bg-darker border border-gray-700 rounded-lg focus:ring-primary focus:border-primary transition duration-200"><?php echo htmlspecialchars($draft['description'] ?? ''); ?></textarea>
                <p class="text-xs text-gray-500 mt-1">Opisz styl, cel i kluczowe elementy, które mamy uwzględnić.</p>
            </div>
        </div>

        <!-- Etap 3: Opcje Dodatkowe (Wymaga JS do dynamicznego wyświetlania, ale dla czystego PHP przyjmiemy stałe opcje lub wybierzemy pierwszy typ jako demo) -->
        <div class="border-b border-gray-700 pb-6">
            <h2 class="text-xl font-semibold mb-4 text-primary">3. Opcje Dodatkowe (Wybierz dla Marketing Wideo)</h2>
            <div class="space-y-3">
                <?php 
                $demo_options = [];
                // Użyjemy opcji z pierwszego typu jako demo, aby nie komplikować czystego PHP/JS
                if (!empty($pricing_data)) {
                    $demo_options = json_decode($pricing_data[0]['options_price'], true) ?? [];
                }
                $draft_options_keys = array_keys(json_decode($draft['options'] ?? '{}', true));

                foreach ($demo_options as $key => $price): 
                    $is_selected = in_array($key, $draft_options_keys);
                ?>
                    <label class="flex items-center space-x-3 cursor-pointer">
                        <input type="checkbox" name="options[]" value="<?php echo htmlspecialchars($key); ?>" 
                               class="h-5 w-5 text-primary bg-darker border-gray-700 rounded focus:ring-primary"
                               <?php echo $is_selected ? 'checked' : ''; ?>>
                        <span class="text-gray-300 font-medium">
                            <?php echo ucfirst(str_replace('_', ' ', $key)); ?> 
                            (<span class="text-secondary">+<?php echo number_format($price, 2, ',', ' '); ?> PLN</span>)
                        </span>
                    </label>
                <?php endforeach; ?>
            </div>
            <p class="text-xs text-gray-500 mt-4">Uwaga: W celu uproszczenia czystego PHP/HTML, powyższe opcje są stałe. W pełnej aplikacji byłyby dynamicznie ładowane na podstawie wybranego typu usługi (krok 1) za pomocą JS.</p>
        </div>

        <!-- Akcja -->
        <button type="submit" 
                class="w-full py-3 bg-primary hover:bg-primary/80 rounded-lg text-white font-semibold transition duration-200 text-lg shadow-xl shadow-primary/30">
            Przejdź do Podsumowania i Płatności
            <i class="ri-arrow-right-line ml-2"></i>
        </button>
    </form>
</div>

<?php include '../includes/footer.php'; ?>