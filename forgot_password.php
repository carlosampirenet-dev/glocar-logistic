<?php
include('config.php');
include('header.php');

$message = "";
$message_type = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');

    if (empty($email)) {
        $message = "Veuillez entrer votre adresse e-mail.";
        $message_type = "error";
    } else {
        // Rechercher l'utilisateur par e-mail
        $stmt = $pdo->prepare("SELECT id, username, email FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        // Toujours afficher un message de succès pour éviter l'énumération d'e-mails
        if ($user) {
            // Générer un jeton unique et une date d'expiration (ex: 1 heure)
            $token = bin2hex(random_bytes(32));
            $expires = date("Y-m-d H:i:s", strtotime('+1 hour'));

            // Stocker le jeton et l'expiration dans la base de données
            $update_stmt = $pdo->prepare("UPDATE users SET password_reset_token = ?, password_reset_expires_at = ? WHERE id = ?");
            $update_stmt->execute([$token, $expires, $user['id']]);

            // --- Envoi de l'e-mail de réinitialisation ---
            $to = $user['email'];
            $subject = "Réinitialisation de votre mot de passe GLOCAR Logistics";
            $reset_link = "http://" . $_SERVER['HTTP_HOST'] . "/GLOCAR/reset_password.php?token=" . $token;
            $message_body = "Bonjour " . htmlspecialchars($user['username']) . ",\n\n";
            $message_body .= "Vous avez demandé à réinitialiser votre mot de passe. Veuillez cliquer sur le lien ci-dessous pour créer un nouveau mot de passe :\n\n";
            $message_body .= $reset_link . "\n\n";
            $message_body .= "Ce lien expirera dans 1 heure.\n";
            $message_body .= "Si vous n'avez pas demandé cette réinitialisation, veuillez ignorer cet e-mail.\n\n";
            $message_body .= "L'équipe GLOCAR Logistics";

            if (sendEmail($to, $subject, $message_body)) {
                $message = "Un e-mail de réinitialisation de mot de passe a été envoyé à votre adresse. Veuillez vérifier votre boîte de réception (et vos spams).";
                $message_type = "success";
            } else {
                $message = "Une erreur est survenue lors de l'envoi de l'e-mail. Veuillez réessayer plus tard.";
                $message_type = "error";
            }
        } else {
            // Message générique pour ne pas révéler si l'e-mail existe ou non
            $message = "Si cette adresse e-mail est associée à un compte, un lien de réinitialisation vous a été envoyé.";
            $message_type = "info";
        }
    }
}
?>

<div class="animate" style="max-width: 500px; margin: 80px auto;">
    <div class="card">
        <h2 style="text-align: center; margin-bottom: 25px;">Mot de passe oublié ?</h2>

        <?php if ($message): ?>
            <div style="background: <?php echo ($message_type === 'success') ? 'rgba(52, 199, 89, 0.1)' : (($message_type === 'info') ? 'rgba(0, 122, 255, 0.1)' : 'rgba(255, 59, 48, 0.1)'); ?>; 
                        color: <?php echo ($message_type === 'success') ? '#34c759' : (($message_type === 'info') ? 'var(--ios-blue)' : 'var(--ios-red)'); ?>; 
                        padding: 12px; border-radius: 10px; margin-bottom: 20px; font-size: 14px; text-align: center;">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="forgot_password.php" autocomplete="off">
            <label style="display:block; margin-bottom: 5px; color: var(--text-color-secondary); font-size: 14px;">Entrez votre adresse e-mail</label>
            <input type="email" name="email" placeholder="votre@email.com" required>
            <button type="submit" class="btn" style="width: 100%; margin-top: 10px;">Envoyer le lien de réinitialisation</button>
        </form>

        <p style="margin-top: 25px; text-align: center; font-size: 14px; color: var(--text-color-secondary);">
            <a href="login.php" style="font-weight: 600;">Retour à la connexion</a>
        </p>
    </div>
</div>

<?php include('footer.php'); ?>