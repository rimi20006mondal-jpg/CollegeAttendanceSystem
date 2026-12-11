<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login(); $u = current_user(); $pageTitle = 'My Profile';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $q = $pdo->prepare('SELECT password_hash FROM users WHERE id=?'); $q->execute([$u['id']]);
    $new = $_POST['new_password'] ?? '';
    if (!password_verify($_POST['current_password'] ?? '', $q->fetchColumn())) flash('Current password is incorrect.', 'danger');
    elseif (strlen($new) < 8) flash('New password must be at least 8 characters.', 'danger');
    elseif ($new !== ($_POST['confirm_password'] ?? '')) flash('New passwords do not match.', 'danger');
    else { $pdo->prepare('UPDATE users SET password_hash=? WHERE id=?')->execute([password_hash($new, PASSWORD_DEFAULT), $u['id']]); flash('Password changed successfully.'); }
    go('profile.php');
}
include __DIR__ . '/includes/header.php';
?>
<div class="row g-4">
  <div class="col-lg-5"><div class="card-x text-center">
    <div class="avatar mx-auto mb-3" style="width:84px;height:84px;font-size:1.8rem"><?= h(initials($u['full_name'])) ?></div>
    <h4 class="fw-bold mb-1"><?= h($u['full_name']) ?></h4><span class="role-chip role-<?= h($u['role']) ?>"><?= h($u['role']) ?></span>
    <hr><div class="text-start small">
      <div class="mb-2"><i class="bi bi-person text-muted"></i> Username: <b><?= h($u['username']) ?></b></div>
      <div class="mb-2"><i class="bi bi-envelope text-muted"></i> Email: <b><?= h($u['email']) ?></b></div>
      <?php if ($u['roll_no']): ?><div><i class="bi bi-hash text-muted"></i> Roll No: <b><?= h($u['roll_no']) ?></b></div><?php endif; ?></div>
  </div></div>
  <div class="col-lg-7"><div class="card-x"><h2><i class="bi bi-shield-lock"></i> Change Password</h2>
    <form method="post"><?= csrf_field() ?>
      <label class="form-label">Current password</label><input type="password" name="current_password" class="form-control mb-3" required>
      <label class="form-label">New password (min 8 characters)</label><input type="password" name="new_password" class="form-control mb-3" minlength="8" required>
      <label class="form-label">Confirm new password</label><input type="password" name="confirm_password" class="form-control mb-3" minlength="8" required>
      <button class="btn btn-primary">Update Password</button></form></div></div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
