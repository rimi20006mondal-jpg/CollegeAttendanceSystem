<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_role(['admin', 'teacher']); 
$u = current_user(); $pageTitle = 'Low Attendance Alerts';
$th = max(1, min(100, (int)($_GET['th'] ?? LOW_ATTENDANCE)));
$rows = low_students($pdo, $th, $u['role'] === 'teacher' ? $u['id'] : null);
include __DIR__ . '/includes/header.php';
?>
<div class="card-x">
  <form class="d-flex flex-wrap align-items-center gap-2 mb-3"><h2 class="mb-0 me-auto"><i class="bi bi-exclamation-triangle-fill text-danger"></i> Students below <?= $th ?>% attendance <span class="badge text-bg-danger"><?= count($rows) ?></span></h2>
    <label class="small text-muted">Threshold %</label><input type="number" name="th" min="1" max="100" value="<?= $th ?>" class="form-control form-control-sm" style="width:80px"><button class="btn btn-sm btn-primary">Apply</button></form>
  <?php if (!$rows): ?><div class="empty"><i class="bi bi-emoji-smile"></i>Great news. No student is below <?= $th ?>%.</div><?php else: ?>
  <div class="table-responsive"><table class="table align-middle"><thead><tr><th>Roll No</th><th>Student</th><th>Cohort</th><th>Attended</th><th style="width:30%">Attendance</th></tr></thead><tbody>
  <?php foreach ($rows as $r): $p = pct($r['att'], $r['total']); ?><tr><td><?= h($r['roll_no']) ?></td><td><b><?= h($r['full_name']) ?></b></td><td><?= h($r['cohort_code']) ?></td><td><?= (int)$r['att'] ?> / <?= (int)$r['total'] ?></td>
    <td><div class="progress"><div class="progress-bar bg-danger" style="width:<?= $p ?>%"></div></div><small class="fw-bold text-danger"><?= $p ?>%</small></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
