<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_role(['admin', 'teacher']); $u = current_user(); $type = $_GET['type'] ?? 'standard';
$from = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['from'] ?? '') ? $_GET['from'] : ''; $to = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['to'] ?? '') ? $_GET['to'] : '';
$words = ['present' => 'Present', 'absent' => 'Absent', 'late' => 'Late'];

function split_name($full) { $p = preg_split('/\s+/', trim($full)); $f = array_shift($p); return [$f, $p ? implode(' ', $p) : '-']; }
function out_csv($file, array $head, array $rows) {
    header('Content-Type: text/csv; charset=utf-8'); header('Content-Disposition: attachment; filename="' . $file . '"');
    $o = fopen('php://output', 'w'); fwrite($o, "\xEF\xBB\xBF"); fputcsv($o, $head);
    foreach ($rows as $r) fputcsv($o, $r); fclose($o); exit;
}
if (in_array($type, ['moodle_users', 'moodle_cohorts'], true) && $u['role'] !== 'admin') { http_response_code(403); exit('Admin only.'); }

if ($type === 'moodle_cohorts') {
    $rows = [];
    foreach ($pdo->query('SELECT * FROM cohorts ORDER BY cohort_code') as $c)
        $rows[] = [$c['cohort_code'], $c['cohort_code'], $c['department'] . ' Semester ' . $c['semester'] . ' ' . $c['academic_session'] . ' ' . $c['group_name'], 1, 'system'];
    out_csv('moodle_cohorts_' . date('Y-m-d') . '.csv', ['name', 'idnumber', 'description', 'visible', 'context'], $rows);
}
if ($type === 'moodle_users') {
    $rows = [];
    foreach ($pdo->query("SELECT u.*, c.cohort_code FROM users u LEFT JOIN cohorts c ON c.id=u.cohort_id WHERE u.role='student' ORDER BY u.roll_no") as $s) {
        [$fn, $ln] = split_name($s['full_name']); $rows[] = [$s['username'], DEFAULT_STUDENT_PASSWORD, $fn, $ln, $s['email'], $s['roll_no'], $s['cohort_code']];
    }
    out_csv('moodle_users_' . date('Y-m-d') . '.csv', ['username', 'password', 'firstname', 'lastname', 'email', 'idnumber', 'cohort1'], $rows);
}

$sql = 'SELECT a.attendance_date, a.status, s.subject_code, s.subject_name, u.username, u.full_name, u.email, u.roll_no, c.cohort_code
        FROM attendance a JOIN subjects s ON s.id=a.subject_id JOIN users u ON u.id=a.student_id LEFT JOIN cohorts c ON c.id=u.cohort_id';
$where = []; $args = [];
if ($u['role'] === 'teacher') { $sql .= ' JOIN subject_cohorts sc ON sc.subject_id=a.subject_id AND sc.cohort_id=u.cohort_id'; $where[] = 'sc.teacher_id=?'; $args[] = $u['id']; }
if ($from) { $where[] = 'a.attendance_date>=?'; $args[] = $from; }
if ($to) { $where[] = 'a.attendance_date<=?'; $args[] = $to; }
if ($where) $sql .= ' WHERE ' . implode(' AND ', $where);
$q = $pdo->prepare($sql . ' ORDER BY a.attendance_date, s.subject_code, u.roll_no'); $q->execute($args); $data = $q->fetchAll();

$rows = [];
if ($type === 'moodle_attendance') {
    foreach ($data as $d) { [$fn, $ln] = split_name($d['full_name']); $rows[] = [$d['username'], $d['roll_no'], $fn, $ln, $d['email'], $d['subject_code'], $d['attendance_date'], $words[$d['status']]]; }
    out_csv('moodle_attendance_' . date('Y-m-d') . '.csv', ['username', 'idnumber', 'firstname', 'lastname', 'email', 'course', 'date', 'status'], $rows);
}
foreach ($data as $d) $rows[] = [date('d-m-Y', strtotime($d['attendance_date'])), $d['subject_code'], $d['subject_name'], $d['roll_no'], $d['full_name'], $d['cohort_code'], $words[$d['status']]];
out_csv('attendance_report_' . date('Y-m-d') . '.csv', ['Date', 'Subject Code', 'Subject', 'Roll No', 'Student', 'Cohort', 'Status'], $rows);
