<?php
declare(strict_types=1);

require __DIR__ . '/common.php';
allow_methods('POST');

$in = read_json();
$s  = fn(string $k): string => trim((string) ($in[$k] ?? ''));

$eventId  = (int) ($in['acara_sukan_id'] ?? 0);
$fullName = $s('full_name');
$fakulti  = $s('fakulti');
$course   = $s('course_code');

if ($eventId <= 0) fail('Select one sport.', 422);

$user = q_one($conn, 'SELECT no_matrik FROM users WHERE id = ?', 'i', [$userId]);
if (!$user) fail('Account not found. Please log in again.', 401);
if ($s('id_number') !== $user['no_matrik']) {
    fail('Matric no. does not match your account.', 422);
}

if ($fullName === '') fail('Enter your full name.', 422);
if (!isset(FACULTIES[$fakulti])) fail('Select your faculty.', 422);
if (!in_array($course, FACULTIES[$fakulti], true)) {
    fail('Select your course.', 422);
}

function supro_event_quota(string $name, string $category): int
{
    $name = strtolower(trim($name));

    if ($name === 'badminton perseorangan') {
        return in_array($category, ['Lelaki', 'Perempuan'], true) ? 1 : 0;
    }
    if ($name === 'mlbb' && $category === 'Terbuka') return 5;
    if ($name === 'pubg' && $category === 'Terbuka') return 4;
    if ($name === 'bola baling' && in_array($category, ['Lelaki', 'Perempuan'], true)) return 7;
    if ($name === 'futsal' && in_array($category, ['Lelaki', 'Perempuan'], true)) return 5;

    return 0;
}

/* Semua acara dibuka kepada kesemua 8 kod kursus. */
function supro_all_courses(): array
{
    return ['SI260', 'SI261', 'SI262', 'SI263', 'FF232', 'FF235', 'FF238', 'FF240'];
}

$conn->begin_transaction();

try {
    q($conn, 'SELECT id FROM users WHERE id = ? FOR UPDATE', 'i', [$userId])->close();

    $event = q_one(
        $conn,
        'SELECT id, nama_acara, kategori, status, kuota_peserta
         FROM acara_sukan
         WHERE id = ?
         FOR UPDATE',
        'i',
        [$eventId]
    );

    if (!$event) {
        $conn->rollback();
        fail('That sport does not exist.', 404);
    }
    if ($event['status'] !== 'Buka') {
        $conn->rollback();
        fail($event['nama_acara'] . ' is closed for registration.', 409);
    }

    if (!in_array($course, supro_all_courses(), true)) {
        $conn->rollback();
        fail('Select a valid course.', 422);
    }

    $already = q_one(
        $conn,
        'SELECT a.nama_acara
         FROM pilih_sukan ps
         JOIN acara_sukan a ON a.id = ps.acara_sukan_id
         WHERE ps.user_id = ? AND ' . ACTIVE_SQL . '
         LIMIT 1',
        'i',
        [$userId]
    );

    if ($already) {
        $conn->rollback();
        fail(
            'You are already registered for ' . $already['nama_acara'] .
            '. Withdraw first to choose another sport.',
            409
        );
    }

    $profile = q_one(
        $conn,
        'SELECT id, jantina
         FROM profile_acc_info
         WHERE user_id = ?
         ORDER BY id
         LIMIT 1',
        'i',
        [$userId]
    );

    $gender = $profile['jantina'] ?? '';
    if ($event['kategori'] !== 'Terbuka' && $event['kategori'] !== $gender) {
        $conn->rollback();
        fail(
            $gender === ''
                ? 'Your gender is missing in your profile. Update your profile to join this sport.'
                : $event['nama_acara'] . ' is for ' . cat_en($event['kategori']) . ' participants only.',
            403
        );
    }

    // new sports use the limit set by the admin
    $quota = supro_event_quota($event['nama_acara'], $event['kategori']) ?: (int) $event['kuota_peserta'];
    if ($quota <= 0) {
        $conn->rollback();
        fail('Quota has not been configured for this sport.', 409);
    }

    // Kiraan kuota berasingan mengikut acara dan course_code.
    $usedRow = q_one(
        $conn,
        'SELECT COUNT(*) AS n
         FROM pilih_sukan ps
         WHERE ps.acara_sukan_id = ?
           AND ' . ACTIVE_SQL . '
           AND EXISTS (
               SELECT 1
               FROM profile_acc_info p
               WHERE p.user_id = ps.user_id
                 AND p.course_code = ?
           )',
        'is',
        [$eventId, $course]
    );

    $used = (int) ($usedRow['n'] ?? 0);
    if ($used >= $quota) {
        $conn->rollback();
        fail($event['nama_acara'] . ' quota for course ' . $course . ' is full.', 409);
    }

    if ($profile) {
        q(
            $conn,
            "UPDATE profile_acc_info
             SET nama_peserta = COALESCE(NULLIF(nama_peserta, ''), ?),
                 fakulti = ?,
                 course_code = ?
             WHERE id = ?",
            'sssi',
            [$fullName, $fakulti, $course, (int) $profile['id']]
        )->close();
    } else {
        q(
            $conn,
            'INSERT INTO profile_acc_info (user_id, nama_peserta, fakulti, course_code)
             VALUES (?, ?, ?, ?)',
            'isss',
            [$userId, $fullName, $fakulti, $course]
        )->close();
    }

    q(
        $conn,
        "DELETE FROM pilih_sukan
         WHERE user_id = ? AND status_penyertaan = 'Tarik Diri'",
        'i',
        [$userId]
    )->close();

    q(
        $conn,
        "INSERT INTO pilih_sukan (user_id, acara_sukan_id, status_penyertaan)
         VALUES (?, ?, 'Berdaftar')",
        'ii',
        [$userId, $eventId]
    )->close();

    $conn->commit();
} catch (Throwable $e) {
    $conn->rollback();
    throw $e;
}

json_out([
    'success' => true,
    'acara_sukan_id' => $eventId,
    'course_code' => $course
], 201);