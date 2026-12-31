<?php
declare(strict_types=1);

require __DIR__ . '/common.php';
allow_methods('GET');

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

/* Semua acara mempunyai kuota bagi kesemua 8 kod kursus. */
function supro_all_courses(): array
{
    return ['SI260', 'SI261', 'SI262', 'SI263', 'FF232', 'FF235', 'FF238', 'FF240'];
}

$rows = q_all(
    $conn,
    'SELECT a.id, a.nama_acara, a.kategori, a.status, a.kuota_peserta,
            (SELECT COUNT(*)
             FROM pilih_sukan ps
             WHERE ps.acara_sukan_id = a.id
               AND ' . ACTIVE_SQL . ') AS terpakai
     FROM acara_sukan a
     ORDER BY a.id'
);

$result = [];

foreach ($rows as $r) {
    $eventId = (int) $r['id'];
    $name = (string) $r['nama_acara'];
    $category = (string) $r['kategori'];
    $quota = supro_event_quota($name, $category) ?: (int) $r['kuota_peserta'];
    $courseQuota = [];

    foreach (supro_all_courses() as $course) {
        $countRow = q_one(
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

        $courseQuota[$course] = [
            'kuota' => $quota > 0 ? $quota : null,
            'terpakai' => (int) ($countRow['n'] ?? 0)
        ];
    }

    $result[] = [
        'id' => $eventId,
        'nama_acara' => $name,
        'kategori' => $category,
        'status' => $r['status'],
        'kuota_kursus' => $courseQuota,
        'kuota' => null,
        'terpakai' => (int) $r['terpakai']
    ];
}

json_out($result);