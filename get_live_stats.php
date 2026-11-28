<?php
include('config.php');
header('Content-Type: application/json');

// Récupération des statistiques fraîches
$stmt_all = $pdo->query("SELECT COUNT(*) FROM orders");
$total_all_orders = $stmt_all->fetchColumn() ?: 0;

$stmt_delivered = $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'reçu'");
$total_delivered = $stmt_delivered->fetchColumn() ?: 0;

$stmt_transit = $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'en cours'");
$total_transit = $stmt_transit->fetchColumn() ?: 0;

$stmt_quantity = $pdo->query("SELECT SUM(quantity) FROM orders");
$total_quantity = $stmt_quantity->fetchColumn() ?: 0;

echo json_encode([
    'total_all_orders' => (int)$total_all_orders,
    'total_delivered' => (int)$total_delivered,
    'total_transit' => (int)$total_transit,
    'total_quantity' => (int)$total_quantity
]);