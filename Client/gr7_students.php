<?php
session_start();
require_once __DIR__ . '/../includes/client_auth.php';
pct_require_student_client('../index.php');
header('Location: my_grades.php');
exit();
