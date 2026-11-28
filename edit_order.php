<?php
include('config.php');
include('header.php');

// Sécurité : seul un administrateur peut accéder à cette page
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: index.php');
    exit();
}

$order_id = $_GET['id'] ?? null;
if (!$order_id) {
    $_SESSION['admin_message'] = "ID de commande manquant.";
    $_SESSION['admin_message_type'] = 'error';
    header('Location: dashboard.php');
    exit();
}

$response = ['success' => false, 'message' => ''];
$message = "";
$message_type = "";

// Récupérer les détails de la commande existante
$stmt = $pdo->prepare("SELECT orders.*, users.username FROM orders JOIN users ON orders.user_id = users.id WHERE orders.id = ?");
$stmt->execute([$order_id]);
$order = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$order) {
    $_SESSION['admin_message'] = "Commande introuvable.";
    $_SESSION['admin_message_type'] = 'error';
    header('Location: dashboard.php');
    exit();
}

// Sécurité : interdire la modification si la commande est déjà livrée (reçu)
if ($order['status'] === 'reçu') {
    $_SESSION['admin_message'] = "Sécurité : Une commande livrée ne peut plus être modifiée.";
    $_SESSION['admin_message_type'] = 'error';
    header('Location: dashboard.php');
    exit();
}

// Traitement du formulaire de mise à jour de la commande (via AJAX)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $new_product_name = trim($_POST['product_name'] ?? $order['product_name']);
    $new_quantity = intval($_POST['quantity'] ?? $order['quantity']);
    $new_category = trim($_POST['category'] ?? $order['category']);
    $new_price_paid = floatval($_POST['price_paid'] ?? $order['price_paid']);
    $new_destination = $_POST['destination'] ?? $order['destination'];
    $new_payment_method = $_POST['payment_method'] ?? $order['payment_method'];
    $delete_image = isset($_POST['delete_image']);
    $current_image = $order['product_image'];
    $product_image_path = $current_image; // Par défaut, conserve l'image actuelle

    // Gérer la suppression de l'image existante
    if ($delete_image && $current_image) {
        $file_to_delete = 'uploads/' . $current_image;
        if (file_exists($file_to_delete)) {
            unlink($file_to_delete); // Supprimer le fichier physique
        }
        $product_image_path = null; // Supprimer le chemin de l'image de la DB
    }

    // Gérer l'upload d'une nouvelle image (remplacera l'ancienne si elle existe)
    if (isset($_FILES['product_image']) && $_FILES['product_image']['error'] === 0) {
        $upload_dir = 'uploads/';
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);

        $image_name = time() . '_' . basename($_FILES['product_image']['name']);
        $target_file = $upload_dir . $image_name;

        if (move_uploaded_file($_FILES['product_image']['tmp_name'], $target_file)) {
            // Supprimer l'ancienne image si une nouvelle est uploadée et que l'ancienne existe (et n'a pas été supprimée par la checkbox)
            if ($current_image && $current_image !== $product_image_path && file_exists('uploads/' . $current_image)) {
                unlink('uploads/' . $current_image);
            }
            $product_image_path = $image_name;
        } else {
            $response['message'] = "Erreur lors de l'upload de la nouvelle image.";
            // Ne pas exit ici, laisser la logique de mise à jour de la DB se faire
        }
    }

    // Mettre à jour la base de données
    if (empty($message)) {
        $update_stmt = $pdo->prepare("UPDATE orders SET product_name = ?, quantity = ?, category = ?, destination = ?, price_paid = ?, payment_method = ?, product_image = ? WHERE id = ?");
        if ($update_stmt->execute([$new_product_name, $new_quantity, $new_category, $new_destination, $new_price_paid, $new_payment_method, $product_image_path, $order_id])) {
            logAdminAction("Modification de commande", "Commande #{$order_id} modifiée (Produit: {$new_product_name}, Qty: {$new_quantity}, Prix: {$new_price_paid}$) par {$_SESSION['username']}.");
            $response['success'] = true;
            $response['message'] = "Commande #$order_id mise à jour avec succès.";
        } else {
            $response['message'] = "Erreur lors de la mise à jour de la commande.";
        }
    }
    header('Content-Type: application/json');
    echo json_encode($response);
    exit();
}

// Re-récupérer les détails de la commande après une tentative de soumission pour afficher l'état actuel
$stmt = $pdo->prepare("SELECT orders.*, users.username FROM orders JOIN users ON orders.user_id = users.id WHERE orders.id = ?");
$stmt->execute([$order_id]);
$order = $stmt->fetch(PDO::FETCH_ASSOC);

?>

<div class="animate" style="max-width: 600px; margin: 40px auto;">
    <div class="card">
        <h2 style="margin-bottom: 20px;">Modifier Commande #<?php echo htmlspecialchars($order['id']); ?></h2>
        <p>Client: <?php echo htmlspecialchars($order['username']); ?></p>

        <div id="form-message" style="display: none; padding: 15px; border-radius: 12px; margin-bottom: 20px; font-size: 14px; text-align: center;"></div>

        <form id="editOrderForm" method="POST" action="edit_order.php?id=<?php echo htmlspecialchars($order_id); ?>">
            <label style="display:block; margin-bottom: 8px; color: var(--text-color-secondary);">Description de la marchandise</label>
            <input type="text" name="product_name" value="<?php echo htmlspecialchars($order['product_name']); ?>" required style="background: var(--ios-bg-secondary); color: var(--text-color-primary);">

            <div style="display: flex; gap: 15px; margin-bottom: 20px;">
                <div style="flex: 1;">
                    <label style="display:block; margin-bottom: 8px; color: var(--text-color-secondary);">Quantité</label>
                    <input type="number" name="quantity" value="<?php echo htmlspecialchars($order['quantity']); ?>" min="1" required style="margin-bottom: 0; background: var(--ios-bg-secondary); color: var(--text-color-primary);">
                </div>
                <div style="flex: 2;">
                    <label style="display:block; margin-bottom: 8px; color: var(--text-color-secondary);">Genre / Catégorie</label>
                    <select name="category" required style="width: 100%; padding: 12px; border-radius: 10px; border: 1px solid var(--border-color); margin-bottom: 0; font-size: 16px; background: var(--ios-bg-secondary); color: var(--text-color-primary);">
                        <option value="">-- Sélectionner une catégorie --</option>
                        <option value="Electronique" <?php echo ($order['category'] == 'Electronique') ? 'selected' : ''; ?>>Électronique</option>
                        <option value="Textile" <?php echo ($order['category'] == 'Textile') ? 'selected' : ''; ?>>Textile</option>
                        <option value="Alimentaire" <?php echo ($order['category'] == 'Alimentaire') ? 'selected' : ''; ?>>Alimentaire</option>
                        <option value="Autres" <?php echo ($order['category'] == 'Autres') ? 'selected' : ''; ?>>Autres</option>
                    </select>
                </div>
            </div>

            <label style="display:block; margin-bottom: 8px; color: var(--text-color-secondary);">Destination</label>
            <select name="destination" required style="width: 100%; padding: 12px; border-radius: 10px; border: 1px solid var(--border-color); margin-bottom: 20px; font-size: 16px; background: var(--ios-bg-secondary); color: var(--text-color-primary);">
                <option value="Bukavu" <?php if($order['destination'] == 'Bukavu') echo 'selected'; ?>>Bukavu</option>
                <option value="Goma" <?php if($order['destination'] == 'Goma') echo 'selected'; ?>>Goma</option>
            </select>

            <label style="display:block; margin-bottom: 8px; color: var(--text-color-secondary);">Mode de Paiement</label>
            <select name="payment_method" required style="width: 100%; padding: 12px; border-radius: 10px; border: 1px solid var(--border-color); margin-bottom: 20px; font-size: 16px; background: var(--ios-bg-secondary); color: var(--text-color-primary);">
                <option value="Especes" <?php if($order['payment_method'] == 'Especes') echo 'selected'; ?>>Espèces</option>
                <option value="Airtel Money" <?php if($order['payment_method'] == 'Airtel Money') echo 'selected'; ?>>Airtel Money</option>
            </select>

            <label style="display:block; margin-bottom: 8px; color: var(--text-color-secondary);">Prix payé ($)</label>
            <input type="number" step="0.01" name="price_paid" value="<?php echo htmlspecialchars($order['price_paid']); ?>" required style="background: var(--ios-bg-secondary); color: var(--text-color-primary);">

            <label style="display:block; margin-bottom: 8px; color: var(--text-color-secondary); margin-top: 20px;">Photo du colis actuelle</label>
            <?php if ($order['product_image']): ?>
                <div style="margin-bottom:15px; overflow:hidden; border-radius:12px; border:1px solid var(--border-color); max-width: 200px;">
                    <img src="uploads/<?php echo htmlspecialchars($order['product_image']); ?>" style="width:100%; height:auto; display:block;">
                </div>
                <div style="margin-bottom: 20px;">
                    <input type="checkbox" name="delete_image" id="delete_image">
                    <label for="delete_image" style="color: var(--ios-red);">Supprimer l'image actuelle</label>
                </div>
            <?php else: ?>
                <p style="color: var(--text-color-secondary); margin-bottom: 20px;">Aucune image pour cette commande.</p>
            <?php endif; ?>

            <label style="display:block; margin-bottom: 8px; color: var(--text-color-secondary);">Télécharger une nouvelle photo (remplacera l'ancienne)</label>
            <div class="file-upload-wrapper" style="height: 100px; border: 2px dashed var(--border-color); border-radius: 15px; display: flex; flex-direction: column; align-items: center; justify-content: center; position: relative; cursor: pointer; background: var(--card-bg-secondary-tint); transition: border-color 0.3s ease; overflow: hidden;">
                <i class="fa-solid fa-cloud-arrow-up"></i> 
                <span>Cliquez pour changer la photo</span>
                <input type="file" name="product_image" accept="image/*" onchange="previewImage(this)">
                <img class="file-upload-preview" src="#" alt="Aperçu">
            </div>
            <div class="progress-container" id="uploadProgressBarContainer">
                <div class="progress-bar" id="uploadProgressBar"></div>
            </div>

            <div style="display: flex; gap: 15px; margin-top: 10px;">
                <button type="button" class="btn" id="submitEditOrderBtn">Mettre à jour la commande</button>
                <a href="dashboard.php" class="btn" style="background: var(--text-color-secondary);">Annuler</a>
            </div>
        </form>
    </div>
</div>

<?php include('footer.php'); ?>