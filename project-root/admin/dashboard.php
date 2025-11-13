<?php
$page_title = 'Dashboard';
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';

require_role(['admin']);

$stats = [
    'total_orders' => 0,
    'in_progress' => 0,
    'total_revenue' => 0.00,
    'total_users' => 0,
    'new_orders_last_7_days' => 0,
];
$error = '';

try {
    $pdo = get_db_connection();
    
    // Liczba wszystkich zamówień
    $stmt = $pdo->query("SELECT COUNT(*) AS count FROM orders");
    $stats['total_orders'] = $stmt->fetchColumn();

    // Liczba zamówień w realizacji
    $stmt = $pdo->query("SELECT COUNT(*) AS count FROM orders WHERE status = 'in_progress'");
    $stats['in_progress'] = $stmt->fetchColumn();

    // Całkowity przychód (tylko opłacone)
    $stmt = $pdo->query("SELECT SUM(price) AS total FROM orders WHERE payment_status = 'paid'");
    $stats['total_revenue'] = (float)($stmt->fetchColumn() ?? 0.00);

    // Całkowita liczba użytkowników
    $stmt = $pdo->query("SELECT COUNT(*) AS count FROM users");
    $stats['total_users'] = $stmt->fetchColumn();

    // Nowe zamówienia z ostatnich 7 dni
    $stmt = $pdo->query("SELECT COUNT(*) AS count FROM orders WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)");
    $stats['new_orders_last_7_days'] = $stmt->fetchColumn();

} catch (\PDOException $e) {
    error_log("Błąd ładowania statystyk: " . $e->getMessage());
    $error = "Błąd serwera. Nie można załadować statystyk.";
}


include '../includes/header.php';
include '../includes/admin_nav.php'; 
?>

<script src="https://cdnjs.cloudflare.com/ajax/libs/echarts/5.5.0/echarts.min.js"></script>

<h1 class="text-3xl font-bold mb-8 text-white">Dashboard Administratora</h1>

<?php if ($error): ?>
    <div class="bg-red-900/50 border border-red-700 text-red-300 p-4 rounded-lg mb-6"><?php echo htmlspecialchars($error); ?></div>
<?php endif; ?>

<!-- Sekcja Statystyk -->
<section class="mb-10">
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
        
        <!-- Karta 1: Całkowity Przychód -->
        <div class="bg-dark p-6 rounded-xl shadow-lg border border-gray-800">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-400">Całkowity Przychód</p>
                    <p class="text-3xl font-extrabold gradient-text mt-1"><?php echo number_format($stats['total_revenue'], 2, ',', ' '); ?> PLN</p>
                </div>
                <i class="ri-bank-card-line ri-2x text-primary/70"></i>
            </div>
        </div>

        <!-- Karta 2: Zamówienia w Realizacji -->
        <div class="bg-dark p-6 rounded-xl shadow-lg border border-gray-800">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-400">W Realizacji</p>
                    <p class="text-3xl font-extrabold text-blue-400 mt-1"><?php echo $stats['in_progress']; ?></p>
                </div>
                <i class="ri-loader-4-line ri-2x text-blue-400/70"></i>
            </div>
        </div>
        
        <!-- Karta 3: Nowe Zamówienia (7 dni) -->
        <div class="bg-dark p-6 rounded-xl shadow-lg border border-gray-800">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-400">Nowe (7 dni)</p>
                    <p class="text-3xl font-extrabold text-secondary mt-1"><?php echo $stats['new_orders_last_7_days']; ?></p>
                </div>
                <i class="ri-bar-chart-line ri-2x text-secondary/70"></i>
            </div>
        </div>

        <!-- Karta 4: Łączna Liczba Użytkowników -->
        <div class="bg-dark p-6 rounded-xl shadow-lg border border-gray-800">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-400">Łącznie Użytkowników</p>
                    <p class="text-3xl font-extrabold text-gray-300 mt-1"><?php echo $stats['total_users']; ?></p>
                </div>
                <i class="ri-user-line ri-2x text-gray-500"></i>
            </div>
        </div>
    </div>
</section>

<!-- Sekcja Wykresów -->
<section>
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
        
        <!-- Wykres 1: Zakończone Projekty (Placeholder na podstawie admin.html) -->
        <div class="bg-dark p-6 rounded-xl shadow-xl border border-gray-800">
            <h2 class="text-xl font-semibold mb-4 text-white">Miesięczna Liczba Zakończonych Projektów</h2>
            <div id="finished-projects-chart" class="w-full" style="height: 300px;"></div>
        </div>

        <!-- Wykres 2: Udział Typów Projektów (Placeholder na podstawie raporty.html) -->
        <div class="bg-dark p-6 rounded-xl shadow-xl border border-gray-800">
            <h2 class="text-xl font-semibold mb-4 text-white">Udział Typów Projektów</h2>
            <div id="project-type-chart" class="w-full" style="height: 300px;"></div>
        </div>

    </div>
</section>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // --- Wykres 1: Zakończone Projekty (Bar Chart) ---
        var finishedProjectsChartDom = document.getElementById('finished-projects-chart');
        if (finishedProjectsChartDom) {
            var finishedProjectsChart = echarts.init(finishedProjectsChartDom, 'dark');
            var finishedProjectsOption = {
                tooltip: { trigger: 'axis', axisPointer: { type: 'shadow' } },
                grid: { top: 20, right: 20, bottom: 30, left: 40 },
                xAxis: {
                    type: 'category',
                    data: ['Sty', 'Lut', 'Mar', 'Kwi', 'Maj', 'Cze'],
                    axisLine: { lineStyle: { color: '#4b5563' } },
                    axisLabel: { color: '#9ca3af' }
                },
                yAxis: {
                    type: 'value',
                    axisLine: { lineStyle: { color: '#4b5563' } },
                    splitLine: { lineStyle: { color: '#374151' } },
                    axisLabel: { color: '#9ca3af' }
                },
                series: [{
                    name: 'Zakończone Projekty',
                    type: 'bar',
                    data: [50, 70, 85, 90, 110, 150],
                    itemStyle: {
                        color: new echarts.graphic.LinearGradient(
                            0, 0, 0, 1,
                            [{ offset: 0, color: '#8b5cf6' }, { offset: 1, color: '#ec4899' }] // primary do secondary
                        )
                    }
                }]
            };
            finishedProjectsChart.setOption(finishedProjectsOption);
            window.addEventListener('resize', function() { finishedProjectsChart.resize(); });
        }
        
        // --- Wykres 2: Udział Typów Projektów (Pie Chart) ---
        var projectTypeChartDom = document.getElementById('project-type-chart');
        if (projectTypeChartDom) {
            var projectTypeChart = echarts.init(projectTypeChartDom, 'dark');
            var projectTypeOption = {
                animation: true,
                tooltip: { trigger: 'item', formatter: '{a} <br/>{b}: {c} ({d}%)' },
                legend: {
                    orient: 'horizontal',
                    bottom: 0,
                    textStyle: { color: '#9ca3af' }
                },
                series: [{
                    name: 'Typ Projektu',
                    type: 'pie',
                    radius: ['40%', '70%'],
                    avoidLabelOverlap: false,
                    label: { show: false, position: 'center' },
                    emphasis: { label: { show: true, fontSize: '20', fontWeight: 'bold', color: '#fff' } },
                    labelLine: { show: false },
                    data: [
                        { value: 48, name: 'Wideo Marketing', itemStyle: { color: '#8b5cf6' } },
                        { value: 30, name: 'Wizualizacje 3D', itemStyle: { color: '#ec4899' } },
                        { value: 15, name: 'Animacje 2D', itemStyle: { color: '#3b82f6' } }, 
                        { value: 7, name: 'Inne', itemStyle: { color: '#f59e0b' } } 
                    ]
                }]
            };
            projectTypeChart.setOption(projectTypeOption);
            window.addEventListener('resize', function() { projectTypeChart.resize(); });
        }
    });
</script>

<?php include '../includes/footer.php'; ?>