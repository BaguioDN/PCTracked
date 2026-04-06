<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'Educator') {
    header("Location: ../index.php");
    exit();
}

include '../dbConnection.php';

// Get user information from database instead of session
$user_query = "SELECT username, email FROM users WHERE user_id = ?";
$user_stmt = $conn->prepare($user_query);
$user_stmt->bind_param("i", $_SESSION['user_id']);
$user_stmt->execute();
$user_result = $user_stmt->get_result();
$user = $user_result->fetch_assoc();

$userEmail = $user['email'] ?? 'educator@example.com';
$userName = $user['username'] ?? 'Educator';
$userRole = $_SESSION['role'];

// Get all courses
$courses = [
    'Grade 7' => 'Grade 7',
    'Grade 8' => 'Grade 8',
    'Grade 9' => 'Grade 9',
    'Grade 10' => 'Grade 10',
    'Grade 11' => 'Grade 11',
    'Grade 12' => 'Grade 12'
];

// Get educator's assigned subjects
$educator_id = $_SESSION['user_id'];
$assigned_subjects_query = "SELECT subject_id FROM educator_subjects WHERE user_id = ?";
$assigned_stmt = $conn->prepare($assigned_subjects_query);
$assigned_stmt->bind_param("i", $educator_id);
$assigned_stmt->execute();
$assigned_result = $assigned_stmt->get_result();

$assigned_subject_ids = [];
while ($row = $assigned_result->fetch_assoc()) {
    $assigned_subject_ids[] = $row['subject_id'];
}
$assigned_stmt->close();

// Handle grade submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'submit_grade') {
    $student_id = (int)$_POST['student_id'];
    $subject_id = (int)$_POST['subject_id'];
    $grade = (int)$_POST['grade'];
    $feedback = trim((string)($_POST['feedback'] ?? ''));

    $hs_check = $conn->prepare("SELECT student_id FROM highschool_students WHERE student_id = ?");
    $hs_check->bind_param("i", $student_id);
    $hs_check->execute();
    if ($hs_check->get_result()->num_rows === 0) {
        $hs_check->close();
        $_SESSION['error_message'] = "Student not found or not a high school student.";
        header("Location: " . $_SERVER['PHP_SELF']);
        exit();
    }
    $hs_check->close();

    // Security check: Verify educator is assigned to this subject
    if (!in_array($subject_id, $assigned_subject_ids)) {
        $_SESSION['error_message'] = "You are not authorized to grade this subject.";
        header("Location: " . $_SERVER['PHP_SELF'] . "?student_id=" . $student_id);
        exit();
    }

    if ($grade >= 0 && $grade <= 100) {
        // Start transaction
        $conn->begin_transaction();

        try {
            // Check if grade already exists
            $check_query = "SELECT grade_id FROM grades WHERE student_id = ? AND subject_id = ?";
            $check_stmt = $conn->prepare($check_query);
            $check_stmt->bind_param("ii", $student_id, $subject_id);
            $check_stmt->execute();
            $result = $check_stmt->get_result();

            if ($result->num_rows > 0) {
                // Update existing grade
                $update_query = "UPDATE grades SET grade = ?, feedback = ? WHERE student_id = ? AND subject_id = ?";
                $update_stmt = $conn->prepare($update_query);
                $update_stmt->bind_param("isis", $grade, $feedback, $student_id, $subject_id);
                $update_stmt->execute();
            } else {
                // Insert new grade
                $insert_query = "INSERT INTO grades (student_id, subject_id, grade, feedback) VALUES (?, ?, ?, ?)";
                $insert_stmt = $conn->prepare($insert_query);
                $insert_stmt->bind_param("iiis", $student_id, $subject_id, $grade, $feedback);
                $insert_stmt->execute();
            }

            $conn->commit();
            $_SESSION['success_message'] = "Grade submitted successfully!";
        } catch (Exception $e) {
            $conn->rollback();
            $_SESSION['error_message'] = "Error submitting grade: " . $e->getMessage();
        }
    } else {
        $_SESSION['error_message'] = "Invalid grade value. Please enter a grade between 0 and 100.";
    }

    // Redirect back to prevent form resubmission
    header("Location: " . $_SERVER['PHP_SELF'] . "?student_id=" . $student_id);
    exit();
}

// Check if student_id is provided
$student_id = isset($_GET['student_id']) ? (int)$_GET['student_id'] : 0;

// If no student_id is provided, show the student list
if ($student_id <= 0) {
    // Get selected course
    $selected_course = isset($_GET['course']) ? $_GET['course'] : 'Grade 7';

    // Get search and filter parameters
    $search = isset($_GET['search']) ? $_GET['search'] : '';
    $filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';

    // Get educator's assigned subjects for the selected course
    $educator_id = $_SESSION['user_id'];
    $assigned_subjects_query = "SELECT es.subject_id FROM educator_subjects es
                                INNER JOIN Subjects s ON es.subject_id = s.subject_id
                                WHERE es.user_id = ? AND s.course = ?";
    $assigned_stmt = $conn->prepare($assigned_subjects_query);
    $assigned_stmt->bind_param("is", $educator_id, $selected_course);
    $assigned_stmt->execute();
    $assigned_result = $assigned_stmt->get_result();
    
    $assigned_subject_ids = [];
    while ($row = $assigned_result->fetch_assoc()) {
        $assigned_subject_ids[] = $row['subject_id'];
    }
    $assigned_stmt->close();
    
    $assigned_subjects_count = count($assigned_subject_ids);
    
    // Get students for selected course
    // Count only grades for assigned subjects
    if ($assigned_subjects_count > 0) {
        $placeholders = str_repeat('?,', $assigned_subjects_count - 1) . '?';
        $query = "SELECT s.*, 
                  (SELECT COUNT(*) FROM grades g WHERE g.student_id = s.student_id AND g.subject_id IN ($placeholders)) as total_grades,
                  $assigned_subjects_count as total_subjects
                  FROM highschool_students s 
                  WHERE s.course = ?";
    } else {
        $query = "SELECT s.*, 
                  0 as total_grades,
                  0 as total_subjects
                  FROM highschool_students s 
                  WHERE s.course = ?";
    }

    if (!empty($search)) {
        $query .= " AND (s.first_name LIKE ? OR s.last_name LIKE ? OR s.middle_name LIKE ?)";
    }

    if ($filter === 'pending') {
        if ($assigned_subjects_count > 0) {
            $placeholders = str_repeat('?,', $assigned_subjects_count - 1) . '?';
            $query .= " AND (SELECT COUNT(*) FROM grades g WHERE g.student_id = s.student_id AND g.subject_id IN ($placeholders)) = 0";
        } else {
            $query .= " AND 1 = 0"; // No assigned subjects, so no pending
        }
    } elseif ($filter === 'verified') {
        if ($assigned_subjects_count > 0) {
            $placeholders = str_repeat('?,', $assigned_subjects_count - 1) . '?';
            $query .= " AND (SELECT COUNT(*) FROM grades g WHERE g.student_id = s.student_id AND g.subject_id IN ($placeholders)) > 0";
        } else {
            $query .= " AND 1 = 0"; // No assigned subjects, so no verified
        }
    }

    $stmt = $conn->prepare($query);

    // Build parameter array
    $params = [];
    $types = '';
    
    if ($assigned_subjects_count > 0) {
        // Add assigned subject IDs for the COUNT subquery
        $params = array_merge($params, $assigned_subject_ids);
        $types .= str_repeat('i', $assigned_subjects_count);
        
        // Add course parameter
        $params[] = $selected_course;
        $types .= 's';
        
        // Add search parameters if needed
        if (!empty($search)) {
            $search_param = "%$search%";
            $params[] = $search_param;
            $params[] = $search_param;
            $params[] = $search_param;
            $types .= 'sss';
        }
        
        // Add filter parameters if needed
        if ($filter === 'pending' || $filter === 'verified') {
            $params = array_merge($params, $assigned_subject_ids);
            $types .= str_repeat('i', $assigned_subjects_count);
        }
    } else {
        // No assigned subjects
        $params[] = $selected_course;
        $types .= 's';
        
        if (!empty($search)) {
            $search_param = "%$search%";
            $params[] = $search_param;
            $params[] = $search_param;
            $params[] = $search_param;
            $types .= 'sss';
        }
    }
    
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }

    $stmt->execute();
    $students = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PCTracked: Grade Management</title>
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

        .logo {
            font-size: 1.8rem;
            font-weight: bold;
            color: white;
            text-decoration: none;
        }

        .logo span {
            color: rgb(19, 238, 19);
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

        .main-content {
            margin: 30px auto;
            max-width: 1200px;
            padding: 0 20px;
            min-height: calc(100vh - 60px);
            display: flex;
            flex-direction: column;
        }

        .dashboard-header {
            background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%);
            margin-top: 55px;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 30px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            border-left: 5px solid #45a049;
            position: relative;
            overflow: hidden;
        }

        .dashboard-header::before {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            width: 200px;
            height: 200px;
            background: radial-gradient(circle, rgba(69, 160, 73, 0.1) 0%, rgba(69, 160, 73, 0) 70%);
            border-radius: 50%;
            transform: translate(30%, -30%);
        }

        .title {
            font-size: 2.2rem;
            color: #2c3e50;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 15px;
            position: relative;
        }

        .title::before {
            content: '\f5fd';
            font-family: 'Font Awesome 5 Free';
            font-weight: 900;
            color: #45a049;
            font-size: 2rem;
            background: rgba(69, 160, 73, 0.1);
            padding: 15px;
            border-radius: 12px;
        }

        .user-info {
            color: #4a5568;
            font-size: 1.1rem;
            line-height: 1.8;
            display: grid;
            gap: 12px;
            background: rgba(255, 255, 255, 0.7);
            padding: 20px;
            border-radius: 10px;
            backdrop-filter: blur(5px);
        }

        .user-info p {
            display: flex;
            align-items: center;
            gap: 12px;
            margin: 0;
            padding: 8px 0;
            border-bottom: 1px solid rgba(0,0,0,0.05);
        }

        .user-info p:last-child {
            border-bottom: none;
        }

        .user-info p i {
            color: #45a049;
            width: 24px;
            text-align: center;
            font-size: 1.2rem;
            background: rgba(69, 160, 73, 0.1);
            padding: 8px;
            border-radius: 8px;
        }

        .course-tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }

        .course-tab {
            padding: 10px 20px;
            background-color: white;
            border-radius: 5px;
            cursor: pointer;
            transition: all 0.3s ease;
            border: 2px solid #45a049;
            color: #45a049;
            font-weight: bold;
        }

        .course-tab.active {
            background-color: #45a049;
            color: white;
        }

        .course-tab:hover {
            transform: translateY(-2px);
        }

        .search-filter {
            display: flex;
            gap: 15px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }

        .search-box {
            flex: 1;
            min-width: 200px;
            position: relative;
        }

        .search-box input {
            width: 100%;
            padding: 10px 15px;
            padding-left: 40px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 1rem;
        }

        .search-box i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #666;
        }

        .filter-select {
            padding: 10px 15px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 1rem;
            min-width: 150px;
        }

        .student-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
        }

        .student-card {
            background-color: white;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 15px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            cursor: pointer;
            transition: all 0.3s ease;
            position: relative;
        }

        .student-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.2);
        }

        .student-info {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .student-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
        }

        .student-name {
            font-size: 1.2rem;
            font-weight: bold;
            color: #333;
        }

        .student-id {
            color: #666;
            font-size: 0.9rem;
        }

        .student-details {
            display: flex;
            flex-direction: column;
            gap: 4px;
            margin-top: 8px;
            font-size: 0.9rem;
            color: #666;
        }

        .student-detail {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .student-detail i {
            width: 16px;
            color: #45a049;
        }

        .grade-status {
            position: absolute;
            top: 10px;
            right: 10px;
            display: flex;
            align-items: center;
            gap: 5px;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
        }

        .has-grades {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .lacking-grades {
            background-color: #fff3cd;
            color: #856404;
            border: 1px solid #ffeeba;
        }

        .no-grades {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .grade-status i {
            font-size: 0.9rem;
        }

        .verification-status {
            padding: 5px 10px;
            border-radius: 15px;
            font-size: 0.8rem;
            font-weight: bold;
        }

        .status-pending {
            background-color: #fff3cd;
            color: #856404;
        }

        .status-verified {
            background-color: #d4edda;
            color: #155724;
        }

        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
            z-index: 1001;
        }

        .modal-content {
            background-color: white;
            margin: 50px auto;
            padding: 20px;
            border-radius: 8px;
            max-width: 600px;
            max-height: 80vh;
            overflow-y: auto;
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 1px solid #eee;
        }

        .close-modal {
            font-size: 1.5rem;
            cursor: pointer;
            color: #666;
        }

        .subject-list {
            display: grid;
            gap: 15px;
        }

        .subject-item {
            background-color: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .subject-info {
            flex: 1;
        }

        .subject-name {
            font-weight: bold;
            color: #333;
        }

        .grade-input {
            display: flex;
            gap: 10px;
            align-items: center;
        }

        .grade-input input {
            width: 80px;
            padding: 5px;
            border: 1px solid #ddd;
            border-radius: 4px;
        }

        .grade-submit {
            background-color: #45a049;
            color: white;
            border: none;
            padding: 5px 10px;
            border-radius: 4px;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .grade-submit:hover {
            background-color: rgb(19, 238, 19);
        }

        .message {
            padding: 10px;
            margin-bottom: 20px;
            border-radius: 5px;
            text-align: center;
        }

        .message.success {
            background-color: #d4edda;
            color: #155724;
        }

        .message.error {
            background-color: #f8d7da;
            color: #721c24;
        }

        .grade-modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.6);
            z-index: 1000;
            backdrop-filter: blur(5px);
        }

        .grade-modal-content {
            background-color: white;
            margin: 50px auto;
            padding: 30px;
            border-radius: 12px;
            max-width: 600px;
            position: relative;
            box-shadow: 0 4px 20px rgba(0,0,0,0.15);
            animation: modalSlideIn 0.3s ease;
        }

        @keyframes modalSlideIn {
            from {
                transform: translateY(-20px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        .close-modal {
            position: absolute;
            right: 20px;
            top: 20px;
            font-size: 24px;
            cursor: pointer;
            color: #666;
            transition: all 0.3s ease;
            width: 32px;
            height: 32px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
        }

        .close-modal:hover {
            background-color: #f0f0f0;
            color: #333;
        }

        .grade-form {
            margin-top: 20px;
        }

        .grade-form select,
        .grade-form input {
            width: 100%;
            padding: 12px 15px;
            margin: 10px 0;
            border: 2px solid #e1e1e1;
            border-radius: 8px;
            font-size: 1rem;
            transition: all 0.3s ease;
            background-color: #fff;
        }

        .grade-form select:focus,
        .grade-form input:focus {
            border-color: #45a049;
            outline: none;
            box-shadow: 0 0 0 3px rgba(69, 160, 73, 0.1);
        }

        .grade-form button {
            background-color: #45a049;
            color: white;
            padding: 12px 24px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            width: 100%;
            margin-top: 15px;
            font-size: 1rem;
            font-weight: 500;
            transition: all 0.3s ease;
            box-shadow: 0 2px 4px rgba(69, 160, 73, 0.2);
        }

        .grade-form button:hover {
            background-color: #3d8b40;
            transform: translateY(-1px);
            box-shadow: 0 4px 8px rgba(69, 160, 73, 0.3);
        }

        .grade-form button:active {
            transform: translateY(0);
            box-shadow: 0 2px 4px rgba(69, 160, 73, 0.2);
        }

        .subjects-grid {
            display: grid;
            gap: 20px;
            margin-top: 30px;
            padding: 30px;
            background: #ffffff;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            flex: 1;
        }

        .subject-grade-item {
            background: #ffffff;
            padding: 25px;
            border-radius: 12px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border: 2px solid #e2e8f0;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .subject-grade-item::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            height: 100%;
            width: 4px;
            background: linear-gradient(to bottom, #45a049, #2e7d32);
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .subject-grade-item:hover {
            border-color: #45a049;
            box-shadow: 0 4px 12px rgba(69, 160, 73, 0.15);
            transform: translateY(-2px);
        }

        .subject-grade-item:hover::before {
            opacity: 1;
        }

        .subject-grade-item.locked {
            background-color: #f8f9fa;
            border-color: #e1e1e1;
            opacity: 0.8;
        }

        .subject-name {
            font-weight: 600;
            color: #2c3e50;
            font-size: 1.2rem;
            flex: 1;
            padding-right: 20px;
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .subject-name::before {
            content: '\f02d';
            font-family: 'Font Awesome 5 Free';
            font-weight: 900;
            color: #45a049;
            font-size: 1.2rem;
            background: rgba(69, 160, 73, 0.1);
            padding: 10px;
            border-radius: 8px;
        }

        .grade-input-container {
            display: flex;
            gap: 15px;
            align-items: flex-start;
            min-width: 300px;
        }

        .grade-input {
            width: 120px;
            padding: 12px 15px;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            font-size: 1.1rem;
            text-align: center;
            transition: all 0.3s ease;
            background-color: #fff;
            color: #2c3e50;
        }

        .grade-input:focus {
            border-color: #45a049;
            outline: none;
            box-shadow: 0 0 0 3px rgba(69, 160, 73, 0.1);
        }

        .grade-input:disabled {
            background-color: #f8f9fa;
            cursor: not-allowed;
            border-color: #e2e8f0;
            color: #718096;
        }

        .feedback-input {
            flex: 1;
            min-width: 240px;
            max-width: 420px;
            padding: 12px 15px;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            font-size: 0.95rem;
            line-height: 1.35;
            resize: vertical;
            transition: all 0.3s ease;
            background-color: #fff;
            color: #2c3e50;
            min-height: 58px;
        }

        .feedback-input:focus {
            border-color: #45a049;
            outline: none;
            box-shadow: 0 0 0 3px rgba(69, 160, 73, 0.1);
        }

        .feedback-input:disabled {
            background-color: #f8f9fa;
            cursor: not-allowed;
            border-color: #e2e8f0;
            color: #718096;
        }

        .grade-submit-btn {
            background: linear-gradient(135deg, #45a049 0%, #2e7d32 100%);
            color: white;
            border: none;
            padding: 12px 24px;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
            font-weight: 500;
            font-size: 1rem;
            min-width: 100px;
            box-shadow: 0 2px 4px rgba(69, 160, 73, 0.2);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .grade-submit-btn::before {
            content: '\f00c';
            font-family: 'Font Awesome 5 Free';
            font-weight: 900;
            font-size: 0.9rem;
        }

        .grade-submit-btn:hover:not(:disabled) {
            background: linear-gradient(135deg, #2e7d32 0%, #1b5e20 100%);
            transform: translateY(-1px);
            box-shadow: 0 4px 8px rgba(69, 160, 73, 0.3);
        }

        .grade-submit-btn:active:not(:disabled) {
            transform: translateY(0);
            box-shadow: 0 2px 4px rgba(69, 160, 73, 0.2);
        }

        .grade-submit-btn:disabled {
            background: #718096;
            cursor: not-allowed;
            box-shadow: none;
        }

        .existing-grade {
            color: #2e7d32;
            font-weight: 600;
            font-size: 1.1rem;
            padding: 10px 20px;
            background: rgba(69, 160, 73, 0.1);
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            min-width: 100px;
            justify-content: center;
        }

        .existing-grade::before {
            content: '\f00c';
            font-family: 'Font Awesome 5 Free';
            font-weight: 900;
            color: #2e7d32;
        }

        .back-btn {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            padding: 12px 24px;
            background: #f8f9fa;
            color: #2c3e50;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 500;
            transition: all 0.3s ease;
            border: 2px solid #e2e8f0;
            margin-top: 20px;
            align-self: flex-start;
        }

        .back-btn:hover {
            background: #e2e8f0;
            transform: translateY(-1px);
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .back-btn i {
            font-size: 1.1rem;
            color: #45a049;
        }

        @media (max-width: 768px) {
            .main-content {
                padding: 0 15px;
                margin: 15px auto;
            }

            .dashboard-header {
                padding: 20px;
            }

            .title {
                font-size: 1.8rem;
            }

            .user-info {
                font-size: 1rem;
                padding: 15px;
            }

            .subjects-grid {
                padding: 20px;
                gap: 15px;
            }

            .subject-grade-item {
                flex-direction: column;
                gap: 20px;
                align-items: flex-start;
                padding: 20px;
            }

            .subject-name {
                padding-right: 0;
                font-size: 1.1rem;
            }

            .grade-input-container {
                width: 100%;
                justify-content: space-between;
                min-width: unset;
            }

            .grade-input {
                width: 100px;
                padding: 10px;
            }

            .grade-submit-btn {
                padding: 10px 20px;
                min-width: 90px;
            }

            .existing-grade {
                padding: 8px 15px;
                min-width: 90px;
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
        <a href="../educatorDashboard.php" class="logo">P C T</a>
        <ul class="nav-links">
            <li>
                <a href="../educatorDashboard.php">
                    <i class="fas fa-home"></i>
                    <span>Home</span>
                </a>
            </li>
            <li>
                <a href="studentlist.php">
                    <i class="fas fa-users"></i>
                    <span>Students List</span>
                </a>
            </li>
            <li>
                <a href="../logout.php">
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
            <h1 class="title">High School Grade Management</h1>
            <div class="user-info">
                <p>Welcome, <?php echo htmlspecialchars($userName); ?>!</p>
                <p><small>Select a student to manage their grades</small></p>
            </div>
        </div>

        <?php if (isset($_SESSION['success_message'])): ?>
            <div class="message success">
                <?php 
                echo $_SESSION['success_message'];
                unset($_SESSION['success_message']);
                ?>
            </div>
        <?php endif; ?>

        <?php if (isset($_SESSION['error_message'])): ?>
            <div class="message error">
                <?php 
                echo $_SESSION['error_message'];
                unset($_SESSION['error_message']);
                ?>
            </div>
        <?php endif; ?>

        <!-- Course Tabs -->
        <div class="course-tabs">
            <?php foreach ($courses as $code => $name): ?>
                <a href="?course=<?php echo $code; ?>&search=<?php echo urlencode($search); ?>&filter=<?php echo $filter; ?>" 
                   class="course-tab <?php echo $selected_course === $code ? 'active' : ''; ?>">
                    <?php echo htmlspecialchars($name); ?>
                </a>
            <?php endforeach; ?>
        </div>

        <!-- Search and Filter -->
        <div class="search-filter">
            <div class="search-box">
                <i class="fas fa-search"></i>
                <input type="text" id="search" placeholder="Search students..." 
                       value="<?php echo htmlspecialchars($search); ?>">
            </div>
            <select class="filter-select" id="filter">
                <option value="all" <?php echo $filter === 'all' ? 'selected' : ''; ?>>All Students</option>
                <option value="pending" <?php echo $filter === 'pending' ? 'selected' : ''; ?>>Pending Grades</option>
                <option value="verified" <?php echo $filter === 'verified' ? 'selected' : ''; ?>>Graded Students</option>
            </select>
        </div>

        <!-- Student Grid -->
        <div class="student-grid">
            <?php while ($student = $students->fetch_assoc()): ?>
                <div class="student-card" onclick="window.location.href='?course=<?php echo urlencode($selected_course); ?>&student_id=<?php echo (int)$student['student_id']; ?>'">
                    <div class="student-info">
                        <div class="student-header">
                            <div>
                                <h3 class="student-name">
                                    <?php echo htmlspecialchars($student['first_name'] . ' ' . $student['middle_name'] . ' ' . $student['last_name']); ?>
                                </h3>
                                <p class="student-id">ID: <?php echo htmlspecialchars($student['student_id']); ?></p>
                            </div>
                            <div class="grade-status <?php echo $student['total_grades'] > 0 ? 'has-grades' : 'no-grades'; ?>">
                                <i class="fas <?php echo $student['total_grades'] > 0 ? 'fa-check-circle' : 'fa-exclamation-circle'; ?>"></i>
                                <?php echo $student['total_grades'] > 0 ? 'Graded' : 'No Grades'; ?>
                            </div>
                        </div>
                        <div class="student-details">
                            <div class="student-detail">
                                <i class="fas fa-envelope"></i>
                                <span><?php echo htmlspecialchars($student['email']); ?></span>
                            </div>
                            <div class="student-detail">
                                <i class="fas fa-phone"></i>
                                <span><?php echo htmlspecialchars($student['mobile_number']); ?></span>
                            </div>
                            <div class="student-detail">
                                <i class="fas fa-graduation-cap"></i>
                                <span><?php echo htmlspecialchars($courses[$student['course']] ?? $student['course']); ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
    </div>

    <script>
        // Search and filter functionality
        document.getElementById('search').addEventListener('input', function(e) {
            updateUrl('search', e.target.value);
        });

        document.getElementById('filter').addEventListener('change', function(e) {
            updateUrl('filter', e.target.value);
        });

        function updateUrl(param, value) {
            const url = new URL(window.location.href);
            url.searchParams.set(param, value);
            window.location.href = url.toString();
        }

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
<?php
} else {
    // Get student information
    $student_query = "SELECT * FROM highschool_students WHERE student_id = ?";
    $student_stmt = $conn->prepare($student_query);
    $student_stmt->bind_param("i", $student_id);
    $student_stmt->execute();
    $student = $student_stmt->get_result()->fetch_assoc();

    if (!$student) {
        header("Location: gradeshs.php");
        exit();
    }

    $educator_id = $_SESSION['user_id'];
    $assigned_for_student_course = "SELECT es.subject_id FROM educator_subjects es
        INNER JOIN Subjects s ON es.subject_id = s.subject_id
        WHERE es.user_id = ? AND s.course = ?";
    $asc_stmt = $conn->prepare($assigned_for_student_course);
    $asc_stmt->bind_param("is", $educator_id, $student['course']);
    $asc_stmt->execute();
    $asc_res = $asc_stmt->get_result();
    $assigned_subject_ids = [];
    while ($row = $asc_res->fetch_assoc()) {
        $assigned_subject_ids[] = $row['subject_id'];
    }
    $asc_stmt->close();

    // Get subjects for the student's course that are assigned to this educator
    if (empty($assigned_subject_ids)) {
        // If educator has no assigned subjects, show message
        $subjects = false;
    } else {
        $placeholders = str_repeat('?,', count($assigned_subject_ids) - 1) . '?';
        $subjects_query = "SELECT * FROM Subjects 
                          WHERE course = ? 
                          AND subject_id IN ($placeholders)
                          ORDER BY name";
        $subjects_stmt = $conn->prepare($subjects_query);
        $params = array_merge([$student['course']], $assigned_subject_ids);
        $types = 's' . str_repeat('i', count($assigned_subject_ids));
        $subjects_stmt->bind_param($types, ...$params);
        $subjects_stmt->execute();
        $subjects = $subjects_stmt->get_result();
    }

    // Get existing grades + feedback
    $grades_query = "SELECT subject_id, grade, feedback FROM grades WHERE student_id = ?";
    $grades_stmt = $conn->prepare($grades_query);
    $grades_stmt->bind_param("i", $student_id);
    $grades_stmt->execute();
    $grades_result = $grades_stmt->get_result();
    
    $grades = [];
    $feedbacks = [];
    while ($row = $grades_result->fetch_assoc()) {
        $grades[$row['subject_id']] = $row['grade'];
        $feedbacks[$row['subject_id']] = $row['feedback'];
    }
?>

<html lang="en">

<body>

    <div class="main-content" style="text-align: center; border: 1px solid #000; padding: 20px; border-radius: 10px; margin: 20px auto; width: 80%;" >
        <div class="dashboard-header">
            <h1 class="title">Input Grades</h1>
            <div class="user-info">
                <p>Student: <?php echo htmlspecialchars($student['first_name'] . ' ' . $student['middle_name'] . ' ' . $student['last_name']); ?></p>
                <p>ID: <?php echo htmlspecialchars($student['student_id']); ?></p>
                <p>Grade Level: <?php echo htmlspecialchars($courses[$student['course']]); ?></p>
                <p><small>90-100 = Outstanding <br/> 85-89 = Very Satisfactory <br/> 70-79 = Good <br/> 80-84 = Satisfactory <br/> 75-79 = Fairly Satisfactory <br/> Below 75 = Failed <br/></small></p>
            </div>
        </div>

        <?php if (isset($_SESSION['success_message'])): ?>
            <div class="message success">
                <?php 
                echo $_SESSION['success_message'];
                unset($_SESSION['success_message']);
                ?>
            </div>
        <?php endif; ?>

        <?php if (isset($_SESSION['error_message'])): ?>
            <div class="message error">
                <?php 
                echo $_SESSION['error_message'];
                unset($_SESSION['error_message']);
                ?>
            </div>
        <?php endif; ?>

        <div class="subjects-grid">
            <?php if ($subjects && $subjects->num_rows > 0): ?>
                <?php while ($subject = $subjects->fetch_assoc()): ?>
                    <div class="subject-grade-item">
                        <div class="subject-name"><?php echo htmlspecialchars($subject['name']); ?></div>
                        <div class="grade-input-container">
                            <?php
                                $subjectId = (int)$subject['subject_id'];
                                $has_grade = isset($grades[$subjectId]);
                                $has_feedback = !empty($feedbacks[$subjectId]);
                            ?>
                            <input type="number" 
                                   name="grades[<?php echo $subjectId; ?>]" 
                                   class="grade-input" 
                                   min="0" 
                                   max="100" 
                                   placeholder="Enter grade"
                                   value="<?php echo $has_grade ? $grades[$subjectId] : ''; ?>"
                                   <?php echo $has_grade ? 'disabled' : ''; ?>
                                   data-student-id="<?php echo $student_id; ?>"
                                   data-subject-id="<?php echo $subjectId; ?>">
                            <?php if ($has_grade): ?>
                                <span class="existing-grade">(<?php echo $grades[$subjectId]; ?>)</span>
                            <?php endif; ?>
                            <textarea
                                class="feedback-input"
                                data-student-id="<?php echo $student_id; ?>"
                                data-subject-id="<?php echo $subjectId; ?>"
                                name="feedback[<?php echo $subjectId; ?>]"
                                maxlength="1000"
                                placeholder="Feedback (how the student is doing in this subject)"
                                <?php echo $has_feedback ? 'disabled' : ''; ?>
                            ><?php echo htmlspecialchars($feedbacks[$subjectId] ?? ''); ?></textarea>
                            <button type="button" 
                                    class="grade-submit-btn"
                                    onclick="submitGrade(<?php echo $student_id; ?>, <?php echo $subjectId; ?>)"
                                    <?php echo ($has_grade && $has_feedback) ? 'disabled' : ''; ?>>
                                Submit
                            </button>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div style="text-align: center; padding: 40px; color: #666;">
                    <i class="fas fa-info-circle" style="font-size: 3rem; margin-bottom: 20px; color: #45a049;"></i>
                    <h3>No Assigned Subjects</h3>
                    <p>You don't have any subjects assigned to you for this course.</p>
                    <p style="margin-top: 10px; font-size: 0.9rem;">Please contact the administrator to assign subjects to your account.</p>
                </div>
            <?php endif; ?>
        </div>

        <div style="margin-top: 20px; text-align: center;">
            <a href="gradeshs.php?course=<?php echo urlencode($student['course']); ?>" class="back-btn">
                <i class="fas fa-arrow-left"></i> Back to Student List
            </a>
        </div>
    </div>

    <script>
        function submitGrade(studentId, subjectId) {
            const gradeInput = document.querySelector(`input[data-student-id="${studentId}"][data-subject-id="${subjectId}"]`);
            const grade = gradeInput.value;
            const feedbackInput = document.querySelector(`textarea.feedback-input[data-student-id="${studentId}"][data-subject-id="${subjectId}"]`);
            const feedback = feedbackInput ? feedbackInput.value.trim() : '';

            if (!grade || grade < 0 || grade > 100) {
                alert('Please enter a valid grade between 0 and 100');
                return;
            }

            const formData = new FormData();
            formData.append('action', 'submit_grade');
            formData.append('student_id', studentId);
            formData.append('subject_id', subjectId);
            formData.append('grade', grade);
            formData.append('feedback', feedback);

            fetch('gradeshs.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.text())
            .then(() => {
                // Disable the input and button after successful submission
                gradeInput.disabled = true;
                if (feedbackInput) {
                    feedbackInput.disabled = true;
                }
                
                // Add existing grade indicator
                const existingGrade = document.createElement('span');
                existingGrade.className = 'existing-grade';
                existingGrade.textContent = `(${grade})`;
                gradeInput.parentElement.appendChild(existingGrade);
                
                // Disable submit button
                const submitBtn = gradeInput.parentElement.querySelector('.grade-submit-btn');
                if (submitBtn) {
                    submitBtn.disabled = true;
                }

                // Show success message
                const message = document.createElement('div');
                message.className = 'message success';
                message.textContent = 'Grade submitted successfully!';
                document.querySelector('.main-content').insertBefore(message, document.querySelector('.subjects-grid'));
                
                // Remove message after 3 seconds
                setTimeout(() => {
                    message.remove();
                }, 3000);
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error submitting grade. Please try again.');
            });
        }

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
<?php
}
?>