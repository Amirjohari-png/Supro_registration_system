<?php
// profil.html  <->  users + profile_acc_info
// GET = baca profil, POST/PUT = simpan (insert jika belum ada, update jika sudah ada)
require __DIR__ . '/bootstrap.php';
$uid = require_user();

function profile_row(mysqli $conn, int $uid): array {
    $r = row($conn,
        "SELECT u.name, u.no_matrik, u.email,
                p.id AS pid, p.nama_peserta, p.no_telefon, p.fakulti, p.course_code, p.semester, p.jantina
           FROM users u
      LEFT JOIN profile_acc_info p ON p.user_id = u.id
          WHERE u.id = ?
       ORDER BY p.id LIMIT 1", [$uid]);
    if (!$r) fail(401, 'Account not found');

    return [
        'full_name'    => $r['nama_peserta'] ?: $r['name'],
        'id_number'    => $r['no_matrik'],
        'gender'       => $r['jantina'],
        'email'        => $r['email'],
        'phone'        => $r['no_telefon'],
        'semester'     => $r['semester'] !== null ? (int)$r['semester'] : null,
        'fakulti'      => $r['fakulti'],
        'program_code' => $r['course_code'],
        'course_code'  => $r['course_code'],   // dibaca oleh pilih-sukan.html
        'has_profile'  => $r['pid'] !== null,
        'verified'     => false,               // tiada lajur pengesahan dalam DB
    ];
}

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    json_out(profile_row($conn, $uid));
}

if ($method !== 'POST' && $method !== 'PUT') fail(405, 'Method not allowed');

$in     = body();
$name   = trim((string)($in['full_name'] ?? ''));
$matric = trim((string)($in['id_number'] ?? ''));
$gender = trim((string)($in['gender'] ?? ''));
$email  = trim((string)($in['email'] ?? ''));
$phone  = trim((string)($in['phone'] ?? ''));
$sem    = trim((string)($in['semester'] ?? ''));
$fak    = trim((string)($in['fakulti'] ?? ''));
$prog   = trim((string)($in['program_code'] ?? ''));

if ($name === '' || mb_strlen($name) > 255)                  fail(422, 'Enter your full name.');
if ($matric === '' || mb_strlen($matric) > 50)               fail(422, 'Enter your matric no.');
if (!in_array($gender, ['Lelaki', 'Perempuan'], true))       fail(422, 'Select your gender.');
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 255) fail(422, 'Enter a valid email.');
if (!preg_match('/^[0-9+\-\s]{9,15}$/', $phone))             fail(422, 'Enter a valid phone no.');
if (!ctype_digit($sem) || (int)$sem < 1 || (int)$sem > 14)   fail(422, 'Enter a valid semester.');
if ($fak === '' || mb_strlen($fak) > 100)                    fail(422, 'Select your faculty.');
if ($prog === '' || mb_strlen($prog) > 20)                   fail(422, 'Select your program code.');
$sem = (int)$sem;

// Jangan benarkan tukar jantina jika sukan Lelaki/Perempuan sedia ada tidak sepadan
$cur = row($conn,
    "SELECT a.kategori FROM pilih_sukan ps JOIN acara_sukan a ON a.id = ps.acara_sukan_id
      WHERE ps.user_id = ? AND ps.status_penyertaan = 'Berdaftar' LIMIT 1", [$uid]);
if ($cur && $cur['kategori'] !== 'Terbuka' && $cur['kategori'] !== $gender) {
    fail(409, 'Withdraw from your current sport before changing your gender.');
}

$conn->begin_transaction();
try {
    q($conn, "UPDATE users SET name = ?, no_matrik = ?, email = ? WHERE id = ?",
      [$name, $matric, $email, $uid]);

    $exist = row($conn, "SELECT id FROM profile_acc_info WHERE user_id = ? ORDER BY id LIMIT 1 FOR UPDATE", [$uid]);
    if ($exist) {
        q($conn,
          "UPDATE profile_acc_info
              SET nama_peserta = ?, no_telefon = ?, fakulti = ?, course_code = ?, semester = ?, jantina = ?
            WHERE id = ?",
          [$name, $phone, $fak, $prog, $sem, $gender, (int)$exist['id']]);
    } else {
        q($conn,
          "INSERT INTO profile_acc_info (user_id, nama_peserta, no_telefon, fakulti, course_code, semester, jantina)
           VALUES (?, ?, ?, ?, ?, ?, ?)",
          [$uid, $name, $phone, $fak, $prog, $sem, $gender]);
    }
    $conn->commit();
} catch (mysqli_sql_exception $e) {
    $conn->rollback();
    if ((int)$e->getCode() === 1062) {
        fail(409, str_contains($e->getMessage(), 'email')
            ? 'This email is already used by another account.'
            : 'This matric no. is already used by another account.');
    }
    throw $e;
}

json_out(['success' => true] + profile_row($conn, $uid));
