-- =====================================================
-- Data Collection & Monitoring System - Database Setup
-- AI-Driven Healthcare | Prepared by Kennedy
-- =====================================================

CREATE DATABASE IF NOT EXISTS healthcare_monitoring;
USE healthcare_monitoring;

-- =====================================================
-- PATIENTS TABLE
-- =====================================================
CREATE TABLE IF NOT EXISTS patients (
    id INT AUTO_INCREMENT PRIMARY KEY,
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100) NOT NULL,
    email VARCHAR(150),
    phone VARCHAR(20),
    date_of_birth DATE,
    gender ENUM('Male', 'Female', 'Other') DEFAULT 'Male',
    blood_type ENUM('A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-') DEFAULT 'O+',
    address TEXT,
    emergency_contact_name VARCHAR(150),
    emergency_contact_phone VARCHAR(20),
    medical_history TEXT,
    allergies TEXT,
    chronic_conditions TEXT,
    assigned_doctor_id INT,
    risk_level ENUM('Low', 'Medium', 'High') DEFAULT 'Low',
    status ENUM('Active', 'Inactive', 'Critical') DEFAULT 'Active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- =====================================================
-- DOCTORS TABLE
-- =====================================================
CREATE TABLE IF NOT EXISTS doctors (
    id INT AUTO_INCREMENT PRIMARY KEY,
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100) NOT NULL,
    email VARCHAR(150),
    phone VARCHAR(20),
    specialization VARCHAR(100),
    license_number VARCHAR(50),
    status ENUM('Active', 'Inactive') DEFAULT 'Active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- =====================================================
-- DAILY HEALTH LOGS (Blood Sugar, BP, Mood, Temp, Symptoms)
-- =====================================================
CREATE TABLE IF NOT EXISTS health_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    patient_id INT NOT NULL,
    log_date DATE NOT NULL,
    log_time TIME NOT NULL,
    blood_sugar DECIMAL(6,2) COMMENT 'mg/dL',
    blood_pressure_systolic INT COMMENT 'mmHg',
    blood_pressure_diastolic INT COMMENT 'mmHg',
    heart_rate INT COMMENT 'bpm',
    temperature DECIMAL(4,1) COMMENT 'Fahrenheit',
    oxygen_saturation DECIMAL(4,1) COMMENT 'SpO2 %',
    mood ENUM('Excellent', 'Good', 'Fair', 'Poor', 'Very Poor') DEFAULT 'Good',
    symptoms TEXT,
    notes TEXT,
    entry_method ENUM('Manual', 'Device') DEFAULT 'Manual',
    alert_level ENUM('Green', 'Yellow', 'Red') DEFAULT 'Green',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE
);

-- =====================================================
-- MEDICATION TRACKING
-- =====================================================
CREATE TABLE IF NOT EXISTS medications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    patient_id INT NOT NULL,
    medication_name VARCHAR(200) NOT NULL,
    dosage VARCHAR(100),
    frequency VARCHAR(100),
    prescribed_by INT,
    start_date DATE,
    end_date DATE,
    status ENUM('Active', 'Completed', 'Discontinued') DEFAULT 'Active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE,
    FOREIGN KEY (prescribed_by) REFERENCES doctors(id) ON DELETE SET NULL
);

-- =====================================================
-- MEDICATION ADHERENCE LOG
-- =====================================================
CREATE TABLE IF NOT EXISTS medication_adherence (
    id INT AUTO_INCREMENT PRIMARY KEY,
    patient_id INT NOT NULL,
    medication_id INT NOT NULL,
    log_date DATE NOT NULL,
    status ENUM('Taken', 'Missed', 'Late') DEFAULT 'Taken',
    taken_at DATETIME,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE,
    FOREIGN KEY (medication_id) REFERENCES medications(id) ON DELETE CASCADE
);

-- =====================================================
-- AI ALERTS & NOTIFICATIONS
-- =====================================================
CREATE TABLE IF NOT EXISTS alerts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    patient_id INT NOT NULL,
    doctor_id INT,
    health_log_id INT,
    alert_type ENUM('Green', 'Yellow', 'Red') NOT NULL,
    title VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    is_read_patient TINYINT(1) DEFAULT 0,
    is_read_doctor TINYINT(1) DEFAULT 0,
    is_resolved TINYINT(1) DEFAULT 0,
    resolved_by INT,
    resolved_at DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE,
    FOREIGN KEY (doctor_id) REFERENCES doctors(id) ON DELETE SET NULL,
    FOREIGN KEY (health_log_id) REFERENCES health_logs(id) ON DELETE SET NULL
);

-- =====================================================
-- DOCTOR NOTES
-- =====================================================
CREATE TABLE IF NOT EXISTS doctor_notes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    doctor_id INT NOT NULL,
    patient_id INT NOT NULL,
    note_type ENUM('General', 'Follow-up', 'Prescription', 'Consultation', 'Emergency') DEFAULT 'General',
    title VARCHAR(255),
    content TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (doctor_id) REFERENCES doctors(id) ON DELETE CASCADE,
    FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE
);

-- =====================================================
-- TELECONSULTATION SCHEDULE
-- =====================================================
CREATE TABLE IF NOT EXISTS consultations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    doctor_id INT NOT NULL,
    patient_id INT NOT NULL,
    scheduled_date DATE NOT NULL,
    scheduled_time TIME NOT NULL,
    duration_minutes INT DEFAULT 30,
    consultation_type ENUM('Video', 'Phone', 'In-Person') DEFAULT 'Video',
    status ENUM('Scheduled', 'Completed', 'Cancelled', 'No-Show') DEFAULT 'Scheduled',
    reason TEXT,
    doctor_summary TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (doctor_id) REFERENCES doctors(id) ON DELETE CASCADE,
    FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE
);

-- =====================================================
-- AI RISK SCORING HISTORY
-- =====================================================
CREATE TABLE IF NOT EXISTS risk_scores (
    id INT AUTO_INCREMENT PRIMARY KEY,
    patient_id INT NOT NULL,
    score DECIMAL(5,2) NOT NULL,
    risk_level ENUM('Low', 'Medium', 'High') NOT NULL,
    factors TEXT COMMENT 'JSON encoded risk factors',
    calculated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE
);

-- =====================================================
-- SEED DATA - DOCTORS
-- =====================================================
INSERT INTO doctors (first_name, last_name, email, phone, specialization, license_number) VALUES
('Dr. Sarah', 'Johnson', 'sarah.johnson@hospital.com', '+1-555-0101', 'Internal Medicine', 'LIC-2024-001'),
('Dr. Michael', 'Chen', 'michael.chen@hospital.com', '+1-555-0102', 'Cardiology', 'LIC-2024-002'),
('Dr. Emily', 'Williams', 'emily.williams@hospital.com', '+1-555-0103', 'Endocrinology', 'LIC-2024-003'),
('Dr. James', 'Brown', 'james.brown@hospital.com', '+1-555-0104', 'General Practice', 'LIC-2024-004');

-- =====================================================
-- SEED DATA - PATIENTS
-- =====================================================
INSERT INTO patients (first_name, last_name, email, phone, date_of_birth, gender, blood_type, address, emergency_contact_name, emergency_contact_phone, medical_history, allergies, chronic_conditions, assigned_doctor_id, risk_level, status) VALUES
('John', 'Doe', 'john.doe@email.com', '+1-555-1001', '1985-03-15', 'Male', 'A+', '123 Main St, Cityville', 'Jane Doe', '+1-555-1002', 'Type 2 Diabetes diagnosed 2020', 'Penicillin', 'Diabetes, Hypertension', 3, 'High', 'Active'),
('Mary', 'Smith', 'mary.smith@email.com', '+1-555-1003', '1990-07-22', 'Female', 'O+', '456 Oak Ave, Townsburg', 'Bob Smith', '+1-555-1004', 'Asthma since childhood', 'None', 'Asthma', 1, 'Low', 'Active'),
('Robert', 'Garcia', 'robert.garcia@email.com', '+1-555-1005', '1978-11-08', 'Male', 'B+', '789 Pine Rd, Villageton', 'Maria Garcia', '+1-555-1006', 'Heart disease, bypass surgery 2022', 'Aspirin', 'Coronary Artery Disease, High Cholesterol', 2, 'High', 'Active'),
('Lisa', 'Anderson', 'lisa.anderson@email.com', '+1-555-1007', '1995-01-30', 'Female', 'AB+', '321 Elm St, Hamletville', 'Tom Anderson', '+1-555-1008', 'Gestational diabetes 2023', 'Sulfa drugs', 'Pre-diabetes', 3, 'Medium', 'Active'),
('David', 'Wilson', 'david.wilson@email.com', '+1-555-1009', '1968-09-12', 'Male', 'O-', '654 Maple Dr, Borough City', 'Susan Wilson', '+1-555-1010', 'COPD, former smoker', 'Latex', 'COPD, Hypertension', 1, 'Medium', 'Active');

-- =====================================================
-- SEED DATA - MEDICATIONS
-- =====================================================
INSERT INTO medications (patient_id, medication_name, dosage, frequency, prescribed_by, start_date, status) VALUES
(1, 'Metformin', '500mg', 'Twice daily', 3, '2024-01-15', 'Active'),
(1, 'Lisinopril', '10mg', 'Once daily', 3, '2024-01-15', 'Active'),
(2, 'Albuterol Inhaler', '2 puffs', 'As needed', 1, '2024-02-01', 'Active'),
(3, 'Atorvastatin', '40mg', 'Once daily', 2, '2024-01-20', 'Active'),
(3, 'Aspirin', '81mg', 'Once daily', 2, '2024-01-20', 'Active'),
(4, 'Metformin', '250mg', 'Once daily', 3, '2024-03-01', 'Active'),
(5, 'Tiotropium', '18mcg', 'Once daily', 1, '2024-02-15', 'Active'),
(5, 'Amlodipine', '5mg', 'Once daily', 1, '2024-02-15', 'Active');

-- =====================================================
-- SEED DATA - HEALTH LOGS (Last 7 days for patient 1 - Diabetic)
-- =====================================================
INSERT INTO health_logs (patient_id, log_date, log_time, blood_sugar, blood_pressure_systolic, blood_pressure_diastolic, heart_rate, temperature, oxygen_saturation, mood, symptoms, alert_level) VALUES
(1, CURDATE() - INTERVAL 6 DAY, '08:00:00', 180.0, 145, 92, 82, 98.6, 97.0, 'Fair', 'Mild headache', 'Yellow'),
(1, CURDATE() - INTERVAL 5 DAY, '08:15:00', 165.0, 140, 88, 78, 98.4, 97.5, 'Good', NULL, 'Yellow'),
(1, CURDATE() - INTERVAL 4 DAY, '07:45:00', 195.0, 148, 95, 85, 98.8, 96.5, 'Poor', 'Dizziness, blurred vision', 'Red'),
(1, CURDATE() - INTERVAL 3 DAY, '08:30:00', 210.0, 150, 96, 88, 99.0, 96.0, 'Poor', 'Fatigue, frequent urination', 'Red'),
(1, CURDATE() - INTERVAL 2 DAY, '08:00:00', 220.0, 152, 98, 90, 99.1, 95.8, 'Very Poor', 'Severe fatigue, blurred vision, nausea', 'Red'),
(1, CURDATE() - INTERVAL 1 DAY, '07:50:00', 190.0, 142, 90, 80, 98.6, 97.0, 'Fair', 'Mild fatigue', 'Yellow'),
(1, CURDATE(), '08:10:00', 175.0, 138, 86, 76, 98.4, 97.5, 'Good', NULL, 'Yellow'),

(2, CURDATE() - INTERVAL 6 DAY, '09:00:00', 95.0, 118, 76, 72, 98.2, 98.0, 'Good', NULL, 'Green'),
(2, CURDATE() - INTERVAL 4 DAY, '08:45:00', 92.0, 120, 78, 70, 98.4, 97.5, 'Excellent', NULL, 'Green'),
(2, CURDATE() - INTERVAL 2 DAY, '09:15:00', 98.0, 122, 80, 74, 98.6, 97.0, 'Good', 'Mild wheezing', 'Green'),
(2, CURDATE(), '08:30:00', 90.0, 116, 74, 68, 98.2, 98.5, 'Excellent', NULL, 'Green'),

(3, CURDATE() - INTERVAL 5 DAY, '07:30:00', 110.0, 155, 100, 92, 98.8, 95.0, 'Poor', 'Chest tightness', 'Red'),
(3, CURDATE() - INTERVAL 3 DAY, '07:45:00', 105.0, 148, 95, 88, 98.6, 96.0, 'Fair', 'Mild chest discomfort', 'Yellow'),
(3, CURDATE() - INTERVAL 1 DAY, '08:00:00', 102.0, 142, 90, 84, 98.4, 96.5, 'Good', NULL, 'Yellow'),
(3, CURDATE(), '07:30:00', 108.0, 150, 96, 90, 98.6, 95.5, 'Fair', 'Shortness of breath', 'Red'),

(4, CURDATE() - INTERVAL 4 DAY, '08:00:00', 125.0, 125, 82, 75, 98.4, 98.0, 'Good', NULL, 'Yellow'),
(4, CURDATE() - INTERVAL 2 DAY, '08:15:00', 130.0, 128, 84, 78, 98.6, 97.5, 'Fair', 'Mild fatigue', 'Yellow'),
(4, CURDATE(), '08:30:00', 118.0, 122, 80, 72, 98.2, 98.0, 'Good', NULL, 'Green'),

(5, CURDATE() - INTERVAL 3 DAY, '09:00:00', 100.0, 145, 92, 80, 98.6, 93.0, 'Fair', 'Shortness of breath', 'Yellow'),
(5, CURDATE() - INTERVAL 1 DAY, '08:45:00', 98.0, 140, 88, 78, 98.4, 94.0, 'Good', 'Mild cough', 'Yellow'),
(5, CURDATE(), '09:00:00', 102.0, 142, 90, 82, 98.8, 92.5, 'Fair', 'Wheezing, cough', 'Yellow');

-- =====================================================
-- SEED DATA - MEDICATION ADHERENCE
-- =====================================================
INSERT INTO medication_adherence (patient_id, medication_id, log_date, status, taken_at) VALUES
(1, 1, CURDATE() - INTERVAL 2 DAY, 'Taken', NOW() - INTERVAL 2 DAY),
(1, 1, CURDATE() - INTERVAL 1 DAY, 'Taken', NOW() - INTERVAL 1 DAY),
(1, 1, CURDATE(), 'Taken', NOW()),
(1, 2, CURDATE() - INTERVAL 2 DAY, 'Taken', NOW() - INTERVAL 2 DAY),
(1, 2, CURDATE() - INTERVAL 1 DAY, 'Missed', NULL),
(1, 2, CURDATE(), 'Taken', NOW()),
(3, 4, CURDATE() - INTERVAL 1 DAY, 'Taken', NOW() - INTERVAL 1 DAY),
(3, 4, CURDATE(), 'Taken', NOW()),
(3, 5, CURDATE() - INTERVAL 1 DAY, 'Missed', NULL),
(3, 5, CURDATE(), 'Late', NOW());

-- =====================================================
-- SEED DATA - ALERTS
-- =====================================================
INSERT INTO alerts (patient_id, doctor_id, alert_type, title, message, is_read_doctor) VALUES
(1, 3, 'Red', 'Critical Blood Sugar Level', 'Patient John Doe recorded fasting blood sugar of 220 mg/dL. Immediate attention required.', 0),
(1, 3, 'Yellow', 'Rising Blood Pressure Trend', 'Patient John Doe shows increasing blood pressure over 3 days. Current: 152/98 mmHg.', 0),
(3, 2, 'Red', 'Critical Blood Pressure', 'Patient Robert Garcia recorded BP 155/100 mmHg with chest tightness. Cardiac risk elevated.', 0),
(5, 1, 'Yellow', 'Low Oxygen Saturation', 'Patient David Wilson SpO2 dropped to 92.5%. Monitor closely for COPD exacerbation.', 1),
(1, 3, 'Red', 'Medication Non-Adherence', 'Patient John Doe missed Lisinopril dose yesterday. Combined with elevated BP, risk level increased.', 0);

-- =====================================================
-- SEED DATA - DOCTOR NOTES
-- =====================================================
INSERT INTO doctor_notes (doctor_id, patient_id, note_type, title, content) VALUES
(3, 1, 'Follow-up', 'Diabetes Management Review', 'Patient blood sugar trending upward over past week. Consider increasing Metformin to 750mg. Schedule follow-up in 3 days.'),
(2, 3, 'Emergency', 'Cardiac Monitoring', 'Patient presented with chest tightness and elevated BP. ECG recommended. Increase monitoring frequency to twice daily.'),
(1, 5, 'Consultation', 'COPD Assessment', 'Oxygen saturation declining. Consider adding rescue inhaler. Pulmonary function test recommended.');

-- =====================================================
-- SEED DATA - CONSULTATIONS
-- =====================================================
INSERT INTO consultations (doctor_id, patient_id, scheduled_date, scheduled_time, consultation_type, status, reason) VALUES
(3, 1, CURDATE() + INTERVAL 1 DAY, '10:00:00', 'Video', 'Scheduled', 'Urgent: Blood sugar management review'),
(2, 3, CURDATE() + INTERVAL 2 DAY, '14:00:00', 'In-Person', 'Scheduled', 'Cardiac follow-up and ECG review'),
(1, 5, CURDATE() + INTERVAL 3 DAY, '11:30:00', 'Phone', 'Scheduled', 'COPD management and medication adjustment'),
(3, 4, CURDATE() + INTERVAL 5 DAY, '09:00:00', 'Video', 'Scheduled', 'Pre-diabetes monitoring check-in');

-- =====================================================
-- SEED DATA - RISK SCORES
-- =====================================================
INSERT INTO risk_scores (patient_id, score, risk_level, factors) VALUES
(1, 82.5, 'High', '{"blood_sugar": "critically_elevated", "bp_trend": "rising", "medication_adherence": "partial", "symptoms": "multiple"}'),
(2, 15.0, 'Low', '{"blood_sugar": "normal", "bp_trend": "stable", "medication_adherence": "good", "symptoms": "minimal"}'),
(3, 78.0, 'High', '{"blood_sugar": "borderline", "bp_trend": "elevated", "cardiac_history": "yes", "symptoms": "chest_related"}'),
(4, 42.0, 'Medium', '{"blood_sugar": "borderline", "bp_trend": "stable", "pre_diabetes": "yes", "symptoms": "mild"}'),
(5, 55.0, 'Medium', '{"oxygen": "low", "bp_trend": "elevated", "copd": "yes", "symptoms": "respiratory"}');
