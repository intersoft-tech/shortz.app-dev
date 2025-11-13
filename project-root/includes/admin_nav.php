<?php 
require_once 'auth.php'; 
?>

<!-- Nagłówek dla Admina (widoczny na mobile) -->
<header class="md:hidden bg-dark/70 backdrop-blur-sm p-4 flex justify-between items-center shadow-lg sticky top-0 z-10">
    <a href="<?php echo BASE_URL; ?>admin/dashboard.php" class="text-xl font-bold gradient-text" style="font-family: 'Pacifico', cursive;">Admin Panel</a>
    <button id="sidebar-toggle" class="text-gray-400 hover:text-white focus:outline-none">
        <i class="ri-menu-line ri-xl"></i>
    </button>
</header>

<!-- Sidebar dla Administratora -->
<aside id="sidebar" class="sidebar md:sticky md:top-0 md:h-screen bg-dark w-64 p-6 shadow-2xl md:shadow-none hidden md:block absolute z-20 h-full">
    <div class="flex items-center mb-10">
        <a href="<?php echo BASE_URL; ?>admin/dashboard.php" class="text-2xl font-bold gradient-text" style="font-family: 'Pacifico', cursive;">Shortz.app</a>
    </div>

    <div class="space-y-3">
        <?php
        $nav_links = [
            'dashboard.php' => ['icon' => 'ri-dashboard-line', 'label' => 'Dashboard'],
            'orders.php' => ['icon' => 'ri-box-3-line', 'label' => 'Zamówienia'],
            'manage_users.php' => ['icon' => 'ri-group-line', 'label' => 'Użytkownicy'],
            'settings.php' => ['icon' => 'ri-settings-4-line', 'label' => 'Ustawienia (Cennik)'],
        ];

        foreach ($nav_links as $file => $data):
            $is_active = strpos($_SERVER['REQUEST_URI'], $file) !== false;
            $class = $is_active ? 'bg-primary/20 text-primary font-semibold' : 'text-gray-300 hover:bg-gray-700 hover:text-white';
            ?>
            <a href="<?php echo BASE_URL; ?>admin/<?php echo $file; ?>" class="flex items-center px-4 py-3 rounded-lg transition duration-200 <?php echo $class; ?>">
                <i class="<?php echo $data['icon']; ?> ri-lg mr-3"></i> <?php echo $data['label']; ?>
            </a>
        <?php endforeach; ?>
    </div>

    <div class="mt-12 pt-6 border-t border-gray-700">
        <p class="text-sm text-gray-500 mb-4">Admin: <?php echo htmlspecialchars($_SESSION['user_name']); ?></p>
        <a href="<?php echo BASE_URL; ?>logout.php" class="flex items-center px-4 py-3 rounded-lg text-red-400 hover:bg-red-400/20 transition duration-200">
            <i class="ri-logout-box-line ri-lg mr-3"></i> Wyloguj
        </a>
    </div>
</aside>

<!-- Główna zawartość -->
<main class="flex-grow p-4 md:p-8">
    <div class="flash-messages fixed top-4 right-4 space-y-2 z-50">
        <?php if (isset($_SESSION['message'])): ?>
            <div class="flash-message bg-primary border border-primary-400 text-white px-4 py-3 rounded-lg shadow-xl flex items-center space-x-3 transform transition-all duration-500 ease-out">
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