<?php
require_once 'includes/auth.php';

if (is_logged_in()) {
    $role = get_user_role();
    if ($role === 'admin') redirect('admin/dashboard.php');
    if ($role === 'editor') redirect('editor/assigned_orders.php');
    redirect('client/order_history.php');
}

$page_title = 'Profesjonalny Montaż Wideo';

// Ładujemy szablon z pierwszego załącznika (Marketing SaaS Homepage Template.html) i dostosowujemy
ob_start();
?>

<div class="bg-darker text-white min-h-screen">
    <header class="p-6 md:p-8 flex justify-between items-center bg-dark/70 backdrop-blur-sm shadow-xl sticky top-0 z-50 border-b border-gray-800">
        <a href="<?php echo BASE_URL; ?>" class="text-3xl font-bold gradient-text" style="font-family: 'Pacifico', cursive;">VideoMaster</a>
        <nav class="hidden md:flex space-x-6">
            <a href="#services" class="text-gray-300 hover:text-primary transition duration-200">Usługi</a>
            <a href="#pricing" class="text-gray-300 hover:text-primary transition duration-200">Cennik</a>
            <a href="#contact" class="text-gray-300 hover:text-primary transition duration-200">Kontakt</a>
        </nav>
        <div class="space-x-4">
            <a href="<?php echo BASE_URL; ?>login.php" class="py-2 px-4 rounded-lg text-sm font-semibold text-white bg-primary/20 hover:bg-primary/30 transition duration-200 border border-primary">Zaloguj się</a>
            <a href="<?php echo BASE_URL; ?>register.php" class="py-2 px-4 rounded-lg text-sm font-semibold text-white bg-primary hover:bg-primary/80 transition duration-200 shadow-lg shadow-primary/30">Zacznij Projekt</a>
        </div>
    </header>

    <!-- Sekcja Hero -->
    <section class="py-20 md:py-32 text-center relative overflow-hidden">
        <div class="absolute inset-0 opacity-10 bg-no-repeat bg-center" style="background-image: url('data:image/svg+xml;utf8,<svg xmlns=\"http://www.w3.org/2000/svg\" viewBox=\"0 0 100 100\"><circle cx=\"50\" cy=\"50\" r=\"40\" fill=\"none\" stroke=\"%238b5cf6\" stroke-width=\"1\" stroke-opacity=\"0.5\"/><polygon points=\"50,10 90,50 50,90 10,50\" fill=\"none\" stroke=\"%23ec4899\" stroke-width=\"1\" stroke-opacity=\"0.5\"/></svg>'); background-size: 50%;"></div>
        <div class="container mx-auto px-4 relative z-10">
            <h1 class="text-5xl md:text-7xl font-extrabold mb-6 leading-tight">
                Twoja wizja, nasz <span class="gradient-text">profesjonalny montaż</span>.
            </h1>
            <p class="text-xl text-gray-400 mb-10 max-w-3xl mx-auto">
                Specjalizujemy się w szybkim i precyzyjnym montażu wideo dla marketingu, YouTube i animacji 2D/3D. Złóż zamówienie i otrzymaj gotowy materiał.
            </p>
            <a href="<?php echo BASE_URL; ?>register.php" class="inline-flex items-center justify-center px-10 py-4 border-2 border-primary text-base font-semibold rounded-lg text-white bg-primary hover:bg-primary/80 transition duration-300 shadow-xl shadow-primary/30 transform hover:scale-105">
                <i class="ri-rocket-line mr-2"></i> Rozpocznij Projekt Teraz
            </a>
            <p class="mt-4 text-sm text-gray-500">
                Zaufaj ekspertom. Zarejestruj się w 30 sekund.
            </p>
        </div>
    </section>

    <!-- Sekcja Usługi -->
    <section id="services" class="py-20 bg-dark border-t border-b border-gray-800">
        <div class="container mx-auto px-4">
            <h2 class="text-4xl font-bold text-center mb-16">Nasze Główne Usługi</h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                <!-- Karta 1 -->
                <div class="p-6 bg-darker rounded-xl shadow-lg border border-gray-700 hover:shadow-primary/20 transition duration-300 transform hover:-translate-y-1">
                    <div class="text-4xl gradient-text mb-4"><i class="ri-tv-line"></i></div>
                    <h3 class="text-2xl font-semibold mb-3">Wideo Marketing</h3>
                    <p class="text-gray-400">Twórz skuteczne reklamy i klipy promocyjne z myślą o konwersji. Optymalizacja pod platformy społecznościowe.</p>
                </div>
                <!-- Karta 2 -->
                <div class="p-6 bg-darker rounded-xl shadow-lg border border-gray-700 hover:shadow-secondary/20 transition duration-300 transform hover:-translate-y-1">
                    <div class="text-4xl gradient-text mb-4"><i class="ri-youtube-line"></i></div>
                    <h3 class="text-2xl font-semibold mb-3">Vlog & YouTube</h3>
                    <p class="text-gray-400">Szybki i dynamiczny montaż długich materiałów, dodawanie animacji tekstu, przejść i muzyki.</p>
                </div>
                <!-- Karta 3 -->
                <div class="p-6 bg-darker rounded-xl shadow-lg border border-gray-700 hover:shadow-primary/20 transition duration-300 transform hover:-translate-y-1">
                    <div class="text-4xl gradient-text mb-4"><i class="ri-cube-line"></i></div>
                    <h3 class="text-2xl font-semibold mb-3">Animacje 2D/3D</h3>
                    <p class="text-gray-400">Montaż i postprodukcja animacji, w tym color grading i finalny sound design.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Sekcja Kontakt -->
    <section id="contact" class="py-20">
        <div class="container mx-auto px-4 text-center">
            <h2 class="text-4xl font-bold mb-4">Gotowy, aby zacząć?</h2>
            <p class="text-xl text-gray-400 mb-10">Skontaktuj się z nami lub złóż zamówienie bezpośrednio w panelu klienta.</p>
            <a href="<?php echo BASE_URL; ?>register.php" class="inline-flex items-center justify-center px-8 py-3 text-base font-semibold rounded-lg text-white bg-secondary hover:bg-secondary/80 transition duration-300 shadow-xl shadow-secondary/30">
                <i class="ri-file-text-line mr-2"></i> Złóż Zamówienie
            </a>
        </div>
    </section>

    <!-- Stopka -->
    <footer class="bg-dark p-6 md:p-10 border-t border-gray-800">
        <div class="container mx-auto px-4 text-center text-gray-500 text-sm">
            &copy; <?php echo date('Y'); ?> VideoMaster. Wszystkie prawa zastrzeżone. Projekt zrealizowany w czystym PHP.
        </div>
    </footer>
</div>

<?php
$content = ob_get_clean();

// Ponieważ index.php jest kompletnym szablonem lądowania, nie używamy standardowego header/footer,
// tylko renderujemy całość. Użyjemy jednak konfiguracji Tailwind z header.php.

$page_title = 'Strona Główna';
require_once 'includes/config.php';
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?> - VideoMaster</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&family=Pacifico&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/remixicon/4.6.0/remixicon.min.css" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com/3.4.16"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: '#8b5cf6', // Fiolet
                        secondary: '#ec4899', // Róż
                        dark: '#111827',
                        darker: '#030712'
                    },
                    borderRadius: {
                        DEFAULT: '8px'
                    }
                }
            }
        }
    </script>
    <style>
        body { font-family: 'Inter', sans-serif; }
        .gradient-text {
            background: linear-gradient(90deg, #8b5cf6, #ec4899);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }
    </style>
</head>
<body>
<?php echo $content; ?>
</body>
</html>