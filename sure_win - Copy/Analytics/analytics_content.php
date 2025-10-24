<?php
// Start session only if not already active
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['username']) && !isset($_SESSION['admin_id'])) {
    http_response_code(403);
    exit('Forbidden');
}
require_once __DIR__ . '/../Includes/db.php';

// Get current date for filtering
$currentDate = date('Y-m-d');
$currentMonth = date('Y-m');
$currentYear = date('Y');

// --- Analytics Data Queries ---

// Total counts
$totalInmates = $conn->query("SELECT COUNT(*) FROM inmates")->fetch_assoc()['COUNT(*)'] ?? 0;
$totalCells = $conn->query("SELECT COUNT(*) FROM cells")->fetch_assoc()['COUNT(*)'] ?? 0;
$totalStaff = $conn->query("SELECT COUNT(*) FROM staff")->fetch_assoc()['COUNT(*)'] ?? 0;
$totalBookings = $conn->query("SELECT COUNT(*) FROM bookings")->fetch_assoc()['COUNT(*)'] ?? 0;
$totalVisitors = $conn->query("SELECT COUNT(*) FROM visitors")->fetch_assoc()['COUNT(*)'] ?? 0;
$totalEvents = $conn->query("SELECT COUNT(*) FROM events")->fetch_assoc()['COUNT(*)'] ?? 0;

// Today's metrics
$todaysBookings = $conn->query("SELECT COUNT(*) FROM bookings WHERE DATE(booked_at) = '$currentDate'")->fetch_assoc()['COUNT(*)'] ?? 0;
$todaysVisitors = $conn->query("SELECT COUNT(*) FROM visitors WHERE DATE(check_in_time) = '$currentDate'")->fetch_assoc()['COUNT(*)'] ?? 0;
$todaysEvents = $conn->query("SELECT COUNT(*) FROM events WHERE DATE(event_date) = '$currentDate'")->fetch_assoc()['COUNT(*)'] ?? 0;

// Upcoming events (next 7 days)
$upcomingEvents = $conn->query("SELECT COUNT(*) FROM events WHERE event_date BETWEEN '$currentDate' AND DATE_ADD('$currentDate', INTERVAL 7 DAY)")->fetch_assoc()['COUNT(*)'] ?? 0;

// Cell occupancy rate
$occupiedCells = $conn->query("SELECT COUNT(*) FROM cells WHERE current_occupancy > 0")->fetch_assoc()['COUNT(*)'] ?? 0;
$occupancyRate = $totalCells > 0 ? round(($occupiedCells / $totalCells) * 100, 1) : 0;

// Monthly trends (last 6 months)
$monthlyData = [];
for ($i = 5; $i >= 0; $i--) {
    $month = date('Y-m', strtotime("-$i months"));
    $monthName = date('M Y', strtotime("-$i months"));
    
    $inmates = $conn->query("SELECT COUNT(*) FROM inmates WHERE DATE(created_at) LIKE '$month%'")->fetch_assoc()['COUNT(*)'] ?? 0;
    $bookings = $conn->query("SELECT COUNT(*) FROM bookings WHERE DATE(booked_at) LIKE '$month%'")->fetch_assoc()['COUNT(*)'] ?? 0;
    $visitors = $conn->query("SELECT COUNT(*) FROM visitors WHERE DATE(check_in_time) LIKE '$month%'")->fetch_assoc()['COUNT(*)'] ?? 0;
    
    $monthlyData[] = [
        'month' => $monthName,
        'inmates' => $inmates,
        'bookings' => $bookings,
        'visitors' => $visitors
    ];
}

// Inmate status distribution
$inmateStatus = $conn->query("
    SELECT 
        CASE 
            WHEN status = 'In Custody' THEN 'In Custody'
            WHEN status = 'Released' THEN 'Released'
            WHEN status = 'Transferred' THEN 'Transferred'
            ELSE 'Other'
        END as status_group,
        COUNT(*) as count
    FROM inmates 
    GROUP BY status_group
")->fetch_all(MYSQLI_ASSOC);

// Cell status distribution
$cellStatus = $conn->query("
    SELECT status, COUNT(*) as count 
    FROM cells 
    GROUP BY status
")->fetch_all(MYSQLI_ASSOC);

// Recent activities (last 10)
$recentActivities = $conn->query("
    (SELECT 'booking' as type, booking_id as id, charge as description, booked_at as created_at, 'New booking created' as action
     FROM bookings 
     ORDER BY booked_at DESC LIMIT 5)
    UNION ALL
    (SELECT 'visitor' as type, visitor_id as id, CONCAT(first_name, ' ', last_name) as description, check_in_time as created_at, 'Visitor checked in' as action
     FROM visitors 
     WHERE check_in_time IS NOT NULL
     ORDER BY check_in_time DESC LIMIT 5)
    ORDER BY created_at DESC 
    LIMIT 10
")->fetch_all(MYSQLI_ASSOC);

// Staff by department
$staffByDept = $conn->query("
    SELECT department, COUNT(*) as count 
    FROM staff 
    WHERE department IS NOT NULL AND department != ''
    GROUP BY department
")->fetch_all(MYSQLI_ASSOC);

// Event types distribution
$eventTypes = $conn->query("
    SELECT event_type, COUNT(*) as count 
    FROM events 
    GROUP BY event_type
")->fetch_all(MYSQLI_ASSOC);
?>

<div class="analytics-container">
    <!-- Analytics Header -->
    <div class="analytics-header">
        <div class="analytics-title">
            <h1><i class="fa-solid fa-chart-line"></i> Analytics Dashboard</h1>
            <p>Comprehensive insights and metrics for the Navotas Police Jail Management System</p>
        </div>
        <div class="analytics-filters">
            <div class="filter-group">
                <label for="dateRange">Date Range:</label>
                <select id="dateRange" class="filter-select">
                    <option value="today">Today</option>
                    <option value="week" selected>This Week</option>
                    <option value="month">This Month</option>
                    <option value="quarter">This Quarter</option>
                    <option value="year">This Year</option>
                </select>
            </div>
            <div class="filter-group">
                <label for="categoryFilter">Category:</label>
                <select id="categoryFilter" class="filter-select">
                    <option value="all" selected>All Categories</option>
                    <option value="bookings">Bookings</option>
                    <option value="inmates">Inmates</option>
                    <option value="visitors">Visitors</option>
                    <option value="events">Events</option>
                    <option value="staff">Staff</option>
                </select>
            </div>
            <button class="refresh-btn" onclick="refreshAnalytics()">
                <i class="fa-solid fa-refresh"></i> Refresh
            </button>
        </div>
    </div>

    <!-- Key Metrics Cards -->
    <div class="metrics-grid">
        <div class="metric-card primary">
            <div class="metric-icon">
                <i class="fa-solid fa-user-injured"></i>
            </div>
            <div class="metric-content">
                <h3><?php echo number_format($totalInmates); ?></h3>
                <p>Total Inmates</p>
                <span class="metric-change positive">+<?php echo $todaysBookings; ?> today</span>
            </div>
        </div>

        <div class="metric-card secondary">
            <div class="metric-icon">
                <i class="fa-solid fa-calendar-check"></i>
            </div>
            <div class="metric-content">
                <h3><?php echo number_format($totalBookings); ?></h3>
                <p>Total Bookings</p>
                <span class="metric-change positive">+<?php echo $todaysBookings; ?> today</span>
            </div>
        </div>

        <div class="metric-card success">
            <div class="metric-icon">
                <i class="fa-solid fa-user-friends"></i>
            </div>
            <div class="metric-content">
                <h3><?php echo number_format($totalVisitors); ?></h3>
                <p>Total Visitors</p>
                <span class="metric-change positive">+<?php echo $todaysVisitors; ?> today</span>
            </div>
        </div>

        <div class="metric-card warning">
            <div class="metric-icon">
                <i class="fa-solid fa-city"></i>
            </div>
            <div class="metric-content">
                <h3><?php echo number_format($totalCells); ?></h3>
                <p>Total Cells</p>
                <span class="metric-change"><?php echo $occupancyRate; ?>% occupied</span>
            </div>
        </div>

        <div class="metric-card info">
            <div class="metric-icon">
                <i class="fa-solid fa-calendar-days"></i>
            </div>
            <div class="metric-content">
                <h3><?php echo number_format($totalEvents); ?></h3>
                <p>Total Events</p>
                <span class="metric-change positive"><?php echo $upcomingEvents; ?> upcoming</span>
            </div>
        </div>

        <div class="metric-card dark">
            <div class="metric-icon">
                <i class="fa-solid fa-user-tie"></i>
            </div>
            <div class="metric-content">
                <h3><?php echo number_format($totalStaff); ?></h3>
                <p>Total Staff</p>
                <span class="metric-change">Active personnel</span>
            </div>
        </div>
    </div>

    <!-- Charts Section -->
    <div class="charts-section">
        <div class="chart-row">
            <!-- Monthly Trends Chart -->
            <div class="chart-container">
                <div class="chart-header">
                    <h3><i class="fa-solid fa-chart-line"></i> Monthly Trends</h3>
                    <p>Activity trends over the last 6 months</p>
                </div>
                <div id="monthlyTrendsChart" class="chart-content"></div>
            </div>

            <!-- Inmate Status Distribution -->
            <div class="chart-container">
                <div class="chart-header">
                    <h3><i class="fa-solid fa-chart-pie"></i> Inmate Status</h3>
                    <p>Distribution of inmate statuses</p>
                </div>
                <div id="inmateStatusChart" class="chart-content"></div>
            </div>
        </div>

        <div class="chart-row">
            <!-- Cell Occupancy -->
            <div class="chart-container">
                <div class="chart-header">
                    <h3><i class="fa-solid fa-chart-bar"></i> Cell Occupancy</h3>
                    <p>Current cell status distribution</p>
                </div>
                <div id="cellOccupancyChart" class="chart-content"></div>
            </div>

            <!-- Staff by Department -->
            <div class="chart-container">
                <div class="chart-header">
                    <h3><i class="fa-solid fa-users"></i> Staff by Department</h3>
                    <p>Staff distribution across departments</p>
                </div>
                <div id="staffDepartmentChart" class="chart-content"></div>
            </div>
        </div>

        <div class="chart-row">
            <!-- Event Types -->
            <div class="chart-container">
                <div class="chart-header">
                    <h3><i class="fa-solid fa-calendar-alt"></i> Event Types</h3>
                    <p>Distribution of event categories</p>
                </div>
                <div id="eventTypesChart" class="chart-content"></div>
            </div>

            <!-- Recent Activity Timeline -->
            <div class="chart-container">
                <div class="chart-header">
                    <h3><i class="fa-solid fa-clock"></i> Recent Activity</h3>
                    <p>Latest system activities</p>
                </div>
                <div class="activity-timeline">
                    <?php if (!empty($recentActivities)): ?>
                        <?php foreach ($recentActivities as $activity): ?>
                            <div class="activity-item">
                                <div class="activity-icon">
                                    <?php if ($activity['type'] == 'booking'): ?>
                                        <i class="fa-solid fa-calendar-check"></i>
                                    <?php elseif ($activity['type'] == 'visitor'): ?>
                                        <i class="fa-solid fa-user-friends"></i>
                                    <?php else: ?>
                                        <i class="fa-solid fa-circle"></i>
                                    <?php endif; ?>
                                </div>
                                <div class="activity-content">
                                    <h4><?php echo htmlspecialchars($activity['action']); ?></h4>
                                    <p><?php echo htmlspecialchars($activity['description']); ?></p>
                                    <span class="activity-time"><?php echo date('M j, Y g:i A', strtotime($activity['created_at'])); ?></span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="no-activity">
                            <i class="fa-solid fa-inbox"></i>
                            <p>No recent activities found</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Summary Statistics -->
    <div class="summary-section">
        <div class="summary-card">
            <h3><i class="fa-solid fa-chart-area"></i> System Overview</h3>
            <div class="summary-stats">
                <div class="stat-item">
                    <span class="stat-label">Average Daily Bookings:</span>
                    <span class="stat-value"><?php echo round($totalBookings / max(1, (strtotime($currentDate) - strtotime('2024-01-01')) / 86400), 1); ?></span>
                </div>
                <div class="stat-item">
                    <span class="stat-label">Cell Utilization Rate:</span>
                    <span class="stat-value"><?php echo $occupancyRate; ?>%</span>
                </div>
                <div class="stat-item">
                    <span class="stat-label">Staff to Inmate Ratio:</span>
                    <span class="stat-value">1:<?php echo $totalInmates > 0 ? round($totalInmates / max(1, $totalStaff), 1) : '0'; ?></span>
                </div>
                <div class="stat-item">
                    <span class="stat-label">Events This Month:</span>
                    <span class="stat-value"><?php echo $conn->query("SELECT COUNT(*) FROM events WHERE DATE(event_date) LIKE '$currentMonth%'")->fetch_assoc()['COUNT(*)'] ?? 0; ?></span>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Loading Overlay -->
<div id="analyticsLoading" class="loading-overlay" style="display: none;">
    <div class="loading-spinner">
        <i class="fa-solid fa-spinner fa-spin"></i>
        <p>Loading analytics data...</p>
    </div>
</div>

<script>
// Analytics data for charts
const analyticsData = {
    monthlyTrends: <?php echo json_encode($monthlyData); ?>,
    inmateStatus: <?php echo json_encode($inmateStatus); ?>,
    cellStatus: <?php echo json_encode($cellStatus); ?>,
    staffByDept: <?php echo json_encode($staffByDept); ?>,
    eventTypes: <?php echo json_encode($eventTypes); ?>
};

// Initialize charts when page loads
document.addEventListener('DOMContentLoaded', function() {
    initializeAnalyticsCharts();
});

function initializeAnalyticsCharts() {
    // Monthly Trends Chart
    if (analyticsData.monthlyTrends.length > 0) {
        const monthlyData = new google.visualization.DataTable();
        monthlyData.addColumn('string', 'Month');
        monthlyData.addColumn('number', 'Inmates');
        monthlyData.addColumn('number', 'Bookings');
        monthlyData.addColumn('number', 'Visitors');
        
        analyticsData.monthlyTrends.forEach(row => {
            monthlyData.addRow([row.month, row.inmates, row.bookings, row.visitors]);
        });
        
        const monthlyOptions = {
            title: 'Monthly Activity Trends',
            hAxis: { title: 'Month' },
            vAxis: { title: 'Count' },
            series: {
                0: { color: '#e74c3c' },
                1: { color: '#3498db' },
                2: { color: '#2ecc71' }
            },
            legend: { position: 'top' }
        };
        
        const monthlyChart = new google.visualization.LineChart(document.getElementById('monthlyTrendsChart'));
        monthlyChart.draw(monthlyData, monthlyOptions);
    }
    
    // Inmate Status Chart
    if (analyticsData.inmateStatus.length > 0) {
        const statusData = new google.visualization.DataTable();
        statusData.addColumn('string', 'Status');
        statusData.addColumn('number', 'Count');
        
        analyticsData.inmateStatus.forEach(row => {
            statusData.addRow([row.status_group, parseInt(row.count)]);
        });
        
        const statusOptions = {
            title: 'Inmate Status Distribution',
            pieHole: 0.4,
            colors: ['#e74c3c', '#f39c12', '#3498db', '#2ecc71']
        };
        
        const statusChart = new google.visualization.PieChart(document.getElementById('inmateStatusChart'));
        statusChart.draw(statusData, statusOptions);
    }
    
    // Cell Occupancy Chart
    if (analyticsData.cellStatus.length > 0) {
        const cellData = new google.visualization.DataTable();
        cellData.addColumn('string', 'Status');
        cellData.addColumn('number', 'Count');
        
        analyticsData.cellStatus.forEach(row => {
            cellData.addRow([row.status, parseInt(row.count)]);
        });
        
        const cellOptions = {
            title: 'Cell Status Distribution',
            colors: ['#2ecc71', '#f39c12', '#e74c3c', '#95a5a6']
        };
        
        const cellChart = new google.visualization.ColumnChart(document.getElementById('cellOccupancyChart'));
        cellChart.draw(cellData, cellOptions);
    }
    
    // Staff by Department Chart
    if (analyticsData.staffByDept.length > 0) {
        const staffData = new google.visualization.DataTable();
        staffData.addColumn('string', 'Department');
        staffData.addColumn('number', 'Count');
        
        analyticsData.staffByDept.forEach(row => {
            staffData.addRow([row.department, parseInt(row.count)]);
        });
        
        const staffOptions = {
            title: 'Staff by Department',
            colors: ['#3498db', '#e74c3c', '#f39c12', '#2ecc71', '#9b59b6']
        };
        
        const staffChart = new google.visualization.BarChart(document.getElementById('staffDepartmentChart'));
        staffChart.draw(staffData, staffOptions);
    }
    
    // Event Types Chart
    if (analyticsData.eventTypes.length > 0) {
        const eventData = new google.visualization.DataTable();
        eventData.addColumn('string', 'Event Type');
        eventData.addColumn('number', 'Count');
        
        analyticsData.eventTypes.forEach(row => {
            eventData.addRow([row.event_type, parseInt(row.count)]);
        });
        
        const eventOptions = {
            title: 'Event Types Distribution',
            pieHole: 0.4,
            colors: ['#e74c3c', '#f39c12', '#3498db', '#2ecc71', '#9b59b6', '#1abc9c']
        };
        
        const eventChart = new google.visualization.PieChart(document.getElementById('eventTypesChart'));
        eventChart.draw(eventData, eventOptions);
    }
}

function refreshAnalytics() {
    const loadingOverlay = document.getElementById('analyticsLoading');
    loadingOverlay.style.display = 'flex';
    
    // Simulate refresh (in real implementation, this would fetch new data)
    setTimeout(() => {
        loadingOverlay.style.display = 'none';
        // Reload the analytics content
        if (window.dashboardManager && typeof window.dashboardManager.loadPage === 'function') {
            window.dashboardManager.loadPage('../Analytics/analytics_content.php');
        }
    }, 1500);
}

// Filter functionality
document.getElementById('dateRange').addEventListener('change', function() {
    // In a real implementation, this would filter the data based on the selected date range
    console.log('Date range changed to:', this.value);
});

document.getElementById('categoryFilter').addEventListener('change', function() {
    // In a real implementation, this would filter the data based on the selected category
    console.log('Category filter changed to:', this.value);
});
</script>
