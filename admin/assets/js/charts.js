// Charts and Graphs for Dashboard

class DashboardCharts {
    constructor() {
        this.charts = new Map();
        this.chartColors = {
            medical: '#e74c3c',
            software: '#3498db',
            physics: '#2ecc71',
            primary: '#007bff',
            success: '#28a745',
            warning: '#ffc107',
            danger: '#dc3545',
            info: '#17a2b8',
            secondary: '#6c757d'
        };
    }
    
    init() {
        this.initializeAllCharts();
        this.setupChartUpdates();
    }
    
    initializeAllCharts() {
        // Find all chart canvases and initialize them
        document.querySelectorAll('[data-chart]').forEach(canvas => {
            const chartType = canvas.dataset.chart;
            const chartId = canvas.id;
            
            switch(chartType) {
                case 'utilization':
                    this.initUtilizationChart(chartId);
                    break;
                case 'status':
                    this.initStatusChart(chartId);
                    break;
                case 'bookings':
                    this.initBookingsChart(chartId);
                    break;
                case 'maintenance':
                    this.initMaintenanceChart(chartId);
                    break;
                case 'inventory':
                    this.initInventoryChart(chartId);
                    break;
                case 'trend':
                    this.initTrendChart(chartId);
                    break;
            }
        });
    }
    
    initUtilizationChart(canvasId) {
        const ctx = document.getElementById(canvasId).getContext('2d');
        const labType = document.body.dataset.labType || 'all';
        
        // Fetch data from API
        fetch(`/api/charts/utilization.php?lab_type=${labType}`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    this.createUtilizationChart(ctx, data.data);
                }
            })
            .catch(error => {
                console.error('Error loading utilization data:', error);
                this.createUtilizationChart(ctx, this.getMockUtilizationData());
            });
    }
    
    createUtilizationChart(ctx, data) {
        const chart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: data.labels,
                datasets: [{
                    label: 'Utilization %',
                    data: data.values,
                    borderColor: this.chartColors.primary,
                    backgroundColor: 'rgba(0, 123, 255, 0.1)',
                    borderWidth: 2,
                    fill: true,
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: true,
                        position: 'top'
                    },
                    tooltip: {
                        mode: 'index',
                        intersect: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        max: 100,
                        ticks: {
                            callback: function(value) {
                                return value + '%';
                            }
                        }
                    }
                },
                interaction: {
                    intersect: false,
                    mode: 'nearest'
                }
            }
        });
        
        this.charts.set('utilization', chart);
    }
    
    initStatusChart(canvasId) {
        const ctx = document.getElementById(canvasId).getContext('2d');
        const labType = document.body.dataset.labType || 'all';
        
        fetch(`/api/charts/status.php?lab_type=${labType}`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    this.createStatusChart(ctx, data.data);
                }
            })
            .catch(error => {
                console.error('Error loading status data:', error);
                this.createStatusChart(ctx, this.getMockStatusData());
            });
    }
    
    createStatusChart(ctx, data) {
        const chart = new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: data.labels,
                datasets: [{
                    data: data.values,
                    backgroundColor: [
                        this.chartColors.success,
                        this.chartColors.warning,
                        this.chartColors.danger,
                        this.chartColors.secondary
                    ],
                    borderWidth: 1,
                    borderColor: '#fff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            padding: 20,
                            usePointStyle: true
                        }
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                const label = context.label || '';
                                const value = context.raw || 0;
                                const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                const percentage = Math.round((value / total) * 100);
                                return `${label}: ${value} (${percentage}%)`;
                            }
                        }
                    }
                },
                cutout: '70%'
            }
        });
        
        this.charts.set('status', chart);
    }
    
    initBookingsChart(canvasId) {
        const ctx = document.getElementById(canvasId).getContext('2d');
        
        fetch('/api/charts/bookings.php')
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    this.createBookingsChart(ctx, data.data);
                }
            })
            .catch(error => {
                console.error('Error loading bookings data:', error);
                this.createBookingsChart(ctx, this.getMockBookingsData());
            });
    }
    
    createBookingsChart(ctx, data) {
        const chart = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: data.labels,
                datasets: [
                    {
                        label: 'Medical Lab',
                        data: data.medical || [],
                        backgroundColor: this.chartColors.medical,
                        borderColor: this.chartColors.medical,
                        borderWidth: 1
                    },
                    {
                        label: 'Software Lab',
                        data: data.software || [],
                        backgroundColor: this.chartColors.software,
                        borderColor: this.chartColors.software,
                        borderWidth: 1
                    },
                    {
                        label: 'Physics Lab',
                        data: data.physics || [],
                        backgroundColor: this.chartColors.physics,
                        borderColor: this.chartColors.physics,
                        borderWidth: 1
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top'
                    }
                },
                scales: {
                    x: {
                        grid: {
                            display: false
                        }
                    },
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1
                        }
                    }
                }
            }
        });
        
        this.charts.set('bookings', chart);
    }
    
    initMaintenanceChart(canvasId) {
        const ctx = document.getElementById(canvasId).getContext('2d');
        
        fetch('/api/charts/maintenance.php')
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    this.createMaintenanceChart(ctx, data.data);
                }
            })
            .catch(error => {
                console.error('Error loading maintenance data:', error);
                this.createMaintenanceChart(ctx, this.getMockMaintenanceData());
            });
    }
    
    createMaintenanceChart(ctx, data) {
        const chart = new Chart(ctx, {
            type: 'polarArea',
            data: {
                labels: data.labels,
                datasets: [{
                    data: data.values,
                    backgroundColor: [
                        'rgba(231, 76, 60, 0.8)',
                        'rgba(52, 152, 219, 0.8)',
                        'rgba(46, 204, 113, 0.8)',
                        'rgba(241, 196, 15, 0.8)',
                        'rgba(155, 89, 182, 0.8)'
                    ],
                    borderWidth: 1,
                    borderColor: '#fff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'right'
                    }
                },
                scales: {
                    r: {
                        ticks: {
                            display: false
                        }
                    }
                }
            }
        });
        
        this.charts.set('maintenance', chart);
    }
    
    initInventoryChart(canvasId) {
        const ctx = document.getElementById(canvasId).getContext('2d');
        const labType = document.body.dataset.labType || 'medical';
        
        fetch(`/api/charts/inventory.php?lab_type=${labType}`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    this.createInventoryChart(ctx, data.data);
                }
            })
            .catch(error => {
                console.error('Error loading inventory data:', error);
                this.createInventoryChart(ctx, this.getMockInventoryData());
            });
    }
    
    createInventoryChart(ctx, data) {
        const chart = new Chart(ctx, {
            type: 'horizontalBar',
            data: {
                labels: data.labels,
                datasets: [{
                    label: 'Current Stock',
                    data: data.stock,
                    backgroundColor: this.chartColors.info,
                    borderColor: this.chartColors.info,
                    borderWidth: 1
                }, {
                    label: 'Minimum Required',
                    data: data.minimum,
                    backgroundColor: this.chartColors.warning,
                    borderColor: this.chartColors.warning,
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                indexAxis: 'y',
                plugins: {
                    legend: {
                        position: 'top'
                    }
                },
                scales: {
                    x: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1
                        }
                    }
                }
            }
        });
        
        this.charts.set('inventory', chart);
    }
    
    initTrendChart(canvasId) {
        const ctx = document.getElementById(canvasId).getContext('2d');
        
        fetch('/api/charts/trend.php')
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    this.createTrendChart(ctx, data.data);
                }
            })
            .catch(error => {
                console.error('Error loading trend data:', error);
                this.createTrendChart(ctx, this.getMockTrendData());
            });
    }
    
    createTrendChart(ctx, data) {
        const chart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: data.labels,
                datasets: [
                    {
                        label: 'Equipment Usage',
                        data: data.usage,
                        borderColor: this.chartColors.primary,
                        backgroundColor: 'transparent',
                        borderWidth: 2,
                        tension: 0.4
                    },
                    {
                        label: 'Maintenance Cost',
                        data: data.cost,
                        borderColor: this.chartColors.danger,
                        backgroundColor: 'transparent',
                        borderWidth: 2,
                        tension: 0.4,
                        yAxisID: 'y1'
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top'
                    }
                },
                scales: {
                    y: {
                        type: 'linear',
                        display: true,
                        position: 'left',
                        title: {
                            display: true,
                            text: 'Usage Hours'
                        }
                    },
                    y1: {
                        type: 'linear',
                        display: true,
                        position: 'right',
                        title: {
                            display: true,
                            text: 'Cost ($)'
                        },
                        grid: {
                            drawOnChartArea: false
                        }
                    }
                }
            }
        });
        
        this.charts.set('trend', chart);
    }
    
    setupChartUpdates() {
        // Auto-refresh charts every 5 minutes
        setInterval(() => {
            this.refreshAllCharts();
        }, 5 * 60 * 1000);
        
        // Refresh on filter changes
        document.querySelectorAll('.chart-filter').forEach(filter => {
            filter.addEventListener('change', (e) => {
                this.updateChartData(e.target.value);
            });
        });
    }
    
    refreshAllCharts() {
        this.charts.forEach((chart, key) => {
            this.refreshChart(key);
        });
    }
    
    refreshChart(chartName) {
        const chart = this.charts.get(chartName);
        if (!chart) return;
        
        // Fetch new data and update chart
        fetch(`/api/charts/${chartName}.php`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    chart.data.datasets.forEach((dataset, i) => {
                        dataset.data = data.data.values || data.data[i] || [];
                    });
                    chart.update();
                }
            })
            .catch(error => {
                console.error(`Error refreshing ${chartName} chart:`, error);
            });
    }
    
    updateChartData(timeRange) {
        // Update all charts with new time range
        this.charts.forEach((chart, key) => {
            fetch(`/api/charts/${key}.php?range=${timeRange}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        chart.data.labels = data.data.labels;
                        chart.data.datasets[0].data = data.data.values;
                        chart.update();
                    }
                })
                .catch(error => {
                    console.error(`Error updating ${key} chart:`, error);
                });
        });
    }
    
    // Mock data for development
    getMockUtilizationData() {
        return {
            labels: ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
            values: [65, 78, 72, 85, 90, 45, 30]
        };
    }
    
    getMockStatusData() {
        return {
            labels: ['Operational', 'Under Maintenance', 'Out of Service', 'Retired'],
            values: [42, 3, 2, 1]
        };
    }
    
    getMockBookingsData() {
        return {
            labels: ['Week 1', 'Week 2', 'Week 3', 'Week 4'],
            medical: [12, 15, 10, 18],
            software: [20, 22, 25, 28],
            physics: [8, 10, 7, 12]
        };
    }
    
    getMockMaintenanceData() {
        return {
            labels: ['Pending', 'In Progress', 'On Hold', 'Resolved', 'Closed'],
            values: [5, 3, 2, 8, 15]
        };
    }
    
    getMockInventoryData() {
        return {
            labels: ['Reagent A', 'Reagent B', 'Test Kits', 'Disposables', 'Chemicals'],
            stock: [25, 18, 32, 45, 12],
            minimum: [10, 10, 15, 20, 5]
        };
    }
    
    getMockTrendData() {
        return {
            labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'],
            usage: [120, 135, 145, 125, 155, 165],
            cost: [500, 750, 600, 900, 800, 1100]
        };
    }
    
    // Export chart as image
    exportChart(chartName, format = 'png') {
        const chart = this.charts.get(chartName);
        if (chart) {
            const link = document.createElement('a');
            link.download = `${chartName}_chart.${format}`;
            link.href = chart.toBase64Image();
            link.click();
        }
    }
    
    // Print chart
    printChart(chartName) {
        const chart = this.charts.get(chartName);
        if (chart) {
            const win = window.open('');
            win.document.write('<html><head><title>Print Chart</title></head><body>');
            win.document.write(`<img src="${chart.toBase64Image()}" style="max-width:100%;">`);
            win.document.write('</body></html>');
            win.document.close();
            win.print();
        }
    }
}

// Initialize charts when DOM is loaded
document.addEventListener('DOMContentLoaded', function() {
    const dashboardCharts = new DashboardCharts();
    dashboardCharts.init();
    
    // Make charts instance available globally
    window.dashboardCharts = dashboardCharts;
    
    // Add chart export functionality
    document.querySelectorAll('.chart-export').forEach(button => {
        button.addEventListener('click', function() {
            const chartName = this.dataset.chart;
            const format = this.dataset.format || 'png';
            dashboardCharts.exportChart(chartName, format);
        });
    });
    
    // Add chart print functionality
    document.querySelectorAll('.chart-print').forEach(button => {
        button.addEventListener('click', function() {
            const chartName = this.dataset.chart;
            dashboardCharts.printChart(chartName);
        });
    });
});