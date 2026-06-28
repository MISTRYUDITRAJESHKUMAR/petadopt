<?php
require_once 'config/db.php';
requireLogin();

// Fetch fresh balance from DB
$stmt = $conn->prepare("SELECT wallet_balance FROM tbl_users WHERE user_id = ?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$stmt->close();
$balance = floatval($row['wallet_balance']);
$_SESSION['wallet_balance'] = $balance;

// Get transaction history
$stmt = $conn->prepare("
    SELECT * FROM tbl_wallet_transactions 
    WHERE user_id = ? 
    ORDER BY txn_date DESC 
    LIMIT 20
");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$transactions = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Wallet — PetAdopt</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<?php include 'includes/navbar.php'; ?>

<div class="page-header">
    <div class="page-header-content">
        <div class="breadcrumb">
            <a href="index.php">🏠 Home</a>
            <span>›</span>
            <span style="color:var(--primary)">💰 My Wallet</span>
        </div>
        <h1>My Wallet</h1>
        <p>Add money and track your transactions</p>
    </div>
</div>

<div class="page-container">

    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success fade-in" data-autodismiss>✅ <?= htmlspecialchars($_SESSION['success']) ?></div>
        <?php unset($_SESSION['success']); ?>
    <?php endif; ?>
    <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-error fade-in" data-autodismiss>❌ <?= htmlspecialchars($_SESSION['error']) ?></div>
        <?php unset($_SESSION['error']); ?>
    <?php endif; ?>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:32px;align-items:start;" class="fade-in">

        <!-- Wallet Balance Card -->
        <div>
            <div class="wallet-card">
                <div class="wallet-balance-label">Available Balance</div>
                <div class="wallet-balance-amount"><?= formatCurrency($balance) ?></div>
                <div style="color:rgba(255,255,255,0.4);font-size:0.85rem;margin-top:8px;">
                    Unlock pet contacts for just ₹1 each
                </div>
                <div style="position:relative;z-index:1;margin-top:24px;display:flex;align-items:center;gap:12px;">
                    <div style="display:flex;align-items:center;gap:8px;">
                        <div style="width:36px;height:36px;border-radius:50%;background:rgba(245,158,11,0.2);display:flex;align-items:center;justify-content:center;">
                            <?= strtoupper(substr($_SESSION['full_name'],0,1)) ?>
                        </div>
                        <div>
                            <div style="font-size:0.75rem;color:rgba(255,255,255,0.4);">Account Holder</div>
                            <div style="font-weight:600;color:white;font-size:0.9rem;"><?= htmlspecialchars($_SESSION['full_name']) ?></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Stats -->
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-top:20px;">
                <?php
                $total_added = $conn->prepare("SELECT COALESCE(SUM(amount_added),0) as t FROM tbl_wallet_transactions WHERE user_id=? AND txn_type='Credit'");
                $total_added->bind_param("i", $_SESSION['user_id']);
                $total_added->execute();
                $ta = $total_added->get_result()->fetch_assoc()['t'];
                $total_added->close();

                $total_spent = $conn->prepare("SELECT COALESCE(SUM(amount_added),0) as t FROM tbl_wallet_transactions WHERE user_id=? AND txn_type='Debit'");
                $total_spent->bind_param("i", $_SESSION['user_id']);
                $total_spent->execute();
                $ts = $total_spent->get_result()->fetch_assoc()['t'];
                $total_spent->close();
                ?>
                <div class="stat-card teal">
                    <div class="stat-icon teal">💰</div>
                    <div class="stat-info">
                        <div class="num" style="font-size:1.4rem;"><?= formatCurrency($ta) ?></div>
                        <div class="label">Total Added</div>
                    </div>
                </div>
                <div class="stat-card amber">
                    <div class="stat-icon amber">🔓</div>
                    <div class="stat-info">
                        <div class="num" style="font-size:1.4rem;"><?= formatCurrency($ts) ?></div>
                        <div class="label">Total Spent</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Add Money Form -->
        <div class="card">
            <div class="card-header">
                <span style="font-size:1.5rem;">💳</span>
                <div>
                    <div style="font-family:var(--font-display);font-weight:700;font-size:1rem;">Add Money to Wallet</div>
                    <div style="font-size:0.8rem;color:var(--mid);">Simulated payment gateway</div>
                </div>
            </div>
            <div class="card-body">

                <!-- Quick Amounts -->
                <div class="form-group">
                    <label class="form-label">Quick Select Amount</label>
                    <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:10px;margin-bottom:12px;">
                        <?php foreach ([10, 20, 50, 100, 200, 500] as $amt): ?>
                            <button type="button" class="quick-amount" data-amount="<?= $amt ?>"
                                    style="padding:10px;border:2px solid var(--light);border-radius:var(--radius-md);background:var(--lighter);font-weight:600;cursor:pointer;font-size:0.9rem;transition:var(--transition-fast);"
                                    onmouseover="this.style.borderColor='var(--primary)'"
                                    onmouseout="if(!this.classList.contains('active'))this.style.borderColor='var(--light)'">
                                ₹<?= $amt ?>
                            </button>
                        <?php endforeach; ?>
                    </div>
                </div>

                <form action="actions/add-wallet-action.php" method="POST" id="walletForm">
                    <div class="form-group">
                        <label class="form-label" for="walletAmount">Custom Amount (₹)</label>
                        <input type="number" id="walletAmount" name="amount" class="form-control"
                               placeholder="Enter amount (₹10 – ₹5000)"
                               min="10" max="5000" step="1" required>
                        <div class="form-hint">Add ₹10 once, unlock 10 pets for just ₹1 each!</div>
                    </div>

                    <!-- Dummy Card UI -->
                    <div style="background:var(--lighter);border:1px solid var(--light);border-radius:var(--radius-md);padding:16px;margin-bottom:20px;">
                        <div style="font-size:0.75rem;font-weight:700;text-transform:uppercase;letter-spacing:1px;color:var(--mid);margin-bottom:12px;">Dummy Payment Details</div>
                        <div style="display:grid;gap:10px;">
                            <input type="text" class="form-control" placeholder="Card Number: 4242 4242 4242 4242" disabled style="background:white;">
                            <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
                                <input type="text" class="form-control" placeholder="Expiry: 12/28" disabled style="background:white;">
                                <input type="text" class="form-control" placeholder="CVV: 123" disabled style="background:white;">
                            </div>
                        </div>
                        <div style="margin-top:10px;font-size:0.75rem;color:var(--success);">✅ Test Mode — No real payment needed</div>
                    </div>

                    <button type="submit" class="btn btn-primary btn-full btn-lg" id="addBtn">
                        💰 Add Money to Wallet
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Transaction History -->
    <div style="margin-top:40px;" class="fade-in">
        <div class="table-container">
            <div class="table-header">
                <div class="table-title">📜 Transaction History</div>
                <span class="badge badge-gray"><?= count($transactions) ?> Records</span>
            </div>
            <?php if (empty($transactions)): ?>
                <div class="empty-state" style="padding:60px;">
                    <div class="icon">💳</div>
                    <h3>No Transactions Yet</h3>
                    <p>Add money to your wallet to get started.</p>
                </div>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Date & Time</th>
                            <th>Type</th>
                            <th>Note</th>
                            <th>Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($transactions as $i => $txn): ?>
                            <tr>
                                <td style="color:var(--mid);font-size:0.8rem;">#<?= $txn['txn_id'] ?></td>
                                <td>
                                    <div style="font-weight:500;"><?= date('d M Y', strtotime($txn['txn_date'])) ?></div>
                                    <div style="font-size:0.78rem;color:var(--mid);"><?= date('h:i A', strtotime($txn['txn_date'])) ?></div>
                                </td>
                                <td>
                                    <span class="badge <?= $txn['txn_type'] === 'Credit' ? 'badge-green' : 'badge-red' ?>">
                                        <?= $txn['txn_type'] === 'Credit' ? '↑ Credit' : '↓ Debit' ?>
                                    </span>
                                </td>
                                <td style="color:var(--mid);font-size:0.85rem;"><?= htmlspecialchars($txn['txn_note']) ?></td>
                                <td>
                                    <strong style="color:<?= $txn['txn_type'] === 'Credit' ? 'var(--success)' : 'var(--danger)' ?>;font-size:1rem;">
                                        <?= $txn['txn_type'] === 'Credit' ? '+' : '-' ?><?= formatCurrency($txn['amount_added']) ?>
                                    </strong>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>

</div>

<?php include 'includes/footer.php'; ?>
<script src="assets/js/main.js"></script>
<script>
document.getElementById('walletForm').addEventListener('submit', function() {
    const btn = document.getElementById('addBtn');
    btn.innerHTML = '<div class="spinner"></div> Processing...';
    btn.disabled = true;
});

// Style quick amount active state
document.querySelectorAll('.quick-amount').forEach(function(btn) {
    btn.addEventListener('click', function() {
        document.querySelectorAll('.quick-amount').forEach(b => {
            b.classList.remove('active');
            b.style.borderColor = 'var(--light)';
            b.style.background = 'var(--lighter)';
            b.style.color = '';
        });
        this.classList.add('active');
        this.style.borderColor = 'var(--primary)';
        this.style.background = 'rgba(245,158,11,0.08)';
        this.style.color = 'var(--primary-dark)';
    });
});
</script>
</body>
</html>
