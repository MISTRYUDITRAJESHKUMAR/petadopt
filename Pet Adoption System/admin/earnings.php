<?php
require_once '../config/db.php';
requireRole('Admin');

// Filters
$filter_date = $_GET['date'] ?? '';
$filter_pet  = intval($_GET['pet_id'] ?? 0);

// Build query
$where = "1=1";
$params = [];
$types  = '';

if ($filter_date === 'today') {
    $where .= " AND DATE(cu.unlock_date) = CURDATE()";
} elseif ($filter_date === 'week') {
    $where .= " AND cu.unlock_date >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
} elseif ($filter_date === 'month') {
    $where .= " AND cu.unlock_date >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
}

if ($filter_pet) {
    $where .= " AND cu.pet_id = ?";
    $params[] = $filter_pet;
    $types .= 'i';
}

$sql = "
    SELECT 
        cu.*,
        u.full_name as adopter_name, u.email as adopter_email, u.phone_no as adopter_phone,
        p.pet_name, p.breed, p.city_name,
        o.full_name as owner_name, o.phone_no as owner_phone
    FROM tbl_contact_unlocks cu
    JOIN tbl_users u ON cu.adopter_id = u.user_id
    JOIN tbl_pets p ON cu.pet_id = p.pet_id
    JOIN tbl_users o ON p.owner_id = o.user_id
    WHERE $where
    ORDER BY cu.unlock_date DESC
";

if (!empty($params)) {
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $records = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
} else {
    $records = $conn->query($sql)->fetch_all(MYSQLI_ASSOC);
}

// Summary stats
$total_earnings = array_sum(array_column($records, 'fee_deducted'));
$total_records  = count($records);

// All pets for filter dropdown
$all_pets = $conn->query("SELECT pet_id, pet_name FROM tbl_pets ORDER BY pet_name")->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Earnings Report — PetAdopt Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<?php include '../includes/navbar.php'; ?>

<div class="dashboard-layout">
    <aside class="sidebar">
        <div class="sidebar-title">Admin Panel</div>
        <a href="dashboard.php" class="sidebar-link"><span class="icon">📊</span> Dashboard</a>
        <a href="earnings.php" class="sidebar-link active"><span class="icon">💰</span> Earnings Report</a>
        <div class="sidebar-title">Quick Links</div>
        <a href="../index.php" class="sidebar-link"><span class="icon">🏠</span> View Website</a>
        <a href="../actions/logout.php" class="sidebar-link" style="color:rgba(252,165,165,0.8);">
            <span class="icon">🚪</span> Logout
        </a>
    </aside>

    <main class="dashboard-content">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:24px;flex-wrap:wrap;gap:12px;">
            <div>
                <h1 style="font-family:var(--font-display);font-size:1.8rem;font-weight:800;color:var(--dark);">💰 Earnings Report</h1>
                <p style="color:var(--mid);">All ₹1 contact unlock transactions</p>
            </div>
            <a href="dashboard.php" class="btn btn-outline-primary btn-sm">← Back to Dashboard</a>
        </div>

        <!-- Summary Cards -->
        <div class="stats-grid stagger" style="margin-bottom:24px;">
            <div class="stat-card amber">
                <div class="stat-icon amber">💰</div>
                <div class="stat-info">
                    <div class="num"><?= formatCurrency($total_earnings) ?></div>
                    <div class="label"><?= $filter_date ? ucfirst($filter_date) : 'All Time' ?> Earnings</div>
                </div>
            </div>
            <div class="stat-card teal">
                <div class="stat-icon teal">🔓</div>
                <div class="stat-info">
                    <div class="num"><?= $total_records ?></div>
                    <div class="label">Total Unlocks</div>
                </div>
            </div>
            <div class="stat-card pink">
                <div class="stat-icon pink">📈</div>
                <div class="stat-info">
                    <div class="num"><?= formatCurrency(1) ?></div>
                    <div class="label">Per Unlock Fee</div>
                </div>
            </div>
        </div>

        <!-- Filters -->
        <form method="GET" style="margin-bottom:20px;">
            <div class="filters-bar">
                <div class="filter-group">
                    <label>Date Range</label>
                    <select name="date" class="filter-select" onchange="this.form.submit()">
                        <option value="" <?= !$filter_date ? 'selected' : '' ?>>All Time</option>
                        <option value="today" <?= $filter_date==='today' ? 'selected' : '' ?>>Today</option>
                        <option value="week" <?= $filter_date==='week' ? 'selected' : '' ?>>Last 7 Days</option>
                        <option value="month" <?= $filter_date==='month' ? 'selected' : '' ?>>Last 30 Days</option>
                    </select>
                </div>
                <div class="filter-group">
                    <label>Filter by Pet</label>
                    <select name="pet_id" class="filter-select" onchange="this.form.submit()">
                        <option value="">All Pets</option>
                        <?php foreach ($all_pets as $p): ?>
                            <option value="<?= $p['pet_id'] ?>" <?= $filter_pet == $p['pet_id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($p['pet_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php if ($filter_date || $filter_pet): ?>
                    <a href="earnings.php" class="btn btn-outline-primary btn-sm">Clear Filters ✕</a>
                <?php endif; ?>
            </div>
        </form>

        <!-- Earnings Table -->
        <div class="table-container fade-in">
            <div class="table-header">
                <div class="table-title">📋 Unlock Transactions</div>
                <span class="badge badge-amber"><?= $total_records ?> records &nbsp;|&nbsp; Total: <?= formatCurrency($total_earnings) ?></span>
            </div>

            <?php if (empty($records)): ?>
                <div class="empty-state" style="padding:80px;">
                    <div class="icon">💰</div>
                    <h3>No Earnings Yet</h3>
                    <p>Earnings will appear here when adopters pay ₹5 to unlock pet contacts.</p>
                </div>
            <?php else: ?>
                <div style="overflow-x:auto;">
                    <table>
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Date & Time</th>
                                <th>Adopter</th>
                                <th>Pet</th>
                                <th>Owner</th>
                                <th>City</th>
                                <th>Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($records as $i => $r): ?>
                                <tr>
                                    <td style="color:var(--mid);font-size:0.8rem;"><?= $i + 1 ?></td>
                                    <td>
                                        <div style="font-weight:500;font-size:0.875rem;"><?= date('d M Y', strtotime($r['unlock_date'])) ?></div>
                                        <div style="font-size:0.75rem;color:var(--mid);"><?= date('h:i A', strtotime($r['unlock_date'])) ?></div>
                                    </td>
                                    <td>
                                        <div style="display:flex;align-items:center;gap:8px;">
                                            <div style="width:30px;height:30px;border-radius:50%;background:var(--gradient-teal);display:flex;align-items:center;justify-content:center;font-weight:700;font-size:0.8rem;color:white;flex-shrink:0;">
                                                <?= strtoupper(substr($r['adopter_name'],0,1)) ?>
                                            </div>
                                            <div>
                                                <div style="font-weight:600;font-size:0.85rem;"><?= htmlspecialchars($r['adopter_name']) ?></div>
                                                <div style="font-size:0.72rem;color:var(--mid);"><?= htmlspecialchars($r['adopter_email']) ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <div style="font-weight:600;font-size:0.875rem;"><?= htmlspecialchars($r['pet_name']) ?></div>
                                        <div style="font-size:0.72rem;color:var(--mid);"><?= htmlspecialchars($r['breed']) ?></div>
                                    </td>
                                    <td style="font-size:0.875rem;font-weight:500;"><?= htmlspecialchars($r['owner_name']) ?></td>
                                    <td style="color:var(--mid);font-size:0.85rem;">📍 <?= htmlspecialchars($r['city_name']) ?></td>
                                    <td>
                                        <span style="font-weight:800;color:var(--success);font-size:1rem;font-family:var(--font-display);">
                                            +<?= formatCurrency($r['fee_deducted']) ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr style="background:var(--lighter);">
                                <td colspan="6" style="padding:14px 20px;font-weight:700;color:var(--dark);">Total Earnings</td>
                                <td style="padding:14px 20px;font-weight:800;color:var(--success);font-size:1.1rem;font-family:var(--font-display);">
                                    <?= formatCurrency($total_earnings) ?>
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            <?php endif; ?>
        </div>

    </main>
</div>

<?php include '../includes/footer.php'; ?>
<script src="../assets/js/main.js"></script>
</body>
</html>
