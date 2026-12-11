<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_role(['admin']); $pageTitle = 'Cohorts & Groups';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    if (($_POST['action'] ?? '') === 'delete') {
        $pdo->prepare('DELETE FROM cohorts WHERE id=?')->execute([(int)$_POST['id']]);
        flash('Cohort deleted. Its students stay in the system but are now unassigned.');
    } else {
        $code = trim($_POST['cohort_code'] ?? ''); $sess = trim($_POST['academic_session'] ?? ''); $dept = trim($_POST['department'] ?? '');
        $sem = (int)($_POST['semester'] ?? 0); $grp = trim($_POST['group_name'] ?? '') ?: 'G1';
        $ok = $pdo->prepare('SELECT COUNT(*) FROM departments WHERE code=?'); $ok->execute([$dept]);
        if (!$code || !$sess || !$ok->fetchColumn() || $sem < 1 || $sem > 8) flash('Fill every field with valid values.', 'danger');
        else try { $pdo->prepare('INSERT INTO cohorts (cohort_code,academic_session,department,semester,group_name) VALUES (?,?,?,?,?)')->execute([$code, $sess, $dept, $sem, $grp]); flash('Cohort created.'); }
        catch (PDOException $e) { flash('That cohort identifier already exists.', 'danger'); }
    }
    go('cohorts.php');
}
$depts = $pdo->query('SELECT code FROM departments ORDER BY code')->fetchAll(PDO::FETCH_COLUMN);
$rows = $pdo->query("SELECT c.*, COUNT(u.id) n FROM cohorts c LEFT JOIN users u ON u.cohort_id=c.id AND u.role='student' GROUP BY c.id ORDER BY c.department, c.semester, c.cohort_code")->fetchAll();
include __DIR__ . '/includes/header.php';
?>
<div class="row g-4">
<div class="col-lg-4"><div class="card-x"><h2><i class="bi bi-folder-plus"></i> Add New Cohort</h2>
  <?php if (!$depts): ?><div class="alert alert-warning small">Add a department first.</div><?php endif; ?>
  <form method="post"><?= csrf_field() ?>
    <label class="form-label">Cohort identifier</label><input name="cohort_code" class="form-control mb-2" placeholder="BCA-2025-29-G1" required>
    <label class="form-label">Academic session</label><input name="academic_session" class="form-control mb-2" placeholder="2025-2029" required>
    <div class="row g-2"><div class="col-6"><label class="form-label">Department</label><select name="department" class="form-select mb-2"><?php foreach ($depts as $d): ?><option><?= h($d) ?></option><?php endforeach; ?></select></div>
    <div class="col-6"><label class="form-label">Semester</label><select name="semester" class="form-select mb-2"><?php for ($i = 1; $i <= 8; $i++): ?><option value="<?= $i ?>">Sem <?= $i ?></option><?php endfor; ?></select></div></div>
    <label class="form-label">Group / LMS section</label><input name="group_name" class="form-control mb-3" value="G1">
    <button class="btn btn-primary w-100">Create Cohort</button></form>
  <p class="small text-muted mt-3 mb-0"><i class="bi bi-info-circle"></i> Need many cohorts? Use <a href="csv_import.php">CSV Import</a>.</p></div></div>
<div class="col-lg-8"><div class="card-x"><h2><i class="bi bi-diagram-3"></i> Active Cohorts</h2>
  <div class="table-responsive"><table class="table align-middle"><thead><tr><th>Identifier</th><th>Session</th><th>Dept / Sem</th><th>Group</th><th>Students</th><th></th></tr></thead><tbody>
  <?php foreach ($rows as $r): ?><tr><td><b><?= h($r['cohort_code']) ?></b></td><td><?= h($r['academic_session']) ?></td><td><span class="badge text-bg-light border"><?= h($r['department']) ?></span> Sem <?= (int)$r['semester'] ?></td><td><?= h($r['group_name']) ?></td><td><span class="badge text-bg-primary rounded-pill"><?= $r['n'] ?></span></td>
    <td class="text-end"><form method="post" onsubmit="return confirm('Delete this cohort? Students stay but become unassigned, and its subject allocations are removed.')"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $r['id'] ?>"><button name="action" value="delete" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form></td></tr>
  <?php endforeach; if (!$rows): ?><tr><td colspan="6" class="empty">No cohorts yet.</td></tr><?php endif; ?></tbody></table></div></div></div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
