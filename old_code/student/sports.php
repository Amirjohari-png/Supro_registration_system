<?php
// pilih-sukan.html / profil.html  <->  acara_sukan (+ bilangan pendaftar dari pilih_sukan)
require __DIR__ . '/bootstrap.php';
require_user();

if ($_SERVER['REQUEST_METHOD'] !== 'GET') fail(405, 'Method not allowed');

$list = rows($conn,
    "SELECT a.id, a.nama_acara, a.kategori, a.status, a.kuota_peserta AS kuota,
            (SELECT COUNT(*) FROM pilih_sukan ps
              WHERE ps.acara_sukan_id = a.id AND ps.status_penyertaan = 'Berdaftar') AS terpakai
       FROM acara_sukan a
   ORDER BY a.id");

foreach ($list as &$s) {
    $s['id']      = (int)$s['id'];
    $s['kuota']   = $s['kuota'] === null ? null : (int)$s['kuota'];
    $s['terpakai'] = (int)$s['terpakai'];
}
unset($s);

json_out($list);
