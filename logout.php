<?php
include('config.php'); // Pour accéder à la DB et au session_start()
if (isset($_SESSION['user_id'])) {
    // Invalider le token en base de données
    $pdo->prepare("UPDATE users SET remember_token = NULL WHERE id = ?")->execute([$_SESSION['user_id']]);
}

// Supprimer le cookie côté client
if (isset($_COOKIE['remember_me'])) {
    setcookie('remember_me', '', time() - 3600, "/");
}

session_unset(); // Supprime toutes les variables de session
session_destroy(); // Détruit la session

// Redirige l'utilisateur vers la page de connexion
header('Location: login.php');
exit();