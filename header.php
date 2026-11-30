<?php
require_once 'auth.php';
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle ?? 'CCMS - Campus Check-in Monitoring System'; ?></title>

    <!-- Google Fonts: Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        :root {
            --sidebar-width: 260px;
            --bg-body: #F4F6F9;
            --sidebar-bg: #ffffff;
            --sidebar-border: #E2E8F0;
            --primary: #1a5276;
            --secondary: #2874a6;
            --accent: #3498db;
            --success: #27ae60;
            --warning: #f39c12;
            --danger: #e74c3c;
            --dark: #2c3e50;
            --text-heading: #1E293B;
            --text-muted: #64748B;
        }
        * { -webkit-font-smoothing: antialiased; }
        body {
            font-family: 'Inter', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            font-size: 15px;
            background: var(--bg-body);
            color: #334155;
            min-height: 100vh;
        }
        h1, h2, h3, h4, h5, h6 { color: var(--text-heading); font-weight: 700; }
        h2 { font-size: 24px; }
        .text-muted { color: var(--text-muted) !important; }
        a { text-decoration: none; }

        /* ============ LEFT SIDEBAR ============ */
        .ccms-sidebar {
            position: fixed;
            top: 0; left: 0; bottom: 0;
            width: var(--sidebar-width);
            background: var(--sidebar-bg);
            border-right: 1px solid var(--sidebar-border);
            display: flex;
            flex-direction: column;
            z-index: 1040;
            transition: transform .3s ease;
        }
        .sidebar-brand {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 22px 20px;
            border-bottom: 1px solid var(--sidebar-border);
        }
        .sidebar-brand .brand-icon {
            width: 42px; height: 42px;
            border-radius: 12px;
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            color: #fff;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.3rem;
            flex-shrink: 0;
        }
        .sidebar-brand .brand-text { line-height: 1.15; }
        .sidebar-brand .brand-text strong { font-size: 1.25rem; font-weight: 800; color: var(--text-heading); letter-spacing: .5px; }
        .sidebar-brand .brand-text small { display: block; font-size: .68rem; color: var(--text-muted); font-weight: 500; letter-spacing: .3px; }

        .sidebar-nav {
            flex: 1;
            overflow-y: auto;
            padding: 16px 12px;
        }
        .sidebar-nav .nav-section-label {
            font-size: .7rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: var(--text-muted);
            padding: 6px 14px 8px;
        }
        .sidebar-link {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 11px 14px;
            margin-bottom: 4px;
            border-radius: 10px;
            color: #475569;
            font-weight: 500;
            font-size: .95rem;
            transition: background .15s ease, color .15s ease;
        }
        .sidebar-link i {
            font-size: 1.15rem;
            width: 22px;
            text-align: center;
            flex-shrink: 0;
        }
        .sidebar-link:hover { background: #F1F5F9; color: var(--primary); }
        .sidebar-link.active {
            background: linear-gradient(90deg, var(--primary) 0%, var(--secondary) 100%);
            color: #fff;
            box-shadow: 0 4px 12px rgba(26, 82, 118, .35);
        }

        /* Profile / logout anchored at the bottom */
        .sidebar-footer {
            padding: 14px;
            border-top: 1px solid var(--sidebar-border);
        }
        .sidebar-user {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 8px 6px 12px;
        }
        .sidebar-avatar {
            width: 40px; height: 40px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--accent), var(--secondary));
            color: #fff;
            display: flex; align-items: center; justify-content: center;
            font-weight: 700;
            font-size: .95rem;
            flex-shrink: 0;
        }
        .sidebar-user .user-name {
            font-weight: 600;
            font-size: .9rem;
            color: var(--text-heading);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .sidebar-user .user-role { font-size: .75rem; color: var(--text-muted); }
        .sidebar-logout {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            width: 100%;
            padding: 9px 12px;
            border-radius: 10px;
            border: 1px solid var(--sidebar-border);
            background: #fff;
            color: var(--danger);
            font-weight: 600;
            font-size: .88rem;
            transition: background .15s ease;
        }
        .sidebar-logout:hover { background: #FEF2F2; border-color: #FECACA; }

        /* Dark overlay behind sidebar on small screens */
        .sidebar-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, .45);
            z-index: 1035;
        }

        /* ============ MAIN CONTENT ============ */
        .main-wrapper {
            margin-left: var(--sidebar-width);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            transition: margin-left .3s ease;
        }
        .content-area { flex: 1; padding: 28px; }

        /* Mobile top bar with hamburger (hidden on desktop) */
        .topbar-mobile {
            display: none;
            position: sticky;
            top: 0;
            z-index: 1030;
            align-items: center;
            gap: 10px;
            background: #fff;
            border-bottom: 1px solid var(--sidebar-border);
            padding: 10px 16px;
        }
        .topbar-mobile .brand-mini { font-weight: 800; color: var(--text-heading); font-size: 1.05rem; }

        @media (max-width: 991.98px) {
            .ccms-sidebar { transform: translateX(-100%); }
            .ccms-sidebar.show { transform: translateX(0); }
            .sidebar-overlay.show { display: block; }
            .main-wrapper { margin-left: 0; }
            .topbar-mobile { display: flex; }
            .content-area { padding: 20px 16px; }
        }

        /* ============ COMPONENTS (kept from original theme) ============ */
        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 2px 10px rgba(15, 23, 42, .06);
            transition: transform 0.3s, box-shadow 0.3s;
            background: #fff;
        }
        .card:hover { transform: translateY(-3px); box-shadow: 0 8px 20px rgba(15, 23, 42, .09); }
        .card-header { border-bottom: 1px solid #F1F5F9; }
        .stat-card { background: white; border-left: 5px solid var(--accent); }
        .stat-card.success { border-left-color: var(--success); }
        .stat-card.warning { border-left-color: var(--warning); }
        .stat-card.danger { border-left-color: var(--danger); }
        .btn-primary {
            background: linear-gradient(90deg, var(--primary) 0%, var(--secondary) 100%);
            border: none;
            border-radius: 10px;
            padding: 10px 25px;
            font-weight: 600;
        }
        .btn-scan {
            background: linear-gradient(90deg, var(--success) 0%, #2ecc71 100%);
            border: none;
            font-size: 1.2rem;
            padding: 15px 40px;
            border-radius: 50px;
            color: white;
        }
        .status-badge {
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
        }
        .status-present { background: #d4edda; color: #155724; }
        .status-late { background: #fff3cd; color: #856404; }
        .status-failed { background: #f8d7da; color: #721c24; }
        .scan-area {
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            border-radius: 20px;
            padding: 40px;
            text-align: center;
            color: white;
        }
        .scan-frame {
            width: 300px;
            height: 300px;
            border: 3px solid rgba(255,255,255,0.5);
            border-radius: 20px;
            margin: 20px auto;
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
            background: rgba(0,0,0,0.2);
        }
        .scan-laser {
            position: absolute;
            top: 0; left: 0; right: 0;
            height: 2px;
            background: #00ff88;
            box-shadow: 0 0 10px #00ff88;
            animation: laser 2s linear infinite;
            display: none;
        }
        .scanning .scan-laser { display: block; }
        @keyframes laser {
            0% { top: 0; opacity: 0; }
            10% { opacity: 1; }
            90% { opacity: 1; }
            100% { top: 100%; opacity: 0; }
        }
        .timeline { position: relative; padding-left: 30px; }
        .timeline::before {
            content: '';
            position: absolute;
            left: 10px; top: 0; bottom: 0;
            width: 2px;
            background: var(--accent);
        }
        .timeline-item { position: relative; margin-bottom: 20px; }
        .timeline-item::before {
            content: '';
            position: absolute;
            left: -24px; top: 5px;
            width: 12px; height: 12px;
            border-radius: 50%;
            background: var(--accent);
        }
        .app-footer {
            padding: 18px 28px;
            text-align: center;
            color: var(--text-muted);
            font-size: .85rem;
            border-top: 1px solid var(--sidebar-border);
            background: transparent;
        }
        .qr-display {
            background: white;
            padding: 30px;
            border-radius: 15px;
            display: inline-block;
        }
        .manual-panel {
            background: #fff3cd;
            border: 2px dashed var(--warning);
            border-radius: 15px;
            padding: 20px;
        }
        .notification-preview {
            background: #d1ecf1;
            border-left: 4px solid #0c5460;
            padding: 15px;
            border-radius: 8px;
            font-family: monospace;
            font-size: 0.9rem;
        }
        .timer-display {
            font-size: 2rem;
            font-weight: 700;
            font-family: 'Courier New', monospace;
        }
        .offline-indicator {
            position: fixed;
            bottom: 20px;
            right: 20px;
            background: var(--warning);
            color: white;
            padding: 10px 20px;
            border-radius: 10px;
            display: none;
            z-index: 1000;
        }
        .table { font-size: 14px; }
        .table thead th {
            font-size: .78rem;
            text-transform: uppercase;
            letter-spacing: .5px;
            color: var(--text-muted);
            font-weight: 700;
            border-bottom: 1px solid var(--sidebar-border);
        }
    </style>
    <?php if (isset($extraCSS)) echo $extraCSS; ?>
</head>
<body>
    <?php if (isLoggedIn()): ?>
    <!-- ============ LEFT SIDEBAR ============ -->
    <aside class="ccms-sidebar" id="ccmsSidebar">
        <!-- Brand -->
        <a class="sidebar-brand" href="dashboard.php">
            <span class="brand-icon"><i class="bi bi-shield-check"></i></span>
            <span class="brand-text">
                <strong>CCMS</strong>
                <small>Campus Check-in System</small>
            </span>
        </a>

        <!-- Navigation -->
        <nav class="sidebar-nav">
            <div class="nav-section-label">Menu</div>
            <a class="sidebar-link <?php echo $currentPage == 'dashboard.php' ? 'active' : ''; ?>" href="dashboard.php">
                <i class="bi bi-speedometer2"></i><span>Dashboard</span>
            </a>
            <?php if (in_array(getUserRole(), ['guard', 'admin'])): ?>
            <a class="sidebar-link <?php echo $currentPage == 'scan.php' ? 'active' : ''; ?>" href="scan.php">
                <i class="bi bi-qr-code-scan"></i><span>Scan QR</span>
            </a>
            <?php endif; ?>
            <?php if (in_array(getUserRole(), ['admin', 'teacher'])): ?>
            <a class="sidebar-link <?php echo $currentPage == 'students.php' ? 'active' : ''; ?>" href="students.php">
                <i class="bi bi-people"></i><span>Students</span>
            </a>
            <a class="sidebar-link <?php echo $currentPage == 'attendance.php' ? 'active' : ''; ?>" href="attendance.php">
                <i class="bi bi-calendar-check"></i><span>Attendance</span>
            </a>
            <?php endif; ?>
            <?php if (getUserRole() == 'parent'): ?>
            <a class="sidebar-link <?php echo $currentPage == 'parent_view.php' ? 'active' : ''; ?>" href="parent_view.php">
                <i class="bi bi-heart"></i><span>My Child</span>
            </a>
            <?php endif; ?>
            <?php if (getUserRole() == 'admin'): ?>
            <a class="sidebar-link <?php echo $currentPage == 'users.php' ? 'active' : ''; ?>" href="users.php">
                <i class="bi bi-person-gear"></i><span>Users</span>
            </a>
            <a class="sidebar-link <?php echo $currentPage == 'reports.php' ? 'active' : ''; ?>" href="reports.php">
                <i class="bi bi-graph-up"></i><span>Reports</span>
            </a>
            <?php endif; ?>
        </nav>

        <!-- Profile / Logout (anchored at bottom) -->
        <div class="sidebar-footer">
            <div class="sidebar-user">
                <span class="sidebar-avatar"><?php echo strtoupper(substr($_SESSION['name'] ?? 'U', 0, 1)); ?></span>
                <div class="flex-grow-1 overflow-hidden">
                    <div class="user-name"><?php echo htmlspecialchars($_SESSION['name'] ?? 'User'); ?></div>
                    <div class="user-role"><?php echo ucfirst(getUserRole()); ?></div>
                </div>
            </div>
            <a class="sidebar-logout" href="logout.php">
                <i class="bi bi-box-arrow-right"></i>Logout
            </a>
        </div>
    </aside>
    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <!-- ============ MAIN CONTENT ============ -->
    <div class="main-wrapper">
        <!-- Mobile top bar -->
        <div class="topbar-mobile">
            <button class="btn btn-sm btn-outline-secondary" id="sidebarToggle" aria-label="Toggle menu">
                <i class="bi bi-list fs-5"></i>
            </button>
            <span class="brand-mini"><i class="bi bi-shield-check me-1 text-primary"></i>CCMS</span>
        </div>

        <div class="content-area">
    <?php else: ?>
        <div class="container py-4">
    <?php endif; ?>
