<?php
// pages/doctor/lab-result.php — PART B · TASK 5 (your task)
// CREATE: add a lab test to a visit (lab-result.php?visit=...).
//
// What this page must do:
//   1. A form: test name, result, and an optional PDF or photo.
//   2. The five upload checks (Chapter 7 Part 4): who, size, real type, new random name, uploads/ folder.
//   3. INSERT INTO lab_results with the new file name in file_path.
//
// Example to follow: Chapter 7 Part 4 (safe uploads)
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_role('doctor');

// Write your PHP logic here (read input, validate, query the database).


$pageTitle = 'Add lab result';
require __DIR__ . '/../../includes/header.php';
?>
<div class="page-head">
    <h1>Add lab result</h1>
</div>
<div class="card todo-card">
    <span class="todo-tag">Part B · Task 5</span>
    <p>This page is waiting for you. Open <code>pages/doctor/lab-result.php</code> in VS Code and build it.</p>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
