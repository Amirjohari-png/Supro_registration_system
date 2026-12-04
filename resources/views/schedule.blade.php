<!DOCTYPE html>
<html lang="ms">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Schedule - SUPRO UiTM</title>

   <!-- Bootstrap CSS -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

<!-- Custom CSS -->
<link rel="stylesheet" href="{{ asset('css/style.css') }}">
</head>

<body>

<nav class="navbar md:navbar-expand bg-1 fg-2">
  <div class="container-fluid">
    <button class="btn-icon navbar-toggler" type="button" data-bs-toggle="drawer" data-bs-target="#navbarTogglerDemo01" aria-controls="navbarTogglerDemo01" aria-label="Toggle navigation">
      <span class="navbar-toggler-icon" aria-hidden="true"></span>
    </button>
    <dialog class="drawer drawer-end" id="navbarTogglerDemo01" aria-labelledby="navbarTogglerDemo01Label">
      <div class="drawer-header">
        <h5 class="drawer-title" id="navbarTogglerDemo01Label">SUPRO</h5>
        <button type="button" class="btn-close" data-bs-dismiss="drawer" aria-label="Close"></button>
      </div>
      <div class="drawer-body">
        <a class="navbar-brand" href="int main.html">
          <img src="logo.png" alt="SUPRO Logo" width="80" height="80" class="rounded-circle">
        </a>
        <ul class="navbar-nav me-auto mb-2 md:mb-0">
          <li class="nav-item"><a class="nav-link" href="int main.html">Home</a></li>
          <li class="nav-item"><a class="nav-link" href="#">Ranking</a></li>
          <li class="nav-item"><a class="nav-link active" aria-current="page" href="schedule.html">Schedule</a></li>
          <li class="nav-item"><a class="nav-link" href="#">Upcoming Match</a></li>
          <li class="nav-item"><a class="nav-link" href="#">Participant</a></li>
        </ul>
        <div class="d-flex align-items-center gap-3">
          <form class="d-flex" role="search">
            <input class="form-control me-2" type="search" placeholder="Search" aria-label="Search"/>
            <button class="btn-outline theme-success" type="submit">Search</button>
          </form>
          <ul class="navbar-nav mb-2 md:mb-0"> 
            <li class="nav-item"><a class="nav-link" href="#">Sign In</a></li>
          </ul>
        </div>
      </div>
    </dialog>
  </div>
</nav>

<main class="container my-5">
  <section class="supro-intro p-4 p-md-5 rounded-4 shadow-sm border">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
      <div>
        <span class="badge rounded-pill mb-2 supro-badge">Sukan Antara Program</span>
        <h1 class="h3 fw-bold mb-1">Tournament Schedule</h1>
        <p class="text-muted mb-0">Jadual rasmi perlawanan peringkat kumpulan dan suku akhir.</p>
      </div>

      <div class="d-flex flex-wrap gap-2">
        <select id="filterSport" class="form-select form-select-sm schedule-filter" aria-label="Tapis mengikut sukan">
          <option value="all">Semua Sukan</option>
          <option value="Futsal">Futsal</option>
          <option value="Badminton">Badminton</option>
          <option value="Netball">Netball</option>
          <option value="Volleyball">Volleyball</option>
          <option value="Mobile Legends">Mobile Legends</option>
          <option value="PUBG Mobile">PUBG Mobile</option>
        </select>

        <select id="filterDay" class="form-select form-select-sm schedule-filter" aria-label="Tapis mengikut hari">
          <option value="all">Semua Hari</option>
          <option value="Hari 1">Hari 1 (Sabtu)</option>
          <option value="Hari 2">Hari 2 (Ahad)</option>
        </select>
      </div>
    </div>

    <div class="table-responsive rounded-3 shadow-sm bg-white">
      <table class="table table-hover align-middle mb-0 supro-table" id="scheduleTable">
        <thead>
          <tr>
            <th scope="col">Hari & Masa</th>
            <th scope="col">Acara Sukan</th>
            <th scope="col">Perlawanan (Program)</th>
            <th scope="col">Lokasi / Gelanggang</th>
            <th scope="col" class="text-center">Status</th>
          </tr>
        </thead>
        <tbody>
          <tr data-sport="Futsal" data-day="Hari 1">
            <td>
              <div class="fw-bold">Hari 1 (Sabtu)</div>
              <small class="text-muted">08:30 AM</small>
            </td>
            <td><span class="sport-tag">Futsal</span></td>
            <td><strong>SI262</strong> <span class="vs-text">VS</span> <strong>SI260</strong></td>
            <td>Gelanggang Futsal A, Pusat Sukan</td>
            <td class="text-center"><span class="badge status-ongoing">Sedang Berlangsung</span></td>
          </tr>
          <tr data-sport="Badminton" data-day="Hari 1">
            <td>
              <div class="fw-bold">Hari 1 (Sabtu)</div>
              <small class="text-muted">10:00 AM</small>
            </td>
            <td><span class="sport-tag">Badminton</span></td>
            <td><strong>SI261</strong> <span class="vs-text">VS</span> <strong>SI263</strong></td>
            <td>Dewan Seri Budiman (Court 1 & 2)</td>
            <td class="text-center"><span class="badge status-upcoming">Akan Datang</span></td>
          </tr>
          <tr data-sport="Netball" data-day="Hari 1">
            <td>
              <div class="fw-bold">Hari 1 (Sabtu)</div>
              <small class="text-muted">02:30 PM</small>
            </td>
            <td><span class="sport-tag">Netball</span></td>
            <td><strong>FF112</strong> <span class="vs-text">VS</span> <strong>SI144</strong></td>
            <td>Gelanggang Bola Jaring B</td>
            <td class="text-center"><span class="badge status-upcoming">Akan Datang</span></td>
          </tr>
          <tr data-sport="Mobile Legends" data-day="Hari 1">
            <td>
              <div class="fw-bold">Hari 1 (Sabtu)</div>
              <small class="text-muted">08:30 PM</small>
            </td>
            <td><span class="sport-tag">Mobile Legends</span></td>
            <td><strong>CS251</strong> <span class="vs-text">VS</span> <strong>EC220</strong></td>
            <td>Bilik Seminar 1 (E-Sports Arena)</td>
            <td class="text-center"><span class="badge status-upcoming">Akan Datang</span></td>
          </tr>
          <tr data-sport="Volleyball" data-day="Hari 2">
            <td>
              <div class="fw-bold">Hari 2 (Ahad)</div>
              <small class="text-muted">09:00 AM</small>
            </td>
            <td><span class="sport-tag">Volleyball</span></td>
            <td><strong>AP243</strong> <span class="vs-text">VS</span> <strong>AS222</strong></td>
            <td>Gelanggang Bola Tampar Utama</td>
            <td class="text-center"><span class="badge status-upcoming">Akan Datang</span></td>
          </tr>
          <tr data-sport="PUBG Mobile" data-day="Hari 2">
            <td>
              <div class="fw-bold">Hari 2 (Ahad)</div>
              <small class="text-muted">02:00 PM</small>
            </td>
            <td><span class="sport-tag">PUBG Mobile</span></td>
            <td><strong>Semua Kumpulan (16 Pasukan)</strong></td>
            <td>Online Lobby / Dewan Kuliah 2</td>
            <td class="text-center"><span class="badge status-upcoming">Akan Datang</span></td>
          </tr>
        </tbody>
      </table>
    </div>

    <div id="noResults" class="text-center py-4 d-none">
      <p class="text-muted mb-0">Tiada perlawanan dijadualkan untuk pilihan penapis ini.</p>
    </div>
  </section>
</main>

<script type="module" src="https://cdn.jsdelivr.net/npm/bootstrap@6.0.0-alpha.2/dist/js/bootstrap.bundle.min.js" integrity="sha384-+PW0IDVGGwmpaBQvcXY+W0BcpHpITFB3dSfSoGvDdHtLbrLpSbpGcvtQRM/BJpz+" crossorigin="anonymous"></script>

<script>
  const filterSport = document.getElementById('filterSport');
  const filterDay = document.getElementById('filterDay');
  const rows = document.querySelectorAll('#scheduleTable tbody tr');
  const noResults = document.getElementById('noResults');

  function filterSchedule() {
    const selectedSport = filterSport.value;
    const selectedDay = filterDay.value;
    let visibleCount = 0;

    rows.forEach(row => {
      const sportMatch = (selectedSport === 'all' || row.dataset.sport === selectedSport);
      const dayMatch = (selectedDay === 'all' || row.dataset.day === selectedDay);

      if (sportMatch && dayMatch) {
        row.style.display = '';
        visibleCount++;
      } else {
        row.style.display = 'none';
      }
    });

    noResults.classList.toggle('d-none', visibleCount > 0);
  }

  filterSport.addEventListener('change', filterSchedule);
  filterDay.addEventListener('change', filterSchedule);
</script>
</body>
</html>
