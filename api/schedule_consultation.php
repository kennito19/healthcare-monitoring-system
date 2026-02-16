<?php
/**
 * API: Schedule Consultation
 */
header('Content-Type: application/json');
require_once __DIR__ . '/../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'POST method required']);
    exit;
}

$pdo = getDBConnection();

$doctorId = (int)($_POST['doctor_id'] ?? 0);
$patientId = (int)($_POST['patient_id'] ?? 0);
$date = $_POST['scheduled_date'] ?? '';
$time = $_POST['scheduled_time'] ?? '';
$type = $_POST['consultation_type'] ?? 'Video';
$duration = (int)($_POST['duration_minutes'] ?? 30);
$reason = $_POST['reason'] ?? '';

if (!$doctorId || !$patientId || !$date || !$time) {
    echo json_encode(['success' => false, 'message' => 'All fields are required']);
    exit;
}

try {
    $stmt = $pdo->prepare("
        INSERT INTO consultations (doctor_id, patient_id, scheduled_date, scheduled_time, duration_minutes, consultation_type, status, reason)
        VALUES (?, ?, ?, ?, ?, ?, 'Scheduled', ?)
    ");
    $stmt->execute([$doctorId, $patientId, $date, $time, $duration, $type, $reason]);

    echo json_encode(['success' => true, 'message' => 'Consultation scheduled successfully', 'id' => $pdo->lastInsertId()]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
