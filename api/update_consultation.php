<?php
/**
 * API: Update Consultation Status
 */
header('Content-Type: application/json');
require_once __DIR__ . '/../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'POST method required']);
    exit;
}

$pdo = getDBConnection();

$consultId = (int)($_POST['consultation_id'] ?? 0);
$status = $_POST['status'] ?? '';
$summary = $_POST['doctor_summary'] ?? null;

if (!$consultId || !$status) {
    echo json_encode(['success' => false, 'message' => 'Consultation ID and status required']);
    exit;
}

$validStatuses = ['Completed', 'Cancelled', 'No-Show'];
if (!in_array($status, $validStatuses)) {
    echo json_encode(['success' => false, 'message' => 'Invalid status']);
    exit;
}

try {
    $stmt = $pdo->prepare("UPDATE consultations SET status = ?, doctor_summary = ? WHERE id = ?");
    $stmt->execute([$status, $summary, $consultId]);

    echo json_encode(['success' => true, 'message' => "Consultation marked as {$status}"]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
