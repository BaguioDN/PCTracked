<?php
include 'dbConnection.php';

// Get the course from the URL, default to 'DIT' if not set
$course = $_GET['course'] ?? 'DIT';  // Default to DIT if no course is selected

// Prepare the query to fetch students by course
$query = "SELECT * FROM students WHERE course = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("s", $course);
$stmt->execute();
$result = $stmt->get_result();

// Display the students based on the selected course
echo "<h2>Students in $course Course</h2>";

if ($result->num_rows > 0) {
    // Display students in a table format
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Course</th>
                </tr>
            </thead>
            <tbody>";
    
    // Loop through the students and display each one
    while ($row = $result->fetch_assoc()) {
        echo "<tr>
                <td>{$row['user_id']}</td>
                <td>{$row['name']}</td>
                <td>{$row['email']}</td>
                <td>{$row['phone']}</td>
                <td>{$row['course']}</td>
              </tr>";
    }

    echo "</tbody></table>";
} else {
    echo "<p>No students found in this course.</p>";
}

// Close the database connection
$stmt->close();
$conn->close();
?>
