<?php
require_once '../config/db.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('wallet.php');
}

$amount = floatval($_POST['amount'] ?? 0);

if ($amount < 10 || $amount > 5000) {
    $_SESSION['error'] = 'Please enter amount between ₹10 and ₹5000.';
    redirect('wallet.php');
}

$user_id = $_SESSION['user_id'];

// Add to wallet_balance
$stmt = $conn->prepare("UPDATE tbl_users SET wallet_balance = wallet_balance + ? WHERE user_id = ?");
$stmt->bind_param("di", $amount, $user_id);

if ($stmt->execute()) {
    $stmt->close();

    // Record transaction
    $note = 'Wallet top-up via dummy gateway';
    $type = 'Credit';
    $stmt2 = $conn->prepare("INSERT INTO tbl_wallet_transactions (user_id, amount_added, txn_type, txn_note) VALUES (?, ?, ?, ?)");
    $stmt2->bind_param("idss", $user_id, $amount, $type, $note);
    $stmt2->execute();
    $stmt2->close();

    // Update session balance
    $stmt3 = $conn->prepare("SELECT wallet_balance FROM tbl_users WHERE user_id = ?");
    $stmt3->bind_param("i", $user_id);
    $stmt3->execute();
    $r = $stmt3->get_result()->fetch_assoc();
    $_SESSION['wallet_balance'] = $r['wallet_balance'];
    $stmt3->close();

    $_SESSION['success'] = '₹' . number_format($amount, 2) . ' added to your wallet successfully!';
} else {
    $_SESSION['error'] = 'Failed to add money. Please try again.';
    $stmt->close();
}

redirect('wallet.php');
