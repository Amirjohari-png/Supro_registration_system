<?php
require_once __DIR__ . '/guard.php';
if (session_status() === PHP_SESSION_NONE) session_start();

require_once __DIR__ . '/connection.php';

const FACULTY_COURSES = [
    'Fakulti Sains Maklumat' => ['SI260', 'SI261', 'SI262', 'SI263'],
    'Fakulti Filem, Theatre dan Animasi' => ['FF238', 'FF240', 'FF235', 'FF232'],
];

const FACULTIES = [
    'Fakulti Sains Maklumat',
    'Fakulti Filem, Theatre dan Animasi',
];

const COMPETITION_STAGES = [
    'Peringkat Awal',
    'Peringkat Akhir',
    'Penentu 3rd and 4th',
];

$message = '';
$messageType = 'info';
$savedResultId = 0;

function extractFacultyFromNotes(?string $notes): string {
    if (!empty($notes) && preg_match('/\[Fakulti:\s*([^\]]+)\]/i', $notes, $m)) {
        $found = trim($m[1]);
        foreach (FACULTIES as $fac) {
            if (strcasecmp($found, $fac) === 0) {
                return $fac;
            }
        }
        return $found;
    }
    return FACULTIES[0];
}

function stripFacultyTag(?string $notes): string {
    if ($notes === null) {
        return '';
    }
    return trim(preg_replace('/\s*\[Fakulti:\s*[^\]]+\]\s*/i', ' ', $notes));
}

function buildNotesWithFaculty(string $faculty, string $plainNotes): string {
    $clean = stripFacultyTag($plainNotes);
    $tag = '[Fakulti: ' . $faculty . ']';
    return $clean !== '' ? ($tag . ' ' . $clean) : $tag;
}

function normalizeStageName(?string $stage): string {
    $s = strtolower(trim((string)$stage));
    if (in_array($s, ['peringkat akhir', 'akhir', 'final', 'round 2', 'round 2 (winners)', 'pusingan 2'], true)) {
        return 'Peringkat Akhir';
    }
    if (in_array($s, ['penentu 3rd and 4th', 'penentuan tempat ke-3/ke-4', '3rd place', 'round 2 (consolation)'], true)) {
        return 'Penentu 3rd and 4th';
    }
    return 'Peringkat Awal';
}

function extractStageFromNotes(?string $notes): string {
    if (!empty($notes) && preg_match('/\[Stage:\s*([^\]]+)\]/i', $notes, $m)) {
        return normalizeStageName($m[1]);
    }
    return 'Peringkat Awal';
}

function extractCoursesFromNotes(?string $notes): array {
    if (!empty($notes) && preg_match('/\[Courses:\s*([^\]]+)\]/i', $notes, $m)) {
        $parts = array_map('trim', explode(' vs ', $m[1]));
        if (count($parts) === 2 && $parts[0] !== '' && $parts[1] !== '') {
            return [$parts[0], $parts[1]];
        }
    }
    return ['', ''];
}

function extractSportFromNotes(?string $notes): string {
    if (!empty($notes) && preg_match('/\[Sport:\s*([^\]]+)\]/i', $notes, $m)) {
        return trim($m[1]);
    }
    return '';
}

function cleanDisplayNotes(?string $notes): string {
    $text = stripFacultyTag($notes);
    $text = preg_replace('/\[Stage:\s*[^\]]+\]\s*/i', '', $text);
    $text = preg_replace('/\[Courses:\s*[^\]]+\]\s*/i', '', $text);
    $text = preg_replace('/\[Sport:\s*[^\]]+\]\s*/i', '', $text);
    return trim((string)$text);
}

// Fetch categories from acara_sukan
$categories = [];
$catRes = mysqli_query($conn, "SELECT id, nama_acara, kategori FROM acara_sukan ORDER BY nama_acara ASC, kategori ASC");
if ($catRes) {
    while ($cRow = mysqli_fetch_assoc($catRes)) {
        $cRow['id'] = (int)$cRow['id'];
        $cRow['label'] = $cRow['nama_acara'] . ' (' . $cRow['kategori'] . ')';
        $categories[] = $cRow;
    }
}

$categoryLookup = [];
foreach ($categories as $catItem) {
    $categoryLookup[$catItem['id']] = $catItem['label'];
}

// Handle Score Submission (INSERT or UPDATE in keputusan_perlawanan without jadual_perlawanan_id)
// Delete one saved result
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    $deleteId = (int) $_POST['delete_id'];
    $stmt = mysqli_prepare($conn, "DELETE FROM keputusan_perlawanan WHERE id = ?");
    mysqli_stmt_bind_param($stmt, 'i', $deleteId);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    header('Location: matchresult.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acaraSukanId = isset($_POST['acara_sukan_id']) ? (int)$_POST['acara_sukan_id'] : 0;
    $isEditMode   = isset($_POST['is_edit_mode']) && $_POST['is_edit_mode'] === '1';
    $editRowId    = isset($_POST['result_id']) ? (int)$_POST['result_id'] : 0;

    $faculty      = trim($_POST['fakulti'] ?? FACULTIES[0]);
    if (!in_array($faculty, FACULTIES, true)) {
        $faculty = FACULTIES[0];
    }
    $allowedCourses = FACULTY_COURSES[$faculty];
    $stage          = normalizeStageName($_POST['peringkat'] ?? 'Peringkat Awal');
    $courseA        = trim($_POST['course_a'] ?? '');
    $courseB        = trim($_POST['course_b'] ?? '');
    $scoreA         = isset($_POST['skor_a']) ? (int)$_POST['skor_a'] : 0;
    $scoreB         = isset($_POST['skor_b']) ? (int)$_POST['skor_b'] : 0;
    $winner         = trim($_POST['pemenang'] ?? '');
    $rawNotes       = trim($_POST['catatan'] ?? '');

    if ($scoreA < 0 || $scoreB < 0) {
        $message = 'Scores must be zero or positive numbers.';
        $messageType = 'danger';
    } elseif (!in_array($courseA, $allowedCourses, true) || !in_array($courseB, $allowedCourses, true)) {
        $message = 'Please select valid courses belonging to <strong>' . htmlspecialchars($faculty, ENT_QUOTES, 'UTF-8') . '</strong>.';
        $messageType = 'danger';
    } elseif (strcasecmp($courseA, $courseB) === 0) {
        $message = 'Course A and Course B must be different courses.';
        $messageType = 'danger';
    } else {
        if ($winner === '') {
            if ($scoreA > $scoreB) {
                $winner = $courseA;
            } elseif ($scoreB > $scoreA) {
                $winner = $courseB;
            } else {
                $winner = 'Draw';
            }
        }

        $plainNoteText = cleanDisplayNotes($rawNotes);
        $sportLabel = $categoryLookup[$acaraSukanId] ?? '';
        $metaPrefix = '[Stage: ' . $stage . '] [Courses: ' . $courseA . ' vs ' . $courseB . ']';
        if ($sportLabel !== '') {
            $metaPrefix .= ' [Sport: ' . $sportLabel . ']';
        }
        $combinedNotes = $plainNoteText !== '' ? ($metaPrefix . ' ' . $plainNoteText) : $metaPrefix;
        $finalNotes = buildNotesWithFaculty($faculty, $combinedNotes);

        try {
            if ($isEditMode && $editRowId > 0) {
                $updStmt = mysqli_prepare(
                    $conn,
                    "UPDATE keputusan_perlawanan SET skor_a = ?, skor_b = ?, pemenang = ?, catatan = ? WHERE id = ?"
                );
                if (!$updStmt) {
                    throw new RuntimeException('Failed to prepare update statement: ' . mysqli_error($conn));
                }
                mysqli_stmt_bind_param($updStmt, 'iissi', $scoreA, $scoreB, $winner, $finalNotes, $editRowId);
                $ok = mysqli_stmt_execute($updStmt);
                if (!$ok) {
                    $err = mysqli_stmt_error($updStmt);
                    mysqli_stmt_close($updStmt);
                    throw new RuntimeException($err);
                }
                mysqli_stmt_close($updStmt);
                $savedResultId = $editRowId;
            } else {
                $insStmt = mysqli_prepare(
                    $conn,
                    "INSERT INTO keputusan_perlawanan (skor_a, skor_b, pemenang, catatan) VALUES (?, ?, ?, ?)"
                );
                if (!$insStmt) {
                    throw new RuntimeException('Failed to prepare insert statement: ' . mysqli_error($conn));
                }
                mysqli_stmt_bind_param($insStmt, 'iiss', $scoreA, $scoreB, $winner, $finalNotes);
                $ok = mysqli_stmt_execute($insStmt);
                if (!$ok) {
                    $err = mysqli_stmt_error($insStmt);
                    mysqli_stmt_close($insStmt);
                    throw new RuntimeException($err);
                }
                $savedResultId = (int)mysqli_insert_id($conn);
                mysqli_stmt_close($insStmt);
            }

            $safeA = htmlspecialchars($courseA, ENT_QUOTES, 'UTF-8');
            $safeB = htmlspecialchars($courseB, ENT_QUOTES, 'UTF-8');
            $safeFac = htmlspecialchars($faculty, ENT_QUOTES, 'UTF-8');
            $safeStage = htmlspecialchars($stage, ENT_QUOTES, 'UTF-8');
            $message = "Saved Result <strong>#{$savedResultId}</strong> to <code>keputusan_perlawanan</code> for <strong>{$safeFac}</strong> ({$safeStage}): <strong>{$safeA} ({$scoreA}) vs {$safeB} ({$scoreB})</strong>! " .
                       '<a href="ranking.php?fakulti=' . urlencode($faculty) . '" class="alert-link fw-bold">View Faculty Rankings</a>';
            $messageType = 'success';
        } catch (Throwable $e) {
            $message = 'Could not save to <code>keputusan_perlawanan</code>: ' .
                       htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
            $messageType = 'danger';
        }
    }
}

// Fetch saved results directly from keputusan_perlawanan
$resultsList = [];
$sql = "
    SELECT
        id,
        skor_a,
        skor_b,
        pemenang,
        catatan,
        updated_at
    FROM keputusan_perlawanan
    ORDER BY id ASC
";
$result = mysqli_query($conn, $sql);
if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $notes = $row['catatan'] ?? '';
        [$cA, $cB] = extractCoursesFromNotes($notes);
        $row['id'] = (int)$row['id'];
        $row['fakulti'] = extractFacultyFromNotes($notes);
        $row['normalized_stage'] = extractStageFromNotes($notes);
        $row['course_a'] = $cA;
        $row['course_b'] = $cB;
        $row['sport_label'] = extractSportFromNotes($notes);
        $row['clean_catatan'] = cleanDisplayNotes($notes);
        $resultsList[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>SUPRO — Faculty &amp; Course Match Score Input</title>

  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
  <link rel="stylesheet" href="style.css">
  <link rel="stylesheet" href="matchresult.css">
  <link rel="stylesheet" href="admin.css">
  <link rel="stylesheet" href="footer.css">
</head>
<body class="ranking-page matchresult-page">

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
          <a class="nav-link active" href="matchresult.php">Match Result</a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="announcement.php">Announcement</a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="participant_admin.php">Participant List</a>
        </li>
      </ul>
    </aside>
    
  <main class="container my-4 my-md-5">

    <!-- Header Card -->
    <section class="ranking-header-card p-4 rounded-4 shadow-sm mb-4">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
          <span class="badge rounded-pill supro-badge mb-2">Score Entry</span>
          <h1 class="h3 fw-bold ranking-title mb-1">Input Match Result by Faculty, Stage &amp; Course</h1>
          <p class="text-muted mb-0 small">
            <strong>Fakulti Sains Maklumat</strong> (SI260, SI261, SI262, SI263) &bull; <strong>Fakulti Filem, Theatre dan Animasi</strong> (FF238, FF240, FF235, FF232).
          </p>
        </div>
      </div>
    </section>

    <!-- PHP Feedback Alert -->
    <?php if ($message !== ''): ?>
      <div class="alert alert-<?= htmlspecialchars($messageType, ENT_QUOTES, 'UTF-8') ?> rounded-3 shadow-sm mb-4" role="alert">
        <?= $message ?>
      </div>
    <?php endif; ?>

    <!-- Score Input Form Card -->
    <section class="card border-0 shadow-sm rounded-4 mb-4">
      <div class="card-header bg-white py-3 px-4 border-bottom">
        <h2 class="h5 fw-bold mb-0 ranking-title">
          <i class="bi bi-pencil-square text-success me-2"></i>Match Score Form
        </h2>
      </div>

      <div class="card-body p-4">
        <form action="matchresult.php" method="POST" id="matchResultForm">
          <input type="hidden" id="isEditMode" name="is_edit_mode" value="0">
          <input type="hidden" id="resultIdInput" name="result_id" value="0">

          <div class="row g-3 mb-4">
            <div class="col-md-4">
              <label for="facultySelect" class="form-label fw-semibold">1. Select Faculty (Fakulti)</label>
              <select id="facultySelect" name="fakulti" class="form-select purple-input no-toggle" required>
                <?php foreach (FACULTIES as $fac): ?>
                  <option value="<?= htmlspecialchars($fac, ENT_QUOTES, 'UTF-8') ?>">
                    <?= htmlspecialchars($fac, ENT_QUOTES, 'UTF-8') ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="col-md-4">
              <label for="sportSelect" class="form-label fw-semibold">2. Sport &amp; Category</label>
              <select id="sportSelect" name="acara_sukan_id" class="form-select schedule-filter" required>
                <?php foreach ($categories as $cat): ?>
                  <option value="<?= (int)$cat['id'] ?>">
                    <?= htmlspecialchars($cat['label'], ENT_QUOTES, 'UTF-8') ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="col-md-4">
              <label for="stageSelect" class="form-label fw-semibold">3. Competition Format / Stage</label>
              <select id="stageSelect" name="peringkat" class="form-select purple-input no-toggle" required>
                <?php foreach (COMPETITION_STAGES as $st): ?>
                  <option value="<?= htmlspecialchars($st, ENT_QUOTES, 'UTF-8') ?>">
                    <?= htmlspecialchars($st, ENT_QUOTES, 'UTF-8') ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>

          <div class="match-arena-box p-3 p-md-4 rounded-3 mb-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
              <span class="badge bg-primary-subtle text-primary px-3 py-2" id="stageBadge">Stage: Peringkat Awal</span>
              <small class="text-muted" id="matchMeta">Choose Course A vs Course B and enter their scores</small>
            </div>

            <div class="row g-3 align-items-end">
              <!-- Course A Dropdown + Score A -->
              <div class="col-md-5">
                <label for="courseASelect" class="form-label fw-bold text-dark">4a. Course A (Pasukan A)</label>
                <select id="courseASelect" name="course_a" class="form-select purple-input no-toggle mb-2" required></select>
                <label for="scoreA" class="form-label small fw-semibold text-muted mb-1" id="scoreALabel">Score A</label>
                <input
                  type="number"
                  id="scoreA"
                  name="skor_a"
                  class="form-control purple-input no-toggle"
                  min="0"
                  step="1"
                  value="0"
                  required
                >
              </div>

              <div class="col-md-2 text-center pb-4">
                <span class="badge rounded-pill px-3 py-2 match-vs-box bg-white border">VS</span>
              </div>

              <!-- Course B Dropdown + Score B -->
              <div class="col-md-5">
                <label for="courseBSelect" class="form-label fw-bold text-dark">4b. Course B (Pasukan B)</label>
                <select id="courseBSelect" name="course_b" class="form-select purple-input no-toggle mb-2" required></select>
                <label for="scoreB" class="form-label small fw-semibold text-muted mb-1" id="scoreBLabel">Score B</label>
                <input
                  type="number"
                  id="scoreB"
                  name="skor_b"
                  class="form-control purple-input no-toggle"
                  min="0"
                  step="1"
                  value="0"
                  required
                >
              </div>
            </div>
          </div>

          <div class="row g-3 mb-4">
            <div class="col-md-6">
              <label for="winnerSelect" class="form-label fw-semibold">Winner (Pemenang)</label>
              <select id="winnerSelect" name="pemenang" class="form-select purple-input no-toggle">
                <option value="Draw">Draw / Seri</option>
              </select>
              <div class="form-text">Auto-updates from Course A &amp; Course B scores unless manually changed.</div>
            </div>

            <div class="col-md-6">
              <label for="notesInput" class="form-label fw-semibold">Notes (Catatan)</label>
              <input
                type="text"
                id="notesInput"
                name="catatan"
                class="form-control purple-input no-toggle"
                placeholder="Optional match notes"
              >
            </div>
          </div>

          <div class="d-flex flex-wrap gap-2">
            <button type="submit" class="btn btn-purple-primary px-4" style="width: auto;">
              <i class="bi bi-check-circle me-1"></i>Save Match Score
            </button>
            <button type="button" id="resetBtn" class="btn btn-outline-secondary">
              Clear Fields
            </button>
          </div>
        </form>
      </div>
    </section>

    <!-- Saved Results Table from keputusan_perlawanan -->
    <section class="card border-0 shadow-sm rounded-4 overflow-hidden">
      <div class="card-header bg-white py-3 px-4 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
        <h2 class="h5 fw-bold mb-0 ranking-title">
          <i class="bi bi-list-check text-success me-2"></i>Saved Results in keputusan_perlawanan
        </h2>
        <div class="d-flex flex-wrap align-items-center gap-2">
          <select id="tableFacultyFilter" class="form-select form-select-sm" style="width: auto;">
            <option value="all">All Faculties</option>
            <?php foreach (FACULTIES as $fac): ?>
              <option value="<?= htmlspecialchars($fac, ENT_QUOTES, 'UTF-8') ?>">
                <?= htmlspecialchars($fac, ENT_QUOTES, 'UTF-8') ?>
              </option>
            <?php endforeach; ?>
          </select>
          <select id="tableStageFilter" class="form-select form-select-sm" style="width: auto;">
            <option value="all">All Stages</option>
            <?php foreach (COMPETITION_STAGES as $st): ?>
              <option value="<?= htmlspecialchars($st, ENT_QUOTES, 'UTF-8') ?>">
                <?= htmlspecialchars($st, ENT_QUOTES, 'UTF-8') ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 supro-table">
          <thead>
            <tr>
              <th scope="col">ID</th>
              <th scope="col">Faculty</th>
              <th scope="col">Stage</th>
              <th scope="col">Course VS Course</th>
              <th scope="col" class="text-center">Score</th>
              <th scope="col">Winner</th>
              <th scope="col" class="text-center">Action</th>
            </tr>
          </thead>
          <tbody id="matchesTableBody"></tbody>
        </table>
      </div>
    </section>

  </main>

  <script>
    const FACULTY_COURSES = <?= json_encode(FACULTY_COURSES, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    const resultsData = <?= json_encode($resultsList, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    let manualWinnerOverride = false;

    function escapeHtml(value) {
      const div = document.createElement('div');
      div.textContent = value ?? '';
      return div.innerHTML;
    }

    function populateCourseDropdownsForFaculty(preferredA = null, preferredB = null) {
      const faculty = document.getElementById('facultySelect').value;
      const courses = FACULTY_COURSES[faculty] || FACULTY_COURSES['Fakulti Sains Maklumat'];

      const courseASel = document.getElementById('courseASelect');
      const courseBSel = document.getElementById('courseBSelect');

      const optionsHtml = courses
        .map((code) => `<option value="${escapeHtml(code)}">${escapeHtml(code)}</option>`)
        .join('');

      courseASel.innerHTML = optionsHtml;
      courseBSel.innerHTML = optionsHtml;

      const defaultA = preferredA && courses.includes(preferredA) ? preferredA : courses[0];
      let defaultB = preferredB && courses.includes(preferredB) ? preferredB : (courses[1] || courses[0]);
      if (defaultB === defaultA && courses.length > 1) {
        defaultB = courses.find((c) => c !== defaultA) || courses[0];
      }

      courseASel.value = defaultA;
      courseBSel.value = defaultB;
    }

    function syncLabelsAndWinner() {
      const courseA = document.getElementById('courseASelect').value || 'Course A';
      const courseB = document.getElementById('courseBSelect').value || 'Course B';
      const stage = document.getElementById('stageSelect').value || 'Peringkat Awal';
      const scoreA = Number(document.getElementById('scoreA').value) || 0;
      const scoreB = Number(document.getElementById('scoreB').value) || 0;

      document.getElementById('scoreALabel').textContent = `Score for ${courseA}`;
      document.getElementById('scoreBLabel').textContent = `Score for ${courseB}`;
      document.getElementById('stageBadge').textContent = `Stage: ${stage}`;
      document.getElementById('matchMeta').textContent = `${courseA} vs ${courseB} • ${stage}`;

      const winnerSelect = document.getElementById('winnerSelect');
      const prevWinner = winnerSelect.value;
      winnerSelect.innerHTML = `
        <option value="${escapeHtml(courseA)}">${escapeHtml(courseA)}</option>
        <option value="${escapeHtml(courseB)}">${escapeHtml(courseB)}</option>
        <option value="Draw">Draw / Seri</option>
      `;

      if (!manualWinnerOverride) {
        if (scoreA > scoreB) {
          winnerSelect.value = courseA;
        } else if (scoreB > scoreA) {
          winnerSelect.value = courseB;
        } else {
          winnerSelect.value = 'Draw';
        }
      } else if ([courseA, courseB, 'Draw'].includes(prevWinner)) {
        winnerSelect.value = prevWinner;
      }
    }

    function selectResultForEdit(resultId) {
      const item = resultsData.find((r) => Number(r.id) === Number(resultId));
      if (!item) return;

      document.getElementById('isEditMode').value = '1';
      document.getElementById('resultIdInput').value = String(item.id);
      if (item.fakulti && FACULTY_COURSES[item.fakulti]) {
        document.getElementById('facultySelect').value = item.fakulti;
      }
      document.getElementById('stageSelect').value = item.normalized_stage || 'Peringkat Awal';

      populateCourseDropdownsForFaculty(item.course_a || null, item.course_b || null);

      document.getElementById('scoreA').value = item.skor_a !== null ? Number(item.skor_a) : 0;
      document.getElementById('scoreB').value = item.skor_b !== null ? Number(item.skor_b) : 0;
      document.getElementById('notesInput').value = item.clean_catatan || '';

      manualWinnerOverride = Boolean(item.pemenang);
      syncLabelsAndWinner();
      if (item.pemenang) {
        document.getElementById('winnerSelect').value = item.pemenang;
      }

      window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    function renderResultsTable() {
      const facFilter = document.getElementById('tableFacultyFilter').value;
      const stageFilter = document.getElementById('tableStageFilter').value;
      const tbody = document.getElementById('matchesTableBody');

      const filtered = resultsData.filter((item) => {
        const facOk = facFilter === 'all' || (item.fakulti || '') === facFilter;
        const stg = item.normalized_stage || '';
        const stgOk = stageFilter === 'all' || stg === stageFilter;
        return facOk && stgOk;
      });

      if (filtered.length === 0) {
        tbody.innerHTML = `
          <tr>
            <td colspan="7" class="text-center text-muted py-4">No records found in keputusan_perlawanan for this filter.</td>
          </tr>
        `;
        return;
      }

      tbody.innerHTML = filtered
        .map((item) => {
          const scoreText = `${Number(item.skor_a ?? 0)} - ${Number(item.skor_b ?? 0)}`;
          const coursesDisplay = (item.course_a && item.course_b)
            ? `${escapeHtml(item.course_a)} <span class="vs-text">VS</span> ${escapeHtml(item.course_b)}`
            : '<span class="text-muted">Recorded in notes</span>';

          return `
            <tr>
              <td class="fw-bold">#${Number(item.id)}</td>
              <td><span class="badge bg-primary-subtle text-primary">${escapeHtml(item.fakulti || 'Fakulti Sains Maklumat')}</span></td>
              <td class="fw-semibold">${escapeHtml(item.normalized_stage || 'Peringkat Awal')}</td>
              <td class="fw-medium">${coursesDisplay}</td>
              <td class="text-center fw-bold">${escapeHtml(scoreText)}</td>
              <td><span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1">${escapeHtml(item.pemenang || '-')}</span></td>
              <td class="text-center">
                <button
                  type="button"
                  class="btn btn-sm btn-outline-primary"
                  onclick="selectResultForEdit(${Number(item.id)})"
                >
                  Edit Score
                </button>
                <form method="POST" action="matchresult.php" class="d-inline ms-1" onsubmit="return confirm('Delete this match result?');">
                  <input type="hidden" name="delete_id" value="${Number(item.id)}">
                  <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                </form>
              </td>
            </tr>
          `;
        })
        .join('');
    }

    document.getElementById('facultySelect').addEventListener('change', () => {
      populateCourseDropdownsForFaculty();
      syncLabelsAndWinner();
    });

    ['stageSelect', 'courseASelect', 'courseBSelect'].forEach((id) => {
      document.getElementById(id).addEventListener('change', syncLabelsAndWinner);
    });

    ['scoreA', 'scoreB'].forEach((id) => {
      document.getElementById(id).addEventListener('input', () => {
        manualWinnerOverride = false;
        syncLabelsAndWinner();
      });
    });

    document.getElementById('winnerSelect').addEventListener('change', () => {
      manualWinnerOverride = true;
    });

    document.getElementById('tableFacultyFilter').addEventListener('change', renderResultsTable);
    document.getElementById('tableStageFilter').addEventListener('change', renderResultsTable);

    document.getElementById('resetBtn').addEventListener('click', () => {
      document.getElementById('isEditMode').value = '0';
      document.getElementById('resultIdInput').value = '0';
      manualWinnerOverride = false;
      document.getElementById('scoreA').value = 0;
      document.getElementById('scoreB').value = 0;
      document.getElementById('notesInput').value = '';
      syncLabelsAndWinner();
    });

    populateCourseDropdownsForFaculty();
    syncLabelsAndWinner();
    renderResultsTable();
  </script>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
  document.getElementById('sidebarToggle').addEventListener('click', () => {
    document.querySelector('.sidebar').classList.toggle('d-none');
  });
</script>
  <footer class="footer-supro py-3">
    <div class="container text-center">
      <span class="small">© 2026 SUPRO — Sukan Antara Program (UiTM). All rights reserved.</span>
    </div>
  </footer>
</body>
</html>