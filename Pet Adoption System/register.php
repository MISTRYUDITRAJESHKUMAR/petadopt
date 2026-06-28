<?php
require_once 'config/db.php';

if (isLoggedIn()) redirect('index.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register — PetAdopt</title>
    <meta name="description" content="Create your free PetAdopt account to adopt pets or list your pet for adoption.">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body style="background: var(--dark); min-height: 100vh; display: flex; flex-direction: column;">

<?php include 'includes/navbar.php'; ?>

<div style="flex:1; display:flex; align-items:center; justify-content:center; padding: 40px 24px;">
    <div class="form-card slide-up" style="max-width:520px;width:100%;">

        <div class="form-card-header">
            <div class="form-card-icon">✨</div>
            <h2>Create Account</h2>
            <p>Join PetAdopt — it's free!</p>
        </div>

        <div class="form-card-body">

            <?php if (isset($_SESSION['error'])): ?>
                <div class="alert alert-error" data-autodismiss>
                    ❌ <?= htmlspecialchars($_SESSION['error']) ?>
                </div>
                <?php unset($_SESSION['error']); ?>
            <?php endif; ?>

            <form action="actions/register-action.php" method="POST" id="regForm">

                <!-- Role Select -->
                <div class="form-group">
                    <label class="form-label">I want to...</label>
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                        <label style="cursor:pointer;">
                            <input type="radio" name="role" value="Adopter" id="roleAdopter" checked style="display:none;">
                            <div class="role-card" id="cardAdopter" onclick="selectRole('Adopter')"
                                 style="border:2px solid var(--primary);background:rgba(245,158,11,0.06);border-radius:var(--radius-md);padding:16px;text-align:center;transition:var(--transition);">
                                <div style="font-size:1.8rem;margin-bottom:6px;">🐶</div>
                                <div style="font-weight:700;font-size:0.9rem;color:var(--dark);">Adopt a Pet</div>
                                <div style="font-size:0.75rem;color:var(--mid);margin-top:2px;">Browse & Adopt</div>
                            </div>
                        </label>
                        <label style="cursor:pointer;">
                            <input type="radio" name="role" value="Pet_Owner" id="roleOwner" style="display:none;">
                            <div class="role-card" id="cardOwner" onclick="selectRole('Pet_Owner')"
                                 style="border:2px solid var(--light);background:var(--lighter);border-radius:var(--radius-md);padding:16px;text-align:center;transition:var(--transition);cursor:pointer;">
                                <div style="font-size:1.8rem;margin-bottom:6px;">🏠</div>
                                <div style="font-weight:700;font-size:0.9rem;color:var(--dark);">List My Pet</div>
                                <div style="font-size:0.75rem;color:var(--mid);margin-top:2px;">Find a home</div>
                            </div>
                        </label>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="full_name">👤 Full Name</label>
                    <input type="text" id="full_name" name="full_name" class="form-control"
                           placeholder="Your full name" required autocomplete="name">
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label" for="email">📧 Email</label>
                        <input type="email" id="email" name="email" class="form-control"
                               placeholder="you@example.com" required autocomplete="email">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="phone_no">📱 Phone</label>
                        <input type="tel" id="phone_no" name="phone_no" class="form-control"
                               placeholder="10-digit number" required maxlength="15">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label" for="password">🔒 Password</label>
                        <input type="password" id="password" name="password" class="form-control"
                               placeholder="Min 6 characters" required minlength="6" autocomplete="new-password">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="confirm_password">🔒 Confirm</label>
                        <input type="password" id="confirm_password" name="confirm_password" class="form-control"
                               placeholder="Repeat password" required autocomplete="new-password">
                    </div>
                </div>

                <!-- Password match indicator -->
                <div id="pwdMatch" style="font-size:0.8rem;margin-top:-12px;margin-bottom:12px;display:none;"></div>

                <button type="submit" class="btn btn-primary btn-full btn-lg" id="regBtn">
                    ✨ Create Account
                </button>

                <p style="text-align:center;margin-top:20px;font-size:0.9rem;color:var(--mid);">
                    Already have an account?
                    <a href="login.php" style="color:var(--primary);font-weight:600;">Login →</a>
                </p>
            </form>
        </div>
    </div>
</div>

<script src="assets/js/main.js"></script>
<script>
function selectRole(role) {
    document.getElementById('roleAdopter').checked = (role === 'Adopter');
    document.getElementById('roleOwner').checked   = (role === 'Pet_Owner');

    const cardA = document.getElementById('cardAdopter');
    const cardO = document.getElementById('cardOwner');

    if (role === 'Adopter') {
        cardA.style.borderColor = 'var(--primary)';
        cardA.style.background  = 'rgba(245,158,11,0.06)';
        cardO.style.borderColor = 'var(--light)';
        cardO.style.background  = 'var(--lighter)';
    } else {
        cardO.style.borderColor = 'var(--primary)';
        cardO.style.background  = 'rgba(245,158,11,0.06)';
        cardA.style.borderColor = 'var(--light)';
        cardA.style.background  = 'var(--lighter)';
    }
}

// Password match check
const pwd = document.getElementById('password');
const cpwd = document.getElementById('confirm_password');
const matchEl = document.getElementById('pwdMatch');

cpwd.addEventListener('input', function() {
    matchEl.style.display = 'block';
    if (this.value === pwd.value) {
        matchEl.textContent = '✅ Passwords match';
        matchEl.style.color = 'var(--success)';
    } else {
        matchEl.textContent = '❌ Passwords do not match';
        matchEl.style.color = 'var(--danger)';
    }
});

document.getElementById('regForm').addEventListener('submit', function() {
    const btn = document.getElementById('regBtn');
    btn.innerHTML = '<div class="spinner"></div> Creating Account...';
    btn.disabled = true;
});
</script>
</body>
</html>
