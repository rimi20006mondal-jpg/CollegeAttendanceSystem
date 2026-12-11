<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_role(['admin']); $pageTitle = 'Subjects & Teacher Allocation';

function valid_teacher(PDO $pdo, $tid) {
    if (!$tid) return true;
    $q = $pdo->prepare("SELECT COUNT(*) FROM users WHERE id=? AND role='teacher' AND status='active'"); $q->execute([$tid]); return (bool)$q->fetchColumn();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf(); $act = $_POST['action'] ?? '';
    try {
        if ($act === 'create') {
            $code = strtoupper(trim($_POST['subject_code'] ?? '')); $name = trim($_POST['subject_name'] ?? '');
            $dept = trim($_POST['department'] ?? ''); $sem = (int)($_POST['semester'] ?? 0);
            if (!$code || !$name || !$dept || $sem < 1 || $sem > 8) throw new Exception('Complete all subject details.');
            $pdo->prepare('INSERT INTO subjects (subject_code,subject_name,department,semester) VALUES (?,?,?,?)')->execute([$code, $name, $dept, $sem]);
            flash('Subject created. Now allocate it to a cohort and teacher.');
        } elseif ($act === 'assign') {
            $sid = (int)($_POST['subject_id'] ?? 0); $cid = (int)($_POST['cohort_id'] ?? 0); $tid = (int)($_POST['teacher_id'] ?? 0) ?: null;
            $q = $pdo->prepare('SELECT * FROM subjects WHERE id=?'); $q->execute([$sid]); $s = $q->fetch();
            $q = $pdo->prepare('SELECT * FROM cohorts WHERE id=?'); $q->execute([$cid]); $c = $q->fetch();
            if (!$s || !$c) throw new Exception('Choose a valid subject and cohort.');
            if ($s['department'] !== $c['department'] || (int)$s['semester'] !== (int)$c['semester']) throw new Exception('Cohort department and semester must match the subject.');
            if (!valid_teacher($pdo, $tid)) throw new Exception('Invalid teacher.');
            $pdo->prepare('INSERT INTO subject_cohorts (subject_id,cohort_id,teacher_id) VALUES (?,?,?) ON DUPLICATE KEY UPDATE teacher_id=VALUES(teacher_id)')->execute([$sid, $cid, $tid]);
            flash('Allocation saved.');
        } elseif ($act === 'unassign') {
            $pdo->prepare('DELETE FROM subject_cohorts WHERE id=?')->execute([(int)$_POST['id']]); flash('Allocation removed.');
        } elseif ($act === 'delete') {
            $pdo->prepare('DELETE FROM subjects WHERE id=?')->execute([(int)$_POST['id']]); flash('Subject deleted along with its allocations and attendance.');
        }
    } catch (PDOException $e) { flash('Subject code already exists.', 'danger'); }
    catch (Exception $e) { flash($e->getMessage(), 'danger'); }
    go('subjects.php');
}
$depts = $pdo->query('SELECT code FROM departments ORDER BY code')->fetchAll(PDO::FETCH_COLUMN);
$cohorts = $pdo->query('SELECT id, cohort_code, department, semester FROM cohorts ORDER BY cohort_code')->fetchAll();
$teachers = $pdo->query("SELECT id, full_name FROM users WHERE role='teacher' AND status='active' ORDER BY full_name")->fetchAll();
$subjects = $pdo->query('SELECT * FROM subjects ORDER BY department, semester, subject_code')->fetchAll();
$alloc = $pdo->query('SELECT sc.id, sc.subject_id, c.cohort_code, t.full_name teacher FROM subject_cohorts sc JOIN cohorts c ON c.id=sc.cohort_id LEFT JOIN users t ON t.id=sc.teacher_id ORDER BY c.cohort_code')->fetchAll();
$by = []; foreach ($alloc as $a) $by[$a['subject_id']][] = $a;
include __DIR__ . '/includes/header.php';
?>
<div class="row g-4 mb-4">
<div class="col-lg-6"><div class="card-x"><h2><i class="bi bi-journal-plus"></i> 1. Create Subject</h2>
  <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="create">
    <div class="row g-2"><div class="col-5"><label class="form-label">Code</label><input name="subject_code" class="form-control" placeholder="BCAC301" required></div>
    <div class="col-7"><label class="form-label">Subject name</label><input name="subject_name" class="form-control" placeholder="Data Structures" required></div>
    <div class="col-6"><label class="form-label">Department</label><select name="department" class="form-select"><?php foreach ($depts as $d): ?><option><?= h($d) ?></option><?php endforeach; ?></select></div>
    <div class="col-6"><label class="form-label">Semester</label><select name="semester" class="form-select"><?php for ($i = 1; $i <= 8; $i++): ?><option value="<?= $i ?>">Semester <?= $i ?></option><?php endfor; ?></select></div></div>
    <button class="btn btn-primary w-100 mt-3">Create Subject</button></form></div></div>
<div class="col-lg-6"><div class="card-x"><h2><i class="bi bi-link-45deg"></i> 2. Allocate to Cohort &amp; Teacher</h2>
  <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="assign">
    <label class="form-label">Subject</label><select name="subject_id" class="form-select mb-2" required><option value="">Choose subject</option><?php foreach ($subjects as $s): ?><option value="<?= $s['id'] ?>"><?= h($s['subject_code'] . ' - ' . $s['subject_name'] . ' (' . $s['department'] . ' Sem ' . $s['semester'] . ')') ?></option><?php endforeach; ?></select>
    <label class="form-label">Cohort / Group</label><select name="cohort_id" class="form-select mb-2" required><option value="">Choose cohort</option><?php foreach ($cohorts as $c): ?><option value="<?= $c['id'] ?>"><?= h($c['cohort_code'] . ' (' . $c['department'] . ' Sem ' . $c['semester'] . ')') ?></option><?php endforeach; ?></select>
    <label class="form-label">Teacher</label><select name="teacher_id" class="form-select mb-3"><option value="">Unassigned</option><?php foreach ($teachers as $t): ?><option value="<?= $t['id'] ?>"><?= h($t['full_name']) ?></option><?php endforeach; ?></select>
    <button class="btn btn-success w-100">Save Allocation</button></form></div></div>
</div>
<div class="card-x"><div class="d-flex justify-content-between mb-2"><h2 class="mb-0"><i class="bi bi-journals"></i> Subjects, Cohorts &amp; Faculty</h2><input class="form-control form-control-sm" style="width:200px" placeholder="Search..." data-filter="#subTable"></div>
<div class="table-responsive"><table class="table align-middle" id="subTable"><thead><tr><th>Code</th><th>Subject</th><th>Dept / Sem</th><th>Allocated to (cohort &middot; teacher)</th><th></th></tr></thead><tbody>
<?php foreach ($subjects as $s): ?><tr><td><code><?= h($s['subject_code']) ?></code></td><td><b><?= h($s['subject_name']) ?></b></td><td><?= h($s['department']) ?> &middot; Sem <?= (int)$s['semester'] ?></td>
<td><?php foreach ($by[$s['id']] ?? [] as $a): ?><form method="post" class="d-inline-block me-1 mb-1"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $a['id'] ?>"><span class="badge text-bg-light border fw-normal"><?= h($a['cohort_code']) ?> &middot; <?= h($a['teacher'] ?? 'Unassigned') ?> <button name="action" value="unassign" class="btn btn-sm p-0 ms-1 text-danger" title="Remove" onclick="return confirm('Remove this allocation?')"><i class="bi bi-x-circle-fill"></i></button></span></form><?php endforeach; if (empty($by[$s['id']])): ?><span class="text-muted small">Not allocated</span><?php endif; ?></td>
<td class="text-end"><form method="post" onsubmit="return confirm('Delete subject with all its attendance?')"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $s['id'] ?>"><button name="action" value="delete" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form></td></tr>
<?php endforeach; if (!$subjects): ?><tr><td colspan="5" class="empty">No subjects yet.</td></tr><?php endif; ?></tbody></table></div></div>
<?php include __DIR__ . '/includes/footer.php'; ?>
