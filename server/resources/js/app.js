import { Chart, registerables } from 'chart.js';
Chart.register(...registerables);
window.Chart = Chart;
Chart.defaults.color = '#52647a';
Chart.defaults.font.family = '"Instrument Sans", "Segoe UI", sans-serif';
Chart.defaults.font.size = 12;
Chart.defaults.plugins.legend.labels.usePointStyle = true;
Chart.defaults.plugins.legend.labels.boxWidth = 8;
Chart.defaults.plugins.legend.labels.padding = 16;
Chart.defaults.plugins.tooltip.backgroundColor = '#0c1e36';
Chart.defaults.plugins.tooltip.padding = 12;

import Alpine from 'alpinejs';

window.Alpine = Alpine;
Alpine.start();

document.addEventListener('DOMContentLoaded', () => {
    const toggles = [
        [document.querySelector('.workspace-menu-toggle'), document.querySelector('.workspace-mobile-menu')],
        [document.querySelector('.public-menu-toggle'), document.querySelector('.public-nav')],
    ];

    for (const [toggle, menu] of toggles) {
        if (!toggle || !menu) {
            continue;
        }

        toggle.addEventListener('click', () => {
            const isOpen = menu.classList.toggle('is-open');
            toggle.setAttribute('aria-expanded', String(isOpen));
        });
    }

    const salesCanvas = document.getElementById('business-sales-chart');
    if (salesCanvas && window.businessSalesChartData) {
        new Chart(salesCanvas, {
            type: 'bar',
            data: {
                labels: window.businessSalesChartData.map((row) => row.label),
                datasets: [
                    { label: 'Sales', data: window.businessSalesChartData.map((row) => row.sales), backgroundColor: '#2563eb', borderRadius: 5, maxBarThickness: 32 },
                    { label: 'Purchases', data: window.businessSalesChartData.map((row) => row.purchases), backgroundColor: '#9aafc4', borderRadius: 5, maxBarThickness: 32 },
                ],
            },
            options: { responsive: true, maintainAspectRatio: false, scales: { x: { grid: { display: false } }, y: { beginAtZero: true, grid: { color: "#e1e7ef" }, border: { dash: [4, 4], display: false } } } },
        });
    }

    const inventoryCanvas = document.getElementById('business-inventory-chart');
    if (inventoryCanvas && window.businessInventoryChartData) {
        new Chart(inventoryCanvas, {
            type: 'doughnut',
            data: {
                labels: window.businessInventoryChartData.map((row) => row.label),
                datasets: [{ label: 'Units on hand', data: window.businessInventoryChartData.map((row) => row.value), backgroundColor: ['#2563eb', '#0c1e36', '#0891b2', '#94a3b8', '#dc2626', '#6366f1', '#0e7490', '#cbd5e1'] }],
            },
            options: { responsive: true, maintainAspectRatio: false, cutout: '68%', plugins: { legend: { position: 'bottom' } } },
        });
    }

    const expensesCanvas = document.getElementById('business-expenses-chart');
    if (expensesCanvas && window.businessExpensesChartData) {
        new Chart(expensesCanvas, {
            type: 'doughnut',
            data: {
                labels: window.businessExpensesChartData.map((row) => row.label),
                datasets: [{ label: 'Expenses in base currency', data: window.businessExpensesChartData.map((row) => row.value), backgroundColor: ['#b91c2e', '#1d4ed8', '#0e7490', '#94a3b8', '#0c1e36', '#6366f1', '#0f766e', '#e11d48'] }],
            },
            options: { responsive: true, maintainAspectRatio: false, cutout: '68%', plugins: { legend: { position: 'bottom' } } },
        });
    }
});
