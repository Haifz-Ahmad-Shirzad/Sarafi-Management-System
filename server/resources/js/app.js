import { Chart, registerables } from 'chart.js';
Chart.register(...registerables);
window.Chart = Chart;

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
                    { label: 'Sales', data: window.businessSalesChartData.map((row) => row.sales), backgroundColor: '#2563eb' },
                    { label: 'Purchases', data: window.businessSalesChartData.map((row) => row.purchases), backgroundColor: '#f59e0b' },
                ],
            },
            options: { responsive: true, maintainAspectRatio: false, scales: { y: { beginAtZero: true } } },
        });
    }

    const inventoryCanvas = document.getElementById('business-inventory-chart');
    if (inventoryCanvas && window.businessInventoryChartData) {
        new Chart(inventoryCanvas, {
            type: 'doughnut',
            data: {
                labels: window.businessInventoryChartData.map((row) => row.label),
                datasets: [{ label: 'Units on hand', data: window.businessInventoryChartData.map((row) => row.value), backgroundColor: ['#0f766e', '#2563eb', '#f59e0b', '#9333ea', '#dc2626', '#0891b2', '#65a30d', '#ea580c'] }],
            },
            options: { responsive: true, maintainAspectRatio: false },
        });
    }

    const expensesCanvas = document.getElementById('business-expenses-chart');
    if (expensesCanvas && window.businessExpensesChartData) {
        new Chart(expensesCanvas, {
            type: 'doughnut',
            data: {
                labels: window.businessExpensesChartData.map((row) => row.label),
                datasets: [{ label: 'Expenses in base currency', data: window.businessExpensesChartData.map((row) => row.value), backgroundColor: ['#dc2626', '#f97316', '#eab308', '#16a34a', '#0891b2', '#2563eb', '#9333ea', '#db2777'] }],
            },
            options: { responsive: true, maintainAspectRatio: false },
        });
    }
});
