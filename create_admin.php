<?php
// ============================================
// ONE-TIME SETUP SCRIPT
// Visit this file once in your browser to create the admin account,
// then DELETE this file for security.
// ============================================
require_once 'config/db.php';

$done = false;
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        $msg = "An account with this email already exists.";
    } else {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, 'admin')");
        $stmt->execute([$name, $email, $hash]);
        $done = true;
    }
}
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Create Admin | MediSlot Setup</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="auth-form" style="min-height:100vh;">
    <div class="form-card">
        <div class="brand">🩺 MediSlot Setup</div>
        <h2>Create Admin Account</h2>
        <p class="sub">This runs once. Delete this file afterward.</p>

        <?php if ($done): ?>
            <div class="alert alert-success">Admin account created! <a href="index.php">Go to login →</a></div>
            <p style="font-size:0.85rem; color:var(--muted); margin-top:10px;">⚠️ Now delete <code>create_admin.php</code> from your project folder.</p>
        <?php else: ?>
            <?php if ($msg): ?><div class="alert alert-error"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
            <form method="POST">
                <div class="field"><label>Admin Name</label><input type="text" name="name" required value="Hospital Admin"></div>
                <div class="field"><label>Admin Email</label><input type="email" name="email" required value="admin@medislot.com"></div>
                <div class="field"><label>Password</label><input type="password" name="password" required placeholder="Choose a strong password"></div>
                <button type="submit" class="btn btn-primary">Create Admin Account</button>
            </form>
        <?php endif; ?>
    </div>
</div>
</body>
</html>
