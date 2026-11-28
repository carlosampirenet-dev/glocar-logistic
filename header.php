<?php
// Calcul des messages non lus pour l'utilisateur connecté
$unread_count = 0;
if (isset($_SESSION['user_id'])) {
    $stmt_unread = $pdo->prepare("SELECT COUNT(*) FROM messages WHERE receiver_id = ? AND is_read_by_receiver = 0");
    $stmt_unread->execute([$_SESSION['user_id']]);
    $unread_count = $stmt_unread->fetchColumn();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GLOCAR Logistics</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="stylesheet" href="style.css">
    <script src="https://www.google.com/recaptcha/api.js?render=VOTRE_CLE_SITE_ICI"></script>
    <?php if(isset($_SESSION['user_id'])): ?>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            let lastUnreadCount = <?php echo (int)$unread_count; ?>;
            let lastPaymentCount = 0; // Pour suivre les nouveaux paiements
            const badge = document.getElementById('unread-badge');
            const payBadge = document.getElementById('payment-badge');
            const audio = document.getElementById('notification-sound');

            function checkUnread() {
                fetch('check_unread_messages.php')
                    .then(response => response.json())
                    .then(data => {
                        const count = data.unread_count;
                        const payCount = data.payment_waiting_count || 0;
                        
                        if (badge) {
                            badge.textContent = count;
                            badge.style.display = count > 0 ? 'inline-block' : 'none';
                        }

                        if (payBadge) {
                            payBadge.textContent = payCount;
                            payBadge.style.display = payCount > 0 ? 'inline-block' : 'none';
                            if (payCount > 0) {
                                payBadge.classList.add('badge-waiting');
                            } else {
                                payBadge.classList.remove('badge-waiting');
                            }
                        }

                        // Alerte si nouveau message OU nouveau paiement à valider
                        if (count > lastUnreadCount || payCount > lastPaymentCount) {
                            if (data.sound_enabled && audio) {
                                audio.play().catch(e => console.warn("Lecture audio bloquée par le navigateur."));
                            }
                            if (data.push_enabled && Notification.permission === "granted") {
                                let msg = count > lastUnreadCount ? "Nouveau message reçu !" : "Un client a signalé un paiement !";
                                new Notification("GLOCAR Logistics", {
                                    body: msg,
                                    icon: "img/glocar.jpeg"
                                });
                            }

                            // Déclenchement de l'effet visuel sur le badge de message
                            if (count > lastUnreadCount && badge) {
                                badge.classList.remove('badge-pulse');
                                void badge.offsetWidth; // Forcer le recalcul du DOM pour relancer l'animation
                                badge.classList.add('badge-pulse');
                            }

                            // Émettre un événement personnalisé pour que les pages de chat puissent se rafraîchir
                            document.dispatchEvent(new CustomEvent('new_message_received', { detail: { count: count } }));
                        }
                        lastUnreadCount = count;
                        lastPaymentCount = payCount;
                    });
            }

            if ("Notification" in window && Notification.permission === "default") { Notification.requestPermission(); }
            
            // Gestion intelligente de l'intervalle selon la visibilité de l'onglet
            let pollingInterval = setInterval(checkUnread, 5000);

            document.addEventListener('visibilitychange', function() {
                clearInterval(pollingInterval);
                if (document.hidden) {
                    // Onglet inactif : réduction drastique de la fréquence (toutes les 60 secondes)
                    pollingInterval = setInterval(checkUnread, 60000);
                } else {
                    // Onglet redevenu actif : vérification immédiate et retour à 5 secondes
                    checkUnread();
                    pollingInterval = setInterval(checkUnread, 5000);
                }
            });
        });
    </script>
    <?php endif; ?>
    <script src="script.js" defer></script>
</head>
<body>
<header>
    <div class="logo">GLOCAR Logistics</div>
    <nav>
        <a href="index.php"><i class="fa-solid fa-house"></i> Accueil</a>
        <button class="theme-toggle" onclick="toggleTheme()" title="Changer le thème">
            <svg class="sun-moon-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <mask id="moon-mask">
                    <rect x="0" y="0" width="100%" height="100%" fill="white" />
                    <circle class="mask-circle" cx="24" cy="10" r="6" fill="black" />
                </mask>
                <circle class="sun-body" cx="12" cy="12" r="5" fill="currentColor" mask="url(#moon-mask)" />
                <g class="sun-rays" stroke="currentColor">
                    <line x1="12" y1="1" x2="12" y2="3"></line><line x1="12" y1="21" x2="12" y2="23"></line>
                    <line x1="4.22" y1="4.22" x2="5.64" y2="5.64"></line><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"></line>
                    <line x1="1" y1="12" x2="3" y2="12"></line><line x1="21" y1="12" x2="23" y2="12"></line>
                    <line x1="4.22" y1="19.78" x2="5.64" y2="18.36"></line><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"></line>
                </g>
            </svg>
        </button>
        <?php if(isset($_SESSION['user_id'])): ?>
            <a id="nav-messages-link" href="<?php echo ($_SESSION['role'] === 'admin') ? 'admin_messages.php' : 'messages.php'; ?>" style="position: relative;">
                <i class="fa-solid fa-envelope"></i> Messages
                <span id="unread-badge" style="position: absolute; top: -8px; right: -12px; background: var(--ios-red); color: white; border-radius: 10px; padding: 2px 6px; font-size: 10px; font-weight: bold; box-shadow: 0 2px 4px rgba(0,0,0,0.2); display: <?php echo ($unread_count > 0) ? 'inline-block' : 'none'; ?>;">
                    <?php echo $unread_count; ?>
                </span>
            </a>
            <!-- Élément audio pour la notification -->
            <audio id="notification-sound" src="https://assets.mixkit.co/active_storage/sfx/2358/2358-preview.mp3" preload="auto"></audio>
            <a href="profile.php"><i class="fa-solid fa-user-circle"></i> Mon Profil</a>
            <a href="dashboard.php" style="position: relative;">
                <i class="fa-solid fa-user-gear"></i> Mon Espace
                <span id="payment-badge" style="position: absolute; top: -8px; right: -12px; background: var(--ios-blue); color: white; border-radius: 10px; padding: 2px 6px; font-size: 10px; font-weight: bold; box-shadow: 0 2px 4px rgba(0,0,0,0.2); display: none;">
                </span>
            </a>
            <a href="logout.php" onclick="return confirm('Êtes-vous sûr de vouloir vous déconnecter ?');"><i class="fa-solid fa-power-off"></i> Déconnexion</a>
        <?php else: ?>
            <a href="login.php?type=client" class="btn" style="background: transparent; color: var(--ios-blue); border: 1px solid var(--ios-blue); margin-right: 5px; padding: 6px 12px; font-size: 14px;"><i class="fa-solid fa-user"></i> Client</a>
            <a href="login.php?type=admin" class="btn" style="background: var(--ios-red); border: 1px solid var(--ios-red); padding: 6px 12px; font-size: 14px;"><i class="fa-solid fa-user-shield"></i> Admin</a>
        <?php endif; ?>
    </nav>
</header>
<div class="reading-progress-container">
    <div id="readingProgressBar" class="reading-progress-bar"></div>
</div>
<div class="main-content-wrapper">