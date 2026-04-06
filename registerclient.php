<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student login · PCTracked</title>
    <style>
        body { font-family: Arial, sans-serif; background-color: #f8f9fa; margin: 0; padding: 24px; line-height: 1.6; color: #333; }
        .box { max-width: 560px; margin: 40px auto; background: #fff; padding: 28px; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.08); border-left: 4px solid #45a049; }
        h1 { color: #45a049; margin-top: 0; font-size: 1.5rem; }
        a { color: #45a049; font-weight: bold; }
        ul { margin: 12px 0; padding-left: 1.2rem; }
    </style>
</head>
<body>
    <div class="box">
        <h1>Student access</h1>
        <p>Only students listed in the school database can use the client portal. There is no separate registration.</p>
        <p><strong>Use on the login page:</strong></p>
        <ul>
            <li><strong>Email</strong> — the same email on file in <code>students</code> (diploma) or <code>highschool_students</code> (Grade 7–12).</li>
            <li><strong>Password</strong> — your <strong>mobile number</strong> as stored in that record (digits only are compared; spaces or dashes in the database are ignored).</li>
        </ul>
        <p>If your email or phone in the system is wrong, ask the registrar or admin to update your record.</p>
        <p><a href="index.php">← Back to login</a></p>
    </div>
</body>
</html>
