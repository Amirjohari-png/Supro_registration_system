<?php
// Copies the admin's sports (admin_sukan_setup) into acara_sukan, which students read
function syncSports(mysqli $conn): void
{
    $rows = $conn->query('SELECT * FROM admin_sukan_setup')->fetch_all(MYSQLI_ASSOC);

    foreach ($rows as $s) {
        $category = $s['category'] === 'Campuran' ? 'Terbuka' : $s['category'];
        $status = $s['registration_open'] ? 'Buka' : 'Tutup';
        $eventId = $s['acara_sukan_id'];

        if (!$eventId) {
            // link to the same sport if it already exists
            $find = $conn->prepare('SELECT id FROM acara_sukan WHERE nama_acara = ? AND kategori = ? LIMIT 1');
            $find->bind_param('ss', $s['sport_name'], $category);
            $find->execute();
            $eventId = $find->get_result()->fetch_row()[0] ?? null;

            if (!$eventId) {
                $add = $conn->prepare('INSERT INTO acara_sukan (nama_acara, kategori, kuota_peserta, status) VALUES (?, ?, ?, ?)');
                $add->bind_param('ssis', $s['sport_name'], $category, $s['player_limit'], $status);
                $add->execute();
                $eventId = $conn->insert_id;
            }
            $link = $conn->prepare('UPDATE admin_sukan_setup SET acara_sukan_id = ? WHERE sport_id = ?');
            $link->bind_param('ii', $eventId, $s['sport_id']);
            $link->execute();
        }

        $update = $conn->prepare('UPDATE acara_sukan SET nama_acara = ?, kategori = ?, kuota_peserta = ?, status = ? WHERE id = ?');
        $update->bind_param('ssisi', $s['sport_name'], $category, $s['player_limit'], $status, $eventId);
        $update->execute();
    }
}