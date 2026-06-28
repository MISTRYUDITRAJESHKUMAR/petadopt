<?php
require_once 'config/db.php';

$pet_id = intval($_GET['id'] ?? 0);
if (!$pet_id) {
    redirect('index.php');
}

// Get pet with owner details
$stmt = $conn->prepare("
    SELECT p.*, u.full_name as owner_name, u.phone_no as owner_phone, u.email as owner_email, u.user_id as owner_user_id
    FROM tbl_pets p
    JOIN tbl_users u ON p.owner_id = u.user_id
    WHERE p.pet_id = ?
");
$stmt->bind_param("i", $pet_id);
$stmt->execute();
$pet = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$pet) {
    $_SESSION['error'] = 'Pet not found.';
    redirect('index.php');
}

// Check if contact already unlocked (for logged-in adopters)
$is_unlocked = false;
if (isLoggedIn() && $_SESSION['role'] === 'Adopter') {
    $adopter_id = $_SESSION['user_id'];
    $stmt = $conn->prepare("SELECT unlock_id FROM tbl_contact_unlocks WHERE adopter_id = ? AND pet_id = ?");
    $stmt->bind_param("ii", $adopter_id, $pet_id);
    $stmt->execute();
    $stmt->store_result();
    $is_unlocked = $stmt->num_rows > 0;
    $stmt->close();
}

// Also check query param (redirect after unlock)
if (isset($_GET['unlocked']) && $_GET['unlocked'] == '1' && isLoggedIn() && $_SESSION['role'] === 'Adopter') {
    $is_unlocked = true;
}

// Is this pet owner viewing?
$is_own_pet = isLoggedIn() && $_SESSION['user_id'] == $pet['owner_user_id'];

// Get existing chat messages (if unlocked)
$messages = [];
if ($is_unlocked && isLoggedIn()) {
    $my_id     = $_SESSION['user_id'];
    $other_id  = $pet['owner_user_id'];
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
    $stmt->bind_param("iiiii", $pet_id, $my_id, $other_id, $other_id, $my_id);
    $stmt->execute();
    $messages = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    // Mark as read
    $stmt2 = $conn->prepare("UPDATE tbl_chats SET is_read = 1 WHERE pet_id = ? AND sender_id = ? AND receiver_id = ?");
    $stmt2->bind_param("iii", $pet_id, $other_id, $my_id);
    $stmt2->execute();
    $stmt2->close();
}

$last_msg_id = !empty($messages) ? end($messages)['message_id'] : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pet['pet_name']) ?> — PetAdopt</title>
    <meta name="description" content="Adopt <?= htmlspecialchars($pet['pet_name']) ?>, a <?= htmlspecialchars($pet['breed']) ?> in <?= htmlspecialchars($pet['city_name']) ?>. Pay ₹5 to connect.">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<?php include 'includes/navbar.php'; ?>

<!-- Alerts -->
<?php if (isset($_SESSION['success'])): ?>
<div class="alert alert-success fade-in" data-autodismiss style="max-width:1280px;margin:16px auto 0;padding:14px 24px;border-radius:12px;">
    ✅ <?= htmlspecialchars($_SESSION['success']) ?> <?php unset($_SESSION['success']); ?>
</div>
<?php endif; ?>
<?php if (isset($_SESSION['error'])): ?>
<div class="alert alert-error fade-in" data-autodismiss style="max-width:1280px;margin:16px auto 0;padding:14px 24px;border-radius:12px;">
    ❌ <?= htmlspecialchars($_SESSION['error']) ?> <?php unset($_SESSION['error']); ?>
</div>
<?php endif; ?>

<!-- Page Header -->
<div class="page-header">
    <div class="page-header-content">
        <div class="breadcrumb">
            <a href="index.php">🏠 Home</a>
            <span>›</span>
            <a href="index.php">Browse Pets</a>
            <span>›</span>
            <span style="color:var(--primary)"><?= htmlspecialchars($pet['pet_name']) ?></span>
        </div>
        <h1><?= htmlspecialchars($pet['pet_name']) ?></h1>
        <p><?= htmlspecialchars($pet['breed']) ?> • <?= htmlspecialchars($pet['city_name']) ?></p>
    </div>
</div>

<div class="page-container">
    <div class="pet-detail-grid fade-in">

        <!-- LEFT: Pet Image -->
        <div>
            <img 
                src="<?= htmlspecialchars($pet['pet_image'] ?: 'assets/img/default-pet.png') ?>"
                alt="<?= htmlspecialchars($pet['pet_name']) ?>"
                class="pet-detail-img"
                onerror="this.src='https://placehold.co/600x450/1E293B/F59E0B?text=🐾+<?= urlencode($pet['pet_name']) ?>'"
            >

            <?php if ($is_own_pet): ?>
                <div style="margin-top:16px;display:flex;gap:12px;flex-wrap:wrap;">
                    <a href="owner/manage-pets.php" class="btn btn-secondary btn-sm">⚙️ Manage My Pets</a>
                </div>
            <?php endif; ?>
        </div>

        <!-- RIGHT: Pet Details -->
        <div class="pet-detail-info">
            <div style="display:flex;align-items:center;gap:12px;margin-bottom:12px;">
                <div class="pet-detail-name"><?= htmlspecialchars($pet['pet_name']) ?></div>
                <span class="badge <?= $pet['status'] === 'Available' ? 'badge-green' : 'badge-gray' ?>" style="font-size:0.85rem;padding:6px 14px;">
                    <?= $pet['status'] === 'Available' ? '✅ Available' : '🏠 Adopted' ?>
                </span>
            </div>
            <div class="pet-detail-breed"><?= htmlspecialchars($pet['breed']) ?></div>

            <div class="pet-meta-grid">
                <div class="pet-meta-item">
                    <div class="key">🎂 Age</div>
                    <div class="val"><?= htmlspecialchars($pet['age']) ?></div>
                </div>
                <div class="pet-meta-item">
                    <div class="key"><?= $pet['gender'] === 'Male' ? '♂️' : '♀️' ?> Gender</div>
                    <div class="val"><?= $pet['gender'] ?></div>
                </div>
                <div class="pet-meta-item">
                    <div class="key">📍 City</div>
                    <div class="val"><?= htmlspecialchars($pet['city_name']) ?></div>
                </div>
                <div class="pet-meta-item">
                    <div class="key">📅 Listed</div>
                    <div class="val"><?= date('d M Y', strtotime($pet['created_at'])) ?></div>
                </div>
            </div>

            <?php if (!empty($pet['description'])): ?>
                <div style="background:var(--lighter);border-radius:var(--radius-md);padding:20px;margin-bottom:24px;border:1px solid var(--light);">
                    <h4 style="font-size:0.8rem;font-weight:700;text-transform:uppercase;letter-spacing:1px;color:var(--mid);margin-bottom:8px;">About <?= htmlspecialchars($pet['pet_name']) ?></h4>
                    <p style="color:var(--dark-2);line-height:1.7;font-size:0.95rem;"><?= nl2br(htmlspecialchars($pet['description'])) ?></p>
                </div>
            <?php endif; ?>

            <!-- UNLOCK / CONTACT SECTION -->
            <?php if ($is_own_pet): ?>
                <!-- Owner seeing their own pet -->
                <div class="unlock-box" style="background:linear-gradient(135deg,#0F766E,#0D9488);">
                    <div class="unlock-box-content">
                        <span class="unlock-icon">🏠</span>
                        <h3>This is Your Pet Listing</h3>
                        <p>Adopters can pay ₹1 to see your contact and chat with you.</p>
                        <a href="owner/inbox.php?pet_id=<?= $pet_id ?>" class="btn btn-primary">View Messages 💬</a>
                    </div>
                </div>

            <?php elseif ($is_unlocked): ?>
                <!-- Contact Revealed -->
                <div class="contact-revealed">
                    <div style="font-size:1.8rem;margin-bottom:8px;">🎉</div>
                    <h3 style="font-weight:700;color:var(--secondary);margin-bottom:4px;">Contact Unlocked!</h3>
                    <p style="color:var(--mid);font-size:0.85rem;margin-bottom:16px;">Owner: <?= htmlspecialchars($pet['owner_name']) ?></p>
                    <div class="phone">📞 <?= htmlspecialchars($pet['owner_phone']) ?></div>
                    <div style="margin-top:8px;color:var(--mid);font-size:0.85rem;">✉️ <?= htmlspecialchars($pet['owner_email']) ?></div>
                </div>

                <!-- Chat Section -->
                <div style="margin-top:24px;">
                    <h3 style="font-family:var(--font-display);font-weight:700;margin-bottom:16px;color:var(--dark);">💬 Chat with <?= htmlspecialchars($pet['owner_name']) ?></h3>

                    <div class="chat-layout" style="height:360px;border-radius:var(--radius-lg);">
                        <div class="chat-main" style="display:flex;flex-direction:column;width:100%;">
                            <div class="chat-messages" id="chatMessages" style="flex:1;overflow-y:auto;">
                                <?php if (empty($messages)): ?>
                                    <div class="empty-state" style="padding:40px 24px;">
                                        <div class="icon" style="font-size:2rem;">💬</div>
                                        <p style="font-size:0.9rem;">Start the conversation!</p>
                                    </div>
                                <?php else: ?>
                                    <?php foreach ($messages as $msg): ?>
                                        <div class="message-bubble <?= $msg['sender_id'] == $_SESSION['user_id'] ? 'sent' : 'received' ?>">
                                            <div class="bubble-text"><?= htmlspecialchars($msg['message_text']) ?></div>
                                            <div class="bubble-time"><?= timeAgo($msg['timestamp']) ?></div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>

                            <!-- Chat Input -->
                            <form class="chat-input-area" id="chatForm">
                                <input type="hidden" name="receiver_id" id="chatReceiverId" value="<?= $pet['owner_user_id'] ?>">
                                <input type="hidden" name="pet_id" id="chatPetId" value="<?= $pet_id ?>">
                                <input type="hidden" id="lastMessageId" value="<?= $last_msg_id ?>">
                                <input type="text" 
                                       class="chat-input" 
                                       id="chatInput" 
                                       name="message"
                                       placeholder="Type your message..."
                                       autocomplete="off"
                                       maxlength="500">
                                <button type="submit" id="sendBtn" class="btn btn-primary btn-icon">
                                    <svg width="20" height="20" fill="currentColor" viewBox="0 0 24 24"><path d="M2 21l21-9L2 3v7l15 2-15 2v7z"/></svg>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>

            <?php elseif ($pet['status'] === 'Adopted'): ?>
                <!-- Pet Already Adopted -->
                <div class="unlock-box" style="background:linear-gradient(135deg,#374151,#1F2937);">
                    <div class="unlock-box-content">
                        <span class="unlock-icon">🏠</span>
                        <h3>This Pet Has Found a Home!</h3>
                        <p style="margin-bottom:20px;">This pet has already been adopted. Browse other available pets.</p>
                        <a href="index.php" class="btn btn-primary">Browse More Pets →</a>
                    </div>
                </div>

            <?php elseif (!isLoggedIn()): ?>
                <!-- Not logged in -->
                <div class="unlock-box">
                    <div class="unlock-box-content">
                        <span class="unlock-icon">🔐</span>
                        <h3>Unlock Owner Contact</h3>
                        <p>Login or create a free account, then pay ₹1 to reveal the owner's phone number and start chatting.</p>
                        <div class="unlock-price">₹1 Only!</div>
                        <div style="display:flex;gap:12px;justify-content:center;flex-wrap:wrap;">
                            <a href="login.php?redirect=<?= urlencode('pet-detail.php?id='.$pet_id) ?>" class="btn btn-primary">🔐 Login</a>
                            <a href="register.php" class="btn btn-outline">📝 Register Free</a>
                        </div>
                    </div>
                </div>

            <?php elseif ($_SESSION['role'] !== 'Adopter'): ?>
                <!-- Not an adopter -->
                <div class="unlock-box">
                    <div class="unlock-box-content">
                        <span class="unlock-icon">ℹ️</span>
                        <h3>Adopters Only</h3>
                        <p>Only Adopter accounts can unlock pet owner contacts. Please register as an Adopter.</p>
                    </div>
                </div>

            <?php else: ?>
                <!-- Logged in adopter, not unlocked -->
                <div class="unlock-box">
                    <div class="unlock-box-content">
                        <span class="unlock-icon">🔒</span>
                        <h3>Owner Contact is Hidden</h3>
                        <p>Pay just ₹1 from your wallet to reveal the owner's phone number and start chatting!</p>
                        <div class="unlock-price">₹1</div>

                        <?php
                        $current_bal = floatval($_SESSION['wallet_balance']);
                        if ($current_bal >= 1):
                        ?>
                            <form action="actions/unlock-action.php" method="POST">
                                <input type="hidden" name="pet_id" value="<?= $pet_id ?>">
                                <button type="submit" class="btn btn-primary btn-lg"
                                        onclick="return confirm('Pay ₹1 to unlock contact for <?= addslashes($pet['pet_name']) ?>?')">
                                    🔓 Pay ₹1 &amp; Unlock Contact
                                </button>
                            </form>
                            <p style="color:rgba(255,255,255,0.5);font-size:0.8rem;margin-top:12px;">
                                Your balance: <?= formatCurrency($current_bal) ?>
                            </p>
                        <?php else: ?>
                            <div style="background:rgba(239,68,68,0.1);border:1px solid rgba(239,68,68,0.3);border-radius:var(--radius-md);padding:12px 16px;margin-bottom:16px;">
                                <p style="color:#FCA5A5;font-size:0.85rem;margin:0;">⚠️ Insufficient balance (₹<?= number_format($current_bal,2) ?>). Add money first.</p>
                            </div>
                            <a href="wallet.php" class="btn btn-primary btn-lg">💰 Add Money to Wallet</a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>

        </div>
    </div>

    <!-- Back button -->
    <div style="margin-top:32px;">
        <a href="index.php" class="btn btn-outline-primary">← Back to All Pets</a>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
<?php include 'includes/base-url.php'; ?>
<script src="assets/js/main.js"></script>
</body>
</html>
