<?php
/**
 * SCRIPT DE SURVEILLANCE AUTOMATIQUE DES CALLBACKS
 * À exécuter via une tâche Cron (ex: toutes les 15 ou 30 minutes)
 */
include('config.php');

// 1. Détection des commandes "bloquées"
// On cherche les commandes avec une référence de transaction, mais non confirmées
// et qui datent de plus de CALLBACK_TIMEOUT_THRESHOLD minutes.
$sql = "SELECT o.id, o.transaction_ref, o.created_at, u.username, u.email 
        FROM orders o 
        JOIN users u ON o.user_id = u.id 
        WHERE o.transaction_ref IS NOT NULL 
        AND o.payment_client_confirmed = 0 
        AND o.status = 'en cours'
        AND o.created_at < DATE_SUB(NOW(), INTERVAL " . CALLBACK_TIMEOUT_THRESHOLD . " MINUTE)
        AND o.created_at > DATE_SUB(NOW(), INTERVAL 24 HOUR)"; // On ne remonte que les soucis récents

$stmt = $pdo->query($sql);
$stuck_orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (!empty($stuck_orders)) {
    $count = count($stuck_orders);
    
    // 2. Préparation de l'alerte pour l'administrateur
    $subject = "[ALERTE SYSTÈME] " . $count . " paiement(s) Mobile Money en attente";
    $body = "Bonjour Administrateur,\n\n";
    $body .= "Le moniteur de surveillance a détecté que les transactions suivantes n'ont pas reçu de callback de confirmation de la part de FlexPay/Airtel Money après " . CALLBACK_TIMEOUT_THRESHOLD . " minutes.\n\n";
    $body .= "Détails des transactions suspectes :\n";
    $body .= "--------------------------------------------------\n";
    
    foreach ($stuck_orders as $order) {
        $body .= "- Commande #{$order['id']} | Client: {$order['username']} | Réf: {$order['transaction_ref']} | Initiée le: {$order['created_at']}\n";
    }
    
    $body .= "--------------------------------------------------\n\n";
    $body .= "Causes possibles :\n";
    $body .= "1. Le tunnel ngrok est éteint sur XAMPP.\n";
    $body .= "2. Le client n'a jamais validé son code PIN sur son téléphone.\n";
    $body .= "3. Le serveur de FlexPay rencontre des difficultés.\n\n";
    $body .= "Veuillez vérifier les logs système : " . EMAIL_LOG_FILE . "\n\n";
    $body .= "Cordialement,\nService Watchdog GLOCAR";

    // 3. Envoi de l'alerte
    if (sendEmail(MONITORING_ALERT_EMAIL, $subject, $body)) {
        error_log("[MONITORING] Alerte envoyée pour $count transactions bloquées.");
        echo "Alerte envoyée avec succès.";
    }
} else {
    echo "Aucune anomalie détectée sur les callbacks.";
}