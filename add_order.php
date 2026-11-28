<?php
include('config.php');

// Sécurité : seul un administrateur peut accéder à cette page
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: index.php');
    exit();
}

// Traitement du formulaire d'ajout de commande
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $client_id = $_POST['client_id'] ?? '';
    $product_name = trim($_POST['product_name'] ?? '');
    $quantity = intval($_POST['quantity'] ?? 1);
    $category = trim($_POST['category'] ?? '');
    $price_paid = floatval($_POST['price_paid'] ?? 0);
    $destination = $_POST['destination'] ?? 'Bukavu';
    $payment_method = $_POST['payment_method'] ?? 'Especes';
    $response = ['success' => false, 'message' => 'Veuillez remplir tous les champs obligatoires.'];
    $product_image = null;
    
    // Paramètres de validation pour l'image
    $max_file_size = 2 * 1024 * 1024; // 2 Mo
    $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
    $image_error = false;

    // Gestion de l'upload de l'image
    if (isset($_FILES['product_image']) && $_FILES['product_image']['error'] === 0) {
        $file_tmp_name = $_FILES['product_image']['tmp_name'];
        $file_size = $_FILES['product_image']['size'];
        $file_type = mime_content_type($file_tmp_name);
        $file_ext = strtolower(pathinfo($_FILES['product_image']['name'], PATHINFO_EXTENSION));
        
        if ($file_size > $max_file_size) {
            $response['message'] = "La taille de l'image est trop grande (max 2 Mo).";
            $image_error = true;
        }
        elseif (!in_array($file_type, $allowed_types)) {
            $response['message'] = "Type de fichier non autorisé. Seuls JPG, PNG, GIF sont acceptés.";
            $image_error = true;
        }
        elseif (!in_array($file_ext, ['jpg', 'jpeg', 'png', 'gif'])) {
             $response['message'] = "Extension de fichier non autorisée. Seuls JPG, PNG, GIF sont acceptés.";
             $image_error = true;
        }
        else {
            $upload_dir = 'uploads/';
            if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
            $image_name = time() . '_' . basename($_FILES['product_image']['name']);
            if (move_uploaded_file($file_tmp_name, $upload_dir . $image_name)) {
                $product_image = $image_name;
            } else {
                $response['message'] = "Erreur lors de l'upload de l'image.";
                $image_error = true;
            }
        }
    }

    if (!$image_error && !empty($client_id) && !empty($product_name)) {
        $stmt = $pdo->prepare("INSERT INTO orders (user_id, product_name, quantity, category, destination, price_paid, payment_method, status, product_image) VALUES (?, ?, ?, ?, ?, ?, ?, 'en cours', ?)");
        if ($stmt->execute([$client_id, $product_name, $quantity, $category, $destination, $price_paid, $payment_method, $product_image])) {
            if (function_exists('logAdminAction')) {
                logAdminAction("Création de commande", "Commande '{$product_name}' (Qty: {$quantity}, Prix: {$price_paid}$) créée pour le client ID {$client_id} par {$_SESSION['username']}.");
            }
            $response['success'] = true;
            $response['message'] = "La commande a été enregistrée avec succès.";
        } else {
            $response['message'] = "Une erreur est survenue lors de l'enregistrement.";
        }
    }
    header('Content-Type: application/json'); // Assurez-vous que cette ligne est toujours présente
    echo json_encode($response);
    exit();
}

include('header.php');

// Récupération de la liste des clients existants pour le menu déroulant
$stmt = $pdo->query("SELECT id, username FROM users WHERE role = 'client' ORDER BY username ASC");
$clients = $stmt->fetchAll();
?>

<div class="animate" style="max-width: 600px; margin: 40px auto;">
    <div class="card">
        <h2 style="margin-bottom: 20px;">Nouvelle Commande</h2>
        
        <div id="form-message" style="display: none; padding: 15px; border-radius: 12px; margin-bottom: 20px; font-size: 14px; text-align: center;"></div>

        <form id="addOrderForm" method="POST" action="add_order.php" enctype="multipart/form-data">
            <label style="display:block; margin-bottom: 8px; color: var(--text-color-secondary);">Client destinataire</label>
            <select name="client_id" required style="width: 100%; padding: 12px; border-radius: 10px; border: 1px solid var(--border-color); margin-bottom: 20px; font-size: 16px; background: var(--ios-bg-secondary); color: var(--text-color-primary);">
                <option value="">-- Sélectionner un client --</option>
                <?php foreach ($clients as $client): ?>
                    <option value="<?php echo $client['id']; ?>"><?php echo htmlspecialchars($client['username']); ?></option>
                <?php endforeach; ?>
            </select>

            <label style="display:block; margin-bottom: 8px; color: var(--text-color-secondary);">Nom de la commande / Marchandise</label>
            <input type="text" name="product_name" placeholder="Ex: Cartons de vêtements" required style="background: var(--ios-bg-secondary); color: var(--text-color-primary);">

            <div style="display: flex; gap: 15px; margin-bottom: 20px;">
                <div style="flex: 1;">
                    <label style="display:block; margin-bottom: 8px; color: var(--text-color-secondary);">Quantité</label>
                    <input type="number" name="quantity" value="1" min="1" required style="margin-bottom: 0; background: var(--ios-bg-secondary); color: var(--text-color-primary);">
                </div>
                <div style="flex: 2;">
                    <label style="display:block; margin-bottom: 8px; color: var(--text-color-secondary);">Genre / Catégorie</label>
                    <select name="category" required style="width: 100%; padding: 12px; border-radius: 10px; border: 1px solid var(--border-color); margin-bottom: 0; font-size: 16px; background: var(--ios-bg-secondary); color: var(--text-color-primary);">
                        <option value="">-- Sélectionner une catégorie --</option>
                        <option value="Electronique">Électronique</option>
                        <option value="Textile">Textile</option>
                        <option value="Alimentaire">Alimentaire</option>
                        <option value="Autres">Autres</option>
                    </select>
                </div>
            </div>

            <label style="display:block; margin-bottom: 8px; color: var(--text-color-secondary);">Destination</label>
            <select name="destination" required style="width: 100%; padding: 12px; border-radius: 10px; border: 1px solid var(--border-color); margin-bottom: 20px; font-size: 16px; background: var(--ios-bg-secondary); color: var(--text-color-primary);">
                <option value="Bukavu">Bukavu</option>
                <option value="Goma">Goma</option>
            </select>

            <label style="display:block; margin-bottom: 8px; color: var(--text-color-secondary);">Mode de Paiement</label>
            <select name="payment_method" required style="width: 100%; padding: 12px; border-radius: 10px; border: 1px solid var(--border-color); margin-bottom: 20px; font-size: 16px; background: var(--ios-bg-secondary); color: var(--text-color-primary);">
                <option value="Especes">Espèces</option>
                <option value="Airtel Money">Airtel Money</option>
            </select>

            <label style="display:block; margin-bottom: 8px; color: var(--text-color-secondary);">Prix payé ($)</label>
            <input type="number" step="0.01" name="price_paid" placeholder="0.00" required style="background: var(--ios-bg-secondary); color: var(--text-color-primary);">

            <label style="display:block; margin-bottom: 8px; color: var(--text-color-secondary);">Photo du colis (Optionnel)</label>
            <div class="file-upload-wrapper" 
                 style="height: 100px; border: 2px dashed var(--border-color); border-radius: 15px; display: flex; flex-direction: column; align-items: center; justify-content: center; position: relative; cursor: pointer; background: var(--card-bg-secondary-tint); transition: border-color 0.3s ease; overflow: hidden;"
                 onmouseover="const img = this.querySelector('.file-upload-preview'); const zoom = this.querySelector('#zoomIcon'); if(img && img.style.display !== 'none') { img.style.transform='scale(1.1)'; zoom.style.display='flex'; }"
                 onmouseout="const img = this.querySelector('.file-upload-preview'); const zoom = this.querySelector('#zoomIcon'); if(img) { img.style.transform='scale(1)'; zoom.style.display='none'; }">
                <i class="fa-solid fa-cloud-arrow-up" style="font-size: 28px; color: var(--ios-blue); margin-bottom: 10px;"></i>
                <span style="font-size: 13px; color: var(--text-color-secondary); text-align: center; padding: 0 10px;">Cliquez ou glissez une photo ici</span>
                <input type="file" name="product_image" accept="image/*" onchange="previewImage(this)" style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; opacity: 0; cursor: pointer; z-index: 5;">
                <img class="file-upload-preview" src="#" alt="Aperçu" style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; object-fit: cover; border-radius: 13px; display: none; z-index: 2; transition: transform 0.4s cubic-bezier(0.4, 0, 0.2, 1);">
                <div id="zoomIcon" style="position: absolute; z-index: 3; color: white; font-size: 22px; display: none; pointer-events: none; background: rgba(0,0,0,0.4); width: 45px; height: 45px; border-radius: 50%; align-items: center; justify-content: center; backdrop-filter: blur(4px); transition: all 0.3s ease;">
                    <i class="fa-solid fa-magnifying-glass"></i>
                </div>
                <button type="button" id="removePhotoBtn" style="position: absolute; top: 10px; right: 10px; z-index: 10; background: var(--ios-red); color: white; border: none; border-radius: 50%; width: 28px; height: 28px; display: none; cursor: pointer; align-items: center; justify-content: center; box-shadow: 0 2px 8px rgba(0,0,0,0.3); transition: transform 0.2s ease;" onmouseover="this.style.transform='scale(1.1)'" onmouseout="this.style.transform='scale(1)'">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
            <div class="progress-container" id="uploadProgressBarContainer">
                <div class="progress-bar" id="uploadProgressBar"></div>
            </div>

            <div style="display: flex; gap: 15px; margin-top: 10px;">
                <button type="submit" class="btn" id="submitAddOrderBtn">Enregistrer la commande</button>
                <button type="button" class="btn btn-clear" id="clearFormBtn" style="background: transparent; color: var(--text-color-secondary); border: 1px solid var(--border-color);"><i class="fa-solid fa-trash-can" style="margin-right: 8px;"></i> Vider</button>
                <a href="dashboard.php" class="btn" style="background: var(--text-color-secondary);">Annuler</a>
            </div>
        </form>
    </div>
</div>

<?php include('footer.php'); ?>