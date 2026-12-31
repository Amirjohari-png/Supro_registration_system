<?php
require_once __DIR__ . '/guard.php';   // admins only
require_once __DIR__ . '/connection.php';

$id = (int) ($_GET['id'] ?? 0);

function rows(mysqli $conn, string $sql, int $id): array
{
    $st = $conn->prepare($sql);
    $st->bind_param('i', $id);
    $st->execute();
    return $st->get_result()->fetch_all(MYSQLI_ASSOC);
}

$user    = rows($conn, 'SELECT name, no_matrik, email FROM users WHERE id = ?', $id)[0] ?? null;
$profile = rows($conn, 'SELECT * FROM profile_acc_info WHERE user_id = ? ORDER BY id LIMIT 1', $id)[0] ?? [];
$sports  = rows($conn, "SELECT a.nama_acara, a.kategori FROM pilih_sukan ps
    JOIN acara_sukan a ON a.id = ps.acara_sukan_id
    WHERE ps.user_id = ? AND (ps.status_penyertaan = 'Berdaftar' OR ps.status_penyertaan IS NULL)", $id);

$details = !$user ? [] : [
    'Full name'    => ($profile['nama_peserta'] ?? '') ?: $user['name'],
    'Matric no.'   => $user['no_matrik'],
    'Email'        => $user['email'],
    'Gender'       => $profile['jantina'] ?? '',
    'Phone no.'    => $profile['no_telefon'] ?? '',
    'Semester'     => $profile['semester'] ?? '',
    'Faculty'      => $profile['fakulti'] ?? '',
    'Program code' => $profile['course_code'] ?? '',
    'Sport'        => implode(', ', array_map(fn($s) => $s['nama_acara'] . ' (' . $s['kategori'] . ')', $sports)),
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Student Profile - SUPRO</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="footer.css">
</head>
<body class="bg-light">
  <main class="container py-4" style="max-width: 640px;">
    <a href="participant_admin.php" class="btn btn-outline-secondary btn-sm mb-3">&larr; Back to list</a>
    <div class="card shadow-sm">
      <div class="card-header fw-bold">Student profile</div>
      <div class="card-body">
        <?php if (!$user): ?>
          <p class="mb-0">Student not found.</p>
        <?php else: ?>
          <dl class="row mb-0">
            <?php foreach ($details as $label => $value): ?>
              <dt class="col-sm-4"><?= htmlspecialchars($label) ?></dt>
              <dd class="col-sm-8"><?= htmlspecialchars((string) $value ?: '-') ?></dd>
            <?php endforeach; ?>
          </dl>
        <?php endif; ?>
      </div>
    </div>
  </main>
  <footer class="footer-supro py-3">
    <div class="container text-center">
      <span class="small">© 2026 SUPRO — Sukan Antara Program (UiTM). All rights reserved.</span>
    </div>
  </footer>
</body>
</html>