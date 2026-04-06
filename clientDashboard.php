<?php
require_once __DIR__ . '/includes/client_auth.php';
pct_require_student_client('index.php');

include 'dbConnection.php';

$userEmail = isset($_SESSION['email']) ? $_SESSION['email'] : 'client@example.com';
$userName = isset($_SESSION['name']) ? $_SESSION['name'] : $_SESSION['username'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PCTracked Dashboard</title>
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

        .brand-block .brand-text {
            display: none;
        }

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
            transition: background-color 0.2s ease, color 0.2s ease, transform 0.2s ease;
        }

        .dashboard-nav a:hover {
            background: rgb(19, 238, 19);
            color: #fff;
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

        .datetime-chip i {
            color: rgb(19, 238, 19);
        }

        .page-wrap {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 1.25rem 2.5rem;
        }

        .intro {
            text-align: center;
            max-width: 820px;
            margin: 0 auto 1.75rem;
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
            margin-bottom: 0.35rem;
        }

        .intro .user-email {
            font-size: 0.88rem;
            color: var(--text);
            opacity: 0.9;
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
            margin-top: 0.85rem;
            box-shadow: 0 2px 8px rgba(240, 200, 76, 0.35);
        }

        .dashboard-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
            gap: 1rem;
            max-width: 900px;
            margin: 0 auto;
        }

        .dashboard-card {
            background: #fff;
            border-radius: 12px;
            padding: 1.25rem 1.15rem;
            border: 1px solid rgba(30, 122, 58, 0.15);
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.06);
            display: flex;
            flex-direction: column;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .dashboard-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 12px 28px rgba(0, 0, 0, 0.1);
        }

        .dashboard-card .card-icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 2.5rem;
            height: 2.5rem;
            border-radius: 10px;
            background: rgba(30, 122, 58, 0.12);
            color: var(--pct-green);
            font-size: 1.15rem;
            margin-bottom: 0.75rem;
        }

        .dashboard-card h3 {
            font-size: 0.95rem;
            font-weight: 600;
            color: var(--pct-green-dark);
            line-height: 1.35;
            margin-bottom: 0.5rem;
        }

        .dashboard-card p {
            font-size: 0.88rem;
            color: var(--muted);
            line-height: 1.5;
            margin-bottom: 1rem;
            flex: 1;
        }

        .dashboard-card a.cta {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            align-self: flex-start;
            font-size: 0.88rem;
            font-weight: 700;
            color: var(--pct-green);
            text-decoration: none;
            padding: 0.45rem 0;
            transition: color 0.2s ease, gap 0.2s ease;
        }

        .dashboard-card a.cta:hover {
            color: var(--pct-green-dark);
            gap: 0.55rem;
        }

        @media (max-width: 768px) {
            .navbar-shell {
                padding: 15px;
            }

            .navbar-cluster {
                flex-direction: column;
                align-items: stretch;
            }

            .dashboard-nav {
                margin-left: 0;
                justify-content: flex-start;
            }

            .brand-block .brand-text {
                display: block;
            }

            .dashboard-nav a span.nav-label {
                display: inline;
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
                <a href="clientDashboard.php" class="brand-block">
                    <img src="logo.jpg" alt="Philippine College of Technology" class="logo" width="52" height="52">
                    <div class="brand-text">
                        <strong>PCTracked: Student Portal</strong>
                        <span>Davao City</span>
                    </div>
                </a>
                <nav class="dashboard-nav" aria-label="Main">
                    <a href="clientDashboard.php">
                        <i class="fas fa-home" aria-hidden="true"></i>
                        <span class="nav-label">Home</span>
                    </a>
                    <a href="Client/my_grades.php">
                        <i class="fas fa-user" aria-hidden="true"></i>
                        <span class="nav-label">My profile</span>
                    </a>
                    <a href="logout.php">
                        <i class="fas fa-sign-out-alt" aria-hidden="true"></i>
                        <span class="nav-label">Logout</span>
                    </a>
                    <span class="datetime-chip">
                        <i class="fas fa-clock" aria-hidden="true"></i>
                        <span id="current-datetime"></span>
                    </span>
                </nav>
            </div>
        </div>
    </header>

    <div class="page-wrap">
        <section class="intro">
            <h1>Welcome Student <?php echo htmlspecialchars($userName); ?>!</h1>
            <p class="tagline">Your student dashboard — access your records, announcements, and performance overview.</p>
            <p class="user-email"><small>Logged in as: <?php echo htmlspecialchars($userEmail); ?></small></p>
        </section>

        <section class="dashboard-grid" aria-label="Quick links">
            <article class="dashboard-card">
                <div class="card-icon" aria-hidden="true"><i class="fas fa-user-graduate"></i></div>
                <h3>My profile &amp; grades</h3>
                <p>View your information and subject grades.</p>
                <a class="cta" href="Client/studentlist.php">Open my records <i class="fas fa-arrow-right" aria-hidden="true"></i></a>
            </article>

            <article class="dashboard-card">
                <div class="card-icon" aria-hidden="true"><i class="fas fa-bullhorn"></i></div>
                <h3>Major announcements</h3>
                <p>View major upcoming events and announcements in PCT.</p>
                <a class="cta" href="Client/announcement.php">View announcements <i class="fas fa-arrow-right" aria-hidden="true"></i></a>
            </article>

            <article class="dashboard-card">
                <div class="card-icon" aria-hidden="true"><i class="fas fa-chart-line"></i></div>
                <h3>Performance overview</h3>
                <p>Track and analyze your performance and educator feedback.</p>
                <a class="cta" href="Client/reports.php">View reports <i class="fas fa-arrow-right" aria-hidden="true"></i></a>
            </article>
        </section>
    </div>

    <script>
        function updateDateTime() {
            const now = new Date();
            const options = {
                weekday: 'short',
                year: 'numeric',
                month: 'short',
                day: 'numeric',
                hour: 'numeric',
                minute: 'numeric',
                second: 'numeric',
                hour12: true,
                timeZone: 'Asia/Manila'
            };
            document.getElementById('current-datetime').textContent = now.toLocaleString('en-US', options);
        }
        updateDateTime();
        setInterval(updateDateTime, 1000);
    </script>
</body>
</html>
