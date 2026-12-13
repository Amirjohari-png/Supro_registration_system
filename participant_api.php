<?php
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

require_once __DIR__ . '/connection.php';

if (!isset($conn) || !($conn instanceof mysqli) || mysqli_connect_errno()) {
    http_response_code(500);
    echo json_encode(['error' => 'Sambungan database gagal']);
    exit;
}

$eventsMap = [];
$evSql = "SELECT id, nama_acara, kategori, kuota_peserta
          FROM acara_sukan
          ORDER BY id ASC";
$evRes = mysqli_query($conn, $evSql);

if ($evRes) {
    while ($ev = mysqli_fetch_assoc($evRes)) {
        $evId = (int) $ev['id'];
        $eventsMap[$evId] = [
            'id'            => $evId,
            'nama_acara'    => $ev['nama_acara'],
            'kategori'      => $ev['kategori'],
            'kuota_peserta' => (int) ($ev['kuota_peserta'] ?? 0),
            'peserta'       => []
        ];
    }
}

$regSql = "SELECT ps.acara_sukan_id,
                  u.name AS nama,
                  COALESCE(NULLIF(UPPER(TRIM(pai.course_code)), ''), '') AS kod_program
           FROM pilih_sukan ps
           INNER JOIN users u ON u.id = ps.user_id
           LEFT JOIN profile_acc_info pai ON pai.user_id = u.id
           WHERE ps.status_penyertaan = 'Berdaftar' OR ps.status_penyertaan IS NULL
           ORDER BY ps.id ASC";

$regRes = mysqli_query($conn, $regSql);
if ($regRes) {
    while ($row = mysqli_fetch_assoc($regRes)) {
        $evId = (int) $row['acara_sukan_id'];
        if (isset($eventsMap[$evId])) {
            $eventsMap[$evId]['peserta'][] = [
                'nama'        => $row['nama'],
                'kod_program' => $row['kod_program']
            ];
        }
    }
}

echo json_encode(array_values($eventsMap), JSON_UNESCAPED_UNICODE);