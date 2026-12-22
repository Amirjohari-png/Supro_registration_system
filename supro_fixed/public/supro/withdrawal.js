(function () {
  const sidebar = document.getElementById('sidebar');
  const toggle = document.getElementById('sidebarToggle');
  if (!sidebar || !toggle) return;
  toggle.addEventListener('click', function () {
    const mobile = window.matchMedia('(max-width: 767.98px)').matches;
    sidebar.classList.toggle(mobile ? 'open' : 'collapsed');
  });
})();

// SPORT_URL: GET the participant's current registration -> { acara_sukan_id, nama_acara, kategori } (404 if none)
// WITHDRAW_URL: DELETE -> removes the participant's row from the pilih_sukan table (no form, no approval)
const SPORT_URL    = 'api/my-sport.php';
const WITHDRAW_URL = 'api/my-sport.php';

const $ = (id) => document.getElementById(id);
const state = { sport: null };

const CAT = { Lelaki: 'Male', Perempuan: 'Female', Terbuka: 'Open' };
const label = (e) => e.nama_acara + (e.kategori && e.kategori !== 'Terbuka' ? ' (' + (CAT[e.kategori] || e.kategori) + ')' : '');

async function getJson(url) {
  const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
  if (res.status === 404) return null;
  if (res.status === 401) { window.location.href = 'auth.php'; return null; }
  if (!res.ok) throw new Error('HTTP ' + res.status);
  return res.json();
}
const demoGet = (k) => { try { return JSON.parse(localStorage.getItem(k) || 'null'); } catch (e) { return null; } };

function showNotice(type, content) {
  const el = $('notice');
  el.className = 'alert alert-' + type + ' mt-3 mb-0';
  el.textContent = '';
  if (typeof content === 'string') el.textContent = content;
  else el.append(...content);
}
function showMessage(type, content) {
  const el = $('msg');
  el.className = 'alert mt-3 mb-0 alert-' + type;
  el.textContent = '';
  if (typeof content === 'string') el.textContent = content;
  else el.append(...content);
}
const pilihLink = (text) => Object.assign(document.createElement('a'), { href: 'pilih-sukan.html', textContent: text });

const registered = () => !!(state.sport && state.sport.nama_acara && state.sport.status_penyertaan !== 'Tarik Diri');

function render() {
  const has = registered();
  $('sportName').textContent = has ? label(state.sport) : 'No sport registered';
  const badge = $('sportBadge');
  badge.className = has ? 'badge text-bg-success' : 'd-none';
  badge.textContent = has ? 'Registered' : '';
  $('withdrawRow').classList.toggle('d-none', !has);
  $('confirmSport').textContent = has ? label(state.sport) : '';

  if (has) $('notice').classList.add('d-none');
  else showNotice('info', ['You have not registered for any sport. ', pilihLink('Select a sport'), ' first.']);
}

async function load() {
  try {
    state.sport = SPORT_URL ? await getJson(SPORT_URL) : demoGet('supro_sukan');
  } catch (err) {
    console.error(err);
    showMessage('danger', 'Failed to load your data. Please refresh the page.');
  }
  render();
}

$('confirmWithdraw').addEventListener('click', async () => {
  if (!registered()) return;
  const btn = $('confirmWithdraw');
  const name = label(state.sport);
  btn.disabled = true;
  btn.textContent = 'Processing…';
  try {
    if (WITHDRAW_URL) {
      const res = await fetch(WITHDRAW_URL, { method: 'DELETE', headers: { 'Accept': 'application/json' } });
      if (res.status === 401) { window.location.href = 'auth.php'; return; }
      if (!res.ok && res.status !== 404) throw new Error('HTTP ' + res.status);
    } else {
      try { localStorage.removeItem('supro_sukan'); } catch (err) { }
    }
    state.sport = null;
    bootstrap.Modal.getInstance($('confirmModal')).hide();
    render();
    $('notice').classList.add('d-none');
    showMessage('success', ['You have withdrawn from ' + name + '. You can ', pilihLink('register for another sport'), ' if you wish.']);
  } catch (err) {
    console.error(err);
    bootstrap.Modal.getInstance($('confirmModal')).hide();
    showMessage('danger', 'Withdrawal failed. Check your internet connection and try again.');
  } finally {
    btn.disabled = false;
    btn.textContent = 'Yes, withdraw';
  }
});

load();
