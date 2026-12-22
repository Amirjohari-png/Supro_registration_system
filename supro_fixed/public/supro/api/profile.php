<?php
declare(strict_types=1);
// profil.html  <->  users + profile_acc_info
//   GET        -> profil peserta
//   POST / PUT -> simpan (cipta jika belum ada, kemas kini jika sudah ada)

require __DIR__ . '/common.php';

$method = allow_methods('GET', 'POST', 'PUT');

$user = q_one($conn, 'SELECT id, name, no_matrik, email FROM users WHERE id = ?', 'i', [$userId]);
if (!$user) {
    fail('Account not found. Please log in again.', 401);
}
$profile = q_one($conn, 'SELECT * FROM profile_acc_info WHERE user_id = ? ORDER BY id LIMIT 1', 'i', [$userId]);

// ------------------------------------------------------------------ GET
if ($method === 'GET') {
    $semester = ($profile && isset($profile['semester']) && $profile['semester'] !== null)
        ? (int) $profile['semester'] : '';

    $out = [
        'full_name'    => $profile['nama_peserta'] ?? '' ?: $user['name'],
        'id_number'    => $user['no_matrik'],
        'gender'       => $profile['jantina'] ?? '',
        'email'        => $user['email'],
        'phone'        => $profile['no_telefon'] ?? '',
        'semester'     => $semester,
        'fakulti'      => $profile['fakulti'] ?? '',
        'program_code' => $profile['course_code'] ?? '',
        'course_code'  => $profile['course_code'] ?? '',   // dibaca oleh pilih-sukan.html
        'has_profile'  => $profile !== null,
    ];

    // "Verified" = semua maklumat wajib sudah dilengkapkan
    $out['verified'] = $profile !== null
        && $out['full_name'] !== '' && $out['gender'] !== '' && $out['phone'] !== ''
        && $out['fakulti'] !== '' && $out['program_code'] !== ''
        && (!has_semester_column($conn) || $out['semester'] !== '');

    json_out($out);
}

// ------------------------------------------------------------ POST / PUT
$in = read_json();
$s  = fn(string $k): string => trim((string) ($in[$k] ?? ''));

$fullName = $s('full_name');
$idNumber = $s('id_number');
$gender   = $s('gender');
$email    = $s('email');
$phone    = $s('phone');
$fakulti  = $s('fakulti');
$program  = $s('program_code');
$semester = $s('semester');

// Kod fakulti/program sedia ada dikekalkan walaupun tiada dalam senarai semasa (sama seperti UI)
$keepFakulti = $profile['fakulti'] ?? null;
$keepProgram = $profile['course_code'] ?? null;

if ($fullName === '' || mb_strlen($fullName) > 255) fail('Enter your full name.', 422);
if ($idNumber !== $user['no_matrik'])               fail('Matric no. cannot be changed. It is tied to your account.', 422);
if (!in_array($gender, ['Lelaki', 'Perempuan'], true)) fail('Select your gender.', 422);
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 255) fail('Enter a valid email.', 422);
if (!preg_match('/^[0-9+\-\s]{9,15}$/', $phone))    fail('Enter a valid phone no.', 422);
if (!isset(FACULTIES[$fakulti]) && $fakulti !== $keepFakulti) fail('Select your faculty.', 422);
if (!in_array($program, FACULTIES[$fakulti] ?? [], true) && !($program !== '' && $program === $keepProgram)) {
    fail('Select your program code.', 422);
}
if (has_semester_column($conn)) {
    if (!ctype_digit($semester) || (int) $semester < 1 || (int) $semester > 14) {
        fail('Enter your semester (1 – 14).', 422);
    }
}

// E-mel mesti unik dalam jadual users
if (q_one($conn, 'SELECT id FROM users WHERE email = ? AND id <> ? LIMIT 1', 'si', [$email, $userId])) {
    fail('That email is already used by another account.', 409);
}

// Jangan biarkan jantina bercanggah dengan sukan yang sedang didaftar
$current = q_one(
    $conn,
    'SELECT a.nama_acara, a.kategori
     FROM pilih_sukan ps JOIN acara_sukan a ON a.id = ps.acara_sukan_id
     WHERE ps.user_id = ? AND ' . ACTIVE_SQL . ' LIMIT 1',
    'i',
    [$userId]
);
if ($current && $current['kategori'] !== 'Terbuka' && $current['kategori'] !== $gender) {
    fail(
        'You are registered for ' . $current['nama_acara'] . ' (' . cat_en($current['kategori']) . ' only). '
        . 'Withdraw from it before changing your gender.',
        409
    );
}

$conn->begin_transaction();
try {
    // users.name ialah nama log masuk, jadi tidak diubah. Nama peserta disimpan dalam profile_acc_info.
    q($conn, 'UPDATE users SET email = ? WHERE id = ?', 'si', [$email, $userId])->close();

    if ($profile) {
        $sql    = 'UPDATE profile_acc_info SET nama_peserta = ?, no_telefon = ?, fakulti = ?, course_code = ?, jantina = ?';
        $types  = 'sssss';
        $params = [$fullName, $phone, $fakulti, $program, $gender];
        if (has_semester_column($conn)) {
            $sql .= ', semester = ?';
            $types .= 'i';
            $params[] = (int) $semester;
        }
        $sql .= ' WHERE id = ?';
        $types .= 'i';
        $params[] = (int) $profile['id'];
        q($conn, $sql, $types, $params)->close();
    } else {
        $cols   = 'user_id, nama_peserta, no_telefon, fakulti, course_code, jantina';
        $marks  = '?, ?, ?, ?, ?, ?';
        $types  = 'isssss';
        $params = [$userId, $fullName, $phone, $fakulti, $program, $gender];
        if (has_semester_column($conn)) {
            $cols .= ', semester';
            $marks .= ', ?';
            $types .= 'i';
            $params[] = (int) $semester;
        }
        q($conn, "INSERT INTO profile_acc_info ($cols) VALUES ($marks)", $types, $params)->close();
    }
    $conn->commit();
} catch (Throwable $e) {
    $conn->rollback();
    throw $e;
}

json_out(['success' => true, 'has_profile' => true], $profile ? 200 : 201);
