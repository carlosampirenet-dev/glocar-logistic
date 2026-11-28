<?php
include('config.php');
include('header.php');

$order_id = $_GET['id'] ?? null;
$token = $_GET['token'] ?? null;
$secret_key = "GLOCAR_SECURE_AUTH_KEY_2024"; // Doit être identique à celle de generate_pdf.php

// Vérification de l'intégrité de l'URL (Anti-tampering)
$expected_token = $order_id ? hash_hmac('sha256', $order_id, $secret_key) : '';
$is_valid = ($token && hash_equals($expected_token, $token));

if (!$order_id || !$is_valid) {
    echo "<div class='animate card' style='max-width: 500px; margin: 50px auto; text-align: center;'><h2>Accès Refusé</h2><p>Le lien de vérification est invalide ou a été modifié.</p></div>";
    include('footer.php');
    exit();
}

// Récupération sécurisée des infos de la commande
$stmt = $pdo->prepare("SELECT o.*, u.username FROM orders o JOIN users u ON o.user_id = u.id WHERE o.id = ?");
$stmt->execute([$order_id]);
$order = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$order) {
    echo "<div class='animate card' style='max-width: 500px; margin: 50px auto; text-align: center;'><h2>Non reconnu</h2><p>Cette commande n'existe pas dans notre système.</p></div>";
} else {
    $is_paid = ($order['status'] === 'reçu');
?>
<div class="animate card" style="max-width: 500px; margin: 50px auto; text-align: center; border-top: 5px solid <?php echo $is_paid ? '#34c759' : '#ff9500'; ?>;">
    <i class="fa-solid <?php echo $is_paid ? 'fa-circle-check' : 'fa-truck-fast'; ?>" style="font-size: 60px; color: <?php echo $is_paid ? '#34c759' : '#ff9500'; ?>; margin-bottom: 20px;"></i>
    
    <h2 style="margin-bottom: 5px;">Vérification GLOCAR</h2>
    <p style="color: var(--text-color-secondary); margin-bottom: 25px;">Document Officiel Certifié</p>

    <div style="text-align: left; background: var(--card-bg-secondary-tint); padding: 20px; border-radius: 12px; margin-bottom: 20px;">
        <p style="margin-bottom: 10px;"><strong>Commande :</strong> #<?php echo $order['id']; ?></p>
        <p style="margin-bottom: 10px;"><strong>Client :</strong> <?php echo htmlspecialchars($order['username']); ?></p>
        <p style="margin-bottom: 10px;"><strong>Marchandise :</strong> <?php echo htmlspecialchars($order['product_name']); ?></p>
        <p style="margin-bottom: 10px;"><strong>Destination :</strong> <?php echo htmlspecialchars($order['destination']); ?></p>
        <p style="margin-bottom: 0;"><strong>Mode de Paiement :</strong> 
            <?php 
            if (($order['payment_method'] ?? '') === 'Airtel Money') {
                echo "<img src='img/airtel_logo.png' alt='Airtel' class='payment-logo'> <span class='whatsapp-container'>+243 997 519 673 <a href='https://wa.me/243843547974?text=" . urlencode("Bonjour GLOCAR, je souhaite obtenir des informations sur la vérification de ma commande #" . $order['id'] . " (" . $order['product_name'] . ").") . "' target='_blank' style='color: #25D366; margin-left: 5px;'><i class='fa-brands fa-whatsapp'></i></a></span>";
            } elseif (($order['payment_method'] ?? '') === 'Especes') {
                echo "<img src='img/especes_logo.png' alt='Espèces' class='payment-logo'> <span class='whatsapp-container'>+243 843 547 974 <a href='https://wa.me/243843547974?text=" . urlencode("Bonjour GLOCAR, je souhaite obtenir des informations sur la vérification de ma commande #" . $order['id'] . " (" . $order['product_name'] . ").") . "' target='_blank' style='color: #25D366; margin-left: 5px;'><i class='fa-brands fa-whatsapp'></i></a></span>";
            } else {
                echo htmlspecialchars($order['payment_method'] ?? 'Especes');
            }
            ?>
        </p>
    </div>

    <div style="padding: 15px; border-radius: 10px; font-weight: bold; font-size: 1.1rem; 
                background: <?php echo $is_paid ? 'rgba(52, 199, 89, 0.1)' : 'rgba(255, 149, 0, 0.1)'; ?>; 
                color: <?php echo $is_paid ? '#34c759' : '#ff9500'; ?>;">
        <?php echo $is_paid ? '<i class="fa-solid fa-shield-check"></i> COMMANDE PAYÉE & LIVRÉE' : '<i class="fa-solid fa-spinner fa-spin"></i> EN COURS DE TRANSPORT'; ?>
    </div>

    <!-- Bouton de téléchargement direct pour le client -->
        <a href="generate_pdf.php?id=<?php echo $order['id']; ?>" class="btn btn-airtel" style="margin-top: 20px; width: 100%;" target="_blank">
        <i class="fa-solid fa-file-pdf"></i> Télécharger la Facture PDF
    </a>

    <p style="margin-top: 30px; font-size: 12px; color: var(--text-color-secondary);">
        Vérifié le <?php echo date('d/m/Y à H:i'); ?>
    </p>
    
    <a href="index.php" class="btn" style="margin-top: 20px; width: 100%;">Retour au site</a>
</div>
<?php
}
include('footer.php');
?>