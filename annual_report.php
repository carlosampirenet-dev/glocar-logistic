<?php
include('config.php');
include('header.php');

// Sécurité : Seul un administrateur peut accéder à cette page
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: index.php');
    exit();
}

$selected_year = $_GET['year'] ?? date('Y'); // Année par défaut : année actuelle

// --- Récupération des données pour le rapport ---
$report_data = [];
$start_date = $selected_year . "-01-01 00:00:00";
$end_date = $selected_year . "-12-31 23:59:59";
$params = [$start_date, $end_date];

try {
    // 1. Total des commandes et revenus pour l'année
    $stmt_total = $pdo->prepare("SELECT COUNT(id) as total_orders, SUM(price_paid) as total_revenue FROM orders WHERE created_at >= ? AND created_at <= ?");
    $stmt_total->execute($params);
    $report_data['totals'] = $stmt_total->fetch(PDO::FETCH_ASSOC);

    // 2. Commandes et revenus par destination
    $stmt_dest = $pdo->prepare("SELECT destination, COUNT(id) as orders_count, SUM(price_paid) as revenue FROM orders WHERE created_at >= ? AND created_at <= ? GROUP BY destination");
    $stmt_dest->execute($params);
    $report_data['destination_summary'] = $stmt_dest->fetchAll(PDO::FETCH_ASSOC);

    // 3. Commandes et revenus par catégorie
    $stmt_cat = $pdo->prepare("SELECT category, COUNT(id) as orders_count, SUM(price_paid) as revenue FROM orders WHERE created_at >= ? AND created_at <= ? GROUP BY category ORDER BY revenue DESC");
    $stmt_cat->execute($params);
    $report_data['category_summary'] = $stmt_cat->fetchAll(PDO::FETCH_ASSOC);

    // 4. Revenus mensuels
    $stmt_monthly = $pdo->prepare("SELECT DATE_FORMAT(created_at, '%Y-%m') as month, SUM(price_paid) as revenue FROM orders WHERE created_at >= ? AND created_at <= ? GROUP BY month ORDER BY month ASC");
    $stmt_monthly->execute($params);
    $report_data['monthly_revenue'] = $stmt_monthly->fetchAll(PDO::FETCH_ASSOC);

    // 5. Récupérer toutes les années disponibles pour le filtre
    $years_stmt = $pdo->query("SELECT DISTINCT YEAR(created_at) as year FROM orders WHERE created_at IS NOT NULL ORDER BY year DESC");
    $available_years = $years_stmt->fetchAll(PDO::FETCH_COLUMN);

} catch (PDOException $e) {
    error_log("Erreur lors de la récupération des données du rapport annuel: " . $e->getMessage());
    $report_data = []; // Vider les données en cas d'erreur
    $message = "Une erreur est survenue lors de la récupération des données du rapport.";
    $message_type = "error";
}

// Préparer les données pour le graphique mensuel (pour Chart.js)
$chart_months = [];
$chart_revenues = [];
if (!empty($report_data['monthly_revenue'])) {
    foreach ($report_data['monthly_revenue'] as $item) {
        $chart_months[] = date('M Y', strtotime($item['month'])); // Format "Jan 2024"
        $chart_revenues[] = $item['revenue'];
    }
}

?>

<div class="animate" style="max-width: 1200px; margin: 40px auto;">
    <div class="card">
        <h2 style="margin-bottom: 10px;"><i class="fa-solid fa-chart-line"></i> Rapport Annuel de Performance</h2>
        <p style="color: var(--text-color-secondary); margin-bottom: 25px;">Analyse détaillée des flux logistiques et financiers pour l'exercice <?php echo $selected_year; ?>.</p>

        <?php if (isset($message)): ?>
            <div style="background: <?php echo ($message_type === 'success') ? 'rgba(52, 199, 89, 0.1)' : 'rgba(255, 59, 48, 0.1)'; ?>; color: <?php echo ($message_type === 'success') ? '#34c759' : 'var(--ios-red)'; ?>; padding: 15px; border-radius: 12px; margin-bottom: 20px;">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <!-- Filtre par année et bouton d'export PDF -->
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; flex-wrap: wrap; gap: 15px;">
            <form method="GET" action="annual_report.php" style="display: flex; gap: 10px; align-items: center;">
                <label for="year_filter" style="color: var(--text-color-secondary);">Année :</label>
                <select name="year" id="year_filter" onchange="this.form.submit()" style="padding: 8px; border-radius: var(--border-radius-sm); border: 1px solid var(--border-color); background: var(--ios-bg-secondary); font-size: 15px;">
                    <?php foreach ($available_years as $year_option): ?>
                        <option value="<?php echo $year_option; ?>" <?php echo ($year_option == $selected_year) ? 'selected' : ''; ?>><?php echo $year_option; ?></option>
                    <?php endforeach; ?>
                </select>
            </form>
            <div style="display: flex; gap: 10px;">
                <button onclick="window.print()" class="btn" style="background-color: var(--text-color-secondary);"><i class="fa-solid fa-print"></i> Imprimer</button>
                <form id="exportPdfForm" method="POST" action="generate_annual_report_pdf.php?year=<?php echo htmlspecialchars($selected_year); ?>" target="_blank" style="display: none;">
                    <input type="hidden" name="chart_monthly" id="chartDataMonthly">
                    <input type="hidden" name="chart_destination" id="chartDataDestination">
                    <input type="hidden" name="is_full_export" value="1">
                </form>
                <button type="button" id="btnExportPDF" class="btn btn-pdf" style="background-color: #5856d6;"><i class="fa-solid fa-file-pdf"></i> Exporter en PDF</button>
            </div>
        </div>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px;">
            <div class="card" style="text-align: center; padding: 25px; border-left: 5px solid var(--ios-blue);">
                <h4 style="color: var(--text-color-secondary); font-size: 13px; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 10px;">Volume de Commandes</h4>
                <p style="font-size: 2.2rem; font-weight: 800; margin: 0;"><?php echo number_format($report_data['totals']['total_orders'] ?? 0, 0, '.', ' '); ?></p>
            </div>
            <div class="card" style="text-align: center; padding: 25px; border-left: 5px solid #34c759;">
                <h4 style="color: var(--text-color-secondary); font-size: 13px; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 10px;">Chiffre d'Affaires Global</h4>
                <p style="font-size: 2.2rem; font-weight: 800; margin: 0; color: #34c759;"><?php echo number_format($report_data['totals']['total_revenue'] ?? 0, 2, '.', ' '); ?> $</p>
            </div>
        </div>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 20px; margin-bottom: 30px;">
            <div class="card">
                <h4>Revenus Mensuels</h4>
                <canvas id="monthlyRevenueReportChart"></canvas>
            </div>
            <div class="card">
                <h4>Revenus par Destination</h4>
                <canvas id="destinationRevenueReportChart"></canvas>
            </div>
        </div>

        <div class="card" style="margin-bottom: 30px;">
            <h4>Répartition par Catégorie</h4>
            <table style="width: 100%; border-collapse: collapse; margin-top: 15px;">
                <thead>
                    <tr style="background-color: var(--ios-bg); text-align: left;">
                        <th style="padding: 10px; border-bottom: 1px solid var(--border-color);">Catégorie</th>
                        <th style="padding: 10px; border-bottom: 1px solid var(--border-color);">Commandes</th>
                        <th style="padding: 10px; border-bottom: 1px solid var(--border-color);">Revenus ($)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($report_data['category_summary'])): ?>
                        <?php foreach ($report_data['category_summary'] as $cat): ?>
                            <tr>
                                <td style="padding: 8px; border-bottom: 1px solid var(--border-color);"><?php echo htmlspecialchars($cat['category']); ?></td>
                                <td style="padding: 8px; border-bottom: 1px solid var(--border-color);"><?php echo $cat['orders_count']; ?></td>
                                <td style="padding: 8px; border-bottom: 1px solid var(--border-color);"><?php echo number_format($cat['revenue'], 2); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="3" style="padding: 8px; text-align: center; color: var(--text-color-secondary);">Aucune donnée par catégorie pour cette année.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Graphique des revenus mensuels
    const monthlyCtx = document.getElementById('monthlyRevenueReportChart').getContext('2d');
    new Chart(monthlyCtx, {
        type: 'line',
        data: {
            labels: <?php echo json_encode($chart_months); ?>,
            datasets: [{
                label: 'Revenus Mensuels ($)',
                data: <?php echo json_encode($chart_revenues); ?>,
                borderColor: '#007aff',
                backgroundColor: 'rgba(0, 122, 255, 0.1)',
                borderWidth: 3,
                fill: true,
                tension: 0.4,
                pointRadius: 5,
                pointBackgroundColor: '#007aff'
            }]
        },
        options: {
            responsive: true,
            scales: { y: { beginAtZero: true } }
        }
    });

    <?php 
    $bukavu_revenue = 0; $goma_revenue = 0;
    foreach($report_data['destination_summary'] as $ds) {
        if($ds['destination'] === 'Bukavu') $bukavu_revenue = $ds['revenue'];
        if($ds['destination'] === 'Goma') $goma_revenue = $ds['revenue'];
    }
    ?>
    const destRevCtx = document.getElementById('destinationRevenueReportChart').getContext('2d');
    new Chart(destRevCtx, {
        type: 'bar',
        data: {
            labels: ['Bukavu', 'Goma'],
            datasets: [{
                label: 'Revenus ($)',
                data: [<?php echo (float)$bukavu_revenue; ?>, <?php echo (float)$goma_revenue; ?>],
                backgroundColor: ['#007aff', '#34c759'],
                borderRadius: 8
            }]
        },
        options: { 
            responsive: true,
            plugins: { legend: { display: false } },
            scales: { y: { beginAtZero: true } }
        }
    });

    // Gestionnaire pour l'exportation PDF avec images
    document.getElementById('btnExportPDF').addEventListener('click', function() {
        const btn = this;
        const originalContent = btn.innerHTML;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Capture...';
        
        // Conversion des canvas en images Base64
        document.getElementById('chartDataMonthly').value = document.getElementById('monthlyRevenueReportChart').toDataURL('image/png');
        document.getElementById('chartDataDestination').value = document.getElementById('destinationRevenueReportChart').toDataURL('image/png');
        
        document.getElementById('exportPdfForm').submit();
        
        setTimeout(() => { btn.innerHTML = originalContent; }, 2000);
    });
});
</script>

<?php include('footer.php'); ?>