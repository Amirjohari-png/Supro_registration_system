<?php
// pilih-sukan.html  ->  INSERT ke pilih_sukan
require __DIR__ . '/bootstrap.php';
$uid = require_user();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') fail(405, 'Method not allowed');

$in       = body();
$acaraId  = (int)($in['acara_sukan_id'] ?? 0);
if ($acaraId < 1) fail(422, 'Select one sport.');

// Jantina diambil dari DB (bukan dari browser) supaya tidak boleh dipalsukan
$p = row($conn, "SELECT jantina FROM profile_acc_info WHERE user_id = ? ORDER BY id LIMIT 1", [$uid]);
$gender = $p['jantina'] ?? '';

$conn->begin_transaction();

// Kunci baris acara supaya dua pendaftaran serentak tidak melebihi kuota
$a = row($conn, "SELECT id, nama_acara, kategori, status, kuota_peserta FROM acara_sukan WHERE id = ? FOR UPDATE", [$acaraId]);
if (!$a)                    fail(404, 'Sport not found.');
if ($a['status'] !== 'Buka') fail(409, 'Registration for this sport is closed.');
if ($a['kategori'] !== 'Terbuka' && $a['kategori'] !== $gender) {
    fail(403, $gender === ''
        ? 'Please update your profile (gender) before joining this sport.'
        : 'This sport is not available for your gender.');
}

// Satu peserta, satu sukan
$mine = rows($conn, "SELECT id, status_penyertaan FROM pilih_sukan WHERE user_id = ? FOR UPDATE", [$uid]);
foreach ($mine as $m) {
    if ($m['status_penyertaan'] === 'Berdaftar') {
        fail(409, 'You are already registered for a sport. Withdraw first to choose another.');
    }
}
q($conn, "DELETE FROM pilih_sukan WHERE user_id = ?", [$uid]);   // buang rekod 'Tarik Diri' lama

$used = (int)row($conn,
    "SELECT COUNT(*) AS n FROM pilih_sukan WHERE acara_sukan_id = ? AND status_penyertaan = 'Berdaftar'",
    [$acaraId])['n'];
if ($used >= (int)$a['kuota_peserta']) fail(409, 'Sorry, this sport is already full.');

q($conn, "INSERT INTO pilih_sukan (user_id, acara_sukan_id, status_penyertaan) VALUES (?, ?, 'Berdaftar')",
  [$uid, $acaraId]);

$conn->commit();
json_out(['success' => true, 'acara_sukan_id' => $acaraId], 201);
