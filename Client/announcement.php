<?php
session_start();
require_once __DIR__ . '/../includes/client_auth.php';
pct_require_student_client('../index.php');

$userName = $_SESSION['name'] ?? $_SESSION['username'] ?? 'Student';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Announcements · PCTracked</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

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
            text-decoration: none;
            color: inherit;
            min-width: 0;
        }

        .brand-block .logo {
            width: 52px;
            height: 52px;
            object-fit: contain;
            border-radius: 50%;
            border: 2px solid rgb(19, 238, 19);
            background: #fff;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.15);
            flex-shrink: 0;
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

        .brand-block .brand-text { display: none; }

        .dashboard-nav {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: flex-end;
            gap: 0.5rem 0.75rem;
            margin-left: auto;
        }

        .dashboard-nav a {
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            color: #fff;
            text-decoration: none;
            font-size: 0.88rem;
            font-weight: 600;
            padding: 0.5rem 0.9rem;
            border-radius: 8px;
            background: rgba(255, 255, 255, 0.12);
            transition: background-color 0.2s ease, transform 0.2s ease;
        }

        .dashboard-nav a:hover {
            background: rgb(19, 238, 19);
            transform: translateY(-1px);
        }

        .datetime-chip {
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            font-size: 0.78rem;
            font-weight: 500;
            color: #fff;
            padding: 0.45rem 0.75rem;
            border-radius: 8px;
            background: rgba(255, 255, 255, 0.1);
            white-space: nowrap;
        }

        .datetime-chip i { color: rgb(19, 238, 19); }

        .page-wrap {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 1.25rem 2.5rem;
        }

        .page-head {
            max-width: 720px;
            margin: 0 auto 1.25rem;
            text-align: center;
        }

        .page-head h1 {
            font-size: clamp(1.35rem, 3.5vw, 1.85rem);
            color: var(--pct-green-dark);
            line-height: 1.3;
            margin-bottom: 0.5rem;
        }

        .page-head .lead {
            font-size: 0.95rem;
            color: var(--muted);
        }

        .content-panel {
            max-width: 720px;
            margin: 0 auto;
            background: #fff;
            border-radius: 12px;
            padding: 2rem 1.5rem;
            border: 1px solid rgba(30, 122, 58, 0.15);
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.06);
            text-align: center;
        }

        .content-panel .icon-wrap {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 3.5rem;
            height: 3.5rem;
            border-radius: 12px;
            background: rgba(30, 122, 58, 0.12);
            color: var(--pct-green);
            font-size: 1.5rem;
            margin-bottom: 1rem;
        }

        .content-panel h2 {
            font-size: 1.1rem;
            color: var(--pct-green-dark);
            margin-bottom: 0.65rem;
        }

        .content-panel p {
            font-size: 0.95rem;
            color: var(--muted);
            line-height: 1.6;
            max-width: 34rem;
            margin: 0 auto 1.25rem;
        }

        .tesda-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            background: linear-gradient(135deg, var(--pct-yellow) 0%, #e6b82e 100%);
            color: #3d2f00;
            font-weight: 700;
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            padding: 0.4rem 0.85rem;
            border-radius: 999px;
            margin-bottom: 1.25rem;
            box-shadow: 0 2px 8px rgba(240, 200, 76, 0.35);
        }

        .back {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            color: var(--pct-green);
            font-weight: 700;
            text-decoration: none;
            font-size: 0.9rem;
        }
        .back:hover { color: var(--pct-green-dark); }

        @media (max-width: 768px) {
            .navbar-shell { padding: 15px; }
            .navbar-cluster { flex-direction: column; align-items: stretch; }
            .dashboard-nav { margin-left: 0; justify-content: flex-start; }
            .brand-block .brand-text { display: block; }
        }

        @media (min-width: 769px) {
            .brand-block .brand-text { display: block; }
        }
    </style>
</head>
<body>
    <header class="site-navbar">
        <div class="navbar-shell">
            <div class="navbar-cluster">
                <a href="../clientDashboard.php" class="brand-block">
                    <img src="../logo.jpg" alt="Philippine College of Technology" class="logo" width="52" height="52">
                    <div class="brand-text">
                        <strong>PCTracked: Student Portal</strong>
                        <span>Announcements</span>
                    </div>
                </a>
                <nav class="dashboard-nav" aria-label="Main">
                    <a href="../clientDashboard.php"><i class="fas fa-home" aria-hidden="true"></i> Home</a>
                    <a href="studentlist.php"><i class="fas fa-user" aria-hidden="true"></i> My profile</a>
                    <a href="../logout.php"><i class="fas fa-sign-out-alt" aria-hidden="true"></i> Logout</a>
                    <span class="datetime-chip"><i class="fas fa-clock" aria-hidden="true"></i> <span id="current-datetime"></span></span>
                </nav>
            </div>
        </div>
    </header>

    <div class="page-wrap">
        <div class="page-head">
            <h1>Major announcements</h1>
            <p class="lead">Hello, <?php echo htmlspecialchars($userName); ?> — school-wide updates and events will appear here.</p>
        </div>

        <div class="content-panel">
            <span class="tesda-badge"><i class="fas fa-handshake" aria-hidden="true"></i> In partnership with TESDA</span>
            <div class="icon-wrap" aria-hidden="true"><i class="fas fa-bullhorn"></i></div>
            <h2>No announcements yet</h2>
            <p>There are no posted announcements at the moment. Please check again later for upcoming events, enrollment reminders, and other important notices from Philippine College of Technology.</p>
            <a class="back" href="../clientDashboard.php"><i class="fas fa-arrow-left" aria-hidden="true"></i> Back to dashboard</a>
        </div>
    </div>

    <script>
        function updateDateTime() {
            document.getElementById('current-datetime').textContent = new Date().toLocaleString('en-US', {
                weekday: 'short', year: 'numeric', month: 'short', day: 'numeric',
                hour: 'numeric', minute: 'numeric', second: 'numeric', hour12: true, timeZone: 'Asia/Manila'
            });
        }
        updateDateTime();
        setInterval(updateDateTime, 1000);
    </script>
</body>
</html>
