/**
 * Doctor Dashboard JavaScript
 * Handles: Navigation, Patient Detail, Charts, Forms, Alerts, Consultations, Notes
 */

// =====================================================
// NAVIGATION
// =====================================================
document.querySelectorAll('.sidebar-nav .nav-item').forEach(item => {
    item.addEventListener('click', function () {
        const section = this.dataset.section;
        document.querySelectorAll('.sidebar-nav .nav-item').forEach(n => n.classList.remove('active'));
        this.classList.add('active');
        document.querySelectorAll('.content-section').forEach(s => s.classList.remove('active'));
        const target = document.getElementById('section-' + section);
        if (target) target.classList.add('active');
        document.getElementById('sidebar').classList.remove('active');
    });
});

// Sidebar Toggle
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
// PATIENT DETAIL VIEW
// =====================================================
let patientChart = null;

function viewPatientDetail(patientId) {
    // Switch to patient detail section
    document.querySelectorAll('.sidebar-nav .nav-item').forEach(n => n.classList.remove('active'));
    document.querySelector('[data-section="patient-detail"]').classList.add('active');
    document.querySelectorAll('.content-section').forEach(s => s.classList.remove('active'));
    document.getElementById('section-patient-detail').classList.add('active');

    const container = document.getElementById('patientDetailContent');
    container.innerHTML = '<div class="text-center p-5"><i class="fas fa-spinner fa-spin fa-2x" style="color:#64748b;"></i><p class="mt-2" style="color:#64748b;">Loading patient data...</p></div>';

    fetch(`${BASE_URL}/api/get_patient_detail.php?patient_id=${patientId}`)
        .then(res => res.json())
        .then(data => {
            if (!data.success) {
                container.innerHTML = `<div class="empty-state-lg"><i class="fas fa-exclamation-circle"></i><h4>Error</h4><p>${data.message}</p></div>`;
                return;
            }

            const p = data.patient;
            const risk = data.risk_score;
            const initials = (p.first_name[0] + p.last_name[0]).toUpperCase();
            const riskClass = (risk?.risk_level || p.risk_level).toLowerCase();

            let html = `
                <div class="detail-header">
                    <div class="detail-avatar">${initials}</div>
                    <div>
                        <h3 class="detail-name">${p.first_name} ${p.last_name}</h3>
                        <div class="detail-meta">
                            ${p.gender} | ${p.blood_type} | DOB: ${p.date_of_birth || 'N/A'}<br>
                            ${p.chronic_conditions || 'No chronic conditions'} | Allergies: ${p.allergies || 'None'}
                        </div>
                    </div>
                    <div class="detail-badges">
                        <span class="risk-indicator risk-${riskClass}">${risk?.risk_level || p.risk_level} Risk (${risk?.score || '?'}%)</span>
                    </div>
                </div>

                <!-- Quick Vitals -->
                <div class="stats-grid mb-4">
                    ${buildStatCard('fa-tint', 'Blood Sugar', data.health_logs[0]?.blood_sugar || '--', 'mg/dL', 'blue')}
                    ${buildStatCard('fa-heart', 'Blood Pressure', (data.health_logs[0]?.blood_pressure_systolic || '--') + '/' + (data.health_logs[0]?.blood_pressure_diastolic || '--'), 'mmHg', 'red')}
                    ${buildStatCard('fa-lungs', 'SpO2', (data.health_logs[0]?.oxygen_saturation || '--') + '%', '', 'green')}
                    ${buildStatCard('fa-heartbeat', 'Heart Rate', data.health_logs[0]?.heart_rate || '--', 'bpm', 'orange')}
                </div>

                <!-- Charts -->
                <div class="row g-4">
                    <div class="col-lg-8">
                        <div class="card-dark">
                            <div class="card-dark-header">
                                <h3><i class="fas fa-chart-line me-2"></i>Vitals Trend</h3>
                                <div class="chart-toggle">
                                    <button class="chart-btn active" onclick="updatePatientChart('bs', ${JSON.stringify(data.chart_data_7)}, ${JSON.stringify(data.chart_data_30)})">7 Day</button>
                                    <button class="chart-btn" onclick="updatePatientChart('bs30', ${JSON.stringify(data.chart_data_7)}, ${JSON.stringify(data.chart_data_30)})">30 Day</button>
                                </div>
                            </div>
                            <div class="card-dark-body" style="height:320px;">
                                <canvas id="patientDetailChart"></canvas>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-4">
                        <div class="card-dark h-100">
                            <div class="card-dark-header"><h3><i class="fas fa-pills me-2"></i>Medications</h3></div>
                            <div class="card-dark-body" style="max-height:280px;overflow-y:auto;">
                                ${data.medications.length > 0 ?
                data.medications.map(m => `
                                    <div style="padding:0.5rem;border-bottom:1px solid rgba(148,163,184,0.1);">
                                        <div style="font-weight:600;color:#f1f5f9;font-size:0.9rem;">${m.medication_name}</div>
                                        <div style="font-size:0.78rem;color:#94a3b8;">${m.dosage} - ${m.frequency}</div>
                                        <span class="badge-adherence badge-${(m.last_adherence || 'taken').toLowerCase()}">${m.last_adherence || 'N/A'}</span>
                                    </div>
                                `).join('') :
                '<div class="empty-state"><p>No active medications</p></div>'
            }
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Recent Alerts & Notes -->
                <div class="row g-4 mt-2">
                    <div class="col-lg-6">
                        <div class="card-dark">
                            <div class="card-dark-header"><h3><i class="fas fa-bell me-2"></i>Recent Alerts</h3></div>
                            <div class="card-dark-body" style="max-height:300px;overflow-y:auto;">
                                ${data.alerts.length > 0 ?
                data.alerts.map(a => `
                                    <div class="alert-item alert-${a.alert_type.toLowerCase()}">
                                        <div class="alert-icon"><i class="fas fa-${a.alert_type === 'Red' ? 'exclamation-triangle' : 'exclamation-circle'}"></i></div>
                                        <div class="alert-content">
                                            <div class="alert-title">${a.title}</div>
                                            <div class="alert-msg">${a.message.substring(0, 100)}...</div>
                                            <div class="alert-time">${new Date(a.created_at).toLocaleDateString('en-US', { month: 'short', day: 'numeric', hour: 'numeric', minute: '2-digit' })}</div>
                                        </div>
                                    </div>
                                `).join('') :
                '<div class="empty-state"><i class="fas fa-check-circle"></i><p>No recent alerts</p></div>'
            }
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-6">
                        <div class="card-dark">
                            <div class="card-dark-header"><h3><i class="fas fa-clipboard me-2"></i>Clinical Notes</h3></div>
                            <div class="card-dark-body" style="max-height:300px;overflow-y:auto;">
                                ${data.notes.length > 0 ?
                data.notes.map(n => `
                                    <div style="padding:0.75rem;border-bottom:1px solid rgba(148,163,184,0.1);">
                                        <div style="display:flex;justify-content:space-between;margin-bottom:0.3rem;">
                                            <span class="note-type-badge note-type-${n.note_type.toLowerCase()}">${n.note_type}</span>
                                            <span style="font-size:0.7rem;color:#64748b;">${new Date(n.created_at).toLocaleDateString()}</span>
                                        </div>
                                        <div style="font-weight:600;color:#f1f5f9;font-size:0.9rem;">${n.title || 'Untitled'}</div>
                                        <div style="font-size:0.8rem;color:#94a3b8;margin-top:0.2rem;">${n.content.substring(0, 150)}${n.content.length > 150 ? '...' : ''}</div>
                                        <div style="font-size:0.72rem;color:#64748b;margin-top:0.3rem;">By ${n.author}</div>
                                    </div>
                                `).join('') :
                '<div class="empty-state"><p>No clinical notes</p></div>'
            }
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Health History Table -->
                <div class="card-dark mt-4">
                    <div class="card-dark-header"><h3><i class="fas fa-history me-2"></i>Health Log History</h3></div>
                    <div class="card-dark-body">
                        <div class="table-responsive">
                            <table class="table table-dark-custom">
                                <thead>
                                    <tr><th>Date</th><th>Blood Sugar</th><th>BP</th><th>HR</th><th>Temp</th><th>SpO2</th><th>Mood</th><th>Symptoms</th><th>Alert</th></tr>
                                </thead>
                                <tbody>
                                    ${data.health_logs.map(l => `
                                        <tr>
                                            <td>${new Date(l.log_date).toLocaleDateString('en-US', { month: 'short', day: 'numeric' })}</td>
                                            <td class="${(l.blood_sugar || 0) >= 200 ? 'text-danger fw-bold' : (l.blood_sugar || 0) >= 140 ? 'text-warning' : ''}">${l.blood_sugar || '-'}</td>
                                            <td>${(l.blood_pressure_systolic || '-') + '/' + (l.blood_pressure_diastolic || '-')}</td>
                                            <td>${l.heart_rate || '-'}</td>
                                            <td>${l.temperature || '-'}</td>
                                            <td>${l.oxygen_saturation || '-'}%</td>
                                            <td>${l.mood || '-'}</td>
                                            <td style="max-width:150px;overflow:hidden;text-overflow:ellipsis;">${l.symptoms || '-'}</td>
                                            <td><span class="badge-alert badge-${l.alert_level.toLowerCase()}">${l.alert_level}</span></td>
                                        </tr>
                                    `).join('')}
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            `;

            container.innerHTML = html;

            // Initialize chart
            setTimeout(() => {
                initPatientDetailChart(data.chart_data_7);
            }, 100);
        })
        .catch(err => {
            container.innerHTML = `<div class="empty-state-lg"><i class="fas fa-exclamation-circle"></i><h4>Error Loading Patient</h4><p>${err.message}</p></div>`;
        });
}

function buildStatCard(icon, label, value, unit, color) {
    return `
        <div class="stat-card stat-${color}">
            <div class="stat-icon"><i class="fas ${icon}"></i></div>
            <div class="stat-info">
                <div class="stat-value">${value}</div>
                <div class="stat-label">${label} ${unit ? '(' + unit + ')' : ''}</div>
            </div>
        </div>
    `;
}

function initPatientDetailChart(data) {
    const ctx = document.getElementById('patientDetailChart');
    if (!ctx) return;

    if (patientChart) patientChart.destroy();

    const labels = data.map(d => {
        const date = new Date(d.log_date);
        return date.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
    });

    patientChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels,
            datasets: [
                {
                    label: 'Blood Sugar',
                    data: data.map(d => d.avg_bs ? Math.round(d.avg_bs * 10) / 10 : null),
                    borderColor: '#3b82f6',
                    backgroundColor: 'rgba(59, 130, 246, 0.1)',
                    fill: true,
                    tension: 0.4,
                    pointRadius: 4,
                },
                {
                    label: 'Systolic BP',
                    data: data.map(d => d.avg_sys ? Math.round(d.avg_sys * 10) / 10 : null),
                    borderColor: '#ef4444',
                    fill: false,
                    tension: 0.4,
                    pointRadius: 4,
                },
                {
                    label: 'SpO2',
                    data: data.map(d => d.avg_spo2 ? Math.round(d.avg_spo2 * 10) / 10 : null),
                    borderColor: '#22c55e',
                    fill: false,
                    tension: 0.4,
                    pointRadius: 4,
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            plugins: {
                legend: { labels: { color: '#94a3b8', font: { family: 'Inter', size: 11 } } },
                tooltip: {
                    backgroundColor: '#1e293b',
                    titleColor: '#f1f5f9',
                    bodyColor: '#94a3b8',
                    borderColor: 'rgba(148,163,184,0.2)',
                    borderWidth: 1,
                    cornerRadius: 8,
                }
            },
            scales: {
                x: { grid: { color: 'rgba(148,163,184,0.06)' }, ticks: { color: '#64748b', font: { size: 11 } } },
                y: { grid: { color: 'rgba(148,163,184,0.06)' }, ticks: { color: '#64748b', font: { size: 11 } } }
            }
        }
    });
}

function updatePatientChart(type, data7, data30) {
    const data = type === 'bs30' ? data30 : data7;
    initPatientDetailChart(data);
    // Toggle button styles
    document.querySelectorAll('#section-patient-detail .chart-btn').forEach(b => b.classList.remove('active'));
    event.target.classList.add('active');
}

// =====================================================
// PATIENT SEARCH & FILTER
// =====================================================
document.getElementById('patientSearch')?.addEventListener('input', function () {
    const query = this.value.toLowerCase();
    document.querySelectorAll('.patient-card').forEach(card => {
        const name = card.dataset.name;
        card.style.display = name.includes(query) ? '' : 'none';
    });
});

document.querySelectorAll('[data-filter]').forEach(btn => {
    btn.addEventListener('click', function () {
        document.querySelectorAll('[data-filter]').forEach(b => b.classList.remove('active'));
        this.classList.add('active');

        const filter = this.dataset.filter;
        document.querySelectorAll('.patient-card').forEach(card => {
            if (filter === 'all' || card.dataset.risk === filter) {
                card.style.display = '';
            } else {
                card.style.display = 'none';
            }
        });
    });
});

// Alert filter
document.querySelectorAll('[data-alert-filter]').forEach(btn => {
    btn.addEventListener('click', function () {
        document.querySelectorAll('[data-alert-filter]').forEach(b => b.classList.remove('active'));
        this.classList.add('active');

        const filter = this.dataset.alertFilter;
        document.querySelectorAll('.alert-card').forEach(card => {
            if (filter === 'all') {
                card.style.display = '';
            } else if (filter === 'unread') {
                card.style.display = card.classList.contains('unread') ? '' : 'none';
            } else {
                card.style.display = card.dataset.alertType === filter ? '' : 'none';
            }
        });
    });
});

// =====================================================
// ALERT ACTIONS
// =====================================================
document.querySelectorAll('.resolve-alert-btn').forEach(btn => {
    btn.addEventListener('click', function (e) {
        e.stopPropagation();
        const alertId = this.dataset.alertId;
        const formData = new FormData();
        formData.append('alert_id', alertId);
        formData.append('action', 'resolve');
        formData.append('doctor_id', DOCTOR_ID);

        fetch(BASE_URL + '/api/update_alert.php', { method: 'POST', body: formData })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    this.outerHTML = '<span class="text-success"><i class="fas fa-check-circle me-1"></i>Resolved</span>';
                    showToast('Alert resolved', 'success');
                }
            });
    });
});

document.querySelectorAll('.mark-read-btn').forEach(btn => {
    btn.addEventListener('click', function (e) {
        e.stopPropagation();
        const alertId = this.dataset.alertId;
        const formData = new FormData();
        formData.append('alert_id', alertId);
        formData.append('action', 'mark_read_doctor');

        fetch(BASE_URL + '/api/update_alert.php', { method: 'POST', body: formData })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    this.closest('.alert-card').classList.remove('unread');
                    this.remove();
                    showToast('Marked as read', 'success');
                }
            });
    });
});

// =====================================================
// CONSULTATION ACTIONS
// =====================================================
document.querySelectorAll('.complete-consult-btn').forEach(btn => {
    btn.addEventListener('click', function () {
        const id = this.dataset.id;
        const formData = new FormData();
        formData.append('consultation_id', id);
        formData.append('status', 'Completed');

        fetch(BASE_URL + '/api/update_consultation.php', { method: 'POST', body: formData })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    this.closest('.consult-card').style.opacity = '0.5';
                    this.innerHTML = '<i class="fas fa-check"></i> Done';
                    this.disabled = true;
                    showToast('Consultation completed', 'success');
                }
            });
    });
});

document.querySelectorAll('.cancel-consult-btn').forEach(btn => {
    btn.addEventListener('click', function () {
        if (!confirm('Cancel this consultation?')) return;
        const id = this.dataset.id;
        const formData = new FormData();
        formData.append('consultation_id', id);
        formData.append('status', 'Cancelled');

        fetch(BASE_URL + '/api/update_consultation.php', { method: 'POST', body: formData })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    this.closest('.col-md-6, .col-lg-4').remove();
                    showToast('Consultation cancelled', 'warning');
                }
            });
    });
});

// =====================================================
// SCHEDULE CONSULTATION FORM
// =====================================================
document.getElementById('consultForm')?.addEventListener('submit', function (e) {
    e.preventDefault();
    const formData = new FormData(this);

    fetch(BASE_URL + '/api/schedule_consultation.php', { method: 'POST', body: formData })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                showToast('Consultation scheduled!', 'success');
                bootstrap.Modal.getInstance(document.getElementById('scheduleModal')).hide();
                setTimeout(() => location.reload(), 1000);
            } else {
                showToast(data.message, 'error');
            }
        });
});

// =====================================================
// ADD NOTE FORM
// =====================================================
document.getElementById('noteForm')?.addEventListener('submit', function (e) {
    e.preventDefault();
    const formData = new FormData(this);

    fetch(BASE_URL + '/api/add_note.php', { method: 'POST', body: formData })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                showToast('Clinical note saved!', 'success');
                bootstrap.Modal.getInstance(document.getElementById('noteModal')).hide();
                setTimeout(() => location.reload(), 1000);
            } else {
                showToast(data.message, 'error');
            }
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
