<?php
/**
 * API: Get Patient Detail for Doctor Dashboard (AJAX)
 */
header('Content-Type: application/json');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../ai/engine.php';

$pdo = getDBConnection();
$ai = new AIEngine();

$patientId = (int)($_GET['patient_id'] ?? 0);
if (!$patientId) {
    echo json_encode(['success' => false, 'message' => 'Patient ID required']);
    exit;
}

// Patient info
$stmt = $pdo->prepare("SELECT p.*, CONCAT(d.first_name, ' ', d.last_name) as doctor_name FROM patients p LEFT JOIN doctors d ON p.assigned_doctor_id = d.id WHERE p.id = ?");
$stmt->execute([$patientId]);
$patient = $stmt->fetch();

if (!$patient) {
    echo json_encode(['success' => false, 'message' => 'Patient not found']);
    exit;
}

// Health logs (last 30 days)
$stmt = $pdo->prepare("SELECT * FROM health_logs WHERE patient_id = ? ORDER BY log_date DESC, log_time DESC LIMIT 30");
$stmt->execute([$patientId]);
$healthLogs = $stmt->fetchAll();

// Chart data (7 days)
$d7 = USE_SQLITE ? "date('now', '-7 days')" : "CURDATE() - INTERVAL 7 DAY";
$stmt = $pdo->prepare("SELECT log_date, AVG(blood_sugar) as avg_bs, AVG(blood_pressure_systolic) as avg_sys, AVG(blood_pressure_diastolic) as avg_dia, AVG(heart_rate) as avg_hr, AVG(oxygen_saturation) as avg_spo2 FROM health_logs WHERE patient_id = ? AND log_date >= {$d7} GROUP BY log_date ORDER BY log_date ASC");
$stmt->execute([$patientId]);
$chartData7 = $stmt->fetchAll();

// Chart data (30 days)
$d30 = USE_SQLITE ? "date('now', '-30 days')" : "CURDATE() - INTERVAL 30 DAY";
$stmt = $pdo->prepare("SELECT log_date, AVG(blood_sugar) as avg_bs, AVG(blood_pressure_systolic) as avg_sys, AVG(blood_pressure_diastolic) as avg_dia, AVG(heart_rate) as avg_hr, AVG(oxygen_saturation) as avg_spo2 FROM health_logs WHERE patient_id = ? AND log_date >= {$d30} GROUP BY log_date ORDER BY log_date ASC");
$stmt->execute([$patientId]);
$chartData30 = $stmt->fetchAll();

// Medications
$stmt = $pdo->prepare("SELECT m.*, (SELECT ma.status FROM medication_adherence ma WHERE ma.medication_id = m.id ORDER BY ma.log_date DESC LIMIT 1) as last_adherence FROM medications m WHERE m.patient_id = ? AND m.status = 'Active'");
$stmt->execute([$patientId]);
$medications = $stmt->fetchAll();

// Alerts
$stmt = $pdo->prepare("SELECT * FROM alerts WHERE patient_id = ? ORDER BY created_at DESC LIMIT 10");
$stmt->execute([$patientId]);
$alerts = $stmt->fetchAll();

// Notes
$stmt = $pdo->prepare("SELECT dn.*, CONCAT(d.first_name, ' ', d.last_name) as author FROM doctor_notes dn JOIN doctors d ON dn.doctor_id = d.id WHERE dn.patient_id = ? ORDER BY dn.created_at DESC LIMIT 10");
$stmt->execute([$patientId]);
$notes = $stmt->fetchAll();

// AI Analysis
$summary = $ai->getHealthSummary($patientId);
$trends = $ai->detectTrends($patientId, 7);
$riskScore = $ai->calculateRiskScore($patientId);

echo json_encode([
    'success' => true,
    'patient' => $patient,
    'health_logs' => $healthLogs,
    'chart_data_7' => $chartData7,
    'chart_data_30' => $chartData30,
    'medications' => $medications,
    'alerts' => $alerts,
    'notes' => $notes,
    'summary' => $summary,
    'trends' => $trends,
    'risk_score' => $riskScore
]);
