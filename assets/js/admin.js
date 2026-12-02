/**
 * AUTORIA CAR RENTAL - ADMIN DASHBOARD SCRIPTS
 * Chart.js Integration, Sidebar Controls, Real-time Dashboard Widgets
 */

document.addEventListener('DOMContentLoaded', function () {
    // 1. Sidebar Toggle Mobile
    const sidebarToggleBtn = document.getElementById('sidebarToggleBtn');
    const adminSidebar = document.querySelector('.admin-sidebar');
    const adminOverlay = document.querySelector('.admin-sidebar-overlay');

    if (sidebarToggleBtn && adminSidebar) {
        sidebarToggleBtn.addEventListener('click', function () {
            adminSidebar.classList.toggle('show');
            if (adminOverlay) adminOverlay.classList.toggle('show');
        });
    }

    if (adminOverlay) {
        adminOverlay.addEventListener('click', function () {
            adminSidebar.classList.remove('show');
            adminOverlay.classList.remove('show');
        });
    }

    // 2. Inisialisasi Grafik Chart.js jika container tersedia
    initDashboardCharts();
});

function initDashboardCharts() {
    // Cek apakah data chart tersedia dari backend
    if (typeof window.dashboardChartData === 'undefined') {
        return;
    }

    const chartData = window.dashboardChartData;

    // A. Grafik Pendapatan Bulanan (Area / Bar Chart)
    const revCtx = document.getElementById('chartRevenue');
    if (revCtx && chartData.revenueMonths && chartData.revenueValues) {
        new Chart(revCtx, {
            type: 'bar',
            data: {
                labels: chartData.revenueMonths,
                datasets: [{
                    label: 'Pendapatan (Rp)',
                    data: chartData.revenueValues,
                    backgroundColor: 'rgba(2, 132, 199, 0.85)',
                    borderColor: '#0284C7',
                    borderWidth: 1,
                    borderRadius: 6,
                    maxBarThickness: 38
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: function (context) {
                                return ' Pendapatan: Rp ' + context.parsed.y.toLocaleString('id-ID');
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function (value) {
                                if (value >= 1000000) {
                                    return 'Rp ' + (value / 1000000) + ' Jt';
                                }
                                return 'Rp ' + value.toLocaleString('id-ID');
                            }
                        },
                        grid: { color: '#F1F5F9' }
                    },
                    x: {
                        grid: { display: false }
                    }
                }
            }
        });
    }

    // B. Grafik Jumlah Pemesanan Bulanan (Line Chart)
    const bookingCtx = document.getElementById('chartBookings');
    if (bookingCtx && chartData.bookingMonths && chartData.bookingCounts) {
        new Chart(bookingCtx, {
            type: 'line',
            data: {
                labels: chartData.bookingMonths,
                datasets: [{
                    label: 'Jumlah Pemesanan',
                    data: chartData.bookingCounts,
                    borderColor: '#10B981',
                    backgroundColor: 'rgba(16, 185, 129, 0.12)',
                    fill: true,
                    tension: 0.35,
                    borderWidth: 3,
                    pointBackgroundColor: '#10B981',
                    pointRadius: 5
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
                        ticks: { stepSize: 1 },
                        grid: { color: '#F1F5F9' }
                    },
                    x: {
                        grid: { display: false }
                    }
                }
            }
        });
    }

    // C. Grafik Kendaraan Paling Sering Disewa (Doughnut / Polar)
    const carCtx = document.getElementById('chartTopCars');
    if (carCtx && chartData.carNames && chartData.carRentCounts) {
        new Chart(carCtx, {
            type: 'doughnut',
            data: {
                labels: chartData.carNames,
                datasets: [{
                    data: chartData.carRentCounts,
                    backgroundColor: [
                        '#0284C7', '#10B981', '#F59E0B', '#8B5CF6', '#EC4899', '#64748B'
                    ],
                    borderWidth: 2,
                    borderColor: '#FFFFFF'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: { boxWidth: 12, padding: 14 }
                    }
                },
                cutout: '68%'
            }
        });
    }

    // D. Grafik Status Transaksi Pemesanan (Pie)
    const statusCtx = document.getElementById('chartStatus');
    if (statusCtx && chartData.statusLabels && chartData.statusCounts) {
        new Chart(statusCtx, {
            type: 'pie',
            data: {
                labels: chartData.statusLabels,
                datasets: [{
                    data: chartData.statusCounts,
                    backgroundColor: [
                        '#F59E0B', '#0284C7', '#3B82F6', '#10B981', '#94A3B8', '#EF4444'
                    ],
                    borderWidth: 2,
                    borderColor: '#FFFFFF'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: { boxWidth: 12, padding: 14 }
                    }
                }
            }
        });
    }
}
