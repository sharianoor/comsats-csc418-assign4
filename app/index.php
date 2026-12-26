<?php
declare(strict_types=1);
session_start();

// RESPONSE_DELAY is deliberately controllable by a repository-root file so
// the Jenkins pipeline can demonstrate a faulty release and its recovery.
$responseDelay = filter_var(getenv('RESPONSE_DELAY') ?: '0', FILTER_VALIDATE_INT);
if ($responseDelay === false || $responseDelay < 0 || $responseDelay > 60) {
    $responseDelay = 0;
}
if ($responseDelay > 0) {
    sleep($responseDelay);
}

const APP_TITLE = 'Sharia Student Management System';
const STUDENT_NAME = 'Sharia Noor';
const STUDENT_REG = 'FA23-BDS-036';

$dbHost = getenv('DB_HOST') ?: 'db';
$dbName = getenv('DB_NAME') ?: 'students';
$dbUser = getenv('DB_USER') ?: 'student_app';
$dbPass = getenv('DB_PASSWORD') ?: '';
$dbPort = (int)(getenv('DB_PORT') ?: '3306');
$conn = new mysqli($dbHost, $dbUser, $dbPass, $dbName, $dbPort);
$conn->set_charset('utf8mb4');

function h(?string $value): string { return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function char_length(string $value): int {
    $count = preg_match_all('/./us', $value, $matches);
    return $count === false ? PHP_INT_MAX : $count;
}
function flash(string $kind, string $message): void { $_SESSION['flash'] = [$kind, $message]; }
function csrf(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(32)); }
function redirect(string $query = ''): never { header('Location: /' . $query); exit; }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals(csrf(), (string)($_POST['csrf'] ?? ''))) {
        flash('error', 'Your session expired. Please try again.'); redirect();
    }
    $action = (string)($_POST['action'] ?? '');
    if ($action === 'delete') {
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        if ($id) { $stmt = $conn->prepare('DELETE FROM students WHERE id = ?'); $stmt->bind_param('i', $id); $stmt->execute(); flash('success', 'Student record deleted.'); }
        else { flash('error', 'Invalid student record.'); }
        redirect();
    }
    if ($action === 'save') {
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT) ?: 0;
        $name = trim((string)($_POST['full_name'] ?? ''));
        $email = trim((string)($_POST['email'] ?? ''));
        $regNo = strtoupper(trim((string)($_POST['registration_no'] ?? '')));
        $program = trim((string)($_POST['program'] ?? ''));
        $semester = filter_input(INPUT_POST, 'semester', FILTER_VALIDATE_INT);
        $errors = [];
        if ($name === '' || char_length($name) > 120) $errors[] = 'Enter a name of 1 to 120 characters.';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || char_length($email) > 190) $errors[] = 'Enter a valid email address.';
        if (!preg_match('/^[A-Z0-9-]{4,30}$/', $regNo)) $errors[] = 'Enter a valid registration number.';
        if ($program === '' || char_length($program) > 100) $errors[] = 'Enter a program of 1 to 100 characters.';
        if (!$semester || $semester < 1 || $semester > 12) $errors[] = 'Semester must be between 1 and 12.';
        if (!$errors) {
            $check = $conn->prepare('SELECT id FROM students WHERE (email = ? OR registration_no = ?) AND id <> ?');
            $check->bind_param('ssi', $email, $regNo, $id); $check->execute();
            if ($check->get_result()->num_rows) $errors[] = 'Email or registration number already exists.';
        }
        if ($errors) { flash('error', implode(' ', $errors)); redirect($id ? '?edit=' . $id : ''); }
        if ($id) {
            $stmt = $conn->prepare('UPDATE students SET full_name=?, email=?, registration_no=?, program=?, semester=? WHERE id=?');
            $stmt->bind_param('ssssii', $name, $email, $regNo, $program, $semester, $id); $stmt->execute();
            flash('success', 'Student record updated.');
        } else {
            $stmt = $conn->prepare('INSERT INTO students (full_name,email,registration_no,program,semester) VALUES (?,?,?,?,?)');
            $stmt->bind_param('ssssi', $name, $email, $regNo, $program, $semester); $stmt->execute();
            flash('success', 'Student registered successfully.');
        }
        redirect();
    }
}

$editing = null;
if (isset($_GET['edit']) && ctype_digit((string)$_GET['edit'])) {
    $stmt = $conn->prepare('SELECT * FROM students WHERE id = ?'); $id = (int)$_GET['edit']; $stmt->bind_param('i', $id); $stmt->execute(); $editing = $stmt->get_result()->fetch_assoc() ?: null;
}
$search = trim((string)($_GET['q'] ?? ''));
$count = (int)$conn->query('SELECT COUNT(*) AS total FROM students')->fetch_assoc()['total'];
if ($search !== '') {
    $like = '%' . $search . '%'; $stmt = $conn->prepare('SELECT * FROM students WHERE full_name LIKE ? OR email LIKE ? OR registration_no LIKE ? OR program LIKE ? ORDER BY created_at DESC');
    $stmt->bind_param('ssss', $like, $like, $like, $like); $stmt->execute(); $students = $stmt->get_result();
} else { $students = $conn->query('SELECT * FROM students ORDER BY created_at DESC'); }
$notice = $_SESSION['flash'] ?? null; unset($_SESSION['flash']);
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?= h(APP_TITLE) ?></title>
<style>
:root{--ink:#18233b;--muted:#66738d;--line:#e4e9f2;--paper:#fff;--bg:#f4f7fc;--brand:#4358d7;--brand2:#293cae;--green:#17845d;--red:#b63449}*{box-sizing:border-box}body{margin:0;background:var(--bg);font:15px/1.5 Inter,ui-sans-serif,system-ui,-apple-system,"Segoe UI",sans-serif;color:var(--ink)}.top{background:#131e3b;color:white;padding:24px max(5vw,24px);display:flex;align-items:center;justify-content:space-between;gap:20px}.brand{display:flex;align-items:center;gap:14px}.mark{display:grid;place-items:center;width:46px;height:46px;border-radius:14px;background:linear-gradient(145deg,#8997ff,#5668df);font-weight:800;font-size:19px}.top h1{font-size:19px;margin:0}.top p{margin:3px 0 0;color:#b9c3e0;font-size:13px}.identity{text-align:right;color:#dce3fa;font-size:13px}.identity strong{display:block;color:white}.wrap{max-width:1200px;margin:34px auto;padding:0 24px}.intro{display:flex;align-items:end;justify-content:space-between;margin-bottom:22px;gap:20px}.eyebrow{color:var(--brand);font-weight:750;font-size:12px;text-transform:uppercase;letter-spacing:.1em}.intro h2{font-size:29px;margin:4px 0}.intro p{color:var(--muted);margin:0}.count{background:#e6eaff;color:var(--brand2);padding:10px 15px;border-radius:12px;font-weight:750;white-space:nowrap}.grid{display:grid;grid-template-columns:350px 1fr;gap:20px;align-items:start}.card{background:var(--paper);border:1px solid var(--line);border-radius:16px;box-shadow:0 8px 25px #2637570b;overflow:hidden}.cardhead{padding:19px 22px;border-bottom:1px solid var(--line)}.cardhead h3{margin:0;font-size:16px}.cardbody{padding:21px 22px}.field{margin-bottom:15px}.field label{display:block;font-weight:650;font-size:13px;margin-bottom:6px}.field input{width:100%;border:1px solid #d8deea;border-radius:9px;padding:11px 12px;font:inherit;outline:none}.field input:focus{border-color:var(--brand);box-shadow:0 0 0 3px #4358d719}.btn{border:0;border-radius:9px;background:var(--brand);color:white;padding:11px 15px;font:inherit;font-weight:700;cursor:pointer}.btn:hover{background:var(--brand2)}.btn.secondary{background:#eef1fa;color:#394b8b}.btn.danger{background:#fff0f1;color:var(--red);padding:7px 10px}.form-actions{display:flex;gap:8px}.alert{padding:12px 15px;border-radius:10px;margin-bottom:18px}.alert.success{background:#e8f8f0;color:#126444}.alert.error{background:#fff0f1;color:#9d2638}.tools{display:flex;gap:10px;padding:16px 20px;border-bottom:1px solid var(--line)}.tools input{flex:1;min-width:0;border:1px solid #d8deea;border-radius:9px;padding:10px 12px;font:inherit}.tablewrap{overflow:auto}table{width:100%;border-collapse:collapse}th,td{text-align:left;padding:12px 10px;border-bottom:1px solid #edf0f6;white-space:normal;overflow-wrap:anywhere}th{background:#fafbfe;color:#68748c;font-size:11px;text-transform:uppercase;letter-spacing:.07em}td{font-size:13px}tbody tr:hover{background:#fbfcff}.reg{font-weight:700;color:#3447bb;white-space:nowrap}.actions{display:flex;gap:7px;flex-wrap:wrap}.actions form{margin:0}.empty{text-align:center;padding:45px 20px;color:var(--muted)}footer{margin-top:32px;padding:18px 5vw;border-top:1px solid var(--line);color:var(--muted);font-size:13px;display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap}footer strong{color:var(--ink)}@media(max-width:850px){.grid{grid-template-columns:1fr}.identity{display:none}}@media(max-width:560px){.top{padding:18px}.wrap{padding:0 14px;margin:22px auto}.intro{align-items:start;flex-direction:column}.intro h2{font-size:25px}.cardbody,.cardhead{padding-left:16px;padding-right:16px}.tools{padding:13px}}
</style></head><body>
<header class="top"><div class="brand"><div class="mark">S</div><div><h1><?= h(APP_TITLE) ?></h1><p>COMSATS University Islamabad · Student Services</p></div></div><div class="identity"><strong>Developed by <?= h(STUDENT_NAME) ?></strong>Registration Number: <?= h(STUDENT_REG) ?></div></header>
<main class="wrap"><section class="intro"><div><div class="eyebrow">Student records</div><h2>Academic directory</h2><p>Register and manage student profiles from one place.</p></div><div class="count"><span id="student-count"><?= $count ?></span> students</div></section>
<?php if ($notice): ?><div class="alert <?= h($notice[0]) ?>" role="status" id="notice"><?= h($notice[1]) ?></div><?php endif; ?>
<div class="grid"><section class="card" id="student-form"><div class="cardhead"><h3><?= $editing ? 'Update student' : 'Register a student' ?></h3></div><div class="cardbody"><form method="post" action="/" id="record-form" novalidate><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= h((string)($editing['id'] ?? '')) ?>">
<div class="field"><label for="full_name">Full name</label><input id="full_name" name="full_name" maxlength="120" required value="<?= h($editing['full_name'] ?? '') ?>"></div>
<div class="field"><label for="email">Email address</label><input id="email" name="email" type="email" maxlength="190" required value="<?= h($editing['email'] ?? '') ?>"></div>
<div class="field"><label for="registration_no">Registration number</label><input id="registration_no" name="registration_no" maxlength="30" required value="<?= h($editing['registration_no'] ?? '') ?>"></div>
<div class="field"><label for="program">Degree program</label><input id="program" name="program" maxlength="100" required value="<?= h($editing['program'] ?? '') ?>"></div>
<div class="field"><label for="semester">Semester (1–12)</label><input id="semester" name="semester" type="number" min="1" max="12" required value="<?= h((string)($editing['semester'] ?? '')) ?>"></div>
<div class="form-actions"><button class="btn" type="submit" id="save-button"><?= $editing ? 'Save changes' : 'Add student' ?></button><?php if ($editing): ?><a class="btn secondary" href="/">Cancel</a><?php endif; ?></div></form></div></section>
<section class="card"><div class="cardhead"><h3>Student directory</h3></div><form class="tools" method="get" action="/"><input name="q" id="search" aria-label="Search students" placeholder="Search by name, email, registration or program" value="<?= h($search) ?>"><button class="btn" type="submit">Search</button><?php if ($search !== ''): ?><a class="btn secondary" href="/">Clear</a><?php endif; ?></form><div class="tablewrap"><table id="students-table"><thead><tr><th>Student</th><th>Registration</th><th>Program</th><th>Semester</th><th>Actions</th></tr></thead><tbody>
<?php if ($students->num_rows === 0): ?><tr><td class="empty" colspan="5" id="empty-state"><?= $search ? 'No students match your search.' : 'No student records yet. Add the first student using the form.' ?></td></tr><?php else: while ($student = $students->fetch_assoc()): ?><tr data-student-id="<?= (int)$student['id'] ?>"><td><strong><?= h($student['full_name']) ?></strong><br><span style="color:#77829a"><?= h($student['email']) ?></span></td><td class="reg"><?= h($student['registration_no']) ?></td><td><?= h($student['program']) ?></td><td><?= (int)$student['semester'] ?></td><td><div class="actions"><a class="btn secondary" href="/?edit=<?= (int)$student['id'] ?>">Edit</a><form method="post" onsubmit="return confirm('Delete this student record?')"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$student['id'] ?>"><button class="btn danger" type="submit">Delete</button></form></div></td></tr><?php endwhile; endif; ?></tbody></table></div></section></div></main>
<footer><span><strong>Sharia Student Management System</strong> · CSC418 DevOps for Cloud Computing</span><span>Sharia Noor · FA23-BDS-036 · COMSATS University Islamabad</span></footer></body></html>
