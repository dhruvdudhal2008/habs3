<?php
require_once 'config/db.php';
require_once 'includes/auth_check.php';

$active = 'doctors';

$search = trim($_GET['search'] ?? '');
$spec = trim($_GET['specialization'] ?? '');

$sql = "SELECT * FROM doctors WHERE status = 'active'";
$params = [];
if ($search !== '') { $sql .= " AND name LIKE ?"; $params[] = "%$search%"; }
if ($spec !== '') { $sql .= " AND specialization = ?"; $params[] = $spec; }
$sql .= " ORDER BY name";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$doctors = $stmt->fetchAll(PDO::FETCH_ASSOC);

$specializations = $pdo->query("SELECT DISTINCT specialization FROM doctors WHERE status='active' ORDER BY specialization")->fetchAll(PDO::FETCH_COLUMN);

function initials($name) {
    $parts = explode(' ', trim(str_replace('Dr. ', '', $name)));
    $i = strtoupper(substr($parts[0], 0, 1));
    if (count($parts) > 1) $i .= strtoupper(substr(end($parts), 0, 1));
    return $i;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Find a Doctor | MediSlot</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="app">
    <?php include 'includes/sidebar_patient.php'; ?>
    <div class="main">
        <div class="topbar">
            <div>
                <h1>Find a Doctor</h1>
                <div class="greeting">Browse our specialists and book an appointment.</div>
            </div>
        </div>

        <form method="GET" class="filter-bar">
            <input type="text" name="search" placeholder="Search by doctor name..." value="<?= htmlspecialchars($search) ?>" style="flex:1; min-width:200px;">
            <select name="specialization">
                <option value="">All Specializations</option>
                <?php foreach ($specializations as $s): ?>
                    <option value="<?= htmlspecialchars($s) ?>" <?= $spec === $s ? 'selected' : '' ?>><?= htmlspecialchars($s) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-outline btn-sm">Filter</button>
            <?php if ($search || $spec): ?><a href="doctors.php" class="btn btn-outline btn-sm">Clear</a><?php endif; ?>
        </form>

        <?php if (count($doctors) === 0): ?>
            <div class="card"><div class="empty-state"><div class="emoji">🔍</div>No doctors match your search.</div></div>
        <?php else: ?>
            <div class="doctor-grid">
                <?php foreach ($doctors as $d): ?>
                <div class="doctor-card">
                    <div class="doctor-avatar"><?= initials($d['name']) ?></div>
                    <h4><?= htmlspecialchars($d['name']) ?></h4>
                    <div class="doctor-spec"><?= htmlspecialchars($d['specialization']) ?></div>
                    <div class="doctor-meta">🎓 <?= htmlspecialchars($d['qualification']) ?></div>
                    <div class="doctor-meta">⏱ <?= (int)$d['experience_years'] ?> years experience</div>
                    <div class="doctor-meta">📆 <?= htmlspecialchars($d['days_available']) ?></div>
                    <div class="doctor-fee">₹<?= number_format($d['fee'], 0) ?> <span style="font-size:0.8rem; color:var(--muted); font-weight:400;">/ visit</span></div>
                    <a href="book_appointment.php?doctor_id=<?= $d['id'] ?>" class="btn btn-primary">Book Appointment</a>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>
</body>
</html>
