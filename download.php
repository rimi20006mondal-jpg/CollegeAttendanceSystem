<?php
// Serves a course-material file only to users who are allowed to see it.
require_once __DIR__ . '/includes/bootstrap.php';
require_login(); $u = current_user();

$id = (int)($_GET['id'] ?? 0);
$q = $pdo->prepare('SELECT m.*, sc.cohort_id, sc.teacher_id AS class_teacher
                    FROM course_materials m JOIN subject_cohorts sc ON sc.id=m.subject_cohort_id WHERE m.id=?');
$q->execute([$id]); $m = $q->fetch();
if (!$m || empty($m['stored_name'])) { http_response_code(404); exit('File not found.'); }

$ok = match ($u['role']) {
    'admin'   => true,
    'teacher' => (int)$m['teacher_id'] === (int)$u['id'] || (int)$m['class_teacher'] === (int)$u['id'],
    default   => (int)$m['cohort_id'] === (int)($u['cohort_id'] ?? 0),   // student: only their own cohort
};
if (!$ok) { http_response_code(403); exit('You do not have access to this file.'); }

$path = __DIR__ . '/uploads/materials/' . basename($m['stored_name']);
if (!is_file($path)) { http_response_code(404); exit('File is missing on the server.'); }

$ext  = strtolower(pathinfo($path, PATHINFO_EXTENSION));
$mime = [
    'pdf' => 'application/pdf', 'doc' => 'application/msword',
    'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    'ppt' => 'application/vnd.ms-powerpoint',
    'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
    'xls' => 'application/vnd.ms-excel',
    'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    'txt' => 'text/plain', 'csv' => 'text/csv', 'zip' => 'application/zip',
    'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png',
][$ext] ?? 'application/octet-stream';

$inline = in_array($ext, ['pdf', 'jpg', 'jpeg', 'png'], true);   // open in browser; everything else downloads
$name   = $m['file_name'] ?: ('material.' . $ext);
$ascii  = preg_replace('/[^A-Za-z0-9._-]/', '_', $name);

while (ob_get_level()) ob_end_clean();
header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($path));
header('Content-Disposition: ' . ($inline ? 'inline' : 'attachment') . '; filename="' . $ascii . '"; filename*=UTF-8\'\'' . rawurlencode($name));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, max-age=0');
readfile($path);
exit;
