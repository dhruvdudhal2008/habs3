<?php
require_once 'config/db.php';
require_once 'includes/auth_check.php';

$user_id = $_SESSION['user_id'];
$active = 'appointments';
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_id'])) {
    $id = (int)$_POST['cancel_id'];
    $stmt = $pdo->prepare("UPDATE appointments SET status='cancelled' WHERE id=? AND patient_id=? AND status IN ('pending','confirmed')");
    $stmt->execute([$id, $user_id]);
    $msg = "Appointment cancelled.";
}

$stmt = $pdo->prepare("SELECT a.*, d.name AS doc_name, d.specialization, d.fee FROM appointments a
    JOIN doctors d ON a.doctor_id = d.id
    WHERE a.patient_id = ? ORDER BY a.appointment_date DESC, a.appointment_time DESC");
$stmt->execute([$user_id]);
$appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>My Appointments | MediSlot</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="app">
    <?php include 'includes/sidebar_patient.php'; ?>
    <div class="main">
        <div class="topbar">
            <div>
                <h1>My Appointments</h1>
                <div class="greeting">All your upcoming and past visits.</div>
            </div>
        </div>

        <?php if ($msg): ?><div class="alert alert-success"><?= htmlspecialchars($msg) ?></div><?php endif; ?>

        <div class="card">
            <?php if (count($appointments) === 0): ?>
                <div class="empty-state"><div class="emoji">📭</div>No appointments found. <a href="doctors.php" style="color:var(--teal-dark); font-weight:600;">Book one →</a></div>
            <?php else: ?>
                <table>
                    <tr><th>Doctor</th><th>Date</th><th>Time</th><th>Fee</th><th>Status</th><th>Action</th></tr>
                    <?php foreach ($appointments as $a): ?>
                    <tr>
                        <td><?= htmlspecialchars($a['doc_name']) ?><br><span style="color:var(--muted); font-size:0.8rem;"><?= htmlspecialchars($a['specialization']) ?></span></td>
                        <td><?= date('M d, Y', strtotime($a['appointment_date'])) ?></td>
                        <td><?= date('h:i A', strtotime($a['appointment_time'])) ?></td>
                        <td>₹<?= number_format($a['fee'], 0) ?></td>
                        <td><span class="badge badge-<?= $a['status'] ?>"><?= ucfirst($a['status']) ?></span></td>
                        <td>
                            <?php if (in_array($a['status'], ['pending', 'confirmed'])): ?>
                            <form method="POST" onsubmit="return confirm('Cancel this appointment?')">
                                <input type="hidden" name="cancel_id" value="<?= $a['id'] ?>">
                                <button type="submit" class="btn btn-sm btn-reject">Cancel</button>
                            </form>
                            <?php else: ?>
                                <span style="color:var(--muted); font-size:0.85rem;">—</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </table>
            <?php endif; ?>
        </div>
    </div>
</div>
</body>
</html>
