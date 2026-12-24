<?php
// pages/admin/schedules/create.php — PART B · TASK 1
// CREATE: add a working day for a doctor.
require_once __DIR__ . '/../../../includes/db.php';
require_once __DIR__ . '/../../../includes/auth.php';
require_role('admin');

$doctors = $pdo->query("
    SELECT d.id, u.full_name
    FROM doctors d
    JOIN users u ON d.user_id = u.id
    WHERE u.is_active = 1
    ORDER BY u.full_name
")->fetchAll();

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
$doctorId = '';
$day = '';
$startTime = '';
$endTime = '';
$slotMinutes = '20';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();

    $doctorId = (int) ($_POST['doctor_id'] ?? 0);
    $day = (int) ($_POST['day_of_week'] ?? 0);
    $startTime = trim($_POST['start_time'] ?? '');
    $endTime = trim($_POST['end_time'] ?? '');
    $slotMinutes = (int) ($_POST['slot_minutes'] ?? 20);

    $validDoctor = false;
    foreach ($doctors as $doctor) {
        if ((int) $doctor['id'] === $doctorId) {
            $validDoctor = true;
            break;
        }
    }

    if (!$validDoctor) {
        $errors[] = 'Please choose a valid doctor.';
    }
    if (!isset($days[$day])) {
        $errors[] = 'Please choose a valid day.';
    }
    if (
        !preg_match('/^\d{2}:\d{2}$/', $startTime) ||
        !preg_match('/^\d{2}:\d{2}$/', $endTime) ||
        $startTime >= $endTime
    ) {
        $errors[] = 'Start time must be before end time.';
    }
    if ($slotMinutes < 1 || $slotMinutes > 120) {
        $errors[] = 'Slot minutes must be between 1 and 120.';
    }

    if ($validDoctor && isset($days[$day])) {
        $check = $pdo->prepare("
            SELECT id
            FROM doctor_schedules
            WHERE doctor_id = ? AND day_of_week = ?
        ");
        $check->execute([$doctorId, $day]);
        if ($check->fetch()) {
            $errors[] = 'This doctor already has a schedule on this day.';
        }
    }

    if (!$errors) {
        $stmt = $pdo->prepare("
            INSERT INTO doctor_schedules (doctor_id, day_of_week, start_time, end_time, slot_minutes)
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->execute([$doctorId, $day, $startTime, $endTime, $slotMinutes]);
        flash('success', 'Doctor schedule added successfully.');
        redirect('/pages/admin/schedules/index.php');
    }
}

$pageTitle = 'Add schedule';
require __DIR__ . '/../../../includes/header.php';
?>
<div class="card form-card">
    <h1>Add doctor schedule</h1>

    <?php foreach ($errors as $error): ?>
        <div class="alert alert-error"><?= e($error) ?></div>
    <?php endforeach; ?>

    <form method="post">
        <?= csrf_field() ?>

        <label>Doctor
            <select name="doctor_id" required>
                <option value="">Choose doctor</option>
                <?php foreach ($doctors as $doctor): ?>
                    <option value="<?= (int) $doctor['id'] ?>" <?= $doctorId == $doctor['id'] ? 'selected' : '' ?>>
                        <?= e($doctor['full_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>

        <label>Working day
            <select name="day_of_week" required>
                <option value="">Choose day</option>
                <?php foreach ($days as $number => $name): ?>
                    <option value="<?= $number ?>" <?= $day == $number ? 'selected' : '' ?>>
                        <?= e($name) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>

        <div class="grid2">
            <label>Start time
                <input type="time" name="start_time" value="<?= e($startTime) ?>" required>
            </label>
            <label>End time
                <input type="time" name="end_time" value="<?= e($endTime) ?>" required>
            </label>
        </div>

        <label>Slot minutes
            <input type="number" name="slot_minutes" min="1" max="120" value="<?= e($slotMinutes) ?>" required>
        </label>

        <button class="btn btn-primary">Save schedule</button>
        <a href="index.php" class="btn btn-light">Cancel</a>
    </form>
</div>
<?php require __DIR__ . '/../../../includes/footer.php'; ?>
