<?php
session_start();
require_once '../dbConnection.php';

// Check if user is logged in and is a SuperAdmin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'SuperAdmin') {
    header("Location: ../index.php");
    exit();
}

// Get user details from session
$userEmail = isset($_SESSION['email']) ? $_SESSION['email'] : '';
$userName = isset($_SESSION['name']) ? $_SESSION['name'] : $_SESSION['username'];
$userRole = $_SESSION['role'];

// Get statistics
$stats = [
    'total_admins' => 0,
    'total_educators' => 0,
    'total_students' => 0,
    'total_subjects' => 0,
    'active_sessions' => 0,
    'recent_activities' => []
];

// Get total admins count
$query = "SELECT COUNT(*) as count FROM users WHERE role = 'Admin'";
$result = $conn->query($query);
$stats['total_admins'] = $result->fetch_assoc()['count'];

// Get total educators count
$query = "SELECT COUNT(*) as count FROM users WHERE role = 'Educator'";
$result = $conn->query($query);
$stats['total_educators'] = $result->fetch_assoc()['count'];

// Get total students count
$query = "SELECT COUNT(*) as count FROM students";
$result = $conn->query($query);
$stats['total_students'] = $result->fetch_assoc()['count'];

// Get total subjects count
$query = "SELECT COUNT(*) as count FROM Subjects";
$result = $conn->query($query);
$stats['total_subjects'] = $result->fetch_assoc()['count'];

// Get active sessions (users who have logged in within the last 30 minutes)
$query = "SELECT COUNT(DISTINCT user_id) as count FROM activity_logs 
          WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 MINUTE)";
$result = $conn->query($query);
$stats['active_sessions'] = $result->fetch_assoc()['count'];

// Get recent activities
$query = "SELECT al.*, u.username, u.role 
          FROM activity_logs al 
          LEFT JOIN users u ON al.user_id = u.user_id 
          ORDER BY al.created_at DESC 
          LIMIT 10";
$result = $conn->query($query);
while ($row = $result->fetch_assoc()) {
    $stats['recent_activities'][] = $row;
}

// Handle registration key generation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['generate_key'])) {
    $role = $_POST['role'];
    $key = bin2hex(random_bytes(32)); // Generate a secure random key
    
    $stmt = $conn->prepare("INSERT INTO registration_keys (registration_key, role, created_by) VALUES (?, ?, ?)");
    $stmt->bind_param("ssi", $key, $role, $_SESSION['user_id']);
    
    if ($stmt->execute()) {
        $success_message = "Registration key generated successfully!";
    } else {
        $error_message = "Error generating registration key.";
    }
}

// Get existing registration keys
$query = "SELECT rk.*, u.username as created_by_username 
          FROM registration_keys rk 
          LEFT JOIN users u ON rk.created_by = u.user_id 
          ORDER BY rk.created_at DESC";
$registration_keys = $conn->query($query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PCTracked: SuperAdmin Dashboard</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background-color: #f4f6f9;
            min-height: 100vh;
        }

        .sidebar {
            position: fixed;
            left: 0;
            top: 0;
            width: 250px;
            height: 100vh;
            background-color: #45a049;
            color: white;
            padding: 20px;
            transition: all 0.3s ease;
            z-index: 1000;
        }

        .profile-section {
            text-align: center;
            padding: 20px 0;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .profile-image {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            margin-bottom: 15px;
            border: 3px solid rgb(19, 238, 19);
            object-fit: cover;
        }

        .admin-name {
            font-size: 1.2rem;
            margin-bottom: 5px;
            color: white;
            font-weight: bold;
        }

        .admin-role {
            font-size: 0.9rem;
            color: rgba(255, 255, 255, 0.8);
            margin-bottom: 10px;
        }

        .admin-email {
            font-size: 0.85rem;
            color: rgba(255, 255, 255, 0.9);
            word-break: break-all;
            padding: 0 10px;
        }

        .nav-links {
            margin-top: 30px;
            list-style: none;
        }

        .nav-links li {
            margin-bottom: 5px;
        }

        .nav-links a {
            color: white;
            text-decoration: none;
            display: flex;
            align-items: center;
            padding: 12px 15px;
            border-radius: 5px;
            transition: all 0.3s ease;
        }

        .nav-links a:hover {
            background-color: rgb(19, 238, 19);
            transform: translateX(5px);
        }

        .nav-links i {
            margin-right: 10px;
            width: 20px;
            text-align: center;
        }

        .main-content {
            margin-left: 250px;
            padding: 20px;
            transition: all 0.3s ease;
        }

        .dashboard-header {
            background-color: white;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .title {
            font-size: 1.8rem;
            color: #333;
            margin-bottom: 10px;
        }

        .stats-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background-color: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 10px;
            background-color: #45a049;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.5rem;
        }

        .stat-info h3 {
            font-size: 1.8rem;
            color: #333;
            margin-bottom: 5px;
        }

        .stat-info p {
            color: #666;
            font-size: 0.9rem;
        }

        .section {
            background-color: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }

        .section-title {
            font-size: 1.4rem;
            color: #333;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #45a049;
        }

        .key-generator {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
        }

        .key-generator select {
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            flex: 1;
        }

        .key-generator button {
            padding: 10px 20px;
            background-color: #45a049;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            transition: background-color 0.3s ease;
        }

        .key-generator button:hover {
            background-color: #3d8b40;
        }

        .keys-table {
            width: 100%;
            border-collapse: collapse;
        }

        .keys-table th,
        .keys-table td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }

        .keys-table th {
            background-color: #f8f9fa;
            font-weight: 600;
        }

        .activity-list {
            list-style: none;
        }

        .activity-item {
            padding: 10px;
            border-bottom: 1px solid #eee;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .activity-item:last-child {
            border-bottom: none;
        }

        .activity-info {
            flex: 1;
        }

        .activity-time {
            color: #666;
            font-size: 0.9rem;
        }

        .message {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 4px;
        }

        .message.success {
            background-color: #d4edda;
            color: #155724;
        }

        .message.error {
            background-color: #f8d7da;
            color: #721c24;
        }

        @media (max-width: 768px) {
            .sidebar {
                width: 70px;
                padding: 15px 10px;
            }
            
            .profile-section, .admin-name, .admin-role, .admin-email {
                display: none;
            }

            .nav-links a span {
                display: none;
            }

            .main-content {
                margin-left: 70px;
            }

            .nav-links a {
                justify-content: center;
                padding: 12px;
            }

            .nav-links i {
                margin: 0;
            }

            .stats-container {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="profile-section">
            <img src="../admin.jpg" alt="SuperAdmin Profile" class="profile-image">
            <h3 class="admin-name"><?php echo htmlspecialchars($userName); ?></h3>
            <p class="admin-role"><?php echo htmlspecialchars($userRole); ?></p>
            <p class="admin-email">
                <i class="fas fa-envelope"></i> <?php echo htmlspecialchars($userEmail); ?>
            </p>
        </div>

        <ul class="nav-links">
            <li>
                <a href="superAdminDashboard.php">
                    <i class="fas fa-home"></i>
                    <span>Dashboard</span>
                </a>
            </li>
            <li>
                <a href="manageRegistrationKeys.php">
                    <i class="fas fa-key"></i>
                    <span>Registration Keys</span>
                </a>
            </li>
            <li>
                <a href="registerUser.php">
                    <i class="fas fa-user-plus"></i>
                    <span>Register User</span>
                </a>
            </li>
            <li>
                <a href="userManagement.php">
                    <i class="fas fa-users-cog"></i>
                    <span>User Management</span>
                </a>
            </li>
            <li>
                <a href="../logout.php">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Logout</span>
                </a>
            </li>
        </ul>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <div class="dashboard-header">
            <h1 class="title">SuperAdmin Dashboard</h1>
            <p>Welcome back, <?php echo htmlspecialchars($userName); ?>!</p>
        </div>

        <?php if (isset($success_message)): ?>
            <div class="message success"><?php echo htmlspecialchars($success_message); ?></div>
        <?php endif; ?>

        <?php if (isset($error_message)): ?>
            <div class="message error"><?php echo htmlspecialchars($error_message); ?></div>
        <?php endif; ?>

        <!-- Statistics Section -->
        <div class="stats-container">
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-user-shield"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $stats['total_admins']; ?></h3>
                    <p>Total Admins</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-chalkboard-teacher"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $stats['total_educators']; ?></h3>
                    <p>Total Educators</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-user-graduate"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $stats['total_students']; ?></h3>
                    <p>Total Students</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-book"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $stats['total_subjects']; ?></h3>
                    <p>Total Subjects</p>
                </div>
            </div>
        </div>


        <!-- Recent Activities Section -->
        <div class="section">
            <h2 class="section-title">Recent Activities</h2>
            <ul class="activity-list">
                <?php foreach ($stats['recent_activities'] as $activity): ?>
                    <li class="activity-item">
                        <div class="activity-info">
                            <strong><?php echo htmlspecialchars($activity['username']); ?></strong>
                            (<?php echo htmlspecialchars($activity['role']); ?>)
                            <?php echo htmlspecialchars($activity['action']); ?>
                        </div>
                        <div class="activity-time">
                            <?php echo date('M d, Y H:i', strtotime($activity['created_at'])); ?>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
</body>
</html> 