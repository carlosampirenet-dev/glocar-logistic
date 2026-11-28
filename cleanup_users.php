<?php
/**
 * Script de nettoyage automatique (Comptes non vérifiés & Archives anciennes)
 * À exécuter via une tâche Cron (ex: une fois par jour)
 */
include('config.php');

// On désactive l'affichage des erreurs pour une exécution silencieuse en production, 
// mais on enregistre les erreurs dans le log système.
ini_set('display_errors', 0);

try {
    // 1. Suppression des comptes non vérifiés après 48 heures
    // DATE_SUB(NOW(), INTERVAL 48 HOUR) calcule la date exacte d'il y a deux jours
    $sql = "DELETE FROM users 
            WHERE email_verified = 0 
            AND created_at < DATE_SUB(NOW(), INTERVAL 48 HOUR)";

    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    $deletedUsersCount = $stmt->rowCount();

    // 2. Suppression définitive des commandes archivées depuis plus d'un an
    // On récupère d'abord les noms des fichiers images pour les supprimer physiquement du serveur
    $stmt_imgs = $pdo->prepare("SELECT product_image FROM orders WHERE is_archived = 1 AND created_at < DATE_SUB(NOW(), INTERVAL 1 YEAR) AND product_image IS NOT NULL");
    $stmt_imgs->execute();
    $images = $stmt_imgs->fetchAll(PDO::FETCH_COLUMN);

    foreach ($images as $img) {
        $file_path = 'uploads/' . $img;
        if (file_exists($file_path)) {
            unlink($file_path); // Suppression du fichier sur le disque
        }
    }

    $sql_orders = "DELETE FROM orders WHERE is_archived = 1 AND created_at < DATE_SUB(NOW(), INTERVAL 1 YEAR)";
    $stmt_orders = $pdo->prepare($sql_orders);
    $stmt_orders->execute();
    $deletedOrdersCount = $stmt_orders->rowCount();

    // Rapport d'exécution dans les logs système et à l'écran
    if ($deletedUsersCount > 0 || $deletedOrdersCount > 0) {
        $log_msg = "[" . date('Y-m-d H:i:s') . "] Nettoyage GLOCAR : $deletedUsersCount comptes expirés et $deletedOrdersCount commandes archivées supprimés.";
        error_log($log_msg);
        echo "Nettoyage réussi : $deletedUsersCount compte(s) et $deletedOrdersCount commande(s) supprimé(s).";
    } else {
        echo "Rien à nettoyer aujourd'hui.";
    }
} catch (PDOException $e) {
    error_log("[" . date('Y-m-d H:i:s') . "] Erreur Nettoyage GLOCAR : " . $e->getMessage());
    echo "Une erreur est survenue lors du nettoyage.";
}