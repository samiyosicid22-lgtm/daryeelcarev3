<?php
// pages/admin/dashboard.php — only a logged-in admin can open this page
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_role('admin');

// Count today's appointments by status.
$stmt = $pdo->prepare(
    'SELECT status, COUNT(*) AS total
     FROM appointments
     WHERE appointment_date = ?
     GROUP BY status'
);
$stmt->execute([date('Y-m-d')]);
$counts = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
$totalAppointments = array_sum($counts);
$completed = $counts['completed'] ?? 0;
$cancelled = $counts['cancelled'] ?? 0;
$noShows = $counts['no_show'] ?? 0;

$user = current_user();
$pageTitle = 'Admin dashboard';
require __DIR__ . '/../../includes/header.php';
?>
<section class="welcome">
    <div>
        <p class="eyebrow">Admin dashboard</p>
        <h1>Welcome, <?= e($user['name']) ?></h1>
        <p>You are logged in as <b>admin</b>. Manage the clinic below.</p>
    </div>
    <span class="chip"><i class="icon ic-calendar"></i> <?= date('l, j F Y') ?></span>
</section>

<div class="section section-head"><h2>Manage the clinic</h2></div>
<div class="tiles">
    <a class="tile" href="<?= BASE_URL ?>/pages/admin/departments/index.php">
        <span class="icon-box"><i class="icon ic-building"></i></span>
        <b>Departments</b><span>Add and edit clinic sections</span><em>Open</em>
    </a>
    <a class="tile" href="<?= BASE_URL ?>/pages/admin/doctors/index.php">
        <span class="icon-box"><i class="icon ic-users"></i></span>
        <b>Doctors</b><span>Add, edit and deactivate doctors</span><em>Open</em>
    </a>
    <a class="tile" href="<?= BASE_URL ?>/pages/admin/schedules/index.php">
        <span class="icon-box"><i class="icon ic-clock"></i></span>
        <b>Schedules</b><span>Working days and hours</span><em>Your task</em>
    </a>
    <div class="tile">
        <span class="icon-box"><i class="icon ic-chart"></i></span>
        <b>Today in numbers</b><span>Appointments, visits, no-shows</span><em>Your task</em>
    </div>
    <div class="dashboard-card">
    <h3>Today's Appointments</h3>
    <p><?= e($totalAppointments) ?></p>
</div>
<div class="dashboard-card">
    <h3>Completed Visits</h3>
    <p><?= e($completed) ?></p>
</div>
<div class="dashboard-card">
    <h3>Cancelled Appointments</h3>
    <p><?= e($cancelled) ?></p>
</div>
<div class="dashboard-card">
    <h3>No-shows</h3>
    <p><?= e($noShows) ?></p>
</div>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
