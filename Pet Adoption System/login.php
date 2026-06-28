<?php
require_once 'config/db.php';

if (isLoggedIn()) {
    if ($_SESSION['role'] === 'Admin') redirect('admin/dashboard.php');
    elseif ($_SESSION['role'] === 'Pet_Owner') redirect('owner/dashboard.php');
    else redirect('index.php');
}

// Handle redirect param
if (!empty($_GET['redirect'])) {
    $_SESSION['redirect_after_login'] = $_GET['redirect'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — PetAdopt</title>
    <meta name="description" content="Login to your PetAdopt account to browse pets, manage listings, and chat with owners.">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body style="background: var(--dark); min-height: 100vh; display: flex; flex-direction: column;">

<?php include 'includes/navbar.php'; ?>

<div style="flex:1; display:flex; align-items:center; justify-content:center; padding: 40px 24px;">
    <div class="form-card slide-up" style="max-width:460px;width:100%;">

        <div class="form-card-header">
            <div class="form-card-icon">🐾</div>
            <h2>Welcome Back!</h2>
            <p>Login to your PetAdopt account</p>
        </div>

        <div class="form-card-body">

            <?php if (isset($_SESSION['error'])): ?>
                <div class="alert alert-error" data-autodismiss>
                    <span>❌</span>
                    <span><?= htmlspecialchars($_SESSION['error']) ?></span>
                </div>
                <?php unset($_SESSION['error']); ?>
            <?php endif; ?>

            <form action="actions/login-action.php" method="POST" id="loginForm">

                <div class="form-group">
                    <label class="form-label" for="email">📧 Email Address</label>
                    <div class="form-control-icon">
                        <input 
                            type="email" 
                            id="email" 
                            name="email" 
                            class="form-control"
                            placeholder="you@example.com"
                            required
                            autocomplete="email"
                        >
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="password">🔒 Password</label>
                    <div class="form-control-icon" style="position:relative;">
                        <input 
                            type="password" 
                            id="password" 
                            name="password" 
                            class="form-control"
                            placeholder="Enter your password"
                            required
                            autocomplete="current-password"
                        >
                        <button type="button" 
                                onclick="togglePwd('password','eyeIcon')"
                                style="position:absolute;right:14px;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;color:var(--mid);font-size:1.1rem;"
                                id="eyeIcon">👁️</button>
                    </div>
                </div>

                <div style="background:rgba(245,158,11,0.06);border:1px solid rgba(245,158,11,0.15);border-radius:var(--radius-md);padding:12px 16px;margin-bottom:20px;font-size:0.82rem;color:var(--mid);">
                    💡 <strong style="color:var(--primary-dark);">Admin:</strong> admin@petadopt.com / password
                </div>

                <button type="submit" class="btn btn-primary btn-full btn-lg" id="loginBtn">
                    🔐 Login to Account
                </button>

                <p style="text-align:center;margin-top:20px;font-size:0.9rem;color:var(--mid);">
                    Don't have an account? 
                    <a href="register.php" style="color:var(--primary);font-weight:600;">Register Free →</a>
                </p>
            </form>
        </div>
    </div>
</div>

<script src="assets/js/main.js"></script>
<script>
function togglePwd(inputId, btnId) {
    const input = document.getElementById(inputId);
    const btn   = document.getElementById(btnId);
    if (input.type === 'password') {
        input.type = 'text';
        btn.textContent = '🙈';
    } else {
        input.type = 'password';
        btn.textContent = '👁️';
    }
}

document.getElementById('loginForm').addEventListener('submit', function() {
    const btn = document.getElementById('loginBtn');
    btn.innerHTML = '<div class="spinner"></div> Logging in...';
    btn.disabled = true;
});
</script>
</body>
</html>
