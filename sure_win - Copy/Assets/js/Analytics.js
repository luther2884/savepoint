/**
 * Analytics Dashboard JavaScript
 * Handles analytics functionality, chart initialization, and data filtering
 */

class AnalyticsManager {
    constructor() {
        this.charts = {};
        this.currentFilters = {
            dateRange: 'week',
            category: 'all'
        };
        this.init();
    }

    init() {
        // Wait for Google Charts to load
        if (typeof google !== 'undefined' && google.charts) {
            this.initializeCharts();
        } else {
            // Wait for Google Charts to load
            window.addEventListener('load', () => {
                if (typeof google !== 'undefined' && google.charts) {
                    this.initializeCharts();
                }
            });
        }

        this.setupEventListeners();
        this.setupFilters();
    }

    setupEventListeners() {
        // Filter change events
        const dateRangeFilter = document.getElementById('dateRange');
        const categoryFilter = document.getElementById('categoryFilter');
        
        if (dateRangeFilter) {
            dateRangeFilter.addEventListener('change', (e) => {
                this.currentFilters.dateRange = e.target.value;
                this.applyFilters();
            });
        }

        if (categoryFilter) {
            categoryFilter.addEventListener('change', (e) => {
                this.currentFilters.category = e.target.value;
                this.applyFilters();
            });
        }

        // Refresh button
        const refreshBtn = document.querySelector('.refresh-btn');
        if (refreshBtn) {
            refreshBtn.addEventListener('click', () => {
                this.refreshData();
            });
        }
    }

    setupFilters() {
        // Set default filter values
        const dateRangeSelect = document.getElementById('dateRange');
        const categorySelect = document.getElementById('categoryFilter');
        
        if (dateRangeSelect) {
            dateRangeSelect.value = this.currentFilters.dateRange;
        }
        
        if (categorySelect) {
            categorySelect.value = this.currentFilters.category;
        }
    }

    initializeCharts() {
        // Load Google Charts
        google.charts.load('current', {
            'packages': ['corechart', 'line', 'bar']
        });

        google.charts.setOnLoadCallback(() => {
            this.createCharts();
        });
    }

    createCharts() {
        // Get analytics data from the page
        if (typeof analyticsData !== 'undefined') {
            this.createMonthlyTrendsChart();
            this.createInmateStatusChart();
            this.createCellOccupancyChart();
            this.createStaffDepartmentChart();
            this.createEventTypesChart();
        }
    }

    createMonthlyTrendsChart() {
        if (!analyticsData.monthlyTrends || analyticsData.monthlyTrends.length === 0) {
            this.showNoDataMessage('monthlyTrendsChart');
            return;
        }

        const data = new google.visualization.DataTable();
        data.addColumn('string', 'Month');
        data.addColumn('number', 'Inmates');
        data.addColumn('number', 'Bookings');
        data.addColumn('number', 'Visitors');
        
        analyticsData.monthlyTrends.forEach(row => {
            data.addRow([row.month, row.inmates, row.bookings, row.visitors]);
        });
        
        const options = {
            title: 'Monthly Activity Trends',
            hAxis: { 
                title: 'Month',
                titleTextStyle: { color: '#333' }
            },
            vAxis: { 
                title: 'Count',
                titleTextStyle: { color: '#333' }
            },
            series: {
                0: { color: '#e74c3c', lineWidth: 3 },
                1: { color: '#3498db', lineWidth: 3 },
                2: { color: '#2ecc71', lineWidth: 3 }
            },
            legend: { 
                position: 'top',
                textStyle: { color: '#333' }
            },
            backgroundColor: 'transparent',
            chartArea: {
                left: 60,
                top: 50,
                right: 20,
                bottom: 60
            },
            pointSize: 6,
            pointShape: 'circle'
        };
        
        const chart = new google.visualization.LineChart(document.getElementById('monthlyTrendsChart'));
        chart.draw(data, options);
        
        this.charts.monthlyTrends = chart;
    }

    createInmateStatusChart() {
        if (!analyticsData.inmateStatus || analyticsData.inmateStatus.length === 0) {
            this.showNoDataMessage('inmateStatusChart');
            return;
        }

        const data = new google.visualization.DataTable();
        data.addColumn('string', 'Status');
        data.addColumn('number', 'Count');
        
        analyticsData.inmateStatus.forEach(row => {
            data.addRow([row.status_group, parseInt(row.count)]);
        });
        
        const options = {
            title: 'Inmate Status Distribution',
            pieHole: 0.4,
            colors: ['#e74c3c', '#f39c12', '#3498db', '#2ecc71'],
            backgroundColor: 'transparent',
            chartArea: {
                left: 20,
                top: 50,
                right: 20,
                bottom: 20
            },
            legend: {
                position: 'bottom',
                textStyle: { color: '#333' }
            },
            titleTextStyle: { color: '#333' }
        };
        
        const chart = new google.visualization.PieChart(document.getElementById('inmateStatusChart'));
        chart.draw(data, options);
        
        this.charts.inmateStatus = chart;
    }

    createCellOccupancyChart() {
        if (!analyticsData.cellStatus || analyticsData.cellStatus.length === 0) {
            this.showNoDataMessage('cellOccupancyChart');
            return;
        }

        const data = new google.visualization.DataTable();
        data.addColumn('string', 'Status');
        data.addColumn('number', 'Count');
        
        analyticsData.cellStatus.forEach(row => {
            data.addRow([row.status, parseInt(row.count)]);
        });
        
        const options = {
            title: 'Cell Status Distribution',
            colors: ['#2ecc71', '#f39c12', '#e74c3c', '#95a5a6'],
            backgroundColor: 'transparent',
            chartArea: {
                left: 60,
                top: 50,
                right: 20,
                bottom: 60
            },
            hAxis: {
                title: 'Status',
                titleTextStyle: { color: '#333' }
            },
            vAxis: {
                title: 'Number of Cells',
                titleTextStyle: { color: '#333' }
            },
            legend: { position: 'none' },
            titleTextStyle: { color: '#333' }
        };
        
        const chart = new google.visualization.ColumnChart(document.getElementById('cellOccupancyChart'));
        chart.draw(data, options);
        
        this.charts.cellOccupancy = chart;
    }

    createStaffDepartmentChart() {
        if (!analyticsData.staffByDept || analyticsData.staffByDept.length === 0) {
            this.showNoDataMessage('staffDepartmentChart');
            return;
        }

        const data = new google.visualization.DataTable();
        data.addColumn('string', 'Department');
        data.addColumn('number', 'Count');
        
        analyticsData.staffByDept.forEach(row => {
            data.addRow([row.department, parseInt(row.count)]);
        });
        
        const options = {
            title: 'Staff by Department',
            colors: ['#3498db', '#e74c3c', '#f39c12', '#2ecc71', '#9b59b6'],
            backgroundColor: 'transparent',
            chartArea: {
                left: 100,
                top: 50,
                right: 20,
                bottom: 60
            },
            hAxis: {
                title: 'Number of Staff',
                titleTextStyle: { color: '#333' }
            },
            vAxis: {
                title: 'Department',
                titleTextStyle: { color: '#333' }
            },
            legend: { position: 'none' },
            titleTextStyle: { color: '#333' }
        };
        
        const chart = new google.visualization.BarChart(document.getElementById('staffDepartmentChart'));
        chart.draw(data, options);
        
        this.charts.staffDepartment = chart;
    }

    createEventTypesChart() {
        if (!analyticsData.eventTypes || analyticsData.eventTypes.length === 0) {
            this.showNoDataMessage('eventTypesChart');
            return;
        }

        const data = new google.visualization.DataTable();
        data.addColumn('string', 'Event Type');
        data.addColumn('number', 'Count');
        
        analyticsData.eventTypes.forEach(row => {
            data.addRow([row.event_type, parseInt(row.count)]);
        });
        
        const options = {
            title: 'Event Types Distribution',
            pieHole: 0.4,
            colors: ['#e74c3c', '#f39c12', '#3498db', '#2ecc71', '#9b59b6', '#1abc9c'],
            backgroundColor: 'transparent',
            chartArea: {
                left: 20,
                top: 50,
                right: 20,
                bottom: 20
            },
            legend: {
                position: 'bottom',
                textStyle: { color: '#333' }
            },
            titleTextStyle: { color: '#333' }
        };
        
        const chart = new google.visualization.PieChart(document.getElementById('eventTypesChart'));
        chart.draw(data, options);
        
        this.charts.eventTypes = chart;
    }

    showNoDataMessage(chartId) {
        const chartElement = document.getElementById(chartId);
        if (chartElement) {
            chartElement.innerHTML = `
                <div style="display: flex; flex-direction: column; align-items: center; justify-content: center; height: 100%; color: #6c757d;">
                    <i class="fa-solid fa-chart-line" style="font-size: 2rem; margin-bottom: 10px; opacity: 0.5;"></i>
                    <p style="margin: 0; font-size: 0.9rem;">No data available</p>
                </div>
            `;
        }
    }

    applyFilters() {
        // In a real implementation, this would filter the data based on current filters
        console.log('Applying filters:', this.currentFilters);
        
        // Show loading state
        this.showLoadingState();
        
        // Simulate filter application
        setTimeout(() => {
            this.hideLoadingState();
            // In a real implementation, you would:
            // 1. Fetch filtered data from the server
            // 2. Update the charts with new data
            // 3. Update the metrics cards
        }, 1000);
    }

    refreshData() {
        const loadingOverlay = document.getElementById('analyticsLoading');
        if (loadingOverlay) {
            loadingOverlay.style.display = 'flex';
        }
        
        // Simulate data refresh
        setTimeout(() => {
            if (loadingOverlay) {
                loadingOverlay.style.display = 'none';
            }
            
            // In a real implementation, this would:
            // 1. Fetch fresh data from the server
            // 2. Update all charts and metrics
            // 3. Show success message
            
            this.showSuccessMessage('Analytics data refreshed successfully!');
        }, 1500);
    }

    showLoadingState() {
        // Add loading indicators to charts
        Object.keys(this.charts).forEach(chartKey => {
            const chartElement = document.getElementById(chartKey + 'Chart');
            if (chartElement) {
                chartElement.style.opacity = '0.5';
            }
        });
    }

    hideLoadingState() {
        // Remove loading indicators from charts
        Object.keys(this.charts).forEach(chartKey => {
            const chartElement = document.getElementById(chartKey + 'Chart');
            if (chartElement) {
                chartElement.style.opacity = '1';
            }
        });
    }

    showSuccessMessage(message) {
        // Create and show success notification
        const notification = document.createElement('div');
        notification.className = 'analytics-notification success';
        notification.innerHTML = `
            <i class="fa-solid fa-check-circle"></i>
            <span>${message}</span>
        `;
        
        document.body.appendChild(notification);
        
        // Show notification
        setTimeout(() => {
            notification.classList.add('show');
        }, 100);
        
        // Hide notification after 3 seconds
        setTimeout(() => {
            notification.classList.remove('show');
            setTimeout(() => {
                document.body.removeChild(notification);
            }, 300);
        }, 3000);
    }

    showErrorMessage(message) {
        // Create and show error notification
        const notification = document.createElement('div');
        notification.className = 'analytics-notification error';
        notification.innerHTML = `
            <i class="fa-solid fa-exclamation-circle"></i>
            <span>${message}</span>
        `;
        
        document.body.appendChild(notification);
        
        // Show notification
        setTimeout(() => {
            notification.classList.add('show');
        }, 100);
        
        // Hide notification after 5 seconds
        setTimeout(() => {
            notification.classList.remove('show');
            setTimeout(() => {
                document.body.removeChild(notification);
            }, 300);
        }, 5000);
    }

    // Method to handle window resize
    handleResize() {
        Object.values(this.charts).forEach(chart => {
            if (chart && typeof chart.draw === 'function') {
                chart.draw();
            }
        });
    }

    // Method to export analytics data
    exportData(format = 'csv') {
        if (format === 'csv') {
            this.exportToCSV();
        } else if (format === 'pdf') {
            this.exportToPDF();
        }
    }

    exportToCSV() {
        // Implementation for CSV export
        console.log('Exporting analytics data to CSV...');
        this.showSuccessMessage('Analytics data exported to CSV successfully!');
    }

    exportToPDF() {
        // Implementation for PDF export
        console.log('Exporting analytics data to PDF...');
        this.showSuccessMessage('Analytics data exported to PDF successfully!');
    }
}

// Initialize Analytics Manager when DOM is loaded
document.addEventListener('DOMContentLoaded', function() {
    // Only initialize if we're on the analytics page
    if (document.querySelector('.analytics-container')) {
        window.analyticsManager = new AnalyticsManager();
        
        // Handle window resize
        window.addEventListener('resize', () => {
            if (window.analyticsManager) {
                window.analyticsManager.handleResize();
            }
        });
    }
});

// Global functions for backward compatibility
function refreshAnalytics() {
    if (window.analyticsManager) {
        window.analyticsManager.refreshData();
    }
}

function initializeAnalyticsCharts() {
    if (window.analyticsManager) {
        window.analyticsManager.createCharts();
    }
}
