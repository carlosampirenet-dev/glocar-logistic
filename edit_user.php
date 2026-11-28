<?php
include('config.php');
include('header.php');

// Sécurité : Seul le PDG principal peut modifier les comptes
if (!isset($_SESSION['user_id']) || $_SESSION['username'] !== 'CARLOS') {
    header('Location: index.php');
    exit();
}

$id = $_GET['id'] ?? null;
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$id]);
$user = $stmt->fetch();

if (!$user) { die("Utilisateur introuvable."); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $role = $_POST['role'];
    $email = trim($_POST['email']);
    $new_pass = $_POST['new_password'] ?? '';

    if (!empty($new_pass)) {
        $hashed_pass = password_hash($new_pass, PASSWORD_DEFAULT);
        $update = $pdo->prepare("UPDATE users SET role = ?, email = ?, password = ? WHERE id = ?");
        $params = [$role, $email, $hashed_pass, $id];
    } else {
        $update = $pdo->prepare("UPDATE users SET role = ?, email = ? WHERE id = ?");
        $params = [$role, $email, $id];
    }

    if ($update->execute($params)) {
        logAdminAction("Modification de compte", "Compte '{$user['username']}' mis à jour par PDG" . (!empty($new_pass) ? " (mot de passe réinitialisé)" : "") . ".");
        $_SESSION['admin_message'] = "Informations mises à jour.";
        $_SESSION['admin_message_type'] = 'success';
        header('Location: manage_users.php');
        exit();
    }
}
?>

<div class="animate" style="max-width: 500px; margin: 80px auto;">
    <div class="card">
        <h2>Modifier : <?php echo htmlspecialchars($user['username']); ?></h2>
        <form method="POST" style="margin-top: 20px;">
            <label>Adresse E-mail</label>
            <input type="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
            
            <label>Nouveau mot de passe (laisser vide pour ne pas changer)</label>
            <div class="password-wrapper" style="margin-bottom: 20px;">
                <input type="password" name="new_password" id="password" placeholder="••••••••" autocomplete="new-password">
                <button type="button" class="toggle-password" onclick="togglePasswordVisibility()">
                    <svg viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle><line x1="3" y1="21" x2="21" y2="3" class="eye-slash-line"></line></svg>
                </button>
            </div>

            <div style="margin-bottom: 20px;">
                <button type="button" class="btn" style="background: var(--text-color-secondary); font-size: 12px; padding: 5px 10px;" onclick="generateSecurePassword()">Générer un mot de passe fort</button>
                <span id="pass-hint" style="font-size: 12px; color: var(--ios-blue); margin-left: 10px; display: none;">Copié !</span>
            </div>

            <label>Rôle de l'utilisateur</label>
            <select name="role" style="width:100%; padding:12px; border-radius:10px; border:1px solid var(--border-color); margin-bottom:20px;">
                <option value="client" <?php if($user['role'] == 'client') echo 'selected'; ?>>Client</option>
                <option value="admin" <?php if($user['role'] == 'admin') echo 'selected'; ?>>Administrateur</option>
            </select>

            <button type="submit" class="btn" style="width:100%;">Enregistrer les modifications</button>
            <a href="manage_users.php" style="display:block; text-align:center; margin-top:15px; color:var(--text-color-secondary);">Retour</a>
        </form>
    </div>
</div>

<script>
function generateSecurePassword() {
    const charset = "abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*()_+";
    let retVal = "";
    for (let i = 0; i < 12; ++i) {
        retVal += charset.charAt(Math.floor(Math.random() * charset.length));
    }
    const passInput = document.getElementById('password');
    passInput.value = retVal;
    passInput.type = 'text';
    document.getElementById('pass-hint').style.display = 'inline';
}
</script>

<?php include('footer.php'); ?>