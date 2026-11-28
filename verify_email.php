<?php
include('config.php');
include('header.php');

$message = "";
$message_type = "";

if (isset($_GET['token']) && !empty($_GET['token'])) {
    $token = $_GET['token'];

    // Rechercher l'utilisateur avec ce jeton
    $stmt = $pdo->prepare("SELECT id, email_verified, token_created_at FROM users WHERE verification_token = ?");
    $stmt->execute([$token]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user) {
        if ($user['email_verified'] == 1) {
            $message = "Votre adresse e-mail est déjà vérifiée.";
            $message_type = "info";
        } else {
            // Vérification de l'expiration (24 heures)
            $token_age = time() - strtotime($user['token_created_at']);
            if ($token_age > 86400) { // 24 heures en secondes
                $message = "Ce lien de vérification a expiré (validité de 24h). Veuillez demander un nouveau lien.";
                $message_type = "error";
            } else {
                // Mettre à jour le statut de vérification et effacer le jeton
                $update_stmt = $pdo->prepare("UPDATE users SET email_verified = 1, verification_token = NULL, token_created_at = NULL WHERE id = ?");
            if ($update_stmt->execute([$user['id']])) {
                $message = "Votre adresse e-mail a été vérifiée avec succès ! Vous pouvez maintenant vous connecter.";
                $message_type = "success";
            } else {
                $message = "Une erreur est survenue lors de la vérification de votre e-mail.";
                $message_type = "error";
            }
        }
        }
    } else {
        $message = "Jeton de vérification invalide ou expiré.";
        $message_type = "error";
    }
} else {
    $message = "Aucun jeton de vérification fourni.";
    $message_type = "error";
}
?>

<div class="animate" style="max-width: 600px; margin: 80px auto;">
    <div class="card">
        <h2 style="text-align: center; margin-bottom: 25px;">Vérification d'e-mail</h2>

        <?php if ($message): ?>
            <div style="background: <?php echo ($message_type === 'success') ? 'rgba(52, 199, 89, 0.1)' : (($message_type === 'info') ? 'rgba(0, 122, 255, 0.1)' : 'rgba(255, 59, 48, 0.1)'); ?>; 
                        color: <?php echo ($message_type === 'success') ? '#34c759' : (($message_type === 'info') ? 'var(--ios-blue)' : 'var(--ios-red)'); ?>; 
                        padding: 12px; border-radius: 10px; margin-bottom: 20px; font-size: 14px; text-align: center;">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <p style="text-align: center; margin-top: 20px;">
            <a href="login.php" class="btn" style="background-color: var(--ios-blue);">Se connecter</a>
        </p>
    </div>
</div>

<?php include('footer.php'); ?>