<?php
// Run once: http://localhost/CollegeAttendanceSystem/setup.php  (then DELETE this file)
require_once __DIR__ . '/includes/bootstrap.php';
$msg = [];
if ((int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='admin'")->fetchColumn() === 0) {
    $adminPassword = bin2hex(random_bytes(16));
    $pdo->prepare("INSERT INTO users (username,full_name,email,password_hash,role) VALUES (?,?,?,?, 'admin')")
        ->execute(['admin', 'System Administrator', 'admin@college.local', password_hash($adminPassword, PASSWORD_DEFAULT)]);
    $msg[] = 'Admin created. Username: <b>admin</b> &mdash; temporary password: <b>' . $adminPassword . '</b>';
} else $msg[] = 'Admin already exists.';

if (isset($_GET['demo'])) {
    if ((int)$pdo->query('SELECT COUNT(*) FROM cohorts')->fetchColumn() > 0) $msg[] = 'Demo data skipped (cohorts already exist).';
    else {
        mt_srand(42);
        $pdo->exec("INSERT IGNORE INTO departments (code,name) VALUES ('BCA','Bachelor of Computer Application'),('BBA','Bachelor of Business Administration')");
        $pdo->exec("INSERT INTO cohorts (cohort_code,academic_session,department,semester,group_name) VALUES ('BCA-2025-29-G1','2025-2029','BCA',3,'G1'),('BBA-2025-28-G1','2025-2028','BBA',3,'G1')");
        $cid = $pdo->query('SELECT cohort_code,id FROM cohorts')->fetchAll(PDO::FETCH_KEY_PAIR);
        $addUser = $pdo->prepare('INSERT INTO users (username,full_name,email,password_hash,role,cohort_id,roll_no) VALUES (?,?,?,?,?,?,?)');
        $tp = password_hash('Teacher@123', PASSWORD_DEFAULT); $sp = password_hash('Student@123', PASSWORD_DEFAULT);
        $addUser->execute(['teacher1', 'Prof. Anirban Sen', 'anirban@college.local', $tp, 'teacher', null, null]);
        $addUser->execute(['teacher2', 'Prof. Riya Saha', 'riya@college.local', $tp, 'teacher', null, null]);
        $t = $pdo->query("SELECT username,id FROM users WHERE role='teacher'")->fetchAll(PDO::FETCH_KEY_PAIR);
        $names = ['Rahul Sharma','Priya Das','Amit Roy','Sneha Ghosh','Arjun Mehta','Neha Singh','Rohit Paul','Ananya Dey','Sourav Nandi','Pooja Kar','Imran Khan','Tania Bose'];
        $stu = [];
        foreach ($names as $i => $n) {
            $code = $i < 8 ? 'BCA-2025-29-G1' : 'BBA-2025-28-G1';
            $user = 's' . (101 + $i);
            $addUser->execute([$user, $n, $user . '@college.local', $sp, 'student', $cid[$code], ($i < 8 ? 'BCA25' : 'BBA25') . str_pad((string)($i + 1), 3, '0', STR_PAD_LEFT)]);
            $stu[$code][] = (int)$pdo->lastInsertId();
        }
        $subs = [['BCAC301','Data Structures & Algorithms','BCA','BCA-2025-29-G1','teacher1'],['BCAC302','Database Management Systems','BCA','BCA-2025-29-G1','teacher2'],['BCAC303','Operating Systems','BCA','BCA-2025-29-G1','teacher1'],
                 ['BBAC301','Marketing Management','BBA','BBA-2025-28-G1','teacher2'],['BBAC302','Financial Management','BBA','BBA-2025-28-G1','teacher1']];
        $addSub = $pdo->prepare('INSERT INTO subjects (subject_code,subject_name,department,semester) VALUES (?,?,?,3)');
        $addSc = $pdo->prepare('INSERT INTO subject_cohorts (subject_id,cohort_id,teacher_id) VALUES (?,?,?)');
        $addAtt = $pdo->prepare('INSERT INTO attendance (student_id,subject_id,attendance_date,status,marked_by) VALUES (?,?,?,?,?)');
        $weak = [1, 5, 9];   // students with poor attendance, so alerts have something to show
        foreach ($subs as $s) {
            $addSub->execute([$s[0], $s[1], $s[2]]); $sid = (int)$pdo->lastInsertId();
            $addSc->execute([$sid, $cid[$s[3]], $t[$s[4]]]);
            for ($d = 24; $d >= 1; $d--) {
                $ts = strtotime("-$d days"); if (date('N', $ts) > 5) continue;
                foreach ($stu[$s[3]] as $k => $stId) {
                    $idx = array_search($stId, array_merge($stu['BCA-2025-29-G1'], $stu['BBA-2025-28-G1']));
                    $p = in_array($idx, $weak, true) ? 55 : 90; $r = mt_rand(1, 100);
                    $status = $r <= $p ? ($r > $p - 6 ? 'late' : 'present') : 'absent';
                    $addAtt->execute([$stId, $sid, date('Y-m-d', $ts), $status, $t[$s[4]]]);
                }
            }
        }
        $msg[] = 'Demo data loaded: 2 departments, 2 cohorts, 2 teachers (teacher1 / teacher2, password <b>Teacher@123</b>), 12 students (s101 ... s112, password <b>Student@123</b>), 5 subjects and about 3 weeks of attendance.';
    }
}
?>
<!DOCTYPE html><html><head><meta charset="UTF-8"><title>Setup</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"></head>
<body class="bg-light"><div class="container py-5" style="max-width:640px"><div class="card shadow-sm"><div class="card-body p-4">
<h3>Setup</h3><?php foreach ($msg as $m): ?><div class="alert alert-info py-2"><?= $m ?></div><?php endforeach; ?>
<p><a class="btn btn-outline-primary" href="setup.php?demo=1">Load demo data</a> <a class="btn btn-primary" href="login.php">Go to Login</a></p>
<p class="text-danger small mb-0">Delete setup.php when you are finished.</p></div></div></div></body></html>
