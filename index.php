<?php
require_once 'config/db.php';

if (isset($_SESSION['user_id'])) {
    header("Location: " . ($_SESSION['role'] === 'admin' ? 'admin/dashboard.php' : 'dashboard.php'));
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['name'] = $user['name'];
        $_SESSION['role'] = $user['role'];
        header("Location: " . ($user['role'] === 'admin' ? 'admin/dashboard.php' : 'dashboard.php'));
        exit();
    } else {
        $error = "Invalid email or password.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>MediSlot | Sign In</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="auth-wrap">
    <div class="auth-side">
        <h1>Book doctor visits<br>in a few clicks.</h1>
        <p>MediSlot connects patients with the right specialist, with real-time slot booking and instant confirmations — no more waiting on hold.</p>
        <div class="auth-badges">
            <span>🩺 Verified doctors</span>
            <span>⚡ Instant booking</span>
            <span>🔒 Private & secure</span>
        </div>
    </div>
    <div class="auth-form">
        <div class="form-card">
            <div class="brand">🩺 MediSlot</div>
            <h2>Welcome back</h2>
            <p class="sub">Sign in to manage your appointments.</p>

            <?php if ($error): ?><div class="alert alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>

            <form method="POST">
                <div class="field">
                    <label>Email address</label>
                    <input type="email" name="email" required placeholder="you@example.com">
                </div>
                <div class="field">
                    <label>Password</label>
                    <input type="password" name="password" required placeholder="••••••••">
                </div>
                <button type="submit" class="btn btn-primary">Sign In</button>
            </form>
            <div class="form-foot">
                New here? <a href="register.php">Create a patient account</a>
            </div>
        </div>
    </div>
</div>
</body>
</html>
