const API_URL = window.PARTICIPANT_API_URL || 'participant_api.php';
const POLL_MS = 15000;

const CAT_ORDER = ['Lelaki', 'Perempuan', 'Terbuka'];
const $ = (id) => document.getElementById(id);

function emptyData() {
  const E = (id, nama_acara, kategori, kuota_peserta) => ({ id, nama_acara, kategori, kuota_peserta, peserta: [] });
  return [
    E(1, 'Badminton Perseorangan', 'Lelaki', 16),
    E(2, 'Badminton Perseorangan', 'Perempuan', 16),
    E(3, 'Futsal', 'Lelaki', 32),
    E(4, 'Futsal', 'Perempuan', 24),
    E(5, 'Bola Baling', 'Lelaki', 24),
    E(6, 'Bola Baling', 'Perempuan', 24),
    E(7, 'MLBB', 'Terbuka', 32),
    E(8, 'PUBG', 'Terbuka', 32)
  ];
}

async function fetchData() {
  if (!API_URL) return emptyData();
  const res = await fetch(API_URL, { headers: { 'Accept': 'application/json' }, cache: 'no-store' });
  if (!res.ok) throw new Error('HTTP ' + res.status);
  return res.json();
}

let EVENTS = [];
let filters = { sport: 'all', cat: 'all' };
let seen = null;
let lastJson = '';
let query = '';

const key = (e, p) => e.id + '|' + p.nama + '|' + (p.kod_program || '');

function sportNames() { return [...new Set(EVENTS.map((e) => e.nama_acara))]; }

function renderPills() {
  const sp = $('sportPills');
  sp.innerHTML = '';
  [['all', 'Semua sukan'], ...sportNames().map((n) => [n, n])].forEach(([v, t]) => sp.appendChild(pill(v, t, 'sport')));
  const cp = $('catPills');
  cp.innerHTML = '';
  [['all', 'Semua kategori'], ...CAT_ORDER.map((c) => [c, c])].forEach(([v, t]) => cp.appendChild(pill(v, t, 'cat')));
}
function pill(value, text, group) {
  const b = document.createElement('button');
  b.type = 'button';
  b.className = 'pp-pill' + (filters[group] === value ? ' active' : '');
  b.textContent = text;
  b.addEventListener('click', () => { filters[group] = value; renderPills(); render(); });
  return b;
}

function render() {
  const root = $('sports');
  root.innerHTML = '';
  let shownSports = 0;

  sportNames().forEach((name) => {
    if (filters.sport !== 'all' && filters.sport !== name) return;
    const evs = EVENTS.filter((e) => e.nama_acara === name && (filters.cat === 'all' || e.kategori === filters.cat))
                      .sort((a, b) => CAT_ORDER.indexOf(a.kategori) - CAT_ORDER.indexOf(b.kategori));
    if (!evs.length) return;

    const cards = evs.map((e) => {
      const people = (e.peserta || []).filter((p) => (p.nama + ' ' + (p.kod_program || '')).toLowerCase().includes(query));
      return { e, people };
    }).filter((c) => !query || c.people.length);
    if (!cards.length) return;

    const total = evs.reduce((n, e) => n + (e.peserta || []).length, 0);
    shownSports++;

    const sec = document.createElement('section');
    sec.className = 'pp-sport';
    const head = document.createElement('div');
    head.className = 'pp-sport-head';
    const h = document.createElement('h2'); h.textContent = name;
    const tot = document.createElement('span'); tot.className = 'pp-total'; tot.textContent = total + ' peserta';
    head.append(h, tot);
    const grid = document.createElement('div');
    grid.className = 'pp-cats';

    cards.forEach(({ e, people }) => {
      const all = (e.peserta || []).length;
      const pct = e.kuota_peserta ? Math.min(100, Math.round(all / e.kuota_peserta * 100)) : 0;

      const cat = document.createElement('div'); cat.className = 'pp-cat';
      const top = document.createElement('div'); top.className = 'pp-cat-top';
      const cn = document.createElement('span'); cn.className = 'pp-cat-name'; cn.textContent = e.kategori;
      const qt = document.createElement('span'); qt.className = 'pp-quota';
      qt.textContent = all + ' / ' + e.kuota_peserta + (all >= e.kuota_peserta ? ' · Penuh' : '');
      top.append(cn, qt);
      const bar = document.createElement('div'); bar.className = 'pp-bar' + (all >= e.kuota_peserta ? ' full' : '');
      const fill = document.createElement('span'); fill.style.width = pct + '%'; bar.appendChild(fill);
      cat.append(top, bar);

      if (!people.length) {
        const em = document.createElement('div'); em.className = 'pp-empty';
        em.textContent = 'Belum ada peserta berdaftar.';
        cat.appendChild(em);
      } else {
        const ul = document.createElement('ul'); ul.className = 'pp-list';
        people.forEach((p, i) => {
          const li = document.createElement('li');
          if (seen && !seen.has(key(e, p))) li.className = 'pp-new';
          const no = document.createElement('span'); no.className = 'pp-no'; no.textContent = i + 1 + '.';
          const nm = document.createElement('span'); nm.className = 'pp-name'; nm.textContent = p.nama;
          li.append(no, nm);
          if (p.kod_program) { const pr = document.createElement('span'); pr.className = 'pp-prog'; pr.textContent = p.kod_program; li.appendChild(pr); }
          ul.appendChild(li);
        });
        cat.appendChild(ul);
      }
      grid.appendChild(cat);
    });

    sec.append(head, grid);
    root.appendChild(sec);
  });

  if (!shownSports) {
    const d = document.createElement('div'); d.className = 'pp-state';
    d.textContent = query ? 'Tiada peserta sepadan dengan carian.' : 'Tiada data untuk dipaparkan.';
    root.appendChild(d);
  }
  $('summary').textContent = 'Jumlah peserta berdaftar: ' + EVENTS.reduce((n, e) => n + (e.peserta || []).length, 0);
}

function setLive(ok, note) {
  $('liveDot').classList.toggle('off', !ok);
  const t = new Date().toLocaleTimeString('ms-MY', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
  $('liveText').textContent = ok
    ? 'Dikemas kini ' + t + (note ? ' · ' + note : '') + ' · semakan automatik setiap ' + POLL_MS / 1000 + ' saat'
    : 'Sambungan terputus (cuba semula secara automatik) · data terakhir ' + t;
}

const countAll = (list) => list.reduce((n, e) => n + (e.peserta || []).length, 0);

async function refresh(manual) {
  const btn = $('refreshBtn');
  if (manual) { btn.disabled = true; btn.textContent = 'Menyemak…'; $('liveText').textContent = 'Menyemak data terkini…'; }
  try {
    const data = await fetchData();
    const json = JSON.stringify(data);
    let note = '';
    if (json !== lastJson) {
      const before = lastJson ? countAll(EVENTS) : null;
      seen = lastJson ? new Set(EVENTS.flatMap((e) => (e.peserta || []).map((p) => key(e, p)))) : null;
      EVENTS = data;
      lastJson = json;
      renderPills();
      render();
      if (seen) setTimeout(() => { seen = null; }, 6000);
      if (before !== null) {
        const diff = countAll(data) - before;
        note = diff > 0 ? diff + ' peserta baharu' : diff < 0 ? Math.abs(diff) + ' peserta ditarik keluar' : 'senarai dikemas kini';
      }
    } else if (manual) {
      note = 'tiada peserta baharu';
    }
    setLive(true, note);
  } catch (err) {
    console.error(err);
    setLive(false);
    if (!lastJson) $('sports').innerHTML = '<div class="pp-state">Senarai peserta gagal dimuatkan.</div>';
  } finally {
    if (manual) setTimeout(() => { btn.disabled = false; btn.textContent = 'Muat semula'; }, 600);
  }
}

$('refreshBtn').addEventListener('click', () => refresh(true));
document.addEventListener('visibilitychange', () => { if (!document.hidden) refresh(); });
setInterval(() => { if (!document.hidden) refresh(); }, POLL_MS);

function search() {
  query = $('searchInput').value.trim().toLowerCase();
  render();
}
$('searchInput').addEventListener('input', search);
$('searchForm').addEventListener('submit', (e) => { e.preventDefault(); search(); });

refresh();