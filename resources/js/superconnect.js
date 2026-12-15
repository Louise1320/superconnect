import 'bootstrap/dist/css/bootstrap.min.css';
import 'bootstrap-icons/font/bootstrap-icons.css';
import * as bootstrap from 'bootstrap';
import Chart from 'chart.js/auto';

window.bootstrap = bootstrap;

const SIDEBAR_STORAGE_KEY = 'sc_sidebar_collapsed';
const chartInstances = new Map();

function initSidebar() {
    const shell = document.getElementById('sc-app-shell');
    if (!shell) {
        return;
    }

    const desktopToggle = document.getElementById('sc-sidebar-collapse-btn');
    const mobileToggle = document.getElementById('sc-mobile-sidebar-btn');
    const backdrop = document.getElementById('sc-sidebar-backdrop');

    if (
        window.innerWidth >= 992 &&
        window.localStorage.getItem(SIDEBAR_STORAGE_KEY) === '1'
    ) {
        shell.classList.add('sc-sidebar-collapsed');
    }

    desktopToggle?.addEventListener('click', () => {
        shell.classList.toggle('sc-sidebar-collapsed');
        const collapsed = shell.classList.contains('sc-sidebar-collapsed');
        window.localStorage.setItem(SIDEBAR_STORAGE_KEY, collapsed ? '1' : '0');
    });

    const closeMobileSidebar = () => {
        shell.classList.remove('sc-mobile-sidebar-open');
    };

    mobileToggle?.addEventListener('click', () => {
        shell.classList.toggle('sc-mobile-sidebar-open');
    });

    backdrop?.addEventListener('click', closeMobileSidebar);

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closeMobileSidebar();
        }
    });
}

function initToasts() {
    const toastElements = document.querySelectorAll('.sc-toast-auto');
    toastElements.forEach((toastEl) => {
        const toast = bootstrap.Toast.getOrCreateInstance(toastEl);
        toast.show();
    });

    document.querySelectorAll('[data-sc-toast-target]').forEach((trigger) => {
        trigger.addEventListener('click', () => {
            const targetId = trigger.getAttribute('data-sc-toast-target');
            if (!targetId) {
                return;
            }
            const target = document.getElementById(targetId);
            if (target) {
                bootstrap.Toast.getOrCreateInstance(target).show();
            }
        });
    });
}

function initConfirmDialogs() {
    document.querySelectorAll('[data-sc-confirm]').forEach((trigger) => {
        trigger.addEventListener('click', () => {
            const modalId = trigger.getAttribute('data-sc-confirm');
            if (!modalId) {
                return;
            }
            const modalEl = document.getElementById(modalId);
            if (!modalEl) {
                return;
            }

            const title = trigger.getAttribute('data-sc-confirm-title');
            const message = trigger.getAttribute('data-sc-confirm-message');
            const action = trigger.getAttribute('data-sc-confirm-action');
            const method = trigger.getAttribute('data-sc-confirm-method');

            if (title) {
                const titleEl = modalEl.querySelector('[data-sc-confirm-title-target]');
                if (titleEl) {
                    titleEl.textContent = title;
                }
            }

            if (message) {
                const messageEl = modalEl.querySelector('[data-sc-confirm-message-target]');
                if (messageEl) {
                    messageEl.textContent = message;
                }
            }

            const formEl = modalEl.querySelector('form');
            if (formEl && action) {
                formEl.setAttribute('action', action);
            }

            const methodInput = modalEl.querySelector('input[name="_method"]');
            if (methodInput && method) {
                methodInput.setAttribute('value', method);
            }

            bootstrap.Modal.getOrCreateInstance(modalEl).show();
        });
    });
}

function initTableSearch() {
    document.querySelectorAll('[data-sc-table-search]').forEach((input) => {
        const tableId = input.getAttribute('data-sc-table-search');
        if (!tableId) {
            return;
        }
        const table = document.getElementById(tableId);
        const tbody = table?.querySelector('tbody');
        if (!tbody) {
            return;
        }

        const emptyRow = tbody.querySelector('[data-sc-empty-filter-row]');
        const dataRows = Array.from(
            tbody.querySelectorAll('tr:not([data-sc-empty-filter-row])'),
        );

        input.addEventListener('input', () => {
            const query = input.value.trim().toLowerCase();
            let visibleCount = 0;

            dataRows.forEach((row) => {
                const matches =
                    query === '' ||
                    (row.textContent || '').toLowerCase().includes(query);
                row.classList.toggle('d-none', !matches);
                if (matches) {
                    visibleCount += 1;
                }
            });

            if (emptyRow) {
                emptyRow.classList.toggle('d-none', visibleCount > 0);
            }
        });
    });
}

function initPrintButtons() {
    document.querySelectorAll('[data-sc-print]').forEach((button) => {
        button.addEventListener('click', () => {
            window.print();
        });
    });
}

function initWebcamCapture() {
    const widget = document.querySelector('[data-sc-webcam-widget]');
    if (!widget) {
        return;
    }

    const startBtn = widget.querySelector('[data-sc-webcam-start]');
    const captureBtn = widget.querySelector('[data-sc-webcam-capture]');
    const stopBtn = widget.querySelector('[data-sc-webcam-stop]');
    const video = widget.querySelector('[data-sc-webcam-video]');
    const canvas = widget.querySelector('[data-sc-webcam-canvas]');
    const preview = widget.querySelector('[data-sc-webcam-preview]');
    const hiddenInput = widget.querySelector('[data-sc-webcam-input]');
    const fileInput = widget.querySelector('[data-sc-webcam-file]');
    const statusEl = widget.querySelector('[data-sc-webcam-status]');

    let activeStream = null;

    const setStatus = (msg) => {
        if (statusEl) {
            statusEl.textContent = msg;
        }
    };

    const stopStream = () => {
        if (activeStream) {
            activeStream.getTracks().forEach((track) => track.stop());
            activeStream = null;
        }
        if (video) {
            video.srcObject = null;
            video.classList.add('d-none');
        }
        captureBtn?.classList.add('d-none');
        stopBtn?.classList.add('d-none');
        startBtn?.classList.remove('d-none');
    };

    startBtn?.addEventListener('click', async () => {
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            setStatus('Browser webcam is unavailable. Please use the file upload fallback below.');
            return;
        }

        try {
            activeStream = await navigator.mediaDevices.getUserMedia({
                video: { facingMode: 'user', width: { ideal: 640 }, height: { ideal: 480 } },
                audio: false,
            });
            if (video) {
                video.srcObject = activeStream;
                video.classList.remove('d-none');
            }
            startBtn.classList.add('d-none');
            captureBtn?.classList.remove('d-none');
            stopBtn?.classList.remove('d-none');
            setStatus('Camera active. Position patient and click Capture Photo.');
        } catch {
            setStatus('Unable to access webcam. Use the file upload fallback below.');
        }
    });

    captureBtn?.addEventListener('click', () => {
        if (!video || !canvas || !hiddenInput) {
            return;
        }
        const width = video.videoWidth || 480;
        const height = video.videoHeight || 360;
        canvas.width = width;
        canvas.height = height;
        const ctx = canvas.getContext('2d');
        if (!ctx) {
            return;
        }
        ctx.drawImage(video, 0, 0, width, height);
        const dataUrl = canvas.toDataURL('image/jpeg', 0.9);
        hiddenInput.value = dataUrl;
        if (preview) {
            preview.src = dataUrl;
            preview.classList.remove('d-none');
        }
        stopStream();
        setStatus('Photo captured. Click Save Verification & Photo to store.');
    });

    stopBtn?.addEventListener('click', () => {
        stopStream();
        setStatus('Camera stopped.');
    });

    fileInput?.addEventListener('change', () => {
        const file = fileInput.files?.[0];
        if (!file || !preview) {
            return;
        }
        const reader = new FileReader();
        reader.onload = () => {
            if (typeof reader.result === 'string') {
                preview.src = reader.result;
                preview.classList.remove('d-none');
                if (hiddenInput) {
                    hiddenInput.value = '';
                }
                setStatus('Selected image file ready to upload.');
            }
        };
        reader.readAsDataURL(file);
    });
}

function initAdminCharts() {
    document.querySelectorAll('canvas[data-sc-chart]').forEach((canvas) => {
        const rawChartType = canvas.getAttribute('data-sc-chart') || 'bar';
        const isHorizontal = rawChartType === 'horizontalBar';
        const chartType = isHorizontal ? 'bar' : rawChartType;
        const labelsRaw = canvas.getAttribute('data-sc-labels') || '[]';
        const valuesRaw = canvas.getAttribute('data-sc-values') || '[]';
        const datasetLabel = canvas.getAttribute('data-sc-dataset-label') || 'Visits';
        const chartKey = canvas.getAttribute('data-sc-chart-key') || canvas.id;

        let labels = [];
        let values = [];
        try {
            labels = JSON.parse(labelsRaw);
            values = JSON.parse(valuesRaw);
        } catch {
            return;
        }

        const palette = [
            '#148f77',
            '#2a9d8f',
            '#4ead97',
            '#6ec0ab',
            '#92d2c0',
            '#b7e3d6',
            '#3b82f6',
            '#f59e0b',
            '#64748b',
            '#94a3b8',
        ];

        const dataset =
            chartType === 'line'
                ? {
                      label: datasetLabel,
                      data: values,
                      borderColor: '#148f77',
                      backgroundColor: 'rgba(20, 143, 119, 0.08)',
                      borderWidth: 2,
                      fill: true,
                      tension: 0.35,
                      pointRadius: 2.5,
                      pointHoverRadius: 4,
                  }
                : {
                      label: datasetLabel,
                      data: values,
                      backgroundColor:
                          chartType === 'doughnut'
                              ? ['#f59e0b', '#3b82f6', '#148f77']
                              : labels.map((_, idx) => palette[idx % palette.length]),
                      borderRadius: chartType === 'bar' ? 6 : 0,
                      borderWidth: 0,
                      maxBarThickness: 36,
                  };

        const instance = new Chart(canvas, {
            type: chartType,
            data: {
                labels,
                datasets: [dataset],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                indexAxis: isHorizontal ? 'y' : 'x',
                cutout: chartType === 'doughnut' ? '72%' : undefined,
                plugins: {
                    legend: {
                        display: chartType === 'doughnut',
                        position: 'bottom',
                        labels: {
                            boxWidth: 10,
                            usePointStyle: true,
                            pointStyle: 'circle',
                            padding: 16,
                            font: { size: 12 },
                        },
                    },
                },
                scales:
                    chartType === 'bar' || chartType === 'line'
                        ? isHorizontal
                            ? {
                                  x: {
                                      beginAtZero: true,
                                      grid: { color: '#f1f4f6' },
                                      border: { display: false },
                                      ticks: { precision: 0, color: '#6b7280', font: { size: 11 } },
                                  },
                                  y: {
                                      grid: { display: false },
                                      border: { display: false },
                                      ticks: { color: '#374151', font: { size: 11 } },
                                  },
                              }
                            : {
                                  x: {
                                      grid: { display: false },
                                      border: { display: false },
                                      ticks: { color: '#6b7280', font: { size: 11 }, maxRotation: 0 },
                                  },
                                  y: {
                                      beginAtZero: true,
                                      grid: { color: '#f1f4f6' },
                                      border: { display: false },
                                      ticks: { precision: 0, color: '#6b7280', font: { size: 11 } },
                                  },
                              }
                        : undefined,
            },
        });

        if (chartKey) {
            chartInstances.set(chartKey, instance);
        }
    });
}

function statusBadgeClass(status) {
    switch (status) {
        case 'in_progress':
            return 'sc-status-in-progress';
        case 'completed':
            return 'sc-status-completed';
        case 'eloped':
            return 'sc-status-eloped';
        default:
            return 'sc-status-waiting';
    }
}

function stationBadgeClass(variant) {
    switch (variant) {
        case 'indigo':
            return 'sc-station-indigo';
        case 'slate':
            return 'sc-station-slate';
        case 'neutral':
            return 'sc-station-neutral';
        default:
            return 'sc-station-teal';
    }
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = String(text ?? '');
    return div.innerHTML;
}

function initPolling() {
    const pollTargets = document.querySelectorAll('[data-sc-poll-url]');
    if (pollTargets.length === 0) {
        return;
    }

    pollTargets.forEach((container) => {
        const pollUrl = container.getAttribute('data-sc-poll-url');
        const pollType = container.getAttribute('data-sc-poll-type') || 'station';
        const intervalMs = Math.max(
            5000,
            Math.min(10000, Number(container.getAttribute('data-sc-poll-interval')) || 7000),
        );

        if (!pollUrl) {
            return;
        }

        const runPoll = async () => {
            try {
                const response = await fetch(pollUrl, {
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    credentials: 'same-origin',
                });

                if (!response.ok) {
                    return;
                }

                const payload = await response.json();
                if (!payload.authorized) {
                    return;
                }

                const timestampEl = container.querySelector('[data-sc-polled-at]');
                if (timestampEl && payload.polled_at) {
                    timestampEl.textContent = `Synced ${payload.polled_at}`;
                }

                if (pollType === 'admin') {
                    const kpis = payload.kpis || {};
                    Object.entries(kpis).forEach(([key, value]) => {
                        const target = container.querySelector(`[data-sc-kpi="${key}"] .sc-stat-value`);
                        if (target) {
                            target.textContent = String(value);
                        }
                    });

                    const stationChart = chartInstances.get('stations');
                    if (stationChart && Array.isArray(payload.station_values)) {
                        stationChart.data.datasets[0].data = payload.station_values;
                        stationChart.update('none');
                    }

                    const statusChart = chartInstances.get('statuses');
                    if (statusChart && Array.isArray(payload.status_values)) {
                        statusChart.data.datasets[0].data = payload.status_values;
                        statusChart.update('none');
                    }
                    return;
                }

                if (pollType === 'admin-wait') {
                    const kpis = payload.kpis || {};
                    Object.entries(kpis).forEach(([key, value]) => {
                        const target = container.querySelector(`[data-sc-wait-kpi="${key}"] .sc-stat-value`);
                        if (target) {
                            target.textContent = String(value);
                        }
                    });

                    const tbody = container.querySelector('[data-sc-wait-tbody]');
                    if (tbody && Array.isArray(payload.active_visits)) {
                        if (payload.active_visits.length === 0) {
                            tbody.innerHTML = `
                                <tr>
                                    <td colspan="8">
                                        <div class="sc-table-empty">
                                            <div class="sc-table-empty-icon"><i class="bi bi-check2-circle" aria-hidden="true"></i></div>
                                            <div class="fw-semibold text-dark mb-1">No active visits waiting</div>
                                            <div class="text-muted small">Updates automatically every 5 seconds.</div>
                                        </div>
                                    </td>
                                </tr>
                            `;
                        } else {
                            tbody.innerHTML = payload.active_visits
                                .map((row) => {
                                    const sClass = stationBadgeClass(row.station_variant);
                                    const bClass = statusBadgeClass(row.status);
                                    const waitColor = row.is_delayed ? 'text-danger' : 'text-dark';
                                    const stepsHtml =
                                        Array.isArray(row.completed_steps) && row.completed_steps.length > 0
                                            ? `<div class="d-flex flex-wrap gap-1">${row.completed_steps.map((step) => `<span class="badge bg-light text-dark border">${escapeHtml(step)}</span>`).join('')}</div>`
                                            : '<span class="text-muted">-</span>';

                                    return `
                                        <tr>
                                            <td class="fw-semibold text-dark">${escapeHtml(row.visit_no)}</td>
                                            <td class="text-muted">${escapeHtml(row.patient_no)}</td>
                                            <td>
                                                <span class="sc-station-badge ${sClass}">
                                                    <span>${escapeHtml(row.station_label)}</span>
                                                </span>
                                            </td>
                                            <td>
                                                <span class="sc-status-badge ${bClass} is-sm">
                                                    <span class="sc-status-dot" aria-hidden="true"></span>
                                                    <span>${escapeHtml(row.status_label)}</span>
                                                </span>
                                            </td>
                                            <td class="text-muted small">${escapeHtml(row.entered_at)}</td>
                                            <td><span class="fw-semibold ${waitColor}">${escapeHtml(row.station_wait_label)}</span></td>
                                            <td class="text-muted small">${escapeHtml(row.total_wait_label)}</td>
                                            <td class="small">${stepsHtml}</td>
                                        </tr>
                                    `;
                                })
                                .join('');
                        }
                    }
                    return;
                }

                if (pollType === 'queue-monitor') {
                    const activeEl = container.querySelector('[data-sc-monitor-active-count]');
                    if (activeEl && payload.active_count !== undefined) {
                        activeEl.textContent = String(payload.active_count);
                    }

                    if (payload.station_counts) {
                        Object.entries(payload.station_counts).forEach(([stationKey, count]) => {
                            const card = container.querySelector(`[data-sc-monitor-station="${stationKey}"] .sc-stat-value`);
                            if (card) {
                                card.textContent = String(count);
                            }
                        });
                    }

                    const tbody = container.querySelector('[data-sc-monitor-tbody]');
                    if (tbody && Array.isArray(payload.visits)) {
                        if (payload.visits.length === 0) {
                            tbody.innerHTML = `
                                <tr>
                                    <td colspan="7">
                                        <div class="sc-table-empty">
                                            <div class="sc-table-empty-icon"><i class="bi bi-inbox" aria-hidden="true"></i></div>
                                            <div class="fw-semibold text-dark mb-1">No active visits in queue</div>
                                            <div class="text-muted small">Open a new visit from Registration to begin tracking.</div>
                                        </div>
                                    </td>
                                </tr>
                            `;
                        } else {
                            tbody.innerHTML = payload.visits
                                .map((row) => {
                                    const sClass = stationBadgeClass(row.station_variant);
                                    const bClass = statusBadgeClass(row.status);
                                    return `
                                        <tr>
                                            <td class="fw-semibold text-dark">${escapeHtml(row.visit_no)}</td>
                                            <td>
                                                <div class="fw-medium text-dark">${escapeHtml(row.patient_name)}</div>
                                                <div class="text-muted small">${escapeHtml(row.patient_no)}</div>
                                            </td>
                                            <td>${escapeHtml(row.barangay)}</td>
                                            <td>
                                                <span class="sc-station-badge ${sClass}">
                                                    <i class="bi bi-geo-alt" aria-hidden="true"></i>
                                                    <span>${escapeHtml(row.station_label)}</span>
                                                </span>
                                            </td>
                                            <td>
                                                <span class="sc-status-badge ${bClass}">
                                                    <span class="sc-status-dot" aria-hidden="true"></span>
                                                    <span>${escapeHtml(row.status_label)}</span>
                                                </span>
                                            </td>
                                            <td class="fw-semibold text-dark">${escapeHtml(row.waiting_time)}</td>
                                            <td class="text-muted">${escapeHtml(row.started_at)}</td>
                                        </tr>
                                    `;
                                })
                                .join('');
                        }
                    }
                    return;
                }

                if (pollType === 'station') {
                    const counts = payload.counts || {};
                    Object.entries(counts).forEach(([key, value]) => {
                        const target = container.querySelector(`[data-sc-station-count="${key}"]`);
                        if (target) {
                            target.textContent = String(value);
                        }
                    });

                    const tbody = container.querySelector('[data-sc-poll-tbody]');
                    if (tbody && Array.isArray(payload.visits)) {
                        if (payload.visits.length === 0) {
                            tbody.innerHTML = `
                                <tr>
                                    <td colspan="6">
                                        <div class="sc-table-empty">
                                            <div class="sc-table-empty-icon"><i class="bi bi-inbox" aria-hidden="true"></i></div>
                                            <div class="fw-semibold text-dark mb-1">No patients currently at this station</div>
                                            <div class="text-muted small">Queue updates automatically every 7 seconds.</div>
                                        </div>
                                    </td>
                                </tr>
                            `;
                        } else {
                            tbody.innerHTML = payload.visits
                                .map((visit) => {
                                    const badgeCls = statusBadgeClass(visit.status);
                                    return `
                                        <tr>
                                            <td class="fw-semibold text-dark">${escapeHtml(visit.queue_number)}</td>
                                            <td>
                                                <div class="fw-medium text-dark">${escapeHtml(visit.patient_name)}</div>
                                                <div class="text-muted small">${escapeHtml(visit.patient_code)}</div>
                                            </td>
                                            <td>${escapeHtml(visit.visit_type)}</td>
                                            <td>
                                                <span class="sc-status-badge ${badgeCls}">
                                                    <span class="sc-status-dot" aria-hidden="true"></span>
                                                    <span>${escapeHtml(visit.status_label)}</span>
                                                </span>
                                            </td>
                                            <td class="text-muted">${escapeHtml(visit.registered_at)}</td>
                                            <td class="text-end">
                                                <a href="${escapeHtml(visit.show_url)}" class="btn btn-sm btn-primary">Open Record</a>
                                                <a href="${escapeHtml(visit.slip_url)}" class="btn btn-sm btn-outline-secondary">Slip</a>
                                            </td>
                                        </tr>
                                    `;
                                })
                                .join('');
                        }
                    }
                }
            } catch {
                // Silent retry on next polling cycle
            }
        };

        window.setInterval(runPoll, intervalMs);
    });
}

function initLabDuplicateWarning() {
    const container = document.querySelector('[data-sc-recent-labs]');
    if (!container) {
        return;
    }

    const select = container.querySelector('select[name="lab_service_id"]');
    const warningEl = container.querySelector('[data-sc-lab-duplicate-warning]');
    const warningTextEl = container.querySelector('[data-sc-lab-duplicate-text]');
    if (!select || !warningEl || !warningTextEl) {
        return;
    }

    let history = [];
    try {
        history = JSON.parse(container.getAttribute('data-sc-recent-labs') || '[]');
    } catch {
        return;
    }

    const checkMatch = () => {
        const selectedId = Number(select.value);
        if (!selectedId) {
            warningEl.classList.add('d-none');
            return;
        }

        const match = history.find((item) => Number(item.lab_service_id) === selectedId);
        if (match) {
            warningTextEl.textContent = `${match.service_code} (${match.service_name}) was already ${match.status} on ${match.date} (Visit ${match.visit_no}). Confirm before issuing a duplicate request.`;
            warningEl.classList.remove('d-none');
        } else {
            warningEl.classList.add('d-none');
        }
    };

    select.addEventListener('change', checkMatch);
    checkMatch();
}

function initWelcomeLoginModal() {
    document.querySelectorAll('.modal').forEach((modalEl) => {
        modalEl.addEventListener('shown.bs.modal', () => {
            const emailInput = modalEl.querySelector('input[type="email"], input[autofocus]');
            emailInput?.focus();
        });

        if (modalEl.getAttribute('data-sc-auto-open-modal') === 'true') {
            bootstrap.Modal.getOrCreateInstance(modalEl).show();
        }
    });
}

document.addEventListener('DOMContentLoaded', () => {
    initSidebar();
    initToasts();
    initConfirmDialogs();
    initTableSearch();
    initPrintButtons();
    initWebcamCapture();
    initLabDuplicateWarning();
    initWelcomeLoginModal();
    initAdminCharts();
    initPolling();
});
