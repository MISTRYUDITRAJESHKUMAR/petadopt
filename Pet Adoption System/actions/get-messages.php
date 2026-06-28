<?php
require_once '../config/db.php';
header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['messages' => []]);
    exit;
}

$pet_id      = intval($_GET['pet_id'] ?? 0);
$receiver_id = intval($_GET['receiver_id'] ?? 0);
$last_id     = intval($_GET['last_id'] ?? 0);
$my_id       = $_SESSION['user_id'];

if (!$pet_id) {
    echo json_encode(['messages' => []]);
    exit;
}

$stmt = $conn->prepare("
    SELECT message_id, message_text, timestamp
    FROM tbl_chats
    WHERE pet_id = ? AND sender_id = ? AND receiver_id = ? AND message_id > ?
    ORDER BY message_id ASC
    LIMIT 50
");
$stmt->bind_param("iiii", $pet_id, $receiver_id, $my_id, $last_id);
$stmt->execute();
$rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Mark as read
$stmt2 = $conn->prepare("UPDATE tbl_chats SET is_read = 1 WHERE pet_id = ? AND sender_id = ? AND receiver_id = ? AND is_read = 0");
$stmt2->bind_param("iii", $pet_id, $receiver_id, $my_id);
$stmt2->execute();
$stmt2->close();

$messages = [];
foreach ($rows as $row) {
    $messages[] = [
        'message_id'   => $row['message_id'],
        'message_text' => $row['message_text'],
        'time_ago'     => timeAgo($row['timestamp'])
    ];
}

echo json_encode(['messages' => $messages]);
