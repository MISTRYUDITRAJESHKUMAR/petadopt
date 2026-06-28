<?php
require_once '../config/db.php';
header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Please login first']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit;
}

$sender_id   = $_SESSION['user_id'];
$receiver_id = intval($_POST['receiver_id'] ?? 0);
$pet_id      = intval($_POST['pet_id'] ?? 0);
$msg_text    = trim($_POST['message'] ?? '');

if (!$receiver_id || !$pet_id || empty($msg_text)) {
    echo json_encode(['success' => false, 'message' => 'Missing fields']);
    exit;
}

if (strlen($msg_text) > 1000) {
    echo json_encode(['success' => false, 'message' => 'Message too long']);
    exit;
}

// Verify contact is unlocked (for adopters) or is owner
if ($_SESSION['role'] === 'Adopter') {
    $stmt = $conn->prepare("SELECT unlock_id FROM tbl_contact_unlocks WHERE adopter_id = ? AND pet_id = ?");
    $stmt->bind_param("ii", $sender_id, $pet_id);
    $stmt->execute();
    $stmt->store_result();
    if ($stmt->num_rows === 0) {
        $stmt->close();
        echo json_encode(['success' => false, 'message' => 'Please unlock contact first']);
        exit;
    }
    $stmt->close();
}

$stmt = $conn->prepare("INSERT INTO tbl_chats (sender_id, receiver_id, pet_id, message_text) VALUES (?, ?, ?, ?)");
$stmt->bind_param("iiis", $sender_id, $receiver_id, $pet_id, $msg_text);

if ($stmt->execute()) {
    $msg_id = $stmt->insert_id;
    $stmt->close();
    echo json_encode([
        'success' => true,
        'message' => [
            'message_id'   => $msg_id,
            'message_text' => $msg_text,
            'time_ago'     => 'just now'
        ]
    ]);
} else {
    $stmt->close();
    echo json_encode(['success' => false, 'message' => 'Failed to send message']);
}
