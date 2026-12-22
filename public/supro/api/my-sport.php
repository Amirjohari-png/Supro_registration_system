<?php
declare(strict_types=1);
// profil.html & withdrawal.html  <->  pilih_sukan
//   GET    -> pendaftaran sukan semasa { acara_sukan_id, nama_acara, kategori, status_penyertaan } (404 jika tiada)
//   DELETE -> tarik diri: padam baris peserta daripada pilih_sukan (tiada kelulusan)

require __DIR__ . '/common.php';

$method = allow_methods('GET', 'DELETE');

if ($method === 'GET') {
    $row = q_one(
        $conn,
        'SELECT ps.acara_sukan_id, a.nama_acara, a.kategori, ps.status_penyertaan, ps.tarikh_daftar
         FROM pilih_sukan ps JOIN acara_sukan a ON a.id = ps.acara_sukan_id
         WHERE ps.user_id = ? AND ' . ACTIVE_SQL . '
         ORDER BY ps.id DESC LIMIT 1',
        'i',
        [$userId]
    );
    if (!$row) {
        fail('No sport registered.', 404);
    }
    json_out([
        'acara_sukan_id'    => (int) $row['acara_sukan_id'],
        'nama_acara'        => $row['nama_acara'],
        'kategori'          => $row['kategori'],
        'status_penyertaan' => $row['status_penyertaan'] ?? 'Berdaftar',
        'tarikh_daftar'     => $row['tarikh_daftar'],
    ]);
}

// DELETE: hanya baris milik pengguna yang sedang log masuk
$st = q($conn, 'DELETE FROM pilih_sukan WHERE user_id = ?', 'i', [$userId]);
$deleted = $st->affected_rows;
$st->close();

if ($deleted === 0) {
    fail('You have no registered sport to withdraw from.', 404);
}
json_out(['success' => true, 'deleted' => $deleted]);
