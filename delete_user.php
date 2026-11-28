<?php
include('config.php');

// Sécurité : Seul l'administrateur principal (ZETTA) peut supprimer des comptes
if (!isset($_SESSION['user_id']) || $_SESSION['username'] !== 'CARLOS') {
    header('Location: dashboard.php');
    exit();
}

if (isset($_GET['id'])) {
    $user_id_to_delete = intval($_GET['id']);

    // Empêcher l'administrateur de supprimer son propre compte par erreur
    if ($user_id_to_delete === $_SESSION['user_id']) {
        $_SESSION['admin_message'] = "Vous ne pouvez pas supprimer votre propre compte.";
        $_SESSION['admin_message_type'] = "error";
    } else {
        // 1. Suppression des fichiers physiques (images des colis)
        // Puisque ON DELETE CASCADE ne supprime pas les fichiers sur le disque, on le fait manuellement.
        $stmt_images = $pdo->prepare("SELECT product_image FROM orders WHERE user_id = ? AND product_image IS NOT NULL");
        $stmt_images->execute([$user_id_to_delete]);
        $images = $stmt_images->fetchAll(PDO::FETCH_COLUMN);

        foreach ($images as $img) {
            $file_path = 'uploads/' . $img;
            if (file_exists($file_path)) {
                unlink($file_path);
            }
        }

        // 2. Suppression de l'utilisateur en base de données
        // Note : Grâce aux contraintes "ON DELETE CASCADE" définies dans votre fichier Database.sql,
        // MySQL supprimera automatiquement toutes les commandes, messages et notifications associés.
        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
        
        if ($stmt->execute([$user_id_to_delete])) {
            logAdminAction("Suppression de compte", "Le compte utilisateur ID $user_id_to_delete a été supprimé.");
            $_SESSION['admin_message'] = "Le compte client et l'intégralité de ses données (commandes et messages) ont été supprimés.";
            $_SESSION['admin_message_type'] = "success";
        } else {
            $_SESSION['admin_message'] = "Erreur lors de la suppression du compte.";
            $_SESSION['admin_message_type'] = "error";
        }
    }
}

header('Location: manage_users.php');
exit();