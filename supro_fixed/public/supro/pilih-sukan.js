(function () {
  const sidebar = document.getElementById('sidebar');
  const toggle = document.getElementById('sidebarToggle');
  if (!sidebar || !toggle) return;
  toggle.addEventListener('click', function () {
    const mobile = window.matchMedia('(max-width: 767.98px)').matches;
    sidebar.classList.toggle(mobile ? 'open' : 'collapsed');
  });
})();

const SUBMIT_URL = 'api/register.php';
const SPORTS_URL = 'api/sports.php';
const USER_GENDER = '';   // pilihan 1: diisi oleh server ('Lelaki' / 'Perempuan')
const PROFILE_URL = 'api/profile.php';   // profil peserta daripada pangkalan data (users + profile_acc_info)

// DATA CONTOH sahaja (digunakan bila SPORTS_URL kosong). Dengan API sebenar, SPORTS_URL memulangkan:
//   { id, nama_acara, kategori, status, kuota: acara_sukan.kuota_peserta, terpakai: bil. berstatus 'Berdaftar' }
let SPORTS = [
  { id: 1, nama_acara: 'Badminton Perseorangan', kategori: 'Lelaki',    status: 'Buka' },
  { id: 2, nama_acara: 'Badminton Perseorangan', kategori: 'Perempuan', status: 'Buka' },
  { id: 3, nama_acara: 'Futsal',                 kategori: 'Lelaki',    status: 'Buka' },
  { id: 4, nama_acara: 'Futsal',                 kategori: 'Perempuan', status: 'Buka' },
  { id: 5, nama_acara: 'Bola Baling',            kategori: 'Lelaki',    status: 'Buka' },
  { id: 6, nama_acara: 'Bola Baling',            kategori: 'Perempuan', status: 'Buka' },
  { id: 7, nama_acara: 'MLBB',                   kategori: 'Terbuka',   status: 'Buka' },
  { id: 8, nama_acara: 'PUBG',                   kategori: 'Terbuka',   status: 'Buka' }
];
SPORTS.forEach((sp) => {
  sp.kuota_kursus = {};
  ['SI260', 'SI261', 'SI262', 'SI263'].forEach((c) => { sp.kuota_kursus[c] = { kuota: 2, terpakai: 0 }; });
  // Kursus FF: admin baru tetapkan kuota untuk sebahagian acara sahaja
  if (sp.id === 7 || sp.id === 8) ['FF232', 'FF235', 'FF238', 'FF240'].forEach((c) => { sp.kuota_kursus[c] = { kuota: 2, terpakai: 0 }; });
});
SPORTS[2].kuota_kursus['SI261'].terpakai = 2; // Futsal Lelaki, SI261: penuh
SPORTS[2].kuota_kursus['SI262'].terpakai = 1; // Futsal Lelaki, SI262: tinggal 1
if (SPORTS_URL) SPORTS = [];   // data sebenar dimuat dari pangkalan data (acara_sukan)

const FACULTIES = {
  'Fakulti Sains Maklumat': ['SI260', 'SI261', 'SI262', 'SI263'],
  'Fakulti Filem, Teater dan Animasi': ['FF232', 'FF235', 'FF238', 'FF240']
};

let selected = null;
const $ = (id) => document.getElementById(id);

const FACULTY_LABELS = {
  'Fakulti Sains Maklumat': 'Faculty of Information Science',
  'Fakulti Filem, Teater dan Animasi': 'Faculty of Film, Theatre and Animation'
};

function fillFaculties() {
  const sel = $('fakulti');
  Object.keys(FACULTIES).forEach((f) => {
    const o = document.createElement('option');
    o.value = f;
    o.textContent = FACULTY_LABELS[f] || f;
    sel.appendChild(o);
  });
}

function fillCourses() {
  const courses = FACULTIES[$('fakulti').value] || [];
  const sel = $('course_code');
  sel.innerHTML = '';
  const first = document.createElement('option');
  first.value = '';
  first.textContent = courses.length ? '-- Select course --' : '-- Select a faculty first --';
  sel.appendChild(first);
  courses.forEach((c) => {
    const o = document.createElement('option');
    o.value = c;
    o.textContent = c;
    sel.appendChild(o);
  });
  sel.disabled = !courses.length;
  sel.classList.remove('is-invalid');
}

$('fakulti').addEventListener('change', () => { fillCourses(); loadSports(); });
$('course_code').addEventListener('change', () => loadSports());
fillFaculties();

// Profil peserta (PROFILE_URL, atau localStorage 'supro_profil' untuk demo): isi maklumat peserta & kesan gender.
// Gender tidak dipaparkan di halaman ini; jika tiada dalam profil, hanya sukan Terbuka boleh dipilih.
const normGender = (v) => {
  const x = String(v || '').trim().toLowerCase();
  if (['lelaki', 'male', 'l', 'm'].includes(x)) return 'Lelaki';
  if (['perempuan', 'female', 'p', 'f'].includes(x)) return 'Perempuan';
  return '';
};
let detectedGender = null;
let profileData = null;

async function loadProfile() {
  if (PROFILE_URL) {
    try {
      const res = await fetch(PROFILE_URL, { headers: { 'Accept': 'application/json' } });
      if (res.ok) return await res.json();
      if (res.status === 401) { window.location.href = 'auth.php'; return null; }
    } catch (err) { console.error(err); }
    return null;
  }
  try { return JSON.parse(localStorage.getItem('supro_profil') || 'null'); } catch (err) { return null; }
}

function ensureOption(sel, value) {
  if (![...sel.options].some((o) => o.value === value)) {
    const o = document.createElement('option');
    o.value = value;
    o.textContent = FACULTY_LABELS[value] || value;
    sel.appendChild(o);
  }
}

// Isi & kunci maklumat peserta daripada profil, kemudian muat senarai sukan.
async function applyProfile() {
  const p = profileData;
  if (p && (p.fakulti || p.course_code || p.id_number || p.full_name)) {
    if (p.id_number) { $('id_number').value = p.id_number; $('id_number').readOnly = true; }
    if (p.full_name) { $('full_name').value = p.full_name; $('full_name').readOnly = true; }
    if (p.fakulti) {
      ensureOption($('fakulti'), p.fakulti);
      $('fakulti').value = p.fakulti;
      $('fakulti').disabled = true;
    }
    fillCourses();
    if (p.course_code) {
      ensureOption($('course_code'), p.course_code);
      $('course_code').value = p.course_code;
      $('course_code').disabled = true;
    }
  } else {
    fillCourses();
  }
  await loadSports();
}

async function init() {
  profileData = await loadProfile();
  detectedGender = normGender(USER_GENDER) || normGender(profileData && (profileData.gender || profileData.jantina));
  $('gender-missing').classList.toggle('d-none', !!detectedGender);
  await applyProfile();
}

const CAT = { Lelaki: 'Male', Perempuan: 'Female', Terbuka: 'Open' };
const label = (s) => s.nama_acara + (s.kategori !== 'Terbuka' ? ' (' + (CAT[s.kategori] || s.kategori) + ')' : '');
// Kuota acara ini bagi kursus yang dipilih:
//   undefined = kursus belum dipilih, null = admin belum tetapkan kuota, objek = {kuota, terpakai}
function getQuota(s) {
  if (s.kuota_kursus) {                       // data contoh: kuota ikut kursus
    const c = $('course_code').value;
    if (!c) return undefined;
    return s.kuota_kursus[c] || null;
  }
  return (s.kuota === null || s.kuota === undefined) ? null : { kuota: s.kuota, terpakai: s.terpakai || 0 };
}
const quotaLeft = (q) => q.kuota - q.terpakai;

function quotaText(s) {
  const q = getQuota(s);
  if (q === undefined) return 'Select your course';
  if (q === null) return 'Quota not set';
  return quotaLeft(q) <= 0 ? 'Full (' + q.terpakai + ' / ' + q.kuota + ')'
                           : 'Remaining ' + quotaLeft(q) + ' / ' + q.kuota;
}

const userGender = () => detectedGender || '';
// Sukan kategori Lelaki/Perempuan hanya untuk gender yang sepadan; Terbuka untuk semua.
const genderMismatch = (s) => {
  return s.kategori !== 'Terbuka' && s.kategori !== userGender();
};
const isDisabled = (s) => {
  const q = getQuota(s);
  return s.status !== 'Buka' || !q || quotaLeft(q) <= 0;
};
// Sukan yang masih boleh didaftar oleh peserta (ikut gender, status & kuota)
function remainingSports() {
  const g = userGender();
  return SPORTS.filter((s) => !isDisabled(s) && (s.kategori === 'Terbuka' || s.kategori === g));
}
function remainingText() {
  const list = remainingSports();
  if (!list.length) return 'No sports are currently available for you.';
  return 'Remaining sports available for you: ' +
    list.map((s) => label(s) + ' (' + quotaLeft(getQuota(s)) + ' left)').join(', ') + '.';
}

function renderGrid() {
  const grid = $('grid');
  grid.innerHTML = '';

  SPORTS.forEach((s) => {
    const isSelected = selected === s.id;
    const disabled = isDisabled(s);
    const mismatch = genderMismatch(s);
    const quota = quotaText(s);

    const col = document.createElement('div');
    col.className = 'col-sm-6 col-lg-4';
    col.innerHTML = `
      <label class="card sport-card h-100 ${isSelected ? 'selected' : ''} ${disabled ? 'disabled' : ''} ${mismatch ? 'mismatch' : ''}">
        <div class="card-body d-flex flex-column gap-2">
          <div class="d-flex justify-content-between align-items-start gap-2">
            <span class="fw-bold fs-5 s-name"></span>
            <input class="form-check-input" type="radio" name="sport" ${isSelected ? 'checked' : ''} ${disabled ? 'disabled' : ''}>
          </div>
          <span class="text-muted small s-status"></span>
          <div class="d-flex justify-content-between align-items-center small mt-auto">
            <span class="badge text-bg-light border s-tag"></span>
            <span class="s-quota"></span>
          </div>
        </div>
      </label>`;

    col.querySelector('.s-name').textContent = s.nama_acara;
    col.querySelector('.s-status').textContent = mismatch
      ? (userGender() ? 'Not for your gender (' + (CAT[s.kategori] || s.kategori) + ' only)' : 'Update your profile to join')
      : (s.status === 'Buka' ? 'Registration open' : 'Registration closed');
    col.querySelector('.s-tag').textContent = CAT[s.kategori] || s.kategori;
    col.querySelector('.s-quota').textContent = quota;
    col.querySelector('input').setAttribute('aria-label', 'Select ' + label(s));
    col.querySelector('input').addEventListener('change', (e) => {
      if (mismatch) {
        e.target.checked = false;
        $('sports-error').textContent = userGender()
          ? label(s) + ' is for ' + (CAT[s.kategori] || s.kategori) + ' participants only. ' + remainingText()
          : 'Your gender was not found in your profile. ' + remainingText();
        return;
      }
      choose(s.id);
    });
    grid.appendChild(col);
  });
}

function choose(id) {
  selected = id;
  $('sports-error').textContent = '';
  refresh();
}

function renderSummary() {
  const s = SPORTS.find((x) => x.id === selected);
  $('summary-name').textContent = s ? label(s) : '';
  $('summary-empty').classList.toggle('d-none', !!s);
}

function refresh() {
  const cur = SPORTS.find((x) => x.id === selected);
  if (cur && (isDisabled(cur) || genderMismatch(cur))) selected = null;
  renderGrid();
  renderSummary();
}

let firstLoad = true;
async function loadSports() {
  if (SPORTS_URL) {
    try {
      const res = await fetch(SPORTS_URL, { headers: { 'Accept': 'application/json' } });
      if (res.status === 401) { window.location.href = 'auth.php'; return; }
      if (!res.ok) throw new Error('HTTP ' + res.status);
      SPORTS = await res.json();
    } catch (err) {
      console.error(err);
      $('sports-error').textContent = 'Failed to load the sports list.';
    }
  }
  if (!SUBMIT_URL && firstLoad) {
    try {
      const saved = JSON.parse(localStorage.getItem('supro_sukan') || 'null');
      const e = saved && SPORTS.find((x) => x.id === saved.acara_sukan_id);
      if (e && !isDisabled(e) && !genderMismatch(e)) selected = e.id;
    } catch (err) {  }
  }
  firstLoad = false;
  refresh();
}

function validate() {
  const v = (id) => $(id).value.trim();
  const checks = [
    ['id_number',  !v('id_number')],
    ['full_name',  !v('full_name')],
    ['fakulti',    !v('fakulti')],
    ['course_code', !v('course_code')]
  ];
  let ok = true;
  checks.forEach(([id, bad]) => {
    $(id).classList.toggle('is-invalid', bad);
    if (bad) ok = false;
  });

  const chosenSport = SPORTS.find((x) => x.id === selected);
  if (!selected) {
    $('sports-error').textContent = 'Select one sport.';
    ok = false;
  } else if (genderMismatch(chosenSport)) {
    $('sports-error').textContent = label(chosenSport) + ' is not available for your profile. ' + remainingText();
    selected = null;
    refresh();
    ok = false;
  } else {
    $('sports-error').textContent = '';
  }

  $('confirm-error').textContent = $('confirm').checked ? '' : 'Please confirm your information.';
  if (!$('confirm').checked) ok = false;

  return ok;
}

function buildPayload() {
  return {
    id_number:  $('id_number').value.trim(),
    full_name:  $('full_name').value.trim(),
    fakulti:    $('fakulti').value,
    course_code: $('course_code').value,
    gender:     detectedGender || '',
    acara_sukan_id: selected
  };
}

function showMessage(type, text) {
  const el = $('msg');
  el.className = 'alert mt-3 mb-0 alert-' + type;
  el.textContent = text;
}

$('form').addEventListener('submit', async (e) => {
  e.preventDefault();
  $('msg').classList.add('d-none');
  if (!validate()) return;

  const btn = $('submit');
  btn.disabled = true;
  btn.textContent = 'Submitting…';

  try {
    if (SUBMIT_URL) {
      const res = await fetch(SUBMIT_URL, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(buildPayload())
      });
      if (!res.ok) {
        if (res.status === 401) { window.location.href = 'auth.php'; return; }
        let m = '';
        try { m = (await res.json()).error || ''; } catch (e2) { }
        const er = new Error(m || ('HTTP ' + res.status));
        er.userMessage = m;
        throw er;
      }
    }
    const chosen = SPORTS.find((x) => x.id === selected);
    try {
      localStorage.setItem('supro_sukan', JSON.stringify({
        acara_sukan_id: chosen.id, nama_acara: chosen.nama_acara,
        kategori: chosen.kategori, status_penyertaan: 'Berdaftar'
      }));
    } catch (e) {  }
    showMessage('success', 'Registration submitted successfully. Your sport is now shown in your profile.');
    selected = null;
    HTMLFormElement.prototype.reset.call($('form'));
    await applyProfile();
  } catch (err) {
    console.error(err);
    showMessage('danger', err.userMessage || 'Registration failed to submit. Check your internet connection and try again.');
    if (err.userMessage) loadSports();   // muat semula kuota terkini
  } finally {
    btn.disabled = false;
    btn.textContent = 'Submit registration';
  }
});

$('reset').addEventListener('click', () => {
  selected = null;
  $('sports-error').textContent = '';
  refresh();
});

init();
