<?php
include('config.php');
header('Content-Type: application/json');

// Sécurité : Seul un administrateur peut faire cette vérification
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Accès non autorisé.']);
    exit();
}

$order_id = intval($_POST['order_id'] ?? 0);

if ($order_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'ID de commande invalide.']);
    exit();
}

// Récupération de la référence de transaction
$stmt = $pdo->prepare("SELECT transaction_ref FROM orders WHERE id = ?");
$stmt->execute([$order_id]);
$order = $stmt->fetch();

if (!$order || empty($order['transaction_ref'])) {
    echo json_encode(['success' => false, 'message' => 'Aucune référence Mobile Money associée.']);
    exit();
}

$transaction_ref = $order['transaction_ref'];

// URL de vérification FlexPay (REST v1)
$verify_url = "https://backend.flexpay.cd/api/rest/v1/check/" . $transaction_ref;

$ch = curl_init($verify_url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Authorization: Bearer ' . FLEXPAY_API_TOKEN,
    'Content-Type: application/json'
]);

$response = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

$result = json_decode($response, true);

if ($http_code === 200 && isset($result['status']) && $result['status'] === 'SUCCESSFUL') {
    // Le paiement est réussi chez FlexPay, on synchronise notre base de données
    $pdo->prepare("UPDATE orders SET payment_client_confirmed = 1, payment_date = NOW(), payment_method = 'Airtel Money' WHERE id = ?")->execute([$order_id]);
    logAdminAction("Vérification Manuelle", "Transaction validée via API FlexPay pour commande #$order_id.");
    echo json_encode(['success' => true, 'message' => 'Paiement confirmé par FlexPay ! Le tableau de bord va se rafraîchir.']);
} else {
    $status = $result['status'] ?? 'INCONNU';
    echo json_encode(['success' => false, 'message' => "FlexPay indique le statut : $status. Le paiement n'est pas encore validé."]);
}