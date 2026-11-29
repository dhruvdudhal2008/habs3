<?php
require_once 'config/db.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $phone = trim($_POST['phone']);
    $age = (int)$_POST['age'];
    $gender = $_POST['gender'];

    if (strlen($password) < 6) {
        $error = "Password must be at least 6 characters.";
    } else {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $error = "An account with this email already exists.";
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (name, email, password, phone, age, gender) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$name, $email, $hash, $phone, $age, $gender]);
            $success = "Account created! You can now sign in.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>MediSlot | Create Account</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="auth-wrap">
    <div class="auth-side">
        <h1>Your health,<br>on your schedule.</h1>
        <p>Create your patient profile once and book with any of our specialists whenever you need to.</p>
        <div class="auth-badges">
            <span>👨‍⚕️ 5+ specialists</span>
            <span>📅 Flexible slots</span>
        </div>
    </div>
    <div class="auth-form">
        <div class="form-card">
            <div class="brand">🩺 MediSlot</div>
            <h2>Create your account</h2>
            <p class="sub">Fill in your details to get started.</p>

            <?php if ($error): ?><div class="alert alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
            <?php if ($success): ?><div class="alert alert-success"><?= htmlspecialchars($success) ?> <a href="index.php">Sign in →</a></div><?php endif; ?>

            <form method="POST">
                <div class="field"><label>Full Name</label><input type="text" name="name" required placeholder="Jane Doe"></div>
                <div class="field"><label>Email address</label><input type="email" name="email" required placeholder="you@example.com"></div>
                <div class="field"><label>Password</label><input type="password" name="password" required placeholder="At least 6 characters"></div>
                <div class="field"><label>Phone Number</label><input type="text" name="phone" required placeholder="+91 98765 43210"></div>
                <div class="field"><label>Age</label><input type="number" name="age" min="0" required></div>
                <div class="field">
                    <label>Gender</label>
                    <select name="gender" required>
                        <option value="Male">Male</option>
                        <option value="Female">Female</option>
                        <option value="Other">Other</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary">Create Account</button>
            </form>
            <div class="form-foot">Already have an account? <a href="index.php">Sign in</a></div>
        </div>
    </div>
</div>
</body>
</html>
