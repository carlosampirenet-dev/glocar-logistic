<?php
include('config.php');

// Sécurité : seul un administrateur peut archiver
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $order_id = intval($_POST['order_id'] ?? 0);
    $archive = intval($_POST['archive'] ?? 1);

    if ($order_id > 0) {
        $stmt = $pdo->prepare("UPDATE orders SET is_archived = ? WHERE id = ?");
        if ($stmt->execute([$archive, $order_id])) {
            $_SESSION['admin_message'] = $archive ? "Commande #$order_id archivée." : "Commande #$order_id restaurée.";
            $_SESSION['admin_message_type'] = 'success';
            logAdminAction($archive ? "Archivage" : "Désarchivage", "Commande #$order_id " . ($archive ? "archivée" : "restaurée") . " par {$_SESSION['username']}.");
        }
    }
}

header('Location: dashboard.php' . (isset($_POST['archive']) && $_POST['archive'] == '0' ? '?show_archived=1' : ''));
exit();