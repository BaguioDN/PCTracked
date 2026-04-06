<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'Admin') {
    header("Location: index.php");
    exit();
}

include 'dbConnection.php';

$message = '';
$error = '';

// Get user details from session
$userEmail = isset($_SESSION['email']) ? $_SESSION['email'] : 'educator@example.com';
$userName = isset($_SESSION['name']) ? $_SESSION['name'] : $_SESSION['username'];
$userRole = $_SESSION['role'];

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $last_name = trim($_POST['last_name']);
    $first_name = trim($_POST['first_name']);
    $middle_name = trim($_POST['middle_name']);
    $birthdate = $_POST['birthdate'];
    $gender = $_POST['gender'];
    $address = trim($_POST['address']);
    $mobile_number = trim($_POST['mobile_number']);
    $course = $_POST['course'];
    $year_level = $_POST['year_level'];
    $email = $_POST['email'];

    // Validate inputs
    if (empty($last_name) || empty($first_name) || empty($birthdate) || empty($gender) || 
        empty($address) || empty($mobile_number) || empty($course) || empty($year_level) || empty($email)) {
        $error = "All required fields must be filled out";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address";
    } elseif (!in_array($course, ['DIT', 'DHRT', 'DAET'])) {
        $error = "Invalid course selection";
    } elseif (!in_array($year_level, ['1', '2', '3'])) {
        $error = "Invalid year level";
    } else {
        // Check if email already exists
        $check_email = $conn->prepare("SELECT student_id FROM students WHERE email = ?");
        $check_email->bind_param("s", $email);
        $check_email->execute();
        $result = $check_email->get_result();
        
        if ($result->num_rows > 0) {
            $error = "This email address is already registered";
        } else {
            // Insert new student
            $stmt = $conn->prepare("INSERT INTO students (last_name, first_name, middle_name, birthdate, gender, address, mobile_number, email, course, year_level) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("sssssssssi", $last_name, $first_name, $middle_name, $birthdate, $gender, $address, $mobile_number, $email, $course, $year_level);

            if ($stmt->execute()) {
                $message = "Student added successfully!";
                // Clear form data after successful submission
                $last_name = $first_name = $middle_name = $birthdate = $gender = $address = $mobile_number = $course = $year_level = $email = '';
            } else {
                $error = "Error adding student: " . $stmt->error;
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PCTracked: Add Student</title>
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

        .educator-name {
            font-size: 1.2rem;
            margin-bottom: 5px;
            color: white;
            font-weight: bold;
        }

        .educator-role {
            font-size: 0.9rem;
            color: rgba(255, 255, 255, 0.8);
            margin-bottom: 10px;
        }

        .educator-email {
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

        .form-container {
            background-color: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .form-title {
            font-size: 1.8rem;
            color: #333;
            margin-bottom: 20px;
            text-align: center;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #333;
            font-weight: 500;
            font-size: 0.95rem;
        }

        .form-group input[type="text"],
        .form-group input[type="email"],
        .form-group input[type="tel"],
        .form-group input[type="date"],
        .form-group textarea,
        .form-group select {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e1e1e1;
            border-radius: 8px;
            font-size: 1rem;
            color: #333;
            background-color: #fff;
            transition: all 0.3s ease;
            box-shadow: 0 2px 4px rgba(0,0,0,0.02);
        }

        .form-group input[type="text"]:focus,
        .form-group input[type="email"]:focus,
        .form-group input[type="tel"]:focus,
        .form-group input[type="date"]:focus,
        .form-group textarea:focus,
        .form-group select:focus {
            border-color: #45a049;
            outline: none;
            box-shadow: 0 0 0 3px rgba(69, 160, 73, 0.1);
        }

        .form-group input[type="text"]::placeholder,
        .form-group input[type="email"]::placeholder,
        .form-group input[type="tel"]::placeholder {
            color: #999;
        }

        .form-group textarea {
            min-height: 120px;
            resize: vertical;
            line-height: 1.5;
        }

        .form-group select {
            appearance: none;
            background-image: url("data:image/svg+xml;charset=UTF-8,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='currentColor' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3e%3cpolyline points='6 9 12 15 18 9'%3e%3c/polyline%3e%3c/svg%3e");
            background-repeat: no-repeat;
            background-position: right 15px center;
            background-size: 15px;
            padding-right: 40px;
        }

        .form-group select:focus {
            background-image: url("data:image/svg+xml;charset=UTF-8,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%2345a049' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3e%3cpolyline points='6 9 12 15 18 9'%3e%3c/polyline%3e%3c/svg%3e");
        }

        .form-group input[type="date"] {
            position: relative;
        }

        .form-group input[type="date"]::-webkit-calendar-picker-indicator {
            background: transparent;
            bottom: 0;
            color: transparent;
            cursor: pointer;
            height: auto;
            left: 0;
            position: absolute;
            right: 0;
            top: 0;
            width: auto;
        }

        .form-group input[type="date"]::-webkit-inner-spin-button,
        .form-group input[type="date"]::-webkit-clear-button {
            display: none;
        }

        .form-group input[type="date"]:focus {
            border-color: #45a049;
        }

        .form-row {
            display: flex;
            gap: 20px;
            margin-bottom: 20px;
        }

        .form-row .form-group {
            flex: 1;
            margin-bottom: 0;
        }

        .submit-btn {
            background-color: #45a049;
            color: white;
            padding: 14px 24px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            width: 100%;
            font-size: 1.1rem;
            font-weight: 500;
            transition: all 0.3s ease;
            margin-top: 10px;
            box-shadow: 0 2px 4px rgba(69, 160, 73, 0.2);
        }

        .submit-btn:hover {
            background-color: #3d8b40;
            transform: translateY(-1px);
            box-shadow: 0 4px 6px rgba(69, 160, 73, 0.3);
        }

        .submit-btn:active {
            transform: translateY(0);
            box-shadow: 0 2px 4px rgba(69, 160, 73, 0.2);
        }

        .message {
            padding: 15px 20px;
            margin-bottom: 25px;
            border-radius: 8px;
            text-align: center;
            font-weight: 500;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .message.success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .message.error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        @media (max-width: 768px) {
            .sidebar {
                width: 70px;
                padding: 15px 10px;
            }
            
            .profile-section, .educator-name, .educator-role, .educator-email {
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

            .form-row {
                flex-direction: column;
                gap: 15px;
            }

            .form-group input[type="text"],
            .form-group input[type="email"],
            .form-group input[type="tel"],
            .form-group input[type="date"],
            .form-group textarea,
            .form-group select {
                padding: 10px 12px;
                font-size: 0.95rem;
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

    <!-- Main Content -->
    <div class="main-content">
        <div class="dashboard-header">
            <h1 class="title">Add New Student</h1>
            <div class="user-info">
                <p>Welcome, <?php echo htmlspecialchars($userName); ?>!</p>
                <p><small>Add new Diploma student</small></p>
            </div>
        </div>

        <div class="form-container">
            <?php if ($message): ?>
                <div class="message success"><?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="message error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="form-row">
                    <div class="form-group">
                        <label for="last_name">Last Name *</label>
                        <input type="text" id="last_name" name="last_name" value="<?php echo isset($last_name) ? htmlspecialchars($last_name) : ''; ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="first_name">First Name *</label>
                        <input type="text" id="first_name" name="first_name" value="<?php echo isset($first_name) ? htmlspecialchars($first_name) : ''; ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="middle_name">Middle Name</label>
                        <input type="text" id="middle_name" name="middle_name" value="<?php echo isset($middle_name) ? htmlspecialchars($middle_name) : ''; ?>">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="birthdate">Birthdate *</label>
                        <input type="date" id="birthdate" name="birthdate" value="<?php echo isset($birthdate) ? htmlspecialchars($birthdate) : ''; ?>" required>
                        <div id="age_display" style="margin-top: 5px; color: #666; font-size: 0.9em;"></div>
                    </div>

                    <div class="form-group">
                        <label for="gender">Gender *</label>
                        <select id="gender" name="gender" required>
                            <option value="">Select Gender</option>
                            <option value="Male" <?php echo (isset($gender) && $gender === 'Male') ? 'selected' : ''; ?>>Male</option>
                            <option value="Female" <?php echo (isset($gender) && $gender === 'Female') ? 'selected' : ''; ?>>Female</option>
                            <option value="Other" <?php echo (isset($gender) && $gender === 'Other') ? 'selected' : ''; ?>>Other</option>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label for="address">Address *</label>
                    <textarea id="address" name="address" required><?php echo isset($address) ? htmlspecialchars($address) : ''; ?></textarea>
                </div>

                <div class="form-group">
                    <label for="mobile_number">Mobile Number *</label>
                    <input type="tel" id="mobile_number" name="mobile_number" value="<?php echo isset($mobile_number) ? htmlspecialchars($mobile_number) : ''; ?>" required>
                </div>

                <div class="form-group">
                    <label for="email">Email Address *</label>
                    <input type="email" id="email" name="email" 
                           value="<?php echo isset($email) ? htmlspecialchars($email) : ''; ?>"
                           required 
                           pattern="[a-z0-9._%+-]+@[a-z0-9.-]+\.[a-z]{2,}$"
                           title="Please enter a valid email address">
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="course">Course *</label>
                        <select id="course" name="course" required>
                            <option value="">Select Course</option>
                            <option value="DIT" <?php echo (isset($course) && $course === 'DIT') ? 'selected' : ''; ?>>Diploma in Information Technology</option>
                            <option value="DHRT" <?php echo (isset($course) && $course === 'DHRT') ? 'selected' : ''; ?>>Diploma in Hotel and Restaurant Technology</option>
                            <option value="DAET" <?php echo (isset($course) && $course === 'DAET') ? 'selected' : ''; ?>>Diploma in Automotive Engineering Technology</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="year_level">Year Level *</label>
                        <select id="year_level" name="year_level" required>
                            <option value="">Select Year Level</option>
                            <option value="1" <?php echo (isset($year_level) && $year_level === '1') ? 'selected' : ''; ?>>First Year</option>
                            <option value="2" <?php echo (isset($year_level) && $year_level === '2') ? 'selected' : ''; ?>>Second Year</option>
                            <option value="3" <?php echo (isset($year_level) && $year_level === '3') ? 'selected' : ''; ?>>Third Year</option>
                        </select>
                    </div>
                </div>

                <button type="submit" class="submit-btn">Add Student</button>
            </form>
        </div>
    </div>

    <script>
        // Auto-calculate age when birthdate changes
        document.getElementById('birthdate').addEventListener('change', function() {
            const birthdate = new Date(this.value);
            const today = new Date();
            let age = today.getFullYear() - birthdate.getFullYear();
            const monthDiff = today.getMonth() - birthdate.getMonth();
            
            if (monthDiff < 0 || (monthDiff === 0 && today.getDate() < birthdate.getDate())) {
                age--;
            }
            
            // Display the age
            const ageDisplay = document.getElementById('age_display');
            if (ageDisplay) {
                ageDisplay.textContent = `Age: ${age} years old`;
            }
        });
    </script>
</body>
</html>