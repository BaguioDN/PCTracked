<?php
include 'dbConnection.php';

// Check if a search term is provided
$search_term = isset($_POST['search_term']) ? $_POST['search_term'] : '';

// Modify the query to search for students by name (first, last, or middle)
$query_students = "SELECT * FROM highschool_students 
                  WHERE course = 'Grade 12' 
                  AND (
                      first_name LIKE ? 
                      OR last_name LIKE ? 
                      OR middle_name LIKE ?
                  )
                  ORDER BY last_name, first_name, middle_name";

$stmt = $conn->prepare($query_students);
$search_pattern = "%$search_term%";
$stmt->bind_param("sss", $search_pattern, $search_pattern, $search_pattern);
$stmt->execute();
$result_students = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Grade 12</title>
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
        }

        h2 {
            color: #333;
            font-size: 1.8rem;
            margin-bottom: 20px;
            text-align: left;
        }

        .search-form {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
        }

        .search-input {
            flex: 1;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 1rem;
            transition: border-color 0.3s ease;
        }

        .search-input:focus {
            border-color: #45a049;
            outline: none;
        }

        .search-button {
            background-color: #45a049;
            color: white;
            padding: 12px 24px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 1rem;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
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
            background-color: white;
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
        }

        .no-results {
            text-align: center;
            padding: 40px;
            color: #666;
            font-size: 1.1rem;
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

        .actions {
            text-align: center;
            margin-top: 20px;
        }

        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            z-index: 1;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.4);
        }

        .modal-content {
            background-color: #fefefe;
            margin: 5% auto;
            padding: 20px;
            border: 1px solid #888;
            width: 80%;
            max-width: 600px;
            border-radius: 8px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }

        .close {
            color: #aaa;
            float: right;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
        }

        .close:hover {
            color: black;
        }

        .student-name {
            color: #45a049;
            cursor: pointer;
            text-decoration: underline;
        }

        .student-name:hover {
            color: rgb(19, 238, 19);
        }

        .grades-table {
            width: 100%;
            margin-top: 20px;
        }

        .grades-table th {
            background-color: #f8f9fa;
            padding: 12px;
            text-align: left;
        }

        .grades-table td {
            padding: 12px;
            border-bottom: 1px solid #eee;
        }

        .student-info {
            margin-bottom: 10px;
            padding: 10px;
            background-color: #f8f9fa;
            border-radius: 4px;
        }

        .student-info p {
            margin: 5px 0;
            color: #333;
        }

        .student-info .label {
            font-weight: bold;
            color: #45a049;
        }

        .grade-status {
            font-weight: bold;
        }

        .grade-passed {
            color: #45a049;
        }

        .grade-failed {
            color: #dc3545;
        }

        .modal-actions {
            margin-top: 20px;
            text-align: right;
        }

        .print-grades-button {
            background-color: #45a049;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            transition: background-color 0.3s ease;
        }

        .print-grades-button:hover {
            background-color: rgb(19, 238, 19);
        }

        @media print {
            body * {
                visibility: hidden;
            }
            .modal-content, .modal-content * {
                visibility: visible;
            }
            .modal-content {
                position: absolute;
                left: 0;
                top: 0;
            }
            .modal-actions, .close {
                display: none;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h2>Grade 12 List</h2>
            <form method="POST" class="search-form">
                <input type="text" name="search_term" class="search-input" placeholder="Search by name..." value="<?php echo htmlspecialchars($search_term); ?>">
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
                        <th>Last Name</th>
                        <th>First Name</th>
                        <th>Middle Name</th>
                        <th>Year Level</th>
                        <th>Gender</th>
                        <th>Mobile Number</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($result_students->num_rows > 0): ?>
                        <?php while ($student = $result_students->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($student['student_id']); ?></td>
                                <td><?php echo htmlspecialchars($student['last_name']); ?></td>
                                <td><?php echo htmlspecialchars($student['first_name']); ?></td>
                                <td><?php echo htmlspecialchars($student['middle_name'] ?? ''); ?></td>
                                <td><?php echo htmlspecialchars($student['course']); ?></td>
                                <td><?php echo htmlspecialchars($student['gender']); ?></td>
                                <td><?php echo htmlspecialchars($student['mobile_number']); ?></td>
                                <td>
                                    <span class="student-name" onclick="showStudentDetails(<?php echo $student['student_id']; ?>)">
                                        View Details
                                    </span>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" class="no-results">No students found</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="actions">
            <a href="javascript:history.back()" class="back-button">
                <i class="fas fa-arrow-left"></i>
                Back
            </a>
        </div>
    </div>

    <!-- Student Details Modal -->
    <div id="studentModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal()">&times;</span>
            <div id="studentDetails"></div>
        </div>
    </div>

    <script>
        function showStudentDetails(studentId) {
            const modal = document.getElementById('studentModal');
            const detailsDiv = document.getElementById('studentDetails');
            
            // Fetch student's grades
            fetch(`get_hsstudent_grades.php?student_id=${studentId}`)
                .then(response => response.json())
                .then(data => {
                    const highschool_students = data.student;
                    const grades = data.grades;
                    
                    let html = `
                        <div class="student-info">
                            <h3>Student Information</h3>
                            <p><span class="label">Name:</span> ${highschool_students.last_name}, ${highschool_students.first_name} ${highschool_students.middle_name || ''}</p>
                            <p><span class="label">Student ID:</span> ${highschool_students.student_id}</p>
                            <p><span class="label">Year Level:</span> ${highschool_students.course}</p>
                            <p><span class="label">Gender:</span> ${highschool_students.gender}</p>
                            <p><span class="label">Birthdate:</span> ${new Date(highschool_students.birthdate).toLocaleDateString()}</p>
                            <p><span class="label">Address:</span> ${highschool_students.address}</p>
                            <p><span class="label">Mobile Number:</span> ${highschool_students.mobile_number}</p>
                        </div>
                        <h3>Grades</h3>
                        <table class="grades-table">
                            <thead>
                                <tr>
                                    <th>Subject</th>
                                    <th>Grade</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                    `;
                    
                    if (grades.length > 0) {s
                        grades.forEach(grade => {
                            const status = grade.grade !== null ? (grade.grade >= 75 ? 'Passed' : 'Failed') : 'Not Graded';
                            const statusClass = grade.grade !== null ? (grade.grade >= 75 ? 'grade-passed' : 'grade-failed') : 'no-grades';
                            html += `
                                <tr>
                                    <td>${grade.subject_name}</td>
                                    <td>${grade.grade !== null ? grade.grade : 'Not Graded'}</td>
                                    <td class="grade-status ${statusClass}">${status}</td>
                                </tr>
                            `;
                        });
                    } else {
                        html += `
                            <tr>
                                <td colspan="3" class="no-results">No grades available</td>
                            </tr>
                        `;
                    }
                    
                    html += `
                            </tbody>
                        </table>
                        <div class="modal-actions">
                            <button onclick="window.print()" class="print-grades-button">
                                <i class="fas fa-print"></i>
                                Print Grades
                            </button>
                        </div>
                    `;
                    
                    detailsDiv.innerHTML = html;
                    modal.style.display = "block";
                })
                .catch(error => {
                    console.error('Error:', error);
                    detailsDiv.innerHTML = '<p class="no-results">Error loading student details</p>';
                    modal.style.display = "block";
                });
        }

        function closeModal() {
            const modal = document.getElementById('studentModal');
            modal.style.display = "none";
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('studentModal');
            if (event.target == modal) {
                modal.style.display = "none";
            }
        }
    </script>
</body>
</html>