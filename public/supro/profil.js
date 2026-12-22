(function () {
  const sidebar = document.getElementById('sidebar');
  const toggle = document.getElementById('sidebarToggle');
  if (!sidebar || !toggle) return;
  toggle.addEventListener('click', function () {
    const mobile = window.matchMedia('(max-width: 767.98px)').matches;
    sidebar.classList.toggle(mobile ? 'open' : 'collapsed');
  });
})();

const API_URL = 'api/profile.php';

const $ = (id) => document.getElementById(id);
const form = $('profileForm');
const fields = [...form.querySelectorAll('.pf')];
let snapshot = {};
let hasProfile = false;
let verified = false;

const val = (id) => $(id).value.trim();

function snap() {
  fields.forEach((f) => (snapshot[f.id] = f.value));
}

function fill(data) {
  fields.forEach((f) => {
    const v = data[f.name];
    if (f.tagName === 'SELECT' && v && ![...f.options].some((o) => o.value === v)) {
      const o = document.createElement('option');
      o.value = v; o.textContent = v;
      f.appendChild(o);
    }
    f.value = v === null || v === undefined ? '' : v;
  });
  fillCourses(data.program_code || data.course_code || '');
}

// Senarai kod program ikut fakulti (sama seperti halaman Sport Registration)
const FACULTIES = {
  'Fakulti Sains Maklumat': ['SI260', 'SI261', 'SI262', 'SI263'],
  'Fakulti Filem, Teater dan Animasi': ['FF232', 'FF235', 'FF238', 'FF240']
};

function fillCourses(keep) {
  const sel = $('program_code');
  const courses = FACULTIES[$('fakulti').value] || [];
  sel.innerHTML = '';
  const first = document.createElement('option');
  first.value = '';
  first.textContent = courses.length ? 'Select program code' : 'Select a faculty first';
  sel.appendChild(first);
  courses.forEach((c) => {
    const o = document.createElement('option');
    o.value = c; o.textContent = c;
    sel.appendChild(o);
  });
  // Kekalkan kod sedia ada walaupun tiada dalam senarai
  if (keep && !courses.includes(keep)) {
    const o = document.createElement('option');
    o.value = keep; o.textContent = keep;
    sel.appendChild(o);
  }
  sel.value = keep || '';
  sel.classList.remove('is-invalid');
}

$('fakulti').addEventListener('change', () => fillCourses(''));

function renderHero() {
  const name = val('full_name');
  const initials = name.split(/\s+/).filter(Boolean).slice(0, 2).map((w) => w[0]).join('').toUpperCase();
  $('heroName').textContent = name || 'New participant';
  $('heroAvatar').textContent = initials || '?';
  const meta = currentSport ? sportLabel(currentSport) : '';
  $('heroMeta').textContent = meta || (hasProfile ? '' : 'Complete your details below.');
}

function setEditing(on) {
  form.classList.toggle('editing', on);
  fields.forEach((f) => {
    if (f.tagName !== 'SELECT') f.readOnly = !on;
    f.tabIndex = on ? 0 : -1;
  });
  $('editBtn').classList.toggle('d-none', on || !hasProfile);
  $('saveBtn').classList.toggle('d-none', !on);
  $('cancelBtn').classList.toggle('d-none', !on || !hasProfile);
  $('saveText').textContent = hasProfile ? 'Save' : 'Register';
  $('badgeEditingText').textContent = hasProfile ? 'Edit mode' : 'New registration';
  $('badgeEditing').classList.toggle('d-none', !on);
  $('badgeVerified').classList.toggle('d-none', on || !hasProfile || !verified);
  $('badgeNew').classList.add('d-none');
  if (on) $('full_name').focus();
}

function showMessage(type, text) {
  const el = $('msg');
  el.className = 'alert alert-' + type;
  el.textContent = text;
  clearTimeout(showMessage.t);
  if (type === 'success') showMessage.t = setTimeout(() => el.classList.add('d-none'), 4000);
}

function validate() {
  const num = (id, min, max) => { const n = Number($(id).value); return $(id).value !== '' && Number.isInteger(n) && n >= min && n <= max; };
  const checks = [
    ['full_name',    !val('full_name')],
    ['id_number',    !val('id_number')],
    ['gender',       !val('gender')],
    ['email',        !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(val('email'))],
    ['phone',        !/^[0-9+\-\s]{9,15}$/.test(val('phone'))],
    ['fakulti',      !val('fakulti')],
    ['program_code', !val('program_code')],
    ['semester',     !num('semester', 1, 14)]
  ];
  let ok = true;
  checks.forEach(([id, bad]) => {
    $(id).classList.toggle('is-invalid', bad);
    if (bad) ok = false;
  });
  return ok;
}

$('editBtn').addEventListener('click', () => {
  snap();
  $('msg').classList.add('d-none');
  setEditing(true);
});

$('cancelBtn').addEventListener('click', () => {
  fields.forEach((f) => { f.value = snapshot[f.id]; f.classList.remove('is-invalid'); });
  fillCourses(snapshot.program_code);
  setEditing(false);
  renderHero();
});

form.addEventListener('submit', async (e) => {
  e.preventDefault();
  if (!form.classList.contains('editing')) return;
  if (!validate()) {
    showMessage('danger', 'Please check the fields marked in red.');
    return;
  }

  const data = Object.fromEntries(fields.map((f) => [f.name, f.value.trim()]));
  const btn = $('saveBtn');
  btn.disabled = true;

  try {
    if (API_URL) {
      const res = await fetch(API_URL, {
        method: hasProfile ? 'PUT' : 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(data)
      });
      if (res.status === 401) { window.location.href = 'auth.php'; return; }
      if (!res.ok) {
        let m = '';
        try { m = (await res.json()).error || ''; } catch (e2) { }
        const er = new Error(m || ('HTTP ' + res.status));
        er.userMessage = m;
        throw er;
      }
    }
    if (!API_URL) {
      try { localStorage.setItem('supro_profil', JSON.stringify(data)); } catch (err) {  }
    }
    const firstTime = !hasProfile;
    hasProfile = true;
    snap();
    renderHero();
    setEditing(false);
    showMessage('success', firstTime ? 'Registration successful. Your details have been saved.' : 'Profile updated successfully.');
  } catch (err) {
    console.error(err);
    showMessage('danger', err.userMessage || 'Failed to save your details. Check your internet connection and try again.');
  } finally {
    btn.disabled = false;
  }
});

const SPORTS_URL = 'api/sports.php';
const SPORT_URL  = 'api/my-sport.php';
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

let currentSport = null;

const CAT_EN = { Lelaki: 'Male', Perempuan: 'Female', Terbuka: 'Open' };
const catEn = (k) => CAT_EN[k] || k;
const sportLabel = (e) => e.nama_acara + (e.kategori !== 'Terbuka' ? ' (' + catEn(e.kategori) + ')' : '');

function renderSport() {
  const box = $('sportDisplay');
  box.textContent = '';
  if (currentSport) {
    const name = document.createElement('span');
    name.className = 'fw-semibold';
    name.textContent = currentSport.nama_acara;

    const badge = document.createElement('span');
    badge.className = 'badge text-bg-light border';
    badge.textContent = catEn(currentSport.kategori);

    const link = document.createElement('a');
    link.href = 'pilih-sukan.html';
    link.className = 'small ms-1';
    link.textContent = 'Change sport';

    box.append(name, badge, link);
  } else {
    const none = document.createElement('span');
    none.className = 'text-muted';
    none.textContent = 'No sport selected';

    const link = document.createElement('a');
    link.href = 'pilih-sukan.html';
    link.className = 'btn btn-sm btn-pitch py-0';
    link.textContent = 'Choose a sport';

    box.append(none, link);
  }
  renderHero();
}

// Baca sukan yang dipilih di halaman Sport Registration
async function loadSport() {
  if (SPORTS_URL) {
    try {
      const res = await fetch(SPORTS_URL, { headers: { 'Accept': 'application/json' } });
      if (!res.ok) throw new Error('HTTP ' + res.status);
      SPORTS = await res.json();
    } catch (err) { console.error(err); }
  }

  let d = null;
  try {
    if (SPORT_URL) {
      const res = await fetch(SPORT_URL, { headers: { 'Accept': 'application/json' } });
      if (res.ok) d = await res.json();
      else if (res.status !== 404) throw new Error('HTTP ' + res.status);
    } else {
      d = JSON.parse(localStorage.getItem('supro_sukan') || 'null');
    }
  } catch (err) { console.error(err); }

  const active = d && d.acara_sukan_id && d.status_penyertaan !== 'Tarik Diri';
  currentSport = active
    ? (SPORTS.find((x) => String(x.id) === String(d.acara_sukan_id)) || d)
    : null;
  renderSport();
}

// Kemas kini bila pengguna kembali dari halaman lain atau tab lain
window.addEventListener('pageshow', (e) => { if (e.persisted) loadSport(); });
window.addEventListener('storage', (e) => { if (e.key === 'supro_sukan') loadSport(); });

async function loadProfile() {
  let data = null;
  if (!API_URL) {
    try { data = JSON.parse(localStorage.getItem('supro_profil') || 'null'); } catch (err) {  }
  } else {
    try {
      const res = await fetch(API_URL, { headers: { 'Accept': 'application/json' } });
      if (res.ok) data = await res.json();
      else if (res.status === 401) { window.location.href = 'auth.php'; return; }
      else if (res.status !== 404) throw new Error('HTTP ' + res.status);
    } catch (err) {
      console.error(err);
      showMessage('danger', 'Failed to load your profile. Please refresh the page.');
    }
  }

  if (data && Object.keys(data).length) {
    hasProfile = data.has_profile !== false;   // false = akaun ada tetapi belum isi profil
    verified = data.verified === true;
    fill(data);
    snap();
    renderHero();
    setEditing(!hasProfile);
    if (!hasProfile) showMessage('info', 'Please complete your details below to finish your profile.');
  } else {
    hasProfile = false;
    renderHero();
    setEditing(true);
    if (!$('msg').textContent) showMessage('info', 'You have not registered yet. Please complete your details below.');
  }
}

loadProfile().then(loadSport);
