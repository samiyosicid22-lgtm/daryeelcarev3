<?php
// pages/admin/schedules/delete.php — PART B · TASK 1 (your task)
// DELETE: remove one working day (a real DELETE is fine here).
//
// What this file must do:
//   1. Read the id from $_POST.
//   2. DELETE FROM doctor_schedules WHERE id = ?
//   3. flash() a message and go back to the list.
//
// Example to follow: pages/admin/departments/toggle.php
require_once __DIR__ . '/../../../includes/db.php';
require_once __DIR__ . '/../../../includes/auth.php';
require_role('admin');


// Only a POST form with a valid token may change data (Chapter 7)
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/pages/admin/schedules/index.php');
}
check_csrf();

// Write your code here.


redirect('/pages/admin/schedules/index.php');
