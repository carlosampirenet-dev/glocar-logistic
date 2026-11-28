<?php
include('config.php');
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['unread_count' => 0]);
    exit();
}

$user_id = $_SESSION['user_id'];

$stmt = $pdo->prepare("SELECT 
        (SELECT COUNT(*) FROM messages WHERE receiver_id = u.id AND is_read_by_receiver = 0) as unread_count, 
        u.push_enabled, 
        u.sound_enabled 
    FROM users u 
    WHERE u.id = ?");
$stmt->execute([$user_id]);
$data = $stmt->fetch(PDO::FETCH_ASSOC);

// Si c'est un admin, on compte aussi les paiements en attente de validation
$payment_waiting = 0;
if ($_SESSION['role'] === 'admin') {
    $stmt_pay = $pdo->query("SELECT COUNT(*) FROM orders WHERE payment_client_confirmed = 1 AND status = 'en cours'");
    $payment_waiting = (int)$stmt_pay->fetchColumn();
}

echo json_encode([
    'unread_count' => (int)$data['unread_count'],
    'payment_waiting_count' => $payment_waiting,
    'push_enabled' => (bool)$data['push_enabled'],
    'sound_enabled' => (bool)$data['sound_enabled']
]);