<?php
/**
 * Patient Dashboard
 * Full functionality: View vitals, log data, track medications, view alerts, consultations
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../ai/engine.php';

$pdo = getDBConnection();
$patientId = isset($_GET['patient_id']) ? (int)$_GET['patient_id'] : 1;

// Get patient info
$stmt = $pdo->prepare("SELECT p.*, CONCAT(d.first_name, ' ', d.last_name) as doctor_name, d.specialization as doctor_spec FROM patients p LEFT JOIN doctors d ON p.assigned_doctor_id = d.id WHERE p.id = ?");
$stmt->execute([$patientId]);
$patient = $stmt->fetch();
if (!$patient) { header('Location: ../index.php'); exit; }

// AI Analysis
$ai = new AIEngine();
$summary = $ai->getHealthSummary($patientId);
$trends = $ai->detectTrends($patientId, 7);
$riskData = $ai->calculateRiskScore($patientId);

// Get health logs (last 30 days)
$stmt = $pdo->prepare("SELECT * FROM health_logs WHERE patient_id = ? ORDER BY log_date DESC, log_time DESC LIMIT 30");
$stmt->execute([$patientId]);
$healthLogs = $stmt->fetchAll();

// Get medications
$stmt = $pdo->prepare("SELECT m.*, CONCAT(d.first_name, ' ', d.last_name) as prescriber FROM medications m LEFT JOIN doctors d ON m.prescribed_by = d.id WHERE m.patient_id = ? AND m.status = 'Active'");
$stmt->execute([$patientId]);
$medications = $stmt->fetchAll();

// Get recent medication adherence
$stmt = $pdo->prepare("SELECT ma.*, med.medication_name FROM medication_adherence ma JOIN medications med ON ma.medication_id = med.id WHERE ma.patient_id = ? ORDER BY ma.log_date DESC LIMIT 20");
$stmt->execute([$patientId]);
$adherenceLogs = $stmt->fetchAll();

// Get alerts
$stmt = $pdo->prepare("SELECT * FROM alerts WHERE patient_id = ? ORDER BY created_at DESC LIMIT 20");
$stmt->execute([$patientId]);
$alerts = $stmt->fetchAll();

// Get upcoming consultations
$stmt = $pdo->prepare("SELECT c.*, CONCAT(d.first_name, ' ', d.last_name) as doctor_name, d.specialization FROM consultations c JOIN doctors d ON c.doctor_id = d.id WHERE c.patient_id = ? AND c.status = 'Scheduled' ORDER BY c.scheduled_date ASC");
$stmt->execute([$patientId]);
$consultations = $stmt->fetchAll();

// Chart data (last 7 days)
$d7sql = USE_SQLITE ? "date('now', '-7 days')" : "CURDATE() - INTERVAL 7 DAY";
$stmt = $pdo->prepare("SELECT log_date, AVG(blood_sugar) as avg_bs, AVG(blood_pressure_systolic) as avg_sys, AVG(blood_pressure_diastolic) as avg_dia, AVG(heart_rate) as avg_hr, AVG(temperature) as avg_temp, AVG(oxygen_saturation) as avg_spo2 FROM health_logs WHERE patient_id = ? AND log_date >= {$d7sql} GROUP BY log_date ORDER BY log_date ASC");
$stmt->execute([$patientId]);
$chartData = $stmt->fetchAll();

$chartLabels = json_encode(array_map(fn($r) => date('M d', strtotime($r['log_date'])), $chartData));
$chartBS = json_encode(array_map(fn($r) => round($r['avg_bs'], 1), $chartData));
$chartSys = json_encode(array_map(fn($r) => round($r['avg_sys'], 1), $chartData));
$chartDia = json_encode(array_map(fn($r) => round($r['avg_dia'], 1), $chartData));
$chartHR = json_encode(array_map(fn($r) => round($r['avg_hr'], 1), $chartData));
$chartSpo2 = json_encode(array_map(fn($r) => round($r['avg_spo2'], 1), $chartData));

$pageTitle = "Patient Dashboard - " . $patient['first_name'];
$baseUrl = getenv('RENDER') ? '' : '/data2';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <link rel="stylesheet" href="<?= $baseUrl ?>/assets/css/style.css">
</head>
<body class="dashboard-body">

<!-- Sidebar -->
<nav class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <div class="sidebar-brand">
            <div class="brand-logo"><i class="fas fa-heartbeat"></i></div>
            <div>
                <h5>HealthMonitor</h5>
                <span class="badge bg-info-subtle text-info">Patient</span>
            </div>
        </div>
    </div>
    <div class="sidebar-user">
        <div class="user-avatar patient-avatar-sm">
            <?= strtoupper($patient['first_name'][0] . $patient['last_name'][0]) ?>
        </div>
        <div>
            <div class="user-name"><?= htmlspecialchars($patient['first_name'] . ' ' . $patient['last_name']) ?></div>
            <div class="user-role">Patient ID: #<?= $patient['id'] ?></div>
        </div>
    </div>
    <ul class="sidebar-nav">
        <li class="nav-item active" data-section="overview">
            <i class="fas fa-th-large"></i><span>Overview</span>
        </li>
        <li class="nav-item" data-section="log-vitals">
            <i class="fas fa-notes-medical"></i><span>Log Vitals</span>
        </li>
        <li class="nav-item" data-section="health-history">
            <i class="fas fa-history"></i><span>Health History</span>
        </li>
        <li class="nav-item" data-section="medications">
            <i class="fas fa-pills"></i><span>Medications</span>
        </li>
        <li class="nav-item" data-section="alerts-section">
            <i class="fas fa-bell"></i><span>Alerts</span>
            <?php $unread = count(array_filter($alerts, fn($a) => !$a['is_read_patient'])); if ($unread > 0): ?>
                <span class="nav-badge"><?= $unread ?></span>
            <?php endif; ?>
        </li>
        <li class="nav-item" data-section="consultations-section">
            <i class="fas fa-calendar-check"></i><span>Consultations</span>
        </li>
        <li class="nav-item" data-section="profile-section">
            <i class="fas fa-user-cog"></i><span>My Profile</span>
        </li>
    </ul>
    <div class="sidebar-footer">
        <a href="../index.php" class="btn-back"><i class="fas fa-sign-out-alt"></i> <span>Switch Role</span></a>
    </div>
</nav>

<!-- Main Content -->
<div class="main-content" id="mainContent">

    <!-- Top Bar -->
    <div class="topbar">
        <button class="sidebar-toggle" id="sidebarToggle"><i class="fas fa-bars"></i></button>
        <div class="topbar-right">
            <div class="risk-indicator risk-<?= strtolower($patient['risk_level']) ?>">
                <i class="fas fa-shield-alt"></i>
                Risk: <?= $patient['risk_level'] ?>
                <?php if ($riskData): ?> (<?= $riskData['score'] ?>%)<?php endif; ?>
            </div>
            <div class="topbar-time" id="currentTime"></div>
        </div>
    </div>

    <!-- ========== OVERVIEW SECTION ========== -->
    <div class="content-section active" id="section-overview">
        <div class="section-header">
            <h2><i class="fas fa-th-large me-2"></i>Dashboard Overview</h2>
            <p>Welcome back, <?= htmlspecialchars($patient['first_name']) ?>. Here's your health summary.</p>
        </div>

        <!-- Quick Stats -->
        <div class="stats-grid">
            <div class="stat-card stat-blue">
                <div class="stat-icon"><i class="fas fa-tint"></i></div>
                <div class="stat-info">
                    <div class="stat-value"><?= $summary['latest_log']['blood_sugar'] ?? '--' ?></div>
                    <div class="stat-label">Blood Sugar (mg/dL)</div>
                </div>
                <?php if ($trends['status'] === 'success' && isset($trends['trends']['blood_sugar'])): ?>
                    <div class="stat-trend trend-<?= $trends['trends']['blood_sugar']['direction'] ?>">
                        <i class="fas fa-arrow-<?= $trends['trends']['blood_sugar']['direction'] === 'increasing' ? 'up' : ($trends['trends']['blood_sugar']['direction'] === 'decreasing' ? 'down' : 'right') ?>"></i>
                        <?= abs($trends['trends']['blood_sugar']['change_percent']) ?>%
                    </div>
                <?php endif; ?>
            </div>
            <div class="stat-card stat-red">
                <div class="stat-icon"><i class="fas fa-heart"></i></div>
                <div class="stat-info">
                    <div class="stat-value"><?= ($summary['latest_log']['blood_pressure_systolic'] ?? '--') . '/' . ($summary['latest_log']['blood_pressure_diastolic'] ?? '--') ?></div>
                    <div class="stat-label">Blood Pressure (mmHg)</div>
                </div>
                <?php if ($trends['status'] === 'success' && isset($trends['trends']['blood_pressure_systolic'])): ?>
                    <div class="stat-trend trend-<?= $trends['trends']['blood_pressure_systolic']['direction'] ?>">
                        <i class="fas fa-arrow-<?= $trends['trends']['blood_pressure_systolic']['direction'] === 'increasing' ? 'up' : ($trends['trends']['blood_pressure_systolic']['direction'] === 'decreasing' ? 'down' : 'right') ?>"></i>
                        <?= abs($trends['trends']['blood_pressure_systolic']['change_percent']) ?>%
                    </div>
                <?php endif; ?>
            </div>
            <div class="stat-card stat-green">
                <div class="stat-icon"><i class="fas fa-lungs"></i></div>
                <div class="stat-info">
                    <div class="stat-value"><?= $summary['latest_log']['oxygen_saturation'] ?? '--' ?>%</div>
                    <div class="stat-label">Oxygen Saturation</div>
                </div>
            </div>
            <div class="stat-card stat-purple">
                <div class="stat-icon"><i class="fas fa-pills"></i></div>
                <div class="stat-info">
                    <div class="stat-value"><?= $summary['adherence_rate'] ?>%</div>
                    <div class="stat-label">Medication Adherence</div>
                </div>
            </div>
        </div>

        <!-- Charts Row -->
        <div class="row g-4 mt-2">
            <div class="col-lg-8">
                <div class="card-dark">
                    <div class="card-dark-header">
                        <h3><i class="fas fa-chart-line me-2"></i>7-Day Vitals Trend</h3>
                        <div class="chart-toggle">
                            <button class="chart-btn active" data-chart="bs">Blood Sugar</button>
                            <button class="chart-btn" data-chart="bp">Blood Pressure</button>
                            <button class="chart-btn" data-chart="hr">Heart Rate</button>
                            <button class="chart-btn" data-chart="spo2">SpO2</button>
                        </div>
                    </div>
                    <div class="card-dark-body chart-container">
                        <canvas id="vitalsChart"></canvas>
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="card-dark h-100">
                    <div class="card-dark-header">
                        <h3><i class="fas fa-brain me-2"></i>AI Risk Score</h3>
                    </div>
                    <div class="card-dark-body text-center">
                        <div class="risk-gauge">
                            <canvas id="riskGauge" width="200" height="200"></canvas>
                            <div class="risk-gauge-value">
                                <span class="risk-number"><?= $riskData['score'] ?? 0 ?></span>
                                <span class="risk-label-sm"><?= $riskData['risk_level'] ?? 'N/A' ?> Risk</span>
                            </div>
                        </div>
                        <?php if ($riskData && !empty($riskData['factors'])): ?>
                        <div class="risk-factors mt-3">
                            <h6 class="text-muted mb-2">Key Factors</h6>
                            <?php foreach (array_slice($riskData['factors'], 0, 4) as $key => $val): ?>
                                <span class="factor-badge"><?= ucwords(str_replace('_', ' ', $key)) ?>: <?= ucwords(str_replace('_', ' ', $val)) ?></span>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Alerts & Upcoming Consultations -->
        <div class="row g-4 mt-2">
            <div class="col-lg-6">
                <div class="card-dark">
                    <div class="card-dark-header">
                        <h3><i class="fas fa-bell me-2"></i>Recent Alerts</h3>
                    </div>
                    <div class="card-dark-body">
                        <?php if (empty($alerts)): ?>
                            <div class="empty-state"><i class="fas fa-check-circle"></i><p>No alerts. All clear!</p></div>
                        <?php else: ?>
                            <?php foreach (array_slice($alerts, 0, 5) as $alert): ?>
                            <div class="alert-item alert-<?= strtolower($alert['alert_type']) ?>">
                                <div class="alert-icon">
                                    <i class="fas fa-<?= $alert['alert_type'] === 'Red' ? 'exclamation-triangle' : ($alert['alert_type'] === 'Yellow' ? 'exclamation-circle' : 'check-circle') ?>"></i>
                                </div>
                                <div class="alert-content">
                                    <div class="alert-title"><?= htmlspecialchars($alert['title']) ?></div>
                                    <div class="alert-msg"><?= htmlspecialchars($alert['message']) ?></div>
                                    <div class="alert-time"><i class="fas fa-clock me-1"></i><?= date('M d, g:i A', strtotime($alert['created_at'])) ?></div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="card-dark">
                    <div class="card-dark-header">
                        <h3><i class="fas fa-calendar-check me-2"></i>Upcoming Consultations</h3>
                    </div>
                    <div class="card-dark-body">
                        <?php if (empty($consultations)): ?>
                            <div class="empty-state"><i class="fas fa-calendar"></i><p>No upcoming consultations</p></div>
                        <?php else: ?>
                            <?php foreach ($consultations as $consult): ?>
                            <div class="consult-item">
                                <div class="consult-date">
                                    <div class="consult-day"><?= date('d', strtotime($consult['scheduled_date'])) ?></div>
                                    <div class="consult-month"><?= date('M', strtotime($consult['scheduled_date'])) ?></div>
                                </div>
                                <div class="consult-info">
                                    <div class="consult-doctor"><?= htmlspecialchars($consult['doctor_name']) ?></div>
                                    <div class="consult-detail"><?= htmlspecialchars($consult['specialization']) ?></div>
                                    <div class="consult-time">
                                        <i class="fas fa-clock me-1"></i><?= date('g:i A', strtotime($consult['scheduled_time'])) ?>
                                        <span class="consult-type-badge"><?= $consult['consultation_type'] ?></span>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ========== LOG VITALS SECTION ========== -->
    <div class="content-section" id="section-log-vitals">
        <div class="section-header">
            <h2><i class="fas fa-notes-medical me-2"></i>Log Daily Vitals</h2>
            <p>Record your daily health measurements. AI will analyze and provide alerts in real-time.</p>
        </div>

        <div class="card-dark">
            <div class="card-dark-body">
                <form id="vitalsForm" method="POST" action="<?= $baseUrl ?>/api/log_vitals.php">
                    <input type="hidden" name="patient_id" value="<?= $patientId ?>">

                    <div class="row g-4">
                        <!-- Blood Sugar -->
                        <div class="col-md-6">
                            <div class="vital-input-group">
                                <label><i class="fas fa-tint text-primary me-2"></i>Blood Sugar (mg/dL)</label>
                                <input type="number" name="blood_sugar" class="form-control form-control-dark" step="0.1" min="0" max="600" placeholder="e.g. 120">
                                <small class="range-hint">Normal: 70-100 mg/dL | Warning: >140 | Critical: >200</small>
                            </div>
                        </div>

                        <!-- Blood Pressure -->
                        <div class="col-md-6">
                            <div class="vital-input-group">
                                <label><i class="fas fa-heart text-danger me-2"></i>Blood Pressure (mmHg)</label>
                                <div class="d-flex gap-2">
                                    <input type="number" name="blood_pressure_systolic" class="form-control form-control-dark" min="0" max="300" placeholder="Systolic">
                                    <span class="bp-separator">/</span>
                                    <input type="number" name="blood_pressure_diastolic" class="form-control form-control-dark" min="0" max="200" placeholder="Diastolic">
                                </div>
                                <small class="range-hint">Normal: <120/80 | Warning: >140/90 | Critical: >180/120</small>
                            </div>
                        </div>

                        <!-- Heart Rate -->
                        <div class="col-md-6">
                            <div class="vital-input-group">
                                <label><i class="fas fa-heartbeat text-warning me-2"></i>Heart Rate (bpm)</label>
                                <input type="number" name="heart_rate" class="form-control form-control-dark" min="0" max="250" placeholder="e.g. 72">
                                <small class="range-hint">Normal: 60-100 bpm</small>
                            </div>
                        </div>

                        <!-- Temperature -->
                        <div class="col-md-6">
                            <div class="vital-input-group">
                                <label><i class="fas fa-thermometer-half text-info me-2"></i>Temperature (°F)</label>
                                <input type="number" name="temperature" class="form-control form-control-dark" step="0.1" min="90" max="110" placeholder="e.g. 98.6">
                                <small class="range-hint">Normal: 97-99°F | Fever: >100.4°F</small>
                            </div>
                        </div>

                        <!-- Oxygen Saturation -->
                        <div class="col-md-6">
                            <div class="vital-input-group">
                                <label><i class="fas fa-lungs text-success me-2"></i>Oxygen Saturation (SpO2 %)</label>
                                <input type="number" name="oxygen_saturation" class="form-control form-control-dark" step="0.1" min="0" max="100" placeholder="e.g. 98">
                                <small class="range-hint">Normal: 95-100% | Warning: <92% | Critical: <88%</small>
                            </div>
                        </div>

                        <!-- Mood -->
                        <div class="col-md-6">
                            <div class="vital-input-group">
                                <label><i class="fas fa-smile text-warning me-2"></i>Mood</label>
                                <select name="mood" class="form-select form-control-dark">
                                    <option value="Excellent">😄 Excellent</option>
                                    <option value="Good" selected>🙂 Good</option>
                                    <option value="Fair">😐 Fair</option>
                                    <option value="Poor">😟 Poor</option>
                                    <option value="Very Poor">😢 Very Poor</option>
                                </select>
                            </div>
                        </div>

                        <!-- Symptoms -->
                        <div class="col-md-6">
                            <div class="vital-input-group">
                                <label><i class="fas fa-clipboard-list me-2"></i>Symptoms</label>
                                <textarea name="symptoms" class="form-control form-control-dark" rows="2" placeholder="Describe any symptoms..."></textarea>
                            </div>
                        </div>

                        <!-- Notes -->
                        <div class="col-md-6">
                            <div class="vital-input-group">
                                <label><i class="fas fa-sticky-note me-2"></i>Notes</label>
                                <textarea name="notes" class="form-control form-control-dark" rows="2" placeholder="Additional notes..."></textarea>
                            </div>
                        </div>

                        <!-- Entry Method -->
                        <div class="col-md-6">
                            <div class="vital-input-group">
                                <label><i class="fas fa-keyboard me-2"></i>Entry Method</label>
                                <select name="entry_method" class="form-select form-control-dark">
                                    <option value="Manual">Manual Entry</option>
                                    <option value="Device">Connected Device</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="form-actions mt-4">
                        <button type="submit" class="btn btn-primary-custom btn-lg">
                            <i class="fas fa-save me-2"></i>Submit Health Log
                        </button>
                        <button type="reset" class="btn btn-outline-custom">
                            <i class="fas fa-redo me-2"></i>Reset Form
                        </button>
                    </div>
                </form>

                <!-- Real-time analysis result -->
                <div id="analysisResult" class="analysis-result mt-4" style="display:none;"></div>
            </div>
        </div>
    </div>

    <!-- ========== HEALTH HISTORY SECTION ========== -->
    <div class="content-section" id="section-health-history">
        <div class="section-header">
            <h2><i class="fas fa-history me-2"></i>Health History</h2>
            <p>View your past health logs with AI-generated alert levels.</p>
        </div>

        <div class="card-dark">
            <div class="card-dark-body">
                <div class="table-responsive">
                    <table class="table table-dark-custom">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Time</th>
                                <th>Blood Sugar</th>
                                <th>Blood Pressure</th>
                                <th>Heart Rate</th>
                                <th>Temp</th>
                                <th>SpO2</th>
                                <th>Mood</th>
                                <th>Alert</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($healthLogs as $log): ?>
                            <tr>
                                <td><?= date('M d, Y', strtotime($log['log_date'])) ?></td>
                                <td><?= date('g:i A', strtotime($log['log_time'])) ?></td>
                                <td class="<?= ($log['blood_sugar'] ?? 0) >= 200 ? 'text-danger fw-bold' : (($log['blood_sugar'] ?? 0) >= 140 ? 'text-warning' : '') ?>"><?= $log['blood_sugar'] ?? '-' ?></td>
                                <td class="<?= ($log['blood_pressure_systolic'] ?? 0) >= 180 ? 'text-danger fw-bold' : (($log['blood_pressure_systolic'] ?? 0) >= 140 ? 'text-warning' : '') ?>"><?= ($log['blood_pressure_systolic'] ?? '-') . '/' . ($log['blood_pressure_diastolic'] ?? '-') ?></td>
                                <td><?= $log['heart_rate'] ?? '-' ?></td>
                                <td><?= $log['temperature'] ?? '-' ?></td>
                                <td><?= $log['oxygen_saturation'] ?? '-' ?>%</td>
                                <td><?= $log['mood'] ?></td>
                                <td><span class="badge-alert badge-<?= strtolower($log['alert_level']) ?>"><?= $log['alert_level'] ?></span></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- ========== MEDICATIONS SECTION ========== -->
    <div class="content-section" id="section-medications">
        <div class="section-header">
            <h2><i class="fas fa-pills me-2"></i>Medication Tracking</h2>
            <p>View your active medications and log adherence.</p>
        </div>

        <!-- Active Medications -->
        <div class="row g-4">
            <?php foreach ($medications as $med): ?>
            <div class="col-md-6">
                <div class="card-dark med-card">
                    <div class="card-dark-body">
                        <div class="med-header">
                            <div class="med-icon"><i class="fas fa-capsules"></i></div>
                            <div>
                                <h4 class="med-name"><?= htmlspecialchars($med['medication_name']) ?></h4>
                                <p class="med-dosage"><?= htmlspecialchars($med['dosage']) ?> - <?= htmlspecialchars($med['frequency']) ?></p>
                            </div>
                        </div>
                        <div class="med-details">
                            <span><i class="fas fa-user-md me-1"></i>Prescribed by: <?= htmlspecialchars($med['prescriber'] ?? 'N/A') ?></span>
                            <span><i class="fas fa-calendar me-1"></i>Since: <?= date('M d, Y', strtotime($med['start_date'])) ?></span>
                        </div>
                        <div class="med-actions">
                            <button class="btn btn-sm btn-success-custom log-med-btn" data-med-id="<?= $med['id'] ?>" data-status="Taken">
                                <i class="fas fa-check me-1"></i>Taken
                            </button>
                            <button class="btn btn-sm btn-danger-custom log-med-btn" data-med-id="<?= $med['id'] ?>" data-status="Missed">
                                <i class="fas fa-times me-1"></i>Missed
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- Adherence History -->
        <div class="card-dark mt-4">
            <div class="card-dark-header">
                <h3><i class="fas fa-clipboard-check me-2"></i>Adherence History</h3>
            </div>
            <div class="card-dark-body">
                <div class="table-responsive">
                    <table class="table table-dark-custom">
                        <thead>
                            <tr><th>Date</th><th>Medication</th><th>Status</th><th>Time</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($adherenceLogs as $adh): ?>
                            <tr>
                                <td><?= date('M d, Y', strtotime($adh['log_date'])) ?></td>
                                <td><?= htmlspecialchars($adh['medication_name']) ?></td>
                                <td>
                                    <span class="badge-adherence badge-<?= strtolower($adh['status']) ?>">
                                        <?= $adh['status'] === 'Taken' ? '✓' : ($adh['status'] === 'Missed' ? '✗' : '⏰') ?> <?= $adh['status'] ?>
                                    </span>
                                </td>
                                <td><?= $adh['taken_at'] ? date('g:i A', strtotime($adh['taken_at'])) : '-' ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- ========== ALERTS SECTION ========== -->
    <div class="content-section" id="section-alerts-section">
        <div class="section-header">
            <h2><i class="fas fa-bell me-2"></i>AI Alerts & Notifications</h2>
            <p>AI-generated health alerts based on your vitals and trends.</p>
        </div>

        <div class="alert-legend mb-4">
            <span class="legend-item"><span class="legend-dot green"></span> Green: Normal - Stored only</span>
            <span class="legend-item"><span class="legend-dot yellow"></span> Yellow: Warning - Monitor closely</span>
            <span class="legend-item"><span class="legend-dot red"></span> Red: Critical - Immediate attention</span>
        </div>

        <?php foreach ($alerts as $alert): ?>
        <div class="alert-card alert-card-<?= strtolower($alert['alert_type']) ?> <?= $alert['is_read_patient'] ? 'read' : 'unread' ?>">
            <div class="alert-card-icon">
                <i class="fas fa-<?= $alert['alert_type'] === 'Red' ? 'exclamation-triangle' : ($alert['alert_type'] === 'Yellow' ? 'exclamation-circle' : 'check-circle') ?>"></i>
            </div>
            <div class="alert-card-content">
                <div class="d-flex justify-content-between align-items-start">
                    <h4><?= htmlspecialchars($alert['title']) ?></h4>
                    <span class="badge-alert badge-<?= strtolower($alert['alert_type']) ?>"><?= $alert['alert_type'] ?></span>
                </div>
                <p><?= htmlspecialchars($alert['message']) ?></p>
                <div class="alert-card-meta">
                    <span><i class="fas fa-clock me-1"></i><?= date('M d, Y g:i A', strtotime($alert['created_at'])) ?></span>
                    <?php if ($alert['is_resolved']): ?>
                        <span class="text-success"><i class="fas fa-check-circle me-1"></i>Resolved</span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php endforeach; ?>

        <?php if (empty($alerts)): ?>
        <div class="empty-state-lg">
            <i class="fas fa-check-circle"></i>
            <h4>All Clear!</h4>
            <p>No alerts at this time. Keep up the great work!</p>
        </div>
        <?php endif; ?>
    </div>

    <!-- ========== CONSULTATIONS SECTION ========== -->
    <div class="content-section" id="section-consultations-section">
        <div class="section-header">
            <h2><i class="fas fa-calendar-check me-2"></i>Consultations</h2>
            <p>Your scheduled teleconsultations and appointments.</p>
        </div>

        <div class="row g-4">
            <?php foreach ($consultations as $consult): ?>
            <div class="col-md-6">
                <div class="card-dark consult-card">
                    <div class="card-dark-body">
                        <div class="consult-card-top">
                            <div class="consult-type-icon">
                                <i class="fas fa-<?= $consult['consultation_type'] === 'Video' ? 'video' : ($consult['consultation_type'] === 'Phone' ? 'phone' : 'hospital') ?>"></i>
                            </div>
                            <span class="consult-type-badge"><?= $consult['consultation_type'] ?></span>
                        </div>
                        <h4 class="mt-3"><?= htmlspecialchars($consult['doctor_name']) ?></h4>
                        <p class="text-muted"><?= htmlspecialchars($consult['specialization']) ?></p>
                        <div class="consult-details">
                            <div><i class="fas fa-calendar me-2"></i><?= date('l, M d, Y', strtotime($consult['scheduled_date'])) ?></div>
                            <div><i class="fas fa-clock me-2"></i><?= date('g:i A', strtotime($consult['scheduled_time'])) ?> (<?= $consult['duration_minutes'] ?> min)</div>
                            <div><i class="fas fa-comment-medical me-2"></i><?= htmlspecialchars($consult['reason']) ?></div>
                        </div>
                        <div class="consult-status mt-3">
                            <span class="status-badge status-scheduled"><i class="fas fa-clock me-1"></i><?= $consult['status'] ?></span>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <?php if (empty($consultations)): ?>
        <div class="empty-state-lg">
            <i class="fas fa-calendar-plus"></i>
            <h4>No Upcoming Consultations</h4>
            <p>Your doctor will schedule consultations as needed based on your health data.</p>
        </div>
        <?php endif; ?>
    </div>

    <!-- ========== PROFILE SECTION ========== -->
    <div class="content-section" id="section-profile-section">
        <div class="section-header">
            <h2><i class="fas fa-user-cog me-2"></i>My Profile</h2>
            <p>Your personal details and medical information.</p>
        </div>

        <div class="row g-4">
            <div class="col-lg-6">
                <div class="card-dark">
                    <div class="card-dark-header"><h3><i class="fas fa-user me-2"></i>Personal Information</h3></div>
                    <div class="card-dark-body">
                        <div class="profile-field"><label>Full Name</label><p><?= htmlspecialchars($patient['first_name'] . ' ' . $patient['last_name']) ?></p></div>
                        <div class="profile-field"><label>Email</label><p><?= htmlspecialchars($patient['email'] ?? 'N/A') ?></p></div>
                        <div class="profile-field"><label>Phone</label><p><?= htmlspecialchars($patient['phone'] ?? 'N/A') ?></p></div>
                        <div class="profile-field"><label>Date of Birth</label><p><?= $patient['date_of_birth'] ? date('M d, Y', strtotime($patient['date_of_birth'])) : 'N/A' ?></p></div>
                        <div class="profile-field"><label>Gender</label><p><?= $patient['gender'] ?></p></div>
                        <div class="profile-field"><label>Blood Type</label><p><?= $patient['blood_type'] ?></p></div>
                        <div class="profile-field"><label>Address</label><p><?= htmlspecialchars($patient['address'] ?? 'N/A') ?></p></div>
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="card-dark">
                    <div class="card-dark-header"><h3><i class="fas fa-file-medical me-2"></i>Medical Information</h3></div>
                    <div class="card-dark-body">
                        <div class="profile-field"><label>Assigned Doctor</label><p><?= htmlspecialchars($patient['doctor_name'] ?? 'Not assigned') ?> <?= $patient['doctor_spec'] ? "({$patient['doctor_spec']})" : '' ?></p></div>
                        <div class="profile-field"><label>Medical History</label><p><?= htmlspecialchars($patient['medical_history'] ?? 'None') ?></p></div>
                        <div class="profile-field"><label>Chronic Conditions</label><p><?= htmlspecialchars($patient['chronic_conditions'] ?? 'None') ?></p></div>
                        <div class="profile-field"><label>Allergies</label><p><?= htmlspecialchars($patient['allergies'] ?? 'None') ?></p></div>
                        <div class="profile-field"><label>Emergency Contact</label><p><?= htmlspecialchars($patient['emergency_contact_name'] ?? 'N/A') ?> (<?= htmlspecialchars($patient['emergency_contact_phone'] ?? '') ?>)</p></div>
                        <div class="profile-field"><label>Risk Level</label>
                            <p><span class="risk-indicator risk-<?= strtolower($patient['risk_level']) ?>"><?= $patient['risk_level'] ?></span></p>
                        </div>
                        <div class="profile-field"><label>Status</label><p><span class="badge bg-success"><?= $patient['status'] ?></span></p></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

</div>

<script>
const PATIENT_ID = <?= $patientId ?>;
const BASE_URL = '<?= $baseUrl ?>';

// Chart Data
const chartLabels = <?= $chartLabels ?>;
const chartBS = <?= $chartBS ?>;
const chartSys = <?= $chartSys ?>;
const chartDia = <?= $chartDia ?>;
const chartHR = <?= $chartHR ?>;
const chartSpo2 = <?= $chartSpo2 ?>;
const riskScore = <?= $riskData['score'] ?? 0 ?>;
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= $baseUrl ?>/assets/js/patient.js"></script>
</body>
</html>
