<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_role(['admin', 'teacher']); $u = current_user(); $pageTitle = 'Mark Attendance';

$sql = 'SELECT sc.id, sc.subject_id, sc.cohort_id, s.subject_code, s.subject_name, c.cohort_code, c.group_name FROM subject_cohorts sc JOIN subjects s ON s.id=sc.subject_id JOIN cohorts c ON c.id=sc.cohort_id';
$args = [];
if ($u['role'] === 'teacher') { $sql .= ' WHERE sc.teacher_id=?'; $args[] = $u['id']; }
$q = $pdo->prepare($sql . ' ORDER BY s.subject_name, c.cohort_code'); $q->execute($args);
$classes = []; foreach ($q->fetchAll() as $c) $classes[$c['id']] = $c;

$scId = (int)($_REQUEST['sc_id'] ?? 0); $date = $_REQUEST['att_date'] ?? date('Y-m-d');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || $date > date('Y-m-d')) $date = date('Y-m-d');
$cls = $classes[$scId] ?? null;
if ($scId && !$cls) { http_response_code(403); exit('You are not allocated to this class.'); }

function class_students(PDO $pdo, $cohortId) {
    $q = $pdo->prepare("SELECT id, full_name, roll_no FROM users WHERE cohort_id=? AND role='student' AND status='active' ORDER BY roll_no");
    $q->execute([$cohortId]); return $q->fetchAll();
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $cls) {
    verify_csrf();
    $save = $pdo->prepare('INSERT INTO attendance (student_id,subject_id,attendance_date,status,marked_by) VALUES (?,?,?,?,?) ON DUPLICATE KEY UPDATE status=VALUES(status), marked_by=VALUES(marked_by)');
    $n = 0;
    foreach (class_students($pdo, $cls['cohort_id']) as $s) {
        $st = $_POST['status'][$s['id']] ?? 'absent';
        if (!in_array($st, ['present', 'absent', 'late'], true)) $st = 'absent';
        $save->execute([$s['id'], $cls['subject_id'], $date, $st, $u['id']]); $n++;
    }
    flash("Attendance saved for $n student(s) on " . date('d M Y', strtotime($date)) . '.');
    go("attendance.php?sc_id=$scId&att_date=$date");
}
$students = []; $existing = [];
if ($cls) {
    $students = class_students($pdo, $cls['cohort_id']);
    $q = $pdo->prepare('SELECT student_id, status FROM attendance WHERE subject_id=? AND attendance_date=?'); $q->execute([$cls['subject_id'], $date]);
    foreach ($q->fetchAll() as $r) $existing[$r['student_id']] = $r['status'];
}
include __DIR__ . '/includes/header.php';
?>
<div class="card-x mb-4"><form method="get" class="row g-3 align-items-end">
  <div class="col-lg-6"><label class="form-label">Class (subject &middot; cohort)</label><select name="sc_id" class="form-select" required><option value="">Choose a class</option>
    <?php foreach ($classes as $c): ?><option value="<?= $c['id'] ?>" <?= $scId === (int)$c['id'] ? 'selected' : '' ?>><?= h($c['subject_code'] . ' - ' . $c['subject_name'] . ' | ' . $c['cohort_code']) ?></option><?php endforeach; ?></select></div>
  <div class="col-lg-3"><label class="form-label">Date</label><input type="date" name="att_date" class="form-control" value="<?= h($date) ?>" max="<?= date('Y-m-d') ?>"></div>
  <div class="col-lg-3"><button class="btn btn-primary w-100"><i class="bi bi-search"></i> Load students</button></div></form>
  <?php if (!$classes): ?><div class="alert alert-warning mt-3 mb-0 small">No classes available. The admin must allocate subjects to cohorts (and teachers) first.</div><?php endif; ?></div>
<?php if ($cls): ?>
<form method="post" class="card-x"><?= csrf_field() ?><input type="hidden" name="sc_id" value="<?= $scId ?>"><input type="hidden" name="att_date" value="<?= h($date) ?>">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div><h2 class="mb-0"><?= h($cls['subject_name']) ?></h2><div class="text-muted small"><?= h($cls['cohort_code']) ?> &middot; <?= date('l, d F Y', strtotime($date)) ?> &middot; <?= count($students) ?> students<?= $existing ? ' &middot; <span class="text-success">already marked, editing</span>' : '' ?></div></div>
    <div class="d-flex flex-wrap gap-2"><span class="sum-pill bg-success-subtle text-success">Present <span id="cnt-present">0</span></span><span class="sum-pill bg-danger-subtle text-danger">Absent <span id="cnt-absent">0</span></span><span class="sum-pill bg-warning-subtle text-warning-emphasis">Late <span id="cnt-late">0</span></span></div></div>
  <?php if (!$students): ?><div class="empty"><i class="bi bi-people"></i>No active students in this cohort yet.</div><?php else: ?>
  <div class="mb-2"><button type="button" class="btn btn-sm btn-outline-success" data-markall="present">Mark all present</button> <button type="button" class="btn btn-sm btn-outline-danger" data-markall="absent">Mark all absent</button></div>
  <div class="table-responsive"><table class="table align-middle"><thead><tr><th>Roll No</th><th>Student</th><th>Status</th></tr></thead><tbody>
  <?php foreach ($students as $s): $cur = $existing[$s['id']] ?? 'present'; ?>
    <tr class="att-row"><td><?= h($s['roll_no']) ?></td><td><b><?= h($s['full_name']) ?></b></td><td><div class="seg">
    <?php foreach (['present' => ['success', 'Present'], 'absent' => ['danger', 'Absent'], 'late' => ['warning', 'Late']] as $v => [$col, $lab]): $id = "s{$s['id']}_$v"; ?>
      <input type="radio" class="btn-check" name="status[<?= $s['id'] ?>]" id="<?= $id ?>" value="<?= $v ?>" <?= $cur === $v ? 'checked' : '' ?>><label class="btn btn-outline-<?= $col ?>" for="<?= $id ?>"><?= $lab ?></label>
    <?php endforeach; ?></div></td></tr><?php endforeach; ?></tbody></table></div>
  <button class="btn btn-primary btn-lg"><i class="bi bi-check2-circle"></i> Save Class Attendance</button><?php endif; ?>
</form><?php endif; ?>
<?php include __DIR__ . '/includes/footer.php'; ?>
