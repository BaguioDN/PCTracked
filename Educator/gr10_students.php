<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'Educator') {
    header("Location: ../index.php");
    exit();
}

include '../dbConnection.php';

// Check if a search term is provided
$search_name = isset($_POST['search_name']) ? $_POST['search_name'] : '';

// Get educator's assigned subjects for DIT course
$educator_id = $_SESSION['user_id'];
$assigned_subjects_query = "SELECT es.subject_id FROM educator_subjects es
                            INNER JOIN Subjects s ON es.subject_id = s.subject_id
                            WHERE es.user_id = ? AND s.course = 'Grade 10'";
$assigned_stmt = $conn->prepare($assigned_subjects_query);
$assigned_stmt->bind_param("i", $educator_id);
$assigned_stmt->execute();
$assigned_result = $assigned_stmt->get_result();

$assigned_subject_ids = [];
while ($row = $assigned_result->fetch_assoc()) {
    $assigned_subject_ids[] = $row['subject_id'];
}
$assigned_stmt->close();

$assigned_subjects_count = count($assigned_subject_ids);

// Modify the query to include grade information (only for assigned subjects)
if ($assigned_subjects_count > 0) {
    $placeholders = str_repeat('?,', $assigned_subjects_count - 1) . '?';
    $query_students = "SELECT s.*, 
                       (SELECT COUNT(*) FROM grades g WHERE g.student_id = s.student_id AND g.subject_id IN ($placeholders)) as total_grades,
                       $assigned_subjects_count as total_subjects
                       FROM highschool_students s 
                       WHERE s.course = 'Grade 10'";
} else {
    $query_students = "SELECT s.*, 
                       0 as total_grades,
                       0 as total_subjects
                       FROM highschool_students s 
                       WHERE s.course = 'Grade 10'";
}

if (!empty($search_name)) {
    $query_students .= " AND (s.first_name LIKE ? OR s.last_name LIKE ? OR s.middle_name LIKE ?)";
}

$query_students .= " ORDER BY s.last_name, s.first_name, s.middle_name";

$stmt = $conn->prepare($query_students);

if (!empty($search_name)) {
    $search_pattern = "%$search_name%";
    if ($assigned_subjects_count > 0) {
        $params = array_merge($assigned_subject_ids, [$search_pattern, $search_pattern, $search_pattern]);
        $types = str_repeat('i', $assigned_subjects_count) . 'sss';
        $stmt->bind_param($types, ...$params);
    } else {
        $stmt->bind_param("sss", $search_pattern, $search_pattern, $search_pattern);
    }
} else {
    if ($assigned_subjects_count > 0) {
        $stmt->bind_param(str_repeat('i', $assigned_subjects_count), ...$assigned_subject_ids);
    }
}

$stmt->execute();
$result_students = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Grade 10 Students</title>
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
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
        }

        h2 {
            color: #333;
            font-size: 1.8rem;
            margin: 0;
        }

        .search-form {
            display: flex;
            gap: 10px;
            flex: 1;
            max-width: 500px;
        }

        .search-input {
            flex: 1;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 1rem;
        }

        .search-button {
            background-color: #45a049;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .search-button:hover {
            background-color: rgb(19, 238, 19);
            transform: translateY(-2px);
        }

        .table-container {
            background-color: white;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            overflow: hidden;
            margin-bottom: 20px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }

        th {
            background-color: #f8f9fa;
            color: #333;
            font-weight: 600;
        }

        tr:hover {
            background-color: #f8f9fa;
            cursor: pointer;
        }

        .grade-indicator {
            display: inline-flex;
            align-items: center;
            margin-left: 8px;
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 0.8rem;
            font-weight: 500;
        }

        .grade-indicator i {
            margin-right: 4px;
        }

        .graded {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .lacking {
            background-color: #fff3cd;
            color: #856404;
            border: 1px solid #ffeeba;
        }

        .no-grades {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .back-button {
            display: inline-block;
            background-color: #45a049;
            color: white;
            padding: 12px 24px;
            text-decoration: none;
            border-radius: 4px;
            transition: all 0.3s ease;
        }

        .back-button:hover {
            background-color: rgb(19, 238, 19);
            transform: translateY(-2px);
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
            z-index: 1000;
        }

        .modal-content {
            background-color: white;
            margin: 50px auto;
            padding: 20px;
            border-radius: 8px;
            max-width: 600px;
            max-height: 80vh;
            overflow-y: auto;
            position: relative;
        }

        .close-modal {
            position: absolute;
            right: 20px;
            top: 20px;
            font-size: 24px;
            cursor: pointer;
            color: #666;
        }

        .grade-list {
            margin-top: 20px;
        }

        .grade-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px;
            border-bottom: 1px solid #eee;
        }

        .grade-subject {
            font-weight: bold;
        }

        .grade-value {
            color: #45a049;
        }

        @media (max-width: 768px) {
            .header {
                flex-direction: column;
                align-items: stretch;
            }

            .search-form {
                max-width: none;
            }

            .table-container {
                overflow-x: auto;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h2>Grade 10 Students</h2>
            <form method="POST" class="search-form">
                <input type="text" name="search_name" class="search-input" 
                       placeholder="Search by name..." value="<?php echo htmlspecialchars($search_name); ?>">
                <button type="submit" class="search-button">
                    <i class="fas fa-search"></i>
                    Search
                </button>
            </form>
        </div>

        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Student ID</th>
                        <th>Name</th>
                        <th>Year Level</th>
                        <th>Gender</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($result_students->num_rows > 0): ?>
                        <?php while ($student = $result_students->fetch_assoc()): 
                            $grade_status = '';
                            $status_class = '';
                            $status_icon = '';
                            
                            if ($student['total_grades'] == 0) {
                                $grade_status = 'No Grades';
                                $status_class = 'no-grades';
                                $status_icon = 'fa-times-circle';
                            } elseif ($student['total_grades'] < $student['total_subjects']) {
                                $grade_status = 'Lacking Grades';
                                $status_class = 'lacking';
                                $status_icon = 'fa-exclamation-circle';
                            } else {
                                $grade_status = 'Graded';
                                $status_class = 'graded';
                                $status_icon = 'fa-check-circle';
                            }
                        ?>
                            <tr onclick="showGrades(<?php echo $student['student_id']; ?>, '<?php echo htmlspecialchars($student['last_name'] . ', ' . $student['first_name'] . ' ' . ($student['middle_name'] ? $student['middle_name'] : '')); ?>')">
                                <td><?php echo htmlspecialchars($student['student_id']); ?></td>
                                <td><?php echo htmlspecialchars($student['last_name'] . ', ' . $student['first_name'] . ' ' . ($student['middle_name'] ? $student['middle_name'] : '')); ?></td>
                                <td><?php echo htmlspecialchars($student['course']); ?></td>
                                <td><?php echo htmlspecialchars($student['gender']); ?></td>
                                <td>
                                    <span class="grade-indicator <?php echo $status_class; ?>">
                                        <i class="fas <?php echo $status_icon; ?>"></i>
                                        <?php echo $grade_status; ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" style="text-align: center; padding: 20px;">
                                No students found
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="actions">
            <a href="studentlist.php" class="back-button">
                <i class="fas fa-arrow-left"></i>
                Back to Levels
            </a>
        </div>
    </div>

    <!-- Grade Modal -->
    <div id="gradeModal" class="modal">
        <div class="modal-content">
            <span class="close-modal" onclick="closeModal()">&times;</span>
            <h3>Grades for <span id="studentName"></span></h3>
            <div id="gradeContent" class="grade-list">
                <div class="no-grades">Loading grades...</div>
            </div>
        </div>
    </div>

    <script>
        function showGrades(studentId, studentName) {
            const modal = document.getElementById('gradeModal');
            const gradeContent = document.getElementById('gradeContent');
            const nameSpan = document.getElementById('studentName');
            
            nameSpan.textContent = studentName;
            modal.style.display = 'block';
            gradeContent.innerHTML = '<div class="no-grades">Loading grades...</div>';

            // Fetch student's grades
            fetch(`get_hsstudent_grades.php?student_id=${studentId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.length === 0) {
                        gradeContent.innerHTML = '<div class="no-grades">No subjects available for this course.</div>';
                        return;
                    }

                    let html = '';
                    data.forEach(grade => {
                        const gradeValue = grade.grade !== null ? grade.grade : 'Not graded';
                        let gradeClass = 'no-grades';
                        let statusText = '';
                        
                        if (grade.grade !== null) {
                            if (grade.grade >= 75) {
                                gradeClass = 'graded';
                                statusText = ' (Passed)';
                            } else {
                                gradeClass = 'lacking';
                                statusText = ' (Failed)';
                            }
                        }
                        
                        html += `
                            <div class="grade-item">
                                <div class="grade-subject">${grade.subject}</div>
                                <div class="${gradeClass}">${gradeValue}${statusText}</div>
                            </div>
                        `;
                    });
                    gradeContent.innerHTML = html;
                })
                .catch(error => {
                    console.error('Error:', error);
                    gradeContent.innerHTML = '<div class="no-grades">Error loading grades. Please try again.</div>';
                });
        }

        function closeModal() {
            document.getElementById('gradeModal').style.display = 'none';
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('gradeModal');
            if (event.target == modal) {
                closeModal();
            }
        }
    </script>
</body>
</html>

