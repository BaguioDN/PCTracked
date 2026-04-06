<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'Admin') {
    header("Location: index.php");
    exit();
}

$userEmail = isset($_SESSION['email']) ? $_SESSION['email'] : 'admin@example.com';
$userName = isset($_SESSION['name']) ? $_SESSION['name'] : $_SESSION['username'];
$userRole = $_SESSION['role'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PCTracked: Course List</title>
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

        a {
            text-decoration: none;
            color: inherit;
        }

        .h2-head{
            background-color: white;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            margin-top: 20px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            text-align: center;
            justify-content: center;
            align-items: center;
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

        .diploma-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }
        .course-container {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin-top: 20px;
            text-align: center;
            justify-content: center;
            align-items: center;
        }
        .grade-container {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin-top: 20px;
            text-align: center;
            justify-content: center;
            align-items: center;
        }

        .course-card {
            background-color: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            display: flex;
            align-items: center;
            gap: 15px;
            cursor: pointer;
            transition: all 0.3s ease;
            color: #333;
        }

        .course-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.2);
            background-color: #f8f9fa;
        }

        .course-icon {
            width: 50px;
            height: 50px;
            border-radius: 10px;
            background-color: #45a049;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.5rem;
            transition: all 0.3s ease;
        }

        .course-card:hover .course-icon {
            background-color: rgb(19, 238, 19);
            transform: scale(1.1);
        }

        .course-info {
            flex: 1;
        }

        .course-info h3 {
            font-size: 1.2rem;
            color: #333;
            margin-bottom: 5px;
        }

        #studentadd {
            text-align: center;
            margin-top: 30px;
        }

        #studentadd a {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 12px 24px;
            background-color: #45a049;
            color: white;
            border-radius: 5px;
            transition: all 0.3s ease;
            font-weight: 500;
        }

        #studentadd a:hover {
            background-color: rgb(19, 238, 19);
            transform: translateY(-2px);
        }

        #studentadd i {
            font-size: 1.1rem;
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

            .course-container {
                grid-template-columns: 1fr;
            }

            .course-info h3 {
                font-size: 1.1rem;
            }
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <!-- Profile Section -->
        <div class="profile-section">
            <img src="admin.jpg" alt="Admin Profile" class="profile-image">
            <h3 class="admin-name"><?php echo htmlspecialchars($userName); ?></h3>
            <p class="admin-role"><?php echo htmlspecialchars($userRole); ?></p>
            <p class="admin-email">
                <i class="fas fa-envelope"></i> <?php echo htmlspecialchars($userEmail); ?>
            </p>
        </div>

        <!-- Navigation Links -->
        <ul class="nav-links">
            <li>
                <a href="adminDB.php">
                    <i class="fas fa-home"></i>
                    <span>Dashboard</span>
                </a>
            </li>
            <li>
                <a href="studentList.php">
                    <i class="fas fa-users"></i>
                    <span>Students List</span>
                </a>
            </li>
            <li>
                <a href="manageSubjects.php">
                    <i class="fas fa-plus"></i>
                    <span>Add</span>
                </a>
            </li>
            <li>
                <a href="reports.php">
                    <i class="fas fa-chart-bar"></i>
                    <span>Reports</span>
                </a>
            </li>
            <li>
                <a href="settings.php">
                    <i class="fas fa-cog"></i>
                    <span>Settings</span>
                </a>
            </li>
            <li>
                <a href="logout.php">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Logout</span>
                </a>
            </li>
        </ul>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <div class="dashboard-header">
            <h1 class="title">PCT DIPLOMA COURSES, GRADE LEVELS, AND BS COURSES</h1>
            <div class="user-info">
                <p>Welcome, <?php echo htmlspecialchars($userName); ?>!</p>
                <p><small>Logged in as: <?php echo htmlspecialchars($userEmail); ?></small></p>
            </div>
        </div>

        <h2 class="h2-head">SENIOR/HIGH SCHOOL</h2>
        <div class="grade-container">
        <!-- Grade List Section -->
        <a href="gr7_students.php" class="course-card">
                <div class="course-icon">
                    <i class="fa-solid fa-7"></i>
                </div>
                <div class="course-info">
                    <h3>Grade 7</h3>
                </div>
            </a>
        <a href="gr8_students.php" class="course-card">
                <div class="course-icon">
                    <i class="fa-solid fa-8"></i>
                </div>
                <div class="course-info">
                    <h3>Grade 8</h3>
                </div>
            </a>
        <a href="gr9_students.php" class="course-card">
                <div class="course-icon">
                    <i class="fa-solid fa-9"></i>
                </div>
                <div class="course-info">
                    <h3>Grade 9</h3>
                </div>
            </a>
        <a href="gr10_students.php" class="course-card">
                <div class="course-icon">
                    <i class="fa-solid fa-1"></i><i class="fa-solid fa-0"></i>
                </div>
                <div class="course-info">
                    <h3>Grade 10</h3>
                </div>
            </a>
        <a href="gr11_students.php" class="course-card">
                <div class="course-icon">
                <i class="fa-solid fa-1"></i><i class="fa-solid fa-1"></i>
                </div>
                <div class="course-info">
                    <h3>Grade 11</h3>
                </div>
            </a>
        <a href="gr12_students.php" class="course-card">
                <div class="course-icon">
                <i class="fa-solid fa-1"></i><i class="fa-solid fa-2"></i>
                </div>
                <div class="course-info">
                    <h3>Grade 12</h3>
                </div>
            </a>
    </div>  

    <h2 class="h2-head">DIPLOMA</h2>
            <div class="diploma-container">
        <!-- Course List Section -->
            <a href="dit_students.php" class="course-card">
                <div class="course-icon">
                    <i class="fas fa-laptop-code"></i>
                </div>
                <div class="course-info">
                    <h3>Diploma in Information and Technology</h3>
                </div>
            </a>

            <a href="dhrt_students.php" class="course-card">
                <div class="course-icon">
                    <i class="fas fa-utensils"></i>
                </div>
                <div class="course-info">
                    <h3>Diploma in Hotel and Restaurant and Technology</h3>
                </div>
            </a>

            <a href="daet_students.php" class="course-card">
                <div class="course-icon">
                    <i class="fas fa-car"></i>
                </div>
                <div class="course-info">
                    <h3>Diploma in Automotive Engineering and Technology</h3>
                </div>
            </a>
        </div>

        <h2 class="h2-head">BACHELORS</h2>
            <div class="course-container">
        <!-- Course List Section -->
            <a href="dit_students.php" class="course-card">
                <div class="course-icon">
                    <i class="fas fa-laptop-code"></i>
                </div>
                <div class="course-info">
                    <h3>BSIT</h3>
                </div>
            </a>

            <a href="dhrt_students.php" class="course-card">
                <div class="course-icon">
                    <i class="fas fa-utensils"></i>
                </div>
                <div class="course-info">
                    <h3>BSHM</h3>
                </div>
            </a>

            <a href="daet_students.php" class="course-card">
                <div class="course-icon">
                    <i class="fas fa-car"></i>
                </div>
                <div class="course-info">
                    <h3>PARAMEDICAL</h3>
                </div>
            </a>

            <a href="daet_students.php" class="course-card">
                <div class="course-icon">
                    <i class="fas fa-car"></i>
                </div>
                <div class="course-info">
                    <h3>BUSINESS ADMINISTRATION</h3>
                </div>
            </a>

            <a href="daet_students.php" class="course-card">
                <div class="course-icon">
                    <i class="fas fa-car"></i>
                </div>
                <div class="course-info">
                    <h3>EDUCATION</h3>
                </div>
            </a>

        </div>

    </div>
</body>
</html>