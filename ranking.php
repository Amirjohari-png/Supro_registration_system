<?php
$conn = mysqli_connect('localhost', 'root', '', 'supro');
if (!$conn) {
    die('Database connection failed: ' . mysqli_connect_error());
}
mysqli_set_charset($conn, 'utf8mb4');

const FACULTIES = [
    'Fakulti Sains Maklumat',
    'Fakulti Filem, Theatre dan Animasi',
];

const COMPETITION_STAGES = [
    'Peringkat Awal',
    'Peringkat Akhir',
    'Penentu 3rd and 4th',
];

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
    return ['Team A', 'Team B'];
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

$initialFaculty = isset($_GET['fakulti']) && in_array($_GET['fakulti'], FACULTIES, true)
    ? $_GET['fakulti']
    : 'all';

$categories = [];
$categoryByLabel = [];
$firstCategory = ['id' => 0, 'nama_acara' => 'General Event', 'kategori' => 'Open', 'label' => 'General Event (Open)'];

$catSql = "SELECT id, nama_acara, kategori FROM acara_sukan ORDER BY nama_acara ASC, kategori ASC";
$catRes = mysqli_query($conn, $catSql);
if ($catRes) {
    while ($cRow = mysqli_fetch_assoc($catRes)) {
        $cRow['id'] = (int)$cRow['id'];
        $cRow['label'] = $cRow['nama_acara'] . ' (' . $cRow['kategori'] . ')';
        $categories[] = $cRow;
        $categoryByLabel[strtolower($cRow['label'])] = $cRow;
    }
}
if (!empty($categories)) {
    $firstCategory = $categories[0];
}

$dbMatches = [];
$sql = "
    SELECT
        id,
        skor_a AS scoreA,
        skor_b AS scoreB,
        pemenang AS winner,
        catatan AS notes,
        updated_at
    FROM keputusan_perlawanan
    ORDER BY id ASC
";

$result = mysqli_query($conn, $sql);
if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $notes = $row['notes'] ?? '';
        [$teamA, $teamB] = extractCoursesFromNotes($notes);
        $sportTag = extractSportFromNotes($notes);
        $matchedCat = $categoryByLabel[strtolower($sportTag)] ?? $firstCategory;

        $row['id'] = (int)$row['id'];
        $row['acara_sukan_id'] = (int)$matchedCat['id'];
        $row['sportName'] = $matchedCat['nama_acara'];
        $row['category'] = $matchedCat['kategori'];
        $row['sportCategory'] = $matchedCat['label'];
        $row['scoreA'] = (int)($row['scoreA'] ?? 0);
        $row['scoreB'] = (int)($row['scoreB'] ?? 0);
        $row['teamA'] = $teamA;
        $row['teamB'] = $teamB;
        $row['stage'] = extractStageFromNotes($notes);
        $row['faculty'] = extractFacultyFromNotes($notes);
        $row['cleanNotes'] = cleanDisplayNotes($notes);
        $dbMatches[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>SUPRO — Faculty Match &amp; Team Rankings</title>

  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
  <link rel="stylesheet" href="style.css">
  <link rel="stylesheet" href="ranking.css">
</head>
<body class="ranking-page">

  <nav class="navbar navbar-expand-lg navbar-dark w-100">
    <div class="container-fluid">
      <a class="navbar-brand" href="index.html">
        <img src="logo.png" alt="SUPRO Home" width="60" height="60" onerror="this.src='logo.jpg'">
      </a>
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#suproNavbar" aria-controls="suproNavbar" aria-expanded="false" aria-label="Toggle navigation">
        <span class="navbar-toggler-icon"></span>
      </button>
      <div class="collapse navbar-collapse" id="suproNavbar">
        <ul class="navbar-nav me-auto mb-2 mb-lg-0">
          <li class="nav-item"><a class="nav-link" href="index.html">Home</a></li>
          <li class="nav-item"><a class="nav-link active" aria-current="page" href="ranking.php">Ranking</a></li>
          <li class="nav-item"><a class="nav-link" href="schedule.html">Schedule</a></li>
          <li class="nav-item"><a class="nav-link" href="upcoming.html">Upcoming Match</a></li>
          <li class="nav-item"><a class="nav-link" href="participant.html">Participant</a></li>
        </ul>
        <div class="d-flex align-items-center gap-2">
          <a class="nav-link btn-signin" href="auth.php">Sign In</a>
        </div>
      </div>
    </div>
  </nav>

  <main class="container my-4 my-md-5">

    <section class="ranking-header-card p-4 rounded-4 shadow-sm mb-4">
      <div class="row align-items-center gy-3">
        <div class="col-lg-5">
          <h1 class="h3 fw-bold ranking-title mb-1">SUPRO Rankings by Faculty &amp; Sport</h1>
        </div>

        <div class="col-lg-7">
          <div class="row g-2 justify-content-lg-end">
            <div class="col-sm-4">
              <label for="facultyFilter" class="form-label small fw-semibold mb-1">Faculty</label>
              <select id="facultyFilter" class="form-select schedule-filter">
                <option value="all">Both Faculties (Separate)</option>
                <?php foreach (FACULTIES as $fac): ?>
                  <option value="<?= htmlspecialchars($fac, ENT_QUOTES, 'UTF-8') ?>">
                    <?= htmlspecialchars($fac, ENT_QUOTES, 'UTF-8') ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-sm-4">
              <label for="stageFilter" class="form-label small fw-semibold mb-1">Competition Stage</label>
              <select id="stageFilter" class="form-select schedule-filter">
                <option value="all" selected>All Stages</option>
                <?php foreach (COMPETITION_STAGES as $st): ?>
                  <option value="<?= htmlspecialchars($st, ENT_QUOTES, 'UTF-8') ?>">
                    <?= htmlspecialchars($st, ENT_QUOTES, 'UTF-8') ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-sm-4">
              <label for="sportFilter" class="form-label small fw-semibold mb-1">Sport &amp; Category</label>
              <select id="sportFilter" class="form-select schedule-filter">
                <option value="all" selected>All Sports &amp; Categories</option>
              </select>
            </div>
          </div>
        </div>
      </div>
    </section>

    <div id="categoryRankingsContainer"></div>

    <div id="emptyRankingState" class="card border-0 shadow-sm rounded-4 text-center py-5 mb-4 d-none">
      <div class="card-body">
        <i class="bi bi-trophy fs-2 text-muted d-block mb-2"></i>
        <p class="fw-semibold mb-1">No match results recorded for this filter</p>
        <p class="text-muted small mb-3">No match results yet.</p>
        <a href="matchresult.php" class="btn btn-sm btn-success fw-semibold">
          <i class="bi bi-plus-circle me-1"></i>Input Match Score
        </a>
      </div>
    </div>

    <section class="card border-0 shadow-sm rounded-4 overflow-hidden">
      <div class="card-header bg-white py-3 px-4 border-bottom d-flex justify-content-between align-items-center">
        <h2 class="h5 fw-bold mb-0 ranking-title">
          <i class="bi bi-clipboard-check-fill text-success me-2"></i>Recorded Match Results
        </h2>
      </div>

      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 supro-table">
          <thead>
            <tr>
              <th scope="col">Faculty</th>
              <th scope="col">Sport &amp; Category</th>
              <th scope="col">Stage</th>
              <th scope="col">Course VS Course</th>
              <th scope="col" class="text-center">Score</th>
              <th scope="col">Winner</th>
              <th scope="col">Notes</th>
            </tr>
          </thead>
          <tbody id="matchResultsBody"></tbody>
        </table>
      </div>
    </section>

  </main>

  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
  <script src="ranking.js"></script>
  <script>
    const FACULTIES = <?= json_encode(FACULTIES, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    const allCategories = <?= json_encode($categories, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    const dbMatches = <?= json_encode($dbMatches, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    const initialFaculty = <?= json_encode($initialFaculty, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

    function escapeHtml(value) {
      const div = document.createElement('div');
      div.textContent = value ?? '';
      return div.innerHTML;
    }

    function populateSportDropdown() {
      const sportSelect = document.getElementById('sportFilter');
      sportSelect.innerHTML =
        '<option value="all" selected>All Sports &amp; Categories</option>' +
        allCategories
          .map((c) => `<option value="${c.id}">${escapeHtml(c.label)}</option>`)
          .join('');
    }

    function getMatchOutcome(match) {
      const scoreA = Number(match.scoreA) || 0;
      const scoreB = Number(match.scoreB) || 0;
      if (scoreA > scoreB) {
        return { winner: match.teamA, loser: match.teamB, isDraw: false };
      }
      if (scoreB > scoreA) {
        return { winner: match.teamB, loser: match.teamA, isDraw: false };
      }
      if (match.winner && match.winner === match.teamA) {
        return { winner: match.teamA, loser: match.teamB, isDraw: false };
      }
      if (match.winner && match.winner === match.teamB) {
        return { winner: match.teamB, loser: match.teamA, isDraw: false };
      }
      return { winner: null, loser: null, isDraw: true };
    }

    function getHeadToHeadComparison(teamX, teamY, matchesForGroup) {
      let xPts = 0;
      let yPts = 0;
      let xDiff = 0;
      let yDiff = 0;

      matchesForGroup.forEach((m) => {
        const involvesBoth =
          (m.teamA === teamX && m.teamB === teamY) ||
          (m.teamA === teamY && m.teamB === teamX);
        if (!involvesBoth) return;

        const a = Number(m.scoreA) || 0;
        const b = Number(m.scoreB) || 0;
        const xIsA = m.teamA === teamX;
        const xScore = xIsA ? a : b;
        const yScore = xIsA ? b : a;

        xDiff += (xScore - yScore);
        yDiff += (yScore - xScore);

        const outcome = getMatchOutcome(m);
        if (outcome.isDraw) {
          xPts += 1;
          yPts += 1;
        } else if (outcome.winner === teamX) {
          xPts += 3;
        } else if (outcome.winner === teamY) {
          yPts += 3;
        }
      });

      if (yPts !== xPts) return yPts - xPts;
      if (yDiff !== xDiff) return yDiff - xDiff;
      return 0;
    }

    function computeStandings(matchesForGroup) {
      const teamMap = new Map();

      const getOrCreateTeam = (teamName) => {
        if (!teamMap.has(teamName)) {
          teamMap.set(teamName, {
            team: teamName,
            mp: 0,
            w: 0,
            d: 0,
            l: 0,
            gf: 0,
            ga: 0,
            gd: 0,
            pts: 0,
            wonAkhir: false,
            lostAkhir: false,
            wonThirdFourth: false,
            lostThirdFourth: false,
            roundsWon: [],
            roundsLost: []
          });
        }
        return teamMap.get(teamName);
      };

      matchesForGroup.forEach((m) => {
        const a = getOrCreateTeam(m.teamA);
        const b = getOrCreateTeam(m.teamB);
        const scoreA = Number(m.scoreA) || 0;
        const scoreB = Number(m.scoreB) || 0;
        const stageName = (m.stage || 'Peringkat Awal').trim();

        a.mp += 1;
        b.mp += 1;
        a.gf += scoreA;
        a.ga += scoreB;
        b.gf += scoreB;
        b.ga += scoreA;

        const outcome = getMatchOutcome(m);
        if (outcome.isDraw) {
          a.d += 1;
          b.d += 1;
          a.pts += 1;
          b.pts += 1;
        } else if (outcome.winner === m.teamA) {
          a.w += 1;
          b.l += 1;
          a.pts += 3;
          a.roundsWon.push(stageName);
          b.roundsLost.push(stageName);
          if (stageName === 'Peringkat Akhir') {
            a.wonAkhir = true;
            b.lostAkhir = true;
          } else if (stageName === 'Penentu 3rd and 4th') {
            a.wonThirdFourth = true;
            b.lostThirdFourth = true;
          }
        } else {
          b.w += 1;
          a.l += 1;
          b.pts += 3;
          b.roundsWon.push(stageName);
          a.roundsLost.push(stageName);
          if (stageName === 'Peringkat Akhir') {
            b.wonAkhir = true;
            a.lostAkhir = true;
          } else if (stageName === 'Penentu 3rd and 4th') {
            b.wonThirdFourth = true;
            a.lostThirdFourth = true;
          }
        }
      });

      const list = Array.from(teamMap.values()).map((row) => {
        let stageRankHint = 99;
        if (row.wonAkhir) stageRankHint = 1;
        else if (row.lostAkhir) stageRankHint = 2;
        else if (row.wonThirdFourth) stageRankHint = 3;
        else if (row.lostThirdFourth) stageRankHint = 4;

        return {
          ...row,
          gd: row.gf - row.ga,
          stageRankHint
        };
      });

      list.sort((x, y) => {
        if (x.stageRankHint !== y.stageRankHint) return x.stageRankHint - y.stageRankHint;
        const h2h = getHeadToHeadComparison(x.team, y.team, matchesForGroup);
        if (h2h !== 0) return h2h;
        if (y.gd !== x.gd) return y.gd - x.gd;
        if (y.pts !== x.pts) return y.pts - x.pts;
        if (y.gf !== x.gf) return y.gf - x.gf;
        return x.team.localeCompare(y.team);
      });

      return list.map((row, idx) => ({
        ...row,
        finalRank: row.stageRankHint <= 4 ? row.stageRankHint : (idx + 1),
        wonText: row.roundsWon.length > 0 ? `Won: ${row.roundsWon.join(', ')}` : 'Won: -',
        lostText: row.roundsLost.length > 0 ? `Lost: ${row.roundsLost.join(', ')}` : 'Lost: -'
      }));
    }

    function getRankBadge(rankNumber) {
      if (rankNumber === 1) return '<span class="rank-medal rank-1">1</span>';
      if (rankNumber === 2) return '<span class="rank-medal rank-2">2</span>';
      if (rankNumber === 3) return '<span class="rank-medal rank-3">3</span>';
      return `<span class="rank-plain">${rankNumber}</span>`;
    }

    function renderAll() {
      if (window.SuproRankingCharts) {
        window.SuproRankingCharts.destroyAll();
      }

      const selectedFaculty = document.getElementById('facultyFilter').value;
      const selectedStage = document.getElementById('stageFilter').value;
      const selectedCatId = document.getElementById('sportFilter').value;

      const filteredMatches = dbMatches.filter((m) => {
        const facOk = selectedFaculty === 'all' || (m.faculty || '') === selectedFaculty;
        const stgOk = selectedStage === 'all' || (m.stage || '') === selectedStage;
        const catOk = selectedCatId === 'all' || String(m.acara_sukan_id) === selectedCatId;
        return facOk && stgOk && catOk;
      });

      const groupedBlocks = new Map();
      filteredMatches.forEach((m) => {
        const fac = m.faculty || FACULTIES[0];
        const key = `${fac}__${m.acara_sukan_id}`;
        if (!groupedBlocks.has(key)) {
          groupedBlocks.set(key, {
            faculty: fac,
            acara_sukan_id: m.acara_sukan_id,
            sportName: m.sportName,
            category: m.category,
            matches: []
          });
        }
        groupedBlocks.get(key).matches.push(m);
      });

      const container = document.getElementById('categoryRankingsContainer');
      const emptyState = document.getElementById('emptyRankingState');
      const resultsBody = document.getElementById('matchResultsBody');

      if (groupedBlocks.size === 0) {
        container.innerHTML = '';
        emptyState.classList.remove('d-none');
      } else {
        emptyState.classList.add('d-none');
        let htmlBlocks = '';
        const pendingCharts = [];
        let blockIndex = 0;

        groupedBlocks.forEach((group) => {
          const standings = computeStandings(group.matches);
          const canvasId = `rankingSideChart_${blockIndex++}`;
          pendingCharts.push({ canvasId, standings });

          const rowsHtml = standings
            .map((row) => {
              const wonBadge = row.roundsWon.length > 0
                ? `<span class="badge bg-success-subtle text-success border border-success-subtle d-inline-block mb-1">${escapeHtml(row.wonText)}</span>`
                : `<span class="badge bg-light text-muted border d-inline-block mb-1">Won: -</span>`;
              const lostBadge = row.roundsLost.length > 0
                ? `<span class="badge bg-danger-subtle text-danger border border-danger-subtle d-inline-block">${escapeHtml(row.lostText)}</span>`
                : `<span class="badge bg-light text-muted border d-inline-block">Lost: -</span>`;

              return `
                <tr>
                  <td class="text-center fw-bold">${getRankBadge(row.finalRank)}</td>
                  <td class="fw-semibold">${escapeHtml(row.team)}</td>
                  <td class="small">
                    <div>${wonBadge}</div>
                    <div>${lostBadge}</div>
                  </td>
                </tr>
              `;
            })
            .join('');

          htmlBlocks += `
            <section class="card border-0 shadow-sm rounded-4 mb-4 overflow-hidden">
              <div class="card-header bg-white py-3 px-4 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div class="d-flex flex-wrap align-items-center gap-2">
                  <i class="bi bi-trophy-fill text-warning fs-5"></i>
                  <span class="badge bg-primary text-white">${escapeHtml(group.faculty)}</span>
                  <h2 class="h5 fw-bold mb-0 ranking-title">${escapeHtml(group.sportName)}</h2>
                  <span class="badge rounded-pill supro-badge">${escapeHtml(group.category)}</span>
                </div>
              </div>

              <div class="row g-0 align-items-stretch">
                <div class="col-lg-7">
                  <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 supro-table">
                      <thead>
                        <tr>
                          <th scope="col" class="text-center" style="width: 75px;">Rank</th>
                          <th scope="col">Course</th>
                          <th scope="col">Rounds Won / Lost</th>
                        </tr>
                      </thead>
                      <tbody>${rowsHtml}</tbody>
                    </table>
                  </div>
                </div>

                <div class="col-lg-5 p-3 p-md-4 ranking-chart-pane d-flex flex-column justify-content-center">
                  <div class="ranking-chart-card">
                    <div class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom">
                      <span class="ranking-chart-heading">
                        <i class="bi bi-bar-chart-line-fill text-success me-1"></i>Standings Overview
                      </span>
                      <span class="badge bg-light text-secondary border">Rank 1 = Top</span>
                    </div>
                    <div class="ranking-chart-canvas-wrap">
                      <canvas id="${canvasId}"></canvas>
                    </div>
                  </div>
                </div>
              </div>
            </section>
          `;
        });

        container.innerHTML = htmlBlocks;
        if (window.SuproRankingCharts) {
          pendingCharts.forEach(({ canvasId, standings }) => {
            window.SuproRankingCharts.renderBarChart(canvasId, standings);
          });
        }
      }

      if (filteredMatches.length === 0) {
        resultsBody.innerHTML = `
          <tr>
            <td colspan="7" class="text-center text-muted py-4">No match results found.</td>
          </tr>
        `;
      } else {
        resultsBody.innerHTML = filteredMatches
          .map((m) => {
            const outcome = getMatchOutcome(m);
            const winnerName = outcome.isDraw ? 'Draw / Seri' : outcome.winner;
            const winnerBadge = outcome.isDraw
              ? `<span class="badge bg-secondary-subtle text-secondary px-2 py-1">Draw / Seri</span>`
              : `<span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1">${escapeHtml(winnerName)}</span>`;

            return `
              <tr>
                <td><span class="badge bg-primary-subtle text-primary">${escapeHtml(m.faculty || FACULTIES[0])}</span></td>
                <td>
                  <span class="sport-tag">${escapeHtml(m.sportName)}</span>
                  <span class="badge bg-light text-dark border ms-1">${escapeHtml(m.category)}</span>
                </td>
                <td class="fw-semibold">${escapeHtml(m.stage || 'Peringkat Awal')}</td>
                <td class="fw-medium">
                  ${escapeHtml(m.teamA)} <span class="vs-text">VS</span> ${escapeHtml(m.teamB)}
                </td>
                <td class="text-center fw-bold">${Number(m.scoreA)} - ${Number(m.scoreB)}</td>
                <td>${winnerBadge}</td>
                <td class="text-muted small">${escapeHtml(m.cleanNotes || '-')}</td>
              </tr>
            `;
          })
          .join('');
      }
    }

    document.getElementById('facultyFilter').value = initialFaculty;
    document.getElementById('facultyFilter').addEventListener('change', renderAll);
    document.getElementById('stageFilter').addEventListener('change', renderAll);
    document.getElementById('sportFilter').addEventListener('change', renderAll);

    populateSportDropdown();
    renderAll();
  </script>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>