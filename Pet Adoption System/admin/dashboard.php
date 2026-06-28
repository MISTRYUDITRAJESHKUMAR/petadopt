<?php
require_once '../config/db.php';
requireRole('Admin');

// Stats
$total_pets    = $conn->query("SELECT COUNT(*) as c FROM tbl_pets")->fetch_assoc()['c'];
$avail_pets    = $conn->query("SELECT COUNT(*) as c FROM tbl_pets WHERE status='Available'")->fetch_assoc()['c'];
$adopted_pets  = $conn->query("SELECT COUNT(*) as c FROM tbl_pets WHERE status='Adopted'")->fetch_assoc()['c'];
$total_users   = $conn->query("SELECT COUNT(*) as c FROM tbl_users WHERE role != 'Admin'")->fetch_assoc()['c'];
$total_adopters = $conn->query("SELECT COUNT(*) as c FROM tbl_users WHERE role='Adopter'")->fetch_assoc()['c'];
$total_owners  = $conn->query("SELECT COUNT(*) as c FROM tbl_users WHERE role='Pet_Owner'")->fetch_assoc()['c'];
$total_unlocks = $conn->query("SELECT COUNT(*) as c FROM tbl_contact_unlocks")->fetch_assoc()['c'];
$total_earnings = $conn->query("SELECT COALESCE(SUM(fee_deducted),0) as e FROM tbl_contact_unlocks")->fetch_assoc()['e'];
$total_messages = $conn->query("SELECT COUNT(*) as c FROM tbl_chats")->fetch_assoc()['c'];

// Recent registrations
$recent_users = $conn->query("SELECT * FROM tbl_users WHERE role != 'Admin' ORDER BY created_at DESC LIMIT 5")->fetch_all(MYSQLI_ASSOC);

// Recent pets
$recent_pets = $conn->query("
    SELECT p.*, u.full_name as owner_name 
    FROM tbl_pets p 
    JOIN tbl_users u ON p.owner_id = u.user_id 
    ORDER BY p.created_at DESC LIMIT 5
")->fetch_all(MYSQLI_ASSOC);

// Monthly earnings (last 6 months)
$monthly = $conn->query("
    SELECT DATE_FORMAT(unlock_date, '%b %Y') as month, COUNT(*) as txns, SUM(fee_deducted) as amount
    FROM tbl_contact_unlocks
    WHERE unlock_date >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
    GROUP BY DATE_FORMAT(unlock_date, '%Y-%m')
    ORDER BY MIN(unlock_date) ASC
")->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard — PetAdopt</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<?php include '../includes/navbar.php'; ?>

<div class="dashboard-layout">
    <!-- Admin Sidebar -->
    <aside class="sidebar">
        <div class="sidebar-title">Admin Panel</div>
        <a href="dashboard.php" class="sidebar-link active"><span class="icon">📊</span> Dashboard</a>
        <a href="earnings.php" class="sidebar-link"><span class="icon">💰</span> Earnings Report</a>
        <div class="sidebar-title">Quick Links</div>
        <a href="../index.php" class="sidebar-link"><span class="icon">🏠</span> View Website</a>
        <a href="../actions/logout.php" class="sidebar-link" style="color:rgba(252,165,165,0.8);">
            <span class="icon">🚪</span> Logout
        </a>
    </aside>

    <!-- Admin Main Content -->
    <main class="dashboard-content">

        <!-- Welcome -->
        <div style="background:var(--gradient-hero);border-radius:var(--radius-xl);padding:28px 32px;margin-bottom:28px;position:relative;overflow:hidden;" class="fade-in">
            <div style="position:absolute;top:-30px;right:-30px;width:180px;height:180px;border-radius:50%;background:rgba(245,158,11,0.06);"></div>
            <div style="position:relative;">
                <div style="color:rgba(255,255,255,0.5);font-size:0.85rem;margin-bottom:4px;">Admin Panel</div>
                <h2 style="color:white;font-family:var(--font-display);font-size:1.8rem;font-weight:800;margin-bottom:6px;">
                    Welcome, <?= htmlspecialchars($_SESSION['full_name']) ?> 👑
                </h2>
                <p style="color:rgba(255,255,255,0.5);font-size:0.9rem;margin-bottom:0;">
                    Platform overview — <?= date('l, d F Y') ?>
                </p>
            </div>
        </div>

        <!-- Primary Stats -->
        <div class="stats-grid stagger">
            <div class="stat-card amber">
                <div class="stat-icon amber">🐾</div>
                <div class="stat-info">
                    <div class="num"><?= $total_pets ?></div>
                    <div class="label">Total Pets</div>
                </div>
            </div>
            <div class="stat-card teal">
                <div class="stat-icon teal">👥</div>
                <div class="stat-info">
                    <div class="num"><?= $total_users ?></div>
                    <div class="label">Total Users</div>
                </div>
            </div>
            <div class="stat-card pink">
                <div class="stat-icon pink">🔓</div>
                <div class="stat-info">
                    <div class="num"><?= $total_unlocks ?></div>
                    <div class="label">Total Unlocks</div>
                </div>
            </div>
            <div class="stat-card blue">
                <div class="stat-icon blue">💰</div>
                <div class="stat-info">
                    <div class="num"><?= formatCurrency($total_earnings) ?></div>
                    <div class="label">Total Earnings</div>
                </div>
            </div>
        </div>

        <!-- Secondary Stats -->
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:16px;margin-top:16px;margin-bottom:28px;" class="stagger">
            <?php
            $mini_stats = [
                ['✅', 'Available Pets', $avail_pets, '#10B981'],
                ['🏠', 'Adopted Pets', $adopted_pets, '#6366F1'],
                ['🙋', 'Adopters', $total_adopters, '#F59E0B'],
                ['👤', 'Pet Owners', $total_owners, '#0D9488'],
                ['💬', 'Messages', $total_messages, '#EC4899'],
            ];
            foreach ($mini_stats as $s): ?>
                <div style="background:white;border-radius:var(--radius-md);padding:16px;text-align:center;box-shadow:var(--shadow-sm);border:1px solid rgba(0,0,0,0.04);">
                    <div style="font-size:1.6rem;margin-bottom:6px;"><?= $s[0] ?></div>
                    <div style="font-family:var(--font-display);font-size:1.4rem;font-weight:800;color:<?= $s[3] ?>;"><?= $s[2] ?></div>
                    <div style="font-size:0.72rem;color:var(--mid);font-weight:600;text-transform:uppercase;letter-spacing:0.5px;"><?= $s[1] ?></div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Earnings Overview -->
        <?php if (!empty($monthly)): ?>
        <div class="card fade-in" style="margin-bottom:24px;">
            <div class="card-header">
                <span style="font-size:1.3rem;">📈</span>
                <div>
                    <div style="font-family:var(--font-display);font-weight:700;">Monthly Earnings</div>
                    <div style="font-size:0.8rem;color:var(--mid);">Last 6 months</div>
                </div>
            </div>
            <div class="card-body">
                <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(120px,1fr));gap:16px;">
                    <?php foreach ($monthly as $m): ?>
                        <div style="text-align:center;padding:16px;background:var(--lighter);border-radius:var(--radius-md);border:1px solid var(--light);">
                            <div style="font-size:0.75rem;font-weight:700;color:var(--mid);margin-bottom:8px;"><?= $m['month'] ?></div>
                            <div style="font-family:var(--font-display);font-size:1.3rem;font-weight:800;color:var(--primary);"><?= formatCurrency($m['amount']) ?></div>
                            <div style="font-size:0.75rem;color:var(--mid);margin-top:4px;"><?= $m['txns'] ?> unlock<?= $m['txns'] != 1 ? 's' : '' ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Tables Row -->
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:24px;">

            <!-- Recent Users -->
            <div class="table-container fade-in">
                <div class="table-header">
                    <div class="table-title">👥 Recent Users</div>
                </div>
                <?php if (empty($recent_users)): ?>
                    <div class="empty-state" style="padding:40px;"><p>No users yet.</p></div>
                <?php else: ?>
                    <table>
                        <thead><tr><th>Name</th><th>Role</th><th>Joined</th></tr></thead>
                        <tbody>
                            <?php foreach ($recent_users as $u): ?>
                                <tr>
                                    <td>
                                        <div style="display:flex;align-items:center;gap:8px;">
                                            <div style="width:32px;height:32px;border-radius:50%;background:var(--gradient-amber);display:flex;align-items:center;justify-content:center;font-weight:700;font-size:0.85rem;color:white;">
                                                <?= strtoupper(substr($u['full_name'],0,1)) ?>
                                            </div>
                                            <div>
                                                <div style="font-weight:600;font-size:0.875rem;"><?= htmlspecialchars($u['full_name']) ?></div>
                                                <div style="font-size:0.72rem;color:var(--mid);"><?= htmlspecialchars($u['email']) ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge <?= $u['role']==='Adopter'?'badge-teal':'badge-amber' ?>">
                                            <?= $u['role'] ?>
                                        </span>
                                    </td>
                                    <td style="color:var(--mid);font-size:0.8rem;"><?= date('d M', strtotime($u['created_at'])) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>

            <!-- Recent Pets -->
            <div class="table-container fade-in">
                <div class="table-header">
                    <div class="table-title">🐾 Recent Pets</div>
                </div>
                <?php if (empty($recent_pets)): ?>
                    <div class="empty-state" style="padding:40px;"><p>No pets listed yet.</p></div>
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
                                                 onerror="this.src='https://placehold.co/36x36/1E293B/F59E0B?text=🐾'" alt="">
                                            <div>
                                                <div style="font-weight:600;font-size:0.875rem;"><?= htmlspecialchars($p['pet_name']) ?></div>
                                                <div style="font-size:0.72rem;color:var(--mid);"><?= htmlspecialchars($p['breed']) ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td style="color:var(--mid);font-size:0.85rem;">📍 <?= htmlspecialchars($p['city_name']) ?></td>
                                    <td><span class="badge <?= $p['status']==='Available'?'badge-green':'badge-gray' ?>"><?= $p['status'] ?></span></td>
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
