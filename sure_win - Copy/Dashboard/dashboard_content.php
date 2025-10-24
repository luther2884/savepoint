<?php
// Start session only if not already active
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['username'])) {
    http_response_code(403);
    exit('Forbidden');
}
require_once __DIR__ . '/../Includes/db.php';

// --- Dashboard Counters ---
$result = $conn->query("SELECT COUNT(*) AS total_inmates FROM inmates");
$totalInmates = ($row = $result->fetch_assoc()) ? (int)$row['total_inmates'] : 0;

$result = $conn->query("SELECT COUNT(*) AS total_cells FROM cells");
$totalCells = ($row = $result->fetch_assoc()) ? (int)$row['total_cells'] : 0;

// today's Visitors
$today = date('Y-m-d');
$stmt = $conn->prepare("SELECT COUNT(*) FROM visitors WHERE DATE(check_in_time) = ?");
$stmt->bind_param("s", $today);
$stmt->execute();
$stmt->bind_result($todaysVisitors);
$stmt->fetch();
$stmt->close();
$todaysVisitors = (int)($todaysVisitors ?? 0);

// Today's Bookings
$today = date('Y-m-d');
$stmt = $conn->prepare("SELECT COUNT(*) FROM bookings WHERE DATE(booked_at) = ?");
$stmt->bind_param("s", $today);
$stmt->execute();
$stmt->bind_result($todaysBookings);
$stmt->fetch();
$stmt->close();
$todaysBookings = (int)($todaysBookings ?? 0);

$result = $conn->query("SELECT COUNT(*) AS upcoming_events FROM events WHERE event_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)");
$upcomingEvents = ($row = $result->fetch_assoc()) ? (int)$row['upcoming_events'] : 0;

?>

<div class="row-1-cards">
    <div class="title-text">
        <h2>DASHBOARD</h2>
    </div>
    <div class="row-1-cards-content">
        <div class="cards-1">
            <img src="../Assets/images/booking-colored.png" height="35" width="35" alt="Booking Icon" />
            <h1><?php echo $todaysBookings; ?></h1>
            <p>Today's Booking</p>
        </div>
        <div class="cards-1">
            <img src="../Assets/images/visitor-colored.png" height="35" width="35" alt="Visitor Icon" />
            <h1><?php echo $todaysVisitors; ?></h1>
            <p>Today's Visitor</p>
        </div>
        <div class="cards-1">
            <img src="../Assets/images/inmate-colored.png" height="35" width="35" alt="Inmate Icon" />
            <h1><?php echo $totalInmates; ?></h1>
            <p>Total Inmates</p>
        </div>
        <div class="cards-1">
            <img src="../Assets/images/prison.png" height="35" width="35" alt="Cell Icon" />
            <h1><?php echo $totalCells; ?></h1>
            <p>Total Cells</p>
        </div>
        <div class="cards-1">
            <img src="../Assets/images/event.png" height="35" width="35" alt="Event Icon" />
            <h1><?php echo $upcomingEvents; ?></h1>
            <p>Upcoming Events</p>
        </div>
    </div>
</div>

<div class="row-2-cards">
    <div class="row-2-cards-content">
    </div>
</div>

<!-- Recent Activities Section -->
<div class="recent-activities-section">
    <div class="recent-activities-header">
        <h3>Recent Activities</h3>
        <a href="../ActivityLog/activity_log.php" class="view-all-activities">View All Activities</a>
    </div>
    <div id="recentActivitiesList" class="recent-activities-list">
        <div style="text-align: center; padding: 20px; color: #7f8c8d;">
            <i class="fa-solid fa-spinner fa-spin" style="font-size: 1.5rem; margin-bottom: 10px;"></i>
            <p>Loading recent activities...</p>
        </div>
    </div>
</div>