document.addEventListener('DOMContentLoaded', function() {
    // Declared charts references
    let revenueChart = null;
    let bookingsChart = null;
    let destinationsChart = null;
    let packagesChart = null;
    let growthChart = null;
    let distributionChart = null;

    // Load initial aggregates
    loadAnalytics();

    function loadAnalytics() {
        // Fetch path resolution helper
        const controllerPath = getControllerPath();

        fetch(controllerPath + '?action=get_analytics_data', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' }
        })
        .then(res => res.json())
        .then(data => {
            if (data && data.success) {
                // 1. Populate KPI Widget Cards
                document.getElementById('kpi-revenue').textContent = '$' + parseFloat(data.kpis.total_revenue).toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2});
                document.getElementById('kpi-bookings').textContent = parseInt(data.kpis.total_bookings).toLocaleString();
                document.getElementById('kpi-customers').textContent = parseInt(data.kpis.active_customers).toLocaleString();
                document.getElementById('kpi-conversion').textContent = parseFloat(data.kpis.conversion_rate).toFixed(1) + '%';

                // ==========================================
                // 2. CHART 1: Monthly Revenue (Bar Chart)
                // ==========================================
                const revData = data.charts.revenue;
                const revLabels = revData.map(r => r.month_label);
                const revAmounts = revData.map(r => parseFloat(r.revenue));

                const ctxRev = document.getElementById('chart-revenue').getContext('2d');
                if (revenueChart) revenueChart.destroy();
                revenueChart = new Chart(ctxRev, {
                    type: 'bar',
                    data: {
                        labels: revLabels.length > 0 ? revLabels : ['No Data'],
                        datasets: [{
                            label: 'Monthly Net Sales ($)',
                            data: revAmounts.length > 0 ? revAmounts : [0],
                            backgroundColor: '#008B8B',
                            borderRadius: 6,
                            borderWidth: 0
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { display: false }
                        },
                        scales: {
                            y: { beginAtZero: true }
                        }
                    }
                });

                // ==========================================
                // 3. CHART 2: Monthly Bookings (Line Chart)
                // ==========================================
                const bookData = data.charts.bookings;
                const bookLabels = bookData.map(b => b.month_label);
                const bookCounts = bookData.map(b => parseInt(b.bookings_count));

                const ctxBook = document.getElementById('chart-bookings').getContext('2d');
                if (bookingsChart) bookingsChart.destroy();
                bookingsChart = new Chart(ctxBook, {
                    type: 'line',
                    data: {
                        labels: bookLabels.length > 0 ? bookLabels : ['No Data'],
                        datasets: [{
                            label: 'Volume of Bookings',
                            data: bookCounts.length > 0 ? bookCounts : [0],
                            borderColor: '#40E0D0',
                            backgroundColor: 'rgba(64, 224, 208, 0.05)',
                            borderWidth: 3,
                            fill: true,
                            tension: 0.35
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { display: false }
                        },
                        scales: {
                            y: { beginAtZero: true }
                        }
                    }
                });

                // ==========================================
                // 4. CHART 3: Popular Destinations (Doughnut)
                // ==========================================
                const destData = data.charts.destinations;
                const destLabels = destData.map(d => d.destination_name);
                const destTravelers = destData.map(d => parseInt(d.travelers_count));

                const ctxDest = document.getElementById('chart-destinations').getContext('2d');
                if (destinationsChart) destinationsChart.destroy();
                destinationsChart = new Chart(ctxDest, {
                    type: 'doughnut',
                    data: {
                        labels: destLabels.length > 0 ? destLabels : ['No Data'],
                        datasets: [{
                            data: destTravelers.length > 0 ? destTravelers : [0],
                            backgroundColor: ['#008B8B', '#40E0D0', '#222831', '#ffc107', '#17a2b8'],
                            borderWidth: 2,
                            borderColor: '#ffffff'
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { position: 'bottom', labels: { boxWidth: 12 } }
                        }
                    }
                });

                // ==========================================
                // 5. CHART 4: Package Performance (Horiz Bar)
                // ==========================================
                const pkgData = data.charts.packages;
                const pkgLabels = pkgData.map(p => p.package_title.length > 15 ? p.package_title.substring(0, 15) + '...' : p.package_title);
                const pkgRevenues = pkgData.map(p => parseFloat(p.total_revenue));

                const ctxPkg = document.getElementById('chart-packages').getContext('2d');
                if (packagesChart) packagesChart.destroy();
                packagesChart = new Chart(ctxPkg, {
                    type: 'bar',
                    data: {
                        labels: pkgLabels.length > 0 ? pkgLabels : ['No Data'],
                        datasets: [{
                            label: 'Revenue ($)',
                            data: pkgRevenues.length > 0 ? pkgRevenues : [0],
                            backgroundColor: '#222831',
                            borderRadius: 4
                        }]
                    },
                    options: {
                        indexAxis: 'y',
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { display: false }
                        },
                        scales: {
                            x: { beginAtZero: true }
                        }
                    }
                });

                // ==========================================
                // 6. CHART 5: Customer Growth (Line)
                // ==========================================
                const growthData = data.charts.growth;
                const growthLabels = growthData.map(g => g.month_label);
                const growthRegs = growthData.map(g => parseInt(g.registrations));

                const ctxGrowth = document.getElementById('chart-growth').getContext('2d');
                if (growthChart) growthChart.destroy();
                growthChart = new Chart(ctxGrowth, {
                    type: 'line',
                    data: {
                        labels: growthLabels.length > 0 ? growthLabels : ['No Data'],
                        datasets: [{
                            label: 'New Travelers',
                            data: growthRegs.length > 0 ? growthRegs : [0],
                            borderColor: '#198754',
                            backgroundColor: 'rgba(25, 135, 84, 0.05)',
                            borderWidth: 2,
                            fill: true,
                            tension: 0.2
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { display: false }
                        },
                        scales: {
                            y: { beginAtZero: true }
                        }
                    }
                });

                // ==========================================
                // 7. CHART 6: Booking Status Distribution (Pie)
                // ==========================================
                const distData = data.charts.distribution;
                const distLabels = distData.map(d => d.status.toUpperCase());
                const distCounts = distData.map(d => parseInt(d.count));

                const ctxDist = document.getElementById('chart-distribution').getContext('2d');
                if (distributionChart) distributionChart.destroy();
                distributionChart = new Chart(ctxDist, {
                    type: 'pie',
                    data: {
                        labels: distLabels.length > 0 ? distLabels : ['No Data'],
                        datasets: [{
                            data: distCounts.length > 0 ? distCounts : [0],
                            backgroundColor: ['#ffc107', '#198754', '#dc3545', '#17a2b8'],
                            borderWidth: 2,
                            borderColor: '#ffffff'
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { position: 'bottom', labels: { boxWidth: 12 } }
                        }
                    }
                });
            }
        })
        .catch(err => console.error("Error loading analytics:", err));
    }

    // Helper paths resolution
    function getControllerPath() {
        const path = window.location.pathname;
        if (path.includes('/views/')) {
            if (path.includes('/views/admin/')) {
                return '../../controllers/AnalyticsController.php';
            }
            return '../controllers/AnalyticsController.php';
        }
        return 'controllers/AnalyticsController.php';
    }
});
