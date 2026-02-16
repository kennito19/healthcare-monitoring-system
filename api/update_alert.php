<?php
/**
 * API: Update Alert Status (mark read, resolve)
 */
header('Content-Type: application/json');
require_once __DIR__ . '/../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'POST method required']);
    exit;
}

$pdo = getDBConnection();

$alertId = (int)($_POST['alert_id'] ?? 0);
$action = $_POST['action'] ?? '';

if (!$alertId || !$action) {
    echo json_encode(['success' => false, 'message' => 'Alert ID and action required']);
    exit;
}

try {
    switch ($action) {
        case 'mark_read_doctor':
            $stmt = $pdo->prepare("UPDATE alerts SET is_read_doctor = 1 WHERE id = ?");
            $stmt->execute([$alertId]);
            break;
        case 'mark_read_patient':
            $stmt = $pdo->prepare("UPDATE alerts SET is_read_patient = 1 WHERE id = ?");
            $stmt->execute([$alertId]);
            break;
        case 'resolve':
            $doctorId = (int)($_POST['doctor_id'] ?? 0);
            $stmt = $pdo->prepare("UPDATE alerts SET is_resolved = 1, resolved_by = ?, resolved_at = ? WHERE id = ?");
            $stmt->execute([$doctorId, date('Y-m-d H:i:s'), $alertId]);
            break;
        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
            exit;
    }

    echo json_encode(['success' => true, 'message' => 'Alert updated']);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
