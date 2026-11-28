<?php
include('config.php');
if (!isset($_SESSION['user_id'])) { header('Location: login.php'); exit(); }

include('header.php');
 
$user_id = $_SESSION['user_id'];
$username = $_SESSION['username'];
$role = $_SESSION['role'];

// Récupérer le numéro de téléphone du client pour pré-remplir le paiement
$user_phone = "";
if ($role === 'client') {
    $u_stmt = $pdo->prepare("SELECT phone_number FROM users WHERE id = ?");
    $u_stmt->execute([$user_id]);
    $user_phone = $u_stmt->fetchColumn() ?? "";
}

// Gestion du filtre par année pour les graphiques
$selected_year = $_GET['filter_year'] ?? '';
$where_clause = "";
$chart_params = [];

if (!empty($selected_year)) {
    // Optimisation : Utilisation d'une plage de dates pour exploiter l'index sur created_at
    $where_clause = " WHERE created_at >= ? AND created_at <= ? ";
    $chart_params[] = $selected_year . "-01-01 00:00:00";
    $chart_params[] = $selected_year . "-12-31 23:59:59";
}

// Générer un jeton CSRF pour l'exportation
$_SESSION['export_token'] = bin2hex(random_bytes(32));
 
if (isset($_SESSION['show_welcome_msg'])) {
    // Message de bienvenue "Premium" lors de la première vue après connexion
    $welcome_icon = ($role === 'admin') ? 'fa-user-shield' : 'fa-handshake';
    $welcome_color = ($role === 'admin') ? 'var(--ios-red)' : 'var(--ios-blue)';
    
    echo "<div class='animate card' style='border-left: 5px solid $welcome_color; background: var(--card-bg-secondary-tint); padding: 30px; text-align: center; margin-bottom: 30px;'>";
    echo "<h2 style='margin: 0; color: $welcome_color;'><i class='fa-solid $welcome_icon'></i> Ravi de vous revoir, $username !</h2>";
    echo "<p style='margin-top: 10px; color: var(--text-color-secondary); font-size: 14px;'>Le système est prêt. Voici le résumé de votre activité logistique.</p>";
    echo "</div>";
    
    unset($_SESSION['show_welcome_msg']); // On supprime le flag pour que le message ne réapparaisse pas au refresh
} else {
    // Titre standard discret pour la navigation courante
    echo "<h2 class='animate' style='font-size: 1.5rem; margin-bottom: 30px; opacity: 0.8;'>$username — Tableau de bord</h2>";
}
 
// Optimisation : Fusion des requêtes de volume et de revenus par statut
$stats_stmt = $pdo->prepare("SELECT status, COUNT(*) as nb, SUM(price_paid) as revenue FROM orders " . $where_clause . " GROUP BY status");
$stats_stmt->execute($chart_params);
$raw_stats = $stats_stmt->fetchAll(PDO::FETCH_ASSOC);

$count_en_cours = 0; $count_recu = 0;
$rev_en_cours = 0; $rev_recu = 0;

foreach ($raw_stats as $row) {
    if ($row['status'] === 'en cours') {
        $count_en_cours = $row['nb'];
        $rev_en_cours = $row['revenue'];
    } elseif ($row['status'] === 'reçu') {
        $count_recu = $row['nb'];
        $rev_recu = $row['revenue'];
    }
}
$total_orders = $count_en_cours + $count_recu;

// Récupération des revenus par mois pour le graphique d'évolution
$monthly_stmt = $pdo->prepare("SELECT DATE_FORMAT(created_at, '%Y-%m') as month, SUM(price_paid) as revenue FROM orders " . $where_clause . " GROUP BY month ORDER BY month ASC");
$monthly_stmt->execute($chart_params);
$monthly_data = $monthly_stmt->fetchAll(PDO::FETCH_ASSOC);
$months = array_column($monthly_data, 'month');
$revenues = array_column($monthly_data, 'revenue');

// Optimisation : Fusion des requêtes de volume et de revenus par destination
$dest_stmt = $pdo->prepare("SELECT destination, COUNT(*) as count, SUM(price_paid) as revenue FROM orders " . $where_clause . " GROUP BY destination");
$dest_stmt->execute($chart_params);
$dest_data = $dest_stmt->fetchAll(PDO::FETCH_ASSOC);

$dest_counts = [];
$dest_revenues = [];
foreach ($dest_data as $row) {
    $dest_counts[$row['destination']] = $row['count'];
    $dest_revenues[$row['destination']] = $row['revenue'];
}

// Affichage des messages de succès ou d'erreur après l'ajout d'un admin
if (isset($_SESSION['admin_message'])) {
    $message_type = $_SESSION['admin_message_type'] ?? 'info'; // 'success' ou 'error'
    $background_color = ($message_type === 'success') ? 'rgba(52, 199, 89, 0.1)' : 'rgba(255, 59, 48, 0.1)';
    $text_color = ($message_type === 'success') ? '#34c759' : 'var(--ios-red)';
    echo "<div style='background: $background_color; color: $text_color; padding: 12px; border-radius: 10px; margin-bottom: 20px; font-size: 14px; text-align: center;'>";
    echo htmlspecialchars($_SESSION['admin_message']);
    echo "</div>";
    unset($_SESSION['admin_message']);
    unset($_SESSION['admin_message_type']);
}

if ($role == 'admin') {
    // Récupération des années uniques disponibles en base de données pour le filtre
    $years_stmt = $pdo->query("SELECT DISTINCT YEAR(created_at) as year FROM orders WHERE created_at IS NOT NULL ORDER BY year DESC");
    $available_years = $years_stmt->fetchAll(PDO::FETCH_COLUMN);

    echo "<form method='GET' action='dashboard.php' style='margin-bottom: 25px; display: flex; gap: 10px; align-items: flex-end;' class='animate'>
            <div>
                <label style='display:block; margin-bottom: 5px; color: var(--text-color-secondary); font-size: 14px;'>Filtrer les graphiques par année</label>
                <select name='filter_year' style='padding: 10px; border-radius: var(--border-radius-sm); border: 1px solid var(--border-color); background: var(--ios-bg-secondary); font-size: 15px;'>
                    <option value=''>Toutes les années</option>";
    foreach ($available_years as $yr) {
        $selected = ($yr == $selected_year) ? 'selected' : '';
        echo "<option value='$yr' $selected>$yr</option>";
    }
    echo "      </select>
            </div>
            <button type='submit' class='btn'>Filtrer</button>";
    if (!empty($selected_year)) {
        echo "<a href='dashboard.php' class='btn' style='background-color: var(--text-color-secondary);'>Réinitialiser</a>";
    }
    echo "</form>";

    echo "<div id='admin-dashboard-content'>"; // Start of admin-specific content wrapper for styling
    echo "<h3 style='margin-bottom: 25px;'>Statistiques Générales</h3>";
    echo "<div style='display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 20px;' class='animate'>
            <div class='card'>
                <h3><i class='fa-solid fa-chart-pie'></i> Volume par Statut</h3>
                <div style='max-width: 250px; margin: 0 auto;'>
                    <canvas id='orderChart'></canvas>
                </div>
            </div>
            <div class='card'>
                <h3><i class='fa-solid fa-chart-bar'></i> Revenus par Statut ($)</h3>
                <div style='max-width: 350px; margin: 0 auto;'>
                    <canvas id='revenueChart'></canvas>
                </div>
            </div>
            <div class='card'>
                <h3><i class='fa-solid fa-chart-line'></i> Évolution des Revenus</h3>
                <div style='max-width: 100%; margin: 0 auto;'>
                    <canvas id='monthlyRevenueChart'></canvas>
                </div>
            </div>
            <div class='card'>
                <h3><i class='fa-solid fa-map-marker-alt'></i> Volume par Destination</h3>
                <div style='max-width: 350px; margin: 0 auto;'>
                    <canvas id='destinationCountChart'></canvas>
                </div>
            </div>
            <div class='card'>
                <h3><i class='fa-solid fa-dollar-sign'></i> Revenus par Destination ($)</h3>
                <div style='max-width: 350px; margin: 0 auto;'>
                    <canvas id='destinationRevenueChart'></canvas>
                </div>
            </div>
          </div>";

    echo "<script>
    const ctx = document.getElementById('orderChart').getContext('2d');
    new Chart(ctx, {
        type: 'pie',
        data: {
            labels: ['En cours', 'Reçu'],
            datasets: [{
                data: [$count_en_cours, $count_recu],
                backgroundColor: ['#ff9500', '#34c759'],
                borderColor: ['#fff', '#fff'],
                borderWidth: 2
            }]
        },
        options: { plugins: { legend: { position: 'bottom' } } }
    });

    const ctx2 = document.getElementById('revenueChart').getContext('2d');
    new Chart(ctx2, {
        type: 'bar',
        data: {
            labels: ['En cours', 'Reçu'],
            datasets: [{
                label: 'Revenus ($)',
                data: [$rev_en_cours, $rev_recu],
                backgroundColor: ['#ff9500', '#34c759'],
                borderRadius: 8
            }]
        },
        options: { 
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true }
            }
        }
    });

    const ctx3 = document.getElementById('monthlyRevenueChart').getContext('2d');
    new Chart(ctx3, {
        type: 'line',
        data: {
            labels: " . json_encode($months) . ",
            datasets: [{
                label: 'Revenus Mensuels ($)',
                data: " . json_encode($revenues) . ",
                borderColor: '#007aff',
                backgroundColor: 'rgba(0, 122, 255, 0.1)',
                borderWidth: 3,
                fill: true,
                tension: 0.4,
                pointRadius: 5,
                pointBackgroundColor: '#007aff'
            }]
        },
        options: {
            scales: { y: { beginAtZero: true } }
        }
    });

    // Graphique du volume par destination
    const destCountCtx = document.getElementById('destinationCountChart').getContext('2d');
    new Chart(destCountCtx, {
        type: 'bar',
        data: {
            labels: ['Bukavu', 'Goma'],
            datasets: [{
                label: 'Nombre de commandes',
                data: [" . ($dest_counts['Bukavu'] ?? 0) . ", " . ($dest_counts['Goma'] ?? 0) . "],
                backgroundColor: ['#007aff', '#34c759'],
                borderRadius: 8
            }]
        },
        options: {
            plugins: { legend: { display: false } },
            scales: { y: { beginAtZero: true } }
        }
    });

    // Graphique des revenus par destination
    const destRevCtx = document.getElementById('destinationRevenueChart').getContext('2d');
    new Chart(destRevCtx, {
        type: 'bar',
        data: {
            labels: ['Bukavu', 'Goma'],
            datasets: [{
                label: 'Revenus ($)',
                data: [" . ($dest_revenues['Bukavu'] ?? 0) . ", " . ($dest_revenues['Goma'] ?? 0) . "],
                backgroundColor: ['#007aff', '#34c759'],
                borderRadius: 8
            }]
        },
        options: { 
            plugins: { legend: { display: false } },
            scales: { y: { beginAtZero: true } }
        }
    });
    </script>";

    echo "<h3 style='margin-top: 40px; margin-bottom: 25px;'>Actions Administrateur</h3>";
    echo "<div class='card animate'>
            <h3 style='margin-bottom: 20px;'><i class='fa-solid fa-gears'></i> Actions Administrateur</h3>
            
            <!-- Actions accessibles à tous les administrateurs -->
            <div style='display: flex; gap: 15px; flex-wrap: wrap; margin-bottom: 30px; align-items: flex-end;'>
                <a href='add_order.php' class='btn' style='background-color: var(--ios-blue); height: 45px;'><i class='fa-solid fa-plus'></i> Nouvelle Commande</a>
                
                <form method='GET' action='export_orders.php' style='display: flex; gap: 10px; align-items: flex-end;'>";
                    if (!empty($selected_year)) {
                        echo "<input type='hidden' name='filter_year' value='" . htmlspecialchars($selected_year) . "'>";
                    }
    echo "          <input type='hidden' name='export_token' value='" . htmlspecialchars($_SESSION['export_token']) . "'> 
                    <div style='display: flex; flex-direction: column;'><label style='font-size: 11px; margin-bottom:2px;'>Début</label><input type='date' name='start_date' style='padding:8px; margin-bottom:0; background: transparent;'></div>
                    <div style='display: flex; flex-direction: column;'><label style='font-size: 11px; margin-bottom:2px;'>Fin</label><input type='date' name='end_date' style='padding:8px; margin-bottom:0; background: transparent;'></div>
                    <div style='display: flex; flex-direction: column;'>
                        <label style='font-size: 11px; margin-bottom:2px;'>Statut</label>
                        <select name='status_filter' style='padding:8px; margin-bottom:0; background: var(--ios-bg-secondary); border: 1px solid var(--border-color); border-radius: 4px; color: var(--text-color-primary);'>
                            <option value=''>Tous</option>
                            <option value='en cours'>En cours</option>
                            <option value='reçu'>Livrées</option>
                        </select>
                    </div>
                    <button type='submit' class='btn' style='background-color: #34c759; height: 45px;'><i class='fa-solid fa-file-excel'></i> Export Excel</button>
                </form>
            </div>";

    // --- PRIVILÈGES PDG (Seulement CARLOS) ---
    if ($username === 'CARLOS') {
        echo "<hr style='border:0; border-top: 1px solid var(--border-color); margin-bottom: 25px;'>
              <h3 style='margin-bottom: 15px;'><i class='fa-solid fa-user-shield'></i> Administration Système (PDG)</h3>
              <div style='display: flex; gap: 15px; flex-wrap: wrap; margin-bottom: 25px;'>
                  <a href='manage_users.php' class='btn' style='background-color: #636366;'><i class='fa-solid fa-users'></i> Gestion Utilisateurs</a>
                  <a href='admin_logs.php' class='btn' style='background-color: #636366;'><i class='fa-solid fa-clipboard-list'></i> Logs Système</a>
                  <a href='admin_email_logs.php' class='btn' style='background-color: #636366;'><i class='fa-solid fa-envelope-open-text'></i> Logs E-mails</a>
                  <a href='annual_report.php' class='btn' style='background-color: #5856d6;'><i class='fa-solid fa-chart-pie'></i> Rapport Annuel</a> 
              </div>

              <div style='background: rgba(0, 122, 255, 0.05); padding: 15px; border-radius: 12px; border: 1px dashed var(--ios-blue);'>
                  <h4 style='margin-bottom: 10px;'>Recruter un nouvel Administrateur</h4>
                  <form method='POST' action='add_admin.php' style='display: flex; gap: 10px; flex-wrap: wrap;'>
                      <input type='text' name='new_user' placeholder='Identifiant' required autocomplete='off' style='flex: 1; min-width: 150px; margin-bottom: 0; background: var(--ios-bg-secondary); color: var(--text-color-primary);'>
                      <input type='email' name='new_email' placeholder='Adresse e-mail' required autocomplete='off' style='flex: 1; min-width: 150px; margin-bottom: 0; background: var(--ios-bg-secondary); color: var(--text-color-primary);'>
                      <div class='password-wrapper' style='flex: 1; min-width: 150px; margin-bottom: 0;'>
                          <input type='password' name='new_pass' placeholder='Mot de passe' required autocomplete='new-password' style='background: var(--ios-bg-secondary) !important; color: var(--text-color-primary); margin-bottom: 0;'>
                          <button type='button' class='toggle-password' onclick='togglePasswordVisibility()'>
                              <svg viewBox='0 0 24 24'><path d='M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z'></path><circle cx='12' cy='12' r='3'></circle><line x1='3' y1='21' x2='21' y2='3' class='eye-slash-line'></line></svg>
                          </button>
                          <span class='password-tooltip'>Afficher</span>
                      </div>
                      <button type='submit' class='btn' style='height: 45px;'>Ajouter Admin</button>
                  </form>
              </div>";
    }
    echo "</div>"; // End of admin-specific content wrapper

    $search = $_GET['search'] ?? '';
    $destination_filter = $_GET['destination_filter'] ?? '';
    $payment_method_filter = $_GET['payment_method_filter'] ?? '';
    echo "<h3>Toutes les Commandes Clients</h3>";
    echo "<form method='GET' action='dashboard.php' style='margin-bottom: 20px; display: flex; gap: 10px; flex-wrap: wrap; align-items: flex-end;' autocomplete='off'>
            <input type='text' name='search' placeholder='Rechercher par nom de client...' value='" . htmlspecialchars($search) . "' style='flex-grow: 1; margin-bottom: 0;'>
            <div>
                <label style='display:block; margin-bottom: 5px; color: var(--text-color-secondary); font-size: 14px;'>Destination</label> 
                <select name='destination_filter' style='padding: 8px; border-radius: var(--border-radius-sm); border: 1px solid var(--border-color); background: var(--ios-bg-secondary); font-size: 15px;'>
                    <option value=''>Toutes</option>
                    <option value='Bukavu' " . ($destination_filter === 'Bukavu' ? 'selected' : '') . ">Bukavu</option>
                    <option value='Goma' " . ($destination_filter === 'Goma' ? 'selected' : '') . ">Goma</option>
                </select>
            </div>
            <div>
                <label style='display:block; margin-bottom: 5px; color: var(--text-color-secondary); font-size: 14px;'>Paiement</label> 
                <select name='payment_method_filter' style='padding: 8px; border-radius: var(--border-radius-sm); border: 1px solid var(--border-color); background: var(--ios-bg-secondary); font-size: 15px;'>
                    <option value=''>Tous</option>
                    <option value='Especes' " . ($payment_method_filter === 'Especes' ? 'selected' : '') . ">Espèces</option>
                    <option value='Airtel Money' " . ($payment_method_filter === 'Airtel Money' ? 'selected' : '') . ">Airtel Money</option>
                </select>
            </div>
            <button type='submit' class='btn'>Rechercher</button>";
    if ($search || $destination_filter || $payment_method_filter) {
        echo "<a href='dashboard.php' class='btn' style='background-color: var(--text-color-secondary);'>Réinitialiser</a>";
    }
    echo "</form>";

    $admin_order_sql = "SELECT orders.*, users.username FROM orders JOIN users ON orders.user_id = users.id"; // Inclut tracking_number
    $admin_order_params = [];
    $admin_order_conditions = [];

    if (!empty($search)) { $admin_order_conditions[] = "users.username LIKE ?"; $admin_order_params[] = "%$search%"; }
    if (!empty($destination_filter)) { $admin_order_conditions[] = "orders.destination = ?"; $admin_order_params[] = $destination_filter; }
    if (!empty($payment_method_filter)) { $admin_order_conditions[] = "orders.payment_method = ?"; $admin_order_params[] = $payment_method_filter; }

    if ($admin_order_conditions) { $admin_order_sql .= " WHERE " . implode(" AND ", $admin_order_conditions); }
    $admin_order_sql .= " ORDER BY orders.created_at DESC";

    // Ajout de la colonne payment_client_confirmed à la sélection
    $admin_order_sql = str_replace("SELECT orders.*, users.username", "SELECT orders.*, users.username, orders.payment_client_confirmed", $admin_order_sql);


    $stmt = $pdo->prepare($admin_order_sql); 
    $stmt->execute($admin_order_params); 
    
    // On utilise $stmt->fetchAll() directement après l'exécution de la requête préparée. 
    $all_orders = $stmt->fetchAll();

    if (empty($all_orders)) {
        echo "<p style='text-align: center; color: var(--text-color-secondary); margin-top: 20px;'>Aucune commande trouvée avec les critères de recherche.</p>";
    } else {
        foreach ($all_orders as $order) {
            // Détection des transactions Mobile Money bloquées (dépassement du seuil de callback)
            $is_stuck = ($order['transaction_ref'] && !$order['payment_client_confirmed'] && $order['status'] === 'en cours' && (time() - strtotime($order['created_at']) > CALLBACK_TIMEOUT_THRESHOLD * 60));
            $stuck_card_style = $is_stuck ? "border: 2px solid var(--ios-red); box-shadow: 0 0 15px rgba(255, 59, 48, 0.2);" : "";

            $next_status = ($order['status'] == 'en cours') ? 'reçu' : 'en cours';
            echo "<div class='card animate' style='$stuck_card_style'>
                    " . ($is_stuck ? "
                    <div style='background: rgba(255, 59, 48, 0.1); color: var(--ios-red); padding: 10px; border-radius: 8px; margin-bottom: 15px; font-size: 13px; font-weight: 600;'>
                        <i class='fa-solid fa-triangle-exclamation'></i> ALERTE : Confirmation Mobile Money en retard (+" . CALLBACK_TIMEOUT_THRESHOLD . " min). Vérifiez manuellement !
                    </div>" : "") . "
                    " . ($order['product_image'] ? "
                    <div style='margin-bottom:15px; overflow:hidden; border-radius:12px; border:1px solid var(--border-color);'> 
                        <img src='uploads/" . htmlspecialchars($order['product_image']) . "' style='width:100%; height:200px; object-fit:cover; display:block;'>
                    </div>" : "") . "

                    <p><strong>Client :</strong> " . htmlspecialchars($order['username']) . "</p> 
                    <p><strong>Marchandise :</strong> " . htmlspecialchars($order['product_name']) . " (Qty: " . $order['quantity'] . ")</p> 
                    <p><strong>Destination :</strong> " . htmlspecialchars($order['destination']) . "</p> 
                    <p><strong>Genre :</strong> " . htmlspecialchars($order['category']) . "</p> 
                    <p><strong>Paiement :</strong> " . 
                    ($order['payment_method'] === 'Airtel Money' ? 
                        "<img src='img/airtel_logo.png' alt='Airtel' class='payment-logo'> <span class='whatsapp-container'>+243 997 519 673 <a href='https://wa.me/243843547974?text=" . urlencode("Bonjour GLOCAR, je souhaite confirmer mon paiement Airtel Money pour la commande #" . $order['id'] . " (" . $order['product_name'] . ").") . "' target='_blank' style='color: #25D366; margin-left: 5px;' title='Contacter sur WhatsApp'><i class='fa-brands fa-whatsapp'></i></a></span>" : 
                        ($order['payment_method'] === 'Especes' ?
                            "<img src='img/especes_logo.png' alt='[Logo Espèces]' class='payment-logo'> <span class='whatsapp-container'>+243 843 547 974 <a href='https://wa.me/243843547974?text=" . urlencode("Bonjour GLOCAR, je souhaite confirmer mon paiement en espèces pour la commande #" . $order['id'] . " (" . $order['product_name'] . ").") . "' target='_blank' style='color: #25D366; margin-left: 5px;' title='Contacter sur WhatsApp'><i class='fa-brands fa-whatsapp'></i></a></span>" :
                            htmlspecialchars($order['payment_method'] ?? 'Especes'))
                    ) . "
                    " . ($order['payment_client_confirmed'] && $order['status'] === 'en cours' ? 
                        "<span class='status-badge' style='background-color: rgba(0, 122, 255, 0.1); color: var(--ios-blue); margin-left: 10px;'>
                            <i class='fa-solid fa-check-circle'></i> Confirmé par client " . 
                            ($order['payment_date'] ? "le " . date('d/m/Y à H:i', strtotime($order['payment_date'])) : "") . "
                        </span>" : "") . "
                    </p>
                    " . ($order['payment_proof_image'] ? "
                    <p style='margin-top: 5px;'>
                        <strong>Preuve de paiement :</strong><br>
                        <a href='uploads/" . htmlspecialchars($order['payment_proof_image']) . "' target='_blank' style='display: inline-block; margin-top: 5px;'>
                            <img src='uploads/" . htmlspecialchars($order['payment_proof_image']) . "' style='width: 80px; height: 80px; object-fit: cover; border-radius: 8px; border: 1px solid var(--border-color);' title='Cliquez pour agrandir'>
                        </a>
                    </p>" : "") . "

                    <p><strong>Prix Payé :</strong> " . number_format($order['price_paid'], 2) . " $</p>
                    <strong>Statut :</strong> <span class='status-badge status-" . ($order['status'] === 'reçu' ? 'reçu' : 'en-cours') . "'>" . ($order['status'] === 'reçu' ? "<i class='fa-solid fa-lock' style='margin-right: 5px;' title='Commande verrouillée : modification impossible'></i>" : "") . htmlspecialchars($order['status']) . "</span>
                    " . ($order['status'] === 'en cours' ? (
                        $order['payment_client_confirmed'] ? "
                        <form method='POST' action='update_status.php' style='margin-top: 15px;' onsubmit=\"return confirm('Voulez-vous vraiment passer le statut de cette commande à " . $next_status . " ?');\">
                            <input type='hidden' name='order_id' value='" . $order['id'] . "'>
                            <input type='hidden' name='new_status' value='" . $next_status . "'>
                            <button type='submit' class='btn' style='font-size: 14px; padding: 10px 20px;'>Marquer comme " . strtoupper($next_status) . "</button>
                        </form>" : "
                        <div style='margin-top: 15px; padding: 10px; background: rgba(255, 59, 48, 0.1); border-radius: 8px; color: var(--ios-red); font-size: 13px;'>
                            <i class='fa-solid fa-circle-exclamation'></i> En attente du paiement client pour validation.
                        </div>"
                    ) : "") . "

                    " . ($order['transaction_ref'] && !$order['payment_client_confirmed'] && $order['status'] === 'en cours' ? "
                    <button onclick='verifyFlexPayStatus(" . $order['id'] . ", event)' class='btn' style='background-color: #5856d6; margin-top: 10px; padding: 10px 20px; font-size: 13px;'>
                        <i class='fa-solid fa-arrows-rotate'></i> Vérifier Statut FlexPay
                    </button>" : "") . "

                    " . ($order['status'] !== 'reçu' ? "
                    <a href='edit_order.php?id=" . $order['id'] . "' class='btn' style='background-color: var(--text-color-secondary); margin-top: 10px; padding: 10px 20px;'><i class='fa-solid fa-edit'></i> Modifier Commande</a>
                    " : "") . "

                    " . ($order['status'] === 'reçu' ? "
                    <form method='POST' action='archive_order.php' style='margin-top: 10px;'>
                        <input type='hidden' name='order_id' value='" . $order['id'] . "'>
                        <input type='hidden' name='archive' value='" . ($order['is_archived'] ? '0' : '1') . "'>
                        <button type='submit' class='btn' style='background-color: #8e8e93; padding: 10px 20px;'><i class='fa-solid " . ($order['is_archived'] ? 'fa-box-open' : 'fa-box-archive') . "'></i> " . ($order['is_archived'] ? 'Désarchiver' : 'Archiver la commande') . "</button>
                    </form>" : "") . "
                    <a href='generate_pdf.php?id=" . $order['id'] . "' class='btn btn-pdf' style='margin-top: 10px; padding: 10px 20px;' target='_blank'><i class='fa-solid fa-file-pdf'></i> Télécharger PDF</a>
                  </div>";
        }
    }

    // SECTION HISTORIQUE POUR ADMIN
    echo "<h3 style='margin-top:50px;'><i class='fa-solid fa-clock-rotate-left'></i> Historique des Commandes Livrées (Admin)</h3>";
    $hist_stmt = $pdo->query("SELECT orders.*, users.username FROM orders JOIN users ON orders.user_id = users.id WHERE status = 'reçu' ORDER BY orders.created_at DESC LIMIT 10");
    $history = $hist_stmt->fetchAll();
    foreach ($history as $order) {
        echo "<div class='card animate' style='opacity: 0.8;'>
                <p><strong>Client :</strong> " . htmlspecialchars($order['username']) . "</p>
                <p><strong>Marchandise :</strong> " . htmlspecialchars($order['product_name']) . " (Qty: " . $order['quantity'] . ")</p>
                <p><strong>Genre :</strong> " . htmlspecialchars($order['category']) . "</p>
                <p><strong>Destination :</strong> " . htmlspecialchars($order['destination']) . "</p>
                <p><strong>Prix Payé :</strong> " . number_format($order['price_paid'], 2) . " $</p>
                <strong>Statut :</strong> <span class='status-badge status-reçu'><i class='fa-solid fa-lock' style='margin-right: 5px;' title='Commande verrouillée : modification impossible'></i>LIVRÉ</span>
                <a href='generate_pdf.php?id=" . $order['id'] . "' class='btn btn-pdf' style='margin-top: 10px; padding: 10px 20px;' target='_blank'><i class='fa-solid fa-file-pdf'></i> Reçu PDF</a>
              </div>";
    }

} else {
    // Vue Client
    // Statistiques personnelles pour le client
    $stmt_count = $pdo->prepare("SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status = 'en cours' THEN 1 ELSE 0 END) as in_transit,
        SUM(CASE WHEN status = 'reçu' THEN 1 ELSE 0 END) as delivered
        FROM orders WHERE user_id = ?");
    $stmt_count->execute([$user_id]);
    $client_stats = $stmt_count->fetch();

    echo "<div class='stats-grid animate'>
            <div class='card stat-card'>
                <i class='fa-solid fa-box-archive' style='color: var(--ios-blue); font-size: 24px; margin-bottom:10px;'></i>
                <h4 style='color: var(--text-color-secondary); font-size: 13px; margin:0;'>TOTAL COMMANDES</h4>
                <div class='stat-value'>{$client_stats['total']}</div>
            </div>
            <div class='card stat-card'>
                <i class='fa-solid fa-plane-up' style='color: #ff9500; font-size: 24px; margin-bottom:10px;'></i>
                <h4 style='color: var(--text-color-secondary); font-size: 13px; margin:0;'>EN TRANSIT</h4>
                <div class='stat-value' style='color: #ff9500;'>{$client_stats['in_transit']}</div>
            </div>
            <div class='card stat-card'>
                <i class='fa-solid fa-circle-check' style='color: #34c759; font-size: 24px; margin-bottom:10px;'></i>
                <h4 style='color: var(--text-color-secondary); font-size: 13px; margin:0;'>LIVRÉES</h4>
                <div class='stat-value' style='color: #34c759;'>{$client_stats['delivered']}</div>
            </div>
          </div>";

    echo "<h3 style='margin-bottom: 25px;'><i class='fa-solid fa-truck-fast'></i> Commandes en cours</h3>";
    $stmt = $pdo->prepare("SELECT * FROM orders WHERE user_id = ? AND status = 'en cours'");
    $stmt->execute([$user_id]);
    $orders = $stmt->fetchAll();
 
    if (empty($orders)) {
        echo "<div class='card animate' style='text-align:center; padding: 40px; color: var(--text-color-secondary);'>
                <i class='fa-solid fa-box-open' style='font-size: 40px; margin-bottom:15px; opacity:0.3;'></i>
                <p>Aucune commande active pour le moment.</p>
              </div>";
    } else {
        echo "<div class='order-grid'>";
        foreach ($orders as $order) {
            echo "<div class='card client-order-card animate'>
                    " . ($order['product_image'] ? "
                    <div style='margin-bottom:15px; overflow:hidden; border-radius:12px;'>
                        <img src='uploads/" . htmlspecialchars($order['product_image']) . "' style='width:100%; height:180px; object-fit:cover; display:block;'>
                    </div>" : "") . "
                    <h4 style='margin-bottom:15px;'>" . htmlspecialchars($order['product_name']) . "</h4>
                    <div class='order-detail-row'><strong>Destination</strong> <span>" . htmlspecialchars($order['destination']) . "</span></div>
                    <div class='order-detail-row'><strong>Quantité</strong> <span>" . $order['quantity'] . "</span></div>
                    <div class='order-detail-row'><strong>Frais Payés</strong> <span style='font-weight:600; color: var(--ios-blue);'>" . number_format($order['price_paid'], 2) . " $</span></div>
                    <div class='order-detail-row'><strong>Mode de Paiement</strong> <span>";
                    if ($order['payment_method'] === 'Airtel Money') {
                        echo "<img src='img/airtel_logo.png' alt='[Logo Airtel]' class='payment-logo'> <span class='whatsapp-container'>+243 997 519 673 <a href='https://wa.me/243843547974?text=" . urlencode("Bonjour GLOCAR, je souhaite confirmer mon paiement Airtel Money pour la commande #" . $order['id'] . " (" . $order['product_name'] . ").") . "' target='_blank' style='color: #25D366; margin-left: 5px;' title='Contacter sur WhatsApp'><i class='fa-brands fa-whatsapp'></i></a></span>";
                    } elseif ($order['payment_method'] === 'Especes') {
                        echo "<img src='img/especes_logo.png' alt='[Logo Espèces]' class='payment-logo'> <span class='whatsapp-container'>+243 843 547 974 <a href='https://wa.me/243843547974?text=" . urlencode("Bonjour GLOCAR, je souhaite confirmer mon paiement en espèces pour la commande #" . $order['id'] . " (" . $order['product_name'] . ").") . "' target='_blank' style='color: #25D366; margin-left: 5px;' title='Contacter sur WhatsApp'><i class='fa-brands fa-whatsapp'></i></a></span>";
                    } else {
                        echo htmlspecialchars($order['payment_method'] ?? 'Especes');
                    }
                    echo "</span></div>";

                    // Bouton "J'ai payé" pour le client si la commande est en cours
                    if ($order['status'] === 'en cours') {
                        // On affiche le bouton seulement si aucune transaction n'est déjà initiée
                        if ($order['payment_client_confirmed'] == 0 && empty($order['transaction_ref'])) {
                            if ($order['payment_method'] === 'Airtel Money' && !empty($user_phone)) { // S'assurer que le numéro de téléphone est disponible
                                echo "<div style='margin-top: 15px;'>
                                        <button onclick=\"openPaymentModal(" . $order['id'] . ", '" . $order['payment_method'] . "', " . $order['price_paid'] . ", '" . htmlspecialchars($user_phone) . "')\" class='btn' style='background-color: var(--ios-blue); font-size: 14px; padding: 10px 20px;'>
                                            <i class='fa-solid fa-mobile-screen-button'></i> Payer avec " . $order['payment_method'] . "
                                        </button>
                                      </div>";
                            } else {
                                echo "<form method='POST' action='client_confirm_payment.php' enctype='multipart/form-data' style='margin-top: 15px; border: 1px dashed var(--border-color); padding: 15px; border-radius: 12px;'>
                                        <input type='hidden' name='order_id' value='" . $order['id'] . "'>
                                        <label style='display:block; font-size: 13px; color: var(--text-color-secondary); margin-bottom: 8px;'><i class='fa-solid fa-camera'></i> Joindre photo du reçu (Espèces)</label>
                                        <input type='file' name='payment_proof' accept='image/*' required style='margin-bottom: 10px; font-size: 12px;'>
                                        <button type='submit' class='btn' style='background-color: var(--text-color-secondary); font-size: 14px; padding: 10px 20px;'>
                                            <i class='fa-solid fa-check-double'></i> Confirmer paiement Espèces
                                        </button>
                                    </form>";
                            }
                        } else {
                            echo "<div style='margin-top: 15px; padding: 15px; background: rgba(0, 191, 255, 0.05); border-radius: 12px; border: 1px dashed var(--ios-blue); text-align: center;'>
                                    <i class='fa-solid fa-spinner fa-spin' style='color: var(--ios-blue); font-size: 20px; margin-bottom: 10px;'></i>
                                    <p style='color: var(--ios-blue); font-size: 14px; margin: 0;' class='pulse-text'>
                                        Traitement en cours... Veuillez valider l'opération sur votre téléphone.
                                    </p>
                                  </div>";
                        }
                    }
                    echo "
                    <div style='margin-top:20px; display:flex; justify-content:space-between; align-items:center;'>
                        <span class='status-badge status-en-cours'>EN TRANSIT</span>
                        <a href='generate_pdf.php?id=" . $order['id'] . "' class='btn btn-pdf' style='padding: 8px 20px; font-size:13px;' target='_blank'><i class='fa-solid fa-file-pdf'></i> Facture</a>
                    </div>
                  </div>";
        }
        echo "</div>";
    }

    echo "<h3 style='margin-top:60px; margin-bottom: 25px;'><i class='fa-solid fa-history'></i> Historique des Commandes</h3>";

    // Filtre par date et mot-clé pour l'historique client
    $hist_start = $_GET['hist_start'] ?? '';
    $hist_end = $_GET['hist_end'] ?? '';
    $hist_search = $_GET['hist_search'] ?? '';
    $hist_payment = $_GET['hist_payment'] ?? '';

    echo "<div class='card animate' style='padding: 20px; margin-bottom: 30px;'>
            <form method='GET' action='dashboard.php' style='display: flex; gap: 15px; align-items: flex-end; flex-wrap: wrap;'>
                <div style='flex-grow: 2; min-width: 200px;'>
                    <label style='display:block; margin-bottom: 5px; color: var(--text-color-secondary); font-size: 13px;'>Recherche</label>
                    <input type='text' name='hist_search' placeholder='Produit, catégorie...' value='" . htmlspecialchars($hist_search) . "' style='margin-bottom: 0;'>
                </div>
                <div style='flex-grow: 1; min-width: 140px;'>
                    <label style='display:block; margin-bottom: 5px; color: var(--text-color-secondary); font-size: 13px;'>Du</label>
                    <input type='date' name='hist_start' value='" . htmlspecialchars($hist_start) . "' style='margin-bottom: 0;'>
                </div>
                <div style='flex-grow: 1; min-width: 140px;'>
                    <label style='display:block; margin-bottom: 5px; color: var(--text-color-secondary); font-size: 13px;'>Au</label>
                    <input type='date' name='hist_end' value='" . htmlspecialchars($hist_end) . "' style='margin-bottom: 0;'>
                </div>
                <div style='flex-grow: 1; min-width: 140px;'>
                    <label style='display:block; margin-bottom: 5px; color: var(--text-color-secondary); font-size: 13px;'>Paiement</label>
                    <select name='hist_payment' style='padding: 8px; border-radius: var(--border-radius-sm); border: 1px solid var(--border-color); background: var(--ios-bg-secondary); font-size: 15px; height: 45px; width: 100%;'>
                        <option value=''>Tous</option>
                        <option value='Especes' " . ($hist_payment === 'Especes' ? 'selected' : '') . ">Espèces</option>
                        <option value='Airtel Money' " . ($hist_payment === 'Airtel Money' ? 'selected' : '') . ">Airtel Money</option>
                    </select>
                </div>
                <button type='submit' class='btn' style='height: 45px;'><i class='fa-solid fa-filter'></i></button>";
    if ($hist_start || $hist_end || $hist_search || $hist_payment) {
        echo "<a href='dashboard.php' class='btn' style='background-color: var(--text-color-secondary); height: 45px; margin-left: 5px;'><i class='fa-solid fa-xmark'></i></a>";
    }
    echo "  </form>
          </div>";

    $sql_hist = "SELECT * FROM orders WHERE user_id = ? AND status = 'reçu'";
    $params_hist = [$user_id];

    if (!empty($hist_search)) { 
        $sql_hist .= " AND (product_name LIKE ? OR category LIKE ?)"; 
        $params_hist[] = "%$hist_search%"; 
        $params_hist[] = "%$hist_search%"; 
    }
    if (!empty($hist_start)) { $sql_hist .= " AND created_at >= ?"; $params_hist[] = $hist_start . " 00:00:00"; }
    if (!empty($hist_end)) { $sql_hist .= " AND created_at <= ?"; $params_hist[] = $hist_end . " 23:59:59"; }
    if (!empty($hist_payment)) { $sql_hist .= " AND payment_method = ?"; $params_hist[] = $hist_payment; }

    $sql_hist .= " ORDER BY created_at DESC";

    $stmt_hist = $pdo->prepare($sql_hist);
    $stmt_hist->execute($params_hist);
    $history = $stmt_hist->fetchAll();

    if (empty($history)) {
        echo "<p style='text-align: center; color: var(--text-color-secondary);'>Aucune commande livrée trouvée.</p>";
    } else {
        echo "<div class='order-grid'>";
        foreach ($history as $order) {
            echo "<div class='card client-order-card status-reçu animate' style='opacity: 0.9;'>
                    <div style='display:flex; justify-content:space-between; align-items:start; margin-bottom:15px;'>
                        <h4 style='margin:0;'>" . htmlspecialchars($order['product_name']) . "</h4>
                        <span class='status-badge status-reçu'><i class='fa-solid fa-lock' style='margin-right: 5px;' title='Commande verrouillée : modification impossible'></i>LIVRÉ</span>
                    </div>
                    <div class='order-detail-row'><strong>Livre le</strong> <span>" . date('d/m/Y', strtotime($order['created_at'])) . "</span></div>
                    <div class='order-detail-row'><strong>Destination</strong> <span>" . htmlspecialchars($order['destination']) . "</span></div>
                    <div class='order-detail-row'><strong>Genre</strong> <span>" . htmlspecialchars($order['category']) . "</span></div>
                    <div class='order-detail-row'><strong>Mode de Paiement</strong> <span>";
                    if ($order['payment_method'] === 'Airtel Money') {
                        echo "<img src='img/airtel_logo.png' alt='[Logo Airtel]' class='payment-logo'> <span class='whatsapp-container'>+243 997 519 673 <a href='https://wa.me/243843547974?text=" . urlencode("Bonjour GLOCAR, je vous contacte concernant ma commande #" . $order['id'] . " (" . $order['product_name'] . ") déjà livrée.") . "' target='_blank' style='color: #25D366; margin-left: 5px;' title='Contacter sur WhatsApp'><i class='fa-brands fa-whatsapp'></i></a></span>";
                    } elseif ($order['payment_method'] === 'Especes') {
                        echo "<img src='img/especes_logo.png' alt='[Logo Espèces]' class='payment-logo'> <span class='whatsapp-container'>+243 843 547 974 <a href='https://wa.me/243843547974?text=" . urlencode("Bonjour GLOCAR, je vous contacte concernant ma commande #" . $order['id'] . " (" . $order['product_name'] . ") déjà livrée.") . "' target='_blank' style='color: #25D366; margin-left: 5px;' title='Contacter sur WhatsApp'><i class='fa-brands fa-whatsapp'></i></a></span>";
                    } else {
                        echo htmlspecialchars($order['payment_method'] ?? 'Especes');
                    }
                    echo "</span></div>
                    <a href='generate_pdf.php?id=" . $order['id'] . "' class='btn btn-pdf' style='margin-top: 15px; padding: 10px 20px; font-size:13px;' target='_blank'><i class='fa-solid fa-file-pdf'></i> Télécharger Reçu</a>
                  </div>";
        }
        echo "</div>";
    }
}

// Inclure la modale de paiement
include('modal_payment.php');
?>

<script>
// Fonction pour ouvrir la modale de paiement
function openPaymentModal(orderId, paymentMethod, amount, phoneNumber) {
    const modal = document.getElementById('paymentModal');
    const modalOrderId = document.getElementById('modalOrderId');
    const modalAmount = document.getElementById('modalAmount');
    const paymentOrderId = document.getElementById('paymentOrderId');
    const modalPhoneNumber = document.getElementById('modalPhoneNumber');
    const paymentMessage = document.getElementById('paymentMessage');
    const mobilePaymentForm = document.getElementById('mobilePaymentForm');

    // Populate modal fields
    modalOrderId.textContent = orderId;
    modalAmount.textContent = amount.toFixed(2); // Format amount to 2 decimal places
    paymentOrderId.value = orderId;
    modalPhoneNumber.value = phoneNumber; // Pre-fill with user's phone number
    paymentMessage.innerHTML = ''; // Clear previous messages

    // Display the modal
    modal.style.display = 'block';

    // Handle form submission
    mobilePaymentForm.onsubmit = function(event) {
        event.preventDefault(); // Prevent default form submission

        const formData = new FormData(mobilePaymentForm);
        
        // Display a loading message
        paymentMessage.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Envoi de la demande de paiement...';
        paymentMessage.style.color = 'var(--ios-blue)';

        fetch('initiate_payment.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                paymentMessage.innerHTML = '<i class="fa-solid fa-check-circle"></i> ' + data.message;
                paymentMessage.style.color = '#34c759';
                // Optionally close modal after a delay or update dashboard
                setTimeout(() => {
                    closePaymentModal();
                    location.reload(); // Reload dashboard to reflect payment initiation status
                }, 3000);
            } else {
                paymentMessage.innerHTML = '<i class="fa-solid fa-circle-exclamation"></i> ' + (data.message || 'Une erreur est survenue lors de l\'initiation du paiement.');
                paymentMessage.style.color = 'var(--ios-red)';
            }
        })
        .catch(error => {
            console.error('Error:', error);
            paymentMessage.innerHTML = '<i class="fa-solid fa-circle-exclamation"></i> Erreur de communication avec le serveur.';
            paymentMessage.style.color = 'var(--ios-red)';
        });
    };
}

// Fonction pour fermer la modale de paiement
function closePaymentModal() {
    const modal = document.getElementById('paymentModal');
    modal.style.display = 'none';
}

// Fermer la modale si l'utilisateur clique en dehors
window.onclick = function(event) {
    const modal = document.getElementById('paymentModal');
    if (event.target == modal) {
        modal.style.display = 'none';
    }
}

// Fonction pour vérifier manuellement le statut d'un paiement FlexPay (Admin)
function verifyFlexPayStatus(orderId, event) {
    if (!confirm('Interroger l\'API FlexPay pour vérifier l\'état réel du paiement ?')) return;
    
    const btn = event.target.closest('button');
    const originalContent = btn.innerHTML;
    btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i>...';
    btn.disabled = true;

    fetch('verify_flexpay_status.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'order_id=' + orderId
    })
    .then(response => response.json())
    .then(data => {
        alert(data.message);
        if (data.success) {
            location.reload();
        } else {
            btn.innerHTML = originalContent;
            btn.disabled = false;
        }
    })
    .catch(error => {
        alert('Erreur de communication avec le serveur.');
        btn.innerHTML = originalContent;
        btn.disabled = false;
    });
}
</script>
<?php include('footer.php'); ?>
