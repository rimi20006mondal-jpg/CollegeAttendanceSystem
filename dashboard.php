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
// All attendance records (no LIMIT) so the Excel-style sheet can filter by subject
$h = $pdo->prepare('SELECT a.attendance_date, a.status, s.subject_code, s.subject_name FROM attendance a JOIN subjects s ON s.id=a.subject_id WHERE a.student_id=? ORDER BY a.attendance_date DESC, a.id DESC');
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

<!-- ============ EXCEL-STYLE ATTENDANCE SHEET (replaces "Recent attendance") ============ -->
<style>
.xl-top{display:flex;flex-wrap:wrap;gap:12px;align-items:center;justify-content:space-between;margin-bottom:14px}
.xl-tools{display:flex;gap:10px;flex-wrap:wrap}
.xl-select{border:1px solid #c4b5fd;border-radius:8px;padding:7px 12px;font-size:13px;background:#faf5ff;color:#3b0764;min-width:240px}
.xl-btn{background:#16a34a;color:#fff;border:0;border-radius:8px;padding:7px 14px;font-size:13px;font-weight:600;cursor:pointer}
.xl-btn:hover{background:#15803d}
.xl-wrap{max-height:420px;overflow:auto;border:1px solid #d1d5db;border-radius:6px}
table.xl{border-collapse:collapse;width:100%;font-size:12.5px;font-family:Calibri,'Segoe UI',Arial,sans-serif;margin:0}
table.xl th,table.xl td{border:1px solid #d1d5db;padding:6px 10px;white-space:nowrap}
table.xl thead th{position:sticky;top:0;background:#e5e7eb;color:#374151;text-align:center;font-weight:600;z-index:2}
table.xl thead tr.hdr th{background:#ede9fe;color:#3b0764;top:30px}
table.xl td.rn{background:#e5e7eb;color:#6b7280;text-align:center;width:42px;font-weight:600}
.st{display:inline-block;min-width:62px;text-align:center;border-radius:4px;padding:2px 8px;font-weight:700;font-size:11.5px}
.st.present{background:#dcfce7;color:#166534}
.st.late{background:#fef3c7;color:#92400e}
.st.absent{background:#fee2e2;color:#991b1b}
table.xl tbody tr:hover td:not(.rn){background:#f5f3ff}
table.xl tfoot td{background:#f3f4f6;font-weight:700;position:sticky;bottom:0}
.xl-sum{display:flex;gap:10px;flex-wrap:wrap;margin-top:12px;font-size:12.5px}
.xl-chip{padding:5px 12px;border-radius:20px;font-weight:600}
</style>

<div class="card-x">
  <div class="xl-top">
    <h2 class="mb-0"><i class="bi bi-table"></i> Attendance sheet</h2>
    <div class="xl-tools">
      <select id="xlSubject" class="xl-select">
        <option value="">All subjects</option>
        <?php foreach ($subs as $s): ?>
          <option value="<?= h($s['subject_code']) ?>"><?= h($s['subject_code'] . ' - ' . $s['subject_name']) ?></option>
        <?php endforeach; ?>
      </select>
      <button type="button" id="xlExport" class="xl-btn"><i class="bi bi-file-earmark-excel"></i> Export to Excel (CSV)</button>
    </div>
  </div>

  <?php if (!$hist): ?>
    <div class="empty">No records yet.</div>
  <?php else: ?>
  <div class="xl-wrap">
    <table class="xl" id="xlTable">
      <thead>
        <tr><th></th><th>A</th><th>B</th><th>C</th><th>D</th></tr>
        <tr class="hdr"><th>#</th><th>Date</th><th>Subject Code</th><th>Subject Name</th><th>Status</th></tr>
      </thead>
      <tbody>
        <?php foreach ($hist as $r): $st = strtolower($r['status']); ?>
        <tr data-subject="<?= h($r['subject_code']) ?>" data-status="<?= h($st) ?>">
          <td class="rn"></td>
          <td><?= date('d M Y', strtotime($r['attendance_date'])) ?></td>
          <td><?= h($r['subject_code']) ?></td>
          <td><?= h($r['subject_name']) ?></td>
          <td style="text-align:center"><span class="st <?= h($st) ?>"><?= h(ucfirst($st)) ?></span></td>
        </tr>
        <?php endforeach; ?>
        <tr id="xlEmpty" style="display:none"><td colspan="5" class="text-center text-muted py-3">No records for this subject.</td></tr>
      </tbody>
      <tfoot>
        <tr>
          <td class="rn">&Sigma;</td>
          <td colspan="3" id="xlFootLabel">Total classes: 0</td>
          <td id="xlFootPct" style="text-align:center">0%</td>
        </tr>
      </tfoot>
    </table>
  </div>

  <div class="xl-sum">
    <span class="xl-chip" style="background:#dcfce7;color:#166534">Present: <b id="cPresent">0</b></span>
    <span class="xl-chip" style="background:#fef3c7;color:#92400e">Late: <b id="cLate">0</b></span>
    <span class="xl-chip" style="background:#fee2e2;color:#991b1b">Absent: <b id="cAbsent">0</b></span>
  </div>

  <script>
  (function () {
    const sel = document.getElementById('xlSubject');
    const rows = Array.from(document.querySelectorAll('#xlTable tbody tr[data-subject]'));
    const emptyRow = document.getElementById('xlEmpty');

    function refresh() {
      const subj = sel.value;
      let n = 0, p = 0, l = 0, a = 0;
      rows.forEach(r => {
        const show = !subj || r.dataset.subject === subj;
        r.style.display = show ? '' : 'none';
        if (show) {
          n++;
          r.querySelector('.rn').textContent = n;
          if (r.dataset.status === 'present') p++;
          else if (r.dataset.status === 'late') l++;
          else if (r.dataset.status === 'absent') a++;
        }
      });
      emptyRow.style.display = n ? 'none' : '';
      // Late counts as attended, same as the PHP rule (status <> 'absent')
      const pct = n ? Math.round(((p + l) / n) * 100) : 0;
      document.getElementById('cPresent').textContent = p;
      document.getElementById('cLate').textContent = l;
      document.getElementById('cAbsent').textContent = a;
      document.getElementById('xlFootLabel').textContent = 'Total classes: ' + n;
      document.getElementById('xlFootPct').textContent = pct + '%';
    }

    document.getElementById('xlExport').addEventListener('click', function () {
      const lines = [['Date', 'Subject Code', 'Subject Name', 'Status']];
      rows.forEach(r => {
        if (r.style.display === 'none') return;
        const c = r.querySelectorAll('td');
        lines.push([c[1].textContent, c[2].textContent, c[3].textContent, c[4].textContent.trim()]);
      });
      const csv = lines.map(row => row.map(v => '"' + v.replace(/"/g, '""') + '"').join(',')).join('\r\n');
      const blob = new Blob(['\ufeff' + csv], { type: 'text/csv;charset=utf-8;' });
      const link = document.createElement('a');
      link.href = URL.createObjectURL(blob);
      link.download = 'attendance_' + (sel.value || 'all_subjects') + '.csv';
      link.click();
    });

    sel.addEventListener('change', refresh);
    refresh();
  })();
  </script>
  <?php endif; ?>
</div>
<!-- ============ END ATTENDANCE SHEET ============ -->

<?php include __DIR__ . '/includes/footer.php'; ?>
