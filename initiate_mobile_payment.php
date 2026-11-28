<?php
include('config.php');

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$order_id = intval($_POST['order_id'] ?? 0);
$phone = trim($_POST['phone_number'] ?? '');

// Normalisation automatique du numéro pour les APIs (Format: 243...)
if (str_starts_with($phone, '0')) {
    $phone = '243' . substr($phone, 1);
} elseif (!str_starts_with($phone, '243')) {
    $phone = '243' . $phone;
}
$phone = str_replace('+', '', $phone);

// 1. Récupérer les détails de la commande
$stmt = $pdo->prepare("SELECT price_paid, payment_method FROM orders WHERE id = ? AND user_id = ?");
$stmt->execute([$order_id, $_SESSION['user_id']]);
$order = $stmt->fetch();

if ($order) {
    $amount = $order['price_paid'];
    $method = $order['payment_method'];

    $proof_image = null;

    // Gestion de l'upload de la preuve de paiement (Capture d'écran)
    if (isset($_FILES['payment_proof']) && $_FILES['payment_proof']['error'] === 0) {
        $upload_dir = 'uploads/';
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
        
        $extension = pathinfo($_FILES['payment_proof']['name'], PATHINFO_EXTENSION);
        $proof_image = 'proof_mobile_' . time() . '_' . $order_id . '.' . $extension;
        
        if (!move_uploaded_file($_FILES['payment_proof']['tmp_name'], $upload_dir . $proof_image)) {
            $proof_image = null;
        }
    }

    // --- CONFIGURATION FLEXPAY ---
    $token = "VOTRE_TOKEN_FLEXPAY"; // À obtenir sur votre dashboard FlexPay
    $merchant_id = "VOTRE_MERCHANT_ID";
    $endpoint = "https://api.flexpay.cd/v1/payin/";

    // Préparation des données pour l'API
    $payload = [
        "merchant" => $merchant_id,
        "type" => "1", // 1 pour Mobile Money
        "reference" => "GLOCAR-" . $order_id . "-" . time(),
        "amount" => $amount,
        "currency" => "USD",
        "phone" => $phone,
        "callback_url" => "https://votre-site.com/callback_payment.php" // URL pour recevoir la confirmation auto
    ];

    // Initialisation de cURL
    $ch = curl_init($endpoint);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "Authorization: Bearer " . $token,
        "Content-Type: application/json"
    ]);

    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $result = json_decode($response, true);

    if ($http_code === 200 && isset($result['orderNumber'])) {
        // L'API a accepté la demande, le téléphone du client va vibrer
        // On met à jour la base de données pour dire que le client a initié l'action
        $update = $pdo->prepare("UPDATE orders SET payment_client_confirmed = 1, payment_date = NOW(), payment_proof_image = ?, transaction_ref = ? WHERE id = ?");
        if ($update->execute([$proof_image, $result['orderNumber'], $order_id])) {
            $_SESSION['admin_message'] = "Demande envoyée au $phone. Tapez votre PIN sur votre téléphone pour confirmer le paiement de $amount USD.";
            $_SESSION['admin_message_type'] = 'success';
        } else {
            $_SESSION['admin_message'] = "Erreur interne lors de l'enregistrement du paiement.";
            $_SESSION['admin_message_type'] = 'error';
        }
    } else {
        // Log de l'erreur pour débogage (très important pour l'administrateur)
        error_log("Erreur FlexPay (HTTP $http_code) : " . $response);
        
        $errorMessage = "Une erreur est survenue avec l'opérateur mobile.";
        
        if ($result) {
            $flexpay_message = $result['message'] ?? '';
            $flexpay_code = $result['code'] ?? ''; // Supposons que FlexPay puisse retourner un code d'erreur

            // Gestion des erreurs spécifiques basées sur des messages/codes d'erreur courants
            if (strpos($flexpay_message, 'Insufficient balance') !== false || $flexpay_code === '1001') { // Exemple de code
                $errorMessage = "Votre solde Mobile Money est insuffisant. Veuillez recharger votre compte et réessayer.";
            } elseif (strpos($flexpay_message, 'Transaction timed out') !== false || $flexpay_code === '1002') { // Exemple de code
                $errorMessage = "La transaction a expiré. Vous n'avez pas confirmé le paiement à temps sur votre téléphone.";
            } elseif (strpos($flexpay_message, 'Invalid phone number') !== false || $flexpay_code === '1003') { // Exemple de code
                $errorMessage = "Le numéro de téléphone fourni est invalide ou n'est pas associé à un compte " . $method . ".";
            } elseif (!empty($flexpay_message)) {
                // Si FlexPay fournit un message d'erreur plus spécifique, utilisons-le
                $errorMessage = "Erreur FlexPay : " . $flexpay_message;
            }
        } elseif ($http_code !== 200) {
            // Erreur de communication HTTP si la réponse JSON est vide ou invalide
            $errorMessage = "Erreur de communication avec le service de paiement (Code HTTP: $http_code). Veuillez réessayer.";
        }
        $_SESSION['admin_message'] = $errorMessage;
        $_SESSION['admin_message_type'] = 'error';
    }
} else {
    $_SESSION['admin_message'] = "Commande introuvable.";
    $_SESSION['admin_message_type'] = 'error';
}

header('Location: dashboard.php');
exit();