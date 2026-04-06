<?php
session_start();
require_once __DIR__ . '/../includes/client_auth.php';
if (
    empty($_SESSION['role']) || $_SESSION['role'] !== 'Client'
    || empty($_SESSION['client_student_id']) || ($_SESSION['client_student_type'] ?? '') !== 'highschool'
) {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

include __DIR__ . '/../dbConnection.php';

$student_id = (int) $_SESSION['client_student_id'];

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
