<?php
require_once '../config/db.php';
requireRole('Pet_Owner');

$owner_id = $_SESSION['user_id'];

// Handle delete
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $del_id = intval($_GET['delete']);
    $stmt = $conn->prepare("DELETE FROM tbl_pets WHERE pet_id = ? AND owner_id = ?");
    $stmt->bind_param("ii", $del_id, $owner_id);
    if ($stmt->execute() && $stmt->affected_rows > 0) {
        $_SESSION['success'] = 'Pet deleted successfully.';
    } else {
        $_SESSION['error'] = 'Could not delete this pet.';
    }
    $stmt->close();
    header('Location: manage-pets.php');
    exit;
}

// Get all pets
$stmt = $conn->prepare("
    SELECT p.*, 
        (SELECT COUNT(*) FROM tbl_contact_unlocks cu WHERE cu.pet_id = p.pet_id) as unlock_count,
        (SELECT COUNT(*) FROM tbl_chats c WHERE c.pet_id = p.pet_id AND c.receiver_id = ?) as msg_count
    FROM tbl_pets p
    WHERE p.owner_id = ?
    ORDER BY p.created_at DESC
");
$stmt->bind_param("ii", $owner_id, $owner_id);
$stmt->execute();
$pets = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Pets — PetAdopt</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<?php include '../includes/navbar.php'; ?>

<div class="dashboard-layout">
    <aside class="sidebar">
        <div class="sidebar-title">Menu</div>
        <a href="dashboard.php" class="sidebar-link"><span class="icon">📊</span> Dashboard</a>
        <a href="add-pet.php" class="sidebar-link"><span class="icon">➕</span> Add New Pet</a>
        <a href="manage-pets.php" class="sidebar-link active"><span class="icon">🐾</span> My Pets</a>
        <a href="inbox.php" class="sidebar-link"><span class="icon">💬</span> Inbox</a>
        <div class="sidebar-title">Account</div>
        <a href="../wallet.php" class="sidebar-link"><span class="icon">💰</span> Wallet</a>
        <a href="../actions/logout.php" class="sidebar-link" style="color:rgba(252,165,165,0.8);">
            <span class="icon">🚪</span> Logout
        </a>
    </aside>

    <main class="dashboard-content">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:24px;flex-wrap:wrap;gap:12px;">
            <div>
                <h1 style="font-family:var(--font-display);font-size:1.8rem;font-weight:800;color:var(--dark);">🐾 My Pets</h1>
                <p style="color:var(--mid);"><?= count($pets) ?> pet<?= count($pets)!==1?'s':'' ?> listed</p>
            </div>
            <a href="add-pet.php" class="btn btn-primary">➕ Add New Pet</a>
        </div>

        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success fade-in" data-autodismiss>✅ <?= htmlspecialchars($_SESSION['success']) ?></div>
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>
        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-error fade-in" data-autodismiss>❌ <?= htmlspecialchars($_SESSION['error']) ?></div>
            <?php unset($_SESSION['error']); ?>
        <?php endif; ?>

        <?php if (empty($pets)): ?>
            <div class="empty-state card" style="padding:80px;">
                <div class="icon">🐾</div>
                <h3>No Pets Listed Yet</h3>
                <p>Start by adding your first pet to find it a loving home.</p>
                <a href="add-pet.php" class="btn btn-primary">➕ Add First Pet</a>
            </div>
        <?php else: ?>
            <div class="table-container fade-in">
                <table>
                    <thead>
                        <tr>
                            <th>Pet</th>
                            <th>City</th>
                            <th>Interested</th>
                            <th>Messages</th>
                            <th>Status</th>
                            <th>Listed</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($pets as $pet): ?>
                            <tr>
                                <td>
                                    <div style="display:flex;align-items:center;gap:12px;">
                                        <img src="../<?= htmlspecialchars($pet['pet_image']) ?>"
                                             style="width:48px;height:48px;border-radius:10px;object-fit:cover;flex-shrink:0;"
                                             onerror="this.src='https://placehold.co/48x48/1E293B/F59E0B?text=🐾'"
                                             alt="">
                                        <div>
                                            <div style="font-weight:700;color:var(--dark);"><?= htmlspecialchars($pet['pet_name']) ?></div>
                                            <div style="font-size:0.78rem;color:var(--mid);"><?= htmlspecialchars($pet['breed']) ?> • <?= $pet['age'] ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td style="color:var(--mid);font-size:0.85rem;">📍 <?= htmlspecialchars($pet['city_name']) ?></td>
                                <td>
                                    <span style="font-weight:700;color:var(--primary);"><?= $pet['unlock_count'] ?></span>
                                    <span style="color:var(--mid);font-size:0.8rem;"> unlocks</span>
                                </td>
                                <td>
                                    <a href="inbox.php?pet_id=<?= $pet['pet_id'] ?>" style="color:var(--secondary);font-weight:600;text-decoration:none;">
                                        💬 <?= $pet['msg_count'] ?>
                                    </a>
                                </td>
                                <td>
                                    <select class="status-select"
                                            data-pet-id="<?= $pet['pet_id'] ?>"
                                            data-original="<?= $pet['status'] ?>"
                                            style="padding:6px 12px;border:2px solid var(--light);border-radius:8px;font-size:0.85rem;font-weight:600;cursor:pointer;background:white;outline:none;transition:var(--transition-fast);">
                                        <option value="Available" <?= $pet['status']==='Available'?'selected':'' ?>>✅ Available</option>
                                        <option value="Adopted" <?= $pet['status']==='Adopted'?'selected':'' ?>>🏠 Adopted</option>
                                    </select>
                                </td>
                                <td style="color:var(--mid);font-size:0.8rem;"><?= date('d M Y', strtotime($pet['created_at'])) ?></td>
                                <td>
                                    <div style="display:flex;gap:8px;">
                                        <a href="../pet-detail.php?id=<?= $pet['pet_id'] ?>" class="btn btn-secondary btn-sm" title="View">👁️</a>
                                        <a href="manage-pets.php?delete=<?= $pet['pet_id'] ?>" 
                                           class="btn btn-danger btn-sm" 
                                           title="Delete"
                                           data-confirm="Are you sure you want to delete '<?= addslashes($pet['pet_name']) ?>'? This cannot be undone.">🗑️</a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </main>
</div>

<?php include '../includes/footer.php'; ?>
<?php include '../includes/base-url.php'; ?>
<script src="../assets/js/main.js"></script>
</body>
</html>
