(function () {
  const sidebar = document.getElementById('sidebar');
  const toggle = document.getElementById('sidebarToggle');
  if (!sidebar || !toggle) return;
  toggle.addEventListener('click', function () {
    const mobile = window.matchMedia('(max-width: 767.98px)').matches;
    sidebar.classList.toggle(mobile ? 'open' : 'collapsed');
  });
})();

const API_URL = '';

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
    f.value = v === null || v === undefined ? '' : v;
  });
}

function renderHero() {
  const name = val('full_name');
  const initials = name.split(/\s+/).filter(Boolean).slice(0, 2).map((w) => w[0]).join('').toUpperCase();
  const sel = $('sport').selectedOptions[0];
  const sport = sel && $('sport').value ? sel.textContent : '', jersey = val('jersey');
  $('heroName').textContent = name || 'Peserta baharu';
  $('heroAvatar').textContent = initials || '?';
  $('heroJersey').textContent = jersey;
  const meta = [sport, jersey !== '' ? 'No. jersi ' + jersey : ''].filter(Boolean).join(' · ');
  $('heroMeta').textContent = meta || (hasProfile ? '' : 'Lengkapkan maklumat anda di bawah.');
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
  $('saveText').textContent = hasProfile ? 'Simpan' : 'Daftar';
  $('badgeEditingText').textContent = hasProfile ? 'Mod edit' : 'Pendaftaran baharu';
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
    ['program_code', !val('program_code')],
    ['semester',     !num('semester', 1, 14)],
    ['jersey',       val('jersey') !== '' && !num('jersey', 0, 99)]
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
  setEditing(false);
  renderHero();
});

form.addEventListener('submit', async (e) => {
  e.preventDefault();
  if (!form.classList.contains('editing')) return;
  if (!validate()) {
    showMessage('danger', 'Sila semak medan yang bertanda merah.');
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
      if (!res.ok) throw new Error('HTTP ' + res.status);
    }
    if (!API_URL) {
      try { localStorage.setItem('supro_profil', JSON.stringify(data)); } catch (err) {  }
    }
    saveSportDemo();
    const firstTime = !hasProfile;
    hasProfile = true;
    snap();
    renderHero();
    setEditing(false);
    showMessage('success', firstTime ? 'Pendaftaran berjaya. Maklumat anda telah disimpan.' : 'Profil berjaya dikemas kini.');
  } catch (err) {
    console.error(err);
    showMessage('danger', 'Maklumat gagal disimpan. Semak sambungan internet dan cuba lagi.');
  } finally {
    btn.disabled = false;
  }
});

const SPORTS_URL = '';
const SPORT_URL  = '';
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

const sportLabel = (e) => e.nama_acara + (e.kategori !== 'Terbuka' ? ' (' + e.kategori + ')' : '');

function buildSportOptions() {
  const sel = $('sport');
  sel.innerHTML = '';
  const first = document.createElement('option');
  first.value = ''; first.textContent = 'Pilih sukan';
  sel.appendChild(first);
  SPORTS.forEach((e) => {
    const o = document.createElement('option');
    o.value = String(e.id);
    o.textContent = sportLabel(e) + (e.status === 'Buka' ? '' : ' — Ditutup');
    o.disabled = e.status !== 'Buka';
    sel.appendChild(o);
  });
}

async function loadSport() {
  if (SPORTS_URL) {
    try {
      const res = await fetch(SPORTS_URL, { headers: { 'Accept': 'application/json' } });
      if (!res.ok) throw new Error('HTTP ' + res.status);
      SPORTS = await res.json();
    } catch (err) { console.error(err); }
  }
  buildSportOptions();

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
  $('sport').value = active ? String(d.acara_sukan_id) : '';
  snap();
  renderHero();
}

function saveSportDemo() {
  if (SPORT_URL) return;
  try {
    const e = SPORTS.find((x) => String(x.id) === $('sport').value);
    if (e) localStorage.setItem('supro_sukan', JSON.stringify({
      acara_sukan_id: e.id, nama_acara: e.nama_acara, kategori: e.kategori, status_penyertaan: 'Berdaftar'
    }));
    else localStorage.removeItem('supro_sukan');
  } catch (err) {  }
}

async function loadProfile() {
  let data = null;
  if (!API_URL) {
    try { data = JSON.parse(localStorage.getItem('supro_profil') || 'null'); } catch (err) {  }
  } else {
    try {
      const res = await fetch(API_URL, { headers: { 'Accept': 'application/json' } });
      if (res.ok) data = await res.json();
      else if (res.status !== 404) throw new Error('HTTP ' + res.status);
    } catch (err) {
      console.error(err);
      showMessage('danger', 'Profil gagal dimuatkan. Cuba muat semula halaman.');
    }
  }

  if (data && Object.keys(data).length) {
    hasProfile = true;
    verified = data.verified === true;
    fill(data);
    snap();
    renderHero();
    setEditing(false);
  } else {
    hasProfile = false;
    renderHero();
    setEditing(true);
    if (!$('msg').textContent) showMessage('info', 'Anda belum mendaftar. Sila lengkapkan maklumat di bawah.');
  }
}

loadProfile().then(loadSport);
