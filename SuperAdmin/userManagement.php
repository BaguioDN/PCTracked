<?php
session_start();
require_once '../dbConnection.php';

// Check if user is logged in and is a super admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'SuperAdmin') {
    header("Location: ../index.php");
    exit();
}

// Get user details from session
$userEmail = $_SESSION['email'];
$userName = $_SESSION['username'];
$userRole = $_SESSION['role'];

// Handle role updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_role'])) {
    $user_id = $_POST['user_id'];
    $new_role = $_POST['new_role'];
    
    $stmt = $conn->prepare("UPDATE users SET role = ? WHERE user_id = ?");
    $stmt->bind_param("si", $new_role, $user_id);
    
    if ($stmt->execute()) {
        $success_message = "User role updated successfully!";
    } else {
        $error_message = "Error updating user role.";
    }
}

// Handle user deletion
if (isset($_GET['delete'])) {
    $user_id = $_GET['delete'];
    
    // First delete related records
    $conn->query("DELETE FROM activity_logs WHERE user_id = $user_id");
    $conn->query("DELETE FROM students WHERE user_id = $user_id");
    
    // Then delete the user
    $stmt = $conn->prepare("DELETE FROM users WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    
    if ($stmt->execute()) {
        $success_message = "User deleted successfully!";
    } else {
        $error_message = "Error deleting user.";
    }
}

// Get all users
$query = "SELECT * FROM users WHERE role != 'Client' ORDER BY created_at DESC";
$result = $conn->query($query);
$users = [];
while ($row = $result->fetch_assoc()) {
    $users[] = $row;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PCTracked: User Management</title>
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
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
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

        .user-info {
            color: #666;
            font-size: 0.9rem;
        }

        .content-card {
            background-color: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }

        .alert {
            padding: 15px;
            border-radius: 4px;
            margin-bottom: 20px;
        }

        .alert-success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .alert-danger {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .table-responsive {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }

        th {
            background-color: #f8f9fa;
            color: #333;
            font-weight: 600;
        }

        tr:hover {
            background-color: #f8f9fa;
        }

        .role-badge {
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 0.85rem;
            font-weight: 600;
        }

        .role-admin {
            background-color: #cce5ff;
            color: #004085;
        }

        .role-educator {
            background-color: #d4edda;
            color: #155724;
        }

        .role-student {
            background-color: #fff3cd;
            color: #856404;
        }

        .role-superadmin {
            background-color: #f8d7da;
            color: #721c24;
        }

        .role-client {
            background-color: #e2e3e5;
            color: #383d41;
        }

        .action-btn {
            color: #dc3545;
            text-decoration: none;
            padding: 6px 12px;
            border-radius: 4px;
            transition: background-color 0.3s ease;
        }

        .action-btn:hover {
            background-color: #f8d7da;
        }

        .btn {
            background-color: #45a049;
            color: white;
            padding: 8px 16px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 0.9rem;
            transition: background-color 0.3s ease;
        }

        .btn:hover {
            background-color: #3d8b40;
        }

        .form-group {
            margin-bottom: 15px;
        }

        .form-group label {
            display: block;
            margin-bottom: 5px;
            color: #333;
            font-weight: 600;
        }

        .form-group select {
            width: 100%;
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 0.9rem;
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
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <!-- Profile Section -->
        <div class="profile-section">
            <img src="../admin.jpg" alt="Super Admin Profile" class="profile-image">
            <h3 class="admin-name"><?php echo htmlspecialchars($userName); ?></h3>
            <p class="admin-role"><?php echo htmlspecialchars($userRole); ?></p>
            <p class="admin-email">
                <i class="fas fa-envelope"></i> <?php echo htmlspecialchars($userEmail); ?>
            </p>
        </div>

        <!-- Navigation Links -->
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
            <h1 class="title">User Management</h1>
            <p class="user-info">Manage user accounts and roles</p>
        </div>

        <?php if (isset($success_message)): ?>
            <div class="alert alert-success">
                <?php echo $success_message; ?>
            </div>
        <?php endif; ?>

        <?php if (isset($error_message)): ?>
            <div class="alert alert-danger">
                <?php echo $error_message; ?>
            </div>
        <?php endif; ?>

        <div class="content-card">
            <h2>User List</h2>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Username</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Created At</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $user): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($user['username']); ?></td>
                                <td><?php echo htmlspecialchars($user['email']); ?></td>
                                <td>
                                    <span class="role-badge role-<?php echo strtolower($user['role']); ?>">
                                        <?php echo htmlspecialchars($user['role']); ?>
                                    </span>
                                </td>
                                <td><?php echo date('Y-m-d H:i:s', strtotime($user['created_at'])); ?></td>
                                <td>
                                    <?php if ($user['role'] !== 'SuperAdmin'): ?>
                                        <form method="POST" style="display: inline-block; margin-right: 10px;">
                                            <input type="hidden" name="user_id" value="<?php echo $user['user_id']; ?>">
                                            <div class="form-group" style="margin: 0;">
                                                <select name="new_role" onchange="this.form.submit()" style="width: auto;">
                                                    <option value="">Change Role</option>
                                                    <option value="Admin">Admin</option>
                                                    <option value="Educator">Educator</option>
                                                </select>
                                            </div>
                                            <input type="hidden" name="update_role" value="1">
                                        </form>
                                        <a href="?delete=<?php echo $user['user_id']; ?>" class="action-btn" 
                                           onclick="return confirm('Are you sure you want to delete this user?')">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html> 