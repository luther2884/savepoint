<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    exit;
}

session_start();
require_once __DIR__ . '/../Includes/db.php';

if (!$conn) {
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

$action = $_GET['action'] ?? $_POST['action'] ?? '';

switch ($action) {
    case 'get_recent_activities':
        getRecentActivities();
        break;
    case 'get_activity_logs':
        getActivityLogs();
        break;
    case 'get_activity_filters':
        getActivityFilters();
        break;
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        break;
}

function getRecentActivities() {
    global $conn;
    
    $limit = (int)($_GET['limit'] ?? 5);
    
    try {
        $query = "SELECT al.id, al.admin_id, al.admin_full_name, al.admin_badge_number, al.admin_rank, al.admin_photo,
                         al.action_type, al.description, al.module, al.related_id, al.timestamp
                  FROM activity_logs al 
                  ORDER BY al.timestamp DESC 
                  LIMIT ?";
        
        $stmt = $conn->prepare($query);
        $stmt->bind_param('i', $limit);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $activities = [];
        while ($row = $result->fetch_assoc()) {
            $activities[] = [
                'id' => $row['id'],
                'admin_id' => $row['admin_id'],
                'admin_full_name' => $row['admin_full_name'],
                'admin_badge_number' => $row['admin_badge_number'],
                'admin_rank' => $row['admin_rank'] ?? 'Staff',
                'admin_photo' => $row['admin_photo'] ?? '../Assets/images/admin-colored.png',
                'action_type' => $row['action_type'],
                'description' => $row['description'],
                'module' => $row['module'],
                'related_id' => $row['related_id'],
                'date' => date('M d, Y', strtotime($row['timestamp'])),
                'time' => date('H:i A', strtotime($row['timestamp'])),
                'timestamp' => $row['timestamp'],
                'time_ago' => getTimeAgo($row['timestamp'])
            ];
        }
        $stmt->close();
        
        echo json_encode([
            'success' => true,
            'data' => $activities
        ]);
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
}

function getActivityLogs() {
    global $conn;
    
    // Get filter parameters
    $startDate = $_GET['start_date'] ?? '';
    $endDate = $_GET['end_date'] ?? '';
    $adminId = $_GET['admin_id'] ?? '';
    $actionType = $_GET['action_type'] ?? '';
    $search = $_GET['search'] ?? '';
    $page = (int)($_GET['page'] ?? 1);
    $limit = (int)($_GET['limit'] ?? 50);
    $offset = ($page - 1) * $limit;
    
    // Build WHERE clause
    $whereConditions = [];
    $params = [];
    $paramTypes = '';
    
    if (!empty($startDate)) {
        $whereConditions[] = "DATE(al.timestamp) >= ?";
        $params[] = $startDate;
        $paramTypes .= 's';
    }
    
    if (!empty($endDate)) {
        $whereConditions[] = "DATE(al.timestamp) <= ?";
        $params[] = $endDate;
        $paramTypes .= 's';
    }
    
    if (!empty($adminId)) {
        $whereConditions[] = "al.admin_id = ?";
        $params[] = (int)$adminId;
        $paramTypes .= 'i';
    }
    
    if (!empty($actionType)) {
        $whereConditions[] = "al.action_type = ?";
        $params[] = $actionType;
        $paramTypes .= 's';
    }
    
    if (!empty($search)) {
        $whereConditions[] = "(al.description LIKE ? OR al.admin_full_name LIKE ? OR al.admin_badge_number LIKE ?)";
        $searchTerm = '%' . $search . '%';
        $params[] = $searchTerm;
        $params[] = $searchTerm;
        $params[] = $searchTerm;
        $paramTypes .= 'sss';
    }
    
    $whereClause = !empty($whereConditions) ? 'WHERE ' . implode(' AND ', $whereConditions) : '';
    
    try {
        // Get total count
        $countQuery = "SELECT COUNT(*) as total FROM activity_logs al $whereClause";
        
        $countStmt = $conn->prepare($countQuery);
        if (!empty($params)) {
            $countStmt->bind_param($paramTypes, ...$params);
        }
        $countStmt->execute();
        $totalCount = $countStmt->get_result()->fetch_assoc()['total'];
        $countStmt->close();
        
        // Get activity logs
        $query = "SELECT al.id, al.admin_id, al.admin_full_name, al.admin_badge_number, al.admin_rank, al.admin_photo,
                         al.action_type, al.description, al.module, al.related_id, al.timestamp
                  FROM activity_logs al 
                  $whereClause
                  ORDER BY al.timestamp DESC 
                  LIMIT ? OFFSET ?";
        
        $params[] = $limit;
        $params[] = $offset;
        $paramTypes .= 'ii';
        
        $stmt = $conn->prepare($query);
        $stmt->bind_param($paramTypes, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $logs = [];
        while ($row = $result->fetch_assoc()) {
            $logs[] = [
                'id' => $row['id'],
                'admin_id' => $row['admin_id'],
                'admin_full_name' => $row['admin_full_name'],
                'admin_badge_number' => $row['admin_badge_number'],
                'admin_rank' => $row['admin_rank'] ?? 'Staff',
                'admin_photo' => $row['admin_photo'] ?? '../Assets/images/admin-colored.png',
                'action_type' => $row['action_type'],
                'description' => $row['description'],
                'module' => $row['module'],
                'related_id' => $row['related_id'],
                'date' => date('M d, Y', strtotime($row['timestamp'])),
                'time' => date('H:i A', strtotime($row['timestamp'])),
                'timestamp' => $row['timestamp'],
                'time_ago' => getTimeAgo($row['timestamp'])
            ];
        }
        $stmt->close();
        
        echo json_encode([
            'success' => true,
            'data' => $logs,
            'pagination' => [
                'current_page' => $page,
                'total_pages' => ceil($totalCount / $limit),
                'total_records' => $totalCount,
                'per_page' => $limit
            ]
        ]);
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
}

function getActivityFilters() {
    global $conn;
    
    try {
        // Get unique action types
        $actionTypes = [];
        $result = $conn->query("SELECT DISTINCT action_type FROM activity_logs ORDER BY action_type");
        while ($row = $result->fetch_assoc()) {
            $actionTypes[] = $row['action_type'];
        }
        
        // Get unique admins
        $admins = [];
        $result = $conn->query("SELECT DISTINCT admin_id, admin_full_name, admin_badge_number FROM activity_logs ORDER BY admin_full_name");
        while ($row = $result->fetch_assoc()) {
            $admins[] = [
                'id' => $row['admin_id'],
                'name' => $row['admin_full_name'],
                'badge' => $row['admin_badge_number']
            ];
        }
        
        echo json_encode([
            'success' => true,
            'data' => [
                'action_types' => $actionTypes,
                'admins' => $admins
            ]
        ]);
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
}

function getTimeAgo($datetime) {
    $time = time() - strtotime($datetime);
    
    if ($time < 60) return 'just now';
    if ($time < 3600) return floor($time/60) . ' minutes ago';
    if ($time < 86400) return floor($time/3600) . ' hours ago';
    if ($time < 2592000) return floor($time/86400) . ' days ago';
    if ($time < 31536000) return floor($time/2592000) . ' months ago';
    return floor($time/31536000) . ' years ago';
}
?>
