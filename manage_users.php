<?php
include('config.php');
include('header.php');

// Sécurité : seul un administrateur peut accéder à cette page
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: index.php');
    exit();
}

$message = "";
$message_type = "";

// Affichage des messages de succès ou d'erreur (par exemple, après une suppression ou modification)
if (isset($_SESSION['admin_message'])) {
    $message_type = $_SESSION['admin_message_type'] ?? 'info';
    $background_color = ($message_type === 'success') ? 'rgba(52, 199, 89, 0.1)' : 'rgba(255, 59, 48, 0.1)';
    $text_color = ($message_type === 'success') ? '#34c759' : 'var(--ios-red)';
    $message = $_SESSION['admin_message'];
    unset($_SESSION['admin_message']);
    unset($_SESSION['admin_message_type']);
}

$search = $_GET['search'] ?? '';
$role_filter = $_GET['role_filter'] ?? '';

$sql = "SELECT id, username, role, created_at FROM users";
$conditions = [];
$params = [];

if (!empty($search)) {
    $conditions[] = "username LIKE ?";
    $params[] = "%$search%";
}

if (!empty($role_filter)) {
    $conditions[] = "role = ?";
    $params[] = $role_filter;
}

if ($conditions) {
    $sql .= " WHERE " . implode(" AND ", $conditions);
}

$sql .= " ORDER BY created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<div class="animate" style="max-width: 900px; margin: 40px auto;">
    <div class="card">
        <h2 style="margin-bottom: 20px;"><i class="fa-solid fa-users"></i> Gestion des Utilisateurs</h2>

        <?php if ($message): ?>
            <div style="background: <?php echo ($message_type === 'success') ? 'rgba(52, 199, 89, 0.1)' : 'rgba(255, 59, 48, 0.1)'; ?>; color: <?php echo ($message_type === 'success') ? '#34c759' : 'var(--ios-red)'; ?>; padding: 15px; border-radius: 12px; margin-bottom: 20px;">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <form method="GET" action="manage_users.php" style="margin-bottom: 20px; display: flex; gap: 10px; flex-wrap: wrap; align-items: flex-end;">
            <div style="flex-grow: 1;">
                <label style="display:block; margin-bottom: 5px; color: var(--text-color-secondary); font-size: 14px;">Rechercher un identifiant</label>
                <input type="text" name="search" placeholder="Nom d'utilisateur..." value="<?php echo htmlspecialchars($search); ?>" style="margin-bottom: 0;">
            </div>
            <div>
                <label style="display:block; margin-bottom: 5px; color: var(--text-color-secondary); font-size: 14px;">Filtrer par rôle</label>
                <select name="role_filter" style="padding: 10px; border-radius: var(--border-radius-sm); border: 1px solid var(--border-color); background: var(--ios-bg-secondary); color: var(--text-color-primary); font-size: 15px;">
                    <option value="">Tous les rôles</option>
                    <option value="client" <?php echo $role_filter === 'client' ? 'selected' : ''; ?>>Client</option>
                    <option value="admin" <?php echo $role_filter === 'admin' ? 'selected' : ''; ?>>Admin</option>
                </select>
            </div>
            <button type="submit" class="btn">Filtrer</button>
            <?php if ($search || $role_filter): ?>
                <a href="manage_users.php" class="btn" style="background-color: var(--text-color-secondary);">Réinitialiser</a>
            <?php endif; ?>
        </form>

        <table style="width: 100%; border-collapse: collapse; margin-top: 20px;">
            <thead>
                <tr style="background-color: var(--ios-bg); text-align: left;">
                    <th style="padding: 12px; border-bottom: 1px solid var(--border-color);">ID</th>
                    <th style="padding: 12px; border-bottom: 1px solid var(--border-color);">Identifiant</th>
                    <th style="padding: 12px; border-bottom: 1px solid var(--border-color);">Rôle</th>
                    <th style="padding: 12px; border-bottom: 1px solid var(--border-color);">Créé le</th>
                    <th style="padding: 12px; border-bottom: 1px solid var(--border-color);">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($users)): ?>
                    <tr>
                        <td colspan="5" style="padding: 12px; text-align: center; color: var(--text-color-secondary);">Aucun utilisateur trouvé.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($users as $user): ?>
                        <tr style="border-bottom: 1px solid var(--border-color);">
                            <td style="padding: 12px;"><?php echo htmlspecialchars($user['id']); ?></td>
                            <td style="padding: 12px;"><?php echo htmlspecialchars($user['username']); ?></td>
                            <td style="padding: 12px;"><?php echo htmlspecialchars(ucfirst($user['role'])); ?></td>
                            <td style="padding: 12px;"><?php echo date('d/m/Y H:i', strtotime($user['created_at'])); ?></td>
                            <td style="padding: 12px;">
                                <a href="edit_user.php?id=<?php echo $user['id']; ?>" class="btn" style="padding: 6px 10px; font-size: 13px; background-color: var(--ios-blue);"><i class="fa-solid fa-edit"></i> Modifier</a>
                                <?php if ($user['username'] !== 'CARLOS'): // Empêche la suppression du PDG principal ?>
                                    <a href="delete_user.php?id=<?php echo $user['id']; ?>" class="btn" style="padding: 6px 10px; font-size: 13px; background-color: var(--ios-red); margin-left: 5px;" onclick="return confirm('Voulez-vous vraiment supprimer cet utilisateur ?');"><i class="fa-solid fa-trash"></i> Supprimer</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include('footer.php'); ?>