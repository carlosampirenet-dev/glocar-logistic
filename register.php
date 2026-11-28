<?php include('config.php'); ?>
<?php
include('header.php');

// Redirection si l'utilisateur est déjà connecté
if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit();
}

$error = "";
$success = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $email = trim($_POST['email']);

    if (!empty($username) && !empty($email) && !empty($password) && !empty($confirm_password)) {
        if (!preg_match('/^[a-zA-ZÀ-ÿ ]+$/', $username)) {
            $error = "L'identifiant ne doit contenir que des lettres et des espaces.";
        } elseif ($password !== $confirm_password) {
            $error = "Les mots de passe ne correspondent pas.";
        } else {
            // Vérification si l'identifiant ou l'email existe déjà
            $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
            $stmt->execute([$username, $email]);
            if ($stmt->fetch()) { // Si un résultat est trouvé, l'identifiant ou l'email est déjà pris
                $error = "Cet identifiant ou cet e-mail est déjà utilisé.";
            } else {
                // Hachage du mot de passe pour la sécurité
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                
                // Insertion du nouveau client (vérifié par défaut) sans numéro de téléphone
                $stmt = $pdo->prepare("INSERT INTO users (username, email, password, role, email_verified) VALUES (?, ?, ?, 'client', 1)");
                if ($stmt->execute([$username, $email, $hashed_password])) {
                    $success = "Votre compte a été créé avec succès ! Vous pouvez maintenant vous connecter.";
                } else {
                    $error = "Une erreur est survenue lors de l'enregistrement.";
                }
            }
        }
    } else {
        $error = "Veuillez remplir tous les champs, y compris l'e-mail.";
    }
}
?>

<div class="animate" style="max-width: 400px; margin: 80px auto;">
    <div class="card">
        <img src="img/glocar.jpeg" alt="Logo GLOCAR" style="width: 80px; display: block; margin: 0 auto 20px auto; border-radius: 15px;">
        <h2 style="text-align: center; margin-bottom: 25px;">Créer un compte</h2>

        <?php if ($error): ?>
            <div style="background: rgba(255, 59, 48, 0.1); color: var(--ios-red); padding: 12px; border-radius: 10px; margin-bottom: 20px; font-size: 14px; text-align: center;">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div style="background: rgba(52, 199, 89, 0.1); color: #34c759; padding: 12px; border-radius: 10px; margin-bottom: 20px; font-size: 14px; text-align: center;">
                <?php echo htmlspecialchars($success); ?> <a href="login.php" style="color: inherit; text-decoration: underline; font-weight: 600;">Se connecter</a>
            </div>
        <?php endif; ?>

        <form method="POST" action="register.php" autocomplete="off">
            <label style="display:block; margin-bottom: 5px; color: var(--text-color-secondary); font-size: 14px;">Identifiant</label>
            <input type="text" name="username" placeholder="Choisissez un nom d'utilisateur" required autocomplete="off" pattern="[a-zA-ZÀ-ÿ ]+" title="L'identifiant ne doit contenir que des lettres et des espaces.">

            <label style="display:block; margin-bottom: 5px; color: var(--text-color-secondary); font-size: 14px;">Adresse E-mail</label>
            <input type="email" name="email" placeholder="Votre adresse e-mail" required autocomplete="off">

            <label style="display:block; margin-bottom: 5px; color: var(--text-color-secondary); font-size: 14px;">Mot de passe</label>
            <div class="password-wrapper">
                <input type="password" name="password" id="password" placeholder="••••••••" required autocomplete="new-password"
                       pattern="(?=.*\d)(?=.*[a-z])(?=.*[A-Z])(?=.*[^\w\d\s]).{8,}">
                <button type="button" class="toggle-password" id="toggleBtn" onclick="togglePasswordVisibility()">
                    <svg viewBox="0 0 24 24">
                        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                        <circle cx="12" cy="12" r="3"></circle>
                        <line x1="3" y1="21" x2="21" y2="3" class="eye-slash-line"></line>
                    </svg>
                </button>
                <span class="password-tooltip">Afficher</span>
            </div>

            <label style="display:block; margin-bottom: 5px; color: var(--text-color-secondary); font-size: 14px;">Confirmer le mot de passe</label>
            <div class="password-wrapper">
                <input type="password" name="confirm_password" id="confirm_password" placeholder="••••••••" required>
                <button type="button" class="toggle-password" onclick="togglePasswordVisibility()">
                    <svg viewBox="0 0 24 24">
                        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                        <circle cx="12" cy="12" r="3"></circle>
                        <line x1="3" y1="21" x2="21" y2="3" class="eye-slash-line"></line>
                    </svg>
                </button>
                <span class="password-tooltip">Afficher</span>
            </div>
            <span id="password_match_error" class="error-message"></span>

            <button type="submit" class="btn" style="width: 100%; margin-top: 10px;">S'inscrire</button>
        </form>

        <p style="margin-top: 25px; text-align: center; font-size: 14px; color: var(--text-color-secondary);">
            Déjà membre ? <a href="login.php" style="font-weight: 600;">Se connecter</a>
        </p>
    </div>
</div>

<?php include('footer.php'); ?>