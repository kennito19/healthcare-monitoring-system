<?php
/**
 * API: Log Medication Adherence
 */
header('Content-Type: application/json');
require_once __DIR__ . '/../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'POST method required']);
    exit;
}

$pdo = getDBConnection();

$patientId = (int)($_POST['patient_id'] ?? 0);
$medicationId = (int)($_POST['medication_id'] ?? 0);
$status = $_POST['status'] ?? 'Taken';

if (!$patientId || !$medicationId) {
    echo json_encode(['success' => false, 'message' => 'Patient ID and Medication ID required']);
    exit;
}

try {
    $stmt = $pdo->prepare("
        INSERT INTO medication_adherence (patient_id, medication_id, log_date, status, taken_at, notes)
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    $takenAt = $status === 'Taken' ? date('Y-m-d H:i:s') : null;
    $stmt->execute([$patientId, $medicationId, date('Y-m-d'), $status, $takenAt, $_POST['notes'] ?? null]);

    // If missed, generate a warning alert
    if ($status === 'Missed') {
        $medStmt = $pdo->prepare("SELECT medication_name FROM medications WHERE id = ?");
        $medStmt->execute([$medicationId]);
        $med = $medStmt->fetch();

        $patStmt = $pdo->prepare("SELECT assigned_doctor_id, first_name, last_name FROM patients WHERE id = ?");
        $patStmt->execute([$patientId]);
        $pat = $patStmt->fetch();

        $alertStmt = $pdo->prepare("INSERT INTO alerts (patient_id, doctor_id, alert_type, title, message) VALUES (?, ?, 'Yellow', ?, ?)");
        $alertStmt->execute([
            $patientId,
            $pat['assigned_doctor_id'],
            "Missed Medication: {$med['medication_name']}",
            "Patient {$pat['first_name']} {$pat['last_name']} missed their {$med['medication_name']} dose today."
        ]);
    }

    echo json_encode(['success' => true, 'message' => "Medication logged as {$status}"]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
