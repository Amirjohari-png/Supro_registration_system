<?php
require_once __DIR__ . '/guard.php';
date_default_timezone_set('Asia/Kuala_Lumpur');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/connection.php';

$alertMessage = '';
$alertType = 'info';
$students = [];
$courseCodes = [];
$faculties = [];
$sports = [];

$selectedCode = strtoupper(trim($_GET['course_code'] ?? 'ALL'));
if ($selectedCode === '' || $selectedCode === 'ALL') {
    $selectedCode = 'ALL';
}

$selectedFaculty = trim($_GET['fakulti'] ?? 'ALL');
if ($selectedFaculty === '') {
    $selectedFaculty = 'ALL';
}

$selectedSport = trim($_GET['sukan'] ?? 'ALL');
if ($selectedSport === '') {
    $selectedSport = 'ALL';
}

$selectedMatchStatus = strtoupper(trim($_GET['status_perlawanan'] ?? 'ALL'));
if (!in_array($selectedMatchStatus, ['ALL', 'MENANG', 'KALAH', 'SERI', 'TIADA REKOD'], true)) {
    $selectedMatchStatus = 'ALL';
}

$sortBy = strtolower(trim($_GET['sort_by'] ?? 'course_code'));
if (!in_array($sortBy, ['course_code', 'fakulti', 'sukan', 'nama'], true)) {
    $sortBy = 'course_code';
}

$sortDir = strtolower(trim($_GET['sort_dir'] ?? 'asc'));
if (!in_array($sortDir, ['asc', 'desc'], true)) {
    $sortDir = 'asc';
}

$searchQuery = trim($_GET['q'] ?? '');


function loadMatchRecordsByCourse(mysqli $conn): array {
    $records = [];
    $sql = "SELECT id, skor_a, skor_b, pemenang, catatan FROM keputusan_perlawanan ORDER BY id ASC";
    $res = mysqli_query($conn, $sql);
    if (!$res) {
        return $records;
    }

    while ($row = mysqli_fetch_assoc($res)) {
        $notes = (string) ($row['catatan'] ?? '');
        $winner = trim((string) ($row['pemenang'] ?? ''));
        $courseA = '';
        $courseB = '';

        if (preg_match('/\[Courses:\s*([^\]]+)\]/i', $notes, $m)) {
            $parts = preg_split('/\s+vs\s+/i', trim($m[1]));
            if (is_array($parts) && count($parts) === 2) {
                $courseA = strtoupper(trim($parts[0]));
                $courseB = strtoupper(trim($parts[1]));
            }
        }

        if ($courseA === '' || $courseB === '') {
            continue;
        }

        $winnerUpper = strtoupper($winner);
        $isDraw = ($winnerUpper === 'DRAW' || $winnerUpper === 'SERI' || $winner === '');

        foreach ([['code' => $courseA, 'opp' => $courseB], ['code' => $courseB, 'opp' => $courseA]] as $side) {
            $code = $side['code'];
            $opp = $side['opp'];
            if ($isDraw) {
                $outcome = 'SERI';
            } elseif ($winnerUpper === $code) {
                $outcome = 'MENANG';
            } elseif ($winnerUpper === $opp) {
                $outcome = 'KALAH';
            } else {
                $outcome = 'SERI';
            }

            $records[$code][] = [
                'outcome' => $outcome,
                'score'   => (int) $row['skor_a'] . '-' . (int) $row['skor_b'],
                'opp'     => $opp,
            ];
        }
    }

    return $records;
}

if (!isset($conn) || !($conn instanceof mysqli) || mysqli_connect_errno()) {
    $alertMessage = 'Sambungan database (<code>$conn</code>) tidak aktif. Semak fail <code>connection.php</code>.';
    $alertType = 'warning';
} else {
    $matchByCourse = loadMatchRecordsByCourse($conn);

    $sql = "SELECT u.id AS user_id,
                   u.name AS nama_pelajar,
                   u.no_matrik,
                   u.email,
                   COALESCE(NULLIF(UPPER(TRIM(pai.course_code)), ''), 'TIADA KOD') AS course_code,
                   COALESCE(NULLIF(TRIM(pai.fakulti), ''), '-') AS fakulti,
                   COALESCE(NULLIF(TRIM(pai.no_telefon), ''), '-') AS no_telefon,
                   COALESCE(NULLIF(TRIM(pai.jantina), ''), '-') AS jantina,
                   GROUP_CONCAT(
                       DISTINCT CONCAT(
                           asukan.nama_acara,
                           CASE
                               WHEN asukan.kategori IS NOT NULL AND asukan.kategori != ''
                               THEN CONCAT(' (', asukan.kategori, ')')
                               ELSE ''
                           END
                       )
                       ORDER BY asukan.nama_acara ASC
                       SEPARATOR ', '
                   ) AS sukan_berdaftar
            FROM users u
            LEFT JOIN profile_acc_info pai ON pai.user_id = u.id
            LEFT JOIN pilih_sukan ps
                   ON ps.user_id = u.id
                  AND (ps.status_penyertaan = 'Berdaftar' OR ps.status_penyertaan IS NULL)
            LEFT JOIN acara_sukan asukan ON asukan.id = ps.acara_sukan_id
            GROUP BY u.id, u.name, u.no_matrik, u.email, pai.course_code, pai.fakulti, pai.no_telefon, pai.jantina
            ORDER BY course_code ASC, u.name ASC";

    $res = mysqli_query($conn, $sql);
    if (!$res) {
        $alertMessage = 'Gagal mengambil senarai peserta daripada database: ' . htmlspecialchars(mysqli_error($conn), ENT_QUOTES, 'UTF-8');
        $alertType = 'danger';
    } else {
        $codeSet = [];
        $facultySet = [];
        $sportSet = [];

        while ($row = mysqli_fetch_assoc($res)) {
            $row['user_id'] = (int) $row['user_id'];
            $row['course_code'] = strtoupper(trim($row['course_code'] ?: 'TIADA KOD'));
            $row['fakulti'] = trim($row['fakulti'] ?: '-');
            $row['sukan_berdaftar'] = $row['sukan_berdaftar'] ?: '-';

            $codeSet[$row['course_code']] = true;
            if ($row['fakulti'] !== '-') {
                $facultySet[$row['fakulti']] = true;
            }

            $sportList = [];
            if ($row['sukan_berdaftar'] !== '-') {
                foreach (explode(', ', $row['sukan_berdaftar']) as $sp) {
                    $spTrim = trim($sp);
                    if ($spTrim !== '') {
                        $sportList[] = $spTrim;
                        $sportSet[$spTrim] = true;
                    }
                }
            }

            $courseMatches = $matchByCourse[$row['course_code']] ?? [];
            $winCount = 0;
            $lossCount = 0;
            $drawCount = 0;
            foreach ($courseMatches as $mRec) {
                if ($mRec['outcome'] === 'MENANG') $winCount++;
                elseif ($mRec['outcome'] === 'KALAH') $lossCount++;
                else $drawCount++;
            }

            if ($winCount + $lossCount + $drawCount === 0) {
                $statusLabel = 'Tiada Rekod';
                $statusKey = 'TIADA REKOD';
                $statusRingkas = 'Tiada Rekod';
            } elseif ($winCount > 0 && $lossCount === 0) {
                $statusLabel = 'Menang';
                $statusKey = 'MENANG';
                $statusRingkas = "Menang ({$winCount}M" . ($drawCount > 0 ? " {$drawCount}S" : '') . ')';
            } elseif ($lossCount > 0 && $winCount === 0) {
                $statusLabel = 'Kalah';
                $statusKey = 'KALAH';
                $statusRingkas = "Kalah ({$lossCount}K" . ($drawCount > 0 ? " {$drawCount}S" : '') . ')';
            } elseif ($winCount > 0 && $lossCount > 0) {
                $statusLabel = 'Menang / Kalah';
                $statusKey = 'MENANG';
                $statusRingkas = "{$winCount}M / {$lossCount}K" . ($drawCount > 0 ? " / {$drawCount}S" : '');
            } else {
                $statusLabel = 'Seri';
                $statusKey = 'SERI';
                $statusRingkas = "Seri ({$drawCount}S)";
            }

            $row['status_perlawanan_label'] = $statusLabel;
            $row['status_perlawanan_key'] = $statusKey;
            $row['status_perlawanan_ringkas'] = $statusRingkas;

            $matchCode = ($selectedCode === 'ALL' || $row['course_code'] === $selectedCode);
            $matchFaculty = ($selectedFaculty === 'ALL' || strcasecmp($row['fakulti'], $selectedFaculty) === 0);
            $matchSport = ($selectedSport === 'ALL' || in_array($selectedSport, $sportList, true));
            $matchStatus = ($selectedMatchStatus === 'ALL' || $row['status_perlawanan_key'] === $selectedMatchStatus);

            $matchSearch = true;
            if ($searchQuery !== '') {
                $haystack = strtolower($row['nama_pelajar'] . ' ' . $row['course_code'] . ' ' . $row['no_matrik'] . ' ' . $row['fakulti'] . ' ' . $row['sukan_berdaftar']);
                $matchSearch = str_contains($haystack, strtolower($searchQuery));
            }

            if ($matchCode && $matchFaculty && $matchSport && $matchStatus && $matchSearch) {
                $students[] = $row;
            }
        }

        $courseCodes = array_keys($codeSet);
        sort($courseCodes, SORT_NATURAL | SORT_FLAG_CASE);

        $faculties = array_keys($facultySet);
        sort($faculties, SORT_NATURAL | SORT_FLAG_CASE);

        $sports = array_keys($sportSet);
        sort($sports, SORT_NATURAL | SORT_FLAG_CASE);
    }
}

$multiplier = ($sortDir === 'desc') ? -1 : 1;
usort($students, static function (array $a, array $b) use ($sortBy, $multiplier): int {
    $cmp = match ($sortBy) {
        'fakulti' => strnatcasecmp($a['fakulti'], $b['fakulti']) ?: strnatcasecmp($a['course_code'], $b['course_code']) ?: strnatcasecmp($a['nama_pelajar'], $b['nama_pelajar']),
        'sukan'   => strnatcasecmp($a['sukan_berdaftar'], $b['sukan_berdaftar']) ?: strnatcasecmp($a['nama_pelajar'], $b['nama_pelajar']),
        'nama'    => strnatcasecmp($a['nama_pelajar'], $b['nama_pelajar']),
        default   => strnatcasecmp($a['course_code'], $b['course_code']) ?: strnatcasecmp($a['nama_pelajar'], $b['nama_pelajar']),
    };
    return $cmp * $multiplier;
});

$groupedSections = [];
foreach ($students as $st) {
    $groupKey = match ($sortBy) {
        'fakulti' => 'Fakulti: ' . $st['fakulti'],
        'sukan'   => 'Sukan: ' . $st['sukan_berdaftar'],
        'nama'    => 'Senarai Peserta (Mengikut Nama)',
        default   => 'Course Code: ' . $st['course_code'],
    };
    $groupedSections[$groupKey][] = $st;
}
?>
<!DOCTYPE html>
<html lang="ms">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Senarai Peserta Mengikut Course Code - SUPRO UiTM</title>

  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link rel="stylesheet" href="style.css">
  <link rel="stylesheet" href="participant_admin.css">
  <link rel="stylesheet" href="admin.css">
  <link rel="stylesheet" href="footer.css">
</head>
<body>

  <!-- Top Navigation Bar -->
  <nav class="navbar navbar-dark top-navbar border-bottom px-3 sticky-top">
    <div class="d-flex align-items-center">
      <button class="btn btn-outline-light me-3" id="sidebarToggle" type="button" aria-label="Toggle sidebar">
        <i class="bi bi-list fs-5"></i>
      </button>

      <div class="vr mx-2 text-light opacity-50" style="height: 24px;"></div>

      <a class="navbar-brand fw-bold d-flex align-items-center gap-2 mb-0 ms-2" href="admin.html">
        <img src="logo.png" alt="SUPRO Logo" class="brand-logo">
        <i>SUPRO</i>
        <span class="slogan">| Unity Through Sports</span>
      </a>
    </div>

    <div>
      <a href="index.html" class="btn btn-outline-light btn-sm">
        <i class="bi bi-box-arrow-right me-1"></i> Log out
      </a>
    </div>
  </nav>

  <div class="d-flex">
    <!-- Left Sidebar -->
    <aside class="sidebar bg-light border-end" id="sidebar">
      <ul class="nav flex-column pt-2">
        <li class="nav-item">
          <a class="nav-link" href="admin.html">Dashboard</a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="faculty_sport.php">Faculty &amp; Sport Set up</a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="fixture.php">Fixture &amp; Schedule Generator</a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="matchresult.php">Match Result</a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="announcement.php">Announcement</a>
        </li>
        <li class="nav-item">
          <a class="nav-link active" href="participant_admin.php">Participant List</a>
        </li>
      </ul>
    </aside>

    <main class="container my-4 flex-grow-1">
      <section class="supro-intro p-4 p-md-4 rounded-4 shadow-sm border">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3 no-print">
          <div>
            <span class="badge rounded-pill mb-2 supro-badge">Admin Rekod Peserta</span>
            <h1 class="h3 fw-bold mb-1">Senarai Peserta Mengikut Course Code</h1>
            <p class="text-muted mb-0">Tapis, susun mengikut sukan/fakulti/course code, semak status perlawanan dan cetak senarai.</p>
          </div>
          <div class="d-flex flex-wrap align-items-center gap-2">
            <button type="button" class="btn btn-dark btn-sm px-3 py-2" onclick="printStudentList()">
              <i class="bi bi-printer me-1"></i> Print Senarai
            </button>
            <a href="participant.html" class="btn btn-outline-secondary btn-sm px-3 py-2">Lihat Senarai Participant &rarr;</a>
            <span class="badge rounded-pill participant-course-badge px-3 py-2">
              Jumlah Peserta: <?= count($students) ?>
            </span>
          </div>
        </div>

        <?php if ($alertMessage !== ''): ?>
          <div class="alert alert-<?= htmlspecialchars($alertType, ENT_QUOTES, 'UTF-8') ?> no-print" role="alert">
            <?= $alertMessage ?>
          </div>
        <?php endif; ?>

        <!-- FILTER, SORT & CARIAN -->
        <form method="GET" action="" id="filterForm" class="row g-2 mb-4 bg-white p-3 rounded-3 shadow-sm border align-items-end no-print">
          <div class="col-md-3">
            <label for="filterFaculty" class="form-label small fw-semibold mb-1">Fakulti</label>
            <select name="fakulti" id="filterFaculty" class="form-select form-select-sm" onchange="this.form.submit()">
              <option value="ALL" <?= $selectedFaculty === 'ALL' ? 'selected' : '' ?>>Semua Fakulti</option>
              <?php foreach ($faculties as $facItem): ?>
                <option value="<?= htmlspecialchars($facItem, ENT_QUOTES, 'UTF-8') ?>" <?= $selectedFaculty === $facItem ? 'selected' : '' ?>>
                  <?= htmlspecialchars($facItem, ENT_QUOTES, 'UTF-8') ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="col-md-3">
            <label for="filterCode" class="form-label small fw-semibold mb-1">Course Code</label>
            <select name="course_code" id="filterCode" class="form-select form-select-sm" onchange="this.form.submit()">
              <option value="ALL" <?= $selectedCode === 'ALL' ? 'selected' : '' ?>>Semua Course Code</option>
              <?php foreach ($courseCodes as $codeItem): ?>
                <option value="<?= htmlspecialchars($codeItem, ENT_QUOTES, 'UTF-8') ?>" <?= $selectedCode === $codeItem ? 'selected' : '' ?>>
                  <?= htmlspecialchars($codeItem, ENT_QUOTES, 'UTF-8') ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="col-md-3">
            <label for="filterSport" class="form-label small fw-semibold mb-1">Sukan</label>
            <select name="sukan" id="filterSport" class="form-select form-select-sm" onchange="this.form.submit()">
              <option value="ALL" <?= $selectedSport === 'ALL' ? 'selected' : '' ?>>Semua Sukan</option>
              <?php foreach ($sports as $spItem): ?>
                <option value="<?= htmlspecialchars($spItem, ENT_QUOTES, 'UTF-8') ?>" <?= $selectedSport === $spItem ? 'selected' : '' ?>>
                  <?= htmlspecialchars($spItem, ENT_QUOTES, 'UTF-8') ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="col-md-3">
            <label for="filterStatus" class="form-label small fw-semibold mb-1">Status Perlawanan</label>
            <select name="status_perlawanan" id="filterStatus" class="form-select form-select-sm" onchange="this.form.submit()">
              <option value="ALL" <?= $selectedMatchStatus === 'ALL' ? 'selected' : '' ?>>Semua Status</option>
              <option value="MENANG" <?= $selectedMatchStatus === 'MENANG' ? 'selected' : '' ?>>Menang</option>
              <option value="KALAH" <?= $selectedMatchStatus === 'KALAH' ? 'selected' : '' ?>>Kalah</option>
              <option value="SERI" <?= $selectedMatchStatus === 'SERI' ? 'selected' : '' ?>>Seri</option>
              <option value="TIADA REKOD" <?= $selectedMatchStatus === 'TIADA REKOD' ? 'selected' : '' ?>>Tiada Rekod</option>
            </select>
          </div>

          <div class="col-md-3">
            <label for="sortBy" class="form-label small fw-semibold mb-1">Sort Mengikut</label>
            <select name="sort_by" id="sortBy" class="form-select form-select-sm" onchange="this.form.submit()">
              <option value="course_code" <?= $sortBy === 'course_code' ? 'selected' : '' ?>>Course Code</option>
              <option value="fakulti" <?= $sortBy === 'fakulti' ? 'selected' : '' ?>>Fakulti</option>
              <option value="sukan" <?= $sortBy === 'sukan' ? 'selected' : '' ?>>Sukan</option>
              <option value="nama" <?= $sortBy === 'nama' ? 'selected' : '' ?>>Nama Pelajar</option>
            </select>
          </div>

          <div class="col-md-2">
            <label for="sortDir" class="form-label small fw-semibold mb-1">Arah Sort</label>
            <select name="sort_dir" id="sortDir" class="form-select form-select-sm" onchange="this.form.submit()">
              <option value="asc" <?= $sortDir === 'asc' ? 'selected' : '' ?>>A - Z (Asc)</option>
              <option value="desc" <?= $sortDir === 'desc' ? 'selected' : '' ?>>Z - A (Desc)</option>
            </select>
          </div>

          <div class="col-md-7">
            <label for="searchStudent" class="form-label small fw-semibold mb-1">Cari Nama / Course Code / Fakulti / No. Matrik</label>
            <div class="d-flex flex-nowrap gap-2">
              <input
                type="text"
                name="q"
                id="searchStudent"
                class="form-control form-control-sm"
                value="<?= htmlspecialchars($searchQuery, ENT_QUOTES, 'UTF-8') ?>"
                placeholder="Contoh: Ahmad / SI260 / Fakulti Sains Maklumat"
              >
              <button type="submit" class="btn btn-primary btn-sm px-3 text-nowrap">Cari</button>
              <a href="participant_admin.php" class="btn btn-outline-secondary btn-sm px-3 text-nowrap">Reset</a>
            </div>
          </div>
        </form>

        <!-- SENARAI PESERTA (BAHAGIAN YANG DICETAK SAHAJA) -->
        <div id="printStudentList">
          <?php if (empty($groupedSections)): ?>
            <div class="bg-white p-4 rounded-3 shadow-sm border text-center text-muted">
              Tiada rekod peserta ditemui untuk tapisan semasa.
            </div>
          <?php else: ?>
            <div class="d-flex flex-column gap-4">
              <?php foreach ($groupedSections as $sectionTitle => $groupStudents): ?>
                <div class="participant-course-section shadow-sm">
                  <div class="participant-course-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <h2 class="h5 fw-bold mb-0"><?= htmlspecialchars($sectionTitle, ENT_QUOTES, 'UTF-8') ?></h2>
                    <span class="badge rounded-pill participant-course-badge px-3 py-1">
                      <?= count($groupStudents) ?> Peserta
                    </span>
                  </div>

                  <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 supro-table">
                      <thead>
                        <tr>
                          <th scope="col" class="text-center">#</th>
                          <th scope="col">Nama Pelajar &amp; Course Code</th>
                          <th scope="col">Fakulti</th>
                          <th scope="col">No. Matrik</th>
                          <th scope="col">Sukan Berdaftar</th>
                          <th scope="col" class="text-center">Status Perlawanan</th>
                          <th scope="col" class="text-center no-print">Profil</th>
                        </tr>
                      </thead>
                      <tbody>
                        <?php foreach ($groupStudents as $idx => $st): ?>
                          <?php
                            $uid = (int) $st['user_id'];
                            $profileUrl = 'view_student.php?id=' . $uid;
                            $badgeClass = match ($st['status_perlawanan_key']) {
                                'MENANG' => 'match-status-win',
                                'KALAH'  => 'match-status-loss',
                                'SERI'   => 'match-status-draw',
                                default  => 'match-status-none',
                            };
                          ?>
                          <tr>
                            <td class="text-center text-muted"><?= $idx + 1 ?></td>
                            <td>
                              <span class="fw-bold"><?= htmlspecialchars($st['nama_pelajar'], ENT_QUOTES, 'UTF-8') ?></span>
                              <span class="badge rounded-pill participant-course-badge ms-2"><?= htmlspecialchars($st['course_code'], ENT_QUOTES, 'UTF-8') ?></span>
                            </td>
                            <td><small><?= htmlspecialchars($st['fakulti'], ENT_QUOTES, 'UTF-8') ?></small></td>
                            <td><small class="text-muted"><?= htmlspecialchars($st['no_matrik'], ENT_QUOTES, 'UTF-8') ?></small></td>
                            <td><small><?= htmlspecialchars($st['sukan_berdaftar'], ENT_QUOTES, 'UTF-8') ?></small></td>
                            <td class="text-center">
                              <span class="match-status-badge <?= $badgeClass ?>">
                                <?= htmlspecialchars($st['status_perlawanan_ringkas'], ENT_QUOTES, 'UTF-8') ?>
                              </span>
                            </td>
                            <td class="text-center no-print">
                              <a href="<?= htmlspecialchars($profileUrl, ENT_QUOTES, 'UTF-8') ?>" class="btn btn-sm btn-view-profile px-3">
                                Lihat Profil
                              </a>
                            </td>
                          </tr>
                        <?php endforeach; ?>
                      </tbody>
                    </table>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>
      </section>
    </main>
  </div>

  <script>
    function printStudentList() {
      const target = document.getElementById('printStudentList');
      if (!target) {
        window.print();
        return;
      }

      document.getElementById('suproPrintFrame')?.remove();

      const iframe = document.createElement('iframe');
      iframe.id = 'suproPrintFrame';
      iframe.style.position = 'fixed';
      iframe.style.right = '0';
      iframe.style.bottom = '0';
      iframe.style.width = '0';
      iframe.style.height = '0';
      iframe.style.border = '0';
      document.body.appendChild(iframe);

      const clone = target.cloneNode(true);
      clone.querySelectorAll('.no-print, th:last-child, td:last-child').forEach(el => el.remove());

      const frameWin = iframe.contentWindow;
      const doc = frameWin.document;
      doc.open();
      doc.write(`
        <!DOCTYPE html>
        <html lang="ms">
        <head>
          <meta charset="UTF-8">
          <title>Senarai Peserta - SUPRO UiTM</title>
          <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
          <style>
            body {
              background: #ffffff !important;
              padding: 16px;
              font-family: system-ui, -apple-system, sans-serif;
            }
            .participant-course-section {
              border: 1px solid #e5e7eb;
              border-radius: 12px;
              padding: 16px 20px;
              margin-bottom: 16px;
              break-inside: avoid;
            }
            .participant-course-header {
              display: flex;
              justify-content: space-between;
              align-items: center;
              border-bottom: 1px solid #ede9fe;
              padding-bottom: 10px;
              margin-bottom: 12px;
            }
            .participant-course-badge {
              background-color: #f0e9ff;
              color: #4f2d7f;
              font-weight: 600;
              padding: 4px 10px;
              border-radius: 999px;
              font-size: 0.8rem;
            }
            .match-status-badge {
              font-size: 0.75rem;
              font-weight: 600;
              padding: 4px 10px;
              border-radius: 999px;
              display: inline-block;
            }
            .match-status-win { background-color: #dcfce7; color: #166534; }
            .match-status-loss { background-color: #fee2e2; color: #991b1b; }
            .match-status-draw { background-color: #fef3c7; color: #92400e; }
            .match-status-none { background-color: #f3f4f6; color: #4b5563; }
          </style>
        </head>
        <body>
          ${clone.innerHTML}
        </body>
        </html>
      `);
      doc.close();

      let printed = false;
      const triggerPrint = () => {
        if (printed || !iframe.contentWindow) return;
        printed = true;
        iframe.contentWindow.focus();
        iframe.contentWindow.print();
      };

      iframe.onload = () => setTimeout(triggerPrint, 200);
      setTimeout(triggerPrint, 600);
    }

    document.getElementById('sidebarToggle')?.addEventListener('click', function () {
      document.getElementById('sidebar')?.classList.toggle('collapsed');
    });
  </script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
  <footer class="footer-supro py-3">
    <div class="container text-center">
      <span class="small">© 2026 SUPRO — Sukan Antara Program (UiTM). All rights reserved.</span>
    </div>
  </footer>
</body>
</html>