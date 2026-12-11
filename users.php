<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_role(['admin']); $me = current_user(); $pageTitle = 'User Management';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $act = $_POST['action'] ?? 'save'; $id = (int)($_POST['id'] ?? 0);
    if ($act === 'delete') {
        if ($id === $me['id']) flash('You cannot delete your own account.', 'danger');
        else { $pdo->prepare('DELETE FROM users WHERE id=?')->execute([$id]); flash('User deleted.'); }
    } elseif ($act === 'toggle') {
        $pdo->prepare("UPDATE users SET status=IF(status='active','inactive','active') WHERE id=? AND id<>?")->execute([$id, $me['id']]);
        flash('User status updated.');
    } else {
        $name = trim($_POST['full_name'] ?? ''); $user = trim($_POST['username'] ?? ''); $mail = trim($_POST['email'] ?? '');
        $pw = $_POST['password'] ?? ''; $role = $_POST['role'] ?? 'student';
        $roll = trim($_POST['roll_no'] ?? '') ?: null; $coh = (int)($_POST['cohort_id'] ?? 0) ?: null;
        $err = '';
        if (!$name || !preg_match('/^[A-Za-z0-9_.-]{3,40}$/', $user)) $err = 'Enter a full name and a valid username (3-40 letters, digits, . _ -).';
        elseif (!filter_var($mail, FILTER_VALIDATE_EMAIL)) $err = 'Enter a valid email address.';
        elseif (!in_array($role, ['admin', 'teacher', 'student'], true)) $err = 'Invalid role.';
        elseif (!$id && strlen($pw) < 8) $err = 'Temporary password must be at least 8 characters.';
        elseif ($id && $pw !== '' && strlen($pw) < 8) $err = 'New password must be at least 8 characters.';
        elseif ($role === 'student' && (!$roll || !$coh)) $err = 'Students need a roll number and a cohort.';
        if ($role !== 'student') { $roll = null; $coh = null; }
        if ($err) flash($err, 'danger');
        else try {
            if ($id) {
                $pdo->prepare('UPDATE users SET full_name=?,username=?,email=?,role=?,roll_no=?,cohort_id=? WHERE id=?')->execute([$name, $user, $mail, $role, $roll, $coh, $id]);
                if ($pw !== '') $pdo->prepare('UPDATE users SET password_hash=? WHERE id=?')->execute([password_hash($pw, PASSWORD_DEFAULT), $id]);
                flash('User updated.');
            } else {
                $pdo->prepare('INSERT INTO users (username,full_name,email,password_hash,role,cohort_id,roll_no) VALUES (?,?,?,?,?,?,?)')
                    ->execute([$user, $name, $mail, password_hash($pw, PASSWORD_DEFAULT), $role, $coh, $roll]);
                flash('User created.');
            }
        } catch (PDOException $e) { flash('Username, email or roll number already exists.', 'danger'); }
    }
    go('users.php');
}

$edit = null;
if (isset($_GET['edit'])) { $q = $pdo->prepare('SELECT * FROM users WHERE id=?'); $q->execute([(int)$_GET['edit']]); $edit = $q->fetch(); }
$cohorts = $pdo->query('SELECT id, cohort_code FROM cohorts ORDER BY cohort_code')->fetchAll();
$roleF = $_GET['role'] ?? '';
$sql = 'SELECT u.*, c.cohort_code FROM users u LEFT JOIN cohorts c ON c.id=u.cohort_id';
$args = [];
if (in_array($roleF, ['admin', 'teacher', 'student'], true)) { $sql .= ' WHERE u.role=?'; $args[] = $roleF; }
$q = $pdo->prepare($sql . ' ORDER BY FIELD(u.role,"admin","teacher","student"), u.full_name'); $q->execute($args); $rows = $q->fetchAll();
include __DIR__ . '/includes/header.php';
?>
<div class="row g-4">
<div class="col-lg-4"><div class="card-x"><h2><i class="bi bi-person-plus"></i> <?= $edit ? 'Edit User' : 'Create New User' ?></h2>
  <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
    <label class="form-label">Full name</label><input name="full_name" class="form-control mb-2" placeholder="e.g. Prof. Anirban Sen" value="<?= h($edit['full_name'] ?? '') ?>" required>
    <label class="form-label">Username</label><input name="username" class="form-control mb-2" value="<?= h($edit['username'] ?? '') ?>" required>
    <label class="form-label">Email</label><input type="email" name="email" class="form-control mb-2" placeholder="name@college.edu" value="<?= h($edit['email'] ?? '') ?>" required>
    <label class="form-label"><?= $edit ? 'New password (leave blank to keep)' : 'Temporary password' ?></label><input type="password" name="password" class="form-control mb-2" placeholder="Minimum 8 characters" <?= $edit ? '' : 'required' ?>>
    <label class="form-label">Role</label>
    <select name="role" id="roleSelect" class="form-select mb-2"><?php foreach (['student', 'teacher', 'admin'] as $r): ?><option value="<?= $r ?>" <?= ($edit['role'] ?? 'student') === $r ? 'selected' : '' ?>><?= ucfirst($r) ?></option><?php endforeach; ?></select>
    <div id="studentFields"><label class="form-label">Roll number</label><input name="roll_no" class="form-control mb-2" placeholder="e.g. BCA25001" value="<?= h($edit['roll_no'] ?? '') ?>">
      <label class="form-label">Cohort / Group</label><select name="cohort_id" class="form-select mb-2"><option value="">Choose cohort</option><?php foreach ($cohorts as $c): ?><option value="<?= $c['id'] ?>" <?= ($edit['cohort_id'] ?? 0) == $c['id'] ? 'selected' : '' ?>><?= h($c['cohort_code']) ?></option><?php endforeach; ?></select></div>
    <button class="btn btn-primary w-100 mt-2"><i class="bi bi-save"></i> Save User</button>
    <?php if ($edit): ?><a href="users.php" class="btn btn-link w-100">Cancel edit</a><?php endif; ?>
  </form></div></div>
<div class="col-lg-8"><div class="card-x">
  <div class="d-flex flex-wrap gap-2 justify-content-between mb-3"><h2 class="mb-0"><i class="bi bi-people"></i> System Users <span class="badge text-bg-light border"><?= count($rows) ?></span></h2>
    <div class="d-flex gap-2"><input class="form-control form-control-sm" style="width:180px" placeholder="Search..." data-filter="#userTable">
    <select class="form-select form-select-sm" style="width:130px" onchange="location='users.php?role='+this.value"><option value="">All roles</option><?php foreach (['admin', 'teacher', 'student'] as $r): ?><option value="<?= $r ?>" <?= $roleF === $r ? 'selected' : '' ?>><?= ucfirst($r) ?>s</option><?php endforeach; ?></select></div></div>
  <div class="table-responsive"><table class="table align-middle" id="userTable"><thead><tr><th>User</th><th>Role</th><th>Roll / Cohort</th><th>Status</th><th class="text-end">Actions</th></tr></thead><tbody>
  <?php foreach ($rows as $r): ?><tr>
    <td><div class="d-flex align-items-center gap-2"><div class="avatar" style="width:34px;height:34px;font-size:.75rem"><?= h(initials($r['full_name'])) ?></div><div><b><?= h($r['full_name']) ?></b><div class="small text-muted"><?= h($r['username']) ?> &middot; <?= h($r['email']) ?></div></div></div></td>
    <td><span class="role-chip role-<?= h($r['role']) ?>"><?= h($r['role']) ?></span></td>
    <td class="small"><?= h($r['roll_no']) ?><div class="text-muted"><?= h($r['cohort_code']) ?></div></td>
    <td><span class="badge rounded-pill text-bg-<?= $r['status'] === 'active' ? 'success' : 'secondary' ?>"><?= h($r['status']) ?></span></td>
    <td class="text-end text-nowrap"><a class="btn btn-sm btn-outline-primary" href="users.php?edit=<?= $r['id'] ?>"><i class="bi bi-pencil"></i></a>
    <?php if ((int)$r['id'] !== $me['id']): ?>
      <form method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $r['id'] ?>"><button name="action" value="toggle" class="btn btn-sm btn-outline-secondary" title="Activate / deactivate"><i class="bi bi-toggle-on"></i></button></form>
      <form method="post" class="d-inline" onsubmit="return confirm('Delete this user and all their attendance records?')"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $r['id'] ?>"><button name="action" value="delete" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form>
    <?php endif; ?></td></tr><?php endforeach; ?></tbody></table></div></div></div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
