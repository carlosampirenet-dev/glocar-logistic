<?php
include('config.php');
header('Content-Type: application/json');
if (!isset($_SESSION['user_id'])) { exit(); }

$user_id = $_SESSION['user_id'];
$other_id = intval($_GET['other_id'] ?? 0);

$is_typing = false;
if ($other_id > 0) {
    // On considère qu'une personne tape si son activité date de moins de 4 secondes
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM typing_status 
                           WHERE user_id = ? AND receiver_id = ? 
                           AND last_active > DATE_SUB(NOW(), INTERVAL 4 SECOND)");
    $stmt->execute([$other_id, $user_id]);
    $is_typing = (bool)$stmt->fetchColumn();
}

echo json_encode(['is_typing' => $is_typing]);