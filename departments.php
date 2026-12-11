<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_role(['admin']); $pageTitle = 'Departments';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    if (($_POST['action'] ?? '') === 'delete') {
        $q = $pdo->prepare('SELECT code FROM departments WHERE id=?'); $q->execute([(int)$_POST['id']]); $code = $q->fetchColumn();
        $used = $pdo->prepare('SELECT (SELECT COUNT(*) FROM cohorts WHERE department=?) + (SELECT COUNT(*) FROM subjects WHERE department=?)'); $used->execute([$code, $code]);
        if ((int)$used->fetchColumn() > 0) flash('This department has cohorts or subjects. Remove them first.', 'danger');
        else { $pdo->prepare('DELETE FROM departments WHERE id=?')->execute([(int)$_POST['id']]); flash('Department deleted.'); }
    } else {
        $code = strtoupper(trim($_POST['code'] ?? '')); $name = trim($_POST['name'] ?? '');
        if (!preg_match('/^[A-Z0-9]{2,20}$/', $code) || !$name) flash('Enter a short code (letters/digits) and a full name.', 'danger');
        else try { $pdo->prepare('INSERT INTO departments (code,name) VALUES (?,?)')->execute([$code, $name]); flash('Department added.'); }
        catch (PDOException $e) { flash('Department code already exists.', 'danger'); }
    }
    go('departments.php');
}
$rows = $pdo->query('SELECT d.*, (SELECT COUNT(*) FROM cohorts c WHERE c.department=d.code) cohorts, (SELECT COUNT(*) FROM subjects s WHERE s.department=d.code) subjects,
  (SELECT COUNT(*) FROM users u JOIN cohorts c ON c.id=u.cohort_id WHERE c.department=d.code AND u.role="student") students FROM departments d ORDER BY d.code')->fetchAll();
include __DIR__ . '/includes/header.php';
?>
<div class="row g-4">
<div class="col-lg-4"><div class="card-x"><h2><i class="bi bi-building-add"></i> Add Department</h2>
  <form method="post"><?= csrf_field() ?><label class="form-label">Code</label><input name="code" class="form-control mb-2" placeholder="BCA" required>
  <label class="form-label">Full name</label><input name="name" class="form-control mb-3" placeholder="Bachelor of Computer Application" required>
  <button class="btn btn-primary w-100">Add Department</button></form></div></div>
<div class="col-lg-8"><div class="row g-3">
<?php foreach ($rows as $r): ?><div class="col-md-6"><div class="card-x"><div class="d-flex justify-content-between"><div><span class="badge text-bg-primary"><?= h($r['code']) ?></span><h5 class="fw-bold mt-2"><?= h($r['name']) ?></h5></div>
  <form method="post" onsubmit="return confirm('Delete this department?')"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $r['id'] ?>"><button name="action" value="delete" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form></div>
  <div class="row text-center mt-2"><div class="col"><b class="fs-5"><?= $r['students'] ?></b><div class="small text-muted">Students</div></div><div class="col"><b class="fs-5"><?= $r['cohorts'] ?></b><div class="small text-muted">Cohorts</div></div><div class="col"><b class="fs-5"><?= $r['subjects'] ?></b><div class="small text-muted">Subjects</div></div></div></div></div>
<?php endforeach; if (!$rows): ?><div class="col-12"><div class="card-x empty"><i class="bi bi-building"></i>No departments yet.</div></div><?php endif; ?></div></div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
