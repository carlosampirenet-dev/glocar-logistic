<?php
include('config.php');
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Session expirée.']);
    exit();
}

$order_id = intval($_POST['order_id'] ?? 0);
$phone = trim($_POST['phone'] ?? '');

if ($order_id <= 0 || empty($phone)) {
    echo json_encode(['success' => false, 'message' => 'Données invalides.']);
    exit();
}

// Récupérer les détails de la commande
$stmt = $pdo->prepare("SELECT price_paid, product_name FROM orders WHERE id = ? AND user_id = ?");
$stmt->execute([$order_id, $_SESSION['user_id']]);
$order = $stmt->fetch();

if (!$order) {
    echo json_encode(['success' => false, 'message' => 'Commande introuvable.']);
    exit();
}

// Normalisation automatique du numéro pour les APIs (Format: 243...)
if (str_starts_with($phone, '0')) {
    $phone = '243' . substr($phone, 1);
} elseif (!str_starts_with($phone, '243')) {
    $phone = '243' . $phone;
}
$phone = str_replace('+', '', $phone); // Supprimer tout '+' si présent
// Préparation de la requête vers FlexPay
$order_reference = "GLO-" . $order_id . "-" . time();
$data = [
    "merchant" => FLEXPAY_MERCHANT_ID,
    "type" => "1", // 1 pour mobile money
    "phone" => $phone,
    "reference" => $order_reference,
    "amount" => $order['price_paid'],
    "currency" => "USD",
    "callback" => FLEXPAY_CALLBACK_URL
];

// Appel API via CURL
$ch = curl_init(FLEXPAY_ENDPOINT);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Authorization: Bearer ' . FLEXPAY_API_TOKEN,
    'Content-Type: application/json'
]);
// Pour le développement sur XAMPP, vous pourriez avoir besoin de désactiver la vérification SSL si vous rencontrez des problèmes.
// NE PAS UTILISER EN PRODUCTION.
// curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
// curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);

$response = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

 $flexpay_result = json_decode($response, true);

if ($http_code === 200 && isset($flexpay_result['orderNumber'])) {
    // FlexPay a accepté la demande, le téléphone du client va vibrer
    // On enregistre uniquement la référence pour attendre la confirmation du callback
    $update_stmt = $pdo->prepare("UPDATE orders SET transaction_ref = ? WHERE id = ?");
    if ($update_stmt->execute([$order_reference, $order_id])) {
        echo json_encode([
            'success' => true,
            'message' => "Demande de paiement envoyée au " . htmlspecialchars($phone) . ". Veuillez valider l'opération sur votre téléphone."
        ]);
    } else {
        error_log("Erreur lors de la mise à jour de la commande #{$order_id} après initiation FlexPay.");
        echo json_encode([
            'success' => false,
            'message' => "Erreur interne après l'initiation du paiement. Veuillez contacter le support."
        ]);
    }
} else {
    error_log("Erreur FlexPay (HTTP $http_code) pour commande #{$order_id}: " . ($response ?: 'No response'));
    $errorMessage = "Une erreur est survenue lors de l'initiation du paiement.";
    if ($flexpay_result && isset($flexpay_result['message'])) {
        $errorMessage = "Erreur FlexPay: " . $flexpay_result['message'];
    } elseif ($http_code !== 200) {
        $errorMessage = "Erreur de communication avec le service de paiement (Code HTTP: $http_code).";
    }
    echo json_encode(['success' => false, 'message' => $errorMessage]);
}