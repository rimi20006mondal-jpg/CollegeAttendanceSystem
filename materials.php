<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login(); $u = current_user(); $pageTitle = 'Course Materials'; $useChart = false;
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
if (empty($_SESSION['mat_csrf'])) $_SESSION['mat_csrf'] = bin2hex(random_bytes(32));
$csrf = $_SESSION['mat_csrf'];

$isTeacher = $u['role'] === 'teacher';
$isAdmin   = $u['role'] === 'admin';
$maxBytes  = 10 * 1024 * 1024;   // 10 MB per file
$allowed   = ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'xls', 'xlsx', 'txt', 'csv', 'zip', 'jpg', 'jpeg', 'png'];
$dir       = __DIR__ . '/uploads/materials';

// make sure the upload folder exists and is closed to direct browser access
if (!is_dir($dir)) @mkdir($dir, 0775, true);
if (is_dir($dir) && !is_file($dir . '/.htaccess')) {
    @file_put_contents($dir . '/.htaccess', "<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\nDeny from all\n</IfModule>\n");
}

function mat_flash($type, $msg) { $_SESSION['mat_flash'] = [$type, $msg]; }
function mat_back($scId = 0) { header('Location: materials.php' . ($scId ? '?sc_id=' . (int)$scId : '')); exit; }
function mat_size($b) { $b = (int)$b; return $b >= 1048576 ? round($b / 1048576, 1) . ' MB' : max(1, round($b / 1024)) . ' KB'; }
function mat_icon($name) {
    $e = strtolower(pathinfo((string)$name, PATHINFO_EXTENSION));
    return match (true) {
        $e === 'pdf' => 'bi-file-earmark-pdf text-danger',
        in_array($e, ['doc', 'docx'], true) => 'bi-file-earmark-word text-primary',
        in_array($e, ['xls', 'xlsx', 'csv'], true) => 'bi-file-earmark-excel text-success',
        in_array($e, ['ppt', 'pptx'], true) => 'bi-file-earmark-slides text-warning',
        $e === 'zip' => 'bi-file-earmark-zip text-secondary',
        in_array($e, ['jpg', 'jpeg', 'png'], true) => 'bi-file-earmark-image text-info',
        default => 'bi-file-earmark-text text-secondary',
    };
}

// ---------------- POST: upload / delete ----------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($csrf, (string)($_POST['csrf'] ?? ''))) { mat_flash('danger', 'Session expired. Please try again.'); mat_back(); }
    $action = $_POST['action'] ?? '';

    if ($action === 'upload') {
        // ONLY teachers can upload (checked on the server, not just hidden in the UI)
        if (!$isTeacher) { http_response_code(403); mat_flash('danger', 'Only teachers can upload materials.'); mat_back(); }

        $scId  = (int)($_POST['sc_id'] ?? 0);
        $title = trim((string)($_POST['title'] ?? ''));
        $desc  = trim((string)($_POST['description'] ?? ''));

        $own = $pdo->prepare('SELECT id FROM subject_cohorts WHERE id=? AND teacher_id=?');
        $own->execute([$scId, $u['id']]);
        if (!$own->fetchColumn()) { mat_flash('danger', 'You can only post to classes assigned to you.'); mat_back(); }
        if (mb_strlen($title) < 3 || mb_strlen($title) > 150) { mat_flash('danger', 'Title must be 3 to 150 characters.'); mat_back($scId); }
        if (mb_strlen($desc) > 2000) { mat_flash('danger', 'Description is too long (max 2000 characters).'); mat_back($scId); }

        $f = $_FILES['file'] ?? null;
        $hasFile = $f && $f['error'] !== UPLOAD_ERR_NO_FILE;
        if (!$hasFile && $desc === '') { mat_flash('danger', 'Attach a file or write some information.'); mat_back($scId); }

        $orig = $stored = null; $size = null;
        if ($hasFile) {
            if ($f['error'] !== UPLOAD_ERR_OK) { mat_flash('danger', 'Upload failed (error code ' . (int)$f['error'] . '). The file may exceed the server limit.'); mat_back($scId); }
            if ($f['size'] > $maxBytes) { mat_flash('danger', 'File is too large. Maximum size is 10 MB.'); mat_back($scId); }
            $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, $allowed, true)) { mat_flash('danger', 'File type not allowed. Allowed: ' . implode(', ', $allowed) . '.'); mat_back($scId); }
            if ($ext === 'pdf' && class_exists('finfo')) {
                if ((new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']) !== 'application/pdf') { mat_flash('danger', 'That file is not a real PDF.'); mat_back($scId); }
            }
            $stored = bin2hex(random_bytes(16)) . '.' . $ext;
            if (!is_dir($dir) || !move_uploaded_file($f['tmp_name'], $dir . '/' . $stored)) { mat_flash('danger', 'Could not save the file on the server.'); mat_back($scId); }
            $orig = mb_substr(trim(preg_replace('/[^\w\s.\-()]/u', '', basename($f['name']))), 0, 200);
            if ($orig === '') $orig = 'file.' . $ext;
            $size = (int)$f['size'];
        }

        $ins = $pdo->prepare('INSERT INTO course_materials (subject_cohort_id, teacher_id, title, description, file_name, stored_name, file_size) VALUES (?,?,?,?,?,?,?)');
        $ins->execute([$scId, $u['id'], $title, $desc !== '' ? $desc : null, $orig, $stored, $size]);
        mat_flash('success', 'Material posted successfully.');
        mat_back($scId);
    }

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $q = $pdo->prepare('SELECT * FROM course_materials WHERE id=?'); $q->execute([$id]); $row = $q->fetch();
        if (!$row) { mat_flash('danger', 'Material not found.'); mat_back(); }
        // a teacher can delete only their own posts; admin can delete any (moderation)
        if (!$isAdmin && !($isTeacher && (int)$row['teacher_id'] === (int)$u['id'])) { http_response_code(403); mat_flash('danger', 'You cannot delete this material.'); mat_back(); }
        if (!empty($row['stored_name'])) @unlink($dir . '/' . basename($row['stored_name']));
        $pdo->prepare('DELETE FROM course_materials WHERE id=?')->execute([$id]);
        mat_flash('success', 'Material deleted.');
        mat_back((int)($_POST['back_sc'] ?? 0));
    }
    mat_back();
}

// ---------------- classes this user may see ----------------
$sql = 'SELECT sc.id, s.subject_code, s.subject_name, c.cohort_code
        FROM subject_cohorts sc JOIN subjects s ON s.id=sc.subject_id JOIN cohorts c ON c.id=sc.cohort_id';
$params = [];
if ($isTeacher)      { $sql .= ' WHERE sc.teacher_id=?'; $params[] = $u['id']; }
elseif (!$isAdmin)   { $sql .= ' WHERE sc.cohort_id=?';  $params[] = $u['cohort_id'] ?? 0; }
$sql .= ' ORDER BY s.subject_name, c.cohort_code';
$cq = $pdo->prepare($sql); $cq->execute($params); $classes = $cq->fetchAll();
$ids = array_map('intval', array_column($classes, 'id'));

$scFilter = (int)($_GET['sc_id'] ?? 0);
if ($scFilter && !in_array($scFilter, $ids, true)) $scFilter = 0;

$mats = []; $tableMissing = false;
if ($ids) {
    try {
        $use = $scFilter ? [$scFilter] : $ids;
        $in = implode(',', array_fill(0, count($use), '?'));
        $mq = $pdo->prepare("SELECT m.*, s.subject_code, s.subject_name, c.cohort_code, t.full_name teacher
            FROM course_materials m
            JOIN subject_cohorts sc ON sc.id=m.subject_cohort_id
            JOIN subjects s ON s.id=sc.subject_id
            JOIN cohorts c ON c.id=sc.cohort_id
            LEFT JOIN users t ON t.id=m.teacher_id
            WHERE m.subject_cohort_id IN ($in)
            ORDER BY m.created_at DESC, m.id DESC");
        $mq->execute($use); $mats = $mq->fetchAll();
    } catch (Throwable $e) { $tableMissing = true; }
}

$flash = $_SESSION['mat_flash'] ?? null; unset($_SESSION['mat_flash']);
include __DIR__ . '/includes/header.php'; ?>

<?php if ($flash): ?><div class="alert alert-<?= h($flash[0]) ?> py-2"><?= h($flash[1]) ?></div><?php endif; ?>
<?php if ($tableMissing): ?><div class="alert alert-warning"><b>Setup needed:</b> import <code>database/materials.sql</code> in phpMyAdmin (select the <code>college_attendance</code> database &rarr; Import) to create the <code>course_materials</code> table.</div><?php endif; ?>

<div class="hero mb-4">
  <h2><i class="bi bi-folder2-open"></i> Course Materials</h2>
  <p><?= $isTeacher ? 'Share PDFs, notes and announcements with the students of your classes.'
        : ($isAdmin ? 'Overview of all materials posted by teachers. Only teachers can upload; you can remove inappropriate posts.'
        : 'Notes, PDFs and information posted by your teachers.') ?></p>
</div>

<div class="row g-4">
<?php if ($isTeacher): ?>
  <div class="col-lg-4">
    <div class="card-x">
      <h2><i class="bi bi-cloud-arrow-up"></i> Post new material</h2>
      <?php if (!$classes): ?>
        <div class="empty"><i class="bi bi-journal-x"></i>No classes are assigned to you yet. Ask the admin to allocate subjects.</div>
      <?php else: ?>
      <form method="post" enctype="multipart/form-data" class="vstack gap-3">
        <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
        <input type="hidden" name="action" value="upload">
        <div>
          <label class="form-label small fw-bold">Class</label>
          <select name="sc_id" class="form-select" required>
            <?php foreach ($classes as $c): ?>
              <option value="<?= (int)$c['id'] ?>" <?= $scFilter === (int)$c['id'] ? 'selected' : '' ?>><?= h($c['subject_code'] . ' - ' . $c['subject_name'] . ' (' . $c['cohort_code'] . ')') ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div>
          <label class="form-label small fw-bold">Title</label>
          <input type="text" name="title" class="form-control" maxlength="150" placeholder="e.g. Unit 1 notes" required>
        </div>
        <div>
          <label class="form-label small fw-bold">Information <span class="text-muted fw-normal">(optional if you attach a file)</span></label>
          <textarea name="description" class="form-control" rows="3" maxlength="2000" placeholder="Short note or announcement for students"></textarea>
        </div>
        <div>
          <label class="form-label small fw-bold">File <span class="text-muted fw-normal">(optional)</span></label>
          <input type="file" name="file" class="form-control" accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.txt,.csv,.zip,.jpg,.jpeg,.png">
          <div class="form-text">PDF, Word, PowerPoint, Excel, TXT, CSV, ZIP, JPG, PNG &middot; max 10 MB</div>
        </div>
        <button class="btn btn-primary"><i class="bi bi-upload"></i> Post material</button>
      </form>
      <?php endif; ?>
    </div>
  </div>
<?php endif; ?>

  <div class="<?= $isTeacher ? 'col-lg-8' : 'col-12' ?>">
    <div class="card-x">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h2 class="mb-0"><i class="bi bi-collection"></i> Materials <span class="badge text-bg-light border"><?= count($mats) ?></span></h2>
        <form method="get">
          <select name="sc_id" class="form-select form-select-sm" style="min-width:260px" onchange="this.form.submit()">
            <option value="0">All subjects</option>
            <?php foreach ($classes as $c): ?>
              <option value="<?= (int)$c['id'] ?>" <?= $scFilter === (int)$c['id'] ? 'selected' : '' ?>><?= h($c['subject_code'] . ' - ' . $c['subject_name'] . (($isTeacher || $isAdmin) ? ' (' . $c['cohort_code'] . ')' : '')) ?></option>
            <?php endforeach; ?>
          </select>
        </form>
      </div>

      <?php if (!$mats): ?>
        <div class="empty"><i class="bi bi-folder-x"></i><?= $classes ? 'No materials posted yet.' : 'No classes found for your account.' ?></div>
      <?php else: ?>
      <div class="vstack gap-3">
      <?php foreach ($mats as $m): $canDelete = $isAdmin || ($isTeacher && (int)$m['teacher_id'] === (int)$u['id']); ?>
        <div class="subj-card">
          <div class="d-flex justify-content-between align-items-start gap-2">
            <div>
              <span class="badge text-bg-light border"><?= h($m['subject_code']) ?></span>
              <span class="badge text-bg-light border"><?= h($m['cohort_code']) ?></span>
              <h5 class="fw-bold mt-2 mb-1"><?= h($m['title']) ?></h5>
              <div class="small text-muted"><i class="bi bi-person"></i> <?= h($m['teacher'] ?? 'Teacher') ?> &middot; <i class="bi bi-clock"></i> <?= date('d M Y, h:i A', strtotime($m['created_at'])) ?></div>
            </div>
            <?php if ($canDelete): ?>
            <form method="post" onsubmit="return confirm('Delete this material permanently?');">
              <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
              <input type="hidden" name="back_sc" value="<?= $scFilter ?>">
              <button class="btn btn-sm btn-outline-danger" title="Delete"><i class="bi bi-trash"></i></button>
            </form>
            <?php endif; ?>
          </div>
          <?php if (!empty($m['description'])): ?><p class="mt-2 mb-2"><?= nl2br(h($m['description'])) ?></p><?php endif; ?>
          <?php if (!empty($m['stored_name'])): ?>
          <a class="btn btn-sm btn-outline-primary mt-1" href="download.php?id=<?= (int)$m['id'] ?>" target="_blank" rel="noopener">
            <i class="bi <?= mat_icon($m['file_name']) ?>"></i> <?= h($m['file_name']) ?> <span class="text-muted">(<?= mat_size($m['file_size']) ?>)</span>
          </a>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>
  </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
