<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'Educator') {
    header("Location: ../index.php");
    exit();
}

include '../dbConnection.php';

$userEmail = isset($_SESSION['email']) ? $_SESSION['email'] : 'educator@example.com';
$userName = isset($_SESSION['name']) ? $_SESSION['name'] : $_SESSION['username'];
$userRole = $_SESSION['role'];

// Define courses with their full names and file paths
$courses = [
    'Grade 7' => [
        'name' => 'Grade 7',
        'file' => 'gr7_students.php'
    ],
    'Grade 8' => [
        'name' => 'Grade 8',
        'file' => 'gr8_students.php'
    ],
    'Grade 9' => [
        'name' => 'Grade 9',
        'file' => 'gr9_students.php'
    ],
    'Grade 10' => [
        'name' => 'Grade 10',
        'file' => 'gr10_students.php'
    ],
    'Grade 11' => [
        'name' => 'Grade 11',
        'file' => 'gr11_students.php'
    ],
    'Grade 12' => [
        'name' => 'Grade 12',
        'file' => 'gr12_students.php'
    ],
    'DIT' => [
        'name' => 'Diploma in Information Technology',
        'file' => 'dit_students.php'
    ],
    'DHRT' => [
        'name' => 'Diploma in Hotel and Restaurant Technology',
        'file' => 'dhrt_students.php'
    ],
    'DAET' => [
        'name' => 'Diploma in Automotive Engineering Technology',
        'file' => 'daet_students.php'
    ]
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student List</title>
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
            padding: 20px;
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

        .container {
            max-width: 1200px;
            margin: 0 auto;
        }

        .header {
            background-color: white;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        h2 {
            color: #333;
            font-size: 1.8rem;
            margin-bottom: 20px;
            text-align: left;
        }

        .courses-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }

        .course-card {
            background-color: white;
            padding: 25px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
            text-decoration: none;
            color: inherit;
            position: relative;
            overflow: hidden;
            border-left: 4px solid #45a049;
        }

        .course-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.2);
        }

        .course-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(45deg, rgba(69, 160, 73, 0.1), rgba(19, 238, 19, 0.1));
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .course-card:hover::before {
            opacity: 1;
        }

        .course-icon {
            font-size: 2.5rem;
            color: #45a049;
            margin-bottom: 15px;
        }

        .course-title {
            font-size: 1.4rem;
            color: #333;
            margin-bottom: 10px;
            font-weight: bold;
        }

        .course-code {
            color: #666;
            font-size: 1.1rem;
            margin-bottom: 15px;
        }

        .course-description {
            color: #666;
            font-size: 0.9rem;
            margin-bottom: 20px;
        }

        .view-students {
            color: #45a049;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: color 0.3s ease;
        }

        .course-card:hover .view-students {
            color: rgb(19, 238, 19);
        }

        .view-students i {
            transition: transform 0.3s ease;
        }

        .course-card:hover .view-students i {
            transform: translateX(5px);
        }

        .back-button {
            display: inline-block;
            background-color: #45a049;
            color: white;
            padding: 12px 24px;
            text-decoration: none;
            border-radius: 4px;
            transition: all 0.3s ease;
            margin-top: 20px;
        }

        .back-button:hover {
            background-color: rgb(19, 238, 19);
            transform: translateY(-2px);
        }

        @media (max-width: 768px) {
            .courses-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h2>Student List</h2>
        </div>

    <!-- Top Navigation Bar -->
    <nav class="top-navbar">
    <a href="../educatorDashboard.php" class="navbar-brand">
            <img src="../logo.jpg" alt="Philippine College of Technology" class="navbar-logo" width="48" height="48">
            <span class="navbar-brand-text">Philippine College of Technology</span>
        </a>
        <ul class="nav-links">
            <li>
                <a href="../educatorDashboard.php">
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
        </ul>
    </nav>

        <div class="courses-grid">
            <?php foreach ($courses as $code => $course): ?>
                <a href="<?php echo $course['file']; ?>" class="course-card">
                    <div class="course-icon">
                        <?php
                        switch ($code) {
                            case 'DIT':
                                echo '<i class="fas fa-laptop-code"></i>';
                                break;
                            case 'DHRT':
                                echo '<i class="fas fa-utensils"></i>';
                                break;
                            case 'DAET':
                                echo '<i class="fas fa-car"></i>';
                                break;
                        }
                        ?>
                    </div>
                    <div class="course-title"><?php echo htmlspecialchars($course['name']); ?></div>
                    <div class="course-code"><?php echo $code; ?></div>
                    <div class="course-description">
                        <?php
                        switch ($code) {
                            case 'DIT':
                                echo 'View and manage students enrolled in Information Technology.';
                                break;
                            case 'DHRT':
                                echo 'View and manage students enrolled in Hotel and Restaurant Technology.';
                                break;
                            case 'DAET':
                                echo 'View and manage students enrolled in Automotive Engineering Technology.';
                                break;
                        }
                        ?>
                    </div>
                    <div class="view-students">
                        View Students <i class="fas fa-arrow-right"></i>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>

        <div class="actions">
            <a href="../educatorDashboard.php" class="back-button">
                <i class="fas fa-arrow-left"></i>
                Back to Dashboard
            </a>
        </div>
    </div>
</body>
</html>