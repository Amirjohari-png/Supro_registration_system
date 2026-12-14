<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Aktifkan blok ini jika anda mahu menyekat akses terus ke announcement.php tanpa login admin:
// if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
//     header('Location: auth.php');
//     exit;
// }

require_once __DIR__ . '/connection.php';

$alertMessage = '';
$alertType = 'info';

if (!isset($conn) || !($conn instanceof mysqli) || mysqli_connect_errno()) {
    $alertMessage = 'Sambungan database (<code>$conn</code>) tidak aktif. Semak fail <code>connection.php</code>.';
    $alertType = 'warning';
}

/**
 * Pastikan admin_id wujud dalam jadual `admins` supaya tidak berlaku ralat foreign key.
 */
function resolveValidAdminId(mysqli $conn, int $candidateId): ?int {
    if ($candidateId > 0) {
        $stmt = mysqli_prepare($conn, "SELECT id FROM admins WHERE id = ? LIMIT 1");
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 'i', $candidateId);
            mysqli_stmt_execute($stmt);
            $res = mysqli_stmt_get_result($stmt);
            $row = $res ? mysqli_fetch_assoc($res) : null;
            mysqli_stmt_close($stmt);
            if ($row) {
                return (int) $row['id'];
            }
        }
    }

    $fallbackRes = mysqli_query($conn, "SELECT id FROM admins ORDER BY id ASC LIMIT 1");
    if ($fallbackRes && ($fallbackRow = mysqli_fetch_assoc($fallbackRes))) {
        return (int) $fallbackRow['id'];
    }

    return null;
}

/**
 * Mengemas kini bahagian pengumuman di dalam index.html secara automatik
 * berdasarkan rekod terkini daripada jadual `pengumuman`.
 */
function syncAnnouncementsToHome(mysqli $conn, string $homeFilePath = __DIR__ . '/index.html', ?string &$errorReason = null): bool {
    $errorReason = null;

    if (!file_exists($homeFilePath)) {
        $errorReason = 'Fail <code>index.html</code> tidak ditemui.';
        return false;
    }

    if (!is_writable($homeFilePath)) {
        $errorReason = 'Fail <code>index.html</code> tidak mempunyai izin tulis (<em>read-only</em>).';
        return false;
    }

    $sql = "SELECT p.id, p.tajuk, p.kandungan, p.tarikh_siar,
                   COALESCE(a.name, 'Urusetia SUPRO') AS nama_admin
            FROM pengumuman p
            LEFT JOIN admins a ON p.admin_id = a.id
            ORDER BY p.tarikh_siar DESC, p.id DESC";
    $res = mysqli_query($conn, $sql);
    if (!$res) {
        $errorReason = 'Query jadual <code>pengumuman</code> gagal.';
        return false;
    }

    $cardsHtml = '';
    while ($row = mysqli_fetch_assoc($res)) {
        $tajuk = htmlspecialchars($row['tajuk'], ENT_QUOTES, 'UTF-8');
        $kandungan = nl2br(htmlspecialchars($row['kandungan'], ENT_QUOTES, 'UTF-8'));
        $adminName = htmlspecialchars($row['nama_admin'], ENT_QUOTES, 'UTF-8');
        $tarikhFmt = date('d M Y, h:i A', strtotime($row['tarikh_siar']));

        $cardsHtml .= <<<HTML
      <article class="announcement-card p-3 p-md-4 rounded-3 mb-3 bg-white shadow-sm">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
          <h3 class="h5 fw-bold mb-0 announcement-title">{$tajuk}</h3>
          <span class="badge rounded-pill announcement-date-badge">{$tarikhFmt}</span>
        </div>
        <p class="mb-2 announcement-body">{$kandungan}</p>
        <small class="text-muted">Disiarkan oleh: <strong>{$adminName}</strong></small>
      </article>

HTML;
    }

    if ($cardsHtml === '') {
        $cardsHtml = <<<HTML
      <div class="text-center py-4 text-muted bg-white rounded-3">
        Tiada pengumuman terkini buat masa ini.
      </div>

HTML;
    }

    $sectionBlock = <<<HTML
<!-- SUPRO_ANNOUNCEMENTS_START -->
<section id="suproAnnouncements" class="supro-intro p-4 p-md-5 rounded-4 shadow-sm border">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
      <span class="badge rounded-pill mb-2 supro-badge">Info &amp; Hebahan Terkini</span>
      <h2 class="h3 fw-bold mb-0">Pengumuman SUPRO</h2>
    </div>
  </div>
  <div class="announcement-list">
{$cardsHtml}  </div>
</section>
<!-- SUPRO_ANNOUNCEMENTS_END -->
HTML;

    $htmlContent = file_get_contents($homeFilePath);
    if ($htmlContent === false) {
        $errorReason = 'Gagal membaca kandungan <code>index.html</code>.';
        return false;
    }

    $markerPattern = '/<!-- SUPRO_ANNOUNCEMENTS_START -->.*?<!-- SUPRO_ANNOUNCEMENTS_END -->/is';
    if (preg_match($markerPattern, $htmlContent)) {
        $updatedHtml = preg_replace($markerPattern, $sectionBlock, $htmlContent, 1);
    } elseif (preg_match('/<main\b[^>]*>/i', $htmlContent)) {
        $updatedHtml = preg_replace('/(<main\b[^>]*>)/i', "$1\n" . $sectionBlock . "\n", $htmlContent, 1);
    } else {
        $errorReason = 'Tag penanda pengumuman atau <code>&lt;main&gt;</code> tidak ditemui dalam <code>index.html</code>.';
        return false;
    }

    if ($updatedHtml === null || file_put_contents($homeFilePath, $updatedHtml) === false) {
        $errorReason = 'Gagal menulis semula kandungan ke <code>index.html</code>.';
        return false;
    }

    return true;
}

// Proses Tambah / Edit / Padam Pengumuman
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($conn) && ($conn instanceof mysqli)) {
    $action         = $_POST['action'] ?? 'create';
    $announcementId = (int) ($_POST['announcement_id'] ?? 0);
    $tajuk          = trim($_POST['tajuk'] ?? '');
    $kandungan      = trim($_POST['kandungan'] ?? '');
    $sessionAdminId = (isset($_SESSION['user_id']) && ($_SESSION['role'] ?? '') === 'admin')
                      ? (int) $_SESSION['user_id']
                      : 1;
    $adminId        = resolveValidAdminId($conn, $sessionAdminId);
    $syncReason     = null;

    if ($action === 'delete' && $announcementId > 0) {
        $stmt = mysqli_prepare($conn, "DELETE FROM pengumuman WHERE id = ?");
        mysqli_stmt_bind_param($stmt, 'i', $announcementId);

        if (mysqli_stmt_execute($stmt)) {
            $synced = syncAnnouncementsToHome($conn, __DIR__ . '/index.html', $syncReason);
            $alertMessage = $synced
                ? 'Pengumuman berjaya dipadam dan paparan di <strong>Home (index.html)</strong> telah dikemas kini.'
                : 'Pengumuman dipadam dari database, tetapi gagal menulis ke <strong>index.html</strong> (' . $syncReason . ').';
            $alertType = $synced ? 'success' : 'warning';
        } else {
            $alertMessage = 'Ralat semasa memadam pengumuman.';
            $alertType = 'danger';
        }
        mysqli_stmt_close($stmt);

    } elseif ($tajuk === '' || $kandungan === '') {
        $alertMessage = 'Sila masukkan tajuk dan kandungan pengumuman.';
        $alertType = 'danger';

    } elseif ($action === 'update' && $announcementId > 0) {
        $stmt = mysqli_prepare(
            $conn,
            "UPDATE pengumuman SET tajuk = ?, kandungan = ?, admin_id = ? WHERE id = ?"
        );
        mysqli_stmt_bind_param($stmt, 'ssii', $tajuk, $kandungan, $adminId, $announcementId);

        if (mysqli_stmt_execute($stmt)) {
            $synced = syncAnnouncementsToHome($conn, __DIR__ . '/index.html', $syncReason);
            $alertMessage = $synced
                ? 'Pengumuman berjaya dikemas kini dan terus dipaparkan di <strong>Home (index.html)</strong>.'
                : 'Pengumuman dikemas kini dalam database, tetapi gagal menulis ke <strong>index.html</strong> (' . $syncReason . ').';
            $alertType = $synced ? 'success' : 'warning';
        } else {
            $alertMessage = 'Ralat semasa mengemas kini pengumuman.';
            $alertType = 'danger';
        }
        mysqli_stmt_close($stmt);

    } else {
        $stmt = mysqli_prepare(
            $conn,
            "INSERT INTO pengumuman (admin_id, tajuk, kandungan) VALUES (?, ?, ?)"
        );
        mysqli_stmt_bind_param($stmt, 'iss', $adminId, $tajuk, $kandungan);

        if (mysqli_stmt_execute($stmt)) {
            $synced = syncAnnouncementsToHome($conn, __DIR__ . '/index.html', $syncReason);
            $alertMessage = $synced
                ? 'Pengumuman baharu berjaya disiarkan dan muncul di <strong>Home (index.html)</strong>.'
                : 'Pengumuman disimpan ke database, tetapi gagal menulis ke <strong>index.html</strong> (' . $syncReason . ').';
            $alertType = $synced ? 'success' : 'warning';
        } else {
            $alertMessage = 'Ralat semasa menyimpan pengumuman baharu.';
            $alertType = 'danger';
        }
        mysqli_stmt_close($stmt);
    }
}

// Ambil semua rekod pengumuman untuk senarai admin
$announcements = [];
if (isset($conn) && ($conn instanceof mysqli)) {
    $sql = "SELECT p.id, p.admin_id, p.tajuk, p.kandungan, p.tarikh_siar,
                   COALESCE(a.name, 'Urusetia SUPRO') AS nama_admin
            FROM pengumuman p
            LEFT JOIN admins a ON p.admin_id = a.id
            ORDER BY p.tarikh_siar DESC, p.id DESC";
    $res = mysqli_query($conn, $sql);
    if ($res) {
        while ($row = mysqli_fetch_assoc($res)) {
            $announcements[] = $row;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ms">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Manage Announcement - SUPRO UiTM</title>

  <link href="https://cdn.jsdelivr.net/npm/bootstrap@6.0.0-alpha.2/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-MKn5NWVBEuQXJE7TSKSgPUmMiSCmVTfCsR+VSSeQpHnoyJQZZFn/kBn+Ht5jZDPQ" crossorigin="anonymous">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link rel="stylesheet" href="style.css">
  <link rel="stylesheet" href="css/announcement.css">
</head>
<body>

  <!-- Top Navigation Bar -->
  <nav class="navbar navbar-dark top-navbar border-bottom px-3 sticky-top">
    <div class="d-flex align-items-center">
      <button class="btn btn-outline-light me-3" id="sidebarToggle" type="button" aria-label="Toggle sidebar">
        <i class="bi bi-list fs-5"></i>
      </button>

      <div class="vr mx-2 text-light opacity-50" style="height: 24px;"></div>

      <a class="navbar-brand fw-bold d-flex align-items-center gap-2 mb-0 ms-2" href="dashboard.html">
        <img src="logo.png" alt="SUPRO Logo" class="brand-logo">
        <i>SUPRO</i>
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
    <aside class="sidebar bg-light border-end" id="sidebar" style="z-index: 1020; position: relative;">
      <ul class="nav flex-column pt-2">
        <li class="nav-item">
          <a class="nav-link" href="dashboard.html">Dashboard</a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="authentication_role.html">Authentication &amp; Role Management</a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="faculty_sport.html">Faculty &amp; Sport Set up</a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="fixture.php">Fixture &amp; Schedule Generator</a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="matchresult.php">Match Result</a>
        </li>
        <li class="nav-item">
          <a class="nav-link active" href="announcement.php">Announcement</a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="participant_admin.php">Participant List</a>
        </li>
      </ul>
    </aside>

    <main class="container my-5 flex-grow-1">
      <section class="supro-intro p-4 p-md-5 rounded-4 shadow-sm border">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
          <div>
            <span class="badge rounded-pill mb-2 supro-badge">Admin Hebahan &amp; Info</span>
            <h1 class="h3 fw-bold mb-1">Create &amp; Manage Announcements</h1>
            <p class="text-muted mb-0">Siarkan maklumat penting terus ke halaman utama.</p>
          </div>
          <a href="index.html" class="btn btn-supro-purple btn-sm px-3 py-2">Lihat Home Page &rarr;</a>
        </div>

        <?php if ($alertMessage !== ''): ?>
          <div class="alert alert-<?= htmlspecialchars($alertType, ENT_QUOTES, 'UTF-8') ?>" role="alert">
            <?= $alertMessage ?>
          </div>
        <?php endif; ?>

        <!-- BORANG TAMBAH / EDIT PENGUMUMAN -->
        <form method="POST" action="" id="announcementForm" class="fixture-form-card shadow-sm mb-5">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <h2 class="h5 fw-bold mb-0" id="formTitle">Tambah Pengumuman Baharu</h2>
            <button type="button" class="btn btn-sm btn-outline-secondary d-none" id="cancelEditBtn" onclick="resetForm()">Batal Edit</button>
          </div>

          <input type="hidden" name="action" id="formAction" value="create">
          <input type="hidden" name="announcement_id" id="announcementId" value="">

          <div class="mb-3">
            <label for="tajukInput" class="form-label fw-semibold">Tajuk Pengumuman</label>
            <input
              type="text"
              name="tajuk"
              id="tajukInput"
              class="form-control"
              placeholder="Contoh: Kekosongan Slot Futsal Lelaki / Taklimat Pengurus Pasukan"
              required
            >
          </div>

          <div class="mb-3">
            <label for="kandunganInput" class="form-label fw-semibold">Kandungan / Maklumat</label>
            <textarea
              name="kandungan"
              id="kandunganInput"
              rows="4"
              class="form-control"
              placeholder="Tulis butiran penuh pengumuman di sini..."
              required
            ></textarea>
          </div>

          <div class="mt-3">
            <button type="submit" class="btn btn-success fw-semibold px-4" id="submitBtn">Siarkan Pengumuman</button>
          </div>
        </form>

        <!-- SENARAI PENGUMUMAN SEDIA ADA -->
        <div class="table-responsive rounded-3 shadow-sm bg-white">
          <table class="table table-hover align-middle mb-0 supro-table">
            <thead>
              <tr>
                <th scope="col">Tajuk</th>
                <th scope="col">Kandungan</th>
                <th scope="col">Tarikh Siar</th>
                <th scope="col">Admin</th>
                <th scope="col" class="text-center">Tindakan</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($announcements)): ?>
                <tr>
                  <td colspan="5" class="text-center text-muted py-4">Tiada pengumuman direkodkan lagi.</td>
                </tr>
              <?php else: ?>
                <?php foreach ($announcements as $ann): ?>
                  <tr>
                    <td class="fw-bold"><?= htmlspecialchars($ann['tajuk'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= nl2br(htmlspecialchars($ann['kandungan'], ENT_QUOTES, 'UTF-8')) ?></td>
                    <td><small class="text-muted"><?= htmlspecialchars(date('d/m/Y h:i A', strtotime($ann['tarikh_siar'])), ENT_QUOTES, 'UTF-8') ?></small></td>
                    <td><span class="sport-tag"><?= htmlspecialchars($ann['nama_admin'], ENT_QUOTES, 'UTF-8') ?></span></td>
                    <td class="text-center text-nowrap">
                      <button
                        type="button"
                        class="btn btn-sm btn-edit-fixture px-3 me-1"
                        onclick='editAnnouncement(<?= json_encode($ann, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>)'
                      >
                        Edit
                      </button>
                      <form method="POST" action="" class="d-inline" onsubmit="return confirm('Padam pengumuman ini?');">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="announcement_id" value="<?= (int) $ann['id'] ?>">
                        <button type="submit" class="btn btn-sm btn-outline-danger px-2">Padam</button>
                      </form>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </section>
    </main>
  </div>

  <script>
    function editAnnouncement(data) {
      document.getElementById('formAction').value = 'update';
      document.getElementById('announcementId').value = data.id;
      document.getElementById('tajukInput').value = data.tajuk;
      document.getElementById('kandunganInput').value = data.kandungan;

      document.getElementById('formTitle').textContent = 'Edit Pengumuman #' + data.id;
      document.getElementById('submitBtn').textContent = 'Kemaskini Pengumuman';
      document.getElementById('cancelEditBtn').classList.remove('d-none');
      document.getElementById('announcementForm').scrollIntoView({ behavior: 'smooth' });
    }

    function resetForm() {
      document.getElementById('announcementForm').reset();
      document.getElementById('formAction').value = 'create';
      document.getElementById('announcementId').value = '';
      document.getElementById('formTitle').textContent = 'Tambah Pengumuman Baharu';
      document.getElementById('submitBtn').textContent = 'Siarkan Pengumuman';
      document.getElementById('cancelEditBtn').classList.add('d-none');
    }

    document.getElementById('sidebarToggle')?.addEventListener('click', function () {
      document.getElementById('sidebar')?.classList.toggle('collapsed');
    });
  </script>

  <script type="module" src="https://cdn.jsdelivr.net/npm/bootstrap@6.0.0-alpha.2/dist/js/bootstrap.bundle.min.js" integrity="sha384-+PW0IDVGGwmpaBQvcXY+W0BcpHpITFB3dSfSoGvDdHtLbrLpSbpGcvtQRM/BJpz+" crossorigin="anonymous"></script>
</body>
</html>