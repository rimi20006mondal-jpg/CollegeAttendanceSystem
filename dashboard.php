<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login(); $u = current_user(); $pageTitle = 'Dashboard'; $useChart = false;

// ---------- ADMIN ----------
if ($u['role'] === 'admin') {
    $useChart = true;
    $cnt = fn($sql) => (int)$pdo->query($sql)->fetchColumn();
    $stats = [['Students', $cnt("SELECT COUNT(*) FROM users WHERE role='student' AND status='active'"), 'g1', 'bi-people-fill'],
              ['Teachers', $cnt("SELECT COUNT(*) FROM users WHERE role='teacher' AND status='active'"), 'g2', 'bi-person-workspace'],
              ['Cohorts', $cnt('SELECT COUNT(*) FROM cohorts'), 'g3', 'bi-diagram-3-fill'],
              ['Subjects', $cnt('SELECT COUNT(*) FROM subjects'), 'g4', 'bi-journal-bookmark-fill']];
    $trend = $pdo->query("SELECT attendance_date d, COUNT(*) t, SUM(status<>'absent') a FROM attendance WHERE attendance_date >= DATE_SUB(CURDATE(), INTERVAL 14 DAY) GROUP BY attendance_date ORDER BY attendance_date")->fetchAll();
    $dist = $pdo->query("SELECT c.department d, COUNT(u.id) n FROM cohorts c LEFT JOIN users u ON u.cohort_id=c.id AND u.role='student' GROUP BY c.department")->fetchAll();
    $low = low_students($pdo, LOW_ATTENDANCE, null, 6);
    $today = $pdo->query("SELECT COUNT(*) t, COALESCE(SUM(status<>'absent'),0) a FROM attendance WHERE attendance_date=CURDATE()")->fetch();
    $extraJs = '<script>
      new Chart(document.getElementById("trend"),{type:"line",data:{labels:' . json_encode(array_map(fn($r) => date('d M', strtotime($r['d'])), $trend)) . ',datasets:[{label:"Attendance %",data:' . json_encode(array_map(fn($r) => pct($r['a'], $r['t']), $trend)) . ',borderColor:"#4f46e5",backgroundColor:"rgba(79,70,229,.12)",fill:true,tension:.4,pointRadius:4}]},options:{plugins:{legend:{display:false}},scales:{y:{min:0,max:100}}}});
      new Chart(document.getElementById("dist"),{type:"doughnut",data:{labels:' . json_encode(array_column($dist, 'd')) . ',datasets:[{data:' . json_encode(array_map('intval', array_column($dist, 'n'))) . ',backgroundColor:["#4f46e5","#06b6d4","#f59e0b","#10b981","#ef4444"]}]},options:{cutout:"68%"}});
    </script>';
    include __DIR__ . '/includes/header.php'; ?>
<div class="hero mb-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
  <div><h2>Welcome back, <?= h(explode(' ', $u['full_name'])[0]) ?>!</h2><p>Here is how your college attendance looks today.</p></div>
  <div class="text-end"><div class="fs-2 fw-bold"><?= $today['t'] ? pct($today['a'], $today['t']) . '%' : '--' ?></div><small class="opacity-75">Today's attendance (<?= (int)$today['t'] ?> records)</small></div>
</div>
<div class="row g-3 mb-4"><?php foreach ($stats as [$l, $v, $c, $i]): ?>
  <div class="col-6 col-xl-3"><div class="stat <?= $c ?>"><i class="bi <?= $i ?> ic"></i><small><?= $l ?></small><strong><?= $v ?></strong></div></div><?php endforeach; ?></div>
<div class="row g-4 mb-4">
  <div class="col-lg-8"><div class="card-x"><h2><i class="bi bi-graph-up"></i> Attendance trend (last 14 days)</h2><?= $trend ? '<canvas id="trend" height="110"></canvas>' : '<div class="empty"><i class="bi bi-bar-chart"></i>No attendance recorded yet.</div>' ?></div></div>
  <div class="col-lg-4"><div class="card-x"><h2><i class="bi bi-pie-chart"></i> Students by department</h2><?= $dist ? '<canvas id="dist" height="200"></canvas>' : '<div class="empty">No cohorts yet.</div>' ?></div></div>
</div>
<div class="row g-4">
  <div class="col-lg-7"><div class="card-x"><div class="d-flex justify-content-between"><h2><i class="bi bi-exclamation-triangle text-danger"></i> Students below <?= LOW_ATTENDANCE ?>%</h2><a href="alerts.php" class="small">View all</a></div>
    <?php if (!$low): ?><div class="empty"><i class="bi bi-emoji-smile"></i>No students are at risk.</div><?php else: ?>
    <table class="table table-sm"><thead><tr><th>Student</th><th>Cohort</th><th style="width:40%">Attendance</th></tr></thead><tbody>
    <?php foreach ($low as $r): $p = pct($r['att'], $r['total']); ?><tr><td><b><?= h($r['full_name']) ?></b><div class="small text-muted"><?= h($r['roll_no']) ?></div></td><td class="small"><?= h($r['cohort_code']) ?></td>
      <td><div class="progress"><div class="progress-bar bg-danger" style="width:<?= $p ?>%"></div></div><small class="text-danger fw-bold"><?= $p ?>%</small></td></tr><?php endforeach; ?></tbody></table><?php endif; ?></div></div>
  <div class="col-lg-5"><div class="card-x"><h2><i class="bi bi-lightning-charge"></i> Quick actions</h2><div class="d-grid gap-2">
    <a class="btn btn-primary" href="attendance.php"><i class="bi bi-check2-square"></i> Mark attendance</a>
    <a class="btn btn-outline-primary" href="csv_import.php"><i class="bi bi-cloud-arrow-up"></i> Import students (CSV)</a>
    <a class="btn btn-outline-primary" href="users.php"><i class="bi bi-person-plus"></i> Add a user</a>
    <a class="btn btn-outline-primary" href="reports.php"><i class="bi bi-download"></i> Reports &amp; Moodle export</a></div></div></div>
</div>
<?php include __DIR__ . '/includes/footer.php'; exit; }

// ---------- TEACHER ----------
if ($u['role'] === 'teacher') {
    $q = $pdo->prepare("SELECT sc.id, s.subject_code, s.subject_name, c.cohort_code, c.group_name,
        (SELECT COUNT(*) FROM users x WHERE x.cohort_id=sc.cohort_id AND x.role='student' AND x.status='active') n,
        (SELECT COUNT(*) FROM attendance a JOIN users x ON x.id=a.student_id WHERE a.subject_id=sc.subject_id AND x.cohort_id=sc.cohort_id AND a.attendance_date=CURDATE()) today,
        (SELECT COUNT(*) FROM attendance a JOIN users x ON x.id=a.student_id WHERE a.subject_id=sc.subject_id AND x.cohort_id=sc.cohort_id) total,
        (SELECT COALESCE(SUM(a.status<>'absent'),0) FROM attendance a JOIN users x ON x.id=a.student_id WHERE a.subject_id=sc.subject_id AND x.cohort_id=sc.cohort_id) att
        FROM subject_cohorts sc JOIN subjects s ON s.id=sc.subject_id JOIN cohorts c ON c.id=sc.cohort_id WHERE sc.teacher_id=? ORDER BY s.subject_name");
    $q->execute([$u['id']]); $cls = $q->fetchAll();
    $low = low_students($pdo, LOW_ATTENDANCE, $u['id'], 5);
    include __DIR__ . '/includes/header.php'; ?>
<div class="hero mb-4"><h2>Hello, <?= h($u['full_name']) ?></h2><p>You teach <?= count($cls) ?> class<?= count($cls) == 1 ? '' : 'es' ?>. Pick one to mark today's attendance.</p></div>
<div class="row g-3 mb-4">
<?php foreach ($cls as $c): $p = pct($c['att'], $c['total']); ?>
  <div class="col-md-6 col-xl-4"><div class="subj-card"><div class="d-flex justify-content-between"><div><span class="badge text-bg-light border"><?= h($c['subject_code']) ?></span><h5 class="fw-bold mt-2 mb-0"><?= h($c['subject_name']) ?></h5><div class="small text-muted"><?= h($c['cohort_code']) ?> &middot; <?= (int)$c['n'] ?> students</div></div>
    <div class="ring ring-sm" style="--p:<?= $p ?>;--c:<?= $p >= LOW_ATTENDANCE ? '#4f46e5' : '#ef4444' ?>"><span><?= round($p) ?>%</span></div></div>
    <div class="mt-3 d-flex justify-content-between align-items-center"><?= $c['today'] ? '<span class="badge text-bg-success">Marked today</span>' : '<span class="badge text-bg-warning">Not marked today</span>' ?>
      <a class="btn btn-sm btn-primary" href="attendance.php?sc_id=<?= $c['id'] ?>">Mark attendance</a></div></div></div>
<?php endforeach; if (!$cls): ?><div class="col-12"><div class="card-x empty"><i class="bi bi-journal-x"></i>No classes are assigned to you yet. Ask the admin to allocate subjects.</div></div><?php endif; ?></div>
<?php if ($low): ?><div class="card-x"><h2><i class="bi bi-exclamation-triangle text-danger"></i> Students needing attention</h2><table class="table table-sm"><thead><tr><th>Student</th><th>Cohort</th><th>Attendance</th></tr></thead><tbody>
<?php foreach ($low as $r): ?><tr><td><b><?= h($r['full_name']) ?></b> <span class="text-muted small"><?= h($r['roll_no']) ?></span></td><td><?= h($r['cohort_code']) ?></td><td class="text-danger fw-bold"><?= pct($r['att'], $r['total']) ?>%</td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
<?php include __DIR__ . '/includes/footer.php'; exit; }

// ---------- STUDENT ----------
$q = $pdo->prepare("SELECT s.id, s.subject_code, s.subject_name, t.full_name teacher, COUNT(a.id) total, COALESCE(SUM(a.status<>'absent'),0) att, COALESCE(SUM(a.status='absent'),0) ab
    FROM subject_cohorts sc JOIN subjects s ON s.id=sc.subject_id LEFT JOIN users t ON t.id=sc.teacher_id
    LEFT JOIN attendance a ON a.subject_id=s.id AND a.student_id=? WHERE sc.cohort_id=? GROUP BY s.id, t.full_name ORDER BY s.subject_name");
$q->execute([$u['id'], $u['cohort_id'] ?? 0]); $subs = $q->fetchAll();
$tot = array_sum(array_column($subs, 'total')); $att = array_sum(array_column($subs, 'att')); $overall = pct($att, $tot);
$h = $pdo->prepare('SELECT a.attendance_date, a.status, s.subject_code, s.subject_name FROM attendance a JOIN subjects s ON s.id=a.subject_id WHERE a.student_id=? ORDER BY a.attendance_date DESC, a.id DESC LIMIT 10');
$h->execute([$u['id']]); $hist = $h->fetchAll();
include __DIR__ . '/includes/header.php'; ?>
<div class="row g-4 mb-4">
  <div class="col-lg-4"><div class="card-x text-center"><div class="ring" style="--p:<?= $overall ?>;--c:<?= $overall >= LOW_ATTENDANCE || !$tot ? '#4f46e5' : '#ef4444' ?>"><span><?= $tot ? round($overall) . '%' : '--' ?></span></div>
    <h5 class="fw-bold mt-3 mb-0"><?= h($u['full_name']) ?></h5><div class="text-muted small">Roll No. <?= h($u['roll_no']) ?></div>
    <div class="mt-3 small"><?= $att ?> attended of <?= $tot ?> classes</div>
    <?php if ($tot && $overall < LOW_ATTENDANCE): ?><div class="alert alert-danger mt-3 mb-0 py-2 small"><i class="bi bi-exclamation-triangle"></i> Your overall attendance is below <?= LOW_ATTENDANCE ?>%.</div><?php endif; ?></div></div>
  <div class="col-lg-8"><div class="card-x"><h2><i class="bi bi-journal-check"></i> Subject-wise attendance</h2><div class="row g-3">
  <?php foreach ($subs as $s): $p = pct($s['att'], $s['total']); $low = $s['total'] && $p < LOW_ATTENDANCE;
    $can = $s['total'] ? (int)floor($s['att'] / (LOW_ATTENDANCE / 100) - $s['total']) : 0;
    $need = $low ? (int)ceil((LOW_ATTENDANCE / 100 * $s['total'] - $s['att']) / (1 - LOW_ATTENDANCE / 100)) : 0; ?>
    <div class="col-md-6"><div class="subj-card"><div class="d-flex justify-content-between"><div><b><?= h($s['subject_name']) ?></b><div class="small text-muted"><?= h($s['subject_code']) ?> &middot; <?= h($s['teacher'] ?? 'Teacher not assigned') ?></div></div><span class="fw-bold text-<?= pct_color($p) ?>"><?= $s['total'] ? $p . '%' : '--' ?></span></div>
      <div class="progress my-2"><div class="progress-bar bg-<?= pct_color($p) ?>" style="width:<?= $p ?>%"></div></div>
      <div class="small text-muted"><?= (int)$s['att'] ?>/<?= (int)$s['total'] ?> attended &middot; <?= (int)$s['ab'] ?> absent</div>
      <?php if ($low): ?><div class="small text-danger mt-1">Attend the next <b><?= $need ?></b> class(es) in a row to reach <?= LOW_ATTENDANCE ?>%.</div>
      <?php elseif ($s['total']): ?><div class="small text-success mt-1">You can miss <b><?= max(0, $can) ?></b> more class(es) and stay above <?= LOW_ATTENDANCE ?>%.</div><?php endif; ?></div></div>
  <?php endforeach; if (!$subs): ?><div class="col-12 empty"><i class="bi bi-journal-x"></i>No subjects are assigned to your cohort yet.</div><?php endif; ?></div></div></div>
</div>
<div class="card-x"><h2><i class="bi bi-clock-history"></i> Recent attendance</h2>
<?php if (!$hist): ?><div class="empty">No records yet.</div><?php else: ?><table class="table table-sm"><thead><tr><th>Date</th><th>Subject</th><th>Status</th></tr></thead><tbody>
<?php foreach ($hist as $r): ?><tr><td><?= date('d M Y', strtotime($r['attendance_date'])) ?></td><td><?= h($r['subject_code'] . ' - ' . $r['subject_name']) ?></td><td><?= status_badge($r['status']) ?></td></tr><?php endforeach; ?></tbody></table><?php endif; ?></div>
<?php include __DIR__ . '/includes/footer.php'; ?>
