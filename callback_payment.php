<?php
include('config.php');

// 1. Vérification du jeton secret passé dans l'URL
$received_secret = $_GET['secret'] ?? '';
if ($received_secret !== FLEXPAY_CALLBACK_SECRET) {
    error_log("Tentative de callback frauduleuse bloquée. IP: " . $_SERVER['REMOTE_ADDR']);
    http_response_code(403); // Interdit
    exit('Accès non autorisé');
}

// 2. Filtrage par IP (Exemple avec des IPs fictives de FlexPay, à vérifier dans leur doc)
/*
$allowed_ips = ['196.192.0.1', '196.192.0.2']; 
if (!in_array($_SERVER['REMOTE_ADDR'], $allowed_ips)) {
    error_log("Callback reçu d'une IP non autorisée : " . $_SERVER['REMOTE_ADDR']);
    http_response_code(403);
    exit();
}
*/

// 3. Lecture des données envoyées par FlexPay
$json = file_get_contents('php://input');
$data = json_decode($json, true);

// FlexPay envoie souvent 'reference' ou 'orderNumber' selon la version
if (isset($data['reference']) && isset($data['status'])) {
    $orderNumber = $data['reference'];
    $status = $data['status'];
    
    if ($status === 'SUCCESSFUL') {
        // 4. Vérifier si la référence de transaction existe vraiment et récupérer les détails pour l'email
        $check = $pdo->prepare("SELECT o.id, o.product_name, o.price_paid, u.username 
                               FROM orders o 
                               JOIN users u ON o.user_id = u.id 
                               WHERE o.transaction_ref = ?");
        $check->execute([$orderNumber]);
        $orderDetails = $check->fetch(PDO::FETCH_ASSOC);

        if (!$orderDetails) {
            error_log("Callback reçu pour une référence inexistante : " . $orderNumber);
            http_response_code(404);
            exit();
        }

        // 5. Mise à jour de la commande
        $stmt = $pdo->prepare("UPDATE orders SET payment_client_confirmed = 1, payment_date = NOW(), payment_method = 'Airtel Money' WHERE transaction_ref = ? AND payment_client_confirmed = 0");
        
        if ($stmt->execute([$orderNumber]) && $stmt->rowCount() > 0) {
            // 6. Notification par e-mail à l'administrateur (PDG)
            $admin_stmt = $pdo->prepare("SELECT email FROM users WHERE username = 'CARLOS' LIMIT 1");
            $admin_stmt->execute();
            $admin_email = $admin_stmt->fetchColumn();

            if ($admin_email) {
                $subject = "Alerte Paiement : Commande #" . $orderDetails['id'] . " validée (Airtel Money)";
                $body = "Bonjour Administrateur,\n\n";
                $body .= "Un nouveau paiement a été reçu avec succès via Airtel Money.\n\n";
                $body .= "Récapitulatif de la transaction :\n";
                $body .= "- N° Commande : " . $orderDetails['id'] . "\n";
                $body .= "- Client : " . $orderDetails['username'] . "\n";
                $body .= "- Marchandise : " . $orderDetails['product_name'] . "\n";
                $body .= "- Montant : " . number_format($orderDetails['price_paid'], 2) . " USD\n";
                $body .= "- Référence FlexPay : " . $orderNumber . "\n\n";
                $body .= "Le statut du paiement a été mis à jour automatiquement sur la plateforme.\n\n";
                $body .= "Cordialement,\nSystème GLOCAR Logistics";

                sendEmail($admin_email, $subject, $body);
            }
            error_log("Paiement automatique réussi et admin notifié pour transaction : " . $orderNumber);
        }
    } else {
        error_log("Échec de transaction reçu par callback : " . $orderNumber . " Statut: " . $status);
    }
}

// Réponse obligatoire à l'API pour stopper les renvois de notifications
http_response_code(200);
echo json_encode(['status' => 'OK']);
exit();