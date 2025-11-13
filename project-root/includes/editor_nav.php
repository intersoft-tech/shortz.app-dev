<?php 
require_once 'auth.php'; 
?>

<!-- Nagłówek dla Montażysty (widoczny na mobile) -->
<header class="md:hidden bg-dark/70 backdrop-blur-sm p-4 flex justify-between items-center shadow-lg sticky top-0 z-10">
    <a href="<?php echo BASE_URL; ?>editor/assigned_orders.php" class="text-xl font-bold gradient-text" style="font-family: 'Pacifico', cursive;">Panel Montażysty</a>
    <button id="sidebar-toggle" class="text-gray-400 hover:text-white focus:outline-none">
        <i class="ri-menu-line ri-xl"></i>
    </button>
</header>

<!-- Sidebar dla Montażysty -->
<aside id="sidebar" class="sidebar md:sticky md:top-0 md:h-screen bg-dark w-64 p-6 shadow-2xl md:shadow-none hidden md:block absolute z-20 h-full">
    <div class="flex items-center mb-10">
        <a href="<?php echo BASE_URL; ?>editor/assigned_orders.php" class="text-2xl font-bold gradient-text" style="font-family: 'Pacifico', cursive;">Editor Panel</a>
    </div>

    <div class="space-y-3">
        <?php
        $nav_links = [
            'assigned_orders.php' => ['icon' => 'ri-hard-drive-2-line', 'label' => 'Moje Zlecenia'],
            'submit_work.php' => ['icon' => 'ri-upload-cloud-2-line', 'label' => 'Zakończ/Prześlij'],
            'history.php' => ['icon' => 'ri-check-double-line', 'label' => 'Ukończone Zlecenia'],
        ];

        foreach ($nav_links as $file => $data):
            $is_active = strpos($_SERVER['REQUEST_URI'], $file) !== false;
            $class = $is_active ? 'bg-secondary/20 text-secondary font-semibold' : 'text-gray-300 hover:bg-gray-700 hover:text-white';
            ?>
            <a href="<?php echo BASE_URL; ?>editor/<?php echo $file; ?>" class="flex items-center px-4 py-3 rounded-lg transition duration-200 <?php echo $class; ?>">
                <i class="<?php echo $data['icon']; ?> ri-lg mr-3"></i> <?php echo $data['label']; ?>
            </a>
        <?php endforeach; ?>
    </div>

    <div class="mt-12 pt-6 border-t border-gray-700">
        <p class="text-sm text-gray-500 mb-4">Montażysta: <?php echo htmlspecialchars($_SESSION['user_name']); ?></p>
        <a href="<?php echo BASE_URL; ?>logout.php" class="flex items-center px-4 py-3 rounded-lg text-red-400 hover:bg-red-400/20 transition duration-200">
            <i class="ri-logout-box-line ri-lg mr-3"></i> Wyloguj
        </a>
    </div>
</aside>

<!-- Główna zawartość -->
<main class="flex-grow p-4 md:p-8">
    <div class="flash-messages fixed top-4 right-4 space-y-2 z-50">
        <?php if (isset($_SESSION['message'])): ?>
            <div class="flash-message bg-secondary border border-secondary-400 text-white px-4 py-3 rounded-lg shadow-xl flex items-center space-x-3 transform transition-all duration-500 ease-out">
                <i class="ri-check-line"></i>
                <span><?php echo htmlspecialchars($_SESSION['message']); ?></span>
            </div>
            <?php unset($_SESSION['message']); ?>
        <?php endif; ?>
        <?php if (isset($_SESSION['error'])): ?>
            <div class="flash-message bg-red-600 border border-red-400 text-white px-4 py-3 rounded-lg shadow-xl flex items-center space-x-3 transform transition-all duration-500 ease-out">
                <i class="ri-error-warning-line"></i>
                <span><?php echo htmlspecialchars($_SESSION['error']); ?></span>
            </div>
            <?php unset($_SESSION['error']); ?>
        <?php endif; ?>
    </div>