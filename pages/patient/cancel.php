<?php
// pages/patient/cancel.php
// Cancel one upcoming appointment belonging to the current patient.

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_role('patient');

// Only a POST form with a valid token may change data (Chapter 7).
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/pages/patient/my-appointments.php');
}
check_csrf();

$user = current_user();
$stmt = $pdo->prepare('SELECT id FROM patients WHERE user_id = ?');
$stmt->execute([(int) $user['id']]);
$patientId = $stmt->fetchColumn();

$appointmentId = (int) ($_POST['appointment_id'] ?? 0);
$cancelReason = trim($_POST['cancel_reason'] ?? '');

if (!$patientId || !$appointmentId || $cancelReason === '') {
    flash('error', 'Please provide a cancellation reason.');
    redirect('/pages/patient/my-appointments.php');
}

// BR-4: verify ownership and future timing.
$stmt = $pdo->prepare(
    'SELECT id, appointment_date, appointment_time, status
     FROM appointments
     WHERE id = ? AND patient_id = ?'
);
$stmt->execute([$appointmentId, $patientId]);
$appointment = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$appointment) {
    flash('error', 'Appointment not found.');
    redirect('/pages/patient/my-appointments.php');
}

$appointmentDateTime = strtotime(
    $appointment['appointment_date'] . ' ' . $appointment['appointment_time']
);

if ($appointment['status'] !== 'booked' || $appointmentDateTime <= time()) {
    flash('error', 'This appointment cannot be cancelled.');
    redirect('/pages/patient/my-appointments.php');
}

// BR-6: cancel the booking and deactivate its slot.
$stmt = $pdo->prepare(
    "UPDATE appointments
     SET status = 'cancelled', cancel_reason = ?, slot_active = NULL
     WHERE id = ? AND patient_id = ? AND status = 'booked'"
);
$stmt->execute([$cancelReason, $appointmentId, $patientId]);

if ($stmt->rowCount() > 0) {
    flash('success', 'Appointment cancelled successfully.');
} else {
    flash('error', 'The appointment could not be cancelled.');
}

redirect('/pages/patient/my-appointments.php');
