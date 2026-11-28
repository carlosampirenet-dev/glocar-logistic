<?php
include('config.php');
if (!isset($_SESSION['user_id'])) { exit(); }

$user_id = $_SESSION['user_id'];
$other_id = intval($_GET['other_id'] ?? 0);

if (!$other_id) exit();

// Marquer les messages comme lus dès qu'ils sont récupérés pour affichage dans la zone de chat
$pdo->prepare("UPDATE messages SET is_read_by_receiver = 1 WHERE receiver_id = ? AND sender_id = ?")->execute([$user_id, $other_id]);

$stmt = $pdo->prepare("SELECT m.*, u.username as sender_name FROM messages m JOIN users u ON m.sender_id = u.id 
                       WHERE (m.sender_id = ? AND m.receiver_id = ?) OR (m.sender_id = ? AND m.receiver_id = ?) 
                       ORDER BY m.timestamp ASC");
$stmt->execute([$user_id, $other_id, $other_id, $user_id]);
$chat = $stmt->fetchAll();

if(empty($chat)): ?>
    <p style="text-align: center; color: var(--text-color-secondary); margin-top: 50px;">Aucun message dans cette conversation.</p>
<?php else:
    foreach($chat as $m):
        $is_me = ($m['sender_id'] == $user_id);
        // Correction des couleurs pour les blocs en mode sombre
        $bg_color = $is_me ? 'var(--ios-blue)' : 'var(--message-bg-client-received)';
        $txt_color = $is_me ? '#ffffff' : 'var(--text-color-primary)';
        ?>
        <div class="message-bubble-container <?php echo $is_me ? 'sent' : 'received'; ?>" style="align-self: <?php echo $is_me ? 'flex-end' : 'flex-start'; ?>; max-width: 80%; position: relative;">
            <div class="bubble" style="padding: 10px 15px; border-radius: 18px; font-size: 14px; 
                        background: <?php echo $bg_color; ?>; 
                        color: <?php echo $txt_color; ?>;
                        border: <?php echo $is_me ? 'none' : '1px solid var(--border-color)'; ?>;
                        box-shadow: 0 1px 2px rgba(0,0,0,0.05);">
                <?php if ($is_me): ?>
                    <button onclick="deleteMessage(<?php echo $m['id']; ?>)" style="position: absolute; left: -25px; top: 50%; transform: translateY(-50%); background: none; border: none; color: var(--ios-red); cursor: pointer; opacity: 0.5; transition: opacity 0.2s;" onmouseover="this.style.opacity='1'" onmouseout="this.style.opacity='0.5'">
                        <i class="fa-solid fa-trash-can" style="font-size: 12px;"></i>
                    </button>
                <?php endif; ?>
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
    <?php endforeach;
endif; ?>