<?php
$page_title = 'Prześlij Gotowy Materiał';
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';

require_role(['editor']);

$current_editor_id = $_SESSION['user_id'];
$order_id = (int)($_GET['order_id'] ?? 0);
$error = '';

if ($order_id === 0) {
    $_SESSION['error'] = 'Nieprawidłowy numer zamówienia.';
    redirect('editor/assigned_orders.php');
}

try {
    $pdo = get_db_connection();
    $stmt = $pdo->prepare("
        SELECT o.*, u.email as client_email
        FROM orders o 
        JOIN users u ON o.user_id = u.id
        WHERE o.id = ? AND o.editor_id = ? 
        AND o.status IN ('in_progress', 'review')
    ");
    $stmt->execute([$order_id, $current_editor_id]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$order) {
        $_SESSION['error'] = 'Zamówienie nie istnieje, nie jest przypisane do Ciebie lub ma status Zakończone/Anulowane.';
        redirect('editor/assigned_orders.php');
    }

} catch (\PDOException $e) {
    error_log("Błąd ładowania zamówienia: " . $e->getMessage());
    $_SESSION['error'] = 'Błąd serwera. Spróbuj ponownie.';
    redirect('editor/assigned_orders.php');
}

// --- Obsługa Uploadu Plików Wynikowych ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] == 'upload_result') {
    
    if (empty($_FILES['file']['name'][0])) {
        $error = 'Nie wybrano żadnych plików do przesłania.';
    } else {
        $target_dir = UPLOADS_DIR . $order['order_folder'] . DIRECTORY_SEPARATOR . 'result' . DIRECTORY_SEPARATOR;
        $file_count = count($_FILES['file']['name']);
        $uploaded_files = 0;
        
        for ($i = 0; $i < $file_count; $i++) {
            $original_filename = $_FILES['file']['name'][$i];
            $file_tmp_name = $_FILES['file']['tmp_name'][$i];
            $file_size = $_FILES['file']['size'][$i];
            $file_error = $_FILES['file']['error'][$i];
            
            // Walidacja i bezpieczna nazwa pliku
            $safe_filename = preg_replace('/[^a-zA-Z0-9\._-]/', '_', $original_filename);
            $final_filename = time() . '_result_' . $safe_filename;
            $target_file = $target_dir . $final_filename;

            if ($file_error !== UPLOAD_ERR_OK) {
                $error .= "Błąd przesyłania pliku '{$original_filename}': Kod błędu {$file_error}. ";
                continue;
            }
            if ($file_size > 500 * 1024 * 1024) { // Max 500MB per file dla gotowych plików
                $error .= "Plik '{$original_filename}' jest za duży (max 500MB). ";
                continue;
            }
            
            if (move_uploaded_file($file_tmp_name, $target_file)) {
                try {
                    $stmt = $pdo->prepare("INSERT INTO order_files (order_id, user_id, filename, filepath, file_type) VALUES (?, ?, ?, ?, 'result')");
                    $stmt->execute([$order_id, $current_editor_id, $original_filename, 'uploads/' . $order['order_folder'] . '/result/' . $final_filename]);
                    $uploaded_files++;
                } catch (\PDOException $e) {
                    error_log("Błąd zapisu pliku wynikowego do bazy: " . $e->getMessage());
                    $error .= "Błąd zapisu pliku '{$original_filename}' do bazy danych. ";
                    if (file_exists($target_file)) unlink($target_file);
                }
            } else {
                $error .= "Błąd zapisu pliku '{$original_filename}' na serwerze. ";
            }
        }
        
        if ($uploaded_files > 0) {
            // Zmiana statusu na 'review' po przesłaniu pliku wynikowego (jeśli nie jest już 'review')
            if ($order['status'] !== 'review') {
                $old_status = $order['status'];
                $new_status = 'review';
                $update_stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?");
                $update_stmt->execute([$new_status, $order_id]);
                log_status_change($order_id, $old_status, $new_status, $current_editor_id);
                
                send_email_placeholder($order['client_email'], 
                                   'Gotowy materiał wideo do weryfikacji dla zamówienia #' . $order_id, 
                                   'Twój montaż jest gotowy! Prosimy o weryfikację w panelu klienta.');
            }
            
            $_SESSION['message'] = 'Pomyślnie przesłano ' . $uploaded_files . ' plik(ów). Status zmieniono na Weryfikacja Klienta.';
            redirect('editor/assigned_orders.php');
        } elseif (empty($error)) {
             $error = "Nie udało się przesłać żadnego pliku.";
        }
    }
}

// --- Obsługa Zakończenia Zamówienia (Admin/System może to zrobić) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] == 'complete_order') {
    if ($order['status'] !== 'review') {
        $error = 'Zamówienie musi być w statusie "Do weryfikacji", aby je zakończyć.';
    } else {
        try {
            $old_status = $order['status'];
            $new_status = 'done';
            
            $update_stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?");
            $update_stmt->execute([$new_status, $order_id]);
            log_status_change($order_id, $old_status, $new_status, $current_editor_id);
            
            send_email_placeholder($order['client_email'], 
                               'Zamówienie #' . $order_id . ' zostało zakończone!', 
                               'Twój projekt wideo został pomyślnie zakończony i zamknięty.');

            $_SESSION['message'] = 'Zamówienie #' . $order_id . ' pomyślnie zakończone i przeniesione do historii!';
            redirect('editor/assigned_orders.php');
            
        } catch (\PDOException $e) {
            error_log("Błąd finalizacji zamówienia przez montażystę: " . $e->getMessage());
            $error = 'Wystąpił błąd podczas finalizacji zamówienia.';
        }
    }
}

// Pobierz listę przesłanych plików wynikowych
$files_stmt = $pdo->prepare("SELECT * FROM order_files WHERE order_id = ? AND file_type = 'result'");
$files_stmt->execute([$order_id]);
$result_files = $files_stmt->fetchAll(PDO::FETCH_ASSOC);


include '../includes/header.php';
include '../includes/editor_nav.php'; 
?>

<h1 class="text-3xl font-bold mb-6 text-white">Prześlij Gotowy Materiał dla #<?php echo $order_id; ?></h1>

<?php if ($error): ?>
    <div class="bg-red-900/50 border border-red-700 text-red-300 p-4 rounded-lg mb-6 whitespace-pre-wrap"><?php echo htmlspecialchars($error); ?></div>
<?php endif; ?>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-8">

    <!-- Kolumna Uploadu Pliku Wynikowego -->
    <div class="bg-dark p-6 rounded-xl shadow-xl border border-gray-800">
        <h2 class="text-2xl font-semibold mb-4 text-secondary"><i class="ri-upload-cloud-line mr-2"></i> Prześlij Plik Wynikowy (.mp4/.mov)</h2>
        
        <form method="POST" action="submit_work.php?order_id=<?php echo $order_id; ?>" enctype="multipart/form-data" class="space-y-4">
            <input type="hidden" name="action" value="upload_result">
            
            <div class="border-2 border-dashed border-gray-600 rounded-lg p-6 text-center hover:border-secondary transition duration-200 cursor-pointer">
                <label for="file_upload" class="cursor-pointer block">
                    <i class="ri-movie-2-line ri-3x text-secondary mb-2"></i>
                    <p class="text-gray-300 font-semibold mb-1">Przeciągnij i upuść plik lub kliknij, aby wybrać</p>
                    <p class="text-sm text-gray-500">Maks. rozmiar pliku 500MB.</p>
                    <input type="file" name="file[]" id="file_upload" multiple class="hidden" required>
                </label>
            </div>
            
            <button type="submit" class="w-full py-3 bg-secondary hover:bg-secondary/80 rounded-lg text-white font-semibold transition duration-200 shadow-lg shadow-secondary/30">
                Prześlij i Zmień Status na 'Do Weryfikacji'
            </button>
        </form>

        <!-- Lista przesłanych plików wynikowych -->
        <div class="mt-6 pt-6 border-t border-gray-700">
            <h3 class="text-lg font-semibold mb-3 text-gray-200">Przesłane Wersje</h3>
            <?php if (!empty($result_files)): ?>
                <ul class="space-y-2 text-sm">
                    <?php foreach ($result_files as $file): ?>
                        <li class="flex justify-between items-center p-2 bg-darker rounded-lg border border-gray-700">
                            <span class="truncate pr-2" title="<?php echo htmlspecialchars($file['filename']); ?>"><i class="ri-check-fill mr-1 text-green-400"></i> <?php echo htmlspecialchars($file['filename']); ?></span>
                            <span class="text-gray-500 text-xs"><?php echo date('Y-m-d H:i', strtotime($file['uploaded_at'])); ?></span>
                            <!-- Link do pobrania (podglądu) -->
                            <a href="<?php echo BASE_URL . htmlspecialchars($file['filepath']); ?>" target="_blank" class="text-primary hover:text-secondary text-xs font-semibold ml-2">Podgląd</a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p class="text-gray-500 text-sm">Brak przesłanych plików wynikowych.</p>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Kolumna Status i Akcje -->
    <div class="bg-dark p-6 rounded-xl shadow-xl border border-gray-800 space-y-6">
        <h2 class="text-2xl font-semibold mb-4 text-primary"><i class="ri-dashboard-line mr-2"></i> Status i Finalizacja</h2>

        <div class="p-4 bg-darker rounded-lg border border-gray-700">
            <p class="text-gray-400">Aktualny Status:</p>
            <p class="text-3xl font-extrabold mt-1 <?php echo $order['status'] === 'review' ? 'text-primary' : 'text-blue-400'; ?>">
                <?php echo ORDER_STATUSES[$order['status']] ?? 'Nieznany'; ?>
            </p>
        </div>

        <!-- Przycisk do finalizacji (dostępny tylko w statusie 'review') -->
        <div class="pt-4 border-t border-gray-700">
            <h3 class="text-xl font-semibold mb-3 text-white">Finalne Zakończenie Pracy</h3>
            <p class="text-gray-400 mb-4">Użyj tej opcji tylko, gdy klient pomyślnie zaakceptował ostateczną wersję (lub zrobił to Administrator).</p>

            <form method="POST" action="submit_work.php?order_id=<?php echo $order_id; ?>">
                <input type="hidden" name="action" value="complete_order">
                <button type="submit" 
                        class="w-full py-3 bg-green-600 hover:bg-green-500 rounded-lg text-white font-semibold transition duration-200 shadow-lg shadow-green-600/30 disabled:opacity-50"
                        <?php echo $order['status'] !== 'review' ? 'disabled' : ''; ?>>
                    <i class="ri-check-double-line mr-2"></i> Oznacz jako ZAKOŃCZONE
                </button>
            </form>
            <?php if ($order['status'] !== 'review'): ?>
                 <p class="text-red-400 text-sm mt-2">Dostępne tylko w statusie: Do weryfikacji.</p>
            <?php endif; ?>
        </div>
    </div>
    
</div>

<?php include '../includes/footer.php'; ?>