<?php
include('config.php');

// Sécurité : seul un administrateur peut modifier le statut
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $order_id = intval($_POST['order_id'] ?? 0); // Utilisation de intval pour s'assurer que c'est un entier
    $new_status = trim($_POST['new_status'] ?? ''); // Utilisation de trim pour nettoyer la chaîne

    // 1. Récupérer le statut actuel et la confirmation de paiement
    $current_status_stmt = $pdo->prepare("SELECT status, payment_client_confirmed FROM orders WHERE id = ?");
    $current_status_stmt->execute([$order_id]);
    $order_data = $current_status_stmt->fetch(PDO::FETCH_ASSOC);
    $current_status = $order_data['status'] ?? '';
    $is_paid = $order_data['payment_client_confirmed'] ?? 0;

    // 2. Vérification de la règle métier : une commande "reçu" ne peut pas revenir à "en cours"
    if ($current_status === 'reçu' && $new_status === 'en cours') {
        $_SESSION['admin_message'] = "Impossible de modifier le statut d'une commande 'reçu' vers 'en cours'.";
        $_SESSION['admin_message_type'] = 'error';
    }
    // 3. Vérification de la confirmation de paiement avant passage en 'reçu'
    elseif ($new_status === 'reçu' && !$is_paid) {
        $_SESSION['admin_message'] = "Action refusée : Le client doit d'abord confirmer le paiement sur son tableau de bord.";
        $_SESSION['admin_message_type'] = 'error';
    }
    // 3. Validation basique et mise à jour si la règle métier est respectée
    elseif ($order_id && in_array($new_status, ['en cours', 'reçu'])) {
        $stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?");
        if ($stmt->execute([$new_status, $order_id])) {
            $_SESSION['admin_message'] = "Commande #$order_id : Statut mis à jour vers '$new_status'.";
            $_SESSION['admin_message_type'] = 'success';
            logAdminAction("Mise à jour statut commande", "Statut de la commande #{$order_id} passé à '{$new_status}' par {$_SESSION['username']}.");

            // Notification par e-mail si le statut passe à 'reçu'
            if ($new_status === 'reçu') {
                // Récupération des informations du client et de la marchandise
                $info_stmt = $pdo->prepare("SELECT u.email, u.username, u.phone_number, o.product_name FROM orders o JOIN users u ON o.user_id = u.id WHERE o.id = ?");
                $info_stmt->execute([$order_id]);
                $order_info = $info_stmt->fetch(PDO::FETCH_ASSOC);

                if ($order_info) {
                    $to = $order_info['email'];
                    $subject = "Votre colis est arrivé ! - GLOCAR Logistics";
                    $message_body = "Bonjour " . htmlspecialchars($order_info['username']) . ",\n\n";
                    $message_body .= "Nous avons le plaisir de vous informer que votre colis '" . htmlspecialchars($order_info['product_name']) . "' (Commande #" . $order_id . ") est arrivé à destination et son statut est désormais : REÇU.\n\n";
                    $message_body .= "Vous pouvez consulter les détails et télécharger votre reçu sur votre espace client : http://" . $_SERVER['HTTP_HOST'] . "/GLOCAR/login.php\n\n";
                    $message_body .= "Merci de votre confiance,\nL'équipe GLOCAR Logistics";
                    
                    // Utilisation de la fonction sendEmail() avec PHPMailer
                    sendEmail($to, $subject, $message_body);

                    // Notification par SMS si le numéro est congolais (+243)
                    if (!empty($order_info['phone_number']) && str_starts_with($order_info['phone_number'], '+243')) {
                        $sms_message = "GLOCAR: Votre colis '" . htmlspecialchars($order_info['product_name']) . "' (Commande #" . $order_id . ") est arrive ! Consultez votre espace client.";
                        sendSMS($order_info['phone_number'], $sms_message);
                    }
                }
            }
        } else {
            $_SESSION['admin_message'] = "Une erreur est survenue lors de la mise à jour.";
            $_SESSION['admin_message_type'] = 'error';
        }
    }
}

header('Location: dashboard.php');
exit();