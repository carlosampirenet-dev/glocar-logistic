<?php
include('config.php');
include('header.php');

// Sécurité : Seul le PDG CARLOS peut accéder à cette page
if (!isset($_SESSION['user_id']) || $_SESSION['username'] !== 'CARLOS') {
    header('Location: index.php');
    exit();
}

$logs_per_page = 20; // Nombre de lignes de log par page
$current_page = isset($_GET['page']) ? (int)$_GET['page'] : 1;

$email_logs = [];
$total_log_lines = 0;
$total_pages = 0;

if (file_exists(EMAIL_LOG_FILE)) {
    $log_file_content = file(EMAIL_LOG_FILE, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    $total_log_lines = count($log_file_content);
    $total_pages = ceil($total_log_lines / $logs_per_page);

    // Assurez-vous que la page actuelle est valide
    if ($current_page < 1) $current_page = 1;
    if ($current_page > $total_pages && $total_pages > 0) $current_page = $total_pages;
    if ($total_log_lines === 0) $current_page = 1; // Pas de logs, pas de page

    $start_index = ($current_page - 1) * $logs_per_page;
    $end_index = min($start_index + $logs_per_page, $total_log_lines);

    // Récupérer les lignes de log pour la page actuelle (en ordre inverse pour les plus récents en premier)
    for ($i = $end_index - 1; $i >= $start_index; $i--) {
        $email_logs[] = $log_file_content[$i];
    }
} else {
    $_SESSION['admin_message'] = "Le fichier de logs d'e-mails est introuvable.";
    $_SESSION['admin_message_type'] = 'error';
}

?>

<div class="animate" style="max-width: 1200px; margin: 40px auto; padding: 0 20px;">
    <div class="card">
        <h2 style="margin-bottom: 20px;"><i class="fa-solid fa-envelope-open-text"></i> Journaux d'Activités E-mails</h2>

        <?php if (isset($_SESSION['admin_message'])): ?>
            <div style="background: <?php echo ($_SESSION['admin_message_type'] === 'success') ? 'rgba(52, 199, 89, 0.1)' : 'rgba(255, 59, 48, 0.1)'; ?>; color: <?php echo ($_SESSION['admin_message_type'] === 'success') ? '#34c759' : 'var(--ios-red)'; ?>; padding: 15px; border-radius: 12px; margin-bottom: 20px;">
                <?php echo htmlspecialchars($_SESSION['admin_message']); ?>
            </div>
            <?php
                unset($_SESSION['admin_message']);
                unset($_SESSION['admin_message_type']);
            ?>
        <?php endif; ?>

        <?php if (empty($email_logs) && $total_log_lines === 0): ?>
            <p style="text-align: center; color: var(--text-color-secondary);">Aucune activité d'e-mail enregistrée pour le moment.</p>
        <?php else: ?>
            <div style="overflow-x: auto;">
                <table style="width: 100%; border-collapse: collapse; margin-top: 20px; font-size: 14px;">
                    <thead>
                        <tr style="background-color: var(--ios-bg); text-align: left;">
                            <th style="padding: 12px; border-bottom: 1px solid var(--border-color); width: 180px;">Date/Heure</th>
                            <th style="padding: 12px; border-bottom: 1px solid var(--border-color); width: 200px;">Destinataire</th>
                            <th style="padding: 12px; border-bottom: 1px solid var(--border-color); width: 250px;">Sujet</th>
                            <th style="padding: 12px; border-bottom: 1px solid var(--border-color);">Statut & Détails</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($email_logs as $log_entry):
                            // Exemple de format de log: [YYYY-MM-DD HH:MM:SS] DESTINATAIRE: email@example.com | SUJET: Sujet de l'email | STATUT: SUCCÈS | RAISON: ...
                            preg_match('/^\[(.*?)\] DESTINATAIRE: (.*?) \| SUJET: (.*?) \| STATUT: (.*?) \| RAISON: (.*)$/', $log_entry, $matches);
                            if (count($matches) === 6) {
                                $timestamp = $matches[1];
                                $recipient = $matches[2];
                                $subject = $matches[3];
                                $status = $matches[4];
                                $reason = $matches[5];
                            } else {
                                // Fallback pour les logs qui ne correspondent pas au format attendu
                                $timestamp = substr($log_entry, 1, 19);
                                $recipient = 'N/A';
                                $subject = 'N/A';
                                $status = 'INCONNU';
                                $reason = htmlspecialchars($log_entry);
                            }
                            $status_color = ($status === 'SUCCÈS') ? '#34c759' : 'var(--ios-red)';
                            ?>
                            <tr style="border-bottom: 1px solid var(--border-color);">
                                <td style="padding: 12px;"><?php echo htmlspecialchars($timestamp); ?></td>
                                <td style="padding: 12px;"><?php echo htmlspecialchars($recipient); ?></td>
                                <td style="padding: 12px;"><?php echo htmlspecialchars($subject); ?></td>
                                <td style="padding: 12px;">
                                    <span style="font-weight: bold; color: <?php echo $status_color; ?>;"><?php echo htmlspecialchars($status); ?></span>
                                    <?php if (!empty($reason) && $reason !== 'N/A'): ?>
                                        <br><small style="color: var(--text-color-secondary);"><?php echo htmlspecialchars($reason); ?></small>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($total_pages > 1): ?>
                <div style="display: flex; justify-content: center; margin-top: 30px; gap: 10px;">
                    <?php if ($current_page > 1): ?>
                        <a href="admin_email_logs.php?page=<?php echo $current_page - 1; ?>" class="btn" style="background-color: var(--text-color-secondary);">Précédent</a>
                    <?php endif; ?>

                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <a href="admin_email_logs.php?page=<?php echo $i; ?>"
                           class="btn <?php echo ($i == $current_page) ? 'active' : ''; ?>"
                           style="<?php echo ($i == $current_page) ? 'background-color: var(--ios-blue);' : 'background-color: var(--border-color); color: var(--text-color-primary);'; ?>">
                            <?php echo $i; ?>
                        </a>
                    <?php endfor; ?>

                    <?php if ($current_page < $total_pages): ?>
                        <a href="admin_email_logs.php?page=<?php echo $current_page + 1; ?>" class="btn" style="background-color: var(--text-color-secondary);">Suivant</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<?php include('footer.php'); ?>