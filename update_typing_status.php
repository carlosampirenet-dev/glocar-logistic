<?php
include('config.php');
if (!isset($_SESSION['user_id'])) { exit(); }

$user_id = $_SESSION['user_id'];
$receiver_id = intval($_POST['receiver_id'] ?? 0);

if ($receiver_id > 0) {
    // On met à jour l'activité de frappe. 
    // ON DUPLICATE KEY UPDATE permet de gérer les entrées uniques (user_id, receiver_id)
    $stmt = $pdo->prepare("INSERT INTO typing_status (user_id, receiver_id, last_active) 
                           VALUES (?, ?, NOW()) 
                           ON DUPLICATE KEY UPDATE last_active = NOW()");
    $stmt->execute([$user_id, $receiver_id]);
}