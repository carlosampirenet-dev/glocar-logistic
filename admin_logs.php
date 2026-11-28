<?php
include('config.php');
include('header.php');

// Sécurité : Seul le PDG CARLOS peut accéder à cette page
if (!isset($_SESSION['user_id']) || $_SESSION['username'] !== 'CARLOS') {
    header('Location: index.php');
    exit();
}

// --- Pagination ---
$logs_per_page = 10; // Nombre de logs par page
$current_page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($current_page - 1) * $logs_per_page;

$logs = [];
$total_logs = 0;
try {
    // Compter le nombre total de logs
    $count_stmt = $pdo->query("SELECT COUNT(*) FROM admin_logs");
    $total_logs = $count_stmt->fetchColumn();
    $total_pages = ceil($total_logs / $logs_per_page);

    // Récupérer les logs pour la page actuelle
    $stmt = $pdo->prepare("SELECT al.*, u.username as admin_username 
                           FROM admin_logs al 
                           JOIN users u ON al.admin_id = u.id 
                           ORDER BY al.timestamp DESC 
                           LIMIT :limit OFFSET :offset");
    $stmt->bindParam(':limit', $logs_per_page, PDO::PARAM_INT);
    $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $logs = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // S'assurer que la page actuelle est valide
    if ($current_page > $total_pages && $total_pages > 0) {
        header('Location: admin_logs.php?page=' . $total_pages); // Rediriger vers la dernière page
        exit();
    }
} catch (PDOException $e) {
    error_log("Erreur lors de la récupération des logs admin: " . $e->getMessage());
    // Afficher un message d'erreur générique à l'utilisateur
    $logs = []; // S'assurer que $logs est vide pour éviter des erreurs d'affichage
    $_SESSION['admin_message'] = "Impossible de récupérer les logs d'administration.";
    $_SESSION['admin_message_type'] = 'error';
}

?>

<div class="animate" style="max-width: 1000px; margin: 40px auto;">
    <div class="card">
        <h2 style="margin-bottom: 20px;"><i class="fa-solid fa-clipboard-list"></i> Journaux d'Activités Administrateur</h2>

        <?php if (isset($_SESSION['admin_message'])): ?>
            <div style="background: <?php echo ($_SESSION['admin_message_type'] === 'success') ? 'rgba(52, 199, 89, 0.1)' : 'rgba(255, 59, 48, 0.1)'; ?>; color: <?php echo ($_SESSION['admin_message_type'] === 'success') ? '#34c759' : 'var(--ios-red)'; ?>; padding: 15px; border-radius: 12px; margin-bottom: 20px;">
                <?php echo htmlspecialchars($_SESSION['admin_message']); ?>
            </div>
            <?php 
                unset($_SESSION['admin_message']);
                unset($_SESSION['admin_message_type']);
            ?>
        <?php endif; ?>

        <table style="width: 100%; border-collapse: collapse; margin-top: 20px;">
            <thead>
                <tr style="background-color: var(--ios-bg); text-align: left;">
                    <th style="padding: 12px; border-bottom: 1px solid var(--border-color);">ID Log</th>
                    <th style="padding: 12px; border-bottom: 1px solid var(--border-color);">Admin</th>
                    <th style="padding: 12px; border-bottom: 1px solid var(--border-color);">Action</th>
                    <th style="padding: 12px; border-bottom: 1px solid var(--border-color);">Détails</th>
                    <th style="padding: 12px; border-bottom: 1px solid var(--border-color);">Date/Heure</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($logs)): ?>
                    <tr>
                        <td colspan="5" style="padding: 12px; text-align: center; color: var(--text-color-secondary);">Aucune activité d'administrateur enregistrée.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($logs as $log): ?>
                        <tr style="border-bottom: 1px solid var(--border-color);">
                            <td style="padding: 12px;"><?php echo htmlspecialchars($log['id']); ?></td>
                            <td style="padding: 12px;"><?php echo htmlspecialchars($log['admin_username']); ?></td>
                            <td style="padding: 12px;"><?php echo htmlspecialchars($log['action_description']); ?></td>
                            <td style="padding: 12px; font-size: 14px; color: var(--text-color-secondary);"><?php echo htmlspecialchars($log['action_details']); ?></td>
                            <td style="padding: 12px; font-size: 14px;"><?php echo date('d/m/Y H:i:s', strtotime($log['timestamp'])); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>

        <?php if ($total_pages > 1): ?>
            <div style="display: flex; justify-content: center; margin-top: 30px; gap: 10px;">
                <?php if ($current_page > 1): ?>
                    <a href="admin_logs.php?page=<?php echo $current_page - 1; ?>" class="btn" style="background-color: var(--text-color-secondary);">Précédent</a>
                <?php endif; ?>

                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                    <a href="admin_logs.php?page=<?php echo $i; ?>" 
                       class="btn <?php echo ($i == $current_page) ? 'active' : ''; ?>"
                       style="<?php echo ($i == $current_page) ? 'background-color: var(--ios-blue);' : 'background-color: var(--border-color); color: var(--text-color-primary);'; ?>">
                        <?php echo $i; ?>
                    </a>
                <?php endfor; ?>

                <?php if ($current_page < $total_pages): ?>
                    <a href="admin_logs.php?page=<?php echo $current_page + 1; ?>" class="btn" style="background-color: var(--text-color-secondary);">Suivant</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include('footer.php'); ?>