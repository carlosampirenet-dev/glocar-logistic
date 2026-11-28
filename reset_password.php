<?php
include('config.php');
include('header.php');

$message = "";
$message_type = "";
$token = $_GET['token'] ?? $_POST['token'] ?? '';
$user_id = null;

// Vérification initiale du jeton
if (!empty($token)) {
    $stmt = $pdo->prepare("SELECT id, email, password_reset_expires_at FROM users WHERE password_reset_token = ?");
    $stmt->execute([$token]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user) {
        if (strtotime($user['password_reset_expires_at']) < time()) {
            $message = "Ce lien de réinitialisation a expiré. Veuillez demander un nouveau lien.";
            $message_type = "error";
            $unverified_email = $user['email']; // Pour le lien de renvoi
            $token = ''; // Invalider le jeton pour le formulaire
        } else {
            $user_id = $user['id']; // Jeton valide, on peut afficher le formulaire
        }
    } else {
        $message = "Jeton de réinitialisation invalide.";
        // Pas d'email connu ici, l'utilisateur devra le saisir
        $message_type = "error";
        $token = ''; // Invalider le jeton pour le formulaire
    }
} else {
    $message = "Jeton de réinitialisation manquant.";
    $message_type = "error";
}

// Traitement du formulaire de nouveau mot de passe
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($token) && !empty($user_id)) {
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if (empty($new_password) || empty($confirm_password)) {
        $message = "Veuillez remplir tous les champs de mot de passe.";
        $message_type = "error";
    } elseif ($new_password !== $confirm_password) {
        $message = "Les mots de passe ne correspondent pas.";
        $message_type = "error";
    } elseif (!preg_match("(?=.*\d)(?=.*[a-z])(?=.*[A-Z])(?=.*[^\w\d\s]).{8,}", $new_password)) {
        $message = "Le mot de passe doit contenir au moins 8 caractères, une majuscule, une minuscule, un chiffre et un symbole.";
        $message_type = "error";
    } else {
        // Hacher le nouveau mot de passe
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);

        // Mettre à jour le mot de passe et invalider le jeton
        $update_stmt = $pdo->prepare("UPDATE users SET password = ?, password_reset_token = NULL, password_reset_expires_at = NULL WHERE id = ?");
        if ($update_stmt->execute([$hashed_password, $user_id])) {
            $_SESSION['admin_message'] = "Votre mot de passe a été réinitialisé avec succès. Vous pouvez maintenant vous connecter.";
            $_SESSION['admin_message_type'] = 'success';
            header('Location: login.php');
            exit();
        } else {
            $message = "Une erreur est survenue lors de la mise à jour de votre mot de passe.";
            $message_type = "error";
        }
    }
}
?>

<div class="animate" style="max-width: 500px; margin: 80px auto;">
    <div class="card">
        <h2 style="text-align: center; margin-bottom: 25px;">Réinitialiser le mot de passe</h2>

        <?php if ($message): ?>
            <div style="background: <?php echo ($message_type === 'success') ? 'rgba(52, 199, 89, 0.1)' : (($message_type === 'info') ? 'rgba(0, 122, 255, 0.1)' : 'rgba(255, 59, 48, 0.1)'); ?>; 
                        color: <?php echo ($message_type === 'success') ? '#34c759' : (($message_type === 'info') ? 'var(--ios-blue)' : 'var(--ios-red)'); ?>; 
                        padding: 12px; border-radius: 10px; margin-bottom: 20px; font-size: 14px; text-align: center;">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($token) && !empty($user_id)): // Afficher le formulaire si le jeton est valide ?>
            <form method="POST" action="reset_password.php">
                <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">
                
                <label style="display:block; margin-bottom: 5px; color: var(--text-color-secondary); font-size: 14px;">Nouveau mot de passe</label>
                <div class="password-wrapper">
                    <input type="password" name="new_password" id="password" placeholder="Nouveau mot de passe" required 
                           pattern="(?=.*\d)(?=.*[a-z])(?=.*[A-Z])(?=.*[^\w\d\s]).{8,}"
                           title="Le mot de passe doit contenir au moins 8 caractères, une majuscule, une minuscule, un chiffre et un symbole.">
                    <button type="button" class="toggle-password" onclick="togglePasswordVisibility()">
                        <svg viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle><line x1="3" y1="21" x2="21" y2="3" class="eye-slash-line"></line></svg>
                    </button>
                    <span class="password-tooltip">Afficher</span>
                </div>

                <label style="display:block; margin-bottom: 5px; color: var(--text-color-secondary); font-size: 14px;">Confirmer le nouveau mot de passe</label>
                <div class="password-wrapper">
                    <input type="password" name="confirm_password" id="confirm_password" placeholder="Confirmer le nouveau mot de passe" required>
                    <button type="button" class="toggle-password" onclick="togglePasswordVisibility()">
                        <svg viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle><line x1="3" y1="21" x2="21" y2="3" class="eye-slash-line"></line></svg>
                    </button>
                    <span class="password-tooltip">Afficher</span>
                </div>
                <span id="password_match_error" class="error-message"></span>

                <button type="submit" class="btn" style="width: 100%; margin-top: 10px;">Réinitialiser le mot de passe</button>
            </form>
        <?php endif; ?>

        <?php if ($message_type === 'error' && !empty($message)): // Si une erreur est affichée et qu'il y a un message ?>
            <p style="margin-top: 20px; text-align: center; font-size: 14px; color: var(--text-color-secondary);">
                <a href="forgot_password.php<?php echo (!empty($unverified_email) ? '?email=' . urlencode($unverified_email) : ''); ?>" style="font-weight: 600; color: var(--ios-blue); text-decoration: underline;">Demander un nouveau lien de réinitialisation</a>
            </p>
        <?php endif; ?>

        <p style="margin-top: 25px; text-align: center; font-size: 14px; color: var(--text-color-secondary);">
            <a href="login.php" style="font-weight: 600;">Retour à la connexion</a>
        </p>
    </div>
</div>

<?php include('footer.php'); ?>