<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_role('doctor');

$user = current_user();
$stmt = $pdo->prepare('SELECT id FROM doctors WHERE user_id = ?');
$stmt->execute([(int) $user['id']]);
$doctorId = $stmt->fetchColumn();

$visitId = (int) ($_GET['visit'] ?? $_POST['visit_id'] ?? 0);
if (!$doctorId || !$visitId) {
    die('Invalid visit.');
}

$stmt = $pdo->prepare(
    'SELECT v.id, u.full_name AS patient_name
     FROM visits v
     JOIN appointments a ON a.id = v.appointment_id
     JOIN patients p ON p.id = a.patient_id
     JOIN users u ON u.id = p.user_id
     WHERE v.id = ? AND a.doctor_id = ?'
);
$stmt->execute([$visitId, $doctorId]);
$visit = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$visit) {
    die('You are not allowed to add results to this visit.');
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $testName = trim($_POST['test_name'] ?? '');
    $resultText = trim($_POST['result'] ?? '');

    if ($testName === '') {
        $error = 'Test name is required.';
    } elseif (strlen($testName) > 100 || strlen($resultText) > 255) {
        $error = 'The test name or result is too long.';
    } else {
        $filePath = null;
        $upload = $_FILES['lab_file'] ?? null;

        if ($upload && $upload['error'] !== UPLOAD_ERR_NO_FILE) {
            if ($upload['error'] !== UPLOAD_ERR_OK) {
                $error = 'File upload failed.';
            } elseif ($upload['size'] > 5 * 1024 * 1024) {
                $error = 'File must be 5 MB or smaller.';
            } else {
                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $mimeType = $finfo->file($upload['tmp_name']);
                $allowedTypes = [
                    'application/pdf' => 'pdf',
                    'image/jpeg' => 'jpg',
                    'image/png' => 'png'
                ];

                if (!isset($allowedTypes[$mimeType])) {
                    $error = 'Only PDF, JPG and PNG files are allowed.';
                } elseif (!is_uploaded_file($upload['tmp_name'])) {
                    $error = 'Invalid uploaded file.';
                } else {
                    $newFileName = bin2hex(random_bytes(16)) . '.' . $allowedTypes[$mimeType];
                    $uploadFolder = __DIR__ . '/../../uploads/';

                    if (!is_dir($uploadFolder)) {
                        $error = 'The uploads folder does not exist.';
                    } elseif (!is_writable($uploadFolder)) {
                        $error = 'The uploads folder is not writable.';
                    } else {
                        $destination = $uploadFolder . $newFileName;
                        if (move_uploaded_file($upload['tmp_name'], $destination)) {
                            $filePath = $newFileName;
                        } else {
                            $error = 'Could not save the uploaded file.';
                        }
                    }
                }
            }
        }

        if ($error === '') {
            try {
                $stmt = $pdo->prepare(
                    'INSERT INTO lab_results (visit_id, test_name, result, file_path) VALUES (?, ?, ?, ?)'
                );
                $stmt->execute([$visitId, $testName, $resultText, $filePath]);
                $success = 'Lab result saved successfully.';
            } catch (PDOException $e) {
                if ($filePath && is_file(__DIR__ . '/../../uploads/' . $filePath)) {
                    unlink(__DIR__ . '/../../uploads/' . $filePath);
                }
                $error = 'Could not save the lab result.';
            }
        }
    }
}

$pageTitle = 'Add lab result';
require __DIR__ . '/../../includes/header.php';
?>
<div class="page-head">
    <h1>Add lab result</h1>
</div>
<div class="card form-card">
    <p><strong>Patient:</strong> <?= e($visit['patient_name']) ?></p>
    <?php if ($error): ?>
        <div class="alert alert-error"><?= e($error) ?></div>
    <?php endif; ?>
    <?php if ($success): ?>
        <div class="alert alert-success"><?= e($success) ?></div>
    <?php endif; ?>
    <form method="POST" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <input type="hidden" name="visit_id" value="<?= e($visitId) ?>">
        <label>Test Name
            <input type="text" name="test_name" maxlength="100" required>
        </label>
        <label>Result
            <input type="text" name="result" maxlength="255">
        </label>
        <label>Upload PDF or Photo (Optional)
            <input type="file" name="lab_file" accept=".pdf,.jpg,.jpeg,.png">
        </label>
        <p class="muted">Maximum file size: 5 MB.</p>
        <button type="submit" class="btn btn-primary">Save Lab Result</button>
        <a href="today.php" class="btn btn-light">Back</a>
    </form>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>