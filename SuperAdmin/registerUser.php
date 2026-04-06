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

// Fetch all subjects from database grouped by course (same courses as manageSubjects.php)
$course_display_order = [
    'Grade 7', 'Grade 8', 'Grade 9', 'Grade 10', 'Grade 11', 'Grade 12',
    'DIT', 'DHRT', 'DAET',
    'BSA', 'BSBA', 'EDUC', 'BSHM', 'BSTM', 'ICT', 'PARAMED',
];
$subjects_by_course = array_fill_keys($course_display_order, []);

$subjects_query = "SELECT * FROM Subjects ORDER BY course, name";
$subjects_result = $conn->query($subjects_query);

if ($subjects_result) {
    while ($row = $subjects_result->fetch_assoc()) {
        $c = $row['course'];
        if (!isset($subjects_by_course[$c])) {
            $subjects_by_course[$c] = [];
        }
        $subjects_by_course[$c][] = $row;
    }
}

$program_course_codes = ['BSA', 'BSBA', 'EDUC', 'BSHM', 'BSTM', 'ICT', 'PARAMED'];

// Check if form is submitted
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = $_POST['username'];
    $email = $_POST['email'];
    $password = $_POST['password'];
    $password_confirm = $_POST['password_confirm'] ?? '';
    $role = $_POST['role'];
    $registration_key = $_POST['registration_key'] ?? '';
    $selected_subjects = $_POST['subjects'] ?? [];

    // Validate the inputs
    $errors = [];

    if (empty($username)) {
        $errors[] = 'Username is required.';
    }
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Valid email is required.';
    }
    if (empty($password) || strlen($password) < 6) {
        $errors[] = 'Password should be at least 6 characters long.';
    }
    if (empty($password_confirm)) {
        $errors[] = 'Please confirm your password.';
    } elseif ($password !== $password_confirm) {
        $errors[] = 'Passwords do not match.';
    }

    // Validate registration key for Admin and Educator roles
    if ($role !== 'Student') {
        if (empty($registration_key)) {
            $errors[] = 'Registration key is required for Admin and Educator roles.';
        } else {
            // Check if the registration key is valid and unused
            $stmt = $conn->prepare("SELECT * FROM registration_keys WHERE registration_key = ? AND role = ? AND is_used = 0");
            $stmt->bind_param("ss", $registration_key, $role);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows === 0) {
                $errors[] = 'Invalid or already used registration key.';
            }
        }
    }

    // If no errors, hash the password and insert user into the database
    if (empty($errors)) {
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

        // Check if the username or email already exists
        $stmt = $conn->prepare("SELECT * FROM users WHERE username = ? OR email = ?");
        $stmt->bind_param("ss", $username, $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $errors[] = 'Username or Email already exists.';
        } else {
            try {
                $conn->begin_transaction();

                // Insert new user into the database
                $stmt = $conn->prepare("INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, ?)");
                $stmt->bind_param("ssss", $username, $email, $hashedPassword, $role);
                $stmt->execute();
                
                // Get the newly created user ID
                $new_user_id = $conn->insert_id;

                // If registration key was used, mark it as used
                if ($role !== 'Student') {
                    $stmt = $conn->prepare("DELETE FROM registration_keys WHERE registration_key = ?");
                    $stmt->bind_param("s", $registration_key);
                    $stmt->execute();
                }

                // If role is Educator, assign selected subjects
                if ($role === 'Educator' && !empty($selected_subjects)) {
                    // First, ensure the educator_subjects table exists
                    $create_table_sql = "CREATE TABLE IF NOT EXISTS educator_subjects (
                        assignment_id INT AUTO_INCREMENT PRIMARY KEY,
                        user_id INT NOT NULL,
                        subject_id INT NOT NULL,
                        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                        FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
                        FOREIGN KEY (subject_id) REFERENCES Subjects(subject_id) ON DELETE CASCADE,
                        UNIQUE KEY unique_educator_subject (user_id, subject_id)
                    )";
                    $conn->query($create_table_sql);
                    
                    // Insert subject assignments
                    $assign_stmt = $conn->prepare("INSERT INTO educator_subjects (user_id, subject_id) VALUES (?, ?)");
                    foreach ($selected_subjects as $subject_id) {
                        $subject_id = (int)$subject_id;
                        if ($subject_id > 0) {
                            $assign_stmt->bind_param("ii", $new_user_id, $subject_id);
                            $assign_stmt->execute();
                        }
                    }
                    $assign_stmt->close();
                }

                $conn->commit();
                $success_message = "User registered successfully!" . ($role === 'Educator' && !empty($selected_subjects) ? " " . count($selected_subjects) . " subject(s) assigned." : "");
            } catch (Exception $e) {
                $conn->rollback();
                $errors[] = 'An error occurred during registration. Please try again.';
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
    <title>PCTracked: Register New User</title>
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
            max-width: 600px;
            margin-left: auto;
            margin-right: auto;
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

        .form-group input,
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
            width: 100%;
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

        .subjects-container {
            display: none;
            margin-top: 20px;
            padding: 20px;
            background-color: #f8f9fa;
            border-radius: 8px;
            border: 2px solid #45a049;
        }

        .subjects-container.active {
            display: block;
        }

        .subjects-container h3 {
            color: #333;
            margin-bottom: 15px;
            font-size: 1.2rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .subjects-container h3 i {
            color: #45a049;
        }

        .subjects-search-bar {
            margin-bottom: 20px;
            position: relative;
        }

        .subjects-search-bar input {
            width: 100%;
            padding: 12px 15px;
            padding-left: 45px;
            border: 2px solid #e1e1e1;
            border-radius: 8px;
            font-size: 1rem;
            transition: all 0.3s ease;
        }

        .subjects-search-bar input:focus {
            border-color: #45a049;
            outline: none;
            box-shadow: 0 0 0 3px rgba(69, 160, 73, 0.1);
        }

        .subjects-search-bar i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #666;
        }

        .subjects-filter-bar {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }

        .filter-chip {
            padding: 8px 16px;
            background-color: white;
            border: 2px solid #e1e1e1;
            border-radius: 20px;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 0.9rem;
            font-weight: 500;
            color: #666;
        }

        .filter-chip:hover {
            border-color: #45a049;
            color: #45a049;
        }

        .filter-chip.active {
            background-color: #45a049;
            border-color: #45a049;
            color: white;
        }

        .subjects-stats {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
            padding: 10px 15px;
            background-color: white;
            border-radius: 5px;
            font-size: 0.9rem;
        }

        .subjects-stats .selected-count {
            color: #45a049;
            font-weight: 600;
        }

        .course-section {
            margin-bottom: 25px;
        }

        .course-title {
            font-weight: bold;
            color: #45a049;
            margin-bottom: 10px;
            padding: 8px 12px;
            background-color: white;
            border-radius: 5px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .course-title i {
            font-size: 1.1rem;
        }

        .subjects-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 10px;
            padding: 10px;
            background-color: white;
            border-radius: 5px;
        }

        .subject-checkbox {
            display: flex;
            align-items: center;
            padding: 10px;
            background-color: #f8f9fa;
            border: 2px solid #e1e1e1;
            border-radius: 5px;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .subject-checkbox:hover {
            background-color: #e9ecef;
            border-color: #45a049;
        }

        .subject-checkbox input[type="checkbox"] {
            margin-right: 10px;
            width: 18px;
            height: 18px;
            cursor: pointer;
        }

        .subject-checkbox input[type="checkbox"]:checked + label {
            color: #45a049;
            font-weight: 600;
        }

        .subject-checkbox label {
            cursor: pointer;
            flex: 1;
            margin: 0;
            color: #333;
        }

        .no-subjects {
            padding: 15px;
            text-align: center;
            color: #666;
            font-style: italic;
            background-color: white;
            border-radius: 5px;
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
            <h1 class="title">Register New User</h1>
            <p class="user-info">Create a new user account</p>
        </div>

        <?php if (isset($success_message)): ?>
            <div class="alert alert-success">
                <?php echo $success_message; ?>
            </div>
        <?php endif; ?>

        <?php if (isset($errors) && !empty($errors)): ?>
            <div class="alert alert-danger">
                <?php foreach ($errors as $error): ?>
                    <p class="mb-0"><?php echo $error; ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div class="content-card">
            <form method="POST" action="">
                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" required>
                </div>

                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" required>
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" 
                           placeholder="Minimum 6 characters" required>
                </div>

                <div class="form-group">
                    <label for="password_confirm">Confirm Password</label>
                    <input type="password" id="password_confirm" name="password_confirm" 
                           placeholder="Re-enter your password" required>
                    <small id="passwordMatch" style="display: none; color: #dc3545; margin-top: 5px;"></small>
                </div>

                <div class="form-group">
                    <label for="role">Role</label>
                    <select id="role" name="role" required onchange="toggleRegistrationKey()">
                        <option value="Admin">Admin</option>
                        <option value="Educator">Educator</option>
                        <option value="Student">Student</option>
                    </select>
                </div>

                <div class="form-group" id="registrationKeyGroup">
                    <label for="registration_key">Registration Key</label>
                    <input type="text" id="registration_key" name="registration_key" 
                           placeholder="Enter registration key">
                </div>

                <!-- Subject Assignment Section (only for Educators) -->
                <div class="subjects-container" id="subjectsContainer">
                    <h3>
                        <i class="fas fa-book"></i>
                        Assign Subjects to Educator
                    </h3>
                    
                    <?php if (empty(array_filter($subjects_by_course))): ?>
                        <div class="no-subjects">
                            <i class="fas fa-info-circle"></i> No subjects available in the database. Please add subjects first.
                        </div>
                    <?php else: ?>
                        <!-- Search Bar -->
                        <div class="subjects-search-bar">
                            <i class="fas fa-search"></i>
                            <input type="text" id="subjectSearch" placeholder="Search subjects by name or course..." autocomplete="off">
                        </div>

                        <!-- Filter Bar -->
                        <div class="subjects-filter-bar">
                            <div class="filter-chip active" data-filter="all">All Courses</div>
                            <div class="filter-chip" data-filter="highschool">High School</div>
                            <div class="filter-chip" data-filter="DIT">DIT</div>
                            <div class="filter-chip" data-filter="DHRT">DHRT</div>
                            <div class="filter-chip" data-filter="DAET">DAET</div>
                            <div class="filter-chip" data-filter="programs">Programs</div>
                        </div>

                        <!-- Selected Count -->
                        <div class="subjects-stats">
                            <span><strong>Selected:</strong> <span class="selected-count" id="selectedCount">0</span> subject(s)</span>
                            <span style="cursor: pointer; color: #45a049;" onclick="clearAllSelections()">
                                <i class="fas fa-times"></i> Clear All
                            </span>
                        </div>
                        
                        <?php
                        $course_names = [
                            'Grade 7' => 'Grade 7',
                            'Grade 8' => 'Grade 8',
                            'Grade 9' => 'Grade 9',
                            'Grade 10' => 'Grade 10',
                            'Grade 11' => 'Grade 11',
                            'Grade 12' => 'Grade 12',
                            'DIT' => 'Diploma in Information Technology',
                            'DHRT' => 'Diploma in Hotel and Restaurant Technology',
                            'DAET' => 'Diploma in Automotive Engineering Technology',
                            'BSA' => 'Bachelor of Science in Accountancy',
                            'BSBA' => 'Bachelor of Science in Business Administration',
                            'EDUC' => 'Education',
                            'BSHM' => 'Bachelor of Science in Hospitality Management',
                            'BSTM' => 'Bachelor of Science in Tourism Management',
                            'ICT' => 'Information and Communications Technology',
                            'PARAMED' => 'Paramedical',
                        ];
                        $ordered_courses = $course_display_order;
                        foreach (array_keys($subjects_by_course) as $k) {
                            if (!in_array($k, $ordered_courses, true) && !empty($subjects_by_course[$k])) {
                                $ordered_courses[] = $k;
                            }
                        }
                        foreach ($ordered_courses as $course_code):
                            $subjects = $subjects_by_course[$course_code] ?? [];
                            if (empty($subjects)) {
                                continue;
                            }
                            $is_hs = (strpos($course_code, 'Grade ') === 0);
                            $is_program = in_array($course_code, $program_course_codes, true);
                            $section_filter = $is_hs ? 'highschool' : ($is_program ? 'programs' : $course_code);
                        ?>
                            <div class="course-section" data-course="<?php echo htmlspecialchars($course_code); ?>" data-filter-group="<?php echo htmlspecialchars($section_filter); ?>">
                                <div class="course-title">
                                    <?php
                                    if ($is_hs) {
                                        echo '<i class="fas fa-school"></i>';
                                    } else {
                                        switch ($course_code) {
                                            case 'DIT': echo '<i class="fas fa-laptop-code"></i>'; break;
                                            case 'DHRT': echo '<i class="fas fa-utensils"></i>'; break;
                                            case 'DAET': echo '<i class="fas fa-car"></i>'; break;
                                            default: echo '<i class="fas fa-book"></i>'; break;
                                        }
                                    }
                                    ?>
                                    <?php echo htmlspecialchars($course_code . ' — ' . ($course_names[$course_code] ?? $course_code)); ?>
                                    <span style="margin-left: auto; font-size: 0.85rem; color: #666;">
                                        (<span class="course-count"><?php echo count($subjects); ?></span> subjects)
                                    </span>
                                </div>
                                <div class="subjects-grid">
                                    <?php foreach ($subjects as $subject): ?>
                                        <div class="subject-checkbox" data-subject-name="<?php echo strtolower(htmlspecialchars($subject['name'])); ?>" data-course-code="<?php echo htmlspecialchars($course_code); ?>">
                                            <input type="checkbox"
                                                   id="subject_<?php echo (int) $subject['subject_id']; ?>"
                                                   name="subjects[]"
                                                   value="<?php echo (int) $subject['subject_id']; ?>"
                                                   class="subject-checkbox-input"
                                                   onchange="updateSelectedCount()">
                                            <label for="subject_<?php echo (int) $subject['subject_id']; ?>">
                                                <?php echo htmlspecialchars($subject['name']); ?>
                                            </label>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <button type="submit" class="btn">
                    <i class="fas fa-user-plus"></i> Register User
                </button>
            </form>
        </div>
    </div>

    <script>
        function toggleRegistrationKey() {
            const role = document.getElementById('role').value;
            const registrationKeyGroup = document.getElementById('registrationKeyGroup');
            const registrationKeyInput = document.getElementById('registration_key');
            const subjectsContainer = document.getElementById('subjectsContainer');
            
            if (role === 'Student') {
                registrationKeyGroup.style.display = 'none';
                registrationKeyInput.required = false;
                subjectsContainer.classList.remove('active');
            } else {
                registrationKeyGroup.style.display = 'block';
                registrationKeyInput.required = true;
                
                // Show subjects container only for Educator role
                if (role === 'Educator') {
                    subjectsContainer.classList.add('active');
                } else {
                    subjectsContainer.classList.remove('active');
                }
            }
        }

        // Password confirmation validation
        function validatePasswordMatch() {
            const password = document.getElementById('password').value;
            const passwordConfirm = document.getElementById('password_confirm').value;
            const passwordMatch = document.getElementById('passwordMatch');
            
            if (passwordConfirm.length > 0) {
                if (password !== passwordConfirm) {
                    passwordMatch.textContent = 'Passwords do not match!';
                    passwordMatch.style.display = 'block';
                    passwordMatch.style.color = '#dc3545';
                    return false;
                } else {
                    passwordMatch.textContent = 'Passwords match!';
                    passwordMatch.style.display = 'block';
                    passwordMatch.style.color = '#28a745';
                    return true;
                }
            } else {
                passwordMatch.style.display = 'none';
                return false;
            }
        }

        // Add event listeners
        document.getElementById('password').addEventListener('input', validatePasswordMatch);
        document.getElementById('password_confirm').addEventListener('input', validatePasswordMatch);

        // Form submission validation
        document.querySelector('form').addEventListener('submit', function(e) {
            const password = document.getElementById('password').value;
            const passwordConfirm = document.getElementById('password_confirm').value;
            
            if (password !== passwordConfirm) {
                e.preventDefault();
                alert('Passwords do not match. Please try again.');
                return false;
            }
        });

        // Initialize the form state
        toggleRegistrationKey();
        
        // Subject search functionality
        const subjectSearch = document.getElementById('subjectSearch');
        if (subjectSearch) {
            subjectSearch.addEventListener('input', function(e) {
                const searchTerm = e.target.value.toLowerCase();
                const subjectCheckboxes = document.querySelectorAll('.subject-checkbox');
                
                subjectCheckboxes.forEach(checkbox => {
                    const subjectName = checkbox.getAttribute('data-subject-name');
                    const courseCode = checkbox.getAttribute('data-course-code');
                    const courseName = courseCode.toLowerCase();
                    
                    if (subjectName.includes(searchTerm) || courseName.includes(searchTerm) || searchTerm === '') {
                        checkbox.style.display = 'flex';
                    } else {
                        checkbox.style.display = 'none';
                    }
                });
                
                // Hide/show course sections based on visible subjects
                document.querySelectorAll('.course-section').forEach(section => {
                    const visibleSubjects = section.querySelectorAll('.subject-checkbox[style*="flex"], .subject-checkbox:not([style*="none"])');
                    if (visibleSubjects.length === 0 && searchTerm !== '') {
                        section.style.display = 'none';
                    } else {
                        section.style.display = 'block';
                    }
                });
            });
        }

        // Filter chip functionality
        document.querySelectorAll('.filter-chip').forEach(chip => {
            chip.addEventListener('click', function() {
                // Remove active class from all chips
                document.querySelectorAll('.filter-chip').forEach(c => c.classList.remove('active'));
                // Add active class to clicked chip
                this.classList.add('active');
                
                const filter = this.getAttribute('data-filter');
                const courseSections = document.querySelectorAll('.course-section');
                
                courseSections.forEach(section => {
                    if (filter === 'all') {
                        section.style.display = 'block';
                    } else if (filter === 'highschool' || filter === 'programs') {
                        const group = section.getAttribute('data-filter-group');
                        section.style.display = (group === filter) ? 'block' : 'none';
                    } else {
                        const courseCode = section.getAttribute('data-course');
                        section.style.display = (courseCode === filter) ? 'block' : 'none';
                    }
                });
            });
        });

        // Update selected count
        function updateSelectedCount() {
            const checkedBoxes = document.querySelectorAll('.subject-checkbox-input:checked');
            const selectedCount = document.getElementById('selectedCount');
            if (selectedCount) {
                selectedCount.textContent = checkedBoxes.length;
            }
        }

        // Clear all selections
        function clearAllSelections() {
            if (confirm('Are you sure you want to clear all selected subjects?')) {
                document.querySelectorAll('.subject-checkbox-input').forEach(checkbox => {
                    checkbox.checked = false;
                });
                updateSelectedCount();
            }
        }

        // Add select all functionality for each course
        document.querySelectorAll('.course-section').forEach(courseSection => {
            const courseTitle = courseSection.querySelector('.course-title');
            const checkboxes = courseSection.querySelectorAll('input[type="checkbox"]');
            let allChecked = false;
            
            courseTitle.style.cursor = 'pointer';
            courseTitle.addEventListener('click', function(e) {
                // Don't trigger if clicking on the count span
                if (e.target.tagName === 'SPAN' || e.target.closest('.course-count')) {
                    return;
                }
                allChecked = !allChecked;
                checkboxes.forEach(checkbox => {
                    checkbox.checked = allChecked;
                });
                updateSelectedCount();
            });
        });

        // Initialize selected count on page load
        updateSelectedCount();
    </script>
</body>
</html> 