<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'Admin') {
    header("Location: index.php");
    exit();
}

include 'dbConnection.php';

$userEmail = isset($_SESSION['email']) ? $_SESSION['email'] : 'admin@example.com';
$userName = isset($_SESSION['name']) ? $_SESSION['name'] : $_SESSION['username'];
$userRole = $_SESSION['role'];

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'add') {
            $subject_name = trim($_POST['subject_name']);
            $course = $_POST['course'];

            if (!empty($subject_name) && !empty($course)) {
                $stmt = $conn->prepare("INSERT INTO Subjects (name, course) VALUES (?, ?)");
                $stmt->bind_param("ss", $subject_name, $course);

                if ($stmt->execute()) {
                    $message = "Subject '$subject_name' added successfully to $course!";
                    $message_type = "success";
                } else {
                    $message = "Error: " . $stmt->error;
                    $message_type = "error";
                }
                $stmt->close();
            } else {
                $message = "Subject name and course cannot be empty.";
                $message_type = "error";
            }
        } elseif ($_POST['action'] === 'delete' && isset($_POST['subject_id'])) {
            $subject_id = $_POST['subject_id'];
            $stmt = $conn->prepare("DELETE FROM Subjects WHERE subject_id = ?");
            $stmt->bind_param("i", $subject_id);
            
            if ($stmt->execute()) {
                $message = "Subject deleted successfully!";
                $message_type = "success";
            } else {
                $message = "Error deleting subject: " . $stmt->error;
                $message_type = "error";
            }
            $stmt->close();
        }
    }
}

// Fetch existing subjects grouped by course
$subjects_query = "SELECT * FROM Subjects ORDER BY course, name";
$subjects_result = $conn->query($subjects_query);

$subjects_by_course = [
    'DIT' => [],
    'DHRT' => [],
    'DAET' => [],
    'Grade 7' => [],
    'Grade 8' => [],
    'Grade 9' => [],
    'Grade 10' => [],
    'Grade 11' => [],
    'Grade 12' => [],
    'BSA' => [],
    'BSBA' => [],
    'EDUC' => [],
    'BSHM' => [],
    'BSTM' => [],
    'ICT' => [],
    'PARAMED' => []
];

if ($subjects_result) {
    while ($row = $subjects_result->fetch_assoc()) {
        $subjects_by_course[$row['course']][] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PCTracked: Manage Subjects</title>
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

        .form-container {
            background-color: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            max-width: 500px;
            margin: 0 auto 30px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #555;
            font-weight: bold;
        }

        .form-group input,
        .form-group select {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 1rem;
            transition: border-color 0.3s ease;
        }

        .form-group input:focus,
        .form-group select:focus {
            border-color: #45a049;
            outline: none;
        }

        .submit-btn {
            background-color: #45a049;
            color: white;
            padding: 12px 20px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            width: 100%;
            font-size: 1rem;
            transition: all 0.3s ease;
        }

        .submit-btn:hover {
            background-color: rgb(19, 238, 19);
            transform: translateY(-2px);
        }

        .message {
            text-align: center;
            margin: 20px 0;
            padding: 10px;
            border-radius: 4px;
            font-weight: bold;
        }

        .message.success {
            background-color: rgba(69, 160, 73, 0.1);
            color: #45a049;
        }

        .message.error {
            background-color: rgba(255, 0, 0, 0.1);
            color: #ff0000;
        }

        .subjects-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-top: 30px;
        }

        .category-section {
            margin-top: 35px;
        }

        .category-title {
            font-size: 1.6rem;
            color: #333;
            margin-bottom: 15px;
            border-bottom: 2px solid #45a049;
            padding-bottom: 10px;
        }

        .course-subjects {
            background-color: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .course-title {
            color: #333;
            font-size: 1.4rem;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 2px solid #45a049;
        }

        .subject-list {
            list-style: none;
        }

        .subject-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px;
            border-bottom: 1px solid #eee;
        }

        .subject-item:last-child {
            border-bottom: none;
        }

        .delete-btn {
            background-color: #dc3545;
            color: white;
            border: none;
            padding: 5px 10px;
            border-radius: 4px;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .delete-btn:hover {
            background-color: #c82333;
        }

        .no-subjects {
            color: #666;
            font-style: italic;
            text-align: center;
            padding: 20px;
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
                    <i class="fas fa-book"></i>
                    <span>Manage Subjects</span>
                </a>
            </li>
            <li>
                <a href="addhighschool.php">
                    <i class="fas fa-book"></i>
                    <span>Add High School Student</span>
                </a>
            </li>
            <li>
                <a href="addStudent.php">
                    <i class="fas fa-book"></i>
                    <span>Add Diploma Student</span>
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

    <div class="main-content">
        <div class="dashboard-header">
            <h1 class="title">Manage Subjects</h1>
            <div class="user-info">
                <p>Welcome, <?php echo htmlspecialchars($userName); ?>!</p>
            </div>
        </div>

        <?php if (isset($message)): ?>
            <div class="message <?php echo $message_type; ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <div class="form-container">
            <h2>Add New Subject</h2>
            <form method="POST" action="">
                <input type="hidden" name="action" value="add">
                <div class="form-group">
                    <label for="subject_name">Subject Name:</label>
                    <input type="text" id="subject_name" name="subject_name" required>
                </div>
                <div class="form-group">
                    <label for="course">Course:</label>
                    <select id="course" name="course" required>
                        <option value="">Select Course</option>
                        <optgroup label="High School">
                            <option value="Grade 7">Grade 7</option>
                            <option value="Grade 8">Grade 8</option>
                            <option value="Grade 9">Grade 9</option>
                            <option value="Grade 10">Grade 10</option>
                            <option value="Grade 11">Grade 11</option>
                            <option value="Grade 12">Grade 12</option>
                        </optgroup>
                        <optgroup label="Diploma">
                            <option value="DIT">DIT</option>
                            <option value="DHRT">DHRT</option>
                            <option value="DAET">DAET</option>
                        </optgroup>
                        <optgroup label="Programs/Courses">
                            <option value="BSA">BSA</option>
                            <option value="BSBA">BSBA</option>
                            <option value="EDUC">EDUC</option>
                            <option value="BSHM">BSHM</option>
                            <option value="BSTM">BSTM</option>
                            <option value="ICT">ICT</option>
                            <option value="PARAMED">PARAMED</option>
                        </optgroup>
                    </select>
                </div>
                <button type="submit" class="submit-btn">Add Subject</button>
            </form>
        </div>

        <?php
            $highschool_courses = ['Grade 7', 'Grade 8', 'Grade 9', 'Grade 10', 'Grade 11', 'Grade 12'];
            $diploma_courses = ['DIT', 'DHRT', 'DAET'];
            $program_courses = ['BSA', 'BSBA', 'EDUC', 'BSHM', 'BSTM', 'ICT', 'PARAMED'];
        ?>

        <div class="category-section">
            <h2 class="category-title">High School</h2>
            <div class="subjects-container">
                <?php foreach ($highschool_courses as $course): ?>
                    <?php $subjects = $subjects_by_course[$course] ?? []; ?>
                    <div class="course-subjects">
                        <h3 class="course-title"><?php echo $course; ?> Subjects</h3>
                        <?php if (empty($subjects)): ?>
                            <p class="no-subjects">No subjects added yet</p>
                        <?php else: ?>
                            <ul class="subject-list">
                                <?php foreach ($subjects as $subject): ?>
                                    <li class="subject-item">
                                        <span><?php echo htmlspecialchars($subject['name']); ?></span>
                                        <form method="POST" action="" style="display: inline;">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="subject_id" value="<?php echo $subject['subject_id']; ?>">
                                            <button type="submit" class="delete-btn" onclick="return confirm('Are you sure you want to delete this subject?')">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="category-section">
            <h2 class="category-title">Diploma</h2>
            <div class="subjects-container">
                <?php foreach ($diploma_courses as $course): ?>
                    <?php $subjects = $subjects_by_course[$course] ?? []; ?>
                    <div class="course-subjects">
                        <h3 class="course-title"><?php echo $course; ?> Subjects</h3>
                        <?php if (empty($subjects)): ?>
                            <p class="no-subjects">No subjects added yet</p>
                        <?php else: ?>
                            <ul class="subject-list">
                                <?php foreach ($subjects as $subject): ?>
                                    <li class="subject-item">
                                        <span><?php echo htmlspecialchars($subject['name']); ?></span>
                                        <form method="POST" action="" style="display: inline;">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="subject_id" value="<?php echo $subject['subject_id']; ?>">
                                            <button type="submit" class="delete-btn" onclick="return confirm('Are you sure you want to delete this subject?')">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="category-section">
            <h2 class="category-title">Programs/Courses</h2>
            <div class="subjects-container">
                <?php foreach ($program_courses as $course): ?>
                    <?php $subjects = $subjects_by_course[$course] ?? []; ?>
                    <div class="course-subjects">
                        <h3 class="course-title"><?php echo $course; ?> Subjects</h3>
                        <?php if (empty($subjects)): ?>
                            <p class="no-subjects">No subjects added yet</p>
                        <?php else: ?>
                            <ul class="subject-list">
                                <?php foreach ($subjects as $subject): ?>
                                    <li class="subject-item">
                                        <span><?php echo htmlspecialchars($subject['name']); ?></span>
                                        <form method="POST" action="" style="display: inline;">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="subject_id" value="<?php echo $subject['subject_id']; ?>">
                                            <button type="submit" class="delete-btn" onclick="return confirm('Are you sure you want to delete this subject?')">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</body>
</html> 