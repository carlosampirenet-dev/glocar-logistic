<?php
include('config.php');
include('header.php');

$message = "";
$message_type = "";
$email = trim($_GET['email'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
}

if (!empty($email)) {
    // Rechercher l'utilisateur avec cet e-mail
    $stmt = $pdo->prepare("SELECT id, username, email, email_verified, verification_token FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user) {
        if ($user['email_verified'] == 1) {
            $message = "Cette adresse e-mail est déjà vérifiée. Vous pouvez vous connecter.";
            $message_type = "info";
        } else {
            // Générer un nouveau jeton et mettre à jour l'heure de création
            $token = bin2hex(random_bytes(32));
            
            $pdo->prepare("UPDATE users SET verification_token = ?, token_created_at = NOW() WHERE id = ?")->execute([$token, $user['id']]);

            // --- Envoi de l'e-mail de confirmation ---
            $to = $user['email'];
            $subject = "Confirmez votre inscription sur GLOCAR Logistics (Nouveau lien)";
            $message_body = "Bonjour " . htmlspecialchars($user['username']) . ",\n\n";
            $message_body .= "Vous avez demandé à renvoyer le lien de confirmation. Veuillez cliquer sur le lien ci-dessous pour vérifier votre adresse e-mail :\n\n";
            $message_body .= "http://" . $_SERVER['HTTP_HOST'] . "/GLOCAR/verify_email.php?token=" . $token . "\n\n";
            $message_body .= "L'équipe GLOCAR Logistics";

            // Utilisation de la fonction sendEmail() avec PHPMailer
            if (sendEmail($to, $subject, $message_body)) {
                $message = "Un nouvel e-mail de confirmation a été envoyé à " . htmlspecialchars($email) . ".";
                $message_type = "success";
            } else {
                $message = "Erreur lors de l'envoi de l'e-mail. Veuillez contacter le support.";
                $message_type = "error";
            }
        }
    } else if ($_SERVER['REQUEST_METHOD'] === 'POST' || isset($_GET['email'])) {
        $message = "Aucun compte n'est associé à cette adresse e-mail.";
        $message_type = "error";
    }
}
?>

<div class="animate" style="max-width: 500px; margin: 80px auto;">
    <div class="card">
        <h2 style="text-align: center; margin-bottom: 25px;">Renvoyer la vérification</h2>

        <?php if ($message): ?>
            <div style="background: <?php echo ($message_type === 'success') ? 'rgba(52, 199, 89, 0.1)' : (($message_type === 'info') ? 'rgba(0, 122, 255, 0.1)' : 'rgba(255, 59, 48, 0.1)'); ?>; 
                        color: <?php echo ($message_type === 'success') ? '#34c759' : (($message_type === 'info') ? 'var(--ios-blue)' : 'var(--ios-red)'); ?>; 
                        padding: 12px; border-radius: 10px; margin-bottom: 20px; font-size: 14px; text-align: center;">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="resend_verification.php">
            <label style="display:block; margin-bottom: 5px; color: var(--text-color-secondary); font-size: 14px;">Adresse E-mail</label>
            <input type="email" name="email" placeholder="votre@email.com" required value="<?php echo htmlspecialchars($email); ?>">
            <button type="submit" class="btn" style="width: 100%; margin-top: 10px;">Renvoyer le lien</button>
        </form>

        <p style="margin-top: 25px; text-align: center; font-size: 14px; color: var(--text-color-secondary);">
            <a href="login.php" style="font-weight: 600;">Retour à la connexion</a>
        </p>
    </div>
</div>

<?php include('footer.php'); ?>