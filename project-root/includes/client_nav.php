<?php 
// Wymagany plik auth, aby funkcja require_role działała poprawnie
require_once 'auth.php'; 
?>

<!-- Nagłówek dla Klienta (widoczny na mobile) -->
<header class="md:hidden bg-dark p-4 flex justify-between items-center shadow-lg sticky top-0 z-10">
    <a href="<?php echo BASE_URL; ?>client/order_history.php" class="text-xl font-bold gradient-text" style="font-family: 'Pacifico', cursive;">VideoMaster</a>
    <button id="sidebar-toggle" class="text-gray-400 hover:text-white focus:outline-none">
        <i class="ri-menu-line ri-xl"></i>
    </button>
</header>

<!-- Sidebar dla Klienta -->
<aside id="sidebar" class="sidebar md:sticky md:top-0 md:h-screen bg-dark w-64 p-6 shadow-2xl md:shadow-none hidden md:block absolute z-20 h-full">
    <div class="flex items-center mb-10">
        <a href="<?php echo BASE_URL; ?>client/order_history.php" class="text-2xl font-bold gradient-text" style="font-family: 'Pacifico', cursive;">VideoMaster</a>
    </div>

    <div class="space-y-4">
        <a href="<?php echo BASE_URL; ?>client/order_form.php" class="flex items-center px-4 py-3 rounded-lg text-gray-300 hover:bg-primary/20 hover:text-primary transition duration-200 <?php echo strpos($_SERVER['REQUEST_URI'], 'order_form.php') !== false ? 'bg-primary/20 text-primary' : ''; ?>">
            <i class="ri-add-box-line ri-lg mr-3"></i> Nowe Zamówienie
        </a>
        <a href="<?php echo BASE_URL; ?>client/order_history.php" class="flex items-center px-4 py-3 rounded-lg text-gray-300 hover:bg-primary/20 hover:text-primary transition duration-200 <?php echo strpos($_SERVER['REQUEST_URI'], 'order_history.php') !== false ? 'bg-primary/20 text-primary' : ''; ?>">
            <i class="ri-history-line ri-lg mr-3"></i> Historia Zamówień
        </a>
        <a href="#" class="flex items-center px-4 py-3 rounded-lg text-gray-300 hover:bg-primary/20 hover:text-primary transition duration-200">
            <i class="ri-user-settings-line ri-lg mr-3"></i> Ustawienia Konta
        </a>
    </div>

    <div class="mt-12 pt-6 border-t border-gray-700">
        <p class="text-sm text-gray-500 mb-4">Zalogowano jako: <?php echo htmlspecialchars($_SESSION['user_name']); ?></p>
        <a href="<?php echo BASE_URL; ?>logout.php" class="flex items-center px-4 py-3 rounded-lg text-red-400 hover:bg-red-400/20 transition duration-200">
            <i class="ri-logout-box-line ri-lg mr-3"></i> Wyloguj
        </a>
    </div>
</aside>

<!-- Główna zawartość -->
<main class="flex-grow p-4 md:p-8">