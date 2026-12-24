<?php
// pages/doctor/today.php — Today's appointments for the signed-in doctor.
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_role('doctor');

$user = current_user();

// Get this doctor's id from the linked user account.
$stmt = $pdo->prepare('SELECT id FROM doctors WHERE user_id = ?');
$stmt->execute([(int) $user['id']]);
$doctorId = $stmt->fetchColumn();

if (!$doctorId) {
    die('Doctor profile not found.');
}

// Load only today's appointments for this doctor, earliest first.
$stmt = $pdo->prepare(
    'SELECT a.id, a.appointment_time, a.reason, a.status,
            p.id AS patient_id, u.full_name AS patient_name,
            v.id AS visit_id
     FROM appointments a
     JOIN patients p ON p.id = a.patient_id
     JOIN users u ON u.id = p.user_id
     LEFT JOIN visits v ON v.appointment_id = a.id
     WHERE a.doctor_id = ? AND a.appointment_date = CURDATE()
     ORDER BY a.appointment_time ASC'
);
$stmt->execute([$doctorId]);
$appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = "Today's appointments";
require __DIR__ . '/../../includes/header.php';
?>
<div class="page-head">
    <h1>Today's appointments</h1>
</div>

<div class="card">
<?php if (!$appointments): ?>
    <p>You have no appointments today.</p>
<?php else: ?>
    <table border="1" cellpadding="8">
        <thead>
            <tr>
                <th>Time</th>
                <th>Patient</th>
                <th>Reason</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($appointments as $appointment): ?>
            <tr>
                <td><?= e($appointment['appointment_time']) ?></td>
                <td><?= e($appointment['patient_name']) ?></td>
                <td><?= e($appointment['reason']) ?></td>
                <td><?= e($appointment['status']) ?></td>
                <td>
                    <?php if ($appointment['status'] === 'booked'): ?>
                        <a href="visit.php?appointment=<?= e($appointment['id']) ?>">Record Visit</a>
                        <form method="POST" action="no-show.php" style="display:inline">
                            <?= csrf_field() ?>
                            <input type="hidden" name="appointment_id" value="<?= e($appointment['id']) ?>">
                            <button type="submit">Mark No-show</button>
                        </form>
                    <?php endif; ?>
                    <?php if ($appointment['status'] === 'completed' && $appointment['visit_id']): ?>
                    <a href="lab-result.php?visit=<?= e($appointment['visit_id']) ?>">Add Lab Result</a>
                <?php endif; ?>
                    <a href="history.php?patient=<?= e($appointment['patient_id']) ?>">History</a>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>
</div>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
