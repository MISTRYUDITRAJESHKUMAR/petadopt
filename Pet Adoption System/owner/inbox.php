<?php
require_once '../config/db.php';
requireRole('Pet_Owner');

$owner_id  = $_SESSION['user_id'];
$filter_pet = intval($_GET['pet_id'] ?? 0);

// Get all pets this owner has (that have been unlocked = have chats)
$stmt = $conn->prepare("
    SELECT DISTINCT p.pet_id, p.pet_name, p.pet_image,
        (SELECT COUNT(*) FROM tbl_chats c WHERE c.pet_id = p.pet_id AND c.receiver_id = ? AND c.is_read = 0) as unread_count
    FROM tbl_pets p
    INNER JOIN tbl_contact_unlocks cu ON cu.pet_id = p.pet_id
    WHERE p.owner_id = ?
    ORDER BY p.created_at DESC
");
$stmt->bind_param("ii", $owner_id, $owner_id);
$stmt->execute();
$my_pets_with_chats = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Get adopters who unlocked any of my pets
$chat_threads = [];
if (!empty($my_pets_with_chats)) {
    $pet_ids = array_column($my_pets_with_chats, 'pet_id');
    if ($filter_pet && in_array($filter_pet, $pet_ids)) {
        $pet_cond = "AND p.pet_id = $filter_pet";
    } else {
        $pet_cond = '';
    }
    
    $pid_list = implode(',', $pet_ids);
    
    $sql = "
        SELECT 
            cu.adopter_id,
            cu.pet_id,
            u.full_name as adopter_name,
            p.pet_name,
            p.pet_image,
            (SELECT message_text FROM tbl_chats c WHERE c.pet_id = cu.pet_id AND 
                ((c.sender_id = cu.adopter_id AND c.receiver_id = ?) OR (c.sender_id = ? AND c.receiver_id = cu.adopter_id))
                ORDER BY c.timestamp DESC LIMIT 1) as last_message,
            (SELECT COUNT(*) FROM tbl_chats c WHERE c.pet_id = cu.pet_id AND c.sender_id = cu.adopter_id AND c.receiver_id = ? AND c.is_read = 0) as unread_count,
            (SELECT timestamp FROM tbl_chats c WHERE c.pet_id = cu.pet_id AND
                ((c.sender_id = cu.adopter_id AND c.receiver_id = ?) OR (c.sender_id = ? AND c.receiver_id = cu.adopter_id))
                ORDER BY c.timestamp DESC LIMIT 1) as last_time
        FROM tbl_contact_unlocks cu
        JOIN tbl_users u ON cu.adopter_id = u.user_id
        JOIN tbl_pets p ON cu.pet_id = p.pet_id
        WHERE p.owner_id = ? $pet_cond
        ORDER BY last_time DESC
    ";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("iiiiii", $owner_id, $owner_id, $owner_id, $owner_id, $owner_id, $owner_id);
    $stmt->execute();
    $chat_threads = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}

// Active chat thread
$active_adopter_id = intval($_GET['adopter_id'] ?? 0);
$active_pet_id     = intval($_GET['pet_id'] ?? 0);
$messages = [];
$active_adopter = null;
$active_pet = null;

if ($active_adopter_id && $active_pet_id) {
    $stmt = $conn->prepare("
        SELECT c.*, u.full_name as sender_name
        FROM tbl_chats c
        JOIN tbl_users u ON c.sender_id = u.user_id
        WHERE c.pet_id = ? AND (
            (c.sender_id = ? AND c.receiver_id = ?) OR
            (c.sender_id = ? AND c.receiver_id = ?)
        )
        ORDER BY c.timestamp ASC
        LIMIT 100
    ");
    $stmt->bind_param("iiiii", $active_pet_id, $active_adopter_id, $owner_id, $owner_id, $active_adopter_id);
    $stmt->execute();
    $messages = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    // Mark as read
    $stmt2 = $conn->prepare("UPDATE tbl_chats SET is_read = 1 WHERE pet_id = ? AND sender_id = ? AND receiver_id = ?");
    $stmt2->bind_param("iii", $active_pet_id, $active_adopter_id, $owner_id);
    $stmt2->execute();
    $stmt2->close();

    // Get adopter info
    $stmt3 = $conn->prepare("SELECT full_name, phone_no FROM tbl_users WHERE user_id = ?");
    $stmt3->bind_param("i", $active_adopter_id);
    $stmt3->execute();
    $active_adopter = $stmt3->get_result()->fetch_assoc();
    $stmt3->close();

    $stmt4 = $conn->prepare("SELECT pet_name FROM tbl_pets WHERE pet_id = ?");
    $stmt4->bind_param("i", $active_pet_id);
    $stmt4->execute();
    $active_pet = $stmt4->get_result()->fetch_assoc();
    $stmt4->close();
}

$last_msg_id = !empty($messages) ? end($messages)['message_id'] : 0;

// Total unread
$stmt5 = $conn->prepare("
    SELECT COUNT(*) as c FROM tbl_chats c 
    JOIN tbl_pets p ON c.pet_id = p.pet_id 
    WHERE p.owner_id = ? AND c.receiver_id = ? AND c.is_read = 0
");
$stmt5->bind_param("ii", $owner_id, $owner_id);
$stmt5->execute();
$total_unread = $stmt5->get_result()->fetch_assoc()['c'];
$stmt5->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inbox — PetAdopt</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<?php include '../includes/navbar.php'; ?>

<div class="dashboard-layout">
    <aside class="sidebar">
        <div class="sidebar-title">Menu</div>
        <a href="dashboard.php" class="sidebar-link"><span class="icon">📊</span> Dashboard</a>
        <a href="add-pet.php" class="sidebar-link"><span class="icon">➕</span> Add New Pet</a>
        <a href="manage-pets.php" class="sidebar-link"><span class="icon">🐾</span> My Pets</a>
        <a href="inbox.php" class="sidebar-link active">
            <span class="icon">💬</span> Inbox
            <?php if ($total_unread > 0): ?>
                <span class="sidebar-badge"><?= $total_unread ?></span>
            <?php endif; ?>
        </a>
        <div class="sidebar-title">Account</div>
        <a href="../wallet.php" class="sidebar-link"><span class="icon">💰</span> Wallet</a>
        <a href="../actions/logout.php" class="sidebar-link" style="color:rgba(252,165,165,0.8);">
            <span class="icon">🚪</span> Logout
        </a>
    </aside>

    <main class="dashboard-content">
        <div style="margin-bottom:20px;">
            <h1 style="font-family:var(--font-display);font-size:1.8rem;font-weight:800;color:var(--dark);">💬 Inbox</h1>
            <p style="color:var(--mid);"><?= count($chat_threads) ?> conversation<?= count($chat_threads)!==1?'s':'' ?></p>
        </div>

        <?php if (empty($chat_threads)): ?>
            <div class="empty-state card" style="padding:80px;">
                <div class="icon">💬</div>
                <h3>No Messages Yet</h3>
                <p>When adopters pay ₹5 to unlock your pet's contact and message you, they'll appear here.</p>
            </div>
        <?php else: ?>
            <div class="chat-layout fade-in" style="height:600px;">

                <!-- Chat Thread List -->
                <div class="chat-sidebar">
                    <div class="chat-sidebar-header">
                        💬 Conversations
                        <?php if ($total_unread > 0): ?>
                            <span class="sidebar-badge" style="margin-left:8px;"><?= $total_unread ?> new</span>
                        <?php endif; ?>
                    </div>
                    <?php foreach ($chat_threads as $thread): ?>
                        <a href="inbox.php?adopter_id=<?= $thread['adopter_id'] ?>&pet_id=<?= $thread['pet_id'] ?>"
                           style="text-decoration:none;">
                            <div class="chat-item <?= ($active_adopter_id == $thread['adopter_id'] && $active_pet_id == $thread['pet_id']) ? 'active' : '' ?>">
                                <div class="chat-avatar">
                                    <?= strtoupper(substr($thread['adopter_name'],0,1)) ?>
                                </div>
                                <div class="chat-item-info">
                                    <div class="chat-item-name"><?= htmlspecialchars($thread['adopter_name']) ?></div>
                                    <div class="chat-item-preview">
                                        🐾 <?= htmlspecialchars($thread['pet_name']) ?>
                                        <?php if ($thread['last_message']): ?>
                                            — <?= htmlspecialchars(substr($thread['last_message'], 0, 30)) ?>...
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <?php if ($thread['unread_count'] > 0): ?>
                                    <div class="chat-unread"></div>
                                <?php endif; ?>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>

                <!-- Chat Main Area -->
                <div class="chat-main">
                    <?php if (!$active_adopter_id): ?>
                        <div style="flex:1;display:flex;align-items:center;justify-content:center;flex-direction:column;color:var(--mid);gap:12px;">
                            <div style="font-size:3rem;">💬</div>
                            <div style="font-weight:600;">Select a conversation to start chatting</div>
                        </div>
                    <?php else: ?>
                        <div class="chat-main-header">
                            <div class="chat-avatar">
                                <?= strtoupper(substr($active_adopter['full_name'],0,1)) ?>
                            </div>
                            <div>
                                <div class="name"><?= htmlspecialchars($active_adopter['full_name']) ?></div>
                                <div class="pet-info">Re: <?= htmlspecialchars($active_pet['pet_name']) ?></div>
                            </div>
                        </div>

                        <div class="chat-messages" id="chatMessages">
                            <?php if (empty($messages)): ?>
                                <div class="empty-state" style="padding:40px;">
                                    <p>Start the conversation!</p>
                                </div>
                            <?php else: ?>
                                <?php foreach ($messages as $msg): ?>
                                    <div class="message-bubble <?= $msg['sender_id'] == $owner_id ? 'sent' : 'received' ?>">
                                        <div class="bubble-text"><?= htmlspecialchars($msg['message_text']) ?></div>
                                        <div class="bubble-time"><?= timeAgo($msg['timestamp']) ?></div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>

                        <form class="chat-input-area" id="chatForm">
                            <input type="hidden" name="receiver_id" id="chatReceiverId" value="<?= $active_adopter_id ?>">
                            <input type="hidden" name="pet_id" id="chatPetId" value="<?= $active_pet_id ?>">
                            <input type="hidden" id="lastMessageId" value="<?= $last_msg_id ?>">
                            <input type="text" class="chat-input" id="chatInput" name="message"
                                   placeholder="Type your reply..." autocomplete="off" maxlength="500">
                            <button type="submit" id="sendBtn" class="btn btn-primary btn-icon">
                                <svg width="20" height="20" fill="currentColor" viewBox="0 0 24 24"><path d="M2 21l21-9L2 3v7l15 2-15 2v7z"/></svg>
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </main>
</div>

<?php include '../includes/footer.php'; ?>
<?php include '../includes/base-url.php'; ?>
<script src="../assets/js/main.js"></script>
<script>
// Override AJAX paths for subdirectory
const originalFetch = window.fetch;
</script>
</body>
</html>
