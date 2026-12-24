<?php
// pages/patient/book.php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_role('patient');

$user = current_user();
$userId = (int) $user['id'];
$stmt = $pdo->prepare('SELECT id FROM patients WHERE user_id = ?');
$stmt->execute([$userId]);
$patientId = $stmt->fetchColumn();

if (!$patientId) {
    die('Patient profile not found.');
}

$departments = $pdo->query(
    'SELECT id, name FROM departments WHERE is_active = 1 ORDER BY name'
)->fetchAll(PDO::FETCH_ASSOC);

$doctors = [];
$freeTimes = [];
$error = '';
$success = '';
$departmentId = (int) ($_GET['department'] ?? $_POST['department'] ?? 0);
$doctorId = (int) ($_GET['doctor'] ?? $_POST['doctor'] ?? 0);
$date = trim((string) ($_GET['date'] ?? $_POST['date'] ?? ''));

function getFreeTimes(PDO $pdo, int $doctorId, string $date): array
{
    $day = (int) date('N', strtotime($date));

    $stmt = $pdo->prepare(
        'SELECT start_time, end_time, slot_minutes
         FROM doctor_schedules
         WHERE doctor_id = ? AND day_of_week = ?'
    );
    $stmt->execute([$doctorId, $day]);
    $schedule = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$schedule) {
        return [];
    }

    $stmt = $pdo->prepare(
        'SELECT appointment_time
         FROM appointments
         WHERE doctor_id = ? AND appointment_date = ? AND slot_active = 1'
    );
    $stmt->execute([$doctorId, $date]);
    $taken = array_map(
        fn($time) => substr((string) $time, 0, 5),
        $stmt->fetchAll(PDO::FETCH_COLUMN)
    );

    $free = [];
    $time = strtotime($schedule['start_time']);
    $end = strtotime($schedule['end_time']);
    $slotMinutes = max(1, (int) $schedule['slot_minutes']);

    while ($time < $end) {
        $current = date('H:i', $time);
        $isFutureToday = $date !== date('Y-m-d') || $time > time();

        if (!in_array($current, $taken, true) && $isFutureToday) {
            $free[] = $current;
        }

        $time += $slotMinutes * 60;
    }

    return $free;
}

function validBookingDate(string $date): bool
{
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        return false;
    }

    $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
    return $parsed !== false
        && $parsed->format('Y-m-d') === $date
        && $date >= date('Y-m-d')
        && $date <= date('Y-m-d', strtotime('+30 days'));
}

if ($departmentId > 0) {
    $stmt = $pdo->prepare(
        'SELECT d.id, u.full_name
         FROM doctors d
         JOIN users u ON u.id = d.user_id
         WHERE d.department_id = ? AND u.is_active = 1
         ORDER BY u.full_name'
    );
    $stmt->execute([$departmentId]);
    $doctors = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['book_appointment'])) {
    check_csrf();

    $selectedTime = trim((string) ($_POST['appointment_time'] ?? ''));
    $reason = trim((string) ($_POST['reason'] ?? ''));

    if (!$doctorId || !$departmentId || !$date || !$selectedTime) {
        $error = 'Please choose a department, doctor, date and time.';
    } elseif (!validBookingDate($date)) {
        $error = 'Choose a date from today up to the next 30 days.';
    } elseif (strlen($reason) > 255) {
        $error = 'The reason must be 255 characters or less.';
    } else {
        $stmt = $pdo->prepare(
            'SELECT id FROM doctors WHERE id = ? AND department_id = ?'
        );
        $stmt->execute([$doctorId, $departmentId]);

        if (!$stmt->fetchColumn()) {
            $error = 'The selected doctor is not valid.';
        } else {
            $available = getFreeTimes($pdo, $doctorId, $date);

            if (!in_array($selectedTime, $available, true)) {
                $error = 'This time is no longer available. Please choose another time.';
            } else {
                try {
                    $stmt = $pdo->prepare(
                        "INSERT INTO appointments
                         (patient_id, doctor_id, appointment_date, appointment_time, reason, status, slot_active)
                         VALUES (?, ?, ?, ?, ?, 'booked', 1)"
                    );
                    $stmt->execute([$patientId, $doctorId, $date, $selectedTime, $reason]);
                    $success = 'Your appointment has been booked successfully.';
                } catch (PDOException $e) {
                    $error = 'This time has just been booked. Please choose another time.';
                }
            }
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'GET'
    && $departmentId > 0
    && $doctorId > 0
    && $date !== ''
) {
    if (!validBookingDate($date)) {
        $error = 'Choose a date from today up to the next 30 days.';
    } else {
        $stmt = $pdo->prepare('SELECT id FROM doctors WHERE id = ? AND department_id = ?');
        $stmt->execute([$doctorId, $departmentId]);

        if (!$stmt->fetchColumn()) {
            $error = 'The selected doctor is not valid.';
        } else {
            $freeTimes = getFreeTimes($pdo, $doctorId, $date);
        }
    }
}

$pageTitle = 'Book an appointment';
require __DIR__ . '/../../includes/header.php';
?>
<div class="page-head">
    <h1>Book an appointment</h1>
</div>

<div class="card">
    <?php if ($error): ?>
        <p style="color:red"><?= e($error) ?></p>
    <?php endif; ?>
    <?php if ($success): ?>
        <p style="color:green"><?= e($success) ?></p>
    <?php endif; ?>

    
<form method="GET">
    <label>Department</label>
    <select name="department" required onchange="this.form.submit()">
        <option value="">Choose department</option>
        <?php foreach ($departments as $department): ?>
            <option value="<?= e($department['id']) ?>"
                <?= $departmentId === (int) $department['id'] ? 'selected' : '' ?>>
                <?= e($department['name']) ?>
            </option>
        <?php endforeach; ?>
    </select>

    <label>Doctor</label>
    <select name="doctor">
        <option value="">Choose doctor</option>
        <?php foreach ($doctors as $doctor): ?>
            <option value="<?= e($doctor['id']) ?>"
                <?= $doctorId === (int) $doctor['id'] ? 'selected' : '' ?>>
                <?= e($doctor['full_name']) ?>
            </option>
        <?php endforeach; ?>
    </select>

    <label>Date</label>
    <input type="date" name="date"
           min="<?= e(date('Y-m-d')) ?>"
           max="<?= e(date('Y-m-d', strtotime('+30 days'))) ?>"
           value="<?= e($date) ?>">

    <button type="submit">Show Free Times</button>
</form>

    <?php if ($freeTimes): ?>
        <hr>
        <h3>Available times</h3>
        <form method="POST">
            <?= csrf_field() ?>
            <input type="hidden" name="department" value="<?= e($departmentId) ?>">
            <input type="hidden" name="doctor" value="<?= e($doctorId) ?>">
            <input type="hidden" name="date" value="<?= e($date) ?>">

            <?php foreach ($freeTimes as $time): ?>
                <label>
                    <input type="radio" name="appointment_time" value="<?= e($time) ?>" required>
                    <?= e($time) ?>
                </label><br>
            <?php endforeach; ?>

            <label for="reason">Reason for appointment</label>
            <textarea id="reason" name="reason" maxlength="255"></textarea>

            <button type="submit" name="book_appointment">Book appointment</button>
        </form>
    <?php elseif ($_SERVER['REQUEST_METHOD'] === 'GET' && $departmentId > 0 && $doctorId > 0 && $date !== '' && !$error): ?>
        <p>No free times are available for this date.</p>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
