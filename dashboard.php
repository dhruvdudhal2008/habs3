<?php
require_once 'config/db.php';
require_once 'includes/auth_check.php';

$user_id = $_SESSION['user_id'];
$active = 'dashboard';

$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

$stmt = $pdo->prepare("SELECT status, COUNT(*) as cnt FROM appointments WHERE patient_id = ? GROUP BY status");
$stmt->execute([$user_id]);
$statusCounts = ['pending' => 0, 'confirmed' => 0, 'cancelled' => 0, 'completed' => 0];
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
    $statusCounts[$row['status']] = $row['cnt'];
}

// Next upcoming confirmed appointment
$stmt = $pdo->prepare("SELECT a.*, d.name AS doc_name, d.specialization FROM appointments a
    JOIN doctors d ON a.doctor_id = d.id
    WHERE a.patient_id = ? AND a.status = 'confirmed' AND a.appointment_date >= CURDATE()
    ORDER BY a.appointment_date ASC, a.appointment_time ASC LIMIT 1");
$stmt->execute([$user_id]);
$nextAppt = $stmt->fetch(PDO::FETCH_ASSOC);

// Recent appointments
$stmt = $pdo->prepare("SELECT a.*, d.name AS doc_name, d.specialization FROM appointments a
    JOIN doctors d ON a.doctor_id = d.id
    WHERE a.patient_id = ? ORDER BY a.created_at DESC LIMIT 5");
$stmt->execute([$user_id]);
$recent = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stmt = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE patient_id = ? AND status != 'pending' AND seen = 0");
$stmt->execute([$user_id]);
$unreadCount = $stmt->fetchColumn();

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
<title>Dashboard | MediSlot</title>
<link rel="stylesheet" href="assets/css/style.css">
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.0/chart.umd.min.js"></script>
</head>
<body>
<div class="app">
    <?php include 'includes/sidebar_patient.php'; ?>
    <div class="main">
        <div class="topbar">
            <div>
                <h1>Hi, <?= htmlspecialchars(explode(' ', $user['name'])[0]) ?> 👋</h1>
                <div class="greeting">Here's what's happening with your appointments.</div>
            </div>
            <div class="topbar-right">
                <a href="notifications.php" class="bell-wrap">
                    <div class="bell-btn">🔔<?php if ($unreadCount > 0): ?><span class="bell-dot"></span><?php endif; ?></div>
                </a>
                <div class="avatar"><?= initials($user['name']) ?></div>
            </div>
        </div>

        <?php if ($nextAppt): ?>
        <div class="card" style="background:linear-gradient(135deg, var(--teal), var(--teal-dark)); color:#fff; box-shadow:none;">
            <div style="font-size:0.82rem; opacity:0.85; text-transform:uppercase; letter-spacing:0.5px;">Upcoming Appointment</div>
            <h3 style="color:#fff; margin-top:6px;">Dr. <?= htmlspecialchars(str_replace('Dr. ', '', $nextAppt['doc_name'])) ?> — <?= htmlspecialchars($nextAppt['specialization']) ?></h3>
            <div style="margin-top:4px; opacity:0.9;">📅 <?= date('M d, Y', strtotime($nextAppt['appointment_date'])) ?> at <?= date('h:i A', strtotime($nextAppt['appointment_time'])) ?></div>
        </div>
        <?php endif; ?>

        <div class="stats">
            <div class="stat-card"><div class="icon icon-amber">⏳</div><div class="value"><?= $statusCounts['pending'] ?></div><div class="label">Pending</div></div>
            <div class="stat-card"><div class="icon icon-teal">✅</div><div class="value"><?= $statusCounts['confirmed'] ?></div><div class="label">Confirmed</div></div>
            <div class="stat-card"><div class="icon icon-sky">🏁</div><div class="value"><?= $statusCounts['completed'] ?></div><div class="label">Completed</div></div>
            <div class="stat-card"><div class="icon icon-coral">✖</div><div class="value"><?= $statusCounts['cancelled'] ?></div><div class="label">Cancelled</div></div>
        </div>

        <div class="card chart-card">
            <canvas id="statusChart" width="180" height="180" style="max-width:180px;"></canvas>
            <div>
                <h3>Appointment Breakdown</h3>
                <div class="chart-legend">
                    <div class="legend-item"><span class="legend-dot" style="background:#F59E0B;"></span> Pending — <?= $statusCounts['pending'] ?></div>
                    <div class="legend-item"><span class="legend-dot" style="background:#0EA5A5;"></span> Confirmed — <?= $statusCounts['confirmed'] ?></div>
                    <div class="legend-item"><span class="legend-dot" style="background:#3B82F6;"></span> Completed — <?= $statusCounts['completed'] ?></div>
                    <div class="legend-item"><span class="legend-dot" style="background:#FB7185;"></span> Cancelled — <?= $statusCounts['cancelled'] ?></div>
                </div>
            </div>
        </div>

        <div class="card">
            <h3>Recent Appointments</h3>
            <?php if (count($recent) === 0): ?>
                <div class="empty-state"><div class="emoji">🩺</div>No appointments yet. <a href="doctors.php" style="color:var(--teal-dark); font-weight:600;">Book one →</a></div>
            <?php else: ?>
                <table>
                    <tr><th>Doctor</th><th>Date</th><th>Time</th><th>Status</th></tr>
                    <?php foreach ($recent as $r): ?>
                    <tr>
                        <td><?= htmlspecialchars($r['doc_name']) ?><br><span style="color:var(--muted); font-size:0.8rem;"><?= htmlspecialchars($r['specialization']) ?></span></td>
                        <td><?= date('M d, Y', strtotime($r['appointment_date'])) ?></td>
                        <td><?= date('h:i A', strtotime($r['appointment_time'])) ?></td>
                        <td><span class="badge badge-<?= $r['status'] ?>"><?= ucfirst($r['status']) ?></span></td>
                    </tr>
                    <?php endforeach; ?>
                </table>
            <?php endif; ?>
        </div>
    </div>
</div>
<script>
window.addEventListener("load", function () {

    setTimeout(function () {

        new Chart(document.getElementById("statusChart"), {
            type: "doughnut",
            data: {
                labels: ["Pending", "Approved", "Rejected"],
                datasets: [{
                    data: [<?= $pending ?>, <?= $approved ?>, <?= $rejected ?>],
                    backgroundColor: ["#FFB020", "#00C897", "#FF6B6B"],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                cutout: "65%"
            }
        });

    }, 300);

});
</script>
</body>
</html>
