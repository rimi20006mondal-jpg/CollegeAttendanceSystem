<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_role(['admin', 'teacher']); $u = current_user(); $pageTitle = 'Reports & Moodle Export';
$from = $_GET['from'] ?? ''; $to = $_GET['to'] ?? '';
$from = preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) ? $from : ''; $to = preg_match('/^\d{4}-\d{2}-\d{2}$/', $to) ? $to : '';

$sql = "SELECT s.subject_code, s.subject_name, c.cohort_code, t.full_name teacher,
        COUNT(a.id) total, COALESCE(SUM(a.status='present'),0) p, COALESCE(SUM(a.status='absent'),0) ab, COALESCE(SUM(a.status='late'),0) l
        FROM subject_cohorts sc JOIN subjects s ON s.id=sc.subject_id JOIN cohorts c ON c.id=sc.cohort_id LEFT JOIN users t ON t.id=sc.teacher_id
        LEFT JOIN users st ON st.cohort_id=sc.cohort_id AND st.role='student'
        LEFT JOIN attendance a ON a.student_id=st.id AND a.subject_id=sc.subject_id";
$args = [];
if ($from) { $sql .= ' AND a.attendance_date>=?'; $args[] = $from; }
if ($to)   { $sql .= ' AND a.attendance_date<=?'; $args[] = $to; }
if ($u['role'] === 'teacher') { $sql .= ' WHERE sc.teacher_id=?'; $args[] = $u['id']; }
$q = $pdo->prepare($sql . ' GROUP BY sc.id, s.subject_code, s.subject_name, c.cohort_code, t.full_name ORDER BY s.subject_code, c.cohort_code'); $q->execute($args);
$rows = $q->fetchAll();
$qs = http_build_query(['from' => $from, 'to' => $to]);
include __DIR__ . '/includes/header.php';
?>
<div class="row g-4 mb-4">
<div class="col-lg-7"><div class="card-x"><h2><i class="bi bi-download"></i> Export attendance data</h2>
  <form class="row g-2 mb-3"><div class="col-sm-5"><label class="form-label">From</label><input type="date" name="from" value="<?= h($from) ?>" class="form-control"></div><div class="col-sm-5"><label class="form-label">To</label><input type="date" name="to" value="<?= h($to) ?>" class="form-control"></div><div class="col-sm-2 d-flex align-items-end"><button class="btn btn-outline-primary w-100">Filter</button></div></form>
  <div class="d-flex flex-wrap gap-2">
    <a class="btn btn-success" href="export.php?type=standard&<?= $qs ?>"><i class="bi bi-filetype-csv"></i> Standard CSV</a>
    <a class="btn btn-primary" href="export.php?type=moodle_attendance&<?= $qs ?>"><i class="bi bi-box-arrow-up-right"></i> Moodle attendance CSV</a>
    <?php if ($u['role'] === 'admin'): ?><a class="btn btn-outline-primary" href="export.php?type=moodle_users">Moodle users + cohort CSV</a><a class="btn btn-outline-primary" href="export.php?type=moodle_cohorts">Moodle cohorts CSV</a><?php endif; ?></div></div></div>
<div class="col-lg-5"><div class="card-x"><h2><i class="bi bi-info-circle"></i> Moodle upload guide</h2><ol class="small text-muted ps-3 mb-0">
  <li>Admin &rarr; <b>Cohorts</b>: export the cohorts file, then in Moodle go to Site administration &rarr; Users &rarr; Cohorts &rarr; Upload cohorts.</li>
  <li>Export the users file, then Site administration &rarr; Users &rarr; Upload users. The <code>cohort1</code> column enrols each student in their cohort.</li>
  <li>The attendance CSV is a clean data file (username, idnumber, course, date, status) for your Moodle Attendance plugin or reports.</li></ol></div></div>
</div>
<div class="card-x"><h2><i class="bi bi-bar-chart-line"></i> Class attendance summary<?= $from || $to ? ' <small class="text-muted">(' . h($from ?: 'start') . ' to ' . h($to ?: 'today') . ')</small>' : '' ?></h2>
<div class="table-responsive"><table class="table align-middle"><thead><tr><th>Subject</th><th>Cohort</th><th>Teacher</th><th>Records</th><th>Present</th><th>Absent</th><th>Late</th><th style="width:20%">Attendance</th></tr></thead><tbody>
<?php foreach ($rows as $r): $p = pct($r['p'] + $r['l'], $r['total']); ?><tr><td><b><?= h($r['subject_code']) ?></b> <span class="text-muted small"><?= h($r['subject_name']) ?></span></td><td><?= h($r['cohort_code']) ?></td><td class="small"><?= h($r['teacher'] ?? '-') ?></td><td><?= $r['total'] ?></td>
  <td><span class="badge text-bg-success"><?= $r['p'] ?></span></td><td><span class="badge text-bg-danger"><?= $r['ab'] ?></span></td><td><span class="badge text-bg-warning"><?= $r['l'] ?></span></td>
  <td><?php if ($r['total']): ?><div class="progress"><div class="progress-bar bg-<?= pct_color($p) ?>" style="width:<?= $p ?>%"></div></div><small class="fw-bold"><?= $p ?>%</small><?php else: ?><span class="text-muted small">No data</span><?php endif; ?></td></tr>
<?php endforeach; if (!$rows): ?><tr><td colspan="8" class="empty">No classes found.</td></tr><?php endif; ?></tbody></table></div></div>
<?php include __DIR__ . '/includes/footer.php'; ?>
