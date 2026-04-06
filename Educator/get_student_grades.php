<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'Educator') {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

include '../dbConnection.php';

if (!isset($_GET['student_id'])) {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Student ID is required']);
    exit();
}

$student_id = $_GET['student_id'];
$educator_id = $_SESSION['user_id'];

// Get educator's assigned subjects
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

// Get only assigned subjects and grades for the student's course
if (empty($assigned_subject_ids)) {
    $grades = [];
} else {
    $placeholders = str_repeat('?,', count($assigned_subject_ids) - 1) . '?';
    $query = "SELECT s.subject_id, s.name as subject_name, g.grade, g.feedback 
              FROM Subjects s 
              LEFT JOIN grades g ON g.subject_id = s.subject_id AND g.student_id = ?
              WHERE s.course = (SELECT course FROM students WHERE student_id = ?)
              AND s.subject_id IN ($placeholders)
              ORDER BY s.name";

    $params = array_merge([$student_id, $student_id], $assigned_subject_ids);
    $types = str_repeat('i', count($assigned_subject_ids));
    $stmt = $conn->prepare($query);
    $stmt->bind_param('ii' . $types, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();

    $grades = [];
    while ($row = $result->fetch_assoc()) {
        $grades[] = [
            'subject_id' => $row['subject_id'],
            'grade' => $row['grade'],
            'subject' => $row['subject_name'],
            'feedback' => $row['feedback']
        ];
    }
}

header('Content-Type: application/json');
echo json_encode($grades);

$conn->close();
?> 