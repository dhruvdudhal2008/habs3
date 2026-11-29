<?php
require_once 'config/db.php';
require_once 'includes/auth_check.php';

$user_id = $_SESSION['user_id'];
$active = 'doctors';
$error = '';
$success = '';

$doctor_id = (int)($_GET['doctor_id'] ?? $_POST['doctor_id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM doctors WHERE id = ? AND status = 'active'");
$stmt->execute([$doctor_id]);
$doctor = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$doctor) {
    header("Location: doctors.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $date = $_POST['appointment_date'];
    $time = $_POST['appointment_time'];
    $reason = trim($_POST['reason']);

    $dayName = date('D', strtotime($date));
    $availableDays = array_map('trim', explode(',', $doctor['days_available']));

    if (strtotime($date) < strtotime(date('Y-m-d'))) {
        $error = "Please choose a valid future date.";
    } elseif (!in_array($dayName, $availableDays)) {
        $error = "Dr. " . str_replace('Dr. ', '', $doctor['name']) . " is not available on this day. Available days: " . $doctor['days_available'];
    } elseif (empty($reason)) {
        $error = "Please briefly describe your reason for the visit.";
    } else {
        // check double-booking for same doctor/date/time
        $stmt = $pdo->prepare("SELECT id FROM appointments WHERE doctor_id = ? AND appointment_date = ? AND appointment_time = ? AND status IN ('pending','confirmed')");
        $stmt->execute([$doctor_id, $date, $time]);
        if ($stmt->fetch()) {
            $error = "This time slot is already booked. Please choose another time.";
        } else {
            $stmt = $pdo->prepare("INSERT INTO appointments (patient_id, doctor_id, appointment_date, appointment_time, reason) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$user_id, $doctor_id, $date, $time, $reason]);
            $success = "Appointment request submitted! You'll be notified once it's confirmed.";
        }
    }
}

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
<title>Book Appointment | MediSlot</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="app">
    <?php include 'includes/sidebar_patient.php'; ?>
    <div class="main">
        <div class="topbar">
            <div>
                <h1>Book Appointment</h1>
                <div class="greeting">Choose a date and time that works for you.</div>
            </div>
        </div>

        <div class="card" style="max-width:640px;">
            <div style="display:flex; gap:16px; align-items:center; margin-bottom:22px; padding-bottom:20px; border-bottom:1px solid var(--border);">
                <div class="doctor-avatar" style="margin-bottom:0;"><?= initials($doctor['name']) ?></div>
                <div>
                    <h3 style="margin-bottom:2px;"><?= htmlspecialchars($doctor['name']) ?></h3>
                    <div class="doctor-spec"><?= htmlspecialchars($doctor['specialization']) ?></div>
                    <div class="doctor-meta">Fee: ₹<?= number_format($doctor['fee'], 0) ?> · Available: <?= htmlspecialchars($doctor['days_available']) ?> · <?= date('h:i A', strtotime($doctor['available_from'])) ?>–<?= date('h:i A', strtotime($doctor['available_to'])) ?></div>
                </div>
            </div>

            <?php if ($error): ?><div class="alert alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
            <?php if ($success): ?><div class="alert alert-success"><?= htmlspecialchars($success) ?></div><?php endif; ?>

            <form method="POST">
                <input type="hidden" name="doctor_id" value="<?= $doctor['id'] ?>">
                <div class="form-grid">
                    <div class="field">
                        <label>Appointment Date</label>
                        <input type="date" name="appointment_date" required min="<?= date('Y-m-d') ?>">
                    </div>
                    <div class="field">
                        <label>Preferred Time</label>
                        <input type="time" name="appointment_time" required>
                    </div>
                    <div class="field full">
                        <label>Reason for Visit</label>
                        <textarea name="reason" rows="4" required placeholder="Briefly describe your symptoms or reason for the visit..."></textarea>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary" style="width:auto; padding-left:28px; padding-right:28px;">Confirm Booking</button>
            </form>
        </div>
    </div>
</div>
</body>
</html>
