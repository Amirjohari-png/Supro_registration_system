(function () {
  const sidebar = document.getElementById('sidebar');
  const toggle = document.getElementById('sidebarToggle');
  if (!sidebar || !toggle) return;
  toggle.addEventListener('click', function () {
    const mobile = window.matchMedia('(max-width: 767.98px)').matches;
    sidebar.classList.toggle(mobile ? 'open' : 'collapsed');
  });
})();

const SPORT_URL    = '';
const WITHDRAW_URL = '';

const PROFILE_URL  = '';

const $ = (id) => document.getElementById(id);
const state = { sport: null, request: null, profile: null };

const label = (e) => e.nama_acara + (e.kategori && e.kategori !== 'Terbuka' ? ' (' + e.kategori + ')' : '');
const fmtDate = (v) => { const d = new Date(v); return isNaN(d) ? '—' : d.toLocaleDateString('ms-MY', { day: 'numeric', month: 'long', year: 'numeric' }); };

function fillProfile() {
  ['id_number', 'full_name'].forEach((id) => {
    const value = (state.profile && state.profile[id]) || '';
    if (value) $(id).value = value;
    $(id).readOnly = !!value;
  });
}

async function getJson(url) {
  const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
  if (res.status === 404) return null;
  if (!res.ok) throw new Error('HTTP ' + res.status);
  return res.json();
}
const demoGet = (k) => { try { return JSON.parse(localStorage.getItem(k) || 'null'); } catch (e) { return null; } };

async function load() {
  try {
    state.sport   = SPORT_URL    ? await getJson(SPORT_URL)    : demoGet('supro_sukan');
    state.request = WITHDRAW_URL ? await getJson(WITHDRAW_URL) : demoGet('supro_withdrawal');
    state.profile = PROFILE_URL  ? await getJson(PROFILE_URL)  : demoGet('supro_profil');
  } catch (err) {
    console.error(err);
    showNotice('danger', 'Data gagal dimuatkan. Cuba muat semula halaman.');
  }
  fillProfile();
  render();
}

const BADGE = {
  'Berdaftar':  ['text-bg-success',   'Berdaftar'],
  'Tarik Diri': ['text-bg-secondary', 'Tarik diri'],
  'Menunggu':   ['text-bg-warning',   'Menunggu kelulusan'],
  'Diluluskan': ['text-bg-success',   'Diluluskan'],
  'Ditolak':    ['text-bg-danger',    'Ditolak']
};
function setBadge(el, key) {
  const [cls, text] = BADGE[key];
  el.className = 'badge ' + cls;
  el.textContent = text;
}

function showNotice(type, html) {
  const el = $('notice');
  el.className = 'alert alert-' + type + ' mt-3 mb-0';
  el.textContent = '';
  if (typeof html === 'string') el.textContent = html;
  else el.append(...html);
}
function hideNotice() { $('notice').classList.add('d-none'); }

function render() {
  const sport = state.sport, req = state.request;
  const withdrawn = sport && sport.status_penyertaan === 'Tarik Diri';
  const pending = req && req.status === 'Menunggu';

  $('sportName').textContent = sport && sport.nama_acara ? label(sport) : 'Belum mendaftar sukan';
  if (!sport || !sport.nama_acara) $('sportBadge').className = 'd-none';
  else if (withdrawn) setBadge($('sportBadge'), 'Tarik Diri');
  else if (pending)   setBadge($('sportBadge'), 'Menunggu');
  else                setBadge($('sportBadge'), 'Berdaftar');

  hideNotice();
  if (!sport || !sport.nama_acara) {
    const a = Object.assign(document.createElement('a'), { href: 'pilih-sukan.html', textContent: 'Pilih sukan' });
    showNotice('info', ['Anda belum mendaftar sebarang sukan. ', a, ' dahulu.']);
  } else if (withdrawn) {
    showNotice('secondary', 'Anda telah menarik diri daripada sukan ini.');
  } else if (pending) {
    showNotice('warning', 'Permohonan anda sedang menunggu kelulusan urusetia.');
  }

  $('statusCard').classList.toggle('d-none', !req);
  if (req) {
    setBadge($('reqBadge'), req.status);
    $('reqMatric').textContent = req.id_number || '—';
    $('reqName').textContent = req.full_name || '—';
    $('reqDate').textContent = fmtDate(req.tarikh);
    $('reqReason').textContent = req.sebab || '—';
    $('reqDetails').textContent = req.butiran || '—';
    $('cancelRow').classList.toggle('d-none', !pending);
  }
}

$('details').addEventListener('input', () => { $('count').textContent = $('details').value.length; });

function validate() {
  const checks = [
    ['id_number', !$('id_number').value.trim()],
    ['full_name', !$('full_name').value.trim()],
    ['reason',  !$('reason').value],
    ['details', $('details').value.trim().length < 10]
  ];
  let ok = true;
  checks.forEach(([id, bad]) => { $(id).classList.toggle('is-invalid', bad); if (bad) ok = false; });
  $('confirm-error').textContent = $('confirm').checked ? '' : 'Sila sahkan bahawa anda faham.';
  if (!$('confirm').checked) ok = false;
  return ok;
}

function blockReason() {
  const sport = state.sport;
  if (!sport || !sport.nama_acara) return 'Anda belum mendaftar sukan. Daftar di halaman Pilih Sukan dahulu.';
  if (sport.status_penyertaan === 'Tarik Diri') return 'Anda telah menarik diri daripada sukan ini.';
  if (state.request && state.request.status === 'Menunggu') return 'Permohonan anda masih menunggu kelulusan urusetia.';
  return '';
}

function showMessage(id, type, text) {
  const el = $(id);
  el.className = 'alert mt-3 mb-0 alert-' + type;
  el.textContent = text;
}

function resetForm() {
  HTMLFormElement.prototype.reset.call($('form'));
  fillProfile();
  $('count').textContent = '0';
  ['id_number', 'full_name', 'reason', 'details'].forEach((id) => $(id).classList.remove('is-invalid'));
  $('confirm-error').textContent = '';
}

$('reset').addEventListener('click', () => { resetForm(); $('msg').classList.add('d-none'); });

$('form').addEventListener('submit', async (e) => {
  e.preventDefault();
  $('msg').classList.add('d-none');
  const blocked = blockReason();
  if (blocked) { showMessage('msg', 'warning', blocked); return; }
  if (!validate()) return;

  const payload = {
    id_number: $('id_number').value.trim(),
    full_name: $('full_name').value.trim(),
    sebab: $('reason').value,
    butiran: $('details').value.trim()
  };
  const btn = $('submit');
  btn.disabled = true;
  btn.textContent = 'Menghantar…';

  try {
    if (WITHDRAW_URL) {
      const res = await fetch(WITHDRAW_URL, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
      });
      if (!res.ok) throw new Error('HTTP ' + res.status);
      state.request = await getJson(WITHDRAW_URL);
    } else {
      state.request = { ...payload, tarikh: new Date().toISOString(), status: 'Menunggu' };
      try { localStorage.setItem('supro_withdrawal', JSON.stringify(state.request)); } catch (err) {  }
    }
    resetForm();
    render();
    showMessage('msg2', 'success', 'Permohonan berjaya dihantar. Sila tunggu keputusan urusetia.');
  } catch (err) {
    console.error(err);
    showMessage('msg', 'danger', 'Permohonan gagal dihantar. Semak sambungan internet dan cuba lagi.');
  } finally {
    btn.textContent = 'Hantar permohonan';
    btn.disabled = false;
  }
});

$('cancelReq').addEventListener('click', async () => {
  const btn = $('cancelReq');
  btn.disabled = true;
  try {
    if (WITHDRAW_URL) {
      const res = await fetch(WITHDRAW_URL, { method: 'DELETE', headers: { 'Accept': 'application/json' } });
      if (!res.ok) throw new Error('HTTP ' + res.status);
    } else {
      try { localStorage.removeItem('supro_withdrawal'); } catch (err) {  }
    }
    state.request = null;
    render();
    $('msg2').classList.add('d-none');
  } catch (err) {
    console.error(err);
    showMessage('msg2', 'danger', 'Permohonan gagal dibatalkan. Cuba lagi.');
  } finally {
    btn.disabled = false;
  }
});

load();
