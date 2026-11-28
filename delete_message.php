<?php
include('config.php');
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Non connecté']);
    exit();
}

$user_id = $_SESSION['user_id'];
$message_id = intval($_POST['message_id'] ?? 0);

if ($message_id > 0) {
    // On récupère l'image avant de supprimer pour nettoyer le serveur
    $stmt = $pdo->prepare("SELECT message_image FROM messages WHERE id = ? AND sender_id = ?");
    $stmt->execute([$message_id, $user_id]);
    $image = $stmt->fetchColumn();

    $delete = $pdo->prepare("DELETE FROM messages WHERE id = ? AND sender_id = ?");
    if ($delete->execute([$message_id, $user_id])) {
        if ($image && file_exists('uploads/' . $image)) { unlink('uploads/' . $image); }
        echo json_encode(['success' => true]);
        exit();
    }
}
echo json_encode(['success' => false, 'message' => 'Erreur de suppression']);