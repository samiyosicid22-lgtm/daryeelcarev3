<?php
// pages/doctor/no-show.php
// Mark a booked appointment for the current doctor as no-show.

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_role('doctor');

// Only a POST form with a valid CSRF token may change data.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/pages/doctor/today.php');
}
check_csrf();

$user = current_user();
$stmt = $pdo->prepare('SELECT id FROM doctors WHERE user_id = ?');
$stmt->execute([(int) $user['id']]);
$doctorId = $stmt->fetchColumn();

$appointmentId = (int) ($_POST['appointment_id'] ?? 0);
$stmt = $pdo->prepare(
    "UPDATE appointments SET status = 'no_show'
     WHERE id = ? AND doctor_id = ? AND status = 'booked'"
);
$stmt->execute([$appointmentId, $doctorId]);

if ($stmt->rowCount() === 1) {
    flash('success', 'Appointment marked as no-show.');
} else {
    flash('error', 'Appointment could not be marked as no-show.');
}

redirect('/pages/doctor/today.php');
