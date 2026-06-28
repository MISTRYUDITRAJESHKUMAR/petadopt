<?php
// ============================================
// DATABASE CONFIGURATION
// ============================================
// Adjust DB_HOST, DB_USER, DB_PASS if needed
// ============================================

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'pet_adoption_db');

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if ($conn->connect_error) {
    die('<div style="font-family:sans-serif;padding:40px;text-align:center;color:#e74c3c;">
        <h2>⚠️ Database Connection Failed</h2>
        <p>' . htmlspecialchars($conn->connect_error) . '</p>
        <p>Please check your MySQL credentials in <code>config/db.php</code></p>
        </div>');
}

$conn->set_charset("utf8mb4");

// Session start (call once globally)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ============================================
// HELPER FUNCTIONS
// ============================================

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: ' . BASE_URL . 'login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
        exit;
    }
}

function requireRole($role) {
    requireLogin();
    if ($_SESSION['role'] !== $role) {
        header('Location: ' . BASE_URL . 'index.php');
        exit;
    }
}

function redirect($path) {
    header('Location: ' . BASE_URL . $path);
    exit;
}

function sanitize($data) {
    global $conn;
    return htmlspecialchars(strip_tags(trim($conn->real_escape_string($data))));
}

function formatCurrency($amount) {
    return '₹' . number_format($amount, 2);
}

function timeAgo($datetime) {
    $time = time() - strtotime($datetime);
    if ($time < 60) return 'just now';
    if ($time < 3600) return floor($time/60) . ' min ago';
    if ($time < 86400) return floor($time/3600) . ' hr ago';
    return date('d M Y', strtotime($datetime));
}

// ============================================
// BASE URL — Auto-detected. Change if needed.
// If XAMPP: http://localhost/Pet Adoption System/
// ============================================
$script_name = $_SERVER['SCRIPT_NAME'] ?? '';
// Find the project root relative to web root
$depth = 0;
if (strpos($script_name, '/owner/') !== false)      $depth = 1;
elseif (strpos($script_name, '/admin/') !== false)  $depth = 1;
elseif (strpos($script_name, '/actions/') !== false) $depth = 1;

// Determine base URL from server variables
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';

// Find the base folder (the folder containing config/)
$config_dir  = str_replace('\\', '/', __DIR__);
$doc_root    = str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT'] ?? '');
$base_path   = str_replace($doc_root, '', $config_dir);
// config/ is one level deep, so parent is the project root
$base_path   = dirname($base_path) . '/';
$base_path   = str_replace('//', '/', $base_path);

define('BASE_URL', $base_path);
define('UPLOAD_PATH', dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR);
define('UPLOAD_URL', BASE_URL . 'uploads/');
