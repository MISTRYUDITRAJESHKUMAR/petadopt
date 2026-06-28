<?php
// ============================================
// SHARED NAVBAR INCLUDE
// Auto-detects depth from BASE_URL
// ============================================

$current_page = basename($_SERVER['PHP_SELF']);
$current_dir  = basename(dirname($_SERVER['PHP_SELF']));

$is_owner   = isLoggedIn() && $_SESSION['role'] === 'Pet_Owner';
$is_admin   = isLoggedIn() && $_SESSION['role'] === 'Admin';
$is_adopter = isLoggedIn() && $_SESSION['role'] === 'Adopter';

$base = BASE_URL;
?>
<style>
#navDropdown { display: none; }
#navDropdown.open { display: block !important; }
</style>
<nav class="navbar">
    <div class="nav-container">
        <a href="<?= $base ?>index.php" class="nav-logo">
            <div class="logo-icon">🐾</div>
            Pet<span>Adopt</span>
        </a>

        <div class="nav-links">
            <a href="<?= $base ?>index.php" class="<?= ($current_page == 'index.php' && $current_dir !== 'owner' && $current_dir !== 'admin') ? 'active' : '' ?>">🏠 Home</a>
            <?php if ($is_owner): ?>
                <a href="<?= $base ?>owner/dashboard.php" class="<?= ($current_page == 'dashboard.php' && $current_dir === 'owner') ? 'active' : '' ?>">📊 Dashboard</a>
                <a href="<?= $base ?>owner/add-pet.php" class="<?= $current_page == 'add-pet.php' ? 'active' : '' ?>">➕ Add Pet</a>
                <a href="<?= $base ?>owner/manage-pets.php" class="<?= $current_page == 'manage-pets.php' ? 'active' : '' ?>">🐾 My Pets</a>
                <a href="<?= $base ?>owner/inbox.php" class="<?= $current_page == 'inbox.php' ? 'active' : '' ?>">💬 Inbox</a>
            <?php elseif ($is_admin): ?>
                <a href="<?= $base ?>admin/dashboard.php" class="<?= ($current_page == 'dashboard.php' && $current_dir === 'admin') ? 'active' : '' ?>">📊 Dashboard</a>
                <a href="<?= $base ?>admin/earnings.php" class="<?= $current_page == 'earnings.php' ? 'active' : '' ?>">💰 Earnings</a>
            <?php else: ?>
                <a href="<?= $base ?>index.php">🐶 Browse Pets</a>
                <?php if (isLoggedIn()): ?>
                    <a href="<?= $base ?>wallet.php" class="<?= $current_page == 'wallet.php' ? 'active' : '' ?>">💳 Wallet</a>
                <?php endif; ?>
            <?php endif; ?>
        </div>

        <div class="nav-actions">
            <?php if (isLoggedIn()): ?>
                <?php if ($is_adopter || $is_owner): ?>
                    <a href="<?= $base ?>wallet.php" class="nav-wallet" style="text-decoration:none;">
                        💰 <?= formatCurrency($_SESSION['wallet_balance'] ?? 0) ?>
                    </a>
                <?php endif; ?>
                <div style="position:relative;">
                    <div class="nav-user-btn" id="navUserBtn">
                        <div class="nav-avatar"><?= strtoupper(substr($_SESSION['full_name'], 0, 1)) ?></div>
                        <?= htmlspecialchars(explode(' ', $_SESSION['full_name'])[0]) ?>
                        <span>▾</span>
                    </div>
                    <div id="navDropdown" style="position:absolute;top:calc(100% + 8px);right:0;background:var(--dark-2);border:1px solid rgba(255,255,255,0.1);border-radius:var(--radius-md);padding:8px;min-width:200px;z-index:1001;box-shadow:0 10px 40px rgba(0,0,0,0.3);">
                        <div style="padding:10px 12px 8px;border-bottom:1px solid rgba(255,255,255,0.08);margin-bottom:4px;">
                            <div style="font-size:0.7rem;color:rgba(255,255,255,0.35);font-weight:700;text-transform:uppercase;letter-spacing:1px;"><?= $_SESSION['role'] ?></div>
                            <div style="color:white;font-weight:600;font-size:0.9rem;margin-top:2px;"><?= htmlspecialchars($_SESSION['full_name']) ?></div>
                            <div style="font-size:0.75rem;color:rgba(255,255,255,0.35);margin-top:1px;"><?= htmlspecialchars($_SESSION['email']) ?></div>
                        </div>
                        <?php if ($is_owner): ?>
                            <a href="<?= $base ?>owner/dashboard.php" class="dropdown-item">📊 My Dashboard</a>
                            <a href="<?= $base ?>owner/manage-pets.php" class="dropdown-item">🐾 My Pets</a>
                            <a href="<?= $base ?>owner/inbox.php" class="dropdown-item">💬 Inbox</a>
                        <?php elseif ($is_admin): ?>
                            <a href="<?= $base ?>admin/dashboard.php" class="dropdown-item">📊 Admin Panel</a>
                            <a href="<?= $base ?>admin/earnings.php" class="dropdown-item">💰 Earnings</a>
                        <?php else: ?>
                            <a href="<?= $base ?>wallet.php" class="dropdown-item">💰 My Wallet</a>
                        <?php endif; ?>
                        <div style="border-top:1px solid rgba(255,255,255,0.08);margin-top:4px;padding-top:4px;">
                            <a href="<?= $base ?>actions/logout.php" class="dropdown-item" style="color:#FCA5A5;">🚪 Logout</a>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <a href="<?= $base ?>login.php" class="btn btn-outline btn-sm">Login</a>
                <a href="<?= $base ?>register.php" class="btn btn-primary btn-sm">Register</a>
            <?php endif; ?>

            <div class="hamburger" id="hamburger">
                <span></span><span></span><span></span>
            </div>
        </div>
    </div>
</nav>

<!-- Mobile Navigation -->
<div class="mobile-nav" id="mobileNav">
    <a href="<?= $base ?>index.php">🏠 Home</a>
    <?php if ($is_owner): ?>
        <a href="<?= $base ?>owner/dashboard.php">📊 Dashboard</a>
        <a href="<?= $base ?>owner/add-pet.php">➕ Add Pet</a>
        <a href="<?= $base ?>owner/manage-pets.php">🐾 My Pets</a>
        <a href="<?= $base ?>owner/inbox.php">💬 Inbox</a>
    <?php elseif ($is_admin): ?>
        <a href="<?= $base ?>admin/dashboard.php">📊 Dashboard</a>
        <a href="<?= $base ?>admin/earnings.php">💰 Earnings</a>
    <?php else: ?>
        <?php if (isLoggedIn()): ?>
            <a href="<?= $base ?>wallet.php">💳 Wallet</a>
        <?php else: ?>
            <a href="<?= $base ?>login.php">🔐 Login</a>
            <a href="<?= $base ?>register.php">📝 Register Free</a>
        <?php endif; ?>
    <?php endif; ?>
    <?php if (isLoggedIn()): ?>
        <a href="<?= $base ?>actions/logout.php" style="color:#FCA5A5;">🚪 Logout</a>
    <?php endif; ?>
</div>

<style>
.dropdown-item {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 9px 12px;
    border-radius: 8px;
    color: rgba(255,255,255,0.72);
    font-size: 0.875rem;
    text-decoration: none;
    transition: background 0.15s;
}
.dropdown-item:hover {
    background: rgba(255,255,255,0.07);
    color: white;
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const btn  = document.getElementById('navUserBtn');
    const drop = document.getElementById('navDropdown');
    if (btn && drop) {
        btn.addEventListener('click', function(e) {
            e.stopPropagation();
            drop.classList.toggle('open');
        });
        document.addEventListener('click', function() {
            drop.classList.remove('open');
        });
        drop.addEventListener('click', function(e) {
            e.stopPropagation();
        });
    }
});
</script>
