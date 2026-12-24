<?php
// pages/admin/schedules/index.php — Doctor schedule list
require_once __DIR__ . '/../../../includes/db.php';
require_once __DIR__ . '/../../../includes/auth.php';
require_role('admin');

$stmt = $pdo->query("
    SELECT
        ds.id,
        u.full_name,
        ds.day_of_week,
        ds.start_time,
        ds.end_time,
        ds.slot_minutes
    FROM doctor_schedules ds
    JOIN doctors d ON ds.doctor_id = d.id
    JOIN users u ON d.user_id = u.id
    ORDER BY u.full_name, ds.day_of_week, ds.start_time
");
$schedules = $stmt->fetchAll();

$days = [
    1 => 'Monday',
    2 => 'Tuesday',
    3 => 'Wednesday',
    4 => 'Thursday',
    5 => 'Friday',
    6 => 'Saturday',
    7 => 'Sunday'
];

$pageTitle = 'Doctor schedules';
require __DIR__ . '/../../../includes/header.php';
?>
<div class="page-head">
    <h1>Doctor schedules</h1>
    <a href="create.php" class="btn btn-primary">+ Add schedule</a>
</div>

<table class="table">
    <thead>
        <tr>
            <th>Doctor</th>
            <th>Day</th>
            <th>Start</th>
            <th>End</th>
            <th>Slot length</th>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($schedules as $schedule): ?>
            <tr>
                <td><?= e($schedule['full_name']) ?></td>
                <td><?= e($days[(int)$schedule['day_of_week']] ?? 'Unknown') ?></td>
                <td><?= e($schedule['start_time']) ?></td>
                <td><?= e($schedule['end_time']) ?></td>
                <td><?= (int)$schedule['slot_minutes'] ?> minutes</td>
                <td class="row-actions">
                    <a class="btn btn-light btn-sm" href="edit.php?id=<?= (int)$schedule['id'] ?>">Edit</a>
                    <form method="post" action="delete.php" class="inline" onsubmit="return confirm('Delete this schedule?')">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= (int)$schedule['id'] ?>">
                        <button type="submit" class="btn btn-light btn-sm">Delete</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>

        <?php if (!$schedules): ?>
            <tr>
                <td colspan="6" class="muted">No schedules found.</td>
            </tr>
        <?php endif; ?>
    </tbody>
</table>

<?php require __DIR__ . '/../../../includes/footer.php'; ?>
