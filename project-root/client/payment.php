<?php
$page_title = 'Płatność i Upload';
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';

require_role(['client']);

$current_user_id = $_SESSION['user_id'];
$order_id = (int)($_GET['order_id'] ?? 0);
$error = '';
$success = '';

if ($order_id === 0) {
    $_SESSION['error'] = 'Nieprawidłowy numer zamówienia.';
    redirect('client/order_history.php');
}

try {
    $pdo = get_db_connection();
    $stmt = $pdo->prepare("SELECT id, user_id, price, status, payment_status, order_folder FROM orders WHERE id = ? AND user_id = ?");
    $stmt->execute([$order_id, $current_user_id]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$order) {
        $_SESSION['error'] = 'Zamówienie nie istnieje lub nie masz do niego dostępu.';
        redirect('client/order_history.php');
    }

} catch (\PDOException $e) {
    error_log("Błąd ładowania zamówienia: " . $e->getMessage());
    $_SESSION['error'] = 'Błąd serwera. Spróbuj ponownie.';
    redirect('client/order_history.php');
}

// --- Obsługa Płatności (Placeholder) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] == 'pay' && $order['payment_status'] === 'unpaid') {
    // W rzeczywistości byłaby tu integracja z API płatności (np. Stripe/Przelewy24)
    
    try {
        $old_status = $order['status'];
        
        $pdo->beginTransaction();
        
        // Zmień status płatności i status zamówienia na 'paid'
        $update_stmt = $pdo->prepare("UPDATE orders SET payment_status = 'paid', status = 'paid' WHERE id = ?");
        $update_stmt->execute([$order_id]);

        // Logowanie zmiany statusu
        log_status_change($order_id, $old_status, 'paid', $current_user_id);

        $pdo->commit();

        send_email_placeholder($order['user_email'] ?? 'klient@example.com', 
                               'Potwierdzenie płatności za zamówienie #' . $order_id, 
                               'Twoja płatność została zaksięgowana. Przystąp do uploadu materiałów.');

        $_SESSION['message'] = 'Płatność (Placeholder) pomyślnie zrealizowana. Możesz teraz przesłać swoje materiały źródłowe!';
        redirect('client/payment.php?order_id=' . $order_id);
        
    } catch (\PDOException $e) {
        $pdo->rollBack();
        error_log("Błąd płatności: " . $e->getMessage());
        $error = 'Wystąpił błąd podczas finalizacji płatności.';
    }
}

// --- Obsługa Uploadu Plików ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] == 'upload' && $order['payment_status'] === 'paid') {
    
    if (empty($_FILES['file']['name'][0])) {
        $error = 'Nie wybrano żadnych plików do przesłania.';
    } else {
        $target_dir = UPLOADS_DIR . $order['order_folder'] . DIRECTORY_SEPARATOR . 'source' . DIRECTORY_SEPARATOR;
        $file_count = count($_FILES['file']['name']);
        $uploaded_files = 0;
        
        for ($i = 0; $i < $file_count; $i++) {
            $original_filename = $_FILES['file']['name'][$i];
            $file_tmp_name = $_FILES['file']['tmp_name'][$i];
            $file_size = $_FILES['file']['size'][$i];
            $file_error = $_FILES['file']['error'][$i];
            
            // Walidacja i bezpieczna nazwa pliku
            $safe_filename = preg_replace('/[^a-zA-Z0-9\._-]/', '_', $original_filename);
            $final_filename = time() . '_' . $safe_filename;
            $target_file = $target_dir . $final_filename;

            if ($file_error !== UPLOAD_ERR_OK) {
                $error .= "Błąd przesyłania pliku '{$original_filename}': Kod błędu {$file_error}. ";
                continue;
            }

            // Sprawdzenie rozmiaru (max 100MB per file)
            if ($file_size > 100 * 1024 * 1024) { 
                $error .= "Plik '{$original_filename}' jest za duży (max 100MB). ";
                continue;
            }
            
            if (move_uploaded_file($file_tmp_name, $target_file)) {
                try {
                    $stmt = $pdo->prepare("INSERT INTO order_files (order_id, user_id, filename, filepath, file_type) VALUES (?, ?, ?, ?, 'source')");
                    $stmt->execute([$order_id, $current_user_id, $original_filename, 'uploads/' . $order['order_folder'] . '/source/' . $final_filename]);
                    $uploaded_files++;
                } catch (\PDOException $e) {
                    error_log("Błąd zapisu pliku do bazy: " . $e->getMessage());
                    $error .= "Błąd zapisu pliku '{$original_filename}' do bazy danych. ";
                    // Usuń plik z serwera, jeśli zapis do bazy się nie powiódł
                    if (file_exists($target_file)) unlink($target_file);
                }
            } else {
                $error .= "Błąd zapisu pliku '{$original_filename}' na serwerze. ";
            }
        }
        
        if ($uploaded_files > 0) {
            $_SESSION['message'] = 'Pomyślnie przesłano ' . $uploaded_files . ' plik(ów). Oczekujemy na przydzielenie montażysty.';
            // Opcjonalnie: Zmiana statusu na 'paid' jeśli jeszcze nie jest, ale powinna być już zrobiona przez płatność
            // $order['status'] jest aktualizowany w ramach przeładowania strony.
            redirect('client/order_history.php?order_id=' . $order_id);
        } elseif (empty($error)) {
             $error = "Nie udało się przesłać żadnego pliku.";
        }
    }
}

// Ponowne załadowanie danych po operacjach
$files_stmt = $pdo->prepare("SELECT * FROM order_files WHERE order_id = ? AND file_type = 'source'");
$files_stmt->execute([$order_id]);
$source_files = $files_stmt->fetchAll(PDO::FETCH_ASSOC);

$result_files_stmt = $pdo->prepare("SELECT * FROM order_files WHERE order_id = ? AND file_type = 'result'");
$result_files_stmt->execute([$order_id]);
$result_files = $result_files_stmt->fetchAll(PDO::FETCH_ASSOC);


include '../includes/header.php';
include '../includes/client_nav.php'; 
?>

<h1 class="text-3xl font-bold mb-6 text-white">Płatność i Przesyłanie Materiałów #<?php echo $order_id; ?></h1>

<?php if ($error): ?>
    <div class="bg-red-900/50 border border-red-700 text-red-300 p-4 rounded-lg mb-6 whitespace-pre-wrap"><?php echo htmlspecialchars($error); ?></div>
<?php endif; ?>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-8">

    <!-- Kolumna Płatności -->
    <div class="bg-dark p-6 rounded-xl shadow-xl border border-gray-800">
        <h2 class="text-2xl font-semibold mb-4 text-primary"><i class="ri-wallet-line mr-2"></i> Status Płatności</h2>
        
        <?php if ($order['payment_status'] === 'unpaid'): ?>
            <p class="text-xl text-red-400 font-bold mb-6">OCZEKUJE NA PŁATNOŚĆ</p>
            <p class="text-gray-300 mb-6">Kwota do zapłaty: <span class="text-2xl font-extrabold gradient-text"><?php echo number_format($order['price'], 2, ',', ' '); ?> PLN</span></p>
            
            <div class="bg-darker p-4 rounded-lg border border-gray-700 space-y-3">
                <p class="font-semibold text-gray-200">Symulacja płatności (Placeholder)</p>
                <form method="POST" action="payment.php?order_id=<?php echo $order_id; ?>">
                    <input type="hidden" name="action" value="pay">
                    <button type="submit" class="w-full py-3 bg-green-600 hover:bg-green-500 rounded-lg text-white font-semibold transition duration-200">
                        Zrealizuj Płatność (Symulacja)
                    </button>
                </form>
            </div>
            
        <?php else: ?>
            <p class="text-xl text-green-400 font-bold mb-6">PŁATNOŚĆ ZAKSIĘGOWANA <i class="ri-check-circle-line ml-1"></i></p>
            <p class="text-gray-400">Możesz teraz przejść do przesyłania materiałów źródłowych w panelu obok.</p>
        <?php endif; ?>
    </div>

    <!-- Kolumna Uploadu -->
    <div class="bg-dark p-6 rounded-xl shadow-xl border border-gray-800">
        <h2 class="text-2xl font-semibold mb-4 text-primary"><i class="ri-upload-cloud-line mr-2"></i> Przesyłanie Materiałów Źródłowych</h2>
        
        <?php if ($order['payment_status'] !== 'paid'): ?>
            <div class="p-4 bg-gray-800 rounded-lg text-gray-400">
                <i class="ri-lock-line mr-1"></i> Upload dostępny po zaksięgowaniu płatności.
            </div>
        <?php else: ?>
            <form method="POST" action="payment.php?order_id=<?php echo $order_id; ?>" enctype="multipart/form-data" class="space-y-4">
                <input type="hidden" name="action" value="upload">
                
                <div class="border-2 border-dashed border-gray-600 rounded-lg p-6 text-center hover:border-primary transition duration-200 cursor-pointer">
                    <label for="file_upload" class="cursor-pointer block">
                        <i class="ri-file-upload-line ri-3x text-primary mb-2"></i>
                        <p class="text-gray-300 font-semibold mb-1">Przeciągnij i upuść pliki lub kliknij, aby wybrać</p>
                        <p class="text-sm text-gray-500">Maks. rozmiar pliku 100MB. Obsługujemy: wideo, zdjęcia, skrypty.</p>
                        <input type="file" name="file[]" id="file_upload" multiple class="hidden" required>
                    </label>
                </div>
                
                <button type="submit" class="w-full py-3 bg-secondary hover:bg-secondary/80 rounded-lg text-white font-semibold transition duration-200">
                    Prześlij Pliki
                </button>
            </form>
        <?php endif; ?>

        <!-- Lista przesłanych plików -->
        <div class="mt-6 pt-6 border-t border-gray-700">
            <h3 class="text-lg font-semibold mb-3 text-gray-200">Przesłane Materiały Źródłowe (<?php echo count($source_files); ?>)</h3>
            <?php if (!empty($source_files)): ?>
                <ul class="space-y-2 text-sm">
                    <?php foreach ($source_files as $file): ?>
                        <li class="flex justify-between items-center p-2 bg-darker rounded-lg border border-gray-700">
                            <span class="truncate pr-2" title="<?php echo htmlspecialchars($file['filename']); ?>"><i class="ri-file-line mr-1 text-primary"></i> <?php echo htmlspecialchars($file['filename']); ?></span>
                            <span class="text-gray-500 text-xs"><?php echo date('Y-m-d', strtotime($file['uploaded_at'])); ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p class="text-gray-500 text-sm">Brak przesłanych materiałów źródłowych.</p>
            <?php endif; ?>
        </div>
        
        <!-- Pliki Wynikowe -->
        <div class="mt-6 pt-6 border-t border-gray-700">
            <h3 class="text-lg font-semibold mb-3 text-gray-200">Pliki Wynikowe Montażysty (<?php echo count($result_files); ?>)</h3>
            <?php if (!empty($result_files)): ?>
                <ul class="space-y-2 text-sm">
                    <?php foreach ($result_files as $file): ?>
                        <li class="flex justify-between items-center p-2 bg-darker rounded-lg border border-gray-700">
                            <span class="truncate pr-2 text-green-400" title="<?php echo htmlspecialchars($file['filename']); ?>"><i class="ri-download-line mr-1"></i> <?php echo htmlspecialchars($file['filename']); ?></span>
                            <a href="<?php echo BASE_URL . htmlspecialchars($file['filepath']); ?>" download class="text-primary hover:text-secondary text-xs font-semibold ml-2">Pobierz</a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p class="text-gray-500 text-sm">Montażysta nie przesłał jeszcze gotowych plików.</p>
            <?php endif; ?>
        </div>
    </div>
    
</div>

<?php include '../includes/footer.php'; ?>