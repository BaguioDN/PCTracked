<?php
session_start();
include 'dbConnection.php';

// Define the security key for SuperAdmin registration
define('SUPERADMIN_SECURITY_KEY', 'PCTracked2025SuperAdmin');

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $last_name = trim($_POST['last_name']);
    $first_name = trim($_POST['first_name']);
    $middle_name = trim($_POST['middle_name']);
    $role = 'SuperAdmin';
    $security_key = trim($_POST['security_key']);

    // Validate the inputs
    $errors = [];

    if (empty($username) || strlen($username) < 3) {
        $errors[] = 'Username must be at least 3 characters long.';
    }

    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Valid email is required.';
    }

    if (empty($password) || strlen($password) < 8) {
        $errors[] = 'Password should be at least 8 characters long.';
    }

    if (empty($last_name) || empty($first_name)) {
        $errors[] = 'Last name and First name are required.';
    }

    if (empty($security_key)) {
        $errors[] = 'Security key is required.';
    } elseif ($security_key !== SUPERADMIN_SECURITY_KEY) {
        $errors[] = 'Invalid security key.';
    }

    // If no errors, proceed with registration
    if (empty($errors)) {
        try {
            // Check if username or email already exists
            $stmt = $pdo->prepare("SELECT * FROM users WHERE username = :username OR email = :email");
            $stmt->execute(['username' => $username, 'email' => $email]);
            
            if ($stmt->rowCount() > 0) {
                $errors[] = 'Username or Email already exists.';
            } else {
                // Hash the password
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

                // Begin transaction
                $pdo->beginTransaction();

                // Insert new SuperAdmin
                $stmt = $pdo->prepare("INSERT INTO users (username, email, password, role) VALUES (:username, :email, :password, :role)");
                $stmt->execute([
                    'username' => $username,
                    'email' => $email,
                    'password' => $hashedPassword,
                    'role' => $role
                ]);

                // Get the new user's ID
                $userId = $pdo->lastInsertId();

                // Log the registration activity
                $stmt = $pdo->prepare("INSERT INTO activity_logs (user_id, action, ip_address, user_agent) VALUES (:user_id, :action, :ip_address, :user_agent)");
                $stmt->execute([
                    'user_id' => $userId,
                    'action' => 'New SuperAdmin registration',
                    'ip_address' => $_SERVER['REMOTE_ADDR'],
                    'user_agent' => $_SERVER['HTTP_USER_AGENT']
                ]);

                $pdo->commit();

                // Set success message and redirect
                $_SESSION['success'] = 'SuperAdmin registration successful! Please log in.';
                header("Location: index.php");
                exit();
            }
        } catch (PDOException $e) {
            $pdo->rollBack();
            $errors[] = 'An error occurred during registration. Please try again.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SuperAdmin Registration - PCTracked</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            padding: 20px;
            text-align: center;
            margin: 0;
            padding-top: 10px;
            background-color: #f8f9fa;
        }

        h1 {
            color: #333;
            margin: 100px 0 30px;
            font-size: 32px;
            font-weight: 600;
        }

        form {
            max-width: 500px;
            margin: 0 auto;
            padding: 20px;
            background-color: white;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }

        .form-group {
            margin-bottom: 1rem;
            text-align: left;
        }

        .form-label {
            display: block;
            font-weight: 500;
            margin-bottom: 0.5rem;
            color: #333;
        }

        .form-control {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid #ced4da;
            border-radius: 4px;
            font-size: 14px;
            box-sizing: border-box;
        }

        .form-control:focus {
            border-color: #4CAF50;
            box-shadow: 0 0 0 0.2rem rgba(76, 175, 80, 0.25);
            outline: none;
        }

        .form-row {
            display: flex;
            gap: 15px;
            margin-bottom: 1rem;
        }

        .form-row .form-group {
            flex: 1;
            margin-bottom: 0;
        }

        .btn {
            display: inline-block;
            padding: 10px 20px;
            font-size: 16px;
            font-weight: 500;
            text-align: center;
            text-decoration: none;
            border-radius: 4px;
            cursor: pointer;
            border: none;
            transition: background-color 0.3s ease;
            margin: 5px;
        }

        .btn-primary {
            background-color: #4CAF50;
            color: white;
            width: calc(100% - 10px);
        }

        .btn-primary:hover {
            background-color: #45a049;
        }

        .alert {
            max-width: 500px;
            margin: 20px auto;
            padding: 15px;
            border-radius: 4px;
            background-color: #f8d7da;
            border: 1px solid #f5c6cb;
            color: #721c24;
        }

        .alert p {
            margin: 0;
            font-size: 14px;
        }

        .w-100 {
            width: 100%;
        }
    </style>
</head>
<body>
    <h1>SuperAdmin Registration</h1>

    <?php if (isset($errors) && !empty($errors)): ?>
        <div class="alert">
            <?php foreach ($errors as $error): ?>
                <p><?php echo htmlspecialchars($error); ?></p>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form action="superadminregistration.php" method="POST">
        <div class="form-row">
            <div class="form-group">
                <label for="last_name" class="form-label">Last Name *</label>
                <input type="text" class="form-control" id="last_name" name="last_name" required 
                       value="<?php echo isset($_POST['last_name']) ? htmlspecialchars($_POST['last_name']) : ''; ?>">
            </div>

            <div class="form-group">
                <label for="first_name" class="form-label">First Name *</label>
                <input type="text" class="form-control" id="first_name" name="first_name" required
                       value="<?php echo isset($_POST['first_name']) ? htmlspecialchars($_POST['first_name']) : ''; ?>">
            </div>

            <div class="form-group">
                <label for="middle_name" class="form-label">Middle Name</label>
                <input type="text" class="form-control" id="middle_name" name="middle_name"
                       value="<?php echo isset($_POST['middle_name']) ? htmlspecialchars($_POST['middle_name']) : ''; ?>">
            </div>
        </div>

        <div class="form-group">
            <label for="username" class="form-label">Username</label>
            <input type="text" class="form-control" id="username" name="username" required 
                   value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>">
        </div>

        <div class="form-group">
            <label for="email" class="form-label">Email</label>
            <input type="email" class="form-control" id="email" name="email" required
                   value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
        </div>

        <div class="form-group">
            <label for="password" class="form-label">Password</label>
            <input type="password" class="form-control" id="password" name="password" 
                   placeholder="Minimum 8 characters" required>
        </div>

        <div class="form-group">
            <label for="security_key" class="form-label">Security Key</label>
            <input type="password" class="form-control" id="security_key" name="security_key" required
                   placeholder="Enter the security key">
        </div>

        <button type="submit" class="btn btn-primary">Register as SuperAdmin</button>
        <a href="index.php" class="btn btn-primary">Back to Login</a>
    </form>
</body>
</html>