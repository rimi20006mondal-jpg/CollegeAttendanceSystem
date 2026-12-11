<?php
require_login();
$u = current_user();
$pageTitle = $pageTitle ?? 'Dashboard';
$role = $u['role'] ?? 'student';

// [file, label, bootstrap-icon]
$menus = [
    'admin' => [
        ['dashboard.php',   'Dashboard',          'bi-grid-1x2-fill'],
        ['users.php',       'Users',              'bi-people-fill'],
        ['departments.php', 'Departments',        'bi-building'],
        ['cohorts.php',     'Cohorts',            'bi-diagram-3-fill'],
        ['subjects.php',    'Subjects',           'bi-journal-bookmark-fill'],
        ['csv_import.php',  'CSV Import',         'bi-cloud-arrow-up-fill'],
        ['attendance.php',  'Attendance',         'bi-calendar2-check-fill'],
        ['alerts.php',      'Low Attendance',     'bi-exclamation-triangle-fill'],
        ['http://127.0.0.1:5000/', 'AI Analytics', 'bi-robot'],
        ['materials.php',   'Course Materials',   'bi-folder2-open'],
        ['reports.php',     'Reports & Moodle',   'bi-bar-chart-fill'],
    ],
    'teacher' => [
        ['dashboard.php',   'Dashboard',          'bi-grid-1x2-fill'],
        ['attendance.php',  'Attendance',         'bi-calendar2-check-fill'],
        ['materials.php',   'Course Materials',   'bi-folder2-open'],
        ['alerts.php',      'Low Attendance',     'bi-exclamation-triangle-fill'],
        ['http://127.0.0.1:5000/', 'AI Analytics', 'bi-robot'],
        ['reports.php',     'Reports',            'bi-bar-chart-fill'],
    ],
    'student' => [
        ['dashboard.php',   'My Dashboard',       'bi-grid-1x2-fill'],
        ['materials.php',   'Course Materials',   'bi-folder2-open'],
    ],
];
$current = basename($_SERVER['PHP_SELF'] ?? 'dashboard.php');
$flashMessage = take_flash();
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?= h($pageTitle) ?> | <?= h(APP_NAME) ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet"><link href="assets/css/style.css" rel="stylesheet">
<?php if (!empty($useChart)): ?><script src="https://cdn.jsdelivr.net/npm/chart.js"></script><?php endif; ?>
</head><body>
<div class="app-shell"><aside class="sidebar" id="sidebar"><a class="brand" href="dashboard.php"><span class="brand-mark"><i class="bi bi-mortarboard-fill"></i></span><span><b>College Attendance</b><small>S Y S T E M</small></span></a>
<nav class="side-nav"><?php foreach (($menus[$role] ?? $menus['student']) as [$url, $label, $icon]): ?><a class="nav-link <?= $current === $url ? 'active' : '' ?>" href="<?= h($url) ?>"><i class="bi <?= h($icon) ?>"></i><span><?= h($label) ?></span></a><?php endforeach; ?></nav>
<div class="sidebar-bottom"><a class="nav-link <?= $current === 'profile.php' ? 'active' : '' ?>" href="profile.php"><i class="bi bi-person-gear"></i><span>My Profile</span></a><a class="nav-link" href="logout.php"><i class="bi bi-box-arrow-left"></i><span>Logout</span></a></div></aside>
<main class="main-area"><header class="topbar"><button class="menu-toggle" id="menuToggle" aria-label="Toggle menu"><i class="bi bi-list"></i></button><div><h1><?= h($pageTitle) ?></h1><p><?= date('l, d F Y') ?></p></div><div class="top-user"><div class="top-user-text"><b><?= h($u['full_name']) ?></b><span><?= h(ucfirst($role)) ?></span></div><div class="avatar"><?= h(initials($u['full_name'])) ?></div></div></header>
<div class="page-content"><?php if ($flashMessage): ?><div class="alert alert-<?= h($flashMessage['type']) ?> alert-dismissible fade show" role="alert"><?= h($flashMessage['message']) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>