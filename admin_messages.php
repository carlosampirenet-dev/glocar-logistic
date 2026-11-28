<?php
include('config.php');

// Sécurité : seul un administrateur peut accéder à cette page
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: index.php');
    exit();
}

$admin_id = $_SESSION['user_id'];
$success = "";
$error = "";
$message = "";

// Traitement de l'envoi d'une réponse (via POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reply_message'])) {
    $receiver_id = intval($_POST['receiver_id']);
    $message_text = trim($_POST['message_text']);
    $image_name = null;

    if (isset($_FILES['message_image']) && $_FILES['message_image']['error'] === 0) {
        $upload_dir = 'uploads/';
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
        $image_name = time() . '_adminmsg_' . basename($_FILES['message_image']['name']);
        if (!move_uploaded_file($_FILES['message_image']['tmp_name'], $upload_dir . $image_name)) {
            $image_name = null;
        }
    }

    if ((!empty($message_text) || $image_name) && $receiver_id > 0) {
        $stmt = $pdo->prepare("INSERT INTO messages (sender_id, receiver_id, message_text, message_image) VALUES (?, ?, ?, ?)");
        if ($stmt->execute([$admin_id, $receiver_id, $message_text, $image_name])) {
            // Rediriger pour éviter le re-POST et rester sur la conversation du client
            $_SESSION['admin_message'] = "Réponse envoyée avec succès au client.";
            $_SESSION['admin_message_type'] = 'success';
            header("Location: admin_messages.php?client_id={$receiver_id}");
            exit();
        } else {
            $_SESSION['admin_message'] = "Erreur lors de l'envoi du message.";
            $_SESSION['admin_message_type'] = 'error';
        }
    } else {
        $_SESSION['admin_message'] = "Le message ne peut pas être vide.";
        $_SESSION['admin_message_type'] = 'error';
    }
}

// Affichage des messages de succès ou d'erreur après l'ajout d'un admin
if (isset($_SESSION['admin_message'])) {
    $message_type = $_SESSION['admin_message_type'] ?? 'info'; // 'success' ou 'error'
    $background_color = ($message_type === 'success') ? 'rgba(52, 199, 89, 0.1)' : 'rgba(255, 59, 48, 0.1)';
    $text_color = ($message_type === 'success') ? '#34c759' : 'var(--ios-red)';
    $message = $_SESSION['admin_message'];
    unset($_SESSION['admin_message']);
    unset($_SESSION['admin_message_type']);
}

$selected_client_id = $_GET['client_id'] ?? null; // ID du client dont on veut voir la conversation

// Si un client est sélectionné, marquer ses messages comme lus par l'admin
if ($selected_client_id) {
    $pdo->prepare("UPDATE messages SET is_read_by_receiver = 1 WHERE sender_id = ? AND receiver_id = ?")->execute([$selected_client_id, $admin_id]);
}

include('header.php');

// --- PARTIE GAUCHE : LISTE DES CONVERSATIONS ---
// Récupérer tous les clients qui ont eu une conversation avec l'admin
$conversations_stmt = $pdo->prepare("
    SELECT
        u.id AS client_id,
        u.username AS client_username,
        (
            SELECT message_text FROM messages 
            WHERE (sender_id = u.id AND receiver_id = :aid1) OR (sender_id = :aid2 AND receiver_id = u.id) 
            ORDER BY timestamp DESC LIMIT 1
        ) as last_message_text,
        (
            SELECT timestamp FROM messages 
            WHERE (sender_id = u.id AND receiver_id = :aid3) OR (sender_id = :aid4 AND receiver_id = u.id) 
            ORDER BY timestamp DESC LIMIT 1
        ) as last_message_time,
        (
            SELECT COUNT(*)
            FROM messages 
            WHERE sender_id = u.id AND receiver_id = :aid5 AND is_read_by_receiver = 0
        ) as unread_count
    FROM users u
    WHERE u.role = 'client'
      AND (
            EXISTS (SELECT 1 FROM messages WHERE sender_id = u.id AND receiver_id = :aid6)
            OR EXISTS (SELECT 1 FROM messages WHERE receiver_id = u.id AND sender_id = :aid7)
          )
    ORDER BY last_message_time DESC
");

$conversations_stmt->execute([
    ':aid1' => $admin_id,
    ':aid2' => $admin_id,
    ':aid3' => $admin_id,
    ':aid4' => $admin_id,
    ':aid5' => $admin_id,
    ':aid6' => $admin_id,
    ':aid7' => $admin_id
]);
$conversations = $conversations_stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<div class="animate" style="max-width: 1200px; margin: 40px auto; padding: 0 20px;">
    <div class="card" style="display: flex; flex-wrap: wrap; gap: 20px;">
        <!-- Colonne Gauche : Liste des conversations -->
        <div style="flex: 1; min-width: 280px; border-right: 1px solid var(--border-color); padding-right: 20px;">
            <h2 style="margin-bottom: 25px;"><i class="fa-solid fa-users"></i> Conversations Clients</h2>
            <?php if (empty($conversations)): ?>
                <p style="text-align: center; color: var(--text-color-secondary);">Aucune conversation active.</p>
            <?php else: ?>
                <div class="conversation-list">
                    <?php foreach ($conversations as $conv): ?>
                        <a href="admin_messages.php?client_id=<?php echo $conv['client_id']; ?>"
                           class="conversation-item <?php echo ($selected_client_id == $conv['client_id']) ? 'active' : ''; ?>"
                           style="display: flex; align-items: center; padding: 15px; border-radius: 12px; margin-bottom: 10px; text-decoration: none; color: var(--text-color-primary); background: var(--card-bg-secondary-tint); border: 1px solid var(--border-color); transition: all 0.2s ease; <?php echo ($selected_client_id == $conv['client_id']) ? 'background: var(--ios-blue); color: white; border-color: var(--ios-blue);' : ''; ?>">
                            <div style="flex-grow: 1;">
                                <div style="font-weight: 600; font-size: 16px; display: flex; justify-content: space-between; align-items: center;">
                                    <span><?php echo htmlspecialchars($conv['client_username']); ?></span>
                                    <?php if ($conv['unread_count'] > 0): ?>
                                        <span style="background: var(--ios-red); color: white; border-radius: 10px; padding: 2px 8px; font-size: 11px; font-weight: bold;"><?php echo $conv['unread_count']; ?></span>
                                    <?php endif; ?>
                                </div>
                                <div style="font-size: 13px; color: <?php echo ($selected_client_id == $conv['client_id']) ? 'rgba(255,255,255,0.8)' : 'var(--text-color-secondary)'; ?>; margin-top: 5px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                                    <?php echo htmlspecialchars($conv['last_message_text']); ?>
                                </div>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Colonne Droite : Conversation et formulaire de réponse -->
        <div style="flex: 2; min-width: 400px; padding-left: 20px;">
            <?php if ($message): ?>
                <div style="background: <?php echo ($message_type === 'success') ? 'rgba(52, 199, 89, 0.1)' : 'rgba(255, 59, 48, 0.1)'; ?>; color: <?php echo ($message_type === 'success') ? '#34c759' : 'var(--ios-red)'; ?>; padding: 15px; border-radius: 12px; margin-bottom: 20px; text-align: center; font-size: 14px;">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>

            <?php if ($selected_client_id):
                // Récupérer le nom du client sélectionné
                $client_name_stmt = $pdo->prepare("SELECT username FROM users WHERE id = ?");
                $client_name_stmt->execute([$selected_client_id]);
                $client_name = $client_name_stmt->fetchColumn();

                // Historique de la conversation avec le client sélectionné
                $chat_stmt = $pdo->prepare("SELECT m.*, u.username as sender_name FROM messages m JOIN users u ON m.sender_id = u.id
                                           WHERE (m.sender_id = ? AND m.receiver_id = ?) OR (m.sender_id = ? AND m.receiver_id = ?)
                                           ORDER BY m.timestamp ASC");
                $chat_stmt->execute([$selected_client_id, $admin_id, $admin_id, $selected_client_id]);
                $chat = $chat_stmt->fetchAll();
            ?>
                <h3 style="margin-bottom: 20px;"><i class="fa-solid fa-comment-dots"></i> Conversation avec <?php echo htmlspecialchars($client_name); ?></h3>

                <div id="chatBox" style="height: 450px; overflow-y: auto; padding: 15px; border: 1px solid var(--border-color); border-radius: 15px; margin-bottom: 20px; background: rgba(0,0,0,0.01); display: flex; flex-direction: column; gap: 10px;">
                    <?php if(empty($chat)): ?>
                        <p style="text-align: center; color: var(--text-color-secondary); margin-top: 50px;">Aucun message dans cette conversation.</p>
                    <?php else: ?>
                        <?php foreach($chat as $m): ?>
                            <?php $is_me = ($m['sender_id'] == $admin_id); ?>
                            <div style="align-self: <?php echo $is_me ? 'flex-end' : 'flex-start'; ?>; max-width: 80%;">
                                <div style="padding: 10px 15px; border-radius: 18px; font-size: 14px;
                                            background: <?php echo $is_me ? 'var(--ios-blue)' : 'var(--message-bg-client-received)'; ?>;
                                            color: <?php echo $is_me ? 'white' : 'var(--text-color-primary)'; ?>;
                                            border: <?php echo $is_me ? 'none' : '1px solid var(--border-color)'; ?>;
                                            box-shadow: 0 1px 2px rgba(0,0,0,0.05);">
                                    <?php if (isset($m['message_image']) && $m['message_image']): ?>
                                        <a href="uploads/<?php echo htmlspecialchars($m['message_image']); ?>" target="_blank">
                                            <img src="uploads/<?php echo htmlspecialchars($m['message_image']); ?>" style="max-width: 100%; border-radius: 10px; margin-bottom: 5px; display: block;">
                                        </a>
                                    <?php endif; ?>
                                    <?php echo nl2br(htmlspecialchars($m['message_text'])); ?>
                                </div>
                                <div style="font-size: 9px; color: var(--text-color-secondary); margin-top: 3px; text-align: <?php echo $is_me ? 'right' : 'left'; ?>;">
                                    <?php echo date('H:i', strtotime($m['timestamp'])); ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <div id="typing-indicator" style="font-size: 12px; color: var(--ios-blue); margin-bottom: 5px; height: 18px; font-style: italic; opacity: 0; transition: opacity 0.3s; padding-left: 5px;">
                    Le client écrit... 
                    <span class="typing-indicator-dots">
                        <span></span>
                        <span></span>
                        <span></span>
                    </span>
                </div>

                <!-- Formulaire de réponse intégré -->
                <form id="chatForm" method="POST" action="admin_messages.php" enctype="multipart/form-data">
                    <input type="hidden" name="receiver_id" value="<?php echo htmlspecialchars($selected_client_id); ?>">
                    <textarea id="message-textarea" name="message_text" placeholder="Votre réponse..."
                              style="width: 100%; min-height: 80px; padding: 12px; border-radius: 12px; border: 1px solid var(--border-color); margin-bottom: 10px; background: var(--ios-bg-secondary); color: var(--text-color-primary); font-family: inherit; font-size: 15px; resize: vertical;"></textarea>
                    <div style="margin-bottom: 15px;">
                        <label style="font-size: 13px; color: var(--text-color-secondary); cursor: pointer; display: inline-flex; align-items: center; gap: 8px;">
                            <i class="fa-solid fa-paperclip" style="color: var(--ios-blue);"></i> Joindre un fichier/photo
                            <input type="file" name="message_image" accept="image/*" style="display: none;" onchange="if(this.files[0]) alert('Fichier prêt : ' + this.files[0].name)">
                        </label>
                    </div>
                    <button type="submit" name="reply_message" class="btn" style="width: 100%; background: var(--ios-blue);">
                        <i class="fa-solid fa-paper-plane"></i> Envoyer la réponse
                    </button>
                </form>

            <?php else: ?>
                <div style="text-align: center; padding: 50px; color: var(--text-color-secondary);">
                    <i class="fa-solid fa-arrow-left" style="font-size: 40px; margin-bottom: 15px; opacity: 0.3;"></i>
                    <p>Sélectionnez une conversation à gauche pour afficher l'historique et répondre.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php if ($selected_client_id): ?>
<script>
const box = document.getElementById('chatBox');
if (box) box.scrollTop = box.scrollHeight;
const otherId = <?php echo $selected_client_id; ?>;
let lastTypingSent = 0;

function refreshChat() {
    fetch('fetch_chat_content.php?other_id=<?php echo $selected_client_id; ?>')
        .then(response => response.text())
        .then(html => {
            const wasAtBottom = box.scrollTop + box.clientHeight >= box.scrollHeight - 50;
            box.innerHTML = html;
            if (wasAtBottom) {
                box.scrollTop = box.scrollHeight;
            }
        });
}

// Gestion du Typing Indicator
const textarea = document.getElementById('message-textarea');
const typingIndicator = document.getElementById('typing-indicator');

if (textarea) {
    textarea.addEventListener('input', () => {
        const now = Date.now();
        if (now - lastTypingSent > 3000) {
            lastTypingSent = now;
            fetch('update_typing_status.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'receiver_id=' + otherId
            });
        }
    });
}

function checkTyping() {
    if (document.hidden || !otherId) return;
    fetch('check_typing_status.php?other_id=' + otherId)
        .then(response => response.json())
        .then(data => {
            if (typingIndicator) typingIndicator.style.opacity = data.is_typing ? '1' : '0';
        });
}

setInterval(checkTyping, 3000);

document.addEventListener('new_message_received', function() {
    refreshChat();
});
</script>
<?php endif; ?>

<?php include('footer.php'); ?>