<?php
// pages/admin/schedules/edit.php — PART B · TASK 1
// UPDATE: change the hours of one working day (edit.php?id=...).

require_once __DIR__ . '/../../../includes/db.php';
require_once __DIR__ . '/../../../includes/auth.php';
require_role('admin');

$id = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM doctor_schedules WHERE id = ?");
$stmt->execute([$id]);
$schedule = $stmt->fetch();

if (!$schedule) {
    flash('error', 'Schedule not found.');
    redirect('/pages/admin/schedules/index.php');
}

$days = [
    1 => 'Monday',
    2 => 'Tuesday',
    3 => 'Wednesday',
    4 => 'Thursday',
    5 => 'Friday',
    6 => 'Saturday',
    7 => 'Sunday'
];

$errors = [];
$startTime = $schedule['start_time'];
$endTime = $schedule['end_time'];
$slotMinutes = $schedule['slot_minutes'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();

    $startTime = trim($_POST['start_time'] ?? '');
    $endTime = trim($_POST['end_time'] ?? '');
    $slotMinutes = (int) ($_POST['slot_minutes'] ?? 0);

    if (!preg_match('/^\d{2}:\d{2}$/', $startTime) ||
        !preg_match('/^\d{2}:\d{2}$/', $endTime) ||
        $startTime >= $endTime) {
        $errors[] = 'Start time must be before end time.';
    }

    if ($slotMinutes < 1 || $slotMinutes > 120) {
        $errors[] = 'Slot minutes must be between 1 and 120.';
    }

    if (!$errors) {
        $stmt = $pdo->prepare("UPDATE doctor_schedules SET start_time = ?, end_time = ?, slot_minutes = ? WHERE id = ?");
        $stmt->execute([$startTime, $endTime, $slotMinutes, $id]);

        flash('success', 'Schedule updated successfully.');
        redirect('/pages/admin/schedules/index.php');
    }
}

$pageTitle = 'Edit schedule';
require __DIR__ . '/../../../includes/header.php';
?>
<div class="card form-card">
    <h1>Edit doctor schedule</h1>
    <p>Working day: <b><?= e($days[$schedule['day_of_week']] ?? 'Unknown') ?></b></p>

    <?php foreach ($errors as $error): ?>
        <div class="alert alert-error"><?= e($error) ?></div>
    <?php endforeach; ?>

    <form method="post">
        <?= csrf_field() ?>

        <label>Start time
            <input type="time" name="start_time" value="<?= e($startTime) ?>" required>
        </label>

        <label>End time
            <input type="time" name="end_time" value="<?= e($endTime) ?>" required>
        </label>

        <label>Slot minutes
            <input type="number" name="slot_minutes" min="1" max="120" value="<?= e($slotMinutes) ?>" required>
        </label>

        <button class="btn btn-primary">Update schedule</button>
        <a href="index.php" class="btn btn-light">Cancel</a>
    </form>
</div>
<?php require __DIR__ . '/../../../includes/footer.php'; ?>
