<?php
/**
 * API: Log Patient Vitals
 * POST - Submit daily health data
 */
header('Content-Type: application/json');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../ai/engine.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'POST method required']);
    exit;
}

$pdo = getDBConnection();
$ai = new AIEngine();

$patientId = (int)($_POST['patient_id'] ?? 0);
if (!$patientId) {
    echo json_encode(['success' => false, 'message' => 'Patient ID required']);
    exit;
}

$logData = [
    'blood_sugar' => !empty($_POST['blood_sugar']) ? (float)$_POST['blood_sugar'] : null,
    'blood_pressure_systolic' => !empty($_POST['blood_pressure_systolic']) ? (int)$_POST['blood_pressure_systolic'] : null,
    'blood_pressure_diastolic' => !empty($_POST['blood_pressure_diastolic']) ? (int)$_POST['blood_pressure_diastolic'] : null,
    'heart_rate' => !empty($_POST['heart_rate']) ? (int)$_POST['heart_rate'] : null,
    'temperature' => !empty($_POST['temperature']) ? (float)$_POST['temperature'] : null,
    'oxygen_saturation' => !empty($_POST['oxygen_saturation']) ? (float)$_POST['oxygen_saturation'] : null,
    'mood' => $_POST['mood'] ?? 'Good',
    'symptoms' => $_POST['symptoms'] ?? null,
    'notes' => $_POST['notes'] ?? null,
    'entry_method' => $_POST['entry_method'] ?? 'Manual',
];

// AI Analysis
$analysis = $ai->analyzeHealthLog($logData);

try {
    $stmt = $pdo->prepare("
        INSERT INTO health_logs (patient_id, log_date, log_time, blood_sugar, blood_pressure_systolic, blood_pressure_diastolic, heart_rate, temperature, oxygen_saturation, mood, symptoms, notes, entry_method, alert_level)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        $patientId,
        date('Y-m-d'),
        date('H:i:s'),
        $logData['blood_sugar'],
        $logData['blood_pressure_systolic'],
        $logData['blood_pressure_diastolic'],
        $logData['heart_rate'],
        $logData['temperature'],
        $logData['oxygen_saturation'],
        $logData['mood'],
        $logData['symptoms'],
        $logData['notes'],
        $logData['entry_method'],
        $analysis['alert_level']
    ]);

    $logId = $pdo->lastInsertId();

    // Generate alerts if needed
    if (!empty($analysis['alerts'])) {
        $ai->generateAlerts($patientId, $logId, $analysis);
    }

    // Recalculate risk score
    $riskScore = $ai->calculateRiskScore($patientId);

    echo json_encode([
        'success' => true,
        'message' => 'Health log saved successfully',
        'log_id' => $logId,
        'analysis' => $analysis,
        'risk_score' => $riskScore
    ]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
