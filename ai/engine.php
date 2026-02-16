<?php
/**
 * AI Monitoring & Analysis Engine
 * - Real-time comparison with normal medical ranges
 * - Trend detection over 3-7 days
 * - Predictive risk scoring for complications
 * - Alert generation (Green/Yellow/Red)
 */

require_once __DIR__ . '/../config/database.php';

class AIEngine {

    private $pdo;
    private $isSQLite;

    private function dateSubSQL($days) {
        if ($this->isSQLite) return "date('now', '-{$days} days')";
        return "CURDATE() - INTERVAL {$days} DAY";
    }
    private function nowSQL() {
        return $this->isSQLite ? "datetime('now')" : "NOW()";
    }
    private function curdateSQL() {
        return $this->isSQLite ? "date('now')" : "CURDATE()";
    }
    private function curtimeSQL() {
        return $this->isSQLite ? "time('now')" : "CURTIME()";
    }

    // Normal medical ranges
    private $normalRanges = [
        'blood_sugar' => ['min' => 70, 'max' => 100, 'warning_max' => 140, 'critical_max' => 200, 'unit' => 'mg/dL'],
        'bp_systolic' => ['min' => 90, 'max' => 120, 'warning_max' => 140, 'critical_max' => 180, 'unit' => 'mmHg'],
        'bp_diastolic' => ['min' => 60, 'max' => 80, 'warning_max' => 90, 'critical_max' => 120, 'unit' => 'mmHg'],
        'heart_rate' => ['min' => 60, 'max' => 100, 'warning_max' => 110, 'critical_max' => 130, 'unit' => 'bpm'],
        'temperature' => ['min' => 97.0, 'max' => 99.0, 'warning_max' => 100.4, 'critical_max' => 103.0, 'unit' => '°F'],
        'oxygen_saturation' => ['min' => 95, 'max' => 100, 'warning_min' => 92, 'critical_min' => 88, 'unit' => '%'],
    ];

    public function __construct() {
        $this->pdo = getDBConnection();
        $this->isSQLite = USE_SQLITE;
    }

    /**
     * Analyze a single health log entry and determine alert level
     */
    public function analyzeHealthLog($logData) {
        $alerts = [];
        $overallLevel = 'Green';

        // Blood Sugar Analysis
        if (!empty($logData['blood_sugar'])) {
            $bs = $logData['blood_sugar'];
            if ($bs >= $this->normalRanges['blood_sugar']['critical_max']) {
                $alerts[] = ['level' => 'Red', 'metric' => 'Blood Sugar', 'value' => $bs, 'message' => "Critical: Blood sugar at {$bs} mg/dL (Normal: 70-100 mg/dL). Immediate attention required."];
                $overallLevel = 'Red';
            } elseif ($bs >= $this->normalRanges['blood_sugar']['warning_max']) {
                $alerts[] = ['level' => 'Yellow', 'metric' => 'Blood Sugar', 'value' => $bs, 'message' => "Warning: Blood sugar elevated at {$bs} mg/dL (Normal: 70-100 mg/dL)."];
                if ($overallLevel !== 'Red') $overallLevel = 'Yellow';
            } elseif ($bs < $this->normalRanges['blood_sugar']['min']) {
                $alerts[] = ['level' => 'Red', 'metric' => 'Blood Sugar', 'value' => $bs, 'message' => "Critical: Blood sugar dangerously low at {$bs} mg/dL. Hypoglycemia risk."];
                $overallLevel = 'Red';
            }
        }

        // Blood Pressure Analysis
        if (!empty($logData['blood_pressure_systolic'])) {
            $sys = $logData['blood_pressure_systolic'];
            $dia = $logData['blood_pressure_diastolic'] ?? 0;
            if ($sys >= $this->normalRanges['bp_systolic']['critical_max'] || $dia >= $this->normalRanges['bp_diastolic']['critical_max']) {
                $alerts[] = ['level' => 'Red', 'metric' => 'Blood Pressure', 'value' => "{$sys}/{$dia}", 'message' => "Critical: BP at {$sys}/{$dia} mmHg. Hypertensive crisis risk."];
                $overallLevel = 'Red';
            } elseif ($sys >= $this->normalRanges['bp_systolic']['warning_max'] || $dia >= $this->normalRanges['bp_diastolic']['warning_max']) {
                $alerts[] = ['level' => 'Yellow', 'metric' => 'Blood Pressure', 'value' => "{$sys}/{$dia}", 'message' => "Warning: BP elevated at {$sys}/{$dia} mmHg (Normal: <120/80 mmHg)."];
                if ($overallLevel !== 'Red') $overallLevel = 'Yellow';
            }
        }

        // Heart Rate Analysis
        if (!empty($logData['heart_rate'])) {
            $hr = $logData['heart_rate'];
            if ($hr >= $this->normalRanges['heart_rate']['critical_max'] || $hr < 40) {
                $alerts[] = ['level' => 'Red', 'metric' => 'Heart Rate', 'value' => $hr, 'message' => "Critical: Heart rate at {$hr} bpm. Cardiac risk."];
                $overallLevel = 'Red';
            } elseif ($hr >= $this->normalRanges['heart_rate']['warning_max'] || $hr < 50) {
                $alerts[] = ['level' => 'Yellow', 'metric' => 'Heart Rate', 'value' => $hr, 'message' => "Warning: Heart rate abnormal at {$hr} bpm (Normal: 60-100 bpm)."];
                if ($overallLevel !== 'Red') $overallLevel = 'Yellow';
            }
        }

        // Temperature Analysis
        if (!empty($logData['temperature'])) {
            $temp = $logData['temperature'];
            if ($temp >= $this->normalRanges['temperature']['critical_max']) {
                $alerts[] = ['level' => 'Red', 'metric' => 'Temperature', 'value' => $temp, 'message' => "Critical: Temperature at {$temp}°F. High fever - seek medical attention."];
                $overallLevel = 'Red';
            } elseif ($temp >= $this->normalRanges['temperature']['warning_max']) {
                $alerts[] = ['level' => 'Yellow', 'metric' => 'Temperature', 'value' => $temp, 'message' => "Warning: Mild fever detected at {$temp}°F (Normal: 97-99°F)."];
                if ($overallLevel !== 'Red') $overallLevel = 'Yellow';
            }
        }

        // Oxygen Saturation Analysis
        if (!empty($logData['oxygen_saturation'])) {
            $spo2 = $logData['oxygen_saturation'];
            if ($spo2 <= $this->normalRanges['oxygen_saturation']['critical_min']) {
                $alerts[] = ['level' => 'Red', 'metric' => 'Oxygen Saturation', 'value' => $spo2, 'message' => "Critical: SpO2 at {$spo2}%. Severe hypoxemia - immediate medical attention."];
                $overallLevel = 'Red';
            } elseif ($spo2 <= $this->normalRanges['oxygen_saturation']['warning_min']) {
                $alerts[] = ['level' => 'Yellow', 'metric' => 'Oxygen Saturation', 'value' => $spo2, 'message' => "Warning: SpO2 low at {$spo2}% (Normal: 95-100%)."];
                if ($overallLevel !== 'Red') $overallLevel = 'Yellow';
            }
        }

        return [
            'alert_level' => $overallLevel,
            'alerts' => $alerts,
            'analysis_time' => date('Y-m-d H:i:s')
        ];
    }

    /**
     * Detect trends over specified number of days
     */
    public function detectTrends($patientId, $days = 7) {
        $dateSub = $this->dateSubSQL($days);
        $stmt = $this->pdo->prepare("
            SELECT * FROM health_logs
            WHERE patient_id = ? AND log_date >= {$dateSub}
            ORDER BY log_date ASC, log_time ASC
        ");
        $stmt->execute([$patientId]);
        $logs = $stmt->fetchAll();

        if (count($logs) < 2) {
            return ['status' => 'insufficient_data', 'message' => 'Need at least 2 entries for trend analysis'];
        }

        $trends = [];
        $metrics = ['blood_sugar', 'blood_pressure_systolic', 'blood_pressure_diastolic', 'heart_rate', 'temperature', 'oxygen_saturation'];

        foreach ($metrics as $metric) {
            $values = array_filter(array_column($logs, $metric), function($v) { return $v !== null; });
            if (count($values) >= 2) {
                $values = array_values($values);
                $first_half = array_slice($values, 0, (int)ceil(count($values)/2));
                $second_half = array_slice($values, (int)ceil(count($values)/2));

                $avg_first = array_sum($first_half) / count($first_half);
                $avg_second = array_sum($second_half) / count($second_half);
                $change = $avg_second - $avg_first;
                $pct = $avg_first > 0 ? ($change / $avg_first) * 100 : 0;

                $direction = 'stable';
                if ($pct > 5) $direction = 'increasing';
                elseif ($pct < -5) $direction = 'decreasing';

                $trends[$metric] = [
                    'direction' => $direction,
                    'change_percent' => round($pct, 1),
                    'avg_recent' => round($avg_second, 1),
                    'avg_previous' => round($avg_first, 1),
                    'min' => round(min($values), 1),
                    'max' => round(max($values), 1),
                    'data_points' => count($values)
                ];
            }
        }

        return ['status' => 'success', 'trends' => $trends, 'period_days' => $days, 'total_entries' => count($logs)];
    }

    /**
     * Calculate predictive risk score (0-100)
     */
    public function calculateRiskScore($patientId) {
        $score = 0;
        $factors = [];

        // Get patient info
        $stmt = $this->pdo->prepare("SELECT * FROM patients WHERE id = ?");
        $stmt->execute([$patientId]);
        $patient = $stmt->fetch();
        if (!$patient) return null;

        // Factor 1: Recent vitals (last 3 days)
        $d3 = $this->dateSubSQL(3);
        $stmt = $this->pdo->prepare("
            SELECT * FROM health_logs
            WHERE patient_id = ? AND log_date >= {$d3}
            ORDER BY log_date DESC, log_time DESC
        ");
        $stmt->execute([$patientId]);
        $recentLogs = $stmt->fetchAll();

        if (!empty($recentLogs)) {
            $latestLog = $recentLogs[0];

            // Blood sugar scoring
            if ($latestLog['blood_sugar']) {
                $bs = $latestLog['blood_sugar'];
                if ($bs >= 200) { $score += 25; $factors['blood_sugar'] = 'critically_elevated'; }
                elseif ($bs >= 140) { $score += 15; $factors['blood_sugar'] = 'elevated'; }
                elseif ($bs < 70) { $score += 20; $factors['blood_sugar'] = 'low'; }
                else { $factors['blood_sugar'] = 'normal'; }
            }

            // BP scoring
            if ($latestLog['blood_pressure_systolic']) {
                $sys = $latestLog['blood_pressure_systolic'];
                if ($sys >= 180) { $score += 25; $factors['blood_pressure'] = 'critical'; }
                elseif ($sys >= 140) { $score += 15; $factors['blood_pressure'] = 'elevated'; }
                else { $factors['blood_pressure'] = 'normal'; }
            }

            // Oxygen scoring
            if ($latestLog['oxygen_saturation']) {
                $spo2 = $latestLog['oxygen_saturation'];
                if ($spo2 <= 88) { $score += 25; $factors['oxygen'] = 'critical'; }
                elseif ($spo2 <= 92) { $score += 15; $factors['oxygen'] = 'low'; }
                else { $factors['oxygen'] = 'normal'; }
            }

            // Red alerts count
            $redCount = 0;
            foreach ($recentLogs as $log) {
                if ($log['alert_level'] === 'Red') $redCount++;
            }
            if ($redCount >= 3) { $score += 15; $factors['alert_frequency'] = 'high'; }
            elseif ($redCount >= 1) { $score += 8; $factors['alert_frequency'] = 'moderate'; }
        }

        // Factor 2: Trend analysis
        $trends = $this->detectTrends($patientId, 7);
        if ($trends['status'] === 'success') {
            if (isset($trends['trends']['blood_sugar']) && $trends['trends']['blood_sugar']['direction'] === 'increasing') {
                $score += 10;
                $factors['bs_trend'] = 'rising';
            }
            if (isset($trends['trends']['blood_pressure_systolic']) && $trends['trends']['blood_pressure_systolic']['direction'] === 'increasing') {
                $score += 8;
                $factors['bp_trend'] = 'rising';
            }
        }

        // Factor 3: Medication adherence
        $d7 = $this->dateSubSQL(7);
        $stmt = $this->pdo->prepare("
            SELECT status, COUNT(*) as cnt FROM medication_adherence
            WHERE patient_id = ? AND log_date >= {$d7}
            GROUP BY status
        ");
        $stmt->execute([$patientId]);
        $adherence = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
        $missed = $adherence['Missed'] ?? 0;
        $total = array_sum($adherence ?: [0]);
        if ($total > 0 && ($missed / $total) > 0.3) {
            $score += 10;
            $factors['medication_adherence'] = 'poor';
        } elseif ($total > 0 && ($missed / $total) > 0.1) {
            $score += 5;
            $factors['medication_adherence'] = 'partial';
        } else {
            $factors['medication_adherence'] = 'good';
        }

        // Factor 4: Chronic conditions
        if (!empty($patient['chronic_conditions'])) {
            $conditions = strtolower($patient['chronic_conditions']);
            if (strpos($conditions, 'diabetes') !== false) $score += 5;
            if (strpos($conditions, 'heart') !== false || strpos($conditions, 'coronary') !== false) $score += 5;
            if (strpos($conditions, 'copd') !== false) $score += 5;
            $factors['chronic_conditions'] = $patient['chronic_conditions'];
        }

        // Cap score at 100
        $score = min(100, $score);

        // Determine risk level
        $riskLevel = 'Low';
        if ($score >= 65) $riskLevel = 'High';
        elseif ($score >= 35) $riskLevel = 'Medium';

        // Save risk score
        $stmt = $this->pdo->prepare("INSERT INTO risk_scores (patient_id, score, risk_level, factors) VALUES (?, ?, ?, ?)");
        $stmt->execute([$patientId, $score, $riskLevel, json_encode($factors)]);

        // Update patient risk level
        $stmt = $this->pdo->prepare("UPDATE patients SET risk_level = ? WHERE id = ?");
        $stmt->execute([$riskLevel, $patientId]);

        return [
            'score' => $score,
            'risk_level' => $riskLevel,
            'factors' => $factors,
            'calculated_at' => date('Y-m-d H:i:s')
        ];
    }

    /**
     * Generate alerts for a health log entry
     */
    public function generateAlerts($patientId, $healthLogId, $analysis) {
        $stmt = $this->pdo->prepare("SELECT assigned_doctor_id FROM patients WHERE id = ?");
        $stmt->execute([$patientId]);
        $patient = $stmt->fetch();
        $doctorId = $patient['assigned_doctor_id'] ?? null;

        foreach ($analysis['alerts'] as $alert) {
            $stmt = $this->pdo->prepare("
                INSERT INTO alerts (patient_id, doctor_id, health_log_id, alert_type, title, message)
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $patientId,
                $doctorId,
                $healthLogId,
                $alert['level'],
                "AI Alert: {$alert['metric']} - {$alert['level']}",
                $alert['message']
            ]);
        }
    }

    /**
     * Get health summary for a patient
     */
    public function getHealthSummary($patientId) {
        // Latest log
        $stmt = $this->pdo->prepare("SELECT * FROM health_logs WHERE patient_id = ? ORDER BY log_date DESC, log_time DESC LIMIT 1");
        $stmt->execute([$patientId]);
        $latestLog = $stmt->fetch();

        // Alert counts
        $d7 = $this->dateSubSQL(7);
        $stmt = $this->pdo->prepare("
            SELECT alert_type, COUNT(*) as cnt FROM alerts
            WHERE patient_id = ? AND created_at >= {$d7}
            GROUP BY alert_type
        ");
        $stmt->execute([$patientId]);
        $alertCounts = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

        // Medication adherence rate
        $stmt = $this->pdo->prepare("
            SELECT
                COUNT(CASE WHEN status = 'Taken' THEN 1 END) as taken,
                COUNT(*) as total
            FROM medication_adherence
            WHERE patient_id = ? AND log_date >= {$d7}
        ");
        $stmt->execute([$patientId]);
        $adherence = $stmt->fetch();
        $adherenceRate = $adherence['total'] > 0 ? round(($adherence['taken'] / $adherence['total']) * 100) : 0;

        // Latest risk score
        $stmt = $this->pdo->prepare("SELECT * FROM risk_scores WHERE patient_id = ? ORDER BY calculated_at DESC LIMIT 1");
        $stmt->execute([$patientId]);
        $riskScore = $stmt->fetch();

        return [
            'latest_log' => $latestLog,
            'alert_counts' => [
                'red' => $alertCounts['Red'] ?? 0,
                'yellow' => $alertCounts['Yellow'] ?? 0,
                'green' => $alertCounts['Green'] ?? 0,
            ],
            'adherence_rate' => $adherenceRate,
            'risk_score' => $riskScore
        ];
    }

    /**
     * Get normal ranges (for display)
     */
    public function getNormalRanges() {
        return $this->normalRanges;
    }
}
