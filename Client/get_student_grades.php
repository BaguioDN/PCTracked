<?php
session_start();
require_once __DIR__ . '/../includes/client_auth.php';
if (
    empty($_SESSION['role']) || $_SESSION['role'] !== 'Client'
    || empty($_SESSION['client_student_id']) || ($_SESSION['client_student_type'] ?? '') !== 'diploma'
) {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

include '../dbConnection.php';

$student_id = (int) $_SESSION['client_student_id'];

$query = "SELECT s.subject_id, s.name as subject_name, g.grade, g.feedback 
          FROM Subjects s 
          LEFT JOIN grades g ON g.subject_id = s.subject_id AND g.student_id = ?
          WHERE s.course = (SELECT course FROM students WHERE student_id = ?)
          ORDER BY s.name";

$stmt = $conn->prepare($query);
$stmt->bind_param("ii", $student_id, $student_id);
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

header('Content-Type: application/json');
echo json_encode($grades);
