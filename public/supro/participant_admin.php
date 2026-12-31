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
$selectedCode = strtoupper(trim($_GET['course_code'] ?? 'ALL'));
if ($selectedCode === '') {
    $selectedCode = 'ALL';
}
$searchQuery = trim($_GET['q'] ?? '');

if (!isset($conn) || !($conn instanceof mysqli) || mysqli_connect_errno()) {
    $alertMessage = 'Sambungan database (<code>$conn</code>) tidak aktif. Semak fail <code>connection.php</code>.';
    $alertType = 'warning';
} else {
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
        while ($row = mysqli_fetch_assoc($res)) {
            $row['user_id'] = (int) $row['user_id'];
            $row['course_code'] = strtoupper(trim($row['course_code'] ?: 'TIADA KOD'));
            $row['sukan_berdaftar'] = $row['sukan_berdaftar'] ?: '-';
            $codeSet[$row['course_code']] = true;

            $matchCode = ($selectedCode === 'ALL' || $row['course_code'] === $selectedCode);

            if ($matchCode) { // name search is done in the browser
                $students[] = $row;
            }
        }
        $courseCodes = array_keys($codeSet);
        sort($courseCodes, SORT_NATURAL | SORT_FLAG_CASE);
    }
}

$groupedByCode = [];
foreach ($students as $st) {
    $groupedByCode[$st['course_code']][] = $st;
}
?>
<!DOCTYPE html>
<html lang="ms">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Senarai Peserta Mengikut Course Code - SUPRO UiTM</title>

  <link href="https://cdn.jsdelivr.net/npm/bootstrap@6.0.0-alpha.2/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-MKn5NWVBEuQXJE7TSKSgPUmMiSCmVTfCsR+VSSeQpHnoyJQZZFn/kBn+Ht5jZDPQ" crossorigin="anonymous">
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

    <main class="container my-5 flex-grow-1">
      <section class="supro-intro p-4 p-md-5 rounded-4 shadow-sm border">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
          <div>
            <span class="badge rounded-pill mb-2 supro-badge">Admin Rekod Peserta</span>
            <h1 class="h3 fw-bold mb-1">Senarai Peserta Mengikut Course Code</h1>
            <p class="text-muted mb-0">Nama pelajar dan course code daripada profil disusun mengikut course code.</p>
          </div>
          <div class="d-flex flex-wrap align-items-center gap-2">
            <a href="participant.html" class="btn btn-outline-secondary btn-sm px-3 py-2">Lihat Senarai Participant &rarr;</a>
            <span class="badge rounded-pill participant-course-badge px-3 py-2">
              Jumlah Peserta: <?= count($students) ?>
            </span>
          </div>
        </div>

        <?php if ($alertMessage !== ''): ?>
          <div class="alert alert-<?= htmlspecialchars($alertType, ENT_QUOTES, 'UTF-8') ?>" role="alert">
            <?= $alertMessage ?>
          </div>
        <?php endif; ?>

        <!-- FILTER COURSE CODE & CARIAN -->
        <form method="GET" action="" class="row g-2 mb-4 bg-white p-3 rounded-3 shadow-sm border align-items-end">
          <div class="col-md-4">
            <label for="filterCode" class="form-label small fw-semibold mb-1"> Course Code</label>
            <select name="course_code" id="filterCode" class="form-select form-select-sm" onchange="this.form.submit()">
              <option value="all" <?= $selectedCode === 'ALL' ? 'selected' : '' ?>>Semua Course Code</option>
              <?php foreach ($courseCodes as $codeItem): ?>
                <option value="<?= htmlspecialchars($codeItem, ENT_QUOTES, 'UTF-8') ?>" <?= $selectedCode === $codeItem ? 'selected' : '' ?>>
                  <?= htmlspecialchars($codeItem, ENT_QUOTES, 'UTF-8') ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="col-md-8">
            <label for="searchStudent" class="form-label small fw-semibold mb-1">Cari Nama / Course Code / No. Matrik</label>
            <div class="d-flex flex-nowrap gap-2">
              <input
                type="text"
                name="q"
                id="searchStudent"
                class="form-control form-control-sm"
                value="<?= htmlspecialchars($searchQuery, ENT_QUOTES, 'UTF-8') ?>"
                placeholder="Contoh: Ahmad / SI260 / 2023123456"
              >
              <a href="participant_admin.php" class="btn btn-outline-secondary btn-sm px-3 text-nowrap">Reset</a>
            </div>
          </div>
        </form>

        <!-- SENARAI PESERTA DIBAHAGIKAN MENGIKUT COURSE CODE -->
        <?php if (empty($groupedByCode)): ?>
          <div class="bg-white p-4 rounded-3 shadow-sm border text-center text-muted">
            Tiada rekod peserta ditemui untuk tapisan semasa.
          </div>
        <?php else: ?>
          <div class="d-flex flex-column gap-4">
            <?php foreach ($groupedByCode as $codeGroup => $groupStudents): ?>
              <div class="participant-course-section shadow-sm">
                <div class="participant-course-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                  <h2 class="h5 fw-bold mb-0">Course Code: <?= htmlspecialchars($codeGroup, ENT_QUOTES, 'UTF-8') ?></h2>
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
                        <th scope="col">No. Matrik</th>
                        <th scope="col">Sukan Berdaftar</th>
                        <th scope="col" class="text-center">Profil</th>
                      </tr>
                    </thead>
                    <tbody>
                      <?php foreach ($groupStudents as $idx => $st): ?>
                        <?php
                          $uid = (int) $st['user_id'];
                          $profileUrl = 'view_student.php?id=' . $uid;
                        ?>
                        <tr>
                          <td class="text-center text-muted"><?= $idx + 1 ?></td>
                          <td>
                            <span class="fw-bold"><?= htmlspecialchars($st['nama_pelajar'], ENT_QUOTES, 'UTF-8') ?></span>
                            <span class="badge rounded-pill participant-course-badge ms-2"><?= htmlspecialchars($st['course_code'], ENT_QUOTES, 'UTF-8') ?></span>
                          </td>
                          <td><small class="text-muted"><?= htmlspecialchars($st['no_matrik'], ENT_QUOTES, 'UTF-8') ?></small></td>
                          <td><small><?= htmlspecialchars($st['sukan_berdaftar'], ENT_QUOTES, 'UTF-8') ?></small></td>
                          <td class="text-center">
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
        <div id="noMatch" class="bg-white p-4 rounded-3 shadow-sm border text-center text-muted" hidden>
          Tiada peserta sepadan dengan carian.
        </div>
      </section>
    </main>
  </div>

  <script>
    // Search as you type: name, course code or matric number
    const searchBox = document.getElementById('searchStudent');
    function filterStudents() {
      const word = searchBox.value.trim().toLowerCase();
      document.querySelectorAll('.participant-course-section').forEach(section => {
        let shown = 0;
        section.querySelectorAll('tbody tr').forEach(row => {
          // first three columns after "#": name + course code, matric no.
          const text = (row.cells[1].textContent + ' ' + row.cells[2].textContent).toLowerCase();
          row.hidden = !text.includes(word);
          if (!row.hidden) shown++;
        });
        section.hidden = shown === 0;
      });
      document.getElementById('noMatch').hidden =
        !!document.querySelector('.participant-course-section:not([hidden])') ||
        !document.querySelector('.participant-course-section');
    }
    searchBox.addEventListener('input', filterStudents);
    searchBox.form.addEventListener('submit', event => event.preventDefault());
    filterStudents();

    document.getElementById('sidebarToggle')?.addEventListener('click', function () {
      document.getElementById('sidebar')?.classList.toggle('collapsed');
    });
  </script>
  <script type="module" src="https://cdn.jsdelivr.net/npm/bootstrap@6.0.0-alpha.2/dist/js/bootstrap.bundle.min.js" integrity="sha384-+PW0IDVGGwmpaBQvcXY+W0BcpHpITFB3dSfSoGvDdHtLbrLpSbpGcvtQRM/BJpz+" crossorigin="anonymous"></script>
  <footer class="footer-supro py-3">
    <div class="container text-center">
      <span class="small">© 2026 SUPRO — Sukan Antara Program (UiTM). All rights reserved.</span>
    </div>
  </footer>
</body>
</html>