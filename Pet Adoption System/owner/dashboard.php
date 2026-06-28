<?php
require_once '../config/db.php';
requireRole('Pet_Owner');

$owner_id = $_SESSION['user_id'];

// Stats
$total_pets  = $conn->query("SELECT COUNT(*) as c FROM tbl_pets WHERE owner_id = $owner_id")->fetch_assoc()['c'];
$avail_pets  = $conn->query("SELECT COUNT(*) as c FROM tbl_pets WHERE owner_id = $owner_id AND status='Available'")->fetch_assoc()['c'];
$adopted_pets = $conn->query("SELECT COUNT(*) as c FROM tbl_pets WHERE owner_id = $owner_id AND status='Adopted'")->fetch_assoc()['c'];

// Total unlocks on my pets
$stmt = $conn->prepare("
    SELECT COUNT(*) as c 
    FROM tbl_contact_unlocks cu 
    JOIN tbl_pets p ON cu.pet_id = p.pet_id 
    WHERE p.owner_id = ?
");
$stmt->bind_param("i", $owner_id);
$stmt->execute();
$total_unlocks = $stmt->get_result()->fetch_assoc()['c'];
$stmt->close();

// Unread messages count
$stmt = $conn->prepare("
    SELECT COUNT(*) as c 
    FROM tbl_chats c 
    JOIN tbl_pets p ON c.pet_id = p.pet_id 
    WHERE p.owner_id = ? AND c.receiver_id = ? AND c.is_read = 0
");
$stmt->bind_param("ii", $owner_id, $owner_id);
$stmt->execute();
$unread = $stmt->get_result()->fetch_assoc()['c'];
$stmt->close();

// Recent pets
$stmt = $conn->prepare("SELECT * FROM tbl_pets WHERE owner_id = ? ORDER BY created_at DESC LIMIT 5");
$stmt->bind_param("i", $owner_id);
$stmt->execute();
$recent_pets = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Recent unlock activity
$stmt = $conn->prepare("
    SELECT cu.*, p.pet_name, u.full_name as adopter_name
    FROM tbl_contact_unlocks cu
    JOIN tbl_pets p ON cu.pet_id = p.pet_id
    JOIN tbl_users u ON cu.adopter_id = u.user_id
    WHERE p.owner_id = ?
    ORDER BY cu.unlock_date DESC
    LIMIT 5
");
$stmt->bind_param("i", $owner_id);
$stmt->execute();
$recent_unlocks = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Owner Dashboard — PetAdopt</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<?php include '../includes/navbar.php'; ?>

<?php if (isset($_SESSION['success'])): ?>
<div class="alert alert-success fade-in" data-autodismiss style="max-width:1280px;margin:16px auto 0;padding:14px 24px;border-radius:12px;">
    ✅ <?= htmlspecialchars($_SESSION['success']) ?> <?php unset($_SESSION['success']); ?>
</div>
<?php endif; ?>

<div class="dashboard-layout">
    <!-- Sidebar -->
    <aside class="sidebar">
        <div class="sidebar-title">Menu</div>
        <a href="dashboard.php" class="sidebar-link active">
            <span class="icon">📊</span> Dashboard
        </a>
        <a href="add-pet.php" class="sidebar-link">
            <span class="icon">➕</span> Add New Pet
        </a>
        <a href="manage-pets.php" class="sidebar-link">
            <span class="icon">🐾</span> My Pets
        </a>
        <a href="inbox.php" class="sidebar-link">
            <span class="icon">💬</span> Inbox
            <?php if ($unread > 0): ?>
                <span class="sidebar-badge"><?= $unread ?></span>
            <?php endif; ?>
        </a>
        <div class="sidebar-title">Account</div>
        <a href="../wallet.php" class="sidebar-link">
            <span class="icon">💰</span> Wallet
        </a>
        <a href="../actions/logout.php" class="sidebar-link" style="color:rgba(252,165,165,0.8);">
            <span class="icon">🚪</span> Logout
        </a>
    </aside>

    <!-- Main Content -->
    <main class="dashboard-content">
        <!-- Welcome Banner -->
        <div style="background:var(--gradient-hero);border-radius:var(--radius-xl);padding:28px 32px;margin-bottom:28px;position:relative;overflow:hidden;" class="fade-in">
            <div style="position:absolute;top:-20px;right:-20px;width:150px;height:150px;border-radius:50%;background:rgba(245,158,11,0.08);"></div>
            <div style="position:relative;">
                <div style="color:rgba(255,255,255,0.5);font-size:0.85rem;margin-bottom:4px;">Welcome back,</div>
                <h2 style="color:white;font-family:var(--font-display);font-size:1.8rem;font-weight:800;margin-bottom:6px;">
                    <?= htmlspecialchars($_SESSION['full_name']) ?> 🏠
                </h2>
                <p style="color:rgba(255,255,255,0.5);font-size:0.9rem;margin-bottom:20px;">Manage your pet listings and connect with adopters</p>
                <a href="add-pet.php" class="btn btn-primary">➕ Add New Pet</a>
            </div>
        </div>

        <!-- Stats Grid -->
        <div class="stats-grid stagger">
            <div class="stat-card amber">
                <div class="stat-icon amber">🐾</div>
                <div class="stat-info">
                    <div class="num"><?= $total_pets ?></div>
                    <div class="label">Total Pets</div>
                </div>
            </div>
            <div class="stat-card teal">
                <div class="stat-icon teal">✅</div>
                <div class="stat-info">
                    <div class="num"><?= $avail_pets ?></div>
                    <div class="label">Available</div>
                </div>
            </div>
            <div class="stat-card pink">
                <div class="stat-icon pink">🏠</div>
                <div class="stat-info">
                    <div class="num"><?= $adopted_pets ?></div>
                    <div class="label">Adopted</div>
                </div>
            </div>
            <div class="stat-card blue">
                <div class="stat-icon blue">🔓</div>
                <div class="stat-info">
                    <div class="num"><?= $total_unlocks ?></div>
                    <div class="label">Interested</div>
                </div>
            </div>
        </div>

        <div style="display:grid;grid-template-columns:1fr 1fr;gap:24px;margin-top:24px;">

            <!-- Recent Pets -->
            <div class="table-container fade-in">
                <div class="table-header">
                    <div class="table-title">🐾 My Recent Pets</div>
                    <a href="manage-pets.php" class="btn btn-outline-primary btn-sm">View All</a>
                </div>
                <?php if (empty($recent_pets)): ?>
                    <div class="empty-state" style="padding:40px;">
                        <div class="icon">🐾</div>
                        <h3>No Pets Listed</h3>
                        <p>Start by listing your first pet!</p>
                        <a href="add-pet.php" class="btn btn-primary btn-sm">Add Pet</a>
                    </div>
                <?php else: ?>
                    <table>
                        <thead><tr><th>Pet</th><th>City</th><th>Status</th></tr></thead>
                        <tbody>
                            <?php foreach ($recent_pets as $p): ?>
                                <tr>
                                    <td>
                                        <div style="display:flex;align-items:center;gap:10px;">
                                            <img src="../<?= htmlspecialchars($p['pet_image']) ?>"
                                                 style="width:36px;height:36px;border-radius:8px;object-fit:cover;"
                                                 onerror="this.src='https://placehold.co/36x36/1E293B/F59E0B?text=🐾'"
                                                 alt="">
                                            <div>
                                                <div style="font-weight:600;font-size:0.9rem;"><?= htmlspecialchars($p['pet_name']) ?></div>
                                                <div style="font-size:0.75rem;color:var(--mid);"><?= htmlspecialchars($p['breed']) ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td style="color:var(--mid);font-size:0.85rem;">📍 <?= htmlspecialchars($p['city_name']) ?></td>
                                    <td><span class="badge <?= $p['status'] === 'Available' ? 'badge-green' : 'badge-gray' ?>"><?= $p['status'] ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>

            <!-- Recent Interest -->
            <div class="table-container fade-in">
                <div class="table-header">
                    <div class="table-title">🔓 Recent Interest</div>
                    <a href="inbox.php" class="btn btn-outline-primary btn-sm">
                        Inbox <?php if($unread > 0): ?><span class="sidebar-badge"><?= $unread ?></span><?php endif; ?>
                    </a>
                </div>
                <?php if (empty($recent_unlocks)): ?>
                    <div class="empty-state" style="padding:40px;">
                        <div class="icon">🔔</div>
                        <h3>No Interest Yet</h3>
                        <p>Adopters will appear here when they unlock your pet's contact.</p>
                    </div>
                <?php else: ?>
                    <table>
                        <thead><tr><th>Adopter</th><th>For Pet</th><th>When</th></tr></thead>
                        <tbody>
                            <?php foreach ($recent_unlocks as $u): ?>
                                <tr>
                                    <td>
                                        <div style="display:flex;align-items:center;gap:8px;">
                                            <div style="width:32px;height:32px;border-radius:50%;background:var(--gradient-amber);display:flex;align-items:center;justify-content:center;font-weight:700;font-size:0.85rem;color:white;">
                                                <?= strtoupper(substr($u['adopter_name'],0,1)) ?>
                                            </div>
                                            <div style="font-size:0.875rem;font-weight:600;"><?= htmlspecialchars($u['adopter_name']) ?></div>
                                        </div>
                                    </td>
                                    <td style="color:var(--mid);font-size:0.85rem;"><?= htmlspecialchars($u['pet_name']) ?></td>
                                    <td style="color:var(--mid);font-size:0.8rem;"><?= timeAgo($u['unlock_date']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>
    </main>
</div>

<?php include '../includes/footer.php'; ?>
<script src="../assets/js/main.js"></script>
</body>
</html>
