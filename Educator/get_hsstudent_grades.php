<?php
include __DIR__ . '/../dbConnection.php';

if (!isset($_GET['student_id'])) {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Student ID is required']);
    exit();
}

$student_id = $_GET['student_id'];

// Get student details
$query_student = "SELECT * FROM highschool_students WHERE student_id = ?";
$stmt = $conn->prepare($query_student);
$stmt->bind_param("i", $student_id);
$stmt->execute();
$student = $stmt->get_result()->fetch_assoc();

if (!$student) {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Student not found']);
    exit();
}

// Get all subjects and grades for the student's course
$query = "SELECT s.subject_id, s.name as subject_name, g.grade, g.feedback 
          FROM Subjects s 
          LEFT JOIN grades g ON g.subject_id = s.subject_id AND g.student_id = ?
          WHERE s.course = ?
          ORDER BY s.name";

$stmt = $conn->prepare($query);
$stmt->bind_param("is", $student_id, $student['course']);
$stmt->execute();
$result = $stmt->get_result();

$grades = [];
while ($row = $result->fetch_assoc()) {
    $grades[] = [
        'subject_id' => $row['subject_id'],
        'subject_name' => $row['subject_name'],
        'grade' => $row['grade'],
        'feedback' => $row['feedback']
    ];
}

header('Content-Type: application/json');
echo json_encode([
    'student' => $student,
    'grades' => $grades
]);
?> 