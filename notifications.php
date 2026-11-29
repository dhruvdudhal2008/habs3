<?php
require_once 'config/db.php';
require_once 'includes/auth_check.php';

$user_id = $_SESSION['user_id'];
$active = 'notifications';

$stmt = $pdo->prepare("SELECT a.*, d.name AS doc_name FROM appointments a
    JOIN doctors d ON a.doctor_id = d.id
    WHERE a.patient_id = ? AND a.status != 'pending'
    ORDER BY a.reviewed_on DESC");
$stmt->execute([$user_id]);
$notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

$pdo->prepare("UPDATE appointments SET seen = 1 WHERE patient_id = ? AND status != 'pending'")->execute([$user_id]);

function timeAgo($datetime) {
    if (!$datetime) return '';
    $diff = time() - strtotime($datetime);
    if ($diff < 60) return "just now";
    if ($diff < 3600) return floor($diff / 60) . " min ago";
    if ($diff < 86400) return floor($diff / 3600) . " hr ago";
    return floor($diff / 86400) . " day(s) ago";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Notifications | MediSlot</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="app">
    <?php include 'includes/sidebar_patient.php'; ?>
    <div class="main">
        <div class="topbar">
            <div><h1>Notifications</h1><div class="greeting">Updates on your appointment requests.</div></div>
        </div>

        <div class="card">
            <?php if (count($notifications) === 0): ?>
                <div class="empty-state"><div class="emoji">🔕</div>No notifications yet.</div>
            <?php else: ?>
                <?php foreach ($notifications as $n): ?>
                    <?php
                        $map = [
                            'confirmed' => ['✅', 'icon-teal', 'confirmed'],
                            'cancelled' => ['✖', 'icon-coral', 'cancelled'],
                            'completed' => ['🏁', 'icon-sky', 'marked as completed'],
                        ];
                        [$icon, $cls, $label] = $map[$n['status']] ?? ['🔔', 'icon-teal', $n['status']];
                        $msg = "Your appointment with {$n['doc_name']} on " . date('M d, Y', strtotime($n['appointment_date'])) . " was $label.";
                    ?>
                    <div class="notif-item" style="display:flex; gap:14px; padding:16px; border-radius:14px; border:1px solid var(--border); margin-bottom:10px;">
                        <div class="icon <?= $cls ?>" style="width:38px; height:38px; flex-shrink:0;"><?= $icon ?></div>
                        <div>
                            <div><?= htmlspecialchars($msg) ?></div>
                            <?php if ($n['admin_remarks']): ?><div style="color:var(--muted); font-size:0.85rem; margin-top:4px;">Remark: <?= htmlspecialchars($n['admin_remarks']) ?></div><?php endif; ?>
                            <div style="color:var(--muted); font-size:0.78rem; margin-top:3px;"><?= timeAgo($n['reviewed_on']) ?></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>
</body>
</html>
