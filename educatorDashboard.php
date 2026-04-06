<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'Educator') {
    header("Location: index.php");
    exit();
}

include 'dbConnection.php';

$userEmail = isset($_SESSION['email']) ? $_SESSION['email'] : 'educator@example.com';
$userName = isset($_SESSION['name']) ? $_SESSION['name'] : $_SESSION['username'];
$userRole = $_SESSION['role'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PCTracked: Educator Dashboard</title>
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


        .top-navbar {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            background-color: #45a049;
            color: white;
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            z-index: 1000;
            border-bottom: 3px solid rgb(19, 238, 19);
        }

        .navbar-brand {
            display: flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
            color: #fff;
            min-width: 0;
            flex-shrink: 1;
            margin-right: 12px;
        }

        .navbar-logo {
            width: 48px;
            height: 48px;
            object-fit: contain;
            border-radius: 50%;
            border: 2px solid rgb(19, 238, 19);
            background: #fff;
            flex-shrink: 0;
        }

        .navbar-brand-text {
            font-size: clamp(0.8rem, 2.2vw, 1.15rem);
            font-weight: bold;
            line-height: 1.25;
            white-space: normal;
        }


        .nav-links {
            display: flex;
            gap: 20px;
            list-style: none;
        }

        .nav-links a {
            color: white;
            text-decoration: none;
            padding: 8px 15px;
            border-radius: 5px;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .nav-links a:hover {
            background-color: rgb(19, 238, 19);
            transform: translateY(-2px);
        }

        .nav-links i {
            font-size: 1.1rem;
        }

        @media (max-width: 768px) {
            .top-navbar {
                padding: 15px;
                flex-wrap: wrap;
                row-gap: 10px;
            }

            .navbar-logo {
                width: 40px;
                height: 40px;
            }

            .navbar-brand {
                flex: 1 1 auto;
                min-width: 0;
            }

            .nav-links {
                gap: 10px;
                flex: 1 1 100%;
                justify-content: flex-end;
            }

            .nav-links a span {
                display: none;
            }

            .nav-links a {
                padding: 8px;
            }

            .dashboard-cards {
                grid-template-columns: 1fr;
            }
        }    

        .main-content {
            margin-top: 80px;
            padding: 20px;
        }

        .dashboard-header {
            background-color: white;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            border-left: 4px solid #45a049;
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

        .dashboard-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }

        .card {
            background-color: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
            border-left: 4px solid #45a049;
        }

        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.2);
        }

        .card h3 {
            color: #333;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .card h3 i {
            color: #45a049;
        }

        .card p {
            color: #666;
            margin-bottom: 15px;
        }

        .card a {
            color: #45a049;
            text-decoration: none;
            font-weight: bold;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            transition: color 0.3s ease;
        }

        .card a:hover {
            color: rgb(19, 238, 19);
        }

        .card a i {
            transition: transform 0.3s ease;
        }

        .card a:hover i {
            transform: translateX(5px);
        }

        @media (max-width: 768px) {
            .top-navbar {
                padding: 15px;
            }

            .nav-links {
                gap: 10px;
            }

            .nav-links a span {
                display: none;
            }

            .nav-links a {
                padding: 8px;
            }

            .dashboard-cards {
                grid-template-columns: 1fr;
            }
        }

        .datetime-display {
            color: white;
            padding: 8px 15px;
            border-radius: 5px;
            display: flex;
            align-items: center;
            gap: 8px;
            background-color: rgba(255, 255, 255, 0.1);
        }

        .datetime-display i {
            color: rgb(19, 238, 19);
        }

        #current-datetime {
            font-size: 0.9rem;
            font-weight: 500;
        }
    </style>
</head>
<body>
    <!-- Top Navigation Bar -->
    <nav class="top-navbar">
    <a href="educatorDashboard.php" class="navbar-brand">
            <img src="logo.jpg" alt="Philippine College of Technology" class="navbar-logo" width="48" height="48">
            <span class="navbar-brand-text">Philippine College of Technology</span>
        </a>
        <ul class="nav-links">
            <li>
                <a href="educatorDashboard.php">
                    <i class="fas fa-home"></i>
                    <span>Home</span>
                </a>
            </li>
            <li>
                <a href="Educator/studentList.php">
                    <i class="fas fa-users"></i>
                    <span>Students List</span>
                </a>
            </li>
            <li>
                <a href="logout.php">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Logout</span>
                </a>
            </li>            
            <li class="datetime-display">
                <i class="fas fa-clock"></i>
                <span id="current-datetime"></span>
            </li>
        </ul>
    </nav>

    <!-- Main Content -->
    <div class="main-content">
        <div class="dashboard-header">
            <h1 class="title">Educator Dashboard</h1>
            <div class="user-info">
                <p>Welcome, <?php echo htmlspecialchars($userName); ?>!</p>
                <p><small>Logged in as: <?php echo htmlspecialchars($userEmail); ?></small></p>
            </div>
        </div>

        <div class="dashboard-cards">
            
            <div class="card">
                <h3><i class="fas fa-graduation-cap"></i> Senior/High School Grade Management</h3>
                <p>Add and update student grades for Senior/High Schoo students.</p>
                <a href="Educator/gradeshs.php">Manage Grades <i class="fas fa-arrow-right"></i></a>
            </div>

            <div class="card">
                <h3><i class="fas fa-graduation-cap"></i>Diploma Grade Management</h3>
                <p>Add and update student grades for Diploma courses.</p>
                <a href="Educator/grades.php">Manage Grades <i class="fas fa-arrow-right"></i></a>
            </div>

            <div class="card">
                <h3><i class="fas fa-users"></i> Programs Grade Management</h3>
                <p>View and manage your students' information and progress.</p>
                <a href="Educator/studentList.php">View Students <i class="fas fa-arrow-right"></i></a>
            </div>

        </div>
    </div>

    <script>
        function updateDateTime() {
            const now = new Date();
            const options = {
                weekday: 'long',
                year: 'numeric',
                month: 'long',
                day: 'numeric',
                hour: 'numeric',
                minute: 'numeric',
                second: 'numeric',
                hour12: true,
                timeZone: 'Asia/Manila'
            };
            document.getElementById('current-datetime').textContent = now.toLocaleString('en-US', options);
        }

        // Update immediately and then every second
        updateDateTime();
        setInterval(updateDateTime, 1000);
    </script>
</body>
</html>
