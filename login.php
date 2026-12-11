<?php
require_once __DIR__ . '/includes/bootstrap.php';
if (current_user()) go('dashboard.php');
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $q = $pdo->prepare('SELECT * FROM users WHERE username=? LIMIT 1');
    $q->execute([trim($_POST['username'] ?? '')]);
    $row = $q->fetch();
    if ($row && $row['status'] === 'active' && password_verify($_POST['password'] ?? '', $row['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['user'] = ['id' => (int)$row['id'], 'username' => $row['username'], 'full_name' => $row['full_name'],
            'email' => $row['email'], 'role' => $row['role'], 'cohort_id' => $row['cohort_id'] ? (int)$row['cohort_id'] : null, 'roll_no' => $row['roll_no']];
        go('dashboard.php');
    }
    $err = 'Invalid username or password, or the account is inactive.';
}
?>
<!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Login | <?= h(APP_NAME) ?></title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<link href="assets/css/style.css" rel="stylesheet"></head>
<body>
<div class="login-page">
  <div class="login-art">
    <div class="brand-icon mb-4" style="width:64px;height:64px;font-size:2rem"><i class="bi bi-mortarboard-fill"></i></div>
    <h1>College Attendance Login<br>System</h1>
    <p class="opacity-75 fs-5">Smart, simple and paperless attendance for every class.</p>
    </div>
  <div class="login-form">
    <form method="post" style="width:100%;max-width:380px"><?= csrf_field() ?>
      <h2 class="fw-bold mb-1">Welcome back</h2><p class="text-muted mb-4">Sign in to continue</p>
      <?php if ($err): ?><div class="alert alert-danger py-2"><i class="bi bi-exclamation-circle"></i> <?= h($err) ?></div><?php endif; ?>
      <label class="form-label">Username</label>
      <div class="input-group mb-3"><span class="input-group-text bg-white"><i class="bi bi-person"></i></span><input class="form-control" name="username" required autofocus></div>
      <label class="form-label">Password</label>
      <div class="input-group mb-4"><span class="input-group-text bg-white"><i class="bi bi-lock"></i></span><input class="form-control" type="password" name="password" required></div>
      <button class="btn btn-primary w-100 py-2">Sign In <i class="bi bi-arrow-right"></i></button>
    </form>
  </div>
</div>
</body></html>
