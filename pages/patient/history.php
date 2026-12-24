<?php
// pages/patient/history.php — READ: the patient's past visits.
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_role('patient');

$user = current_user();
$stmt = $pdo->prepare('SELECT id FROM patients WHERE user_id = ?');
$stmt->execute([(int) $user['id']]);
$patientId = $stmt->fetchColumn();

$visits = [];
if ($patientId) {
    $stmt = $pdo->prepare(
        'SELECT v.id AS visit_id, v.diagnosis, v.prescription,
                v.notes, a.appointment_date, u.full_name AS doctor_name
         FROM visits v
         JOIN appointments a ON a.id = v.appointment_id
         JOIN doctors d ON d.id = a.doctor_id
         JOIN users u ON u.id = d.user_id
         WHERE a.patient_id = ?
         ORDER BY a.appointment_date DESC, v.id DESC'
    );
    $stmt->execute([(int) $patientId]);
    $visits = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
}

$pageTitle = 'My history';
require __DIR__ . '/../../includes/header.php';
?>
<div class="page-head">
    <h1>My history</h1>
</div>

<div class="card">
    <h2>My Medical History</h2>

    <?php if (!$patientId): ?>
        <p>Patient profile not found.</p>
    <?php elseif (!$visits): ?>
        <p>No medical history found.</p>
    <?php else: ?>
        <?php foreach ($visits as $visit): ?>
            <section style="border:1px solid #ccc; padding:12px; margin-bottom:15px;">
                <h3>Visit Date: <?= e($visit['appointment_date']) ?></h3>
                <p><strong>Doctor:</strong> <?= e($visit['doctor_name']) ?></p>
                <p><strong>Diagnosis:</strong> <?= e($visit['diagnosis'] ?? '') ?></p>
                <p><strong>Prescription:</strong> <?= nl2br(e($visit['prescription'] ?? '')) ?></p>
                <?php if (!empty($visit['notes'])): ?>
                    <p><strong>Notes:</strong> <?= nl2br(e($visit['notes'])) ?></p>
                <?php endif; ?>

                <h4>Lab Results</h4>
                
         <?php
        $labStmt = $pdo->prepare(
            'SELECT test_name, result, file_path, created_at
             FROM lab_results
             WHERE visit_id = ?
             ORDER BY created_at DESC'
        );
        $labStmt->execute([$visit['visit_id']]);
        $labResults = $labStmt->fetchAll(PDO::FETCH_ASSOC);
        ?>
        <?php if (!$labResults): ?>
            <p>No lab results available.</p>
        <?php else: ?>
            <?php foreach ($labResults as $lab): ?>
                <div>
                    <p><strong>Test:</strong> <?= e($lab['test_name']) ?></p>
                    <p><strong>Result:</strong> <?= e($lab['result'] ?? '') ?></p>
                    <p><strong>Date:</strong> <?= e($lab['created_at']) ?></p>
                    <?php if (!empty($lab['file_path'])): ?>
                        <a href="../../uploads/<?= rawurlencode(basename($lab['file_path'])) ?>"
                           target="_blank" rel="noopener">
                            View Lab File
                        </a>
                    <?php endif; ?>
                </div>
                <hr>
            <?php endforeach; ?>
        <?php endif; ?>
    </section>
                <?php
                $labStmt = $pdo->prepare(
                    'SELECT test_name, result, file_path, created_at
                     FROM lab_results
                     WHERE visit_id = ?
                     ORDER BY created_at DESC'
                );
                $labStmt->execute([(int) $visit['visit_id']]);
                $labResults = $labStmt->fetchAll(PDO::FETCH_ASSOC);
                ?>

                <?php if (!$labResults): ?>
                    <p>No lab results available.</p>
                <?php else: ?>
                    <?php foreach ($labResults as $lab): ?>
                        <div>
                            <p><strong>Test:</strong> <?= e($lab['test_name']) ?></p>
                            <p><strong>Result:</strong> <?= e($lab['result'] ?? '') ?></p>
                            <p><strong>Date:</strong> <?= e($lab['created_at']) ?></p>
                            <?php if (!empty($lab['file_path'])):
                                $labFile = rawurlencode(basename(str_replace('\\', '/', $lab['file_path'])));
                            ?>
                                <a href="<?= e('/daryeelcare/uploads/' . $labFile) ?>" target="_blank" rel="noopener">View Lab File</a>
                            <?php endif; ?>
                        </div>
                        <hr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </section>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
