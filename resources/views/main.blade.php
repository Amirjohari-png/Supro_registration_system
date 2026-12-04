<!DOCTYPE html>
<html lang="ms">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">

  <title>Homepage - SUPRO</title>

  <!-- Bootstrap CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

  <!-- Custom CSS -->
  <link rel="stylesheet" href="{{ asset('css/style.css') }}">
</head>

<body>

<nav class="navbar navbar-expand-lg bg-1 fg-2">
  <div class="container-fluid">
    <a class="navbar-brand" href="{{ route('main') }}">
      <img src="{{ asset('images/logo.png') }}" alt="Home" width="80" height="80">
    </a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarTogglerDemo01" aria-controls="navbarTogglerDemo01" aria-expanded="false" aria-label="Toggle navigation">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navbarTogglerDemo01">
      <ul class="navbar-nav me-auto mb-2 mb-lg-0">
        <li class="nav-item"><a class="nav-link active" aria-current="page" href="{{ route('main') }}">Home</a></li>
        <li class="nav-item"><a class="nav-link" href="#">Ranking</a></li>
        <li class="nav-item"><a class="nav-link" href="{{ route('schedule') }}">Schedule</a></li>
        <li class="nav-item"><a class="nav-link" href="#">Upcoming Match</a></li>
        <li class="nav-item"><a class="nav-link" href="#pendaftaran-section">Participant</a></li>
      </ul>
      <div class="d-flex align-items-center gap-3">
        <form class="d-flex" role="search">
          <input class="form-control me-2" type="search" placeholder="Search" aria-label="Search"/>
          <button class="btn btn-outline-success" type="submit">Search</button>
        </form>
        <ul class="navbar-nav mb-2 mb-lg-0">
          <li class="nav-item"><a class="nav-link" href="#">Sign In</a></li>
        </ul>
      </div>
    </div>
  </div>
</nav>

<main class="container my-5">
  <!-- About SUPRO Section -->
  <section class="supro-intro p-4 p-md-5 rounded-4 shadow-sm border mb-5">
    <span class="badge rounded-pill mb-2 supro-badge">UiTM Campus Championship</span>
    <h1 class="h3 fw-bold mb-3">About SUPRO</h1>
    <p class="lead mb-3">SUPRO, short for <strong>Sukan Antara Program</strong>, is a student sports tournament organized within Universiti Teknologi MARA (UiTM) campuses. Designed to promote physical health, sportsmanship, and student engagement, the event brings together undergraduates from various degree and diploma programs to compete in a friendly yet energetic environment. Unlike larger campus-wide meets that pit whole faculties against one another, SUPRO focuses on friendly rivalry at the academic program level, giving students a chance to connect with peers, build cohort unity, and showcase their teamwork.</p>
    <p class="mb-0">The tournament features a diverse selection of competitive activities ranging from traditional court and field sports, such as badminton, futsal, volleyball, and netball to modern e-sports like <em>Mobile Legends</em> and <em>PUBG Mobile</em>. Beyond building camaraderie and offering a welcome break from academic routines, SUPRO serves as a valuable grassroots scouting ground for campus sports units and student bodies to identify standout athletic talent for higher-level inter-faculty (<em>SAF</em>) and inter-university (<em>MASUM</em>) competitions.</p>
  </section>

  <!-- Registration Form & Live MySQL Table Section -->
  <section id="pendaftaran-section" class="p-4 p-md-5 rounded-4 shadow-sm border bg-white">
    <h2 class="h4 fw-bold mb-3">Pendaftaran Acara Sukan (SUPRO)</h2>

    @if(session('success'))
      <div class="alert alert-success alert-dismissible fade show" role="alert">
        {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
      </div>
    @endif

    @if($errors->any())
      <div class="alert alert-danger">
        <ul class="mb-0">
          @foreach($errors->all() as $error)
            <li>{{ $error }}</li>
          @endforeach
        </ul>
      </div>
    @endif

    <!-- Form connected to MySQL 'pendaftaran' table -->
    <form action="{{ route('pendaftaran.store') }}" method="POST" class="row g-3 mb-5">
      @csrf

      <div class="col-md-6">
        <label class="form-label fw-semibold">Nama Peserta</label>
        <select name="user_id" class="form-select" required>
          <option value="" disabled selected>-- Pilih Peserta --</option>
          @foreach($users as $user)
            <option value="{{ $user->id }}">{{ $user->name }}</option>
          @endforeach
        </select>
      </div>

      <div class="col-md-6">
        <label class="form-label fw-semibold">Acara Sukan</label>
        <select name="sukan_id" class="form-select" required>
          <option value="" disabled selected>-- Pilih Acara Sukan --</option>
          @foreach($acaraList as $acara)
            <option value="{{ $acara->id }}">
              {{ $acara->nama_sukan }} ({{ $acara->kategori }}) - Kuota: {{ $acara->kuota_maksimum }}
            </option>
          @endforeach
        </select>
      </div>

      <div class="col-12">
        <button type="submit" class="btn btn-success px-4">Daftar Sekarang</button>
      </div>
    </form>

    <!-- Live List from MySQL 'pendaftaran' table -->
    <h3 class="h5 fw-bold mb-3">Senarai Peserta Berdaftar</h3>
    <div class="table-responsive">
      <table class="table table-bordered table-hover align-middle">
        <thead class="table-light">
          <tr>
            <th>#</th>
            <th>Nama Peserta</th>
            <th>Acara Sukan</th>
            <th>Kategori</th>
            <th>Tarikh Daftar</th>
            <th>Status Pengesahan</th>
          </tr>
        </thead>
        <tbody>
          @forelse($senaraiDaftar as $index => $daftar)
            <tr>
              <td>{{ $index + 1 }}</td>
              <td>{{ $daftar->user->name ?? 'User #' . $daftar->user_id }}</td>
              <td>{{ $daftar->sukan->nama_sukan ?? '-' }}</td>
              <td>{{ $daftar->sukan->kategori ?? '-' }}</td>
              <td>{{ $daftar->tarikh_daftar }}</td>
              <td>
                <span class="badge {{ $daftar->status_pengesahan == 'Diluluskan' ? 'bg-success' : 'bg-warning text-dark' }}">
                  {{ $daftar->status_pengesahan }}
                </span>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="6" class="text-center text-muted">Tiada pendaftaran direkodkan lagi.</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </section>
</main>

<!-- Bootstrap 5 JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>