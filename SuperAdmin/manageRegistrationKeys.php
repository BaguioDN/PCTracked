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

// Function to generate a secure registration key
function generateRegistrationKey() {
    return bin2hex(random_bytes(16));
}

// Handle key generation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['generate_key'])) {
    $key = generateRegistrationKey();
    $role = $_POST['role'];
    $created_by = $_SESSION['user_id'];
    
    $stmt = $conn->prepare("INSERT INTO registration_keys (registration_key, role, created_by) VALUES (?, ?, ?)");
    $stmt->bind_param("ssi", $key, $role, $created_by);
    
    if ($stmt->execute()) {
        $success_message = "Registration key generated successfully!";
    } else {
        $error_message = "Error generating registration key.";
    }
}

// Handle key deletion
if (isset($_GET['delete'])) {
    $key_id = $_GET['delete'];
    $stmt = $conn->prepare("DELETE FROM registration_keys WHERE key_id = ?");
    $stmt->bind_param("i", $key_id);
    
    if ($stmt->execute()) {
        $success_message = "Registration key deleted successfully!";
    } else {
        $error_message = "Error deleting registration key.";
    }
}

// Get all registration keys
$query = "SELECT rk.*, u.username as created_by_username 
          FROM registration_keys rk 
          LEFT JOIN users u ON rk.created_by = u.user_id 
          ORDER BY rk.created_at DESC";
$result = $conn->query($query);
$keys = [];
while ($row = $result->fetch_assoc()) {
    $keys[] = $row;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PCTracked: Manage Registration Keys</title>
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

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #333;
            font-weight: 600;
        }

        .form-group select {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 1rem;
        }

        .btn {
            background-color: #45a049;
            color: white;
            padding: 12px 24px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 1rem;
            transition: background-color 0.3s ease;
        }

        .btn:hover {
            background-color: #3d8b40;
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

        .status-badge {
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 0.85rem;
            font-weight: 600;
        }

        .status-active {
            background-color: #d4edda;
            color: #155724;
        }

        .status-used {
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
            <h1 class="title">Manage Registration Keys</h1>
            <p class="user-info">Generate and manage registration keys for new users</p>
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
            <h2>Generate New Key</h2>
            <form method="POST" action="">
                <div class="form-group">
                    <label for="role">Select Role:</label>
                    <select name="role" id="role" required>
                        <option value="Admin">Admin</option>
                        <option value="Educator">Educator</option>
                    </select>
                </div>
                <button type="submit" name="generate_key" class="btn">
                    <i class="fas fa-key"></i> Generate Key
                </button>
            </form>
        </div>

        <div class="content-card">
            <h2>Active Registration Keys</h2>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Key</th>
                            <th>Role</th>
                            <th>Created By</th>
                            <th>Created At</th>
                            <th>Status</th>
                            <th>Used At</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($keys as $key): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($key['registration_key']); ?></td>
                                <td><?php echo htmlspecialchars($key['role']); ?></td>
                                <td><?php echo htmlspecialchars($key['created_by_username'] ?? 'Unknown'); ?></td>
                                <td><?php echo date('Y-m-d H:i:s', strtotime($key['created_at'])); ?></td>
                                <td>
                                    <span class="status-badge <?php echo $key['is_used'] ? 'status-used' : 'status-active'; ?>">
                                        <?php echo $key['is_used'] ? 'Used' : 'Active'; ?>
                                    </span>
                                </td>
                                <td><?php echo $key['used_at'] ? date('Y-m-d H:i:s', strtotime($key['used_at'])) : 'N/A'; ?></td>
                                <td>
                                    <?php if (!$key['is_used']): ?>
                                        <a href="?delete=<?php echo $key['key_id']; ?>" class="action-btn" 
                                           onclick="return confirm('Are you sure you want to delete this key?')">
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