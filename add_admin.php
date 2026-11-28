<?php
session_start();

include('config.php'); // Inclure le fichier de configuration pour la connexion DB

// Sécurité : Seul le PDG CARLOS peut ajouter de nouveaux administrateurs
if (!isset($_SESSION['user_id']) || $_SESSION['username'] !== 'CARLOS') {
    header('Location: index.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $new_user = trim($_POST['new_user'] ?? '');
    $new_email = trim($_POST['new_email'] ?? '');
    $new_pass = $_POST['new_pass'] ?? '';

    if (empty($new_user) || empty($new_email) || empty($new_pass)) {
        $_SESSION['admin_message'] = "Veuillez remplir tous les champs.";
        $_SESSION['admin_message_type'] = 'error';
    } else {
        try {
            $hashed_pass = password_hash($new_pass, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (username, email, password, role, email_verified) VALUES (?, ?, ?, 'admin', 1)");
            $stmt->execute([$new_user, $new_email, $hashed_pass]);
            $_SESSION['admin_message'] = "L'administrateur '{$new_user}' a été ajouté avec succès.";
            logAdminAction("Ajout d'administrateur", "Admin '{$new_user}' ajouté par {$_SESSION['username']}.");
            $_SESSION['admin_message_type'] = 'success';
        } catch (PDOException $e) {
            $_SESSION['admin_message'] = "Erreur lors de l'ajout de l'administrateur : " . ($e->getCode() == 23000 ? "Cet identifiant existe déjà." : "Une erreur inattendue est survenue.");
            $_SESSION['admin_message_type'] = 'error';
        }
    }
}
// Redirection vers le tableau de bord après l'ajout
header('Location: dashboard.php');
exit();