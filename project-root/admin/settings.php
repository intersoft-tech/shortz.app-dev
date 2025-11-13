<?php
$page_title = 'Ustawienia i Cennik';
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';

require_role(['admin']);

$error = '';
$success = '';
$pricing_data = [];

try {
    $pdo = get_db_connection();
    
    // Pobierz cały cennik
    $stmt = $pdo->query("SELECT * FROM pricing ORDER BY type");
    $pricing_data = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (\PDOException $e) {
    error_log("Błąd ładowania cennika: " . $e->getMessage());
    $error = "Błąd serwera. Nie można załadować cennika.";
}

// Obsługa edycji i dodawania cennika
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = sanitize_input($_POST['action']);
    $type = sanitize_input($_POST['type'] ?? '');
    $base_price = filter_var($_POST['base_price'] ?? 0, FILTER_VALIDATE_FLOAT);
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    
    // Opcje dodatkowe (przekształcenie z prostych inputów do JSON)
    $option_names = $_POST['option_name'] ?? [];
    $option_prices = $_POST['option_price'] ?? [];
    $options_price = [];
    
    for ($i = 0; $i < count($option_names); $i++) {
        $name = sanitize_input($option_names[$i]);
        $price = filter_var($option_prices[$i], FILTER_VALIDATE_FLOAT);
        
        if (!empty($name) && $price !== false && $price >= 0) {
            // Użycie snake_case dla kluczy JSON
            $key = str_replace(' ', '_', strtolower($name));
            $options_price[$key] = $price;
        }
    }
    $options_json = json_encode($options_price);

    if ($base_price === false || $base_price < 0 || empty($type)) {
        $_SESSION['error'] = 'Nieprawidłowe dane bazowe cennika.';
        redirect('admin/settings.php');
    }

    try {
        if ($action === 'add') {
            $stmt = $pdo->prepare("INSERT INTO pricing (type, base_price, options_price, is_active) VALUES (?, ?, ?, ?)");
            $stmt->execute([$type, $base_price, $options_json, $is_active]);
            $_SESSION['message'] = 'Nowy typ usługi został dodany.';
            
        } elseif ($action === 'edit' && isset($_POST['id'])) {
            $id = (int)$_POST['id'];
            $stmt = $pdo->prepare("UPDATE pricing SET type = ?, base_price = ?, options_price = ?, is_active = ? WHERE id = ?");
            $stmt->execute([$type, $base_price, $options_json, $is_active, $id]);
            $_SESSION['message'] = 'Typ usługi został zaktualizowany.';
        }
        
    } catch (\PDOException $e) {
        error_log("Błąd zapisu cennika: " . $e->getMessage());
        $_SESSION['error'] = 'Błąd bazy danych: Upewnij się, że nazwa typu usługi jest unikalna.';
    }
    redirect('admin/settings.php');
}


include '../includes/header.php';
include '../includes/admin_nav.php'; 
?>

<h1 class="text-3xl font-bold mb-8 text-white">Ustawienia Systemu i Cennik</h1>

<?php if ($error): ?>
    <div class="bg-red-900/50 border border-red-700 text-red-300 p-4 rounded-lg mb-6"><?php echo htmlspecialchars($error); ?></div>
<?php endif; ?>

<!-- Sekcja Cennika -->
<section class="mb-10">
    <h2 class="text-2xl font-semibold mb-4 text-primary">Edytowalny Cennik Usług</h2>
    
    <div class="space-y-6">
        <?php foreach ($pricing_data as $item): 
            $options = json_decode($item['options_price'], true);
        ?>
            <div class="bg-dark p-6 rounded-xl shadow-xl border border-gray-800">
                <form method="POST" action="settings.php" class="space-y-4">
                    <input type="hidden" name="action" value="edit">
                    <input type="hidden" name="id" value="<?php echo $item['id']; ?>">

                    <div class="grid grid-cols-1 md:grid-cols-4 gap-4 items-end">
                        <div class="md:col-span-2">
                            <label class="block text-sm font-medium text-gray-300">Nazwa Typu Usługi</label>
                            <input type="text" name="type" required value="<?php echo htmlspecialchars($item['type']); ?>" class="w-full px-4 py-2 bg-darker border border-gray-700 rounded-lg focus:ring-primary focus:border-primary">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-300">Cena Bazowa (PLN)</label>
                            <input type="number" step="0.01" min="0" name="base_price" required value="<?php echo htmlspecialchars($item['base_price']); ?>" class="w-full px-4 py-2 bg-darker border border-gray-700 rounded-lg focus:ring-primary focus:border-primary">
                        </div>
                         <div class="flex items-center space-x-3 mb-2">
                            <input type="checkbox" name="is_active" value="1" <?php echo $item['is_active'] ? 'checked' : ''; ?> class="h-5 w-5 text-primary bg-darker border-gray-700 rounded focus:ring-primary">
                            <label class="text-sm font-medium text-gray-300">Aktywna</label>
                        </div>
                    </div>
                    
                    <!-- Opcje Dodatkowe (Edycja) -->
                    <div class="pt-4 border-t border-gray-700">
                        <h4 class="text-lg font-medium text-secondary mb-3">Opcje Dodatkowe</h4>
                        <div class="space-y-3" id="options-container-<?php echo $item['id']; ?>">
                            <?php 
                            if (!empty($options)):
                                foreach ($options as $key => $price): 
                            ?>
                                <div class="flex space-x-3 option-row">
                                    <input type="text" name="option_name[]" placeholder="Nazwa opcji (np. Kolor Korekcja)" value="<?php echo htmlspecialchars(ucfirst(str_replace('_', ' ', $key))); ?>" class="flex-grow px-3 py-2 bg-darker border border-gray-700 rounded-lg text-sm">
                                    <input type="number" step="0.01" min="0" name="option_price[]" placeholder="Cena (PLN)" value="<?php echo htmlspecialchars($price); ?>" class="w-32 px-3 py-2 bg-darker border border-gray-700 rounded-lg text-sm">
                                    <button type="button" onclick="this.closest('.option-row').remove()" class="text-red-400 hover:text-red-300 p-2"><i class="ri-delete-bin-line"></i></button>
                                </div>
                            <?php 
                                endforeach;
                            else:
                            ?>
                                <p class="text-gray-500 text-sm">Brak opcji dodatkowych.</p>
                            <?php endif; ?>
                        </div>
                        <button type="button" onclick="addOptionRow(<?php echo $item['id']; ?>)" class="mt-3 text-sm text-secondary hover:text-secondary/80 flex items-center">
                             <i class="ri-add-line mr-1"></i> Dodaj Opcję
                        </button>
                    </div>

                    <div class="text-right">
                        <button type="submit" class="py-2 px-6 bg-primary hover:bg-primary/80 text-white rounded-lg font-semibold transition duration-200">
                            Zapisz Zmiany
                        </button>
                    </div>
                </form>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<!-- Sekcja Dodawania Nowego Cennika -->
<section class="mt-10 pt-10 border-t border-gray-700">
    <h2 class="text-2xl font-semibold mb-4 text-secondary">Dodaj Nowy Typ Usługi</h2>
    <div class="bg-dark p-6 rounded-xl shadow-xl border border-secondary/50">
        <form method="POST" action="settings.php" class="space-y-4">
            <input type="hidden" name="action" value="add">

            <div class="grid grid-cols-1 md:grid-cols-4 gap-4 items-end">
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-300">Nazwa Typu Usługi</label>
                    <input type="text" name="type" required class="w-full px-4 py-2 bg-darker border border-gray-700 rounded-lg focus:ring-secondary focus:border-secondary">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-300">Cena Bazowa (PLN)</label>
                    <input type="number" step="0.01" min="0" name="base_price" required class="w-full px-4 py-2 bg-darker border border-gray-700 rounded-lg focus:ring-secondary focus:border-secondary">
                </div>
                <div class="flex items-center space-x-3 mb-2">
                    <input type="checkbox" name="is_active" value="1" checked class="h-5 w-5 text-secondary bg-darker border-gray-700 rounded focus:ring-secondary">
                    <label class="text-sm font-medium text-gray-300">Aktywna</label>
                </div>
            </div>
            
            <!-- Opcje Dodatkowe (Dodawanie) -->
            <div class="pt-4 border-t border-gray-700">
                <h4 class="text-lg font-medium text-secondary mb-3">Opcje Dodatkowe</h4>
                <div class="space-y-3" id="options-container-new">
                    <!-- Dynamicznie dodawane opcje -->
                </div>
                <button type="button" onclick="addOptionRow('new')" class="mt-3 text-sm text-secondary hover:text-secondary/80 flex items-center">
                     <i class="ri-add-line mr-1"></i> Dodaj Opcję
                </button>
            </div>

            <div class="text-right">
                <button type="submit" class="py-2 px-6 bg-secondary hover:bg-secondary/80 text-white rounded-lg font-semibold transition duration-200">
                    Dodaj Usługę
                </button>
            </div>
        </form>
    </div>
</section>

<script>
    // JavaScript do dynamicznego dodawania pól opcji dodatkowych
    function addOptionRow(id) {
        const container = document.getElementById('options-container-' + id);
        const newRow = document.createElement('div');
        newRow.className = 'flex space-x-3 option-row';
        newRow.innerHTML = `
            <input type="text" name="option_name[]" placeholder="Nazwa opcji (np. Kolor Korekcja)" class="flex-grow px-3 py-2 bg-darker border border-gray-700 rounded-lg text-sm" required>
            <input type="number" step="0.01" min="0" name="option_price[]" placeholder="Cena (PLN)" class="w-32 px-3 py-2 bg-darker border border-gray-700 rounded-lg text-sm" required>
            <button type="button" onclick="this.closest('.option-row').remove()" class="text-red-400 hover:text-red-300 p-2"><i class="ri-delete-bin-line"></i></button>
        `;
        container.appendChild(newRow);
    }
</script>

<?php include '../includes/footer.php'; ?>