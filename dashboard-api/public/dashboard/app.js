// Define theme colors for charts to match our CSS
const theme = {
    text: '#94a3b8',
    grid: '#334155',
    colors: [
        '#ef4444', // Acuity 1 (Resuscitation) - Red
        '#f97316', // Acuity 2 (Emergent) - Orange
        '#f59e0b', // Acuity 3 (Urgent) - Amber
        '#3b82f6', // Acuity 4 (Less Urgent) - Blue
        '#10b981'  // Acuity 5 (Non-Urgent) - Green
    ]
};

// Global Chart.js defaults for dark theme
Chart.defaults.color = theme.text;
Chart.defaults.font.family = "'Inter', sans-serif";
Chart.defaults.plugins.tooltip.backgroundColor = '#1e293b';
Chart.defaults.plugins.tooltip.titleColor = '#f8fafc';
Chart.defaults.plugins.tooltip.padding = 12;
Chart.defaults.plugins.tooltip.cornerRadius = 8;
Chart.defaults.plugins.tooltip.borderColor = '#334155';
Chart.defaults.plugins.tooltip.borderWidth = 1;

// Hold chart instances to destroy them before re-rendering
let waitTimesChartInst = null;
let acuityChartInst = null;

// Base API URL (assumes Laravel is running locally)
const API_BASE = 'http://localhost:8000/api/kpi';

// Table State
let currentPage = 1;
let currentSort = 'arrival_time';
let currentDir = 'desc';
let currentSearch = '';
let currentSearchCol = 'all';

document.addEventListener('DOMContentLoaded', () => {
    fetchDashboardData();
    fetchTableData();
});

function switchTab(tab) {
    if (tab === 'dashboard') {
        document.getElementById('view-dashboard').style.display = 'grid';
        document.getElementById('view-detail').style.display = 'none';
        document.getElementById('nav-dashboard').classList.add('active');
        document.getElementById('nav-detail').classList.remove('active');
    } else {
        document.getElementById('view-dashboard').style.display = 'none';
        document.getElementById('view-detail').style.display = 'block';
        document.getElementById('nav-dashboard').classList.remove('active');
        document.getElementById('nav-detail').classList.add('active');
        fetchTableData();
    }
}

async function fetchDashboardData() {
    const overlay = document.getElementById('loading-overlay');
    overlay.classList.add('active');

    try {
        // Fetch all data concurrently
        const [kpiRes, waitsRes, acuityRes] = await Promise.all([
            fetch(`${API_BASE}/overview`),
            fetch(`${API_BASE}/waits`),
            fetch(`${API_BASE}/acuity`)
        ]);

        if (!kpiRes.ok || !waitsRes.ok || !acuityRes.ok) {
            throw new Error('API fetch failed');
        }

        const kpis = await kpiRes.json();
        const waits = await waitsRes.json();
        const acuity = await acuityRes.json();

        // 1. Update KPI DOM Elements
        // Format volume with commas
        document.getElementById('kpi-volume').textContent = new Intl.NumberFormat().format(kpis.total_volume);

        // Use regex replace to keep the unit inner span intact while replacing the number
        const waitEl = document.getElementById('kpi-wait');
        waitEl.innerHTML = `${kpis.average_wait_minutes} <span class="kpi-unit">mins</span>`;

        const admitEl = document.getElementById('kpi-admit');
        admitEl.innerHTML = `${kpis.admission_rate_percent} <span class="kpi-unit">%</span>`;

        // 2. Render Charts
        renderWaitTimesChart(waits);
        renderAcuityChart(acuity);

    } catch (error) {
        console.error('Error loading dashboard data:', error);
        alert('Failed to load clinical data. Ensure the Laravel API is running on port 8000.');
    } finally {
        overlay.classList.remove('active');
    }
}

function renderWaitTimesChart(data) {
    const ctx = document.getElementById('waitTimesChart').getContext('2d');

    if (waitTimesChartInst) {
        waitTimesChartInst.destroy();
    }

    const labels = data.map(d => `ESI Level ${d.triage_level}`);
    const values = data.map(d => d.avg_wait);

    waitTimesChartInst = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [{
                label: 'Avg Wait (Minutes)',
                data: values,
                backgroundColor: theme.colors,
                borderRadius: 6,
                borderSkipped: false
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    grid: { color: theme.grid },
                    title: { display: true, text: 'Minutes' }
                },
                x: {
                    grid: { display: false }
                }
            }
        }
    });
}

function renderAcuityChart(data) {
    const ctx = document.getElementById('acuityChart').getContext('2d');

    if (acuityChartInst) {
        acuityChartInst.destroy();
    }

    const labels = data.map(d => `Level ${d.triage_level}`);
    const values = data.map(d => d.count);

    acuityChartInst = new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: labels,
            datasets: [{
                data: values,
                backgroundColor: theme.colors,
                borderWidth: 0,
                hoverOffset: 4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '75%',
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: { padding: 20, usePointStyle: true }
                }
            }
        }
    });
}

async function fetchTableData() {
    try {
        const query = new URLSearchParams({
            page: currentPage,
            sort_by: currentSort,
            sort_dir: currentDir,
            search: currentSearch,
            search_col: currentSearchCol
        });

        const response = await fetch(`${API_BASE}/encounters?${query.toString()}`);
        if (!response.ok) throw new Error("Failed to fetch encounters");

        const data = await response.json();
        renderTable(data);
    } catch (e) {
        console.error("Table fetch error:", e);
    }
}

function renderTable(data) {
    const tbody = document.getElementById('table-body');
    tbody.innerHTML = '';

    if (!data.data || data.data.length === 0) {
        tbody.innerHTML = '<tr><td colspan="8" style="text-align: center; padding: 2rem; color: var(--text-muted);">No matching records found.</td></tr>';
        return;
    }

    data.data.forEach(row => {
        const tr = document.createElement('tr');
        tr.style.borderBottom = '1px solid rgba(255,255,255,0.05)';
        tr.innerHTML = `
            <td style="padding: 1rem;">${row.encounter_id}</td>
            <td style="padding: 1rem;">${row.patient_age}</td>
            <td style="padding: 1rem;">${row.triage_level}</td>
            <td style="padding: 1rem; color: var(--text-muted);">${row.arrival_time || '-'}</td>
            <td style="padding: 1rem; color: var(--text-muted);">${row.triage_time || '-'}</td>
            <td style="padding: 1rem; color: var(--text-muted);">${row.roomed_time || '-'}</td>
            <td style="padding: 1rem; color: var(--text-muted);">${row.disposition_time || '-'}</td>
            <td style="padding: 1rem;"><span style="padding: 0.25rem 0.5rem; background: var(--bg-dark); border-radius: 4px; font-size: 0.85rem;">${row.disposition}</span></td>
        `;
        tbody.appendChild(tr);
    });

    // Render Pagination
    const pag = document.getElementById('pagination-controls');
    pag.innerHTML = `
        <span style="font-size: 0.9rem; color: var(--text-muted); margin-right: 1rem;">
            Showing ${data.from || 0} to ${data.to || 0} of ${data.total}
        </span>
        <button class="btn btn-primary" onclick="changePage(${currentPage - 1})" ${!data.prev_page_url ? 'disabled' : ''} style="padding: 0.35rem 0.75rem; font-size: 0.85rem;">Prev</button>
        <button class="btn btn-primary" onclick="changePage(${currentPage + 1})" ${!data.next_page_url ? 'disabled' : ''} style="padding: 0.35rem 0.75rem; font-size: 0.85rem;">Next</button>
    `;
}

function executeSearch() {
    currentSearch = document.getElementById('explicit-search-input').value;
    currentPage = 1;
    fetchTableData();
}

function clearSearch() {
    document.getElementById('explicit-search-input').value = '';
    currentSearch = '';
    currentPage = 1;
    fetchTableData();
}

function setSearchCol(col, btnElement) {
    currentSearchCol = col;
    // Update active button styling
    document.querySelectorAll('.filter-btn').forEach(btn => btn.classList.remove('active-filter'));
    btnElement.classList.add('active-filter');
}

function executeSort(direction) {
    currentSort = document.getElementById('explicit-sort-col').value;
    currentDir = direction;
    currentPage = 1;
    fetchTableData();
}

function changePage(page) {
    currentPage = page;
    fetchTableData();
}

function generateMockCsv() {
    window.location.href = `${API_BASE}/generate`;
}

async function clearDatabase() {
    if (!confirm("Are you sure you want to completely wipe the dashboard database?")) return;

    const overlay = document.getElementById('loading-overlay');
    overlay.classList.add('active');

    try {
        const response = await fetch(`${API_BASE}/clear`, { method: 'POST' });
        if (!response.ok) throw new Error("Failed to clear database");

        await fetchDashboardData();
    } catch (error) {
        console.error('Error clearing database:', error);
        alert('Failed to clear database.');
    } finally {
        overlay.classList.remove('active');
    }
}

async function handleCsvUpload(event) {
    const file = event.target.files[0];
    if (!file) return;

    const overlay = document.getElementById('loading-overlay');
    overlay.classList.add('active');

    const formData = new FormData();
    formData.append('csv_file', file);

    try {
        const response = await fetch(`${API_BASE}/upload`, {
            method: 'POST',
            body: formData
        });

        // Parse robust JSON error response from Laravel if present
        if (!response.ok) {
            const errData = await response.json().catch(() => ({}));
            throw new Error(errData.error || "Upload failed. Please check file format.");
        }

        const successData = await response.json().catch(() => ({}));

        event.target.value = ''; // Reset input
        alert(successData.message || 'CSV imported successfully!');

        // Refresh whatever view is currently active
        await fetchDashboardData();
        if (document.getElementById('view-detail').style.display !== 'none') {
            await fetchTableData();
        }
    } catch (error) {
        console.error('Error uploading CSV:', error);
        window.alert(`Validation Error: ${error.message}`);
    } finally {
        overlay.classList.remove('active');
    }
}
