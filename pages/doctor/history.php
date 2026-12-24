<?php
// pages/doctor/history.php — Patient visit history
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_role('doctor');

$user = current_user();
$patientId = (int) ($_GET['patient'] ?? 0);

$stmt = $pdo->prepare('SELECT id FROM doctors WHERE user_id = ?');
$stmt->execute([(int) $user['id']]);
$doctorId = (int) $stmt->fetchColumn();

$visits = [];
$error = '';

if (!$doctorId || !$patientId) {
    $error = 'Invalid doctor or patient.';
} else {
    $stmt = $pdo->prepare(
        'SELECT COUNT(*)
         FROM appointments
         WHERE doctor_id = ? AND patient_id = ?'
    );
    $stmt->execute([$doctorId, $patientId]);

    if ((int) $stmt->fetchColumn() === 0) {
        $error = 'You are not allowed to view this patient.';
    } else {
        $stmt = $pdo->prepare(
            'SELECT v.diagnosis, v.prescription, v.created_at, a.appointment_date
             FROM visits v
             INNER JOIN appointments a ON a.id = v.appointment_id
             WHERE a.doctor_id = ? AND a.patient_id = ?
             ORDER BY a.appointment_date DESC, v.created_at DESC'
        );
        $stmt->execute([$doctorId, $patientId]);
        $visits = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

$pageTitle = 'Patient history';
require __DIR__ . '/../../includes/header.php';
?>
<div class="page-head">
    <h1>Patient history</h1>
</div>

<?php if ($error): ?>
    <div class="card">
        <p><?= e($error) ?></p>
    </div>
<?php elseif (!$visits): ?>
    <div class="card">
        <p>No previous visits found.</p>
    </div>
<?php else: ?>
    <?php foreach ($visits as $visit): ?>
        <div class="card" style="margin-bottom: 12px;">
            <p><strong>Date:</strong> <?= e($visit['appointment_date']) ?></p>
            <p><strong>Diagnosis:</strong> <?= e($visit['diagnosis'] ?? '') ?></p>
            <p><strong>Prescription:</strong> <?= nl2br(e($visit['prescription'] ?? '')) ?></p>
        </div>
    <?php endforeach; ?>
<?php endif; ?>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
