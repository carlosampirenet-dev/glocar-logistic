<?php
include('config.php');

// Sécurité : seul un administrateur peut exporter les données
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit();
}

// --- Protection CSRF / Accès direct non autorisé ---
$received_token = $_GET['export_token'] ?? '';
if (!isset($_SESSION['export_token']) || $received_token !== $_SESSION['export_token']) {
    $_SESSION['admin_message'] = "Accès non autorisé à l'exportation.";
    $_SESSION['admin_message_type'] = 'error';
    header('Location: dashboard.php');
    exit();
}
unset($_SESSION['export_token']); // Le jeton est à usage unique

$filename = "commandes_glocar_" . date('Y-m-d_H-i') . ".csv";

// Configuration des headers pour forcer le téléchargement
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');

$output = fopen('php://output', 'w');

// Ajout du BOM UTF-8 pour que Excel reconnaisse les accents (ex: reçu)
fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

// Ligne d'en-tête (séparateur point-virgule pour compatibilité Excel FR)
$sql = "SELECT orders.id, users.username, orders.product_name, orders.quantity, orders.category, orders.destination, orders.price_paid, orders.status, orders.created_at 
        FROM orders 
        JOIN users ON orders.user_id = users.id";
fputcsv($output, ['ID Commande', 'Client', 'Produit', 'Quantité', 'Genre', 'Destination', 'Prix Payé', 'Statut', 'Date de création'], ';');
$start_date = $_GET['start_date'] ?? '';
$end_date = $_GET['end_date'] ?? '';
$filter_year = $_GET['filter_year'] ?? '';
$status_filter = $_GET['status_filter'] ?? '';

$params = [];
$conditions = [];

if (!empty($start_date)) {
    $conditions[] = "orders.created_at >= ?";
    $params[] = $start_date . " 00:00:00";
}
if (!empty($end_date)) {
    $conditions[] = "orders.created_at <= ?";
    $params[] = $end_date . " 23:59:59";
}
if (!empty($filter_year)) {
    $conditions[] = "YEAR(orders.created_at) = ?";
    $params[] = $filter_year;
}
if (!empty($status_filter)) {
    $conditions[] = "orders.status = ?";
    $params[] = $status_filter;
}

if ($conditions) {
    $sql .= " WHERE " . implode(" AND ", $conditions);
}

$sql .= " ORDER BY orders.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    // Formater le prix payé pour qu'Excel le reconnaisse comme monnaie
    $row['price_paid'] = number_format($row['price_paid'], 2, ',', ' ') . ' $'; // Format "1 234,56 $"
    // Convertir la date de création au format local
    $row['created_at'] = date('d/m/Y H:i:s', strtotime($row['created_at']));
    fputcsv($output, $row, ';'); 
}

fclose($output);
exit();