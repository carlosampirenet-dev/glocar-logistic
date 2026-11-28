-- Création de la base de données
-- 1. Initialisation de la base de données
CREATE DATABASE IF NOT EXISTS glocar_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE glocar_db;

-- 2. Nettoyage du schéma existant (pour éviter l'erreur #1451 et assurer la mise à jour)
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS notifications;
DROP TABLE IF EXISTS messages;
DROP TABLE IF EXISTS admin_logs;
DROP TABLE IF EXISTS login_attempts;
DROP TABLE IF EXISTS orders;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

-- 3. Table des utilisateurs (Clients et Administrateurs)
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
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX (role)
) ENGINE=InnoDB;

-- 4. Table des commandes (Logistique)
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
    product_image VARCHAR(255) NULL,
    is_archived TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_order_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX (status),
    INDEX (destination),
    INDEX (category),
    INDEX (payment_method),
    INDEX (payment_client_confirmed),
    INDEX (is_archived),
    INDEX (created_at),
    INDEX (user_id)
) ENGINE=InnoDB;

-- 5. Table de sécurité (Anti-Force Brute)
CREATE TABLE IF NOT EXISTS login_attempts (
    ip_address VARCHAR(45) PRIMARY KEY,
    attempts INT NOT NULL DEFAULT 1,
    last_attempt TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 6. Table des journaux d'activités (Audit Admin)
CREATE TABLE IF NOT EXISTS admin_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    admin_id INT NOT NULL,
    action_description VARCHAR(255) NOT NULL,
    action_details TEXT,
    timestamp DATETIME DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_log_admin FOREIGN KEY (admin_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX (admin_id)
) ENGINE=InnoDB;

-- 7. Table des notifications internes
CREATE TABLE IF NOT EXISTS notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_notification_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX (user_id, is_read)
) ENGINE=InnoDB;

-- 8. Table des messages internes
CREATE TABLE IF NOT EXISTS messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    sender_id INT NOT NULL,
    receiver_id INT NOT NULL,
    message_text TEXT NULL,
    message_image VARCHAR(255) NULL,
    timestamp DATETIME DEFAULT CURRENT_TIMESTAMP,
    is_read_by_receiver TINYINT(1) NOT NULL DEFAULT 0,
    CONSTRAINT fk_message_sender FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_message_receiver FOREIGN KEY (receiver_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX (timestamp),
    INDEX (receiver_id),
    INDEX (sender_id),
    INDEX (sender_id, receiver_id, timestamp)
) ENGINE=InnoDB;

-- 9. Table pour le statut de frappe (Messagerie en temps réel)
CREATE TABLE IF NOT EXISTS typing_status (
    user_id INT NOT NULL,
    receiver_id INT NOT NULL,
    last_active TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, receiver_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (receiver_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 10. Note sur l'initialisation
-- Le compte PDG 'CARLOS' est automatiquement créé/mis à jour par le fichier config.php.