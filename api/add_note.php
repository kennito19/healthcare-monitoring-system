<?php
/**
 * API: Add Doctor Note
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
$noteType = $_POST['note_type'] ?? 'General';
$title = $_POST['title'] ?? '';
$content = $_POST['content'] ?? '';

if (!$doctorId || !$patientId || !$content) {
    echo json_encode(['success' => false, 'message' => 'Doctor, patient and content are required']);
    exit;
}

try {
    $stmt = $pdo->prepare("INSERT INTO doctor_notes (doctor_id, patient_id, note_type, title, content) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$doctorId, $patientId, $noteType, $title, $content]);

    echo json_encode(['success' => true, 'message' => 'Note added successfully', 'id' => $pdo->lastInsertId()]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
