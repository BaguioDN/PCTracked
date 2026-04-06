<?php
include 'dbConnection.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $user_id = $_POST['user_id'];
    $name = $_POST['name'];
    $email = $_POST['email'];
    $phone = $_POST['phone'];
    $course = $_POST['attendance'];

    // Check if the course is valid (DIT, DHRT, DAET)
    if ($course == 'DIT' || $course == 'DHRT' || $course == 'DAET') {
        // Insert student data into the correct course table
        $stmt = $conn->prepare("INSERT INTO students (user_id, name, email, phone, course) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("sssss", $user_id, $name, $email, $phone, $course);

        if ($stmt->execute()) {
            echo "<p>Student added successfully to the $course course. <a href='addStudent.php'>Go Back</a></p>";
        } else {
            echo "<p>Error: " . $stmt->error . "</p>";
        }
    } else {
        echo "<p>Invalid course name! Please choose one of the following: DIT, DHRT, or DAET.</p>";
    }

    $stmt->close();
}

$conn->close();
?>
