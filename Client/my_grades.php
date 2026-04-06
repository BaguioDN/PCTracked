<?php
session_start();
require_once __DIR__ . '/../includes/client_auth.php';
pct_require_student_client('../index.php');

include '../dbConnection.php';

$sid = (int) $_SESSION['client_student_id'];
$type = $_SESSION['client_student_type'];
$course = $_SESSION['client_course'] ?? '';

$grade_rows = [];
if ($type === 'diploma') {
    $q = 'SELECT s.subject_id, s.name AS subject_name, g.grade
          FROM Subjects s
          LEFT JOIN grades g ON g.subject_id = s.subject_id AND g.student_id = ?
          WHERE s.course = (SELECT course FROM students WHERE student_id = ?)
          ORDER BY s.name';
    $st = $conn->prepare($q);
    $st->bind_param('ii', $sid, $sid);
    $st->execute();
    $res = $st->get_result();
    while ($row = $res->fetch_assoc()) {
        $grade_rows[] = $row;
    }
} else {
    $q = 'SELECT s.subject_id, s.name AS subject_name, g.grade
          FROM Subjects s
          LEFT JOIN grades g ON g.subject_id = s.subject_id AND g.student_id = ?
          WHERE s.course = ?
          ORDER BY s.name';
    $st = $conn->prepare($q);
    $st->bind_param('is', $sid, $course);
    $st->execute();
    $res = $st->get_result();
    while ($row = $res->fetch_assoc()) {
        $grade_rows[] = $row;
    }
}

$name = $_SESSION['name'] ?? $_SESSION['username'] ?? 'Student';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My grades · PCTracked</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; background: #f4f6f9; min-height: 100vh; }
        .top-navbar {
            position: fixed; top: 0; left: 0; width: 100%; background: #45a049; color: white;
            padding: 15px 30px; display: flex; justify-content: space-between; align-items: center;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1); z-index: 1000; border-bottom: 3px solid rgb(19, 238, 19);
        }
        .logo { font-size: 1.8rem; font-weight: bold; color: white; text-decoration: none; }
        .nav-links { display: flex; gap: 20px; list-style: none; }
        .nav-links a { color: white; text-decoration: none; padding: 8px 15px; border-radius: 5px; display: flex; align-items: center; gap: 8px; }
        .nav-links a:hover { background: rgb(19, 238, 19); }
        .wrap { margin-top: 88px; padding: 20px; max-width: 900px; margin-left: auto; margin-right: auto; }
        .card { background: #fff; border-radius: 8px; padding: 24px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); border-left: 4px solid #45a049; }
        h1 { font-size: 1.5rem; color: #333; margin-bottom: 8px; }
        .sub { color: #666; margin-bottom: 20px; font-size: 0.95rem; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #eee; }
        th { background: #f8f9fa; color: #333; }
        .status-badge { display: inline-block; padding: 4px 12px; border-radius: 999px; font-size: 0.85rem; font-weight: 600; }
        .status-pass { background: #d4edda; color: #155724; }
        .status-fail { background: #f8d7da; color: #721c24; }
        .status-pending { background: #e2e3e5; color: #383d41; }
        .empty { color: #666; padding: 20px 0; }
        .back { display: inline-flex; align-items: center; gap: 8px; margin-top: 20px; color: #45a049; font-weight: bold; text-decoration: none; }
        .datetime-display { color: white; padding: 8px 15px; border-radius: 5px; display: flex; align-items: center; gap: 8px; background: rgba(255,255,255,0.1); }
    </style>
</head>
<body>
    <nav class="top-navbar">
        <a href="../clientDashboard.php" class="logo">P C T</a>
        <ul class="nav-links">
        <a href="../clientDashboard.php"><i class="fas fa-home" aria-hidden="true"></i> Home</a>
                    <a href="studentlist.php"><i class="fas fa-user" aria-hidden="true"></i> My profile</a>
                    <a href="../logout.php"><i class="fas fa-sign-out-alt" aria-hidden="true"></i> Logout</a>
            <li class="datetime-display"><i class="fas fa-clock"></i><span id="current-datetime"></span></li>
        </ul>
    </nav>

    <div class="wrap">
        <div class="card">
            <h1>Grades for <?php echo htmlspecialchars($name); ?></h1>
            <p class="sub">
                Course: <?php echo htmlspecialchars($course); ?> · Student ID: <?php echo $sid; ?>
                <?php if ($type === 'diploma'): ?>
                    <br><small>Diploma scale (1–6): passed if grade is <strong>below 3.5</strong>; <strong>3.5–6</strong> is not passing.</small>
                <?php else: ?>
                    <br><small>Year level: passed if grade is <strong>75 or above</strong>; <strong>below 75</strong> is not passing.</small>
                <?php endif; ?>
            </p>
            <?php if (empty($grade_rows)): ?>
                <p class="empty">No subjects found for your course, or grades are not available yet.</p>
            <?php else: ?>
                <table>
                    <thead>
                        <tr><th>Subject</th><th>Grade</th><th>Status</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($grade_rows as $row): ?>
                            <?php
                            $g = $row['grade'];
                            $has_grade = $g !== null && $g !== '';
                            $gf = $has_grade ? (float) $g : null;
                            if (!$has_grade) {
                                $status_html = '<span class="status-badge status-pending">Not graded</span>';
                            } elseif ($type === 'diploma') {
                                if ($gf < 3.5) {
                                    $status_html = '<span class="status-badge status-pass">Passed</span>';
                                } else {
                                    $status_html = '<span class="status-badge status-fail">Failed</span>';
                                }
                            } else {
                                if ($gf >= 75) {
                                    $status_html = '<span class="status-badge status-pass">Passed</span>';
                                } else {
                                    $status_html = '<span class="status-badge status-fail">Failed</span>';
                                }
                            }
                            if (!$has_grade) {
                                $g_show = '';
                            } elseif ($type === 'diploma') {
                                $g_show = rtrim(rtrim(sprintf('%.4f', $gf), '0'), '.');
                            } else {
                                $g_show = rtrim(rtrim(sprintf('%.2f', $gf), '0'), '.');
                            }
                            ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row['subject_name']); ?></td>
                                <td><?php echo $has_grade ? htmlspecialchars($g_show) : '—'; ?></td>
                                <td><?php echo $status_html; ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
            <a class="back" href="studentlist.php"><i class="fas fa-arrow-left"></i> Back to my records</a>
        </div>
    </div>

    <script>
        function updateDateTime() {
            document.getElementById('current-datetime').textContent = new Date().toLocaleString('en-US', {
                weekday: 'long', year: 'numeric', month: 'long', day: 'numeric',
                hour: 'numeric', minute: 'numeric', second: 'numeric', hour12: true, timeZone: 'Asia/Manila'
            });
        }
        updateDateTime();
        setInterval(updateDateTime, 1000);
    </script>
</body>
</html>
