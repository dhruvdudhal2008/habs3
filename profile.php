<?php
require_once 'config/db.php';
require_once 'includes/auth_check.php';

$user_id = $_SESSION['user_id'];
$active = 'profile';
$error = '';
$success = '';

$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_info'])) {
        $phone = trim($_POST['phone']);
        $age = (int)$_POST['age'];
        $gender = $_POST['gender'];
        $address = trim($_POST['address']);

        $stmt = $pdo->prepare("UPDATE users SET phone=?, age=?, gender=?, address=? WHERE id=?");
        $stmt->execute([$phone, $age, $gender, $address, $user_id]);
        $success = "Profile updated successfully!";
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
    }

    if (isset($_POST['change_password'])) {
        $current = $_POST['current_password'];
        $new = $_POST['new_password'];
        $confirm = $_POST['confirm_password'];

        if (!password_verify($current, $user['password'])) {
            $error = "Current password is incorrect.";
        } elseif (strlen($new) < 6) {
            $error = "New password must be at least 6 characters.";
        } elseif ($new !== $confirm) {
            $error = "New passwords do not match.";
        } else {
            $hash = password_hash($new, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
            $stmt->execute([$hash, $user_id]);
            $success = "Password changed successfully!";
        }
    }
}

function initials($name) {
    $parts = explode(' ', trim($name));
    $i = strtoupper(substr($parts[0], 0, 1));
    if (count($parts) > 1) $i .= strtoupper(substr(end($parts), 0, 1));
    return $i;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>My Profile | MediSlot</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="app">
    <?php include 'includes/sidebar_patient.php'; ?>
    <div class="main">
        <div class="topbar">
            <div><h1>My Profile</h1><div class="greeting">Manage your personal information and account security.</div></div>
        </div>

        <?php if ($error): ?><div class="alert alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
        <?php if ($success): ?><div class="alert alert-success"><?= htmlspecialchars($success) ?></div><?php endif; ?>

        <div class="card" style="max-width:640px;">
            <div style="display:flex; align-items:center; gap:16px; margin-bottom:22px;">
                <div class="doctor-avatar" style="margin-bottom:0; width:70px; height:70px; font-size:1.4rem;"><?= initials($user['name']) ?></div>
                <div>
                    <h3 style="margin-bottom:2px;"><?= htmlspecialchars($user['name']) ?></h3>
                    <div style="color:var(--muted); font-size:0.9rem;"><?= htmlspecialchars($user['email']) ?></div>
                </div>
            </div>

            <h3 style="font-size:0.95rem; margin-bottom:14px;">Personal Information</h3>
            <form method="POST" style="margin-bottom:30px;">
                <div class="form-grid">
                    <div class="field"><label>Phone Number</label><input type="text" name="phone" value="<?= htmlspecialchars($user['phone'] ?? '') ?>"></div>
                    <div class="field"><label>Age</label><input type="number" name="age" value="<?= htmlspecialchars($user['age'] ?? '') ?>"></div>
                    <div class="field">
                        <label>Gender</label>
                        <select name="gender">
                            <?php foreach (['Male','Female','Other'] as $g): ?>
                                <option value="<?= $g ?>" <?= $user['gender'] === $g ? 'selected' : '' ?>><?= $g ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="field full"><label>Address</label><textarea name="address" rows="3"><?= htmlspecialchars($user['address'] ?? '') ?></textarea></div>
                </div>
                <button type="submit" name="update_info" class="btn btn-primary" style="width:auto; padding-left:26px; padding-right:26px;">Save Changes</button>
            </form>

            <h3 style="font-size:0.95rem; margin-bottom:14px; padding-top:20px; border-top:1px solid var(--border);">Change Password</h3>
            <form method="POST">
                <div class="field"><label>Current Password</label><input type="password" name="current_password" required></div>
                <div class="field"><label>New Password</label><input type="password" name="new_password" required></div>
                <div class="field"><label>Confirm New Password</label><input type="password" name="confirm_password" required></div>
                <button type="submit" name="change_password" class="btn btn-primary" style="width:auto; padding-left:26px; padding-right:26px;">Update Password</button>
            </form>
        </div>
    </div>
</div>
</body>
</html>
