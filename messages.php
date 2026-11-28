<?php
include('config.php');
if (!isset($_SESSION['user_id'])) { header('Location: login.php'); exit(); }

$user_id = $_SESSION['user_id'];
$success = "";

$stmt_admin = $pdo->prepare("SELECT id FROM users WHERE username = 'CARLOS' LIMIT 1");
$stmt_admin->execute();
$admin = $stmt_admin->fetch();
$admin_id = $admin ? $admin['id'] : 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_message'])) {
    $msg = trim($_POST['message_text']);
    $image_name = null;

    // Gestion de l'upload d'image
    if (isset($_FILES['message_image']) && $_FILES['message_image']['error'] === 0) {
        $upload_dir = 'uploads/';
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
        $image_name = time() . '_msg_' . basename($_FILES['message_image']['name']);
        if (!move_uploaded_file($_FILES['message_image']['tmp_name'], $upload_dir . $image_name)) {
            $image_name = null;
        }
    }

    if ((!empty($msg) || $image_name) && $admin_id > 0) {
        $stmt = $pdo->prepare("INSERT INTO messages (sender_id, receiver_id, message_text, message_image) VALUES (?, ?, ?, ?)");
        $stmt->execute([$user_id, $admin_id, $msg, $image_name]);
        $success = "Message envoyé !";
    } else {
        $error = "Impossible d'envoyer le message. L'administration est injoignable.";
    }
}

// Marquer les messages de l'admin comme lus
$pdo->prepare("UPDATE messages SET is_read_by_receiver = 1 WHERE receiver_id = ? AND sender_id = ?")->execute([$user_id, $admin_id]);

include('header.php');

// Historique de la conversation
$stmt = $pdo->prepare("SELECT m.*, u.username as sender_name FROM messages m JOIN users u ON m.sender_id = u.id 
                       WHERE (m.sender_id = ? AND m.receiver_id = ?) OR (m.sender_id = ? AND m.receiver_id = ?) 
                       ORDER BY m.timestamp ASC");
$stmt->execute([$user_id, $admin_id, $admin_id, $user_id]);
$chat = $stmt->fetchAll();
?>

<div class="animate" style="max-width: 600px; margin: 40px auto; padding: 0 20px;">
    <div class="card">
        <h2 style="margin-bottom: 20px;"><i class="fa-solid fa-headset"></i> Support Client</h2>

        <?php if (isset($error) && $error): ?>
            <div style="background: rgba(255, 59, 48, 0.1); color: var(--ios-red); padding: 12px; border-radius: 10px; margin-bottom: 20px; font-size: 14px; text-align: center;">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>
        
        <div id="chatBox" style="height: 350px; overflow-y: auto; padding: 15px; border: 1px solid var(--border-color); border-radius: 15px; margin-bottom: 20px; background: rgba(0,0,0,0.01); display: flex; flex-direction: column; gap: 10px;">
            <?php if(empty($chat)): ?>
                <p style="text-align: center; color: var(--text-color-secondary); margin-top: 50px;">Envoyez un message à l'administration pour toute question.</p>
            <?php else: ?>
                <?php foreach($chat as $m): ?>
                    <?php $is_me = ($m['sender_id'] == $user_id); ?>
                    <div style="align-self: <?php echo $is_me ? 'flex-end' : 'flex-start'; ?>; max-width: 80%;">
                        <div style="padding: 10px 15px; border-radius: 18px; font-size: 14px; 
                                    background: <?php echo $is_me ? 'var(--ios-blue)' : 'var(--message-bg-client-received)'; ?>; 
                                    color: <?php echo $is_me ? 'white' : 'var(--text-color-primary)'; ?>;
                                    border: <?php echo $is_me ? 'none' : '1px solid var(--border-color)'; ?>;
                                    box-shadow: 0 1px 2px rgba(0,0,0,0.05);">
                            <?php if ($m['message_image']): ?>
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
            L'administration écrit... 
            <span class="typing-indicator-dots">
                <span></span>
                <span></span>
                <span></span>
            </span>
        </div>

        <form id="chatForm" method="POST" enctype="multipart/form-data">
            <textarea id="message-textarea" name="message_text" placeholder="Votre message..." style="width: 100%; padding: 12px; border-radius: 12px; border: 1px solid var(--border-color); background: transparent; color: var(--text-color-primary); min-height: 80px; margin-bottom: 10px;"></textarea>
            <div style="margin-bottom: 15px;">
                <label style="font-size: 13px; color: var(--text-color-secondary); cursor: pointer; display: inline-flex; align-items: center; gap: 8px;">
                    <i class="fa-solid fa-camera" style="color: var(--ios-blue);"></i> Joindre une photo
                    <input type="file" name="message_image" accept="image/*" style="display: none;" onchange="if(this.files[0]) alert('Photo sélectionnée : ' + this.files[0].name)">
                </label>
            </div>
            <button type="submit" name="send_message" class="btn" style="width: 100%; background: var(--ios-blue);">
                <i class="fa-solid fa-paper-plane"></i> Envoyer
            </button>
        </form>
    </div>
</div>

<script>
const box = document.getElementById('chatBox');
box.scrollTop = box.scrollHeight;
const otherId = <?php echo $admin_id; ?>;
let lastTypingSent = 0;

function refreshChat() {
    fetch('fetch_chat_content.php?other_id=<?php echo $admin_id; ?>')
        .then(response => response.text())
        .then(html => {
            const wasAtBottom = box.scrollTop + box.clientHeight >= box.scrollHeight - 50;
            box.innerHTML = html;
            // Scroll en bas uniquement si l'utilisateur y était déjà
            if (wasAtBottom) {
                box.scrollTop = box.scrollHeight;
            }
        })
        .catch(err => console.error('Erreur lors du rafraîchissement du chat:', err));
}

// Gestion du Typing Indicator
const textarea = document.getElementById('message-textarea');
const typingIndicator = document.getElementById('typing-indicator');

textarea.addEventListener('input', () => {
    const now = Date.now();
    if (now - lastTypingSent > 3000) { // Throttle : une requête toutes les 3s max
        lastTypingSent = now;
        fetch('update_typing_status.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: 'receiver_id=' + otherId
        });
    }
});

function checkTyping() {
    if (document.hidden) return; // Économise le serveur si l'onglet n'est pas visible
    fetch('check_typing_status.php?other_id=' + otherId)
        .then(response => response.json())
        .then(data => {
            typingIndicator.style.opacity = data.is_typing ? '1' : '0';
        })
        .catch(err => console.error('Erreur typing:', err));
}

// Polling pour le statut de frappe toutes les 3 secondes
setInterval(checkTyping, 3000);

document.addEventListener('new_message_received', function() {
    refreshChat();
});
</script>

<?php include('footer.php'); ?>