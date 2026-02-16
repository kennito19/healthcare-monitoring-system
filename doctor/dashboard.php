<?php
/**
 * Doctor Dashboard
 * Full functionality: View patients, alerts, trends, add notes, schedule consultations
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../ai/engine.php';

$pdo = getDBConnection();
$doctorId = isset($_GET['doctor_id']) ? (int)$_GET['doctor_id'] : 1;

// Get doctor info
$stmt = $pdo->prepare("SELECT * FROM doctors WHERE id = ?");
$stmt->execute([$doctorId]);
$doctor = $stmt->fetch();
if (!$doctor) { header('Location: ../index.php'); exit; }

// Get all patients assigned to this doctor
$stmt = $pdo->prepare("SELECT p.*, (SELECT COUNT(*) FROM alerts a WHERE a.patient_id = p.id AND a.is_read_doctor = 0 AND a.doctor_id = ?) as unread_alerts, (SELECT hl.blood_sugar FROM health_logs hl WHERE hl.patient_id = p.id ORDER BY hl.log_date DESC, hl.log_time DESC LIMIT 1) as latest_bs, (SELECT hl.blood_pressure_systolic FROM health_logs hl WHERE hl.patient_id = p.id ORDER BY hl.log_date DESC, hl.log_time DESC LIMIT 1) as latest_sys, (SELECT hl.blood_pressure_diastolic FROM health_logs hl WHERE hl.patient_id = p.id ORDER BY hl.log_date DESC, hl.log_time DESC LIMIT 1) as latest_dia, (SELECT hl.alert_level FROM health_logs hl WHERE hl.patient_id = p.id ORDER BY hl.log_date DESC, hl.log_time DESC LIMIT 1) as latest_alert FROM patients p WHERE p.assigned_doctor_id = ? AND p.status = 'Active' ORDER BY FIELD(p.risk_level, 'High', 'Medium', 'Low')");
$stmt->execute([$doctorId, $doctorId]);
$patients = $stmt->fetchAll();

// Get all unread alerts for this doctor
$stmt = $pdo->prepare("SELECT a.*, CONCAT(p.first_name, ' ', p.last_name) as patient_name FROM alerts a JOIN patients p ON a.patient_id = p.id WHERE a.doctor_id = ? ORDER BY a.created_at DESC LIMIT 30");
$stmt->execute([$doctorId]);
$allAlerts = $stmt->fetchAll();

$unreadAlerts = array_filter($allAlerts, fn($a) => !$a['is_read_doctor']);

// Get upcoming consultations
$stmt = $pdo->prepare("SELECT c.*, CONCAT(p.first_name, ' ', p.last_name) as patient_name, p.risk_level FROM consultations c JOIN patients p ON c.patient_id = p.id WHERE c.doctor_id = ? AND c.status = 'Scheduled' ORDER BY c.scheduled_date ASC, c.scheduled_time ASC");
$stmt->execute([$doctorId]);
$consultations = $stmt->fetchAll();

// Get doctor's notes
$stmt = $pdo->prepare("SELECT dn.*, CONCAT(p.first_name, ' ', p.last_name) as patient_name FROM doctor_notes dn JOIN patients p ON dn.patient_id = p.id WHERE dn.doctor_id = ? ORDER BY dn.created_at DESC LIMIT 20");
$stmt->execute([$doctorId]);
$notes = $stmt->fetchAll();

// Stats
$totalPatients = count($patients);
$highRisk = count(array_filter($patients, fn($p) => $p['risk_level'] === 'High'));
$criticalAlerts = count(array_filter($allAlerts, fn($a) => $a['alert_type'] === 'Red' && !$a['is_resolved']));
$todayConsults = count(array_filter($consultations, fn($c) => $c['scheduled_date'] === date('Y-m-d')));

// All patients (for dropdown in modals) - including those not assigned
$stmt = $pdo->query("SELECT id, first_name, last_name, risk_level FROM patients WHERE status = 'Active' ORDER BY first_name");
$allPatients = $stmt->fetchAll();

$pageTitle = "Doctor Dashboard - " . $doctor['first_name'] . ' ' . $doctor['last_name'];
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
<body class="dashboard-body doctor-theme">

<!-- Sidebar -->
<nav class="sidebar sidebar-doctor" id="sidebar">
    <div class="sidebar-header">
        <div class="sidebar-brand">
            <div class="brand-logo doctor-logo"><i class="fas fa-heartbeat"></i></div>
            <div>
                <h5>HealthMonitor</h5>
                <span class="badge bg-purple-subtle text-purple">Doctor</span>
            </div>
        </div>
    </div>
    <div class="sidebar-user">
        <div class="user-avatar doctor-avatar-sm">
            <?= strtoupper($doctor['first_name'][0] . $doctor['last_name'][0]) ?>
        </div>
        <div>
            <div class="user-name"><?= htmlspecialchars($doctor['first_name'] . ' ' . $doctor['last_name']) ?></div>
            <div class="user-role"><?= htmlspecialchars($doctor['specialization']) ?></div>
        </div>
    </div>
    <ul class="sidebar-nav">
        <li class="nav-item active" data-section="overview">
            <i class="fas fa-th-large"></i><span>Overview</span>
        </li>
        <li class="nav-item" data-section="my-patients">
            <i class="fas fa-users"></i><span>My Patients</span>
            <span class="nav-badge"><?= $totalPatients ?></span>
        </li>
        <li class="nav-item" data-section="patient-detail">
            <i class="fas fa-user-injured"></i><span>Patient Detail</span>
        </li>
        <li class="nav-item" data-section="alerts-section">
            <i class="fas fa-bell"></i><span>Alerts</span>
            <?php if (count($unreadAlerts) > 0): ?>
                <span class="nav-badge badge-red"><?= count($unreadAlerts) ?></span>
            <?php endif; ?>
        </li>
        <li class="nav-item" data-section="consultations-section">
            <i class="fas fa-calendar-alt"></i><span>Consultations</span>
        </li>
        <li class="nav-item" data-section="notes-section">
            <i class="fas fa-clipboard"></i><span>Clinical Notes</span>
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
            <div class="topbar-alert-count" title="Unread Alerts">
                <i class="fas fa-bell"></i>
                <span class="count-badge"><?= count($unreadAlerts) ?></span>
            </div>
            <div class="topbar-time" id="currentTime"></div>
        </div>
    </div>

    <!-- ========== OVERVIEW SECTION ========== -->
    <div class="content-section active" id="section-overview">
        <div class="section-header">
            <h2><i class="fas fa-th-large me-2"></i>Doctor Dashboard</h2>
            <p>Welcome, <?= htmlspecialchars($doctor['first_name']) ?>. Here's your patient overview.</p>
        </div>

        <!-- Quick Stats -->
        <div class="stats-grid">
            <div class="stat-card stat-purple">
                <div class="stat-icon"><i class="fas fa-users"></i></div>
                <div class="stat-info">
                    <div class="stat-value"><?= $totalPatients ?></div>
                    <div class="stat-label">Active Patients</div>
                </div>
            </div>
            <div class="stat-card stat-red">
                <div class="stat-icon"><i class="fas fa-exclamation-triangle"></i></div>
                <div class="stat-info">
                    <div class="stat-value"><?= $highRisk ?></div>
                    <div class="stat-label">High Risk Patients</div>
                </div>
            </div>
            <div class="stat-card stat-orange">
                <div class="stat-icon"><i class="fas fa-bell"></i></div>
                <div class="stat-info">
                    <div class="stat-value"><?= $criticalAlerts ?></div>
                    <div class="stat-label">Critical Alerts</div>
                </div>
            </div>
            <div class="stat-card stat-green">
                <div class="stat-icon"><i class="fas fa-calendar-check"></i></div>
                <div class="stat-info">
                    <div class="stat-value"><?= $todayConsults ?></div>
                    <div class="stat-label">Today's Consultations</div>
                </div>
            </div>
        </div>

        <!-- High Risk Patients & Recent Alerts -->
        <div class="row g-4 mt-2">
            <div class="col-lg-7">
                <div class="card-dark">
                    <div class="card-dark-header">
                        <h3><i class="fas fa-user-shield me-2 text-danger"></i>High Risk Patients</h3>
                    </div>
                    <div class="card-dark-body">
                        <?php
                        $highRiskPatients = array_filter($patients, fn($p) => $p['risk_level'] === 'High');
                        if (empty($highRiskPatients)):
                        ?>
                            <div class="empty-state"><i class="fas fa-check-circle text-success"></i><p>No high-risk patients</p></div>
                        <?php else: ?>
                            <?php foreach ($highRiskPatients as $p): ?>
                            <div class="patient-list-item" onclick="viewPatientDetail(<?= $p['id'] ?>)" style="cursor:pointer;">
                                <div class="patient-list-avatar">
                                    <?= strtoupper($p['first_name'][0] . $p['last_name'][0]) ?>
                                </div>
                                <div class="patient-list-info">
                                    <h4><?= htmlspecialchars($p['first_name'] . ' ' . $p['last_name']) ?></h4>
                                    <p><?= htmlspecialchars($p['chronic_conditions'] ?: 'No conditions') ?></p>
                                </div>
                                <div class="patient-list-vitals">
                                    <span class="vital-mini"><i class="fas fa-tint"></i> <?= $p['latest_bs'] ?? '-' ?></span>
                                    <span class="vital-mini"><i class="fas fa-heart"></i> <?= ($p['latest_sys'] ?? '-') . '/' . ($p['latest_dia'] ?? '-') ?></span>
                                </div>
                                <div class="patient-list-status">
                                    <span class="risk-indicator risk-high">High</span>
                                    <?php if ($p['unread_alerts'] > 0): ?>
                                        <span class="alert-mini-badge"><?= $p['unread_alerts'] ?> alerts</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="card-dark">
                    <div class="card-dark-header">
                        <h3><i class="fas fa-bell me-2 text-warning"></i>Recent Alerts</h3>
                    </div>
                    <div class="card-dark-body" style="max-height:400px;overflow-y:auto;">
                        <?php foreach (array_slice($allAlerts, 0, 8) as $alert): ?>
                        <div class="alert-item alert-<?= strtolower($alert['alert_type']) ?> <?= $alert['is_read_doctor'] ? '' : 'unread' ?>">
                            <div class="alert-icon">
                                <i class="fas fa-<?= $alert['alert_type'] === 'Red' ? 'exclamation-triangle' : 'exclamation-circle' ?>"></i>
                            </div>
                            <div class="alert-content">
                                <div class="alert-title"><?= htmlspecialchars($alert['patient_name']) ?></div>
                                <div class="alert-msg"><?= htmlspecialchars(substr($alert['message'], 0, 100)) ?>...</div>
                                <div class="alert-time"><?= date('M d, g:i A', strtotime($alert['created_at'])) ?></div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Today's Schedule -->
        <div class="card-dark mt-4">
            <div class="card-dark-header">
                <h3><i class="fas fa-calendar-day me-2"></i>Upcoming Schedule</h3>
            </div>
            <div class="card-dark-body">
                <?php if (empty($consultations)): ?>
                    <div class="empty-state"><i class="fas fa-calendar"></i><p>No upcoming consultations</p></div>
                <?php else: ?>
                    <div class="schedule-grid">
                        <?php foreach (array_slice($consultations, 0, 4) as $c): ?>
                        <div class="schedule-item">
                            <div class="schedule-time">
                                <div class="schedule-hour"><?= date('g:i A', strtotime($c['scheduled_time'])) ?></div>
                                <div class="schedule-date"><?= date('M d', strtotime($c['scheduled_date'])) ?></div>
                            </div>
                            <div class="schedule-details">
                                <h4><?= htmlspecialchars($c['patient_name']) ?></h4>
                                <p><?= htmlspecialchars($c['reason']) ?></p>
                                <span class="consult-type-badge"><?= $c['consultation_type'] ?></span>
                                <span class="risk-indicator risk-<?= strtolower($c['risk_level']) ?> ms-2"><?= $c['risk_level'] ?></span>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- ========== MY PATIENTS SECTION ========== -->
    <div class="content-section" id="section-my-patients">
        <div class="section-header">
            <h2><i class="fas fa-users me-2"></i>My Patients</h2>
            <p>All patients assigned to you. Click on a patient to view detailed information.</p>
        </div>

        <!-- Filter Bar -->
        <div class="filter-bar mb-4">
            <div class="search-box">
                <i class="fas fa-search"></i>
                <input type="text" id="patientSearch" placeholder="Search patients..." class="form-control form-control-dark">
            </div>
            <div class="filter-buttons">
                <button class="filter-btn active" data-filter="all">All</button>
                <button class="filter-btn" data-filter="High">High Risk</button>
                <button class="filter-btn" data-filter="Medium">Medium Risk</button>
                <button class="filter-btn" data-filter="Low">Low Risk</button>
            </div>
        </div>

        <div class="patients-grid" id="patientsGrid">
            <?php foreach ($patients as $p): ?>
            <div class="patient-card" data-risk="<?= $p['risk_level'] ?>" data-name="<?= strtolower($p['first_name'] . ' ' . $p['last_name']) ?>" onclick="viewPatientDetail(<?= $p['id'] ?>)">
                <div class="patient-card-top">
                    <div class="patient-card-avatar"><?= strtoupper($p['first_name'][0] . $p['last_name'][0]) ?></div>
                    <span class="risk-indicator risk-<?= strtolower($p['risk_level']) ?>"><?= $p['risk_level'] ?></span>
                </div>
                <h4><?= htmlspecialchars($p['first_name'] . ' ' . $p['last_name']) ?></h4>
                <p class="patient-card-conditions"><?= htmlspecialchars($p['chronic_conditions'] ?: 'No chronic conditions') ?></p>
                <div class="patient-card-vitals">
                    <div class="vital-chip"><i class="fas fa-tint"></i> <?= $p['latest_bs'] ?? '-' ?> mg/dL</div>
                    <div class="vital-chip"><i class="fas fa-heart"></i> <?= ($p['latest_sys'] ?? '-') . '/' . ($p['latest_dia'] ?? '-') ?></div>
                </div>
                <?php if ($p['unread_alerts'] > 0): ?>
                <div class="patient-card-alert">
                    <i class="fas fa-bell"></i> <?= $p['unread_alerts'] ?> unread alert(s)
                </div>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- ========== PATIENT DETAIL SECTION ========== -->
    <div class="content-section" id="section-patient-detail">
        <div class="section-header">
            <h2><i class="fas fa-user-injured me-2"></i>Patient Detail</h2>
            <p>Select a patient from the list to view their detailed health data and trends.</p>
        </div>
        <div id="patientDetailContent">
            <div class="empty-state-lg">
                <i class="fas fa-user-injured"></i>
                <h4>Select a Patient</h4>
                <p>Click on a patient from "My Patients" to view their detailed health information, trends, and history.</p>
            </div>
        </div>
    </div>

    <!-- ========== ALERTS SECTION ========== -->
    <div class="content-section" id="section-alerts-section">
        <div class="section-header">
            <h2><i class="fas fa-bell me-2"></i>All Alerts</h2>
            <p>AI-generated alerts for your patients. Red alerts require immediate attention.</p>
        </div>

        <div class="filter-bar mb-4">
            <div class="filter-buttons">
                <button class="filter-btn active" data-alert-filter="all">All</button>
                <button class="filter-btn" data-alert-filter="Red">🔴 Critical</button>
                <button class="filter-btn" data-alert-filter="Yellow">🟡 Warning</button>
                <button class="filter-btn" data-alert-filter="unread">Unread</button>
            </div>
        </div>

        <div id="alertsList">
            <?php foreach ($allAlerts as $alert): ?>
            <div class="alert-card alert-card-<?= strtolower($alert['alert_type']) ?> <?= $alert['is_read_doctor'] ? 'read' : 'unread' ?>" data-alert-type="<?= $alert['alert_type'] ?>">
                <div class="alert-card-icon">
                    <i class="fas fa-<?= $alert['alert_type'] === 'Red' ? 'exclamation-triangle' : ($alert['alert_type'] === 'Yellow' ? 'exclamation-circle' : 'check-circle') ?>"></i>
                </div>
                <div class="alert-card-content">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <h4><?= htmlspecialchars($alert['title']) ?></h4>
                            <span class="alert-patient-name"><i class="fas fa-user me-1"></i><?= htmlspecialchars($alert['patient_name']) ?></span>
                        </div>
                        <span class="badge-alert badge-<?= strtolower($alert['alert_type']) ?>"><?= $alert['alert_type'] ?></span>
                    </div>
                    <p class="mt-2"><?= htmlspecialchars($alert['message']) ?></p>
                    <div class="alert-card-meta">
                        <span><i class="fas fa-clock me-1"></i><?= date('M d, Y g:i A', strtotime($alert['created_at'])) ?></span>
                        <?php if (!$alert['is_resolved']): ?>
                            <button class="btn btn-sm btn-outline-success resolve-alert-btn" data-alert-id="<?= $alert['id'] ?>">
                                <i class="fas fa-check me-1"></i>Resolve
                            </button>
                        <?php else: ?>
                            <span class="text-success"><i class="fas fa-check-circle me-1"></i>Resolved</span>
                        <?php endif; ?>
                        <?php if (!$alert['is_read_doctor']): ?>
                            <button class="btn btn-sm btn-outline-info mark-read-btn" data-alert-id="<?= $alert['id'] ?>">
                                Mark Read
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- ========== CONSULTATIONS SECTION ========== -->
    <div class="content-section" id="section-consultations-section">
        <div class="section-header d-flex justify-content-between align-items-center">
            <div>
                <h2><i class="fas fa-calendar-alt me-2"></i>Consultations</h2>
                <p>Manage and schedule teleconsultations with patients.</p>
            </div>
            <button class="btn btn-primary-custom" data-bs-toggle="modal" data-bs-target="#scheduleModal">
                <i class="fas fa-plus me-2"></i>Schedule Consultation
            </button>
        </div>

        <div class="row g-4">
            <?php foreach ($consultations as $c): ?>
            <div class="col-md-6 col-lg-4">
                <div class="card-dark consult-card">
                    <div class="card-dark-body">
                        <div class="consult-card-top">
                            <div class="consult-type-icon doctor-icon">
                                <i class="fas fa-<?= $c['consultation_type'] === 'Video' ? 'video' : ($c['consultation_type'] === 'Phone' ? 'phone' : 'hospital') ?>"></i>
                            </div>
                            <span class="consult-type-badge"><?= $c['consultation_type'] ?></span>
                        </div>
                        <h4 class="mt-3"><?= htmlspecialchars($c['patient_name']) ?></h4>
                        <span class="risk-indicator risk-<?= strtolower($c['risk_level']) ?> mb-2"><?= $c['risk_level'] ?></span>
                        <div class="consult-details">
                            <div><i class="fas fa-calendar me-2"></i><?= date('l, M d, Y', strtotime($c['scheduled_date'])) ?></div>
                            <div><i class="fas fa-clock me-2"></i><?= date('g:i A', strtotime($c['scheduled_time'])) ?> (<?= $c['duration_minutes'] ?> min)</div>
                            <div><i class="fas fa-comment-medical me-2"></i><?= htmlspecialchars($c['reason']) ?></div>
                        </div>
                        <div class="consult-actions mt-3">
                            <button class="btn btn-sm btn-success-custom complete-consult-btn" data-id="<?= $c['id'] ?>">
                                <i class="fas fa-check me-1"></i>Complete
                            </button>
                            <button class="btn btn-sm btn-danger-custom cancel-consult-btn" data-id="<?= $c['id'] ?>">
                                <i class="fas fa-times me-1"></i>Cancel
                            </button>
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
            <p>Click "Schedule Consultation" to book a new appointment.</p>
        </div>
        <?php endif; ?>
    </div>

    <!-- ========== NOTES SECTION ========== -->
    <div class="content-section" id="section-notes-section">
        <div class="section-header d-flex justify-content-between align-items-center">
            <div>
                <h2><i class="fas fa-clipboard me-2"></i>Clinical Notes</h2>
                <p>Add and manage clinical notes for your patients.</p>
            </div>
            <button class="btn btn-primary-custom" data-bs-toggle="modal" data-bs-target="#noteModal">
                <i class="fas fa-plus me-2"></i>Add Note
            </button>
        </div>

        <div class="row g-4">
            <?php foreach ($notes as $note): ?>
            <div class="col-md-6">
                <div class="card-dark note-card">
                    <div class="card-dark-body">
                        <div class="note-header">
                            <span class="note-type-badge note-type-<?= strtolower($note['note_type']) ?>"><?= $note['note_type'] ?></span>
                            <span class="note-date"><?= date('M d, Y', strtotime($note['created_at'])) ?></span>
                        </div>
                        <h4 class="note-title"><?= htmlspecialchars($note['title'] ?? 'Untitled Note') ?></h4>
                        <p class="note-patient"><i class="fas fa-user me-1"></i><?= htmlspecialchars($note['patient_name']) ?></p>
                        <p class="note-content"><?= htmlspecialchars($note['content']) ?></p>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

</div>

<!-- Schedule Consultation Modal -->
<div class="modal fade" id="scheduleModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content modal-dark">
            <div class="modal-header">
                <h5><i class="fas fa-calendar-plus me-2"></i>Schedule Consultation</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="consultForm">
                <div class="modal-body">
                    <input type="hidden" name="doctor_id" value="<?= $doctorId ?>">
                    <div class="mb-3">
                        <label class="form-label">Patient</label>
                        <select name="patient_id" class="form-select form-control-dark" required>
                            <option value="">Select Patient</option>
                            <?php foreach ($allPatients as $p): ?>
                                <option value="<?= $p['id'] ?>"><?= htmlspecialchars($p['first_name'] . ' ' . $p['last_name']) ?> (<?= $p['risk_level'] ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="row g-3">
                        <div class="col-6">
                            <label class="form-label">Date</label>
                            <input type="date" name="scheduled_date" class="form-control form-control-dark" required min="<?= date('Y-m-d') ?>">
                        </div>
                        <div class="col-6">
                            <label class="form-label">Time</label>
                            <input type="time" name="scheduled_time" class="form-control form-control-dark" required>
                        </div>
                    </div>
                    <div class="row g-3 mt-1">
                        <div class="col-6">
                            <label class="form-label">Type</label>
                            <select name="consultation_type" class="form-select form-control-dark">
                                <option value="Video">Video Call</option>
                                <option value="Phone">Phone Call</option>
                                <option value="In-Person">In-Person</option>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label">Duration (min)</label>
                            <input type="number" name="duration_minutes" class="form-control form-control-dark" value="30" min="15" max="120">
                        </div>
                    </div>
                    <div class="mb-3 mt-3">
                        <label class="form-label">Reason</label>
                        <textarea name="reason" class="form-control form-control-dark" rows="2" placeholder="Reason for consultation..." required></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-custom" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary-custom"><i class="fas fa-calendar-check me-2"></i>Schedule</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Add Note Modal -->
<div class="modal fade" id="noteModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content modal-dark">
            <div class="modal-header">
                <h5><i class="fas fa-sticky-note me-2"></i>Add Clinical Note</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="noteForm">
                <div class="modal-body">
                    <input type="hidden" name="doctor_id" value="<?= $doctorId ?>">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Patient</label>
                            <select name="patient_id" class="form-select form-control-dark" required>
                                <option value="">Select Patient</option>
                                <?php foreach ($allPatients as $p): ?>
                                    <option value="<?= $p['id'] ?>"><?= htmlspecialchars($p['first_name'] . ' ' . $p['last_name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Note Type</label>
                            <select name="note_type" class="form-select form-control-dark">
                                <option value="General">General</option>
                                <option value="Follow-up">Follow-up</option>
                                <option value="Prescription">Prescription</option>
                                <option value="Consultation">Consultation</option>
                                <option value="Emergency">Emergency</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-3 mt-3">
                        <label class="form-label">Title</label>
                        <input type="text" name="title" class="form-control form-control-dark" placeholder="Note title..." required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Content</label>
                        <textarea name="content" class="form-control form-control-dark" rows="5" placeholder="Write your clinical note..." required></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-custom" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary-custom"><i class="fas fa-save me-2"></i>Save Note</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
const DOCTOR_ID = <?= $doctorId ?>;
const BASE_URL = '<?= $baseUrl ?>';
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= $baseUrl ?>/assets/js/doctor.js"></script>
</body>
</html>
