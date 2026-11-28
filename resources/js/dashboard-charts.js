import {
    Chart,
    BarController,
    BarElement,
    DoughnutController,
    ArcElement,
    CategoryScale,
    LinearScale,
    Tooltip,
} from 'chart.js';

Chart.register(
    BarController,
    BarElement,
    DoughnutController,
    ArcElement,
    CategoryScale,
    LinearScale,
    Tooltip
);

let barChartInstance = null;
let donutChartInstance = null;

function getDefaultPayload() {
    return {
        barLabels: ['PPh 23', 'PPh 4(2)', 'PPh 22', 'PPh 15', 'PPh 26'],
        barValues: [0, 0, 0, 0, 0],
        donutLabels: ['Badan (PT/CV)', 'Orang Pribadi', 'WPLN (Asing)'],
        donutValues: [0, 0, 0],
    };
}

export function renderDashboardCharts(payload = null) {
    const data = payload || window.__DASHBOARD_CHART_DATA__ || getDefaultPayload();

    const barValues = Array.isArray(data.barValues) ? data.barValues.map((n) => Number(n || 0)) : [0, 0, 0, 0, 0];
    const maxVal = Math.max(...barValues, 0);
    // Hitung batas atas sumbu Y secara dinamis agar tidak kepotong kalau data lebih besar dari 26M
    const yMax = maxVal > 0 ? Math.ceil((maxVal * 1.2) / 1_000_000) * 1_000_000 : 26_000_000;
    const stepSize = yMax / 4;

    const barEl = document.getElementById('pphBarChart');
    if (barEl) {
        if (barChartInstance) {
            barChartInstance.data.labels = data.barLabels || ['PPh 23', 'PPh 4(2)', 'PPh 22', 'PPh 15', 'PPh 26'];
            barChartInstance.data.datasets[0].data = barValues;
            barChartInstance.options.scales.y.max = yMax;
            barChartInstance.options.scales.y.ticks.stepSize = stepSize;
            barChartInstance.update();
        } else {
            barChartInstance = new Chart(barEl.getContext('2d'), {
                type: 'bar',
                data: {
                    labels: data.barLabels || ['PPh 23', 'PPh 4(2)', 'PPh 22', 'PPh 15', 'PPh 26'],
                    datasets: [{
                        label: 'Potongan PPh',
                        data: barValues,
                        backgroundColor: '#2563eb',
                        hoverBackgroundColor: '#1d4ed8',
                        borderRadius: 6,
                        maxBarThickness: 64,
                    }],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: { mode: 'index', intersect: false },
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            enabled: true,
                            backgroundColor: '#E8F0FE',
                            titleColor: '#0f172a',
                            bodyColor: '#0f172a',
                            padding: 12,
                            cornerRadius: 8,
                            displayColors: false,
                            callbacks: {
                                title: (items) => items[0].label,
                                label: (item) => 'Potongan PPh: Rp' + Number(item.raw || 0).toLocaleString('id-ID'),
                            },
                        },
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            max: yMax,
                            ticks: {
                                stepSize,
                                callback: (v) => 'Rp' + (v / 1_000_000).toFixed(1) + 'M',
                                color: '#94a3b8',
                            },
                            grid: { color: '#f1f5f9' },
                        },
                        x: {
                            ticks: { color: '#64748b', font: { weight: '500' } },
                            grid: { display: false },
                        },
                    },
                },
            });
        }
    }

    const donutValues = Array.isArray(data.donutValues) ? data.donutValues.map((n) => Number(n || 0)) : [0, 0, 0];
    const hasDonutData = donutValues.some((v) => v > 0);

    const donutEl = document.getElementById('klienDonutChart');
    if (donutEl) {
        const activeLabels = hasDonutData
            ? (data.donutLabels || ['Badan (PT/CV)', 'Orang Pribadi', 'WPLN (Asing)'])
            : ['Belum Ada Data'];
        const activeValues = hasDonutData ? donutValues : [1];
        const activeColors = hasDonutData
            ? ['#2563eb', '#3b82f6', '#065f46']
            : ['#e2e8f0'];

        if (donutChartInstance) {
            donutChartInstance.data.labels = activeLabels;
            donutChartInstance.data.datasets[0].data = activeValues;
            donutChartInstance.data.datasets[0].backgroundColor = activeColors;
            donutChartInstance.update();
        } else {
            donutChartInstance = new Chart(donutEl.getContext('2d'), {
                type: 'doughnut',
                data: {
                    labels: activeLabels,
                    datasets: [{
                        data: activeValues,
                        backgroundColor: activeColors,
                        hoverBackgroundColor: hasDonutData ? ['#1d4ed8', '#2563eb', '#064e3b'] : ['#cbd5e1'],
                        borderWidth: 3,
                        borderColor: '#ffffff',
                    }],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '68%',
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            enabled: true,
                            backgroundColor: '#E8F0FE',
                            titleColor: '#0f172a',
                            bodyColor: '#0f172a',
                            padding: 12,
                            cornerRadius: 8,
                            displayColors: false,
                            callbacks: {
                                label: (item) => hasDonutData
                                    ? item.label + ': ' + item.raw + '%'
                                    : 'Belum ada data klien pada periode ini',
                            },
                        },
                    },
                },
            });
        }
    }
}

window.renderDashboardCharts = renderDashboardCharts;

function initDashboardCharts() {
    renderDashboardCharts();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initDashboardCharts);
} else {
    initDashboardCharts();
}