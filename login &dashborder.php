<?php
include('config.php');
include('header.php');

if (!isset($_SESSION['user_id'])) { header('Location: login.php'); exit(); }

// ... dans la boucle foreach ($all_orders as ) ...
 = (['status'] == 'reçu') ? 'green' : 'orange';
 = (['status'] == 'en cours') ? 'reçu' : 'en cours'; // Détermine le statut suivant
echo "<div class='card animate'>
        <strong>Client :</strong> " . htmlspecialchars(['username']) . " <br>
        <strong>Produit :</strong> " . htmlspecialchars(['product_name']) . " <br>
        <strong>Statut :</strong> <span style='color:'>" . htmlspecialchars(['status']) . "</span>
        <form method='POST' action='update_status.php' style='margin-top: 15px;'>
            <input type='hidden' name='order_id' value='" . ['id'] . "'>
            <input type='hidden' name='new_status' value='" .  . "'>
            <button type='submit' class='btn' style='font-size: 14px; padding: 8px 15px;'>Marquer comme " .  . "</button>
        </form>
      </div>";
<?php
include('config.php');

// Sécurité : seul un administrateur peut modifier le statut
if (!isset($_SESSION['user_id']) || ['role'] !== 'admin') {
    header('Location: login.php');
    exit();
}

if (['REQUEST_METHOD'] === 'POST') {
     = ['order_id'] ?? 0;
     = ['new_status'] ?? '';

    // Validation basique
    if ( && in_array(, ['en cours', 'reçu'])) {
         = ->prepare("UPDATE orders SET status = ? WHERE id = ?");
        ->execute([, ]);
    }
}

header('Location: dashboard.php'); // Redirige vers le tableau de bord après la mise à jour
exit();
$user_id = $_SESSION['user_id'];
$username = $_SESSION['username'];
$role = $_SESSION['role'];

echo "<h2 class='animate'>Bienvenue, $username</h2>";

if ($role == 'admin') {
    // Vue Administrateur
    echo "<div class='card'><h3>Gestion Admin</h3>";
    echo "<form method='POST' action='add_admin.php'>
            <input type='text' name='new_user' placeholder='Identifiant' required>
            <input type='password' name='new_pass' placeholder='Mot de passe' required>
            <button type='submit' class='btn'>Ajouter un Admin</button>
          </form></div>";
} else {
    // Vue Client
    $stmt = $pdo->prepare("SELECT * FROM orders WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $orders = $stmt->fetchAll();

    echo "<h3>Mes Commandes</h3>";
    foreach ($orders as $order) {
        $status_color = ($order['status'] == 'reçu') ? 'green' : 'orange';
        echo "<div class='card'>
                <strong>Produit :</strong> {$order['product_name']} <br>
                <strong>Statut :</strong> <span style='color:$status_color'>{$order['status']}</span>
              </div>";
    }
}
?>
