/**
 * Patient Dashboard JavaScript
 * Handles: Navigation, Charts, Form Submissions, Medication Logging
 */

// =====================================================
// NAVIGATION
// =====================================================
document.querySelectorAll('.sidebar-nav .nav-item').forEach(item => {
    item.addEventListener('click', function () {
        const section = this.dataset.section;

        // Update active nav
        document.querySelectorAll('.sidebar-nav .nav-item').forEach(n => n.classList.remove('active'));
        this.classList.add('active');

        // Show section
        document.querySelectorAll('.content-section').forEach(s => s.classList.remove('active'));
        const target = document.getElementById('section-' + section);
        if (target) target.classList.add('active');

        // Close mobile sidebar
        document.getElementById('sidebar').classList.remove('active');
    });
});

// Sidebar Toggle (Mobile)
document.getElementById('sidebarToggle')?.addEventListener('click', () => {
    document.getElementById('sidebar').classList.toggle('active');
});

// Clock
function updateClock() {
    const now = new Date();
    const el = document.getElementById('currentTime');
    if (el) el.textContent = now.toLocaleString('en-US', { weekday: 'short', hour: 'numeric', minute: '2-digit', second: '2-digit' });
}
setInterval(updateClock, 1000);
updateClock();

// =====================================================
// VITALS CHART
// =====================================================
let vitalsChart = null;

function initVitalsChart(type = 'bs') {
    const ctx = document.getElementById('vitalsChart');
    if (!ctx) return;

    if (vitalsChart) vitalsChart.destroy();

    let datasets = [];
    let title = '';

    switch (type) {
        case 'bs':
            datasets = [{
                label: 'Blood Sugar (mg/dL)',
                data: chartBS,
                borderColor: '#3b82f6',
                backgroundColor: 'rgba(59, 130, 246, 0.1)',
                fill: true,
                tension: 0.4,
                pointBackgroundColor: '#3b82f6',
                pointBorderWidth: 2,
                pointRadius: 5,
            }];
            title = 'Blood Sugar Trend';
            break;
        case 'bp':
            datasets = [
                {
                    label: 'Systolic',
                    data: chartSys,
                    borderColor: '#ef4444',
                    backgroundColor: 'rgba(239, 68, 68, 0.1)',
                    fill: false,
                    tension: 0.4,
                    pointBackgroundColor: '#ef4444',
                    pointRadius: 5,
                },
                {
                    label: 'Diastolic',
                    data: chartDia,
                    borderColor: '#f97316',
                    backgroundColor: 'rgba(249, 115, 22, 0.1)',
                    fill: false,
                    tension: 0.4,
                    pointBackgroundColor: '#f97316',
                    pointRadius: 5,
                }
            ];
            title = 'Blood Pressure Trend';
            break;
        case 'hr':
            datasets = [{
                label: 'Heart Rate (bpm)',
                data: chartHR,
                borderColor: '#f59e0b',
                backgroundColor: 'rgba(245, 158, 11, 0.1)',
                fill: true,
                tension: 0.4,
                pointBackgroundColor: '#f59e0b',
                pointRadius: 5,
            }];
            title = 'Heart Rate Trend';
            break;
        case 'spo2':
            datasets = [{
                label: 'SpO2 (%)',
                data: chartSpo2,
                borderColor: '#22c55e',
                backgroundColor: 'rgba(34, 197, 94, 0.1)',
                fill: true,
                tension: 0.4,
                pointBackgroundColor: '#22c55e',
                pointRadius: 5,
            }];
            title = 'Oxygen Saturation Trend';
            break;
    }

    vitalsChart = new Chart(ctx, {
        type: 'line',
        data: { labels: chartLabels, datasets },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            plugins: {
                legend: {
                    labels: { color: '#94a3b8', font: { family: 'Inter', size: 12 } }
                },
                tooltip: {
                    backgroundColor: '#1e293b',
                    titleColor: '#f1f5f9',
                    bodyColor: '#94a3b8',
                    borderColor: 'rgba(148, 163, 184, 0.2)',
                    borderWidth: 1,
                    cornerRadius: 8,
                    padding: 12,
                }
            },
            scales: {
                x: {
                    grid: { color: 'rgba(148, 163, 184, 0.06)' },
                    ticks: { color: '#64748b', font: { family: 'Inter', size: 11 } }
                },
                y: {
                    grid: { color: 'rgba(148, 163, 184, 0.06)' },
                    ticks: { color: '#64748b', font: { family: 'Inter', size: 11 } }
                }
            }
        }
    });
}

// Chart toggle buttons
document.querySelectorAll('.chart-btn').forEach(btn => {
    btn.addEventListener('click', function () {
        document.querySelectorAll('.chart-btn').forEach(b => b.classList.remove('active'));
        this.classList.add('active');
        initVitalsChart(this.dataset.chart);
    });
});

// =====================================================
// RISK GAUGE CHART
// =====================================================
function initRiskGauge() {
    const ctx = document.getElementById('riskGauge');
    if (!ctx) return;

    const score = riskScore;
    let color = '#22c55e';
    if (score >= 65) color = '#ef4444';
    else if (score >= 35) color = '#f59e0b';

    new Chart(ctx, {
        type: 'doughnut',
        data: {
            datasets: [{
                data: [score, 100 - score],
                backgroundColor: [color, 'rgba(148, 163, 184, 0.1)'],
                borderWidth: 0,
                circumference: 270,
                rotation: 225,
            }]
        },
        options: {
            responsive: true,
            cutout: '80%',
            plugins: { legend: { display: false }, tooltip: { enabled: false } }
        }
    });
}

// =====================================================
// VITALS FORM SUBMISSION
// =====================================================
document.getElementById('vitalsForm')?.addEventListener('submit', function (e) {
    e.preventDefault();

    const formData = new FormData(this);
    const submitBtn = this.querySelector('button[type="submit"]');
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Analyzing...';

    fetch(BASE_URL + '/api/log_vitals.php', {
        method: 'POST',
        body: formData
    })
        .then(res => res.json())
        .then(data => {
            submitBtn.disabled = false;
            submitBtn.innerHTML = '<i class="fas fa-save me-2"></i>Submit Health Log';

            const resultDiv = document.getElementById('analysisResult');
            resultDiv.style.display = 'block';

            if (data.success) {
                const level = data.analysis.alert_level;
                resultDiv.className = `analysis-result mt-4 level-${level}`;

                let html = `<h4><i class="fas fa-${level === 'Red' ? 'exclamation-triangle' : (level === 'Yellow' ? 'exclamation-circle' : 'check-circle')} me-2"></i>AI Analysis: ${level} Alert Level</h4>`;

                if (data.analysis.alerts.length > 0) {
                    data.analysis.alerts.forEach(alert => {
                        html += `<div class="alert-msg-detail"><i class="fas fa-${alert.level === 'Red' ? 'times-circle text-danger' : 'exclamation-circle text-warning'} me-2"></i>${alert.message}</div>`;
                    });
                } else {
                    html += `<div class="alert-msg-detail"><i class="fas fa-check-circle text-success me-2"></i>All vitals are within normal ranges. Keep it up!</div>`;
                }

                if (data.risk_score) {
                    html += `<div class="mt-2" style="font-size:0.85rem;"><strong>Updated Risk Score:</strong> ${data.risk_score.score}% (${data.risk_score.risk_level})</div>`;
                }

                resultDiv.innerHTML = html;
                showToast('Health log saved successfully!', 'success');
                this.reset();
            } else {
                resultDiv.className = 'analysis-result mt-4 level-Red';
                resultDiv.innerHTML = `<h4><i class="fas fa-times-circle me-2"></i>Error</h4><p>${data.message}</p>`;
                showToast(data.message, 'error');
            }
        })
        .catch(err => {
            submitBtn.disabled = false;
            submitBtn.innerHTML = '<i class="fas fa-save me-2"></i>Submit Health Log';
            showToast('Network error. Please try again.', 'error');
        });
});

// =====================================================
// MEDICATION LOGGING
// =====================================================
document.querySelectorAll('.log-med-btn').forEach(btn => {
    btn.addEventListener('click', function () {
        const medId = this.dataset.medId;
        const status = this.dataset.status;

        const formData = new FormData();
        formData.append('patient_id', PATIENT_ID);
        formData.append('medication_id', medId);
        formData.append('status', status);

        this.disabled = true;
        this.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';

        fetch(BASE_URL + '/api/log_medication.php', {
            method: 'POST',
            body: formData
        })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    showToast(`Medication logged as ${status}`, status === 'Taken' ? 'success' : 'warning');
                    this.innerHTML = status === 'Taken' ? '<i class="fas fa-check me-1"></i>Logged' : '<i class="fas fa-times me-1"></i>Logged';
                } else {
                    showToast(data.message, 'error');
                    this.disabled = false;
                    this.innerHTML = status === 'Taken' ? '<i class="fas fa-check me-1"></i>Taken' : '<i class="fas fa-times me-1"></i>Missed';
                }
            })
            .catch(() => {
                showToast('Network error', 'error');
                this.disabled = false;
            });
    });
});

// =====================================================
// TOAST NOTIFICATIONS
// =====================================================
function showToast(message, type = 'success') {
    let container = document.querySelector('.toast-container');
    if (!container) {
        container = document.createElement('div');
        container.className = 'toast-container';
        document.body.appendChild(container);
    }

    const icons = { success: 'check-circle', error: 'times-circle', warning: 'exclamation-circle' };
    const toast = document.createElement('div');
    toast.className = `custom-toast ${type}`;
    toast.innerHTML = `<i class="fas fa-${icons[type] || 'info-circle'}"></i><span>${message}</span>`;
    container.appendChild(toast);

    setTimeout(() => {
        toast.style.opacity = '0';
        toast.style.transform = 'translateX(100%)';
        setTimeout(() => toast.remove(), 300);
    }, 4000);
}

// =====================================================
// INITIALIZE
// =====================================================
document.addEventListener('DOMContentLoaded', () => {
    initVitalsChart('bs');
    initRiskGauge();
});
