<?php
session_start();
if (isset($_SESSION['role'])) {
    if ($_SESSION['role'] === 'Client' && !empty($_SESSION['client_student_id'])) {
        header("Location: clientDashboard.php");
        exit();
    }
    if (!empty($_SESSION['user_id'])) {
        switch ($_SESSION['role']) {
            case 'SuperAdmin':
                header("Location: SuperAdmin/superAdminDashboard.php");
                break;
            case 'Admin':
                header("Location: adminDB.php");
                break;
            case 'Educator':
                header("Location: educatorDashboard.php");
                break;
        }
        exit();
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    include 'dbConnection.php';
    require_once __DIR__ . '/includes/client_auth.php';

    $login = trim($_POST['username']);
    $password = $_POST['password'];
    $ip_address = $_SERVER['REMOTE_ADDR'];
    $user_agent = $_SERVER['HTTP_USER_AGENT'];

    $stmt = $pdo->prepare("SELECT * FROM users WHERE (username = :login OR email = :login) AND role IN ('SuperAdmin', 'Admin', 'Educator')");
    $stmt->execute(['login' => $login]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = $user['user_id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['email'] = $user['email'];
        unset($_SESSION['client_student_id'], $_SESSION['client_student_type'], $_SESSION['client_course'], $_SESSION['name']);

        $stmt = $pdo->prepare("INSERT INTO activity_logs (user_id, action, ip_address, user_agent) VALUES (?, ?, ?, ?)");
        $stmt->execute([$user['user_id'], 'User logged in', $ip_address, $user_agent]);

        switch ($user['role']) {
            case 'SuperAdmin':
                header("Location: SuperAdmin/superAdminDashboard.php");
                break;
            case 'Admin':
                header("Location: adminDB.php");
                break;
            case 'Educator':
                header("Location: educatorDashboard.php");
                break;
        }
        exit();
    }

    if (filter_var($login, FILTER_VALIDATE_EMAIL)) {
        $phone_norm = pct_normalize_phone_for_login($password);

        $st = $pdo->prepare("SELECT * FROM students WHERE email = :email LIMIT 1");
        $st->execute(['email' => $login]);
        $student = $st->fetch(PDO::FETCH_ASSOC);

        if ($student && $phone_norm !== '' && pct_normalize_phone_for_login($student['mobile_number']) === $phone_norm) {
            session_regenerate_id(true);
            unset($_SESSION['user_id']);
            $_SESSION['role'] = 'Client';
            $_SESSION['email'] = $student['email'];
            $_SESSION['username'] = trim($student['first_name'] . ' ' . $student['last_name']);
            $_SESSION['name'] = $_SESSION['username'];
            $_SESSION['client_student_id'] = (int) $student['student_id'];
            $_SESSION['client_student_type'] = 'diploma';
            $_SESSION['client_course'] = $student['course'];

            $stmt = $pdo->prepare("INSERT INTO activity_logs (user_id, action, ip_address, user_agent) VALUES (?, ?, ?, ?)");
            $stmt->execute([null, 'Student client logged in (diploma)', $ip_address, $user_agent]);

            header("Location: clientDashboard.php");
            exit();
        }

        $hs = $pdo->prepare("SELECT * FROM highschool_students WHERE email = :email LIMIT 1");
        $hs->execute(['email' => $login]);
        $hsStudent = $hs->fetch(PDO::FETCH_ASSOC);

        if ($hsStudent && $phone_norm !== '' && pct_normalize_phone_for_login($hsStudent['mobile_number']) === $phone_norm) {
            session_regenerate_id(true);
            unset($_SESSION['user_id']);
            $_SESSION['role'] = 'Client';
            $_SESSION['email'] = $hsStudent['email'];
            $_SESSION['username'] = trim($hsStudent['first_name'] . ' ' . $hsStudent['last_name']);
            $_SESSION['name'] = $_SESSION['username'];
            $_SESSION['client_student_id'] = (int) $hsStudent['student_id'];
            $_SESSION['client_student_type'] = 'highschool';
            $_SESSION['client_course'] = $hsStudent['course'];

            $stmt = $pdo->prepare("INSERT INTO activity_logs (user_id, action, ip_address, user_agent) VALUES (?, ?, ?, ?)");
            $stmt->execute([null, 'Student client logged in (high school)', $ip_address, $user_agent]);

            header("Location: clientDashboard.php");
            exit();
        }
    }

    $error = "Invalid email/password, or this account is not registered in the student records.";
}

$galleryImages = [];
$imagesPath = __DIR__ . DIRECTORY_SEPARATOR . 'images';
if (is_dir($imagesPath)) {
    foreach (scandir($imagesPath) as $file) {
        if ($file === '.' || $file === '..') {
            continue;
        }
        if (preg_match('/\.(jpe?g|png|gif|webp)$/i', $file)) {
            $galleryImages[] = $file;
        }
    }
    natcasesort($galleryImages);
    $galleryImages = array_values($galleryImages);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PCTracked — Sign in</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        :root {
            --pct-green: #1e7a3a;
            --pct-green-dark: #145a28;
            --pct-yellow: #f0c84c;
            --pct-yellow-soft: #fff8e6;
            --text: #1a2e1f;
            --muted: #4a5f50;
        }

        body {
            font-family: "Segoe UI", Arial, sans-serif;
            background: linear-gradient(165deg, var(--pct-yellow-soft) 0%, #e8f5e9 45%, #f4f6f9 100%);
            min-height: 100vh;
            color: var(--text);
        }

        .site-navbar {
            background-color: #45a049;
            color: #fff;
            border-bottom: 3px solid rgb(19, 238, 19);
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            margin-bottom: 1.75rem;
        }

        .navbar-shell {
            max-width: 1200px;
            margin: 0 auto;
            padding: 15px 30px;
        }

        .navbar-cluster {
            display: flex;
            flex-direction: row;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem 1.25rem;
        }

        .brand-block {
            display: flex;
            align-items: center;
            gap: 0.65rem;
            flex: 0 0 auto;
        }

        .brand-block .logo {
            width: 52px;
            height: 52px;
            object-fit: contain;
            border-radius: 50%;
            border: 2px solid rgb(19, 238, 19);
            background: #fff;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.15);
        }

        .brand-block .brand-text {
            display: none;
        }

        .brand-block .brand-text strong {
            display: block;
            font-size: 0.88rem;
            line-height: 1.25;
            color: #fff;
        }

        .brand-block .brand-text span {
            font-size: 0.72rem;
            color: rgba(255, 255, 255, 0.9);
        }

        .navbar-login {
            display: flex;
            flex-direction: column;
            gap: 0.35rem;
            flex: 0 1 auto;
            min-width: 0;
            margin-left: auto;
            align-items: flex-end;
        }

        .navbar-login .nav-login-title {
            font-size: 0.75rem;
            font-weight: 700;
            color: #fff;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            margin: 0;
            width: 100%;
            text-align: right;
        }

        .navbar-login form {
            display: flex;
            flex-direction: row;
            flex-wrap: wrap;
            align-items: center;
            justify-content: flex-end;
            gap: 0.5rem;
        }

        .navbar-login .input-group {
            flex: 1 1 140px;
            min-width: 130px;
            max-width: 220px;
        }

        .input-group {
            position: relative;
        }

        .input-group i {
            position: absolute;
            left: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: #666;
            font-size: 0.9rem;
        }

        input[type="text"],
        input[type="password"] {
            width: 100%;
            padding: 0.55rem 0.65rem 0.55rem 2.1rem;
            border: 1px solid #d8e0dc;
            border-radius: 8px;
            font-size: 0.88rem;
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
        }

        input[type="text"]:focus,
        input[type="password"]:focus {
            outline: none;
            border-color: #45a049;
            box-shadow: 0 0 0 3px rgba(69, 160, 73, 0.2);
        }

        .navbar-login button[type="submit"] {
            background: #fff;
            color: #45a049;
            padding: 0.55rem 1.1rem;
            border: none;
            border-radius: 8px;
            font-size: 0.88rem;
            font-weight: 600;
            cursor: pointer;
            transition: background-color 0.3s ease, color 0.3s ease;
            flex: 0 0 auto;
            white-space: nowrap;
            align-self: stretch;
        }

        .navbar-login button[type="submit"]:hover {
            background-color: rgb(19, 238, 19);
            color: #fff;
        }

        .navbar-login .error {
            color: #c0392b;
            text-align: right;
            margin-top: 0.25rem;
            font-size: 0.78rem;
            padding: 0.35rem 0.5rem;
            background: #fdecea;
            border-radius: 6px;
            flex: 1 1 100%;
        }

        .navbar-login .success {
            color: #1e7a3a;
            text-align: right;
            margin-top: 0.25rem;
            font-size: 0.78rem;
            padding: 0.35rem 0.5rem;
            background: #e8f5e9;
            border-radius: 6px;
            flex: 1 1 100%;
        }

        .navbar-login .register-links {
            text-align: right;
            margin-top: 0;
            font-size: 0.78rem;
            color: rgba(255, 255, 255, 0.9);
            width: 100%;
        }

        .navbar-login .register-links a {
            color: #fff;
            text-decoration: none;
            font-weight: 600;
        }

        .navbar-login .register-links a:hover {
            color: rgb(19, 238, 19);
            text-decoration: underline;
        }

        .intro {
            text-align: center;
            max-width: 820px;
            margin: 0 auto 2rem;
            padding: 0 0.25rem;
        }

        .intro h1 {
            font-size: clamp(1.35rem, 3.5vw, 1.85rem);
            color: var(--pct-green-dark);
            line-height: 1.3;
            margin-bottom: 0.5rem;
        }

        .intro .tagline {
            font-size: 0.95rem;
            color: var(--muted);
            margin-bottom: 1rem;
        }

        .intro p {
            font-size: 0.95rem;
            line-height: 1.65;
            color: var(--text);
            margin-bottom: 0.85rem;
        }

        .tesda-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            background: linear-gradient(135deg, var(--pct-yellow) 0%, #e6b82e 100%);
            color: #3d2f00;
            font-weight: 700;
            font-size: 0.8rem;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            padding: 0.45rem 0.9rem;
            border-radius: 999px;
            margin-bottom: 1rem;
            box-shadow: 0 2px 8px rgba(240, 200, 76, 0.35);
        }

        .diploma-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 1rem;
            max-width: 900px;
            margin: 0 auto 2.25rem;
        }

        .diploma-card {
            background: #fff;
            border-radius: 12px;
            padding: 1.1rem 1rem;
            border: 1px solid rgba(30, 122, 58, 0.15);
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.06);
            text-align: center;
        }

        .diploma-card .abbr {
            display: inline-block;
            background: var(--pct-green);
            color: #fff;
            font-weight: 800;
            font-size: 0.9rem;
            padding: 0.25rem 0.65rem;
            border-radius: 6px;
            margin-bottom: 0.5rem;
        }

        .diploma-card h3 {
            font-size: 0.88rem;
            font-weight: 600;
            color: var(--pct-green-dark);
            line-height: 1.35;
        }

        .gallery-section {
            margin-top: 0.5rem;
        }

        .gallery-section h2 {
            text-align: center;
            font-size: 1.05rem;
            color: var(--pct-green-dark);
            margin-bottom: 1rem;
        }

        .gallery-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
            gap: 1rem;
        }

        .gallery-grid a {
            display: block;
            border-radius: 12px;
            overflow: hidden;
            border: 1px solid rgba(30, 122, 58, 0.12);
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.07);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
            background: #fff;
        }

        .gallery-grid a:hover {
            transform: translateY(-3px);
            box-shadow: 0 12px 28px rgba(0, 0, 0, 0.12);
        }

        .gallery-grid img {
            width: 100%;
            height: 200px;
            object-fit: cover;
            display: block;
            vertical-align: middle;
        }

        .page-wrap {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 1.25rem 2.5rem;
        }

        @media (max-width: 768px) {
            .navbar-shell {
                padding: 15px;
            }

            .navbar-cluster {
                flex-direction: column;
                align-items: stretch;
            }

            .brand-block {
                justify-content: flex-start;
            }

            .brand-block .logo {
                width: 48px;
                height: 48px;
            }

            .navbar-login {
                flex: 1 1 auto;
                margin-left: 0;
                align-items: stretch;
            }

            .navbar-login .nav-login-title {
                text-align: left;
            }

            .navbar-login .register-links {
                text-align: left;
            }

            .navbar-login .error,
            .navbar-login .success {
                text-align: left;
            }

            .navbar-login form {
                flex-direction: column;
                align-items: stretch;
                justify-content: flex-start;
            }

            .navbar-login .input-group {
                max-width: none;
                flex: 1 1 100%;
            }

            .navbar-login button[type="submit"] {
                align-self: stretch;
            }

            .diploma-grid {
                grid-template-columns: 1fr;
            }

            .gallery-grid img {
                height: 180px;
            }
        }

        @media (min-width: 769px) {
            .brand-block .brand-text {
                display: block;
            }
        }

    </style>
</head>
<body>
    <header class="site-navbar">
        <div class="navbar-shell">
            <div class="navbar-cluster">
                <div class="brand-block">
                    <img src="logo.jpg" alt="Philippine College of Technology" class="logo" width="52" height="52">
                    <div class="brand-text">
                        <strong>PCTracked: Student Portal</strong>
                        <span>Davao City</span>
                    </div>
                </div>
                <div class="navbar-login">
                    <p class="nav-login-title">PCTracked — Sign in</p>
                    <?php if (isset($error)): ?>
                            <p class="error"><?php echo htmlspecialchars($error); ?></p>
                        <?php endif; ?>
                    <form method="post">
                        <div class="input-group">
                            <i class="fas fa-user" aria-hidden="true"></i>
                            <input type="text" name="username" placeholder="Username or email" required autocomplete="username">
                        </div>
                        <div class="input-group">
                            <i class="fas fa-lock" aria-hidden="true"></i>
                            <input type="password" name="password" placeholder="Password" required autocomplete="current-password">
                        </div>
                        <button type="submit">Login</button>
                        <?php if (isset($_SESSION['success'])): ?>
                            <p class="success"><?php echo htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?></p>
                        <?php endif; ?>
                    </form>
                    <div class="register-links">
                        <a href="registerclient.php">How a student can log in</a>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <div class="page-wrap">
        <section class="intro">
            <h1>Philippine College of Technology</h1>
            <p class="tagline">Quality education in Davao City — building skills for industry and community.</p>
            <span class="tesda-badge"><i class="fas fa-handshake" aria-hidden="true"></i> In partnership with TESDA</span>
            <p>
                PCT works with the <strong>Technical Education and Skills Development Authority (TESDA)</strong> to align training
                with national standards, so graduates earn recognized competencies and are ready for the workplace.
            </p>
            <p>Our <strong>TESDA-aligned diploma programs</strong> combine hands-on training and strong academic support.</p>
        </section>

        <section class="diploma-grid" aria-label="Diploma programs">
            <article class="diploma-card">
                <span class="abbr">DIT</span>
                <h3>Diploma in Information Technology</h3>
            </article>
            <article class="diploma-card">
                <span class="abbr">DHRT</span>
                <h3>Diploma in Hotel and Restaurant Technology</h3>
            </article>
            <article class="diploma-card">
                <span class="abbr">DAET</span>
                <h3>Diploma in Automobile Engineering Technology</h3>
            </article>
        </section>

        <?php if ($galleryImages !== []): ?>
            <section class="gallery-section" aria-label="Campus and programs gallery">
                <h2>Life at PCT</h2>
                <div class="gallery-grid">
                    <?php foreach ($galleryImages as $imgFile): ?>
                        <?php
                        $src = 'images/' . rawurlencode($imgFile);
                        $alt = htmlspecialchars(pathinfo($imgFile, PATHINFO_FILENAME), ENT_QUOTES, 'UTF-8');
                        ?>
                        <a href="<?php echo htmlspecialchars($src, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener noreferrer">
                            <img src="<?php echo htmlspecialchars($src, ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo $alt; ?>" loading="lazy">
                        </a>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>
    </div>
</body>
</html>