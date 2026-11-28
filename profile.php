<?php
include('config.php');
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

include('header.php');

$user_id = $_SESSION['user_id'];
$message = "";
$message_type = "";

// Récupérer les informations actuelles de l'utilisateur
$stmt = $pdo->prepare("SELECT username, email, phone_number, push_enabled, sound_enabled FROM users WHERE id = ?");
$stmt->execute([$user_id]); // Correction: $user_id est déjà défini
$user = $stmt->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'update_email') {
        $new_email = trim($_POST['email']);
        if (!empty($new_email)) {
            // Vérifier si l'email est déjà utilisé par un autre compte
            $check = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
            $check->execute([$new_email, $user_id]);
            if ($check->fetch()) {
                $message = "Cet e-mail est déjà associé à un autre compte.";
                $message_type = "error";
            } else {
                $update = $pdo->prepare("UPDATE users SET email = ? WHERE id = ?");
                if ($update->execute([$new_email, $user_id])) {
                    $message = "Votre adresse e-mail a été mise à jour.";
                    $message_type = "success";
                    $user['email'] = $new_email;
                    if ($_SESSION['role'] === 'admin') logAdminAction("Changement Email", "L'admin a mis à jour son adresse de contact.");
                }
            }
        }
    } elseif ($action === 'update_phone') {
        $new_phone = trim($_POST['phone_number']);
        // Validation simple du format +243...
        if (!empty($new_phone) && !preg_match('/^\+243[0-9]{7,12}$/', $new_phone)) {
            $message = "Le numéro doit être au format international (+243).";
            $message_type = "error";
        } else {
            $update = $pdo->prepare("UPDATE users SET phone_number = ? WHERE id = ?");
            if ($update->execute([empty($new_phone) ? null : $new_phone, $user_id])) {
                $message = "Votre numéro de téléphone a été mis à jour.";
                $message_type = "success";
                $user['phone_number'] = $new_phone;
            }
        }
    } elseif ($action === 'update_notifications') {
        $sound_enabled = isset($_POST['sound_enabled']) ? 1 : 0;
        $push_enabled = isset($_POST['push_enabled']) ? 1 : 0;
        $update = $pdo->prepare("UPDATE users SET push_enabled = ?, sound_enabled = ? WHERE id = ?");
        if ($update->execute([$push_enabled, $sound_enabled, $user_id])) {
            $message = "Vos préférences de notification ont été mises à jour.";
            $message_type = "success";
            $user['sound_enabled'] = $sound_enabled;
            $user['push_enabled'] = $push_enabled;
            if ($_SESSION['role'] === 'admin') logAdminAction("Réglages Notifications", "L'admin a " . ($push_enabled ? "activé" : "désactivé") . " ses notifications push.");
        }
    } elseif ($action === 'update_password') {
        $current_pass = $_POST['current_password'];
        $new_pass = $_POST['new_password'];
        $confirm_pass = $_POST['confirm_password'];

        // Vérification du mot de passe actuel
        $stmt_pass = $pdo->prepare("SELECT password FROM users WHERE id = ?");
        $stmt_pass->execute([$user_id]);
        $stored_pass = $stmt_pass->fetchColumn();

        if (!password_verify($current_pass, $stored_pass)) {
            $message = "Le mot de passe actuel est incorrect.";
            $message_type = "error";
        } elseif ($new_pass !== $confirm_pass) {
            $message = "Les nouveaux mots de passe ne correspondent pas.";
            $message_type = "error";
        } elseif (!preg_match("/(?=.*\d)(?=.*[a-z])(?=.*[A-Z])(?=.*[^\w\d\s]).{8,}/", $new_pass)) {
            $message = "Le nouveau mot de passe ne respecte pas les critères de sécurité.";
            $message_type = "error";
        } else {
            $hashed = password_hash($new_pass, PASSWORD_DEFAULT);
            $update = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
            if ($update->execute([$hashed, $user_id])) {
                $message = "Votre mot de passe a été modifié avec succès.";
                $message_type = "success";
                if ($_SESSION['role'] === 'admin') logAdminAction("Changement de mot de passe", "L'administrateur a mis à jour ses propres accès.");
            }
        }
    }
}
?>

<div class="animate" style="max-width: 600px; margin: 40px auto;">
    <div class="card">
        <h2><i class="fa-solid fa-user-circle"></i> Mon Profil</h2>
        <p style="color: var(--text-color-secondary); margin-bottom: 25px;">Gérez vos informations personnelles et votre sécurité.</p>

        <?php if ($message): ?>
            <div style="background: <?php echo ($message_type === 'success') ? 'rgba(52, 199, 89, 0.1)' : 'rgba(255, 59, 48, 0.1)'; ?>; 
                        color: <?php echo ($message_type === 'success') ? '#34c759' : 'var(--ios-red)'; ?>; 
                        padding: 15px; border-radius: 12px; margin-bottom: 20px; text-align: center;">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="profile.php" style="margin-bottom: 40px;">
            <input type="hidden" name="action" value="update_email">
            <label style="display:block; margin-bottom: 5px; color: var(--text-color-secondary); font-size: 14px;">Identifiant (non modifiable)</label>
            <input type="text" value="<?php echo htmlspecialchars($user['username']); ?>" disabled style="opacity: 0.6; cursor: not-allowed;">
            
            <label style="display:block; margin-bottom: 5px; color: var(--text-color-secondary); font-size: 14px;">Adresse E-mail</label>
            <input type="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
            <button type="submit" class="btn" style="width: 100%;">Mettre à jour l'e-mail</button>
        </form>
        
        <hr style="border: 0; border-top: 1px solid var(--border-color); margin-bottom: 30px;">

        <form method="POST" action="profile.php" style="margin-bottom: 40px;">
            <input type="hidden" name="action" value="update_notifications">
            <h3 style="font-size: 18px; margin-bottom: 15px;">Paramètres de notification</h3>
            <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 15px;">
                <input type="checkbox" name="push_enabled" id="push_enabled" <?php echo ($user['push_enabled']) ? 'checked' : ''; ?> style="width: auto; margin-bottom: 0;">
                <label for="push_enabled" style="color: var(--text-color-primary); cursor: pointer;">Activer les notifications Push sur le bureau</label>
            </div>
            <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 15px;">
                <input type="checkbox" name="sound_enabled" id="sound_enabled" <?php echo ($user['sound_enabled']) ? 'checked' : ''; ?> style="width: auto; margin-bottom: 0;">
                <label for="sound_enabled" style="color: var(--text-color-primary); cursor: pointer;">Activer les notifications sonores</label>
            </div>

            <button type="submit" class="btn" style="width: 100%;">Enregistrer les préférences</button>
        </form>

        <p style="text-align: center; margin-top: 20px; font-size: 14px; color: var(--text-color-secondary);">
            Besoin d'aide pour activer les notifications ? <a href="help_notifications.php" style="font-weight: 600;">Voir le guide</a>
        </p>

        <hr style="border: 0; border-top: 1px solid var(--border-color); margin-bottom: 30px;">

        <form method="POST" action="profile.php" style="margin-bottom: 40px;">
            <input type="hidden" name="action" value="update_phone">
            <label style="display:block; margin-bottom: 5px; color: var(--text-color-secondary); font-size: 14px;">Numéro de téléphone</label>
            <input type="tel" name="phone_number" value="<?php echo htmlspecialchars($user['phone_number'] ?? ''); ?>" placeholder="+243..." autocomplete="tel">
            <p style="font-size: 12px; color: var(--text-color-secondary); margin-top: -15px; margin-bottom: 15px;">
                Un numéro commençant par +243 est requis pour les notifications SMS.
            </p>
            <button type="submit" class="btn" style="width: 100%;">Mettre à jour le numéro</button>
        </form>

        <hr style="border: 0; border-top: 1px solid var(--border-color); margin-bottom: 30px;">

        <form method="POST" action="profile.php">
            <input type="hidden" name="action" value="update_password">
            <h3 style="font-size: 18px; margin-bottom: 15px;">Changer le mot de passe</h3>
            
            <label style="display:block; margin-bottom: 5px; color: var(--text-color-secondary); font-size: 14px;">Mot de passe actuel</label>
            <input type="password" name="current_password" required placeholder="Mot de passe actuel">

            <label style="display:block; margin-bottom: 5px; color: var(--text-color-secondary); font-size: 14px;">Nouveau mot de passe</label>
            <input type="password" name="new_password" id="password" required placeholder="8+ caractères, Maj, Min, Chiffre, Symbole">

            <label style="display:block; margin-bottom: 5px; color: var(--text-color-secondary); font-size: 14px;">Confirmer le nouveau mot de passe</label>
            <input type="password" name="confirm_password" id="confirm_password" required placeholder="Confirmer">
            
            <button type="submit" class="btn" style="width: 100%; margin-top: 10px; background-color: var(--ios-blue-dark);">Sécuriser mon compte</button>
        </form>
    </div>
</div>

<?php include('footer.php'); ?>