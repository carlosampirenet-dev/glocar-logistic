<?php 
include('config.php'); 

// Redirection si l'utilisateur est déjà connecté
if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit();
}

include('header.php');

$error = "";
$ip = $_SERVER['REMOTE_ADDR'];

$type = $_GET['type'] ?? 'client'; // Déterminer le type de connexion attendu

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $expected_type = $_POST['expected_type'] ?? 'client';
    $type = $expected_type; // Maintient l'interface (Rouge/Bleu) cohérente après une erreur
    $recaptcha_response = $_POST['g-recaptcha-response'] ?? '';

    // --- VÉRIFICATION RECAPTCHA (TEMPORAIREMENT DÉSACTIVÉE POUR TEST) ---
    // $secret_key = "VOTRE_CLE_SECRETE_ICI"; // Remplacez par votre clé secrète Google
    // $verify_response = file_get_contents("https://www.google.com/recaptcha/api/siteverify?secret={$secret_key}&response={$recaptcha_response}");
    // $response_data = json_decode($verify_response);

    // if (!$response_data->success || $response_data->score < 0.5) {
    //     $error = "Échec de la vérification de sécurité (Activité suspecte détectée).";
    // }

    if (!empty($username) && !empty($password) && empty($error)) {
        // Préparation de la requête pour trouver l'utilisateur
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        // Vérification de l'existence et du mot de passe (haché avec password_verify)
        if ($user && password_verify($password, $user['password'])) {
            // Vérifier si le rôle correspond au type de connexion attendu (Admin ou Client)
            if ($expected_type === 'admin' && $user['role'] !== 'admin') {
                $error = "Accès refusé : Ce compte n'est pas un compte administrateur.";
            } elseif ($expected_type === 'client' && $user['role'] === 'admin') {
                $error = "Accès refusé : Les administrateurs doivent se connecter via l'Espace Admin.";
            } else {
                // Stockage des informations essentielles en session
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['role'] = $user['role'];
                
                // Déclencheur pour le message de bienvenue personnalisé lors du premier affichage du dashboard
                $_SESSION['show_welcome_msg'] = true;

                // --- GESTION DU "SE SOUVENIR DE MOI" ---
                if (isset($_POST['remember'])) {
                    $raw_token = bin2hex(random_bytes(32)); // Jeton aléatoire
                    $hashed_token = password_hash($raw_token, PASSWORD_DEFAULT);
                    
                    // On stocke le hash en base de données
                    $pdo->prepare("UPDATE users SET remember_token = ? WHERE id = ?")->execute([$hashed_token, $user['id']]);
                    
                    // On crée un cookie sécurisé (HttpOnly) valable 30 jours
                    $cookie_value = $user['id'] . ':' . $raw_token;
                    setcookie('remember_me', $cookie_value, time() + (86400 * 30), "/", "", false, true);
                }

                // Redirection vers le tableau de bord
                header('Location: dashboard.php');
                exit();
            }
        } else {
            $error = "Identifiant ou mot de passe incorrect.";
        }
    } else {
        $error = "Veuillez remplir tous les champs.";
    }
}
?>

<div class="animate" style="max-width: 400px; margin: 80px auto;">
    <div class="card">
        <h2 style="text-align: center; margin-bottom: 25px; color: <?php echo ($type === 'admin') ? 'var(--ios-red)' : 'var(--ios-blue)'; ?>;">
            <?php echo ($type === 'admin') ? '<i class="fa-solid fa-user-shield"></i> Espace Admin' : '<i class="fa-solid fa-user"></i> Espace Client'; ?>
        </h2>

        <?php if ($error): ?>
            <div style="background: rgba(255, 59, 48, 0.1); color: var(--ios-red); padding: 12px; border-radius: 10px; margin-bottom: 20px; font-size: 14px; text-align: center;">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="login.php" autocomplete="off">
            <input type="hidden" name="expected_type" value="<?php echo htmlspecialchars($type); ?>">
            <label style="display:block; margin-bottom: 5px; color: var(--text-color-secondary); font-size: 14px;">Identifiant</label>
            <input type="text" name="username" placeholder="Entrez votre identifiant" required autocomplete="off">

            <label style="display:block; margin-bottom: 5px; color: var(--text-color-secondary); font-size: 14px;">Mot de passe</label>
            <div class="password-wrapper">
                <input type="password" name="password" id="password" placeholder="••••••••" required autocomplete="new-password">
                <button type="button" class="toggle-password" id="toggleBtn" onclick="togglePasswordVisibility()">
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                        <circle cx="12" cy="12" r="3"></circle>
                        <line x1="3" y1="21" x2="21" y2="3" class="eye-slash-line"></line>
                    </svg>
                </button>
                <span class="password-tooltip">Afficher</span>
            </div>

            <div style="margin-bottom: 20px; display: flex; align-items: center; gap: 8px;">
                <input type="checkbox" name="remember" id="remember" style="width: auto; margin-bottom: 0;">
                <label for="remember" style="font-size: 14px; color: var(--text-color-secondary); cursor: pointer;">Se souvenir de moi</label>
            </div>

            <!-- Champ caché pour le jeton reCAPTCHA v3 -->
            <input type="hidden" name="g-recaptcha-response" id="g-recaptcha-response">

            <button type="submit" id="loginBtn" class="btn" style="width: 100%; margin-top: 10px; background-color: <?php echo ($type === 'admin') ? 'var(--ios-red)' : 'var(--ios-blue)'; ?>;">
                Connexion <?php echo ($type === 'admin') ? 'Administrateur' : 'Client'; ?>
            </button>
        </form>

        <script>
        // Le gestionnaire reCAPTCHA est désactivé temporairement
        // pour permettre la connexion sans clés API configurées.
        </script>

        <p style="margin-top: 25px; text-align: center; font-size: 14px; color: var(--text-color-secondary);">
            Besoin d'aide ? <a href="forgot_password.php" style="font-weight: 600;">Mot de passe oublié ?</a>
            <?php if($type === 'client'): ?><br><br>Nouveau ? <a href="register.php" style="font-weight: 600; color: var(--ios-blue);">Créer un compte</a><?php endif; ?>
        </p>
    </div>
</div>

<?php include('footer.php'); ?>