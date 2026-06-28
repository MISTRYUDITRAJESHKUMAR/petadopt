<?php
// ============================================
// AUTO-REDIRECT: Handles root folder access
// ============================================
require_once 'config/db.php';
header('Location: ' . BASE_URL . 'index.php');
exit;
