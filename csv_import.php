<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_role(['admin']); $pageTitle = 'CSV Batch Import'; $result = null;

function read_csv($path) {
    $f = fopen($path, 'r'); $head = null; $rows = [];
    while (($r = fgetcsv($f)) !== false) {
        if (!array_filter($r, fn($v) => trim((string)$v) !== '')) continue;
        $r = array_map('trim', $r);
        if ($head === null) { $r[0] = preg_replace('/^\xEF\xBB\xBF/', '', $r[0]); $head = array_map('strtolower', $r); continue; }
        $rows[] = $r;
    }
    fclose($f); return [$head ?? [], $rows];
}

$cohorts = $pdo->query('SELECT id, cohort_code, department, semester FROM cohorts ORDER BY cohort_code')->fetchAll();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $type = $_POST['import_type'] ?? 'students'; $fallback = (int)($_POST['cohort_id'] ?? 0);
    $f = $_FILES['csv_file'] ?? null;
    if (!$f || $f['error'] !== UPLOAD_ERR_OK || strtolower(pathinfo($f['name'], PATHINFO_EXTENSION)) !== 'csv') { flash('Please choose a .csv file.', 'danger'); go('csv_import.php'); }
    [$head, $rows] = read_csv($f['tmp_name']);
    $need = $type === 'cohorts' ? ['cohort_code', 'academic_session', 'department', 'semester', 'group_name'] : ['username', 'full_name', 'email', 'roll_no'];
    if (array_diff($need, $head)) { flash('CSV header must include: ' . implode(', ', $need), 'danger'); go('csv_import.php'); }
    $ix = array_flip($head); $get = fn($r, $k) => isset($ix[$k]) ? ($r[$ix[$k]] ?? '') : '';
    $ok = 0; $errors = [];
    $findCohort = $pdo->prepare('SELECT id FROM cohorts WHERE cohort_code=?');
    $deptOk = $pdo->prepare('SELECT COUNT(*) FROM departments WHERE code=?');
    foreach ($rows as $n => $r) {
        $line = $n + 2;
        try {
            if ($type === 'cohorts') {
                $dept = strtoupper($get($r, 'department')); $deptOk->execute([$dept]); $sem = (int)$get($r, 'semester');
                if (!$get($r, 'cohort_code') || !$deptOk->fetchColumn()) throw new Exception('missing cohort_code or unknown department (add it under Departments first)');
                if ($sem < 1 || $sem > 8) throw new Exception('semester must be 1-8');
                $pdo->prepare('INSERT INTO cohorts (cohort_code,academic_session,department,semester,group_name) VALUES (?,?,?,?,?)')
                    ->execute([$get($r, 'cohort_code'), $get($r, 'academic_session'), $dept, $sem, $get($r, 'group_name') ?: 'G1']);
            } else {
                if (!preg_match('/^[A-Za-z0-9_.-]{3,40}$/', $get($r, 'username'))) throw new Exception('invalid username');
                if (!$get($r, 'full_name') || !$get($r, 'roll_no')) throw new Exception('full_name and roll_no are required');
                if (!filter_var($get($r, 'email'), FILTER_VALIDATE_EMAIL)) throw new Exception('invalid email');
                $cid = false;
                if ($get($r, 'cohort_code') !== '') { $findCohort->execute([$get($r, 'cohort_code')]); $cid = $findCohort->fetchColumn(); if (!$cid) throw new Exception("cohort '" . $get($r, 'cohort_code') . "' not found"); }
                elseif ($fallback) $cid = $fallback;
                if (!$cid) throw new Exception('no cohort (add a cohort_code column or pick a cohort above)');
                $pw = $get($r, 'temp_password') ?: DEFAULT_STUDENT_PASSWORD;
                if (strlen($pw) < 8) throw new Exception('temp_password must be 8+ characters');
                $pdo->prepare("INSERT INTO users (username,full_name,email,password_hash,role,cohort_id,roll_no) VALUES (?,?,?,?, 'student', ?, ?)")
                    ->execute([$get($r, 'username'), $get($r, 'full_name'), $get($r, 'email'), password_hash($pw, PASSWORD_DEFAULT), $cid, $get($r, 'roll_no')]);
            }
            $ok++;
        } catch (PDOException $e) { $errors[] = "Line $line: duplicate username, email, roll number or cohort"; }
        catch (Exception $e) { $errors[] = "Line $line: " . $e->getMessage(); }
    }
    $result = ['ok' => $ok, 'errors' => $errors, 'type' => $type];
}
include __DIR__ . '/includes/header.php';
?>
<?php if ($result): ?><div class="alert alert-<?= $result['errors'] ? 'warning' : 'success' ?> shadow-sm"><b><?= $result['ok'] ?></b> <?= h($result['type']) ?> imported, <b><?= count($result['errors']) ?></b> skipped.
  <?php if ($result['errors']): ?><ul class="mb-0 mt-2 small"><?php foreach (array_slice($result['errors'], 0, 40) as $e): ?><li><?= h($e) ?></li><?php endforeach; ?></ul><?php endif; ?></div><?php endif; ?>
<div class="row g-4">
<div class="col-lg-6"><div class="card-x"><h2><i class="bi bi-cloud-arrow-up"></i> Upload CSV Data</h2>
  <form method="post" enctype="multipart/form-data"><?= csrf_field() ?>
    <label class="form-label">What are you importing?</label>
    <select name="import_type" id="importType" class="form-select mb-3"><option value="cohorts">Cohorts (create these first)</option><option value="students" selected>Students</option></select>
    <div id="cohortBox"><label class="form-label">Default cohort (used when a row has no cohort_code)</label>
      <select name="cohort_id" class="form-select mb-3"><option value="">-- none --</option><?php foreach ($cohorts as $c): ?><option value="<?= $c['id'] ?>"><?= h($c['cohort_code'] . ' (' . $c['department'] . ' Sem ' . $c['semester'] . ')') ?></option><?php endforeach; ?></select></div>
    <label class="form-label">CSV file</label><input type="file" name="csv_file" accept=".csv" class="form-control mb-3" required>
    <button class="btn btn-success"><i class="bi bi-upload"></i> Start CSV Import</button></form></div></div>
<div class="col-lg-6"><div class="card-x"><h2><i class="bi bi-filetype-csv"></i> Required CSV formats</h2>
  <p class="fw-semibold small mb-1">Cohort format <a class="ms-2" href="samples/cohorts_template.csv" download>download template</a></p>
<pre class="tpl">cohort_code,academic_session,department,semester,group_name
BCA-2026-30-G1,2026-2030,BCA,1,G1</pre>
  <p class="fw-semibold small mb-1">Student format <a class="ms-2" href="samples/students_template.csv" download>download template</a></p>
<pre class="tpl">username,full_name,email,roll_no,cohort_code,temp_password
s201,Rahul Sharma,rahul@college.edu,BCA26001,BCA-2026-30-G1,Welcome@123</pre>
  <ul class="small text-muted mb-0"><li><b>cohort_code</b> and <b>temp_password</b> are optional. Without a password, <code><?= h(DEFAULT_STUDENT_PASSWORD) ?></code> is used.</li><li>Import cohorts first, then students. Departments must already exist.</li><li>Rows with duplicates or errors are skipped and listed after the import.</li></ul></div></div>
</div>
<?php $extraJs = '<script>var t=document.getElementById("importType"),b=document.getElementById("cohortBox");function s(){b.style.display=t.value==="students"?"":"none"}t.onchange=s;s();</script>'; include __DIR__ . '/includes/footer.php'; ?>
