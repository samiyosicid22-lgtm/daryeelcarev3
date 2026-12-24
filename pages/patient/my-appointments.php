<?php
// pages/patient/my-appointments.php — patient's own appointments
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_role('patient');

$user = current_user();

$stmt = $pdo->prepare('SELECT id FROM patients WHERE user_id = ?');
$stmt->execute([(int) $user['id']]);
$patientId = $stmt->fetchColumn();

if (!$patientId) {
    $pageTitle = 'My appointments';
    require __DIR__ . '/../../includes/header.php';
    echo '<div class="page-head"><h1>My appointments</h1></div>';
    echo '<div class="alert alert-error">Patient profile not found.</div>';
    require __DIR__ . '/../../includes/footer.php';
    exit;
}

$stmt = $pdo->prepare(
    'SELECT a.id, a.appointment_date, a.appointment_time,
            a.reason, a.status, u.full_name AS doctor_name
     FROM appointments a
     JOIN doctors d ON d.id = a.doctor_id
     JOIN users u ON u.id = d.user_id
     WHERE a.patient_id = ?
     ORDER BY a.appointment_date DESC, a.appointment_time DESC'
);
$stmt->execute([(int) $patientId]);
$appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = 'My appointments';
require __DIR__ . '/../../includes/header.php';
?>

<div class="page-head">
    <h1>My appointments</h1>
</div>

<?php if (!$appointments): ?>
    <div class="card">
        <p>You do not have any appointments.</p>
    </div>
<?php else: ?>
    <div class="card">
        <table>
            <thead>
                <tr>
                    <th>Doctor</th>
                    <th>Date</th>
                    <th>Time</th>
                    <th>Reason</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($appointments as $appointment): ?>
                <?php
                $appointmentDateTime = strtotime($appointment['appointment_date'] . ' ' . $appointment['appointment_time']);
                $canCancel = $appointment['status'] === 'booked' && $appointmentDateTime !== false && $appointmentDateTime > time();
                ?>
                <tr>
                    <td><?= e($appointment['doctor_name']) ?></td>
                    <td><?= e($appointment['appointment_date']) ?></td>
                    <td><?= e($appointment['appointment_time']) ?></td>
                    <td><?= e($appointment['reason']) ?></td>
                    <td><?= e($appointment['status']) ?></td>
                    <td>
                        <?php if ($canCancel): ?>
                            <form method="POST" action="cancel.php">
                                <?= csrf_field() ?>
                                <input type="hidden" name="appointment_id" value="<?= e($appointment['id']) ?>">
                                <input type="text" name="cancel_reason" maxlength="255" placeholder="Reason for cancellation" required>
                                <button type="submit">Cancel</button>
                            </form>
                        <?php else: ?>
                            -
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
