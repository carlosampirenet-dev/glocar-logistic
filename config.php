<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Assurez-vous que le chemin vers l'autoloader est correct
// Si vous avez installé via Composer:
if (file_exists(__DIR__ . '/vendor/autoload.php')) {
    require __DIR__ . '/vendor/autoload.php';
}

// Correction de l'erreur "Permission denied" sur le dossier tmp de XAMPP
if (session_status() === PHP_SESSION_NONE) {
    $session_dir = __DIR__ . '/sessions';
    if (!is_dir($session_dir)) {
        mkdir($session_dir, 0777, true);
        // Sécurité : empêche l'accès direct aux fichiers de session via le navigateur
        file_put_contents($session_dir . '/.htaccess', "Deny from all");
    }
    session_save_path($session_dir);
    session_start();
}

$host = 'localhost';
$db_name = 'glocar_db';
$user = 'root';
$pass = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db_name;charset=utf8mb4", $user, $pass);
} catch (PDOException $e) {
    die("Erreur de connexion : " . $e->getMessage());
}

// --- CONFIGURATION FLEXPAY (AIRTEL MONEY) ---
define('FLEXPAY_API_TOKEN', 'VOTRE_TOKEN_ICI'); // Fourni par FlexPay
define('FLEXPAY_MERCHANT_ID', 'VOTRE_MERCHANT_ID');
// Jeton de sécurité pour le callback (Choisissez une phrase longue et complexe)
define('FLEXPAY_CALLBACK_SECRET', 'GLOCAR_Secure_Key_2024_@mpire');
// Votre domaine statique gratuit ngrok
define('FLEXPAY_CALLBACK_URL', 'https://votre-nom-unique.ngrok-free.app/GLOCAR/callback_payment.php?secret=' . FLEXPAY_CALLBACK_SECRET); 
define('FLEXPAY_ENDPOINT', 'https://backend.flexpay.cd/api/rest/v1/paymentService');

// Chemin du fichier de journalisation des e-mails (logs détaillés)
define('EMAIL_LOG_FILE', __DIR__ . '/logs/emails_activity.log');
// Taille maximale du fichier de log d'e-mails avant rotation (en octets, ici 2 Mo)
define('MAX_EMAIL_LOG_SIZE', 2 * 1024 * 1024); // 2 MB
// Nombre de fichiers de log archivés à conserver (ex: .1, .2, .3)
define('MAX_EMAIL_LOG_ARCHIVES', 3);

// --- CONFIGURATION MONITORING ---
// Temps maximum d'attente pour un callback avant alerte (en minutes)
define('CALLBACK_TIMEOUT_THRESHOLD', 30);
// Email qui recevra les alertes critiques de monitoring
define('MONITORING_ALERT_EMAIL', 'admin@glocar.com');

/**
 * Ajoute une colonne à une table si elle n'existe pas.
 * Permet de mettre à jour le schéma sans réinitialiser la base de données.
 */
function addColumnIfMissing($pdo, $table, $column, $definition) {
    $stmt = $pdo->prepare("SHOW COLUMNS FROM `$table` LIKE ?");
    $stmt->execute([$column]);
    if (!$stmt->fetch()) {
        try {
            $pdo->exec("ALTER TABLE `$table` ADD COLUMN `$column` $definition");
        } catch (PDOException $e) {
            error_log("Erreur de migration (Table: $table, Col: $column) : " . $e->getMessage());
        }
    }
}

// Création de la table 'users' si elle n'existe pas, avec les colonnes pour l'email et la vérification
$pdo->exec("
    CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(255) NOT NULL UNIQUE,
        email VARCHAR(255) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        phone_number VARCHAR(20) NULL,
        role ENUM('client', 'admin') NOT NULL DEFAULT 'client',
        email_verified TINYINT(1) NOT NULL DEFAULT 0,
        verification_token VARCHAR(255) NULL,
        remember_token VARCHAR(255) NULL,
        password_reset_token VARCHAR(255) NULL,
        password_reset_expires_at DATETIME NULL,
        token_created_at DATETIME NULL,
        sound_enabled TINYINT(1) NOT NULL DEFAULT 1,
        push_enabled TINYINT(1) NOT NULL DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB
");

// Création/Mise à jour de la table 'orders'
$pdo->exec("
    CREATE TABLE IF NOT EXISTS orders (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        product_name VARCHAR(255) NOT NULL,
        quantity INT NOT NULL DEFAULT 1,
        category VARCHAR(100) NOT NULL,
        destination ENUM('Bukavu', 'Goma') NOT NULL DEFAULT 'Bukavu',
        price_paid DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
        payment_method VARCHAR(100) NULL DEFAULT 'Especes',
        payment_client_confirmed TINYINT(1) NOT NULL DEFAULT 0,
        payment_date DATETIME NULL,
        payment_proof_image VARCHAR(255) NULL,
        transaction_ref VARCHAR(100) NULL,
        status ENUM('en cours', 'reçu') NOT NULL DEFAULT 'en cours',
        is_archived TINYINT(1) NOT NULL DEFAULT 0,
        product_image VARCHAR(255) NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB
");

// Création de la table pour limiter les tentatives de connexion (Force Brute)
$pdo->exec("CREATE TABLE IF NOT EXISTS login_attempts (
    ip_address VARCHAR(45) PRIMARY KEY,
    attempts INT NOT NULL DEFAULT 1,
    last_attempt TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)");

// Création de la table pour les logs d'administration
$pdo->exec("CREATE TABLE IF NOT EXISTS admin_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    admin_id INT NOT NULL,
    action_description VARCHAR(255) NOT NULL,
    action_details TEXT,
    timestamp DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (admin_id) REFERENCES users(id) ON DELETE CASCADE
)");

// Création de la table pour les messages internes
$pdo->exec("CREATE TABLE IF NOT EXISTS messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    sender_id INT NOT NULL,
    receiver_id INT NOT NULL,
    message_text TEXT NULL,
    message_image VARCHAR(255) NULL,
    timestamp DATETIME DEFAULT CURRENT_TIMESTAMP,
    is_read_by_receiver TINYINT(1) NOT NULL DEFAULT 0,
    FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (receiver_id) REFERENCES users(id) ON DELETE CASCADE
)");

// Création de la table pour le statut de frappe (Typing Indicator)
$pdo->exec("CREATE TABLE IF NOT EXISTS typing_status (
    user_id INT NOT NULL,
    receiver_id INT NOT NULL,
    last_active TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, receiver_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (receiver_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB");

// --- SYNCHRONISATION DU SCHÉMA ---
// Ajout des colonnes de préférences de notification si elles manquent dans 'users'
addColumnIfMissing($pdo, 'users', 'sound_enabled', "TINYINT(1) NOT NULL DEFAULT 1");
addColumnIfMissing($pdo, 'users', 'push_enabled', "TINYINT(1) NOT NULL DEFAULT 1");

// Ajout de la colonne d'image dans la messagerie si elle manque dans 'messages'
addColumnIfMissing($pdo, 'messages', 'message_image', "VARCHAR(255) NULL AFTER message_text");

// Ajout de la colonne d'archivage pour les commandes
addColumnIfMissing($pdo, 'orders', 'is_archived', "TINYINT(1) NOT NULL DEFAULT 0");

// Ajout de la colonne mode de paiement pour les commandes
addColumnIfMissing($pdo, 'orders', 'payment_method', "VARCHAR(100) NULL DEFAULT 'Especes'");

// Ajout de la colonne de confirmation de paiement par le client
addColumnIfMissing($pdo, 'orders', 'payment_client_confirmed', "TINYINT(1) NOT NULL DEFAULT 0");

// Ajout de la colonne pour la date de confirmation du paiement
addColumnIfMissing($pdo, 'orders', 'payment_date', "DATETIME NULL AFTER payment_client_confirmed");

// Ajout de la colonne pour la preuve de paiement (image)
addColumnIfMissing($pdo, 'orders', 'payment_proof_image', "VARCHAR(255) NULL AFTER payment_date");

// Ajout de la colonne pour la référence de transaction mobile
addColumnIfMissing($pdo, 'orders', 'transaction_ref', "VARCHAR(100) NULL AFTER payment_proof_image");

// Initialisation du nouveau compte PDG
$admin_user = "CARLOS";
$admin_pass = password_hash("AMPIRENET", PASSWORD_DEFAULT);
$admin_email = "admin@glocar.com"; // Email par défaut

// Vérifier si le compte PDG (CARLOS) existe
$stmt = $pdo->prepare("SELECT id, role FROM users WHERE username = ?");
$stmt->execute([$admin_user]);
$admin_exists = $stmt->fetch();

if (!$admin_exists) {
    // Création si inexistant
    $setup = $pdo->prepare("INSERT INTO users (username, email, password, role, email_verified) VALUES (?, ?, ?, 'admin', 1)");
    $setup->execute([$admin_user, $admin_email, $admin_pass]);
} elseif ($admin_exists['role'] !== 'admin') {
    // Correction du rôle si nécessaire
    $pdo->prepare("UPDATE users SET role = 'admin' WHERE id = ?")->execute([$admin_exists['id']]);
}

/**
 * Fonction pour envoyer des e-mails via PHPMailer.
 * @param string $to L'adresse e-mail du destinataire.
 * @param string $subject Le sujet de l'e-mail.
 * @param string $body Le corps de l'e-mail (peut être HTML).
 * @param string $altBody Le corps de l'e-mail en texte brut (pour les clients ne supportant pas HTML).
 * @return bool True si l'e-mail a été envoyé avec succès, False sinon.
 */
function sendEmail($to, $subject, $body, $altBody = '') {
    // Création du dossier de logs s'il n'existe pas
    if (!is_dir(dirname(EMAIL_LOG_FILE))) {
        mkdir(dirname(EMAIL_LOG_FILE), 0777, true);
    }

    // Logique de rotation des logs
    if (file_exists(EMAIL_LOG_FILE) && filesize(EMAIL_LOG_FILE) > MAX_EMAIL_LOG_SIZE) {
        // Supprimer le plus ancien fichier archivé s'il existe
        $oldest_archive = EMAIL_LOG_FILE . '.' . MAX_EMAIL_LOG_ARCHIVES;
        if (file_exists($oldest_archive)) {
            unlink($oldest_archive);
        }

        // Décaler les fichiers archivés existants (ex: .2 devient .3, .1 devient .2)
        for ($i = MAX_EMAIL_LOG_ARCHIVES - 1; $i >= 1; $i--) {
            $current_archive = EMAIL_LOG_FILE . '.' . $i;
            $next_archive = EMAIL_LOG_FILE . '.' . ($i + 1);
            if (file_exists($current_archive)) {
                rename($current_archive, $next_archive);
            }
        }

        // Archiver le fichier de log actuel en tant que .1
        if (rename(EMAIL_LOG_FILE, EMAIL_LOG_FILE . '.1')) {
            error_log("Rotation du fichier de log d'e-mails : " . basename(EMAIL_LOG_FILE) . " archivé en " . basename(EMAIL_LOG_FILE . '.1'));
        } else {
            error_log("Erreur lors de la rotation du fichier de log d'e-mails : " . basename(EMAIL_LOG_FILE));
        }
    }

    $timestamp = date('Y-m-d H:i:s');
    $log_prefix = "[$timestamp] DESTINATAIRE: $to | SUJET: $subject";

    // Vérifie si PHPMailer est disponible avant de tenter l'envoi
    if (!class_exists('\PHPMailer\PHPMailer\PHPMailer')) {
        file_put_contents(EMAIL_LOG_FILE, "$log_prefix | ERREUR: PHPMailer non installé" . PHP_EOL, FILE_APPEND);
        return false;
    }

    $mail = new PHPMailer(true); // Passer 'true' active les exceptions

    try {
        // Configuration du serveur SMTP
        $mail->isSMTP();                                            // Envoyer via SMTP
        $mail->Host       = 'smtp.gmail.com';                       // Serveur SMTP de Gmail
        $mail->SMTPAuth   = true;                                   // Activer l'authentification SMTP
        // Utilisez des variables d'environnement ou un fichier de configuration sécurisé pour ces identifiants en production
        // Par exemple, $_ENV['SMTP_USERNAME'] et $_ENV['SMTP_PASSWORD']
        $mail->Username   = 'VOTRE_ADRESSE_GMAIL@gmail.com';        // Votre adresse e-mail Gmail
        $mail->Password   = 'VOTRE_MOT_DE_PASSE_D_APPLICATION';     // Votre mot de passe d'application Gmail (PAS votre mot de passe habituel)
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;         // Activer le chiffrement TLS implicite
        $mail->Port       = 587;                                    // Port TCP à connecter (587 pour STARTTLS)
        
        // Pour le débogage en production, vous pouvez activer le mode debug de PHPMailer
        // $mail->SMTPDebug = 2; // Active la sortie de débogage détaillée (pour le développement uniquement)
        // $mail->Debugoutput = 'error_log'; // Envoie la sortie de débogage vers les logs d'erreurs PHP
        $mail->CharSet    = 'UTF-8';

        // Destinataires
        $mail->setFrom('VOTRE_EMAIL_EXPEDITEUR', 'VOTRE_NOM_EXPEDITEUR'); // Adresse et nom de l'expéditeur
        $mail->addAddress($to);                                     // Ajouter un destinataire

        // Contenu de l'e-mail
        $mail->isHTML(false);                                       // Définir le format de l'e-mail en HTML (false pour texte brut)
        $mail->Subject = $subject;
        $mail->Body    = $body;
        $mail->AltBody = $altBody; // Corps alternatif en texte brut pour les clients non-HTML

        $mail->send();
        file_put_contents(EMAIL_LOG_FILE, "$log_prefix | STATUT: SUCCÈS" . PHP_EOL, FILE_APPEND);
        return true;
    } catch (Exception $e) {
        $error_detail = $mail->ErrorInfo;
        file_put_contents(EMAIL_LOG_FILE, "$log_prefix | STATUT: ÉCHEC | RAISON: $error_detail" . PHP_EOL, FILE_APPEND);
        return false;
    }
}

// --- LOGIQUE AUTO-CONNEXION (SE SOUVENIR DE MOI) ---
if (!isset($_SESSION['user_id']) && isset($_COOKIE['remember_me'])) {
    // Le cookie contient "user_id:raw_token"
    list($user_id, $token) = explode(':', $_COOKIE['remember_me']);
    
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();

    if ($user && $user['remember_token'] && password_verify($token, $user['remember_token'])) {
        // Le token est valide, on recrée la session
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];
    } else {
        // Token invalide ou expiré, on supprime le cookie par sécurité
        setcookie('remember_me', '', time() - 3600, "/");
    }
}

/**
 * Fonction pour envoyer des SMS.
 * C'est un placeholder. Vous devrez intégrer une API SMS réelle ici (ex: Twilio, Nexmo/Vonage).
 * @param string $to Le numéro de téléphone du destinataire (format international, ex: +243841234567).
 * @param string $message Le contenu du SMS.
 * @return bool True si l'envoi est "simulé" avec succès, False en cas d'échec ou si l'API n'est pas configurée.
 */
function sendSMS($to, $message) {
    // --- REMPLACEZ CE BLOC PAR L'INTÉGRATION DE VOTRE API SMS (ex: Twilio, Nexmo) ---
    error_log("SMS simulé envoyé à $to: $message");
    return true; // Simule un envoi réussi
}

/**
 * Enregistre une action d'administrateur dans les logs.
 * @param string $action_description Description courte de l'action (ex: "Création utilisateur").
 * @param string $action_details Détails supplémentaires (ex: "Utilisateur 'john_doe' créé").
 */
function logAdminAction($action_description, $action_details = '') {
    global $pdo;
    if (isset($_SESSION['user_id']) && $_SESSION['role'] === 'admin') {
        $admin_id = $_SESSION['user_id'];
        $stmt = $pdo->prepare("INSERT INTO admin_logs (admin_id, action_description, action_details) VALUES (?, ?, ?)");
        $stmt->execute([$admin_id, $action_description, $action_details]);
    }
}
