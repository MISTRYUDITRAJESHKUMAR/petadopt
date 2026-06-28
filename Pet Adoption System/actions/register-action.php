<?php
require_once '../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('register.php');
}

$full_name = trim($_POST['full_name'] ?? '');
$email     = trim($_POST['email'] ?? '');
$phone_no  = trim($_POST['phone_no'] ?? '');
$role      = $_POST['role'] ?? 'Adopter';
$password  = $_POST['password'] ?? '';
$confirm   = $_POST['confirm_password'] ?? '';

// Validation
if (empty($full_name) || empty($email) || empty($phone_no) || empty($password)) {
    $_SESSION['error'] = 'Please fill in all required fields.';
    redirect('register.php');
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $_SESSION['error'] = 'Please enter a valid email address.';
    redirect('register.php');
}

if (strlen($password) < 6) {
    $_SESSION['error'] = 'Password must be at least 6 characters.';
    redirect('register.php');
}

if ($password !== $confirm) {
    $_SESSION['error'] = 'Passwords do not match.';
    redirect('register.php');
}

if (!in_array($role, ['Adopter', 'Pet_Owner'])) {
    $role = 'Adopter';
}

// Check email exists
$stmt = $conn->prepare("SELECT user_id FROM tbl_users WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$stmt->store_result();

if ($stmt->num_rows > 0) {
    $_SESSION['error'] = 'This email is already registered. Please login.';
    $stmt->close();
    redirect('register.php');
}
$stmt->close();

// Hash password and insert
$hashed = password_hash($password, PASSWORD_DEFAULT);

$stmt = $conn->prepare("INSERT INTO tbl_users (role, full_name, email, password, phone_no) VALUES (?, ?, ?, ?, ?)");
$stmt->bind_param("sssss", $role, $full_name, $email, $hashed, $phone_no);

if ($stmt->execute()) {
    $new_id = $stmt->insert_id;
    $stmt->close();

    // Auto login
    $_SESSION['user_id']        = $new_id;
    $_SESSION['full_name']      = $full_name;
    $_SESSION['email']          = $email;
    $_SESSION['role']           = $role;
    $_SESSION['wallet_balance'] = 0;

    $_SESSION['success'] = 'Account created successfully! Welcome, ' . $full_name . '!';

    if ($role === 'Pet_Owner') {
        redirect('owner/dashboard.php');
    } else {
        redirect('index.php');
    }
} else {
    $_SESSION['error'] = 'Registration failed. Please try again.';
    $stmt->close();
    redirect('register.php');
}
