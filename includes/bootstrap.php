<?php
declare(strict_types=1);
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params(['httponly'=>true, 'samesite'=>'Lax', 'secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off']);
    session_start();
}
require_once dirname(__DIR__) . '/config.php';
try {
    $pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    exit('Database connection failed. Check config.php and import database/college_attendance.sql.');
}
function h($value): string { return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function go(string $path): never { header('Location: ' . $path); exit; }
function current_user(): ?array { return $_SESSION['user'] ?? null; }
function require_login(): void { if (!current_user()) go('login.php'); }
function require_role(array $roles): void { require_login(); if (!in_array(current_user()['role'] ?? '', $roles, true)) { http_response_code(403); exit('You do not have permission to view this page.'); } }
function csrf_token(): string { if (empty($_SESSION['_csrf'])) $_SESSION['_csrf'] = bin2hex(random_bytes(32)); return $_SESSION['_csrf']; }
function csrf_field(): string { return '<input type="hidden" name="_csrf" value="' . h(csrf_token()) . '">'; }
function verify_csrf(): void { if (!hash_equals($_SESSION['_csrf'] ?? '', $_POST['_csrf'] ?? '')) { http_response_code(419); exit('Your session token expired. Refresh the page and try again.'); } }
function flash(string $message, string $type='success'): void { $_SESSION['_flash'] = ['message'=>$message, 'type'=>$type]; }
function take_flash(): ?array { $f = $_SESSION['_flash'] ?? null; unset($_SESSION['_flash']); return $f; }
function pct($attended, $total): int { return (int)$total > 0 ? (int)round(((int)$attended / (int)$total) * 100) : 0; }
function pct_color(int $p): string { return $p >= LOW_ATTENDANCE ? 'success' : ($p >= 60 ? 'warning' : 'danger'); }
function status_badge(string $status): string { $map=['present'=>['success','Present'],'absent'=>['danger','Absent'],'late'=>['warning','Late']]; [$color,$label]=$map[$status] ?? ['secondary',ucfirst($status)]; return '<span class="badge text-bg-' . $color . '">' . h($label) . '</span>'; }
function initials(string $name): string { $parts = preg_split('/\s+/', trim($name)); $out=''; foreach (array_slice($parts ?: [],0,2) as $p) $out .= mb_substr($p,0,1); return strtoupper($out ?: 'U'); }
function low_students(PDO $pdo, int $threshold=75, ?int $teacherId=null, int $limit=0): array {
    $sql = "SELECT u.id,u.full_name,u.roll_no,c.cohort_code,COUNT(a.id) total,COALESCE(SUM(a.status IN ('present','late')),0) att
            FROM users u JOIN cohorts c ON c.id=u.cohort_id
            JOIN subject_cohorts sc ON sc.cohort_id=c.id
            LEFT JOIN attendance a ON a.student_id=u.id AND a.subject_id=sc.subject_id
            WHERE u.role='student' AND u.status='active'";
    $args=[];
    if ($teacherId !== null) { $sql .= ' AND sc.teacher_id=?'; $args[]=$teacherId; }
    $sql .= ' GROUP BY u.id,u.full_name,u.roll_no,c.cohort_code HAVING COUNT(a.id)>0 AND (SUM(a.status IN (\'present\',\'late\')) / COUNT(a.id))*100 < ? ORDER BY (SUM(a.status IN (\'present\',\'late\')) / COUNT(a.id)) ASC';
    $args[]=$threshold;
    if ($limit > 0) $sql .= ' LIMIT ' . (int)$limit;
    $q=$pdo->prepare($sql); $q->execute($args); return $q->fetchAll();
}
