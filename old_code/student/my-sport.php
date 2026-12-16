<?php
// withdrawal.html / profil.html  <->  pilih_sukan
// GET    = sukan yang peserta daftar (404 jika tiada)
// DELETE = tarik diri: padam baris peserta dari pilih_sukan
require __DIR__ . '/bootstrap.php';
$uid = require_user();

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $r = row($conn,
        "SELECT ps.acara_sukan_id, a.nama_acara, a.kategori, ps.status_penyertaan
           FROM pilih_sukan ps
           JOIN acara_sukan a ON a.id = ps.acara_sukan_id
          WHERE ps.user_id = ? AND ps.status_penyertaan = 'Berdaftar'
          ORDER BY ps.id DESC LIMIT 1", [$uid]);
    if (!$r) fail(404, 'No sport registered');
    $r['acara_sukan_id'] = (int)$r['acara_sukan_id'];
    json_out($r);
}

if ($method === 'DELETE') {
    $st = q($conn, "DELETE FROM pilih_sukan WHERE user_id = ?", [$uid]);
    if ($st->affected_rows < 1) fail(404, 'No sport registered');
    json_out(['success' => true, 'deleted' => $st->affected_rows]);
}

fail(405, 'Method not allowed');
