<?php
require_once '../config/db.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');
}

$pet_id    = intval($_POST['pet_id'] ?? 0);
$adopter_id = $_SESSION['user_id'];

if (!$pet_id) {
    $_SESSION['error'] = 'Invalid pet.';
    redirect('index.php');
}

// Adopters only
if ($_SESSION['role'] !== 'Adopter') {
    $_SESSION['error'] = 'Only adopters can unlock contacts.';
    redirect('pet-detail.php?id=' . $pet_id);
}

$unlock_fee = 1.00;

// Check already unlocked
$stmt = $conn->prepare("SELECT unlock_id FROM tbl_contact_unlocks WHERE adopter_id = ? AND pet_id = ?");
$stmt->bind_param("ii", $adopter_id, $pet_id);
$stmt->execute();
$stmt->store_result();

if ($stmt->num_rows > 0) {
    $stmt->close();
    redirect('pet-detail.php?id=' . $pet_id . '&unlocked=1');
}
$stmt->close();

// Check balance
$current_balance = floatval($_SESSION['wallet_balance']);

if ($current_balance < $unlock_fee) {
    $_SESSION['error'] = 'Insufficient wallet balance. Please add ₹' . ($unlock_fee - $current_balance) . ' more.';
    redirect('wallet.php?redirect=pet-detail.php?id=' . $pet_id);
}

// Deduct from wallet
$stmt = $conn->prepare("UPDATE tbl_users SET wallet_balance = wallet_balance - ? WHERE user_id = ?");
$stmt->bind_param("di", $unlock_fee, $adopter_id);
$stmt->execute();
$stmt->close();

// Record unlock
$stmt = $conn->prepare("INSERT INTO tbl_contact_unlocks (adopter_id, pet_id, fee_deducted) VALUES (?, ?, ?)");
$stmt->bind_param("iid", $adopter_id, $pet_id, $unlock_fee);
$stmt->execute();
$stmt->close();

// Record wallet debit transaction
$note = 'Contact unlock fee for Pet ID #' . $pet_id;
$type = 'Debit';
$stmt = $conn->prepare("INSERT INTO tbl_wallet_transactions (user_id, amount_added, txn_type, txn_note) VALUES (?, ?, ?, ?)");
$stmt->bind_param("idss", $adopter_id, $unlock_fee, $type, $note);
$stmt->execute();
$stmt->close();

// Update session balance
$new_balance = $current_balance - $unlock_fee;
$_SESSION['wallet_balance'] = $new_balance;

$_SESSION['success'] = '✅ Contact unlocked! ₹1 deducted from your wallet.';
redirect('pet-detail.php?id=' . $pet_id . '&unlocked=1');
