<?php
require_once '../config/db.php';
header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

$pet_id = intval($_POST['pet_id'] ?? 0);
$status = $_POST['status'] ?? '';

if (!$pet_id || !in_array($status, ['Available', 'Adopted'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid data']);
    exit;
}

$owner_id = $_SESSION['user_id'];

// Ensure the pet belongs to this owner
$stmt = $conn->prepare("UPDATE tbl_pets SET status = ? WHERE pet_id = ? AND owner_id = ?");
$stmt->bind_param("sii", $status, $pet_id, $owner_id);

if ($stmt->execute() && $stmt->affected_rows > 0) {
    $stmt->close();
    echo json_encode(['success' => true, 'message' => 'Status updated']);
} else {
    $stmt->close();
    echo json_encode(['success' => false, 'message' => 'Update failed or unauthorized']);
}
