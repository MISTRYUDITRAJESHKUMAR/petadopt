<?php
require_once '../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('login.php');
}

$email    = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

if (empty($email) || empty($password)) {
    $_SESSION['error'] = 'Please fill in all fields.';
    redirect('login.php');
}

$stmt = $conn->prepare("SELECT * FROM tbl_users WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

if (!$user || !password_verify($password, $user['password'])) {
    $_SESSION['error'] = 'Invalid email or password.';
    redirect('login.php');
}

// Set session
$_SESSION['user_id']        = $user['user_id'];
$_SESSION['full_name']      = $user['full_name'];
$_SESSION['email']          = $user['email'];
$_SESSION['role']           = $user['role'];
$_SESSION['wallet_balance'] = $user['wallet_balance'];

$_SESSION['success'] = 'Welcome back, ' . $user['full_name'] . '!';

// Redirect based on role
if ($user['role'] === 'Admin') {
    redirect('admin/dashboard.php');
} elseif ($user['role'] === 'Pet_Owner') {
    redirect('owner/dashboard.php');
} else {
    $redirect = $_SESSION['redirect_after_login'] ?? 'index.php';
    unset($_SESSION['redirect_after_login']);
    redirect($redirect);
}
