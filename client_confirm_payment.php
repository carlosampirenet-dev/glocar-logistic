<?php
include('config.php');

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$order_id = intval($_POST['order_id'] ?? 0);

if ($order_id > 0) {
    $proof_image = null;
    
    // Gestion de l'upload de la preuve de paiement
    if (isset($_FILES['payment_proof']) && $_FILES['payment_proof']['error'] === 0) {
        $upload_dir = 'uploads/';
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
        
        $extension = pathinfo($_FILES['payment_proof']['name'], PATHINFO_EXTENSION);
        $proof_image = 'proof_' . time() . '_' . $order_id . '.' . $extension;
        
        if (!move_uploaded_file($_FILES['payment_proof']['tmp_name'], $upload_dir . $proof_image)) {
            $proof_image = null;
        }
    }

    // On vérifie que la commande appartient bien au client et est en cours
    $stmt = $pdo->prepare("UPDATE orders SET payment_client_confirmed = 1, payment_date = NOW(), payment_proof_image = ? WHERE id = ? AND user_id = ? AND status = 'en cours'");
    if ($stmt->execute([$proof_image, $order_id, $user_id])) {
        $_SESSION['admin_message'] = "Paiement signalé ! L'administration va vérifier votre versement.";
        $_SESSION['admin_message_type'] = 'success';
    } else {
        $_SESSION['admin_message'] = "Erreur lors de la confirmation.";
        $_SESSION['admin_message_type'] = 'error';
    }
}

header('Location: dashboard.php');
exit();