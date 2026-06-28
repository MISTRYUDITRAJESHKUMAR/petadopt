<?php
require_once 'config/db.php';

// Filters
$search  = trim($_GET['search'] ?? '');
$city    = trim($_GET['city'] ?? '');
$status  = $_GET['status'] ?? 'Available';
$breed   = trim($_GET['breed'] ?? '');

// Build query
$where = ["p.status != 'Adopted' OR 1=1"];
$params = [];
$types  = '';

$conditions = ["1=1"];

if (!empty($search)) {
    $conditions[] = "(p.pet_name LIKE ? OR p.breed LIKE ?)";
    $s = "%$search%";
    $params[] = $s;
    $params[] = $s;
    $types .= 'ss';
}

if (!empty($city)) {
    $conditions[] = "p.city_name = ?";
    $params[] = $city;
    $types .= 's';
}

if ($status === 'Available' || $status === 'Adopted') {
    $conditions[] = "p.status = ?";
    $params[] = $status;
    $types .= 's';
}

if (!empty($breed)) {
    $conditions[] = "p.breed LIKE ?";
    $params[] = "%$breed%";
    $types .= 's';
}

$sql = "SELECT p.*, u.full_name as owner_name 
        FROM tbl_pets p 
        JOIN tbl_users u ON p.owner_id = u.user_id 
        WHERE " . implode(' AND ', $conditions) . "
        ORDER BY p.created_at DESC";

if (!empty($params)) {
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $pets = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
} else {
    $pets = $conn->query($sql)->fetch_all(MYSQLI_ASSOC);
}

// Get all cities for filter
$cities = $conn->query("SELECT DISTINCT city_name FROM tbl_pets WHERE city_name != '' ORDER BY city_name")->fetch_all(MYSQLI_ASSOC);

// Stats
$total_pets  = $conn->query("SELECT COUNT(*) as c FROM tbl_pets WHERE status='Available'")->fetch_assoc()['c'];
$total_users = $conn->query("SELECT COUNT(*) as c FROM tbl_users WHERE role='Adopter'")->fetch_assoc()['c'];
$total_adopted = $conn->query("SELECT COUNT(*) as c FROM tbl_pets WHERE status='Adopted'")->fetch_assoc()['c'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PetAdopt — Find Your Perfect Companion</title>
    <meta name="description" content="Adopt a pet near you. Browse dogs, cats, and more. Pay just ₹5 to connect with pet owners.">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>🐾</text></svg>">
</head>
<body>

<?php include 'includes/navbar.php'; ?>

<?php if (isset($_SESSION['success'])): ?>
<div class="alert alert-success fade-in" data-autodismiss style="max-width:1280px;margin:16px auto 0;padding:14px 24px;border-radius:12px;">
    ✅ <?= htmlspecialchars($_SESSION['success']) ?>
    <?php unset($_SESSION['success']); ?>
</div>
<?php endif; ?>

<?php if (isset($_SESSION['error'])): ?>
<div class="alert alert-error fade-in" data-autodismiss style="max-width:1280px;margin:16px auto 0;padding:14px 24px;border-radius:12px;">
    ❌ <?= htmlspecialchars($_SESSION['error']) ?>
    <?php unset($_SESSION['error']); ?>
</div>
<?php endif; ?>

<!-- HERO SECTION -->
<section class="hero">
    <div class="hero-content fade-in">
        <div class="hero-badge">🐾 India's #1 Pet Adoption Platform</div>
        <h1>Find Your Perfect <span class="highlight">Furry Friend</span> Today</h1>
        <p>Connect with loving pets looking for a forever home. Browse, pay just ₹1 to unlock contact, and start your journey.</p>
        <div class="hero-actions">
            <a href="#pets" class="btn btn-primary btn-lg">Browse Pets 🐶</a>
            <?php if (!isLoggedIn()): ?>
                <a href="register.php" class="btn btn-outline btn-lg">List Your Pet 🏠</a>
            <?php endif; ?>
        </div>
        <div class="hero-stats">
            <div class="hero-stat">
                <div class="num"><?= $total_pets ?>+</div>
                <div class="label">Available Pets</div>
            </div>
            <div class="hero-stat">
                <div class="num"><?= $total_users ?>+</div>
                <div class="label">Happy Adopters</div>
            </div>
            <div class="hero-stat">
                <div class="num"><?= $total_adopted ?>+</div>
                <div class="label">Pets Adopted</div>
            </div>
        </div>
    </div>
</section>

<!-- PET LISTING -->
<section id="pets" style="padding: 60px 0; background: var(--lighter);">
    <div class="page-container" style="padding-top:0;padding-bottom:0;">

        <div class="section-header fade-in">
            <div class="section-badge">🐾 Browse Pets</div>
            <h2 class="section-title">Pets Waiting for a Home</h2>
            <p class="section-sub">Each pet deserves a loving family. Find yours today.</p>
        </div>

        <!-- Filters -->
        <form method="GET" id="filterForm">
            <div class="filters-bar fade-in">
                <div class="search-wrap">
                    <span class="search-icon">🔍</span>
                    <input type="text" 
                           class="search-input" 
                           name="search" 
                           id="searchPets"
                           placeholder="Search by pet name or breed..."
                           value="<?= htmlspecialchars($search) ?>">
                </div>

                <div class="filter-group">
                    <label>City</label>
                    <select class="filter-select" name="city" onchange="this.form.submit()">
                        <option value="">All Cities</option>
                        <?php foreach ($cities as $c): ?>
                            <option value="<?= htmlspecialchars($c['city_name']) ?>"
                                    <?= $city === $c['city_name'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($c['city_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="filter-group">
                    <label>Status</label>
                    <select class="filter-select" name="status" id="statusFilter" onchange="this.form.submit()">
                        <option value="" <?= $status === '' ? 'selected' : '' ?>>All</option>
                        <option value="Available" <?= $status === 'Available' ? 'selected' : '' ?>>Available</option>
                        <option value="Adopted" <?= $status === 'Adopted' ? 'selected' : '' ?>>Adopted</option>
                    </select>
                </div>

                <button type="submit" class="btn btn-primary btn-sm">Apply 🔍</button>
                <?php if ($search || $city || $status !== 'Available'): ?>
                    <a href="index.php" class="btn btn-outline-primary btn-sm">Clear ✕</a>
                <?php endif; ?>
            </div>
        </form>

        <!-- Results count -->
        <div style="margin-bottom:24px;color:var(--mid);font-size:0.9rem;font-weight:500;">
            Showing <strong style="color:var(--dark);"><?= count($pets) ?></strong> pet<?= count($pets) !== 1 ? 's' : '' ?>
            <?php if ($search): ?> for "<strong><?= htmlspecialchars($search) ?></strong>"<?php endif; ?>
        </div>

        <!-- Pet Grid -->
        <?php if (empty($pets)): ?>
            <div class="empty-state fade-in">
                <div class="icon">🐾</div>
                <h3>No Pets Found</h3>
                <p>No pets match your filters. Try adjusting your search.</p>
                <a href="index.php" class="btn btn-primary">View All Pets</a>
            </div>
        <?php else: ?>
            <div class="pets-grid stagger">
                <?php foreach ($pets as $pet): ?>
                    <div class="pet-card-wrap" data-status="<?= strtolower($pet['status']) ?>">
                        <a href="pet-detail.php?id=<?= $pet['pet_id'] ?>" style="text-decoration:none;">
                            <div class="pet-card">
                                <div class="pet-card-img-wrap">
                                    <img 
                                        src="<?= htmlspecialchars($pet['pet_image'] ?: 'assets/img/default-pet.png') ?>"
                                        alt="<?= htmlspecialchars($pet['pet_name']) ?>"
                                        class="pet-card-img"
                                        onerror="this.src='https://placehold.co/400x220/1E293B/F59E0B?text=🐾'"
                                    >
                                    <span class="pet-status-badge badge-<?= strtolower($pet['status']) ?>">
                                        <?= $pet['status'] === 'Available' ? '✅ Available' : '🏠 Adopted' ?>
                                    </span>
                                </div>
                                <div class="pet-card-body">
                                    <div class="pet-card-name"><?= htmlspecialchars($pet['pet_name']) ?></div>
                                    <div class="pet-card-breed"><?= htmlspecialchars($pet['breed']) ?></div>
                                    <div class="pet-card-meta">
                                        <span class="pet-meta-tag">🎂 <?= htmlspecialchars($pet['age']) ?></span>
                                        <span class="pet-meta-tag"><?= $pet['gender'] === 'Male' ? '♂️ Male' : '♀️ Female' ?></span>
                                    </div>
                                </div>
                                <div class="pet-card-footer">
                                    <div class="pet-city">📍 <?= htmlspecialchars($pet['city_name']) ?></div>
                                    <span class="btn btn-primary btn-sm">View Details →</span>
                                </div>
                            </div>
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

    </div>
</section>

<!-- HOW IT WORKS -->
<section style="padding: 80px 0; background: var(--dark-2);">
    <div class="page-container" style="padding-top:0;padding-bottom:0;">
        <div class="section-header fade-in" style="margin-bottom:48px;">
            <div class="section-badge" style="background:rgba(13,148,136,0.15);border-color:rgba(13,148,136,0.3);color:#5EEAD4;">⚡ How It Works</div>
            <h2 class="section-title" style="color:white;">Simple Steps to Adopt</h2>
            <p class="section-sub" style="color:rgba(255,255,255,0.5);">Get connected with your future pet in just 4 easy steps</p>
        </div>
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:24px;" class="stagger">
            <?php
            $steps = [
                ['🔍', 'Browse Pets', 'Explore hundreds of pets available near you with photos and details.'],
                ['📝', 'Create Account', 'Register for free as an adopter or pet owner in seconds.'],
                ['💰', 'Add ₹10 to Wallet', 'Top up your wallet once. Unlock multiple contacts for just ₹1 each.'],
                ['💬', 'Chat & Adopt', 'Unlock owner contact and start chatting to finalize the adoption!'],
            ];
            foreach ($steps as $i => $step): ?>
                <div style="background:rgba(255,255,255,0.04);border:1px solid rgba(255,255,255,0.08);border-radius:var(--radius-xl);padding:28px 24px;text-align:center;transition:var(--transition);"
                     onmouseover="this.style.background='rgba(245,158,11,0.06)';this.style.borderColor='rgba(245,158,11,0.2)'"
                     onmouseout="this.style.background='rgba(255,255,255,0.04)';this.style.borderColor='rgba(255,255,255,0.08)'">
                    <div style="font-size:2.5rem;margin-bottom:12px;"><?= $step[0] ?></div>
                    <div style="background:var(--gradient-amber);-webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text;font-family:var(--font-display);font-size:0.75rem;font-weight:800;text-transform:uppercase;letter-spacing:1px;margin-bottom:8px;">Step <?= $i+1 ?></div>
                    <h3 style="color:white;font-size:1.1rem;font-weight:700;margin-bottom:8px;"><?= $step[1] ?></h3>
                    <p style="color:rgba(255,255,255,0.5);font-size:0.875rem;line-height:1.6;"><?= $step[2] ?></p>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>
<script src="assets/js/main.js"></script>
</body>
</html>
