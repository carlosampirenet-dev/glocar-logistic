<?php
include('config.php');

// Sécurité : l'utilisateur doit être connecté
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$order_id = $_GET['id'] ?? null;
if (!$order_id) {
    die("ID de commande manquant.");
}

// Récupération des détails de la commande et de l'utilisateur
$query = "SELECT o.*, u.username, u.email, u.phone_number 
          FROM orders o 
          JOIN users u ON o.user_id = u.id 
          WHERE o.id = ?";

$stmt = $pdo->prepare($query);
$stmt->execute([$order_id]);
$order = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$order) {
    die("Commande introuvable.");
}

// Vérification des droits : un client ne voit que ses propres factures
if ($_SESSION['role'] === 'client' && $order['user_id'] != $_SESSION['user_id']) {
    die("Accès refusé.");
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Facture GLOCAR #<?php echo $order['id']; ?></title>
    <style>
        body { font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif; color: #333; line-height: 1.6; background: #f9f9f9; padding: 20px; }
        .invoice-box { position: relative; max-width: 800px; margin: auto; padding: 30px; border: 1px solid #ff3b30; background: #fff; box-shadow: 0 10px 30px rgba(255, 59, 48, 0.15); font-size: 16px; border-radius: 10px; overflow: hidden; }
        .invoice-box table { width: 100%; line-height: inherit; text-align: left; border-collapse: collapse; position: relative; z-index: 1; }
        .invoice-box table td { padding: 5px; vertical-align: top; }
        .invoice-box table tr td:nth-child(2) { text-align: right; }
        .invoice-box table tr.top table td { padding-bottom: 20px; text-align: left; } /* Assure que le logo est aligné à gauche */
        .invoice-box table tr.top table td.title { font-size: 0; line-height: 0; } /* Cache les styles de texte originaux */
        .invoice-box table tr.information table td { padding-bottom: 40px; }
        .invoice-box table tr.heading td { background: #fff1f0; border-bottom: 2px solid #ff3b30; font-weight: bold; padding: 10px; }
        .invoice-box table tr.item td { border-bottom: 1px solid #eee; padding: 10px; }
        .invoice-box table tr.total td:nth-child(2) { border-top: 2px solid #ff3b30; font-weight: bold; color: #ff3b30; font-size: 20px; padding-top: 10px; }
        
        /* Filigrane "PAYÉ" */
        .watermark {
            position: absolute;
            top: 50%; left: 50%;
            transform: translate(-50%, -50%) rotate(-30deg);
            font-size: 120px;
            color: rgba(255, 59, 48, 0.15); /* Rouge GLOCAR avec faible opacité */
            border: 12px solid rgba(255, 59, 48, 0.15);
            padding: 10px 40px;
            border-radius: 30px;
            text-transform: uppercase;
            font-weight: 900;
            pointer-events: none;
            user-select: none;
            z-index: 0;
        }

        /* Logo en fond de page (Filigrane) */
        .background-logo {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 450px; /* Taille du logo en fond */
            opacity: 0.04; /* Très faible opacité pour un effet discret */
            z-index: 0;
            pointer-events: none;
        }

        @media print {
            .no-print { display: none; }
            body { background: #fff; padding: 0; }
            .invoice-box { border: none; box-shadow: none; width: 100%; max-width: none; }
        }
        .qr-code-section {
            margin-top: 40px;
            padding-top: 20px;
            border-top: 1px solid #eee;
            text-align: center;
        }
        .btn-print { background: #ff3b30; color: white; padding: 12px 25px; text-decoration: none; border-radius: 8px; font-weight: bold; cursor: pointer; border: none; font-size: 15px; }

        /* Pied de page de la facture */
        .invoice-footer {
            margin-top: 50px;
            padding-top: 20px;
            border-top: 1px solid #eee;
            text-align: center;
            font-size: 12px;
            color: #666;
            line-height: 1.5;
        }

        .payment-logo {
            height: 25px;
            vertical-align: middle;
            margin-right: 4px;
        }
    </style>
</head>
<body>
    <div class="no-print" style="text-align: center; margin-bottom: 30px;">
        <button onclick="window.print()" class="btn-print"><i class="fa-solid fa-print"></i> Imprimer / Sauvegarder en PDF</button>
        <a href="dashboard.php" style="margin-left: 15px; color: #666; text-decoration: none;">Retour au tableau de bord</a>
    </div>

    <div class="invoice-box">
        <!-- Logo en arrière-plan -->
        <img src="img/glocar.jpeg" class="background-logo" alt="Logo de fond">

        <?php if ($order['status'] === 'reçu'): ?>
            <div class="watermark">Payé</div>
        <?php endif; ?>

        <table>
            <tr class="top">
                <td colspan="2">
                    <table>
                        <tr>
                            <td class="title">
                                <img src="img/glocar.jpeg" alt="GLOCAR Logistics" style="width: 150px; height: auto; display: block;">
                            </td>
                            <td>
                                Facture #: <?php echo $order['id']; ?><br>
                                Date: <?php echo date('d/m/Y', strtotime($order['created_at'])); ?><br>
                                Statut: <?php echo strtoupper($order['status']); ?>
                            </td>
                        </tr>
                    </table>
                </td>
            </tr>
            <tr class="information">
                <td colspan="2">
                    <table>
                        <tr>
                            <td>
                                <strong>GLOCAR Logistics</strong><br>
                                Importation & Transport Chine - RDC<br>
                                Bukavu / Goma, RDC
                            </td>
                            <td>
                                <strong>Client :</strong><br>
                                <?php echo htmlspecialchars($order['username']); ?><br>
                                <?php echo htmlspecialchars($order['email']); ?><br>
                                <?php echo htmlspecialchars($order['phone_number']); ?>
                            </td>
                        </tr>
                    </table>
                </td>
            </tr>
            <tr class="heading">
                <td>Description Marchandise</td>
                <td>Prix Payé</td>
            </tr>
            <tr class="item">
                <td><?php echo htmlspecialchars($order['product_name']); ?> (Qty: <?php echo $order['quantity']; ?>) - <?php echo htmlspecialchars($order['category']); ?><br>
                    <small style="color:#666;">Destination: <?php echo htmlspecialchars($order['destination']); ?> | Paiement: 
                        <?php 
                        if (($order['payment_method'] ?? '') === 'Airtel Money') {
                            echo "<img src='img/airtel_logo.png' alt='Airtel' class='payment-logo'> <span class='whatsapp-container'>+243 997 519 673 <a href='https://wa.me/243843547974?text=" . urlencode("Bonjour GLOCAR, je vous contacte concernant ma facture #" . $order['id'] . " (" . $order['product_name'] . ").") . "' target='_blank' style='color: #25D366; text-decoration: none;'><i class='fa-brands fa-whatsapp'></i></a></span>";
                        } elseif (($order['payment_method'] ?? '') === 'Especes') {
                            echo "<img src='img/especes_logo.png' alt='Espèces' class='payment-logo'> <span class='whatsapp-container'>+243 843 547 974 <a href='https://wa.me/243843547974?text=" . urlencode("Bonjour GLOCAR, je vous contacte concernant ma facture #" . $order['id'] . " (" . $order['product_name'] . ").") . "' target='_blank' style='color: #25D366; text-decoration: none;'><i class='fa-brands fa-whatsapp'></i></a></span>";
                        } else {
                            echo htmlspecialchars($order['payment_method'] ?? 'Especes');
                        }
                        ?>
                    </small></td>
                <td><?php echo number_format($order['price_paid'], 2); ?> $</td>
            </tr>
            <tr class="total">
                <td></td>
                <td>Total: <?php echo number_format($order['price_paid'], 2); ?> $</td>
            </tr>
        </table>

        <!-- Section QR Code de Vérification -->
        <div class="qr-code-section">
            <?php 
                // Clé secrète (à garder confidentielle) pour signer l'URL
                $secret_key = "GLOCAR_SECURE_AUTH_KEY_2024"; 
                $token = hash_hmac('sha256', $order['id'], $secret_key);
                $qr_data = "http://" . $_SERVER['HTTP_HOST'] . "/GLOCAR/verify_order.php?id=" . $order['id'] . "&token=" . $token;
                $qr_url = "https://api.qrserver.com/v1/create-qr-code/?size=120x120&data=" . urlencode($qr_data);
            ?>
            <img src="<?php echo $qr_url; ?>" alt="QR Code de Vérification" style="margin-bottom: 10px;">
            <p style="font-size: 11px; color: #888; margin: 0; font-family: monospace;">Authenticité garantie par GLOCAR Logistics.<br>Document officiel généré le <?php echo date('d/m/Y H:i'); ?></p>
        </div>

        <!-- Pied de page avec mentions légales -->
        <div class="invoice-footer">
            <p><strong>GLOCAR Logistics</strong> - Votre partenaire de confiance pour l'importation Chine-RDC.</p>
            <p>Siège social : [Votre Adresse Complète]<br>
               Contact : [Votre Numéro de Téléphone] | [Votre E-mail]<br>
               Numéro d'enregistrement : [Votre Numéro d'Enregistrement Commercial]<br>
               TVA : [Votre Numéro de TVA si applicable]</p>
            <p>&copy; <?php echo date('Y'); ?> GLOCAR Logistics. Tous droits réservés.</p>
        </div>
    </div>
</body>
</html>