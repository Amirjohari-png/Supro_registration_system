<?php
require_once __DIR__ . '/guard.php';
date_default_timezone_set('Asia/Kuala_Lumpur');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/connection.php';

const FIXTURE_COURSE_CODES = [
    'SI260', 'SI261', 'SI262', 'SI263',
    'FF238', 'FF240', 'FF235', 'FF232',
];

$alertMessage = '';
$alertType = 'info';

if (!isset($conn) || !($conn instanceof mysqli) || mysqli_connect_errno()) {
    $alertMessage = 'Sambungan database (<code>$conn</code>) tidak aktif. Semak fail <code>connection.php</code>.';
    $alertType = 'warning';
}

function getDayLabel(string $dateStr): string {
    $ts = strtotime($dateStr);
    if (!$ts) {
        return '';
    }
    $days = [
        'Sunday'    => 'Ahad',
        'Monday'    => 'Isnin',
        'Tuesday'   => 'Selasa',
        'Wednesday' => 'Rabu',
        'Thursday'  => 'Khamis',
        'Friday'    => 'Jumaat',
        'Saturday'  => 'Sabtu',
    ];
    $enDay = date('l', $ts);
    return $days[$enDay] ?? $enDay;
}

function syncScheduleHtml(mysqli $conn, string $scheduleFilePath = __DIR__ . '/schedule.html', ?string &$reason = null): bool {
    $reason = null;

    if (!file_exists($scheduleFilePath)) {
        $reason = 'schedule.html tidak ditemui';
        return false;
    }
    if (!is_writable($scheduleFilePath)) {
        $reason = 'schedule.html tidak boleh ditulis (permission)';
        return false;
    }

    $sql = "SELECT jp.id, jp.pasukan_a, jp.pasukan_b, jp.tarikh, jp.masa, jp.lokasi, jp.peringkat,
                   COALESCE(asukan.nama_acara, 'Acara Sukan') AS nama_acara,
                   kp.id AS keputusan_id
            FROM jadual_perlawanan jp
            LEFT JOIN acara_sukan asukan ON jp.acara_sukan_id = asukan.id
            LEFT JOIN keputusan_perlawanan kp ON kp.jadual_perlawanan_id = jp.id
            ORDER BY jp.tarikh ASC, jp.masa ASC, jp.id ASC";
    $res = mysqli_query($conn, $sql);
    if (!$res) {
        $reason = 'query jadual_perlawanan gagal';
        return false;
    }

    $rowsHtml = '';
    $daysSeen = [];
    $nowTs = time();
    $ongoingWindowStart = strtotime('-2 hours', $nowTs);

    while ($row = mysqli_fetch_assoc($res)) {
        $hari = getDayLabel($row['tarikh']);
        $tarikhFmt = date('d/m/Y', strtotime($row['tarikh']));
        $masaFmt = date('h:i A', strtotime($row['masa']));
        $sport = htmlspecialchars($row['nama_acara'], ENT_QUOTES, 'UTF-8');
        $pasukanA = htmlspecialchars($row['pasukan_a'], ENT_QUOTES, 'UTF-8');
        $pasukanB = htmlspecialchars($row['pasukan_b'], ENT_QUOTES, 'UTF-8');
        $lokasi = htmlspecialchars($row['lokasi'], ENT_QUOTES, 'UTF-8');
        $hariEsc = htmlspecialchars($hari, ENT_QUOTES, 'UTF-8');

        if ($hari !== '') {
            $daysSeen[$hari] = true;
        }

        $matchTs = strtotime($row['tarikh'] . ' ' . $row['masa']);
        if (!empty($row['keputusan_id']) || ($matchTs !== false && $matchTs < $ongoingWindowStart)) {
            $statusClass = 'status-completed';
            $statusText = 'Selesai';
        } elseif ($matchTs !== false && $matchTs <= $nowTs && $matchTs >= $ongoingWindowStart) {
            $statusClass = 'status-ongoing';
            $statusText = 'Sedang Berlangsung';
        } else {
            $statusClass = 'status-upcoming';
            $statusText = 'Akan Datang';
        }

        $rowsHtml .= <<<HTML
          <tr data-sport="{$sport}" data-day="{$hariEsc}">
            <td>
              <div class="fw-bold">{$hariEsc} ({$tarikhFmt})</div>
              <small class="text-muted">{$masaFmt}</small>
            </td>
            <td><span class="sport-tag">{$sport}</span></td>
            <td><strong>{$pasukanA}</strong> <span class="vs-text">VS</span> <strong>{$pasukanB}</strong></td>
            <td>{$lokasi}</td>
            <td class="text-center"><span class="badge {$statusClass}">{$statusText}</span></td>
          </tr>

HTML;
    }

    $htmlContent = file_get_contents($scheduleFilePath);
    if ($htmlContent === false) {
        $reason = 'gagal membaca schedule.html';
        return false;
    }

    $pattern = '/(<table[^>]*id=["\']scheduleTable["\'][^>]*>.*?<tbody>)(.*?)(<\/tbody>)/is';
    if (!preg_match($pattern, $htmlContent)) {
        $reason = '#scheduleTable tbody tidak ditemui dalam schedule.html';
        return false;
    }

    $updatedHtml = preg_replace($pattern, '$1' . "\n" . $rowsHtml . '        $3', $htmlContent, 1);

    if (!empty($daysSeen)) {
        $dayOptionsHtml = "\n          <option value=\"all\">Semua Hari</option>\n";
        foreach (array_keys($daysSeen) as $dayOption) {
            $dEsc = htmlspecialchars($dayOption, ENT_QUOTES, 'UTF-8');
            $dayOptionsHtml .= "          <option value=\"{$dEsc}\">{$dEsc}</option>\n";
        }
        $dayPattern = '/(<select[^>]*id=["\']filterDay["\'][^>]*>)(.*?)(<\/select>)/is';
        $updatedHtml = preg_replace($dayPattern, '$1' . $dayOptionsHtml . '        $3', $updatedHtml, 1);
    }

    if ($updatedHtml === null || file_put_contents($scheduleFilePath, $updatedHtml) === false) {
        $reason = 'gagal menulis ke schedule.html';
        return false;
    }

    return true;
}

/**
 * Selaraskan perlawanan yang belum selesai dan belum ada keputusan ke `upcoming.html`.
 */
function syncUpcomingHtml(mysqli $conn, string $upcomingFilePath = __DIR__ . '/upcoming.html', ?string &$reason = null): bool {
    $reason = null;

    if (!file_exists($upcomingFilePath)) {
        $reason = 'upcoming.html tidak ditemui';
        return false;
    }
    if (!is_writable($upcomingFilePath)) {
        $reason = 'upcoming.html tidak boleh ditulis (permission)';
        return false;
    }

    $sql = "SELECT jp.id, jp.pasukan_a, jp.pasukan_b, jp.tarikh, jp.masa, jp.lokasi, jp.peringkat,
                   COALESCE(asukan.nama_acara, 'Acara Sukan') AS nama_acara
            FROM jadual_perlawanan jp
            LEFT JOIN acara_sukan asukan ON jp.acara_sukan_id = asukan.id
            LEFT JOIN keputusan_perlawanan kp ON kp.jadual_perlawanan_id = jp.id
            WHERE kp.id IS NULL
            ORDER BY jp.tarikh ASC, jp.masa ASC, jp.id ASC";
    $res = mysqli_query($conn, $sql);
    if (!$res) {
        $reason = 'query upcoming gagal';
        return false;
    }

    $grouped = [];
    $ongoingWindowStart = strtotime('-2 hours', time());

    while ($row = mysqli_fetch_assoc($res)) {
        $matchTs = strtotime($row['tarikh'] . ' ' . $row['masa']);
        if ($matchTs !== false && $matchTs < $ongoingWindowStart) {
            continue;
        }

        $hariUpper = strtoupper(getDayLabel($row['tarikh']));
        $masaFmt = strtoupper(date('g:i A', strtotime($row['masa'])));
        $peringkatUpper = strtoupper(trim($row['peringkat'] ?: 'Peringkat Kumpulan'));
        $groupKey = $hariUpper . ', ' . $masaFmt . ' — ' . $peringkatUpper;
        $grouped[$groupKey][] = $row;
    }

    $listBodyHtml = '';
    if (empty($grouped)) {
        $listBodyHtml = "      <div class=\"p-4 text-center text-muted\">Tiada perlawanan akan datang buat masa ini.</div>\n";
    } else {
        $groupIndex = 0;
        foreach ($grouped as $groupTitle => $matches) {
            $groupEsc = htmlspecialchars($groupTitle, ENT_QUOTES, 'UTF-8');
            $topBorder = $groupIndex > 0 ? ' border-top' : '';
            $listBodyHtml .= "      <div class=\"match-date-header px-4 py-2 bg-light border-bottom{$topBorder} fw-bold text-secondary small\">\n";
            $listBodyHtml .= "        {$groupEsc}\n";
            $listBodyHtml .= "      </div>\n";

            foreach ($matches as $idx => $m) {
                $acaraEsc = htmlspecialchars($m['nama_acara'], ENT_QUOTES, 'UTF-8');
                $pasukanAEsc = htmlspecialchars($m['pasukan_a'], ENT_QUOTES, 'UTF-8');
                $pasukanBEsc = htmlspecialchars($m['pasukan_b'], ENT_QUOTES, 'UTF-8');
                $lokasiEsc = htmlspecialchars($m['lokasi'], ENT_QUOTES, 'UTF-8');
                $isLast = ($idx === count($matches) - 1);
                $rowBorder = $isLast ? '' : ' border-bottom';

                $listBodyHtml .= "      <div class=\"match-row p-3{$rowBorder} d-flex align-items-center justify-content-between\">\n";
                $listBodyHtml .= "        <div class=\"match-status text-muted small fw-semibold upcoming-sport-col\">\n";
                $listBodyHtml .= "          <span class=\"badge bg-secondary\">{$acaraEsc}</span>\n";
                $listBodyHtml .= "        </div>\n";
                $listBodyHtml .= "        <div class=\"match-teams flex-grow-1 d-flex align-items-center justify-content-center\">\n";
                $listBodyHtml .= "          <span class=\"team-home text-end fw-bold fs-5 text-dark upcoming-team-name\">{$pasukanAEsc}</span>\n";
                $listBodyHtml .= "          <div class=\"match-vs-box mx-3 px-3 py-1 bg-light border rounded-pill text-center fw-bold text-success upcoming-vs-box\">\n";
                $listBodyHtml .= "            VS\n";
                $listBodyHtml .= "          </div>\n";
                $listBodyHtml .= "          <span class=\"team-away text-start fw-bold fs-5 text-dark upcoming-team-name\">{$pasukanBEsc}</span>\n";
                $listBodyHtml .= "        </div>\n";
                $listBodyHtml .= "        <div class=\"match-location text-end text-muted small d-none d-md-block upcoming-location-col\">\n";
                $listBodyHtml .= "          📍 {$lokasiEsc}\n";
                $listBodyHtml .= "        </div>\n";
                $listBodyHtml .= "      </div>\n";
            }
            $groupIndex++;
        }
    }

    $upcomingBlock = "<!-- SUPRO_UPCOMING_START -->\n"
                   . "<div class=\"match-list bg-white rounded-3 shadow-sm border overflow-hidden\" id=\"upcomingList\">\n"
                   . $listBodyHtml
                   . "    </div>\n"
                   . "    <!-- SUPRO_UPCOMING_END -->";

    $htmlContent = file_get_contents($upcomingFilePath);
    if ($htmlContent === false) {
        $reason = 'gagal membaca upcoming.html';
        return false;
    }

    $markerPattern = '/<!-- SUPRO_UPCOMING_START -->.*?<!-- SUPRO_UPCOMING_END -->/is';
    if (!preg_match($markerPattern, $htmlContent)) {
        $reason = 'penanda SUPRO_UPCOMING_START/END tidak ditemui dalam upcoming.html';
        return false;
    }

    $updatedHtml = preg_replace($markerPattern, $upcomingBlock, $htmlContent, 1);
    if ($updatedHtml === null || file_put_contents($upcomingFilePath, $updatedHtml) === false) {
        $reason = 'gagal menulis ke upcoming.html';
        return false;
    }

    return true;
}

// Handle Create, Update, or Delete Schedule
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($conn) && ($conn instanceof mysqli)) {
    $mode      = $_POST['form_mode'] ?? 'create';
    $fixtureId = (int) ($_POST['fixture_id'] ?? 0);

    if ($mode === 'delete' && $fixtureId > 0) {
        $stmt = mysqli_prepare($conn, "DELETE FROM jadual_perlawanan WHERE id = ?");
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 'i', $fixtureId);
            if (mysqli_stmt_execute($stmt)) {
                $schedReason = null;
                $upReason = null;
                $syncedSchedule = syncScheduleHtml($conn, __DIR__ . '/schedule.html', $schedReason);
                $syncedUpcoming = syncUpcomingHtml($conn, __DIR__ . '/upcoming.html', $upReason);

                if ($syncedSchedule && $syncedUpcoming) {
                    $alertMessage = 'Jadual perlawanan berjaya dipadam dan <strong>schedule.html</strong> serta <strong>upcoming.html</strong> telah dikemas kini.';
                    $alertType = 'success';
                } else {
                    $details = [];
                    if (!$syncedSchedule && $schedReason) $details[] = $schedReason;
                    if (!$syncedUpcoming && $upReason) $details[] = $upReason;
                    $alertMessage = 'Jadual dipadam dari database, tetapi sync separa: ' . htmlspecialchars(implode('; ', $details), ENT_QUOTES, 'UTF-8');
                    $alertType = 'warning';
                }
            } else {
                $alertMessage = 'Ralat semasa memadam jadual perlawanan.';
                $alertType = 'danger';
            }
            mysqli_stmt_close($stmt);
        } else {
            $alertMessage = 'Ralat menyediakan query padam jadual.';
            $alertType = 'danger';
        }
    } else {
        $acaraSukanId = (int) ($_POST['acara_sukan_id'] ?? 0);
        $pasukanA     = trim($_POST['pasukan_a'] ?? '');
        $pasukanB     = trim($_POST['pasukan_b'] ?? '');
        $tarikh       = trim($_POST['tarikh'] ?? '');
        $masa         = trim($_POST['masa'] ?? '');
        $lokasi       = trim($_POST['lokasi'] ?? '');
        $peringkat    = trim($_POST['peringkat'] ?? 'Peringkat Kumpulan');

        if (preg_match('/^\d{2}:\d{2}$/', $masa)) {
            $masa .= ':00';
        }

        if ($acaraSukanId <= 0 || $pasukanA === '' || $pasukanB === '' || $tarikh === '' || $masa === '' || $lokasi === '') {
            $alertMessage = 'Sila lengkapkan semua maklumat jadual perlawanan.';
            $alertType = 'danger';
        } elseif (strcasecmp($pasukanA, $pasukanB) === 0) {
            $alertMessage = 'Pasukan A dan Pasukan B mestilah berbeza.';
            $alertType = 'danger';
        } else {
            if ($mode === 'update' && $fixtureId > 0) {
                $stmt = mysqli_prepare(
                    $conn,
                    "UPDATE jadual_perlawanan
                     SET acara_sukan_id = ?, pasukan_a = ?, pasukan_b = ?, tarikh = ?, masa = ?, lokasi = ?, peringkat = ?
                     WHERE id = ?"
                );
                mysqli_stmt_bind_param(
                    $stmt,
                    'issssssi',
                    $acaraSukanId,
                    $pasukanA,
                    $pasukanB,
                    $tarikh,
                    $masa,
                    $lokasi,
                    $peringkat,
                    $fixtureId
                );

                if (mysqli_stmt_execute($stmt)) {
                    $schedReason = null;
                    $upReason = null;
                    $syncedSchedule = syncScheduleHtml($conn, __DIR__ . '/schedule.html', $schedReason);
                    $syncedUpcoming = syncUpcomingHtml($conn, __DIR__ . '/upcoming.html', $upReason);

                    if ($syncedSchedule && $syncedUpcoming) {
                        $alertMessage = 'Jadual perlawanan berjaya dikemas kini dalam <strong>jadual_perlawanan</strong>, <strong>schedule.html</strong>, dan <strong>upcoming.html</strong>.';
                        $alertType = 'success';
                    } else {
                        $details = [];
                        if (!$syncedSchedule && $schedReason) $details[] = $schedReason;
                        if (!$syncedUpcoming && $upReason) $details[] = $upReason;
                        $alertMessage = 'Jadual dikemas kini dalam database, tetapi sync separa: ' . htmlspecialchars(implode('; ', $details), ENT_QUOTES, 'UTF-8');
                        $alertType = 'warning';
                    }
                } else {
                    $alertMessage = 'Ralat semasa mengemas kini jadual.';
                    $alertType = 'danger';
                }
                mysqli_stmt_close($stmt);
            } else {
                $stmt = mysqli_prepare(
                    $conn,
                    "INSERT INTO jadual_perlawanan (acara_sukan_id, pasukan_a, pasukan_b, tarikh, masa, lokasi, peringkat)
                     VALUES (?, ?, ?, ?, ?, ?, ?)"
                );
                mysqli_stmt_bind_param(
                    $stmt,
                    'issssss',
                    $acaraSukanId,
                    $pasukanA,
                    $pasukanB,
                    $tarikh,
                    $masa,
                    $lokasi,
                    $peringkat
                );

                if (mysqli_stmt_execute($stmt)) {
                    $schedReason = null;
                    $upReason = null;
                    $syncedSchedule = syncScheduleHtml($conn, __DIR__ . '/schedule.html', $schedReason);
                    $syncedUpcoming = syncUpcomingHtml($conn, __DIR__ . '/upcoming.html', $upReason);

                    if ($syncedSchedule && $syncedUpcoming) {
                        $alertMessage = 'Jadual perlawanan baharu berjaya ditambah ke <strong>jadual_perlawanan</strong>, <strong>schedule.html</strong>, dan <strong>upcoming.html</strong>.';
                        $alertType = 'success';
                    } else {
                        $details = [];
                        if (!$syncedSchedule && $schedReason) $details[] = $schedReason;
                        if (!$syncedUpcoming && $upReason) $details[] = $upReason;
                        $alertMessage = 'Jadual ditambah ke database, tetapi sync separa: ' . htmlspecialchars(implode('; ', $details), ENT_QUOTES, 'UTF-8');
                        $alertType = 'warning';
                    }
                } else {
                    $alertMessage = 'Ralat semasa menambah jadual baharu.';
                    $alertType = 'danger';
                }
                mysqli_stmt_close($stmt);
            }
        }
    }
}

// Fetch sports events for dropdown
$sports = [];
if (isset($conn) && ($conn instanceof mysqli)) {
    $sportRes = mysqli_query($conn, "SELECT id, nama_acara, kategori FROM acara_sukan ORDER BY nama_acara ASC, kategori ASC");
    if ($sportRes) {
        while ($row = mysqli_fetch_assoc($sportRes)) {
            $sports[] = $row;
        }
    }
}

// Fetch all fixtures from jadual_perlawanan
$fixtures = [];
if (isset($conn) && ($conn instanceof mysqli)) {
    $sql = "SELECT jp.id, jp.acara_sukan_id, jp.pasukan_a, jp.pasukan_b, jp.tarikh, jp.masa, jp.lokasi, jp.peringkat,
                   COALESCE(asukan.nama_acara, 'Acara Sukan') AS nama_acara
            FROM jadual_perlawanan jp
            LEFT JOIN acara_sukan asukan ON jp.acara_sukan_id = asukan.id
            ORDER BY jp.tarikh ASC, jp.masa ASC, jp.id ASC";
    $res = mysqli_query($conn, $sql);
    if ($res) {
        while ($row = mysqli_fetch_assoc($res)) {
            $row['hari_label'] = getDayLabel($row['tarikh']);
            $fixtures[] = $row;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ms">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Manage Fixture - SUPRO UiTM</title>

  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link rel="stylesheet" href="style.css">
  <link rel="stylesheet" href="fixture.css">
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
          <a class="nav-link active" href="fixture.php">Fixture &amp; Schedule Generator</a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="matchresult.php">Match Result</a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="announcement.php">Announcement</a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="participant.html">Participant List</a>
        </li>
      </ul>
    </aside>

    <main class="container my-5 flex-grow-1">
      <section class="supro-intro p-4 p-md-5 rounded-4 shadow-sm border">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
          <div>
            <span class="badge rounded-pill mb-2 supro-badge">Admin Fixture Management</span>
            <h1 class="h3 fw-bold mb-1">Create &amp; Edit Match Schedule</h1>
            <p class="text-muted mb-0">Kemaskini tarikh, hari, masa, gelanggang dan tambah perlawanan baharu ke jadual rasmi.</p>
          </div>
          <div class="d-flex flex-wrap gap-2">
            <a href="schedule.html" class="btn btn-supro-purple btn-sm px-3 py-2">Lihat Schedule &rarr;</a>
            <a href="upcoming.html" class="btn btn-outline-secondary btn-sm px-3 py-2">Lihat Upcoming &rarr;</a>
          </div>
        </div>

        <?php if ($alertMessage !== ''): ?>
          <div class="alert alert-<?= htmlspecialchars($alertType, ENT_QUOTES, 'UTF-8') ?>" role="alert">
            <?= $alertMessage ?>
          </div>
        <?php endif; ?>

        <!-- CREATE / EDIT FORM -->
        <form method="POST" action="" id="fixtureForm" class="fixture-form-card shadow-sm mb-5">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <h2 class="h5 fw-bold mb-0" id="formTitle">Tambah Jadual Perlawanan Baharu</h2>
            <button type="button" class="btn btn-sm btn-outline-secondary d-none" id="cancelEditBtn" onclick="resetForm()">Batal Edit</button>
          </div>

          <input type="hidden" name="form_mode" id="formMode" value="create">
          <input type="hidden" name="fixture_id" id="fixtureId" value="">

          <div class="fixture-form-grid">
            <div class="fixture-field fixture-field-sport">
              <label for="acaraSukanId" class="form-label fw-semibold">Acara Sukan</label>
              <select name="acara_sukan_id" id="acaraSukanId" class="form-select" required>
                <option value="">-- Pilih Acara Sukan --</option>
                <?php foreach ($sports as $sp): ?>
                  <option value="<?= (int) $sp['id'] ?>">
                    <?= htmlspecialchars($sp['nama_acara'] . (!empty($sp['kategori']) ? ' (' . $sp['kategori'] . ')' : ''), ENT_QUOTES, 'UTF-8') ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="fixture-field fixture-field-team">
              <label for="pasukanASelect" class="form-label fw-semibold">Pasukan A</label>
              <select id="pasukanASelect" class="form-select" onchange="syncTeamInput('A')" required>
                <?php foreach (FIXTURE_COURSE_CODES as $code): ?>
                  <option value="<?= htmlspecialchars($code, ENT_QUOTES, 'UTF-8') ?>">
                    <?= htmlspecialchars($code, ENT_QUOTES, 'UTF-8') ?>
                  </option>
                <?php endforeach; ?>
                <option value="__OTHER__">Lain-lain (Manual)...</option>
              </select>
              <input type="text" name="pasukan_a" id="pasukanA" class="form-control mt-1 d-none" maxlength="40" value="SI260" placeholder="Taip pasukan A">
            </div>

            <div class="fixture-field fixture-field-team">
              <label for="pasukanBSelect" class="form-label fw-semibold">Pasukan B</label>
              <select id="pasukanBSelect" class="form-select" onchange="syncTeamInput('B')" required>
                <?php foreach (FIXTURE_COURSE_CODES as $code): ?>
                  <option value="<?= htmlspecialchars($code, ENT_QUOTES, 'UTF-8') ?>">
                    <?= htmlspecialchars($code, ENT_QUOTES, 'UTF-8') ?>
                  </option>
                <?php endforeach; ?>
                <option value="__OTHER__">Lain-lain (Manual)...</option>
              </select>
              <input type="text" name="pasukan_b" id="pasukanB" class="form-control mt-1 d-none" maxlength="40" value="SI261" placeholder="Taip pasukan B">
            </div>

            <div class="fixture-field fixture-field-stage">
              <label for="peringkatInput" class="form-label fw-semibold">Peringkat</label>
              <input type="text" name="peringkat" id="peringkatInput" class="form-control" maxlength="40" value="Kumpulan" required>
            </div>

            <div class="fixture-field fixture-field-day">
              <label for="hariPreview" class="form-label fw-semibold">Hari</label>
              <input type="text" id="hariPreview" class="form-control bg-light" readonly placeholder="Auto">
            </div>

            <div class="fixture-field fixture-field-date">
              <label for="tarikhInput" class="form-label fw-semibold">Tarikh</label>
              <input type="date" name="tarikh" id="tarikhInput" class="form-control" required onchange="updateDayPreview()">
            </div>

            <div class="fixture-field fixture-field-time">
              <label for="masaInput" class="form-label fw-semibold">Masa</label>
              <input type="time" name="masa" id="masaInput" class="form-control" required>
            </div>

            <div class="fixture-field fixture-field-venue">
              <label for="lokasiInput" class="form-label fw-semibold">Lokasi / Gelanggang</label>
              <input type="text" name="lokasi" id="lokasiInput" class="form-control" maxlength="80" placeholder="Pusat Sukan" required>
            </div>
          </div>

          <div class="mt-4 d-flex gap-2">
            <button type="submit" class="btn btn-success fw-semibold px-4" id="submitBtn">Simpan Jadual Baharu</button>
          </div>
        </form>

        <!-- EXISTING FIXTURES LIST -->
        <div class="table-responsive rounded-3 shadow-sm bg-white">
          <table class="table table-hover align-middle mb-0 supro-table">
            <thead>
              <tr>
                <th scope="col">Hari &amp; Tarikh</th>
                <th scope="col">Masa</th>
                <th scope="col">Acara Sukan</th>
                <th scope="col">Perlawanan</th>
                <th scope="col">Lokasi / Gelanggang</th>
                <th scope="col">Peringkat</th>
                <th scope="col" class="text-center">Tindakan</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($fixtures)): ?>
                <tr>
                  <td colspan="7" class="text-center text-muted py-4">Tiada jadual perlawanan direkodkan lagi.</td>
                </tr>
              <?php else: ?>
                <?php foreach ($fixtures as $fix): ?>
                  <tr>
                    <td>
                      <div class="fw-bold"><?= htmlspecialchars($fix['hari_label'], ENT_QUOTES, 'UTF-8') ?></div>
                      <small class="text-muted"><?= htmlspecialchars(date('d/m/Y', strtotime($fix['tarikh'])), ENT_QUOTES, 'UTF-8') ?></small>
                    </td>
                    <td><?= htmlspecialchars(date('h:i A', strtotime($fix['masa'])), ENT_QUOTES, 'UTF-8') ?></td>
                    <td><span class="sport-tag"><?= htmlspecialchars($fix['nama_acara'], ENT_QUOTES, 'UTF-8') ?></span></td>
                    <td>
                      <strong><?= htmlspecialchars($fix['pasukan_a'], ENT_QUOTES, 'UTF-8') ?></strong>
                      <span class="vs-text">VS</span>
                      <strong><?= htmlspecialchars($fix['pasukan_b'], ENT_QUOTES, 'UTF-8') ?></strong>
                    </td>
                    <td><?= htmlspecialchars($fix['lokasi'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><small class="text-muted fw-semibold"><?= htmlspecialchars($fix['peringkat'], ENT_QUOTES, 'UTF-8') ?></small></td>
                    <td class="text-center text-nowrap">
                      <button
                        type="button"
                        class="btn btn-sm btn-edit-fixture px-3 me-1"
                        onclick='editFixture(<?= json_encode($fix, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>)'
                      >
                        Edit
                      </button>
                      <form method="POST" action="" class="d-inline" onsubmit="return confirm('Delete this match schedule?');">
                        <input type="hidden" name="form_mode" value="delete">
                        <input type="hidden" name="fixture_id" value="<?= (int) $fix['id'] ?>">
                        <button type="submit" class="btn-outline theme-danger btn-sm px-2">Delete</button>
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
  const malayDays = ['Ahad', 'Isnin', 'Selasa', 'Rabu', 'Khamis', 'Jumaat', 'Sabtu'];
  const COURSE_CODES = <?= json_encode(FIXTURE_COURSE_CODES, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

  function setTeamValue(side, value) {
    const select = document.getElementById('pasukan' + side + 'Select');
    const input = document.getElementById('pasukan' + side);
    const clean = (value || '').trim();

    if (COURSE_CODES.includes(clean)) {
      select.value = clean;
      input.value = clean;
      input.classList.add('d-none');
    } else if (clean !== '') {
      select.value = '__OTHER__';
      input.value = clean;
      input.classList.remove('d-none');
    } else {
      const fallback = side === 'A' ? 'SI260' : 'SI261';
      select.value = fallback;
      input.value = fallback;
      input.classList.add('d-none');
    }
  }

  function syncTeamInput(side) {
    const select = document.getElementById('pasukan' + side + 'Select');
    const input = document.getElementById('pasukan' + side);
    if (select.value === '__OTHER__') {
      input.classList.remove('d-none');
      input.focus();
    } else {
      input.classList.add('d-none');
      input.value = select.value;
    }
  }

  function updateDayPreview() {
    const val = document.getElementById('tarikhInput').value;
    const preview = document.getElementById('hariPreview');
    if (!val) {
      preview.value = '';
      return;
    }
    const parts = val.split('-');
    const dateObj = new Date(Number(parts[0]), Number(parts[1]) - 1, Number(parts[2]));
    preview.value = isNaN(dateObj.getTime()) ? '' : malayDays[dateObj.getDay()];
  }

  function editFixture(data) {
    document.getElementById('formMode').value = 'update';
    document.getElementById('fixtureId').value = data.id;
    document.getElementById('acaraSukanId').value = data.acara_sukan_id;
    setTeamValue('A', data.pasukan_a);
    setTeamValue('B', data.pasukan_b);
    document.getElementById('tarikhInput').value = data.tarikh;
    document.getElementById('masaInput').value = (data.masa || '').slice(0, 5);
    document.getElementById('peringkatInput').value = data.peringkat || 'Peringkat Kumpulan';
    document.getElementById('lokasiInput').value = data.lokasi;

    updateDayPreview();

    document.getElementById('formTitle').textContent = 'Edit Jadual Perlawanan #' + data.id;
    document.getElementById('submitBtn').textContent = 'Kemaskini Jadual';
    document.getElementById('cancelEditBtn').classList.remove('d-none');
    document.getElementById('fixtureForm').scrollIntoView({ behavior: 'smooth' });
  }

  function resetForm() {
    document.getElementById('fixtureForm').reset();
    document.getElementById('formMode').value = 'create';
    document.getElementById('fixtureId').value = '';
    document.getElementById('hariPreview').value = '';
    setTeamValue('A', 'SI260');
    setTeamValue('B', 'SI261');
    document.getElementById('formTitle').textContent = 'Tambah Jadual Perlawanan Baharu';
    document.getElementById('submitBtn').textContent = 'Simpan Jadual Baharu';
    document.getElementById('cancelEditBtn').classList.add('d-none');
  }

  document.getElementById('fixtureForm').addEventListener('submit', function () {
    ['A', 'B'].forEach(side => {
      const select = document.getElementById('pasukan' + side + 'Select');
      const input = document.getElementById('pasukan' + side);
      if (select.value !== '__OTHER__') {
        input.value = select.value;
      }
    });
  });

  document.getElementById('sidebarToggle')?.addEventListener('click', function () {
    document.getElementById('sidebar')?.classList.toggle('collapsed');
  });

  setTeamValue('A', 'SI260');
  setTeamValue('B', 'SI261');
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
  <footer class="footer-supro py-3">
    <div class="container text-center">
      <span class="small">© 2026 SUPRO — Sukan Antara Program (UiTM). All rights reserved.</span>
    </div>
  </footer>
</body>
</html>