<?php
// pages/doctor/visit.php — record the visit for a booked appointment
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_role('doctor');

$user = current_user();
$stmt = $pdo->prepare('SELECT id FROM doctors WHERE user_id = ?');
$stmt->execute([(int) $user['id']]);
$doctorId = $stmt->fetchColumn();

$appointmentId = (int) ($_GET['appointment'] ?? $_POST['appointment_id'] ?? 0);
if (!$doctorId || !$appointmentId) {
    die('Invalid appointment.');
}

$stmt = $pdo->prepare(
    "SELECT a.id, a.appointment_date, a.appointment_time, u.full_name AS patient_name
     FROM appointments a
     JOIN patients p ON p.id = a.patient_id
     JOIN users u ON u.id = p.user_id
     WHERE a.id = ? AND a.doctor_id = ? AND a.status = 'booked'"
);
$stmt->execute([$appointmentId, $doctorId]);
$appointment = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$appointment) {
    die('Appointment not found, or it is not available for a visit.');
}

$error = '';
$diagnosis = '';
$prescription = '';
$notes = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();

    $diagnosis = trim($_POST['diagnosis'] ?? '');
    $prescription = trim($_POST['prescription'] ?? '');
    $notes = trim($_POST['notes'] ?? '');

    if ($diagnosis === '') {
        $error = 'Diagnosis is required.';
    } elseif (strlen($diagnosis) > 255) {
        $error = 'Diagnosis is too long.';
    } else {
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare(
                'INSERT INTO visits (appointment_id, diagnosis, prescription, notes) VALUES (?, ?, ?, ?)'
            );
            $stmt->execute([$appointmentId, $diagnosis, $prescription, $notes]);

            $stmt = $pdo->prepare(
                "UPDATE appointments
                 SET status = 'completed'
                 WHERE id = ? AND doctor_id = ? AND status = 'booked'"
            );
            $stmt->execute([$appointmentId, $doctorId]);

            if ($stmt->rowCount() !== 1) {
                throw new Exception('Appointment status could not be updated.');
            }

            $pdo->commit();
            redirect('today.php');
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = 'The visit could not be saved. Please check the appointment.';
        }
    }
}

$pageTitle = 'Record a visit';
require __DIR__ . '/../../includes/header.php';
?>
<div class="page-head">
    <h1>Record a visit</h1>
</div>

<div class="card">
    <p><strong>Patient:</strong> <?= e($appointment['patient_name']) ?></p>
    <p><strong>Date:</strong> <?= e($appointment['appointment_date']) ?></p>
    <p><strong>Time:</strong> <?= e($appointment['appointment_time']) ?></p>

    <?php if ($error): ?>
        <p style="color:red"><?= e($error) ?></p>
    <?php endif; ?>

    <form method="POST">
        <?= csrf_field() ?>
        <input type="hidden" name="appointment_id" value="<?= e($appointmentId) ?>">

        <label for="diagnosis">Diagnosis</label>
        <input id="diagnosis" type="text" name="diagnosis" maxlength="255" required
               value="<?= e($diagnosis) ?>">

        <label for="prescription">Prescription</label>
        <textarea id="prescription" name="prescription"><?= e($prescription) ?></textarea>

        <label for="notes">Notes</label>
        <textarea id="notes" name="notes"><?= e($notes) ?></textarea>

        <button type="submit">Save Visit</button>
    </form>
</div>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
