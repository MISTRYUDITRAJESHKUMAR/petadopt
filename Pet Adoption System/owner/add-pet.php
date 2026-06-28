<?php
require_once '../config/db.php';
requireRole('Pet_Owner');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Pet — PetAdopt</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<?php include '../includes/navbar.php'; ?>

<div class="dashboard-layout">
    <aside class="sidebar">
        <div class="sidebar-title">Menu</div>
        <a href="dashboard.php" class="sidebar-link"><span class="icon">📊</span> Dashboard</a>
        <a href="add-pet.php" class="sidebar-link active"><span class="icon">➕</span> Add New Pet</a>
        <a href="manage-pets.php" class="sidebar-link"><span class="icon">🐾</span> My Pets</a>
        <a href="inbox.php" class="sidebar-link"><span class="icon">💬</span> Inbox</a>
        <div class="sidebar-title">Account</div>
        <a href="../wallet.php" class="sidebar-link"><span class="icon">💰</span> Wallet</a>
        <a href="../actions/logout.php" class="sidebar-link" style="color:rgba(252,165,165,0.8);">
            <span class="icon">🚪</span> Logout
        </a>
    </aside>

    <main class="dashboard-content">
        <div style="max-width:700px;">

            <div style="margin-bottom:24px;">
                <h1 style="font-family:var(--font-display);font-size:1.8rem;font-weight:800;color:var(--dark);">➕ Add New Pet</h1>
                <p style="color:var(--mid);">Fill in the details below to list your pet for adoption.</p>
            </div>

            <?php if (isset($_SESSION['error'])): ?>
                <div class="alert alert-error fade-in" data-autodismiss>❌ <?= htmlspecialchars($_SESSION['error']) ?></div>
                <?php unset($_SESSION['error']); ?>
            <?php endif; ?>

            <div class="card fade-in">
                <div class="card-body">
                    <form action="../actions/add-pet-action.php" method="POST" enctype="multipart/form-data" id="addPetForm">

                        <!-- Pet Image Upload -->
                        <div class="form-group">
                            <label class="form-label">🖼️ Pet Photo</label>
                            <div class="upload-area" id="uploadArea">
                                <input type="file" id="pet_image" name="pet_image" accept="image/*" style="display:none;">
                                <img id="imagePreview" class="upload-preview" src="" alt="Preview">
                                <div class="upload-placeholder">
                                    <div class="upload-icon">📷</div>
                                    <p><strong>Click to upload</strong> or drag & drop</p>
                                    <p style="font-size:0.8rem;margin-top:4px;">JPG, PNG, GIF, WEBP up to 5MB</p>
                                </div>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label" for="pet_name">🐾 Pet Name *</label>
                                <input type="text" id="pet_name" name="pet_name" class="form-control"
                                       placeholder="e.g. Tommy, Kitty" required maxlength="100">
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="breed">🐕 Breed *</label>
                                <input type="text" id="breed" name="breed" class="form-control"
                                       placeholder="e.g. Labrador, Persian Cat" required maxlength="100">
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label" for="age">🎂 Age *</label>
                                <input type="text" id="age" name="age" class="form-control"
                                       placeholder="e.g. 2 years, 6 months" required maxlength="50">
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="gender">⚧ Gender *</label>
                                <select id="gender" name="gender" class="form-control" required>
                                    <option value="Male">♂️ Male</option>
                                    <option value="Female">♀️ Female</option>
                                </select>
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="city_name">📍 City *</label>
                            <input type="text" id="city_name" name="city_name" class="form-control"
                                   placeholder="e.g. Mumbai, Delhi, Bangalore" required maxlength="100">
                            <div class="form-hint">Adopters will see the city before unlocking your contact.</div>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="description">📝 Description</label>
                            <textarea id="description" name="description" class="form-control"
                                      rows="4"
                                      placeholder="Tell adopters about your pet — temperament, vaccinated, special needs, etc."
                                      style="resize:vertical;"></textarea>
                        </div>

                        <div style="background:rgba(13,148,136,0.06);border:1px solid rgba(13,148,136,0.2);border-radius:var(--radius-md);padding:14px 16px;margin-bottom:20px;">
                            <p style="font-size:0.85rem;color:var(--secondary-dark);margin:0;">
                                ℹ️ Your phone number will be hidden until an adopter pays ₹1 to unlock. Then they can see and contact you directly.
                            </p>
                        </div>

                        <button type="submit" class="btn btn-primary btn-lg" id="submitBtn">
                            🐾 List Pet for Adoption
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </main>
</div>

<?php include '../includes/footer.php'; ?>
<script src="../assets/js/main.js"></script>
<script>
document.getElementById('addPetForm').addEventListener('submit', function() {
    const btn = document.getElementById('submitBtn');
    btn.innerHTML = '<div class="spinner"></div> Listing Pet...';
    btn.disabled = true;
});
</script>
</body>
</html>
