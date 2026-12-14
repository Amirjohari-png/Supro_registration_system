(function () {
  const sidebar = document.getElementById('sidebar');
  const toggle = document.getElementById('sidebarToggle');
  if (!sidebar || !toggle) return;
  toggle.addEventListener('click', function () {
    const mobile = window.matchMedia('(max-width: 767.98px)').matches;
    sidebar.classList.toggle(mobile ? 'open' : 'collapsed');
  });
})();

const SUBMIT_URL = '';
const SPORTS_URL = '';
const USER_GENDER = '';

let SPORTS = [
  { id: 1, nama_acara: 'Badminton Perseorangan', kategori: 'Lelaki',     kuota_peserta: 16, status: 'Buka', left: null },
  { id: 2, nama_acara: 'Badminton Perseorangan', kategori: 'Perempuan',  kuota_peserta: 16, status: 'Buka', left: null },
  { id: 3, nama_acara: 'Futsal',                 kategori: 'Lelaki',     kuota_peserta: 32, status: 'Buka', left: null },
  { id: 4, nama_acara: 'Futsal',                 kategori: 'Perempuan',  kuota_peserta: 24, status: 'Buka', left: null },
  { id: 5, nama_acara: 'Bola Baling',            kategori: 'Lelaki',     kuota_peserta: 24, status: 'Buka', left: null },
  { id: 6, nama_acara: 'Bola Baling',            kategori: 'Perempuan',  kuota_peserta: 24, status: 'Buka', left: null },
  { id: 7, nama_acara: 'MLBB',                   kategori: 'Terbuka',    kuota_peserta: 32, status: 'Buka', left: null },
  { id: 8, nama_acara: 'PUBG',                   kategori: 'Terbuka',    kuota_peserta: 32, status: 'Buka', left: null }
];

let selected = null;
const $ = (id) => document.getElementById(id);

const label = (s) => s.nama_acara + (s.kategori !== 'Terbuka' ? ' (' + s.kategori + ')' : '');
const isDisabled = (s) =>
  s.status !== 'Buka' || s.left === 0 ||
  (USER_GENDER && s.kategori !== 'Terbuka' && s.kategori !== USER_GENDER);

function renderGrid() {
  const grid = $('grid');
  grid.innerHTML = '';

  SPORTS.forEach((s) => {
    const isSelected = selected === s.id;
    const disabled = isDisabled(s);
    let quota = 'Kuota: ' + s.kuota_peserta;
    if (s.left === 0) quota = 'Penuh';
    else if (s.left !== null) quota = 'Baki ' + s.left + ' / ' + s.kuota_peserta;

    const col = document.createElement('div');
    col.className = 'col-sm-6 col-lg-4';
    col.innerHTML = `
      <label class="card sport-card h-100 ${isSelected ? 'selected' : ''} ${disabled ? 'disabled' : ''}">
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
    col.querySelector('.s-status').textContent = s.status === 'Buka' ? 'Pendaftaran dibuka' : 'Pendaftaran ditutup';
    col.querySelector('.s-tag').textContent = s.kategori;
    col.querySelector('.s-quota').textContent = quota;
    col.querySelector('input').setAttribute('aria-label', 'Pilih ' + label(s));
    col.querySelector('input').addEventListener('change', () => choose(s.id));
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
  renderGrid();
  renderSummary();
}

async function loadSports() {
  if (SPORTS_URL) {
    try {
      const res = await fetch(SPORTS_URL, { headers: { 'Accept': 'application/json' } });
      if (!res.ok) throw new Error('HTTP ' + res.status);
      SPORTS = await res.json();
    } catch (err) {
      console.error(err);
      $('sports-error').textContent = 'Senarai sukan gagal dimuatkan.';
    }
  }
  if (!SUBMIT_URL) {
    try {
      const saved = JSON.parse(localStorage.getItem('supro_sukan') || 'null');
      const e = saved && SPORTS.find((x) => x.id === saved.acara_sukan_id);
      if (e && !isDisabled(e)) selected = e.id;
    } catch (err) {  }
  }
  refresh();
}

function validate() {
  const v = (id) => $(id).value.trim();
  const checks = [
    ['id_number',  !v('id_number')],
    ['full_name',  !v('full_name')]
  ];
  let ok = true;
  checks.forEach(([id, bad]) => {
    $(id).classList.toggle('is-invalid', bad);
    if (bad) ok = false;
  });

  $('sports-error').textContent = selected ? '' : 'Pilih satu sukan.';
  if (!selected) ok = false;

  $('confirm-error').textContent = $('confirm').checked ? '' : 'Sila sahkan maklumat anda.';
  if (!$('confirm').checked) ok = false;

  return ok;
}

function buildPayload() {
  return {
    id_number:  $('id_number').value.trim(),
    full_name:  $('full_name').value.trim(),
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
  btn.textContent = 'Menghantar…';

  try {
    if (SUBMIT_URL) {
      const res = await fetch(SUBMIT_URL, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(buildPayload())
      });
      if (!res.ok) throw new Error('HTTP ' + res.status);
    }
    const chosen = SPORTS.find((x) => x.id === selected);
    try {
      localStorage.setItem('supro_sukan', JSON.stringify({
        acara_sukan_id: chosen.id, nama_acara: chosen.nama_acara,
        kategori: chosen.kategori, status_penyertaan: 'Berdaftar'
      }));
    } catch (e) {  }
    showMessage('success', 'Pendaftaran berjaya dihantar. Sukan anda kini dipaparkan dalam profil.');
    selected = null;
    HTMLFormElement.prototype.reset.call($('form'));
    refresh();
  } catch (err) {
    console.error(err);
    showMessage('danger', 'Pendaftaran gagal dihantar. Semak sambungan internet dan cuba lagi.');
  } finally {
    btn.disabled = false;
    btn.textContent = 'Hantar pendaftaran';
  }
});

$('reset').addEventListener('click', () => {
  selected = null;
  $('sports-error').textContent = '';
  refresh();
});

loadSports();
