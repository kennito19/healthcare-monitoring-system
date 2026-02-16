<?php
/**
 * Landing Page - Role Selection
 * Data Collection & Monitoring System (AI-Driven Healthcare)
 * No login required - Just select Patient or Doctor
 */
$pageTitle = "Healthcare Monitoring System - Select Role";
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
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Inter', sans-serif;
            min-height: 100vh;
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 50%, #0f172a 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            position: relative;
        }

        /* Animated background particles */
        .bg-particles {
            position: fixed;
            top: 0; left: 0; right: 0; bottom: 0;
            overflow: hidden;
            z-index: 0;
        }
        .bg-particles span {
            position: absolute;
            display: block;
            width: 20px;
            height: 20px;
            background: rgba(59, 130, 246, 0.08);
            border-radius: 50%;
            animation: float 25s infinite;
        }
        .bg-particles span:nth-child(1) { left: 10%; width: 80px; height: 80px; animation-delay: 0s; animation-duration: 20s; }
        .bg-particles span:nth-child(2) { left: 20%; width: 40px; height: 40px; animation-delay: 2s; animation-duration: 25s; }
        .bg-particles span:nth-child(3) { left: 35%; width: 60px; height: 60px; animation-delay: 4s; }
        .bg-particles span:nth-child(4) { left: 50%; width: 100px; height: 100px; animation-delay: 0s; animation-duration: 18s; }
        .bg-particles span:nth-child(5) { left: 65%; width: 50px; height: 50px; animation-delay: 3s; }
        .bg-particles span:nth-child(6) { left: 75%; width: 70px; height: 70px; animation-delay: 6s; animation-duration: 30s; }
        .bg-particles span:nth-child(7) { left: 85%; width: 90px; height: 90px; animation-delay: 8s; animation-duration: 22s; }
        .bg-particles span:nth-child(8) { left: 45%; width: 35px; height: 35px; animation-delay: 10s; animation-duration: 28s; }

        @keyframes float {
            0% { transform: translateY(100vh) rotate(0deg); opacity: 0; }
            10% { opacity: 1; }
            90% { opacity: 1; }
            100% { transform: translateY(-100vh) rotate(720deg); opacity: 0; }
        }

        .main-container {
            position: relative;
            z-index: 1;
            text-align: center;
            padding: 2rem;
            width: 100%;
            max-width: 900px;
        }

        /* Logo & Branding */
        .brand-section {
            margin-bottom: 3rem;
        }
        .brand-icon {
            width: 90px;
            height: 90px;
            background: linear-gradient(135deg, #3b82f6 0%, #06b6d4 100%);
            border-radius: 24px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 1.5rem;
            box-shadow: 0 20px 60px rgba(59, 130, 246, 0.3);
            animation: pulse-glow 3s ease-in-out infinite;
        }
        @keyframes pulse-glow {
            0%, 100% { box-shadow: 0 20px 60px rgba(59, 130, 246, 0.3); }
            50% { box-shadow: 0 20px 80px rgba(59, 130, 246, 0.5); }
        }
        .brand-icon i {
            font-size: 2.5rem;
            color: #fff;
        }
        .brand-title {
            font-size: 2.2rem;
            font-weight: 800;
            color: #fff;
            margin-bottom: 0.5rem;
            letter-spacing: -0.5px;
        }
        .brand-subtitle {
            font-size: 1.05rem;
            color: #94a3b8;
            font-weight: 400;
        }
        .brand-badge {
            display: inline-block;
            background: rgba(59, 130, 246, 0.15);
            color: #60a5fa;
            padding: 0.3rem 1rem;
            border-radius: 50px;
            font-size: 0.8rem;
            font-weight: 600;
            margin-top: 1rem;
            border: 1px solid rgba(59, 130, 246, 0.2);
        }

        /* Role Cards */
        .role-cards {
            display: flex;
            gap: 2rem;
            justify-content: center;
            flex-wrap: wrap;
        }
        .role-card {
            background: rgba(30, 41, 59, 0.8);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(148, 163, 184, 0.1);
            border-radius: 24px;
            padding: 3rem 2.5rem;
            width: 360px;
            cursor: pointer;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            text-decoration: none;
            position: relative;
            overflow: hidden;
        }
        .role-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            border-radius: 24px 24px 0 0;
            transition: height 0.4s ease;
        }
        .role-card.patient::before {
            background: linear-gradient(90deg, #3b82f6, #06b6d4);
        }
        .role-card.doctor::before {
            background: linear-gradient(90deg, #8b5cf6, #ec4899);
        }
        .role-card:hover {
            transform: translateY(-8px);
            border-color: rgba(148, 163, 184, 0.25);
        }
        .role-card:hover::before {
            height: 5px;
        }
        .role-card.patient:hover {
            box-shadow: 0 25px 80px rgba(59, 130, 246, 0.2);
        }
        .role-card.doctor:hover {
            box-shadow: 0 25px 80px rgba(139, 92, 246, 0.2);
        }

        .role-icon {
            width: 80px;
            height: 80px;
            border-radius: 20px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 1.5rem;
        }
        .role-card.patient .role-icon {
            background: linear-gradient(135deg, rgba(59, 130, 246, 0.15), rgba(6, 182, 212, 0.15));
        }
        .role-card.doctor .role-icon {
            background: linear-gradient(135deg, rgba(139, 92, 246, 0.15), rgba(236, 72, 153, 0.15));
        }
        .role-card.patient .role-icon i { color: #3b82f6; font-size: 2rem; }
        .role-card.doctor .role-icon i { color: #8b5cf6; font-size: 2rem; }

        .role-title {
            font-size: 1.5rem;
            font-weight: 700;
            color: #fff;
            margin-bottom: 0.75rem;
        }
        .role-desc {
            color: #94a3b8;
            font-size: 0.95rem;
            line-height: 1.6;
            margin-bottom: 1.5rem;
        }
        .role-features {
            text-align: left;
            margin-bottom: 2rem;
        }
        .role-features li {
            color: #cbd5e1;
            font-size: 0.85rem;
            padding: 0.35rem 0;
            list-style: none;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .role-features li i {
            font-size: 0.7rem;
        }
        .role-card.patient .role-features li i { color: #3b82f6; }
        .role-card.doctor .role-features li i { color: #8b5cf6; }

        .role-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.85rem 2rem;
            border-radius: 12px;
            font-weight: 600;
            font-size: 0.95rem;
            border: none;
            color: #fff;
            transition: all 0.3s ease;
            width: 100%;
            justify-content: center;
        }
        .role-card.patient .role-btn {
            background: linear-gradient(135deg, #3b82f6, #06b6d4);
        }
        .role-card.doctor .role-btn {
            background: linear-gradient(135deg, #8b5cf6, #ec4899);
        }
        .role-btn:hover {
            transform: scale(1.02);
            box-shadow: 0 8px 30px rgba(0,0,0,0.3);
        }

        .footer-text {
            margin-top: 3rem;
            color: #475569;
            font-size: 0.8rem;
        }
        .footer-text span { color: #64748b; }

        /* Patient selector modal */
        .patient-selector {
            display: none;
            position: fixed;
            top: 0; left: 0; right: 0; bottom: 0;
            background: rgba(0,0,0,0.7);
            backdrop-filter: blur(10px);
            z-index: 1000;
            align-items: center;
            justify-content: center;
        }
        .patient-selector.active { display: flex; }
        .selector-content {
            background: #1e293b;
            border: 1px solid rgba(148, 163, 184, 0.15);
            border-radius: 24px;
            padding: 2.5rem;
            max-width: 500px;
            width: 90%;
            max-height: 80vh;
            overflow-y: auto;
        }
        .selector-title {
            font-size: 1.3rem;
            font-weight: 700;
            color: #fff;
            margin-bottom: 0.5rem;
        }
        .selector-subtitle {
            color: #94a3b8;
            font-size: 0.9rem;
            margin-bottom: 1.5rem;
        }
        .patient-option {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 1rem;
            background: rgba(30, 41, 59, 0.5);
            border: 1px solid rgba(148, 163, 184, 0.1);
            border-radius: 12px;
            margin-bottom: 0.75rem;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            color: inherit;
        }
        .patient-option:hover {
            background: rgba(59, 130, 246, 0.1);
            border-color: rgba(59, 130, 246, 0.3);
            transform: translateX(4px);
        }
        .patient-avatar {
            width: 45px;
            height: 45px;
            border-radius: 12px;
            background: linear-gradient(135deg, #3b82f6, #06b6d4);
            display: flex;
            align-items: center;
            justify-content: center;
            color: #fff;
            font-weight: 700;
            font-size: 0.9rem;
            flex-shrink: 0;
        }
        .patient-info h4 {
            color: #fff;
            font-size: 0.95rem;
            font-weight: 600;
            margin: 0;
        }
        .patient-info p {
            color: #94a3b8;
            font-size: 0.8rem;
            margin: 0.2rem 0 0 0;
        }
        .risk-badge {
            margin-left: auto;
            padding: 0.25rem 0.75rem;
            border-radius: 50px;
            font-size: 0.7rem;
            font-weight: 600;
        }
        .risk-badge.high { background: rgba(239, 68, 68, 0.15); color: #ef4444; }
        .risk-badge.medium { background: rgba(245, 158, 11, 0.15); color: #f59e0b; }
        .risk-badge.low { background: rgba(34, 197, 94, 0.15); color: #22c55e; }
        .close-selector {
            background: none;
            border: 1px solid rgba(148, 163, 184, 0.2);
            color: #94a3b8;
            padding: 0.6rem 1.5rem;
            border-radius: 10px;
            cursor: pointer;
            margin-top: 1rem;
            transition: all 0.3s ease;
            font-size: 0.9rem;
        }
        .close-selector:hover {
            background: rgba(148, 163, 184, 0.1);
            color: #fff;
        }

        @media (max-width: 768px) {
            .role-cards { flex-direction: column; align-items: center; }
            .role-card { width: 100%; max-width: 360px; }
            .brand-title { font-size: 1.6rem; }
        }
    </style>
</head>
<body>
    <!-- Animated Background -->
    <div class="bg-particles">
        <span></span><span></span><span></span><span></span>
        <span></span><span></span><span></span><span></span>
    </div>

    <div class="main-container">
        <!-- Branding -->
        <div class="brand-section">
            <div class="brand-icon">
                <i class="fas fa-heartbeat"></i>
            </div>
            <h1 class="brand-title">HealthMonitor AI</h1>
            <p class="brand-subtitle">Data Collection & Monitoring System</p>
            <div class="brand-badge"><i class="fas fa-microchip me-1"></i> AI-Driven Healthcare Platform</div>
        </div>

        <!-- Role Selection Cards -->
        <div class="role-cards">
            <!-- Patient Card -->
            <div class="role-card patient" onclick="showPatientSelector()">
                <div class="role-icon">
                    <i class="fas fa-user-injured"></i>
                </div>
                <h2 class="role-title">Patient</h2>
                <p class="role-desc">Access your health dashboard, log daily vitals, and track your wellness journey.</p>
                <ul class="role-features">
                    <li><i class="fas fa-circle"></i> Log blood sugar, BP, temperature & mood</li>
                    <li><i class="fas fa-circle"></i> Track medication adherence</li>
                    <li><i class="fas fa-circle"></i> View AI health insights & alerts</li>
                    <li><i class="fas fa-circle"></i> Upcoming consultations schedule</li>
                </ul>
                <div class="role-btn">
                    <i class="fas fa-arrow-right"></i> Enter as Patient
                </div>
            </div>

            <!-- Doctor Card -->
            <div class="role-card doctor" onclick="showDoctorSelector()">
                <div class="role-icon">
                    <i class="fas fa-user-md"></i>
                </div>
                <h2 class="role-title">Doctor</h2>
                <p class="role-desc">Monitor patients, review alerts, and manage consultations from your dashboard.</p>
                <ul class="role-features">
                    <li><i class="fas fa-circle"></i> View high-risk patient alerts</li>
                    <li><i class="fas fa-circle"></i> 7-day & 30-day trend graphs</li>
                    <li><i class="fas fa-circle"></i> Add clinical notes & prescriptions</li>
                    <li><i class="fas fa-circle"></i> Schedule teleconsultations</li>
                </ul>
                <div class="role-btn">
                    <i class="fas fa-arrow-right"></i> Enter as Doctor
                </div>
            </div>
        </div>

        <p class="footer-text">Prepared by <span>Kennedy</span> &mdash; AI-Driven Healthcare Monitoring &copy; 2026</p>
    </div>

    <!-- Patient Selector Modal -->
    <div class="patient-selector" id="patientSelector">
        <div class="selector-content">
            <h3 class="selector-title"><i class="fas fa-user-injured me-2"></i>Select Patient</h3>
            <p class="selector-subtitle">Choose a patient profile to continue</p>
            <div id="patientList">
                <?php
                require_once __DIR__ . '/config/database.php';
                try {
                    $pdo = getDBConnection();
                    $stmt = $pdo->query("SELECT id, first_name, last_name, chronic_conditions, risk_level FROM patients WHERE status = 'Active' ORDER BY first_name");
                    while ($p = $stmt->fetch()) {
                        $initials = strtoupper($p['first_name'][0] . $p['last_name'][0]);
                        $riskClass = strtolower($p['risk_level']);
                        echo '<a href="patient/dashboard.php?patient_id=' . $p['id'] . '" class="patient-option">';
                        echo '<div class="patient-avatar">' . $initials . '</div>';
                        echo '<div class="patient-info"><h4>' . htmlspecialchars($p['first_name'] . ' ' . $p['last_name']) . '</h4>';
                        echo '<p>' . htmlspecialchars($p['chronic_conditions'] ?: 'No conditions listed') . '</p></div>';
                        echo '<span class="risk-badge ' . $riskClass . '">' . $p['risk_level'] . '</span>';
                        echo '</a>';
                    }
                } catch (Exception $e) {
                    echo '<p style="color:#94a3b8;">Database not connected. Please run setup.sql first.</p>';
                }
                ?>
            </div>
            <button class="close-selector" onclick="closeSelector('patientSelector')">
                <i class="fas fa-arrow-left me-1"></i> Back
            </button>
        </div>
    </div>

    <!-- Doctor Selector Modal -->
    <div class="patient-selector" id="doctorSelector">
        <div class="selector-content">
            <h3 class="selector-title"><i class="fas fa-user-md me-2"></i>Select Doctor</h3>
            <p class="selector-subtitle">Choose a doctor profile to continue</p>
            <div id="doctorList">
                <?php
                try {
                    $stmt = $pdo->query("SELECT id, first_name, last_name, specialization FROM doctors WHERE status = 'Active' ORDER BY first_name");
                    while ($d = $stmt->fetch()) {
                        $initials = strtoupper($d['first_name'][0] . $d['last_name'][0]);
                        echo '<a href="doctor/dashboard.php?doctor_id=' . $d['id'] . '" class="patient-option">';
                        echo '<div class="patient-avatar" style="background:linear-gradient(135deg,#8b5cf6,#ec4899);">' . $initials . '</div>';
                        echo '<div class="patient-info"><h4>' . htmlspecialchars($d['first_name'] . ' ' . $d['last_name']) . '</h4>';
                        echo '<p>' . htmlspecialchars($d['specialization']) . '</p></div>';
                        echo '</a>';
                    }
                } catch (Exception $e) {
                    echo '<p style="color:#94a3b8;">Database not connected. Please run setup.sql first.</p>';
                }
                ?>
            </div>
            <button class="close-selector" onclick="closeSelector('doctorSelector')">
                <i class="fas fa-arrow-left me-1"></i> Back
            </button>
        </div>
    </div>

    <script>
        function showPatientSelector() {
            document.getElementById('patientSelector').classList.add('active');
        }
        function showDoctorSelector() {
            document.getElementById('doctorSelector').classList.add('active');
        }
        function closeSelector(id) {
            document.getElementById(id).classList.remove('active');
        }
        // Close on outside click
        document.querySelectorAll('.patient-selector').forEach(el => {
            el.addEventListener('click', function(e) {
                if (e.target === this) this.classList.remove('active');
            });
        });
    </script>
</body>
</html>
