<?php
require_once __DIR__ . '/db.php';
lib_db();
demo_head('Admin panel | UFQ Study library demo', 'Admin side of the library demo: review uploads and see download analytics.', '#b45309');
$admin = lib_is_admin();
?>
<meta name="csrf" content="<?= h(csrf_token()) ?>">
<?php demo_banner('library', 'Session auth · CSRF · moderation queue · SQL analytics'); ?>
<header class="topnav">
  <div class="wrap">
    <a class="brand" href="./"><span class="brand-mark">📖</span> UFQ Study <span class="badge gray">Admin</span></a>
    <nav><a href="./">Library</a><a href="admin.php" class="active">Admin panel</a><?php if ($admin): ?><a href="#" id="logout">Sign out</a><?php endif; ?></nav>
  </div>
</header>
<main class="wrap section" style="padding-top:28px">
<?php if (!$admin): ?>
  <div class="card" style="max-width:400px;margin:30px auto">
    <h2>Admin sign in</h2>
    <p class="small muted">Demo credentials: <code>admin</code> / <code>demo1234</code></p>
    <form id="login">
      <div class="field"><label>Username</label><input name="user" value="admin"></div>
      <div class="field"><label>Password</label><input name="pass" type="password" value="demo1234"></div>
      <button class="btn" style="width:100%">Sign in</button>
    </form>
  </div>
<?php else: ?>
  <div class="grid" style="grid-template-columns:1.4fr 1fr" id="g">
    <div class="card">
      <div class="row between"><h2 style="margin:0">Review queue</h2><span class="badge warn" id="pending-n">0</span></div>
      <div class="table-wrap"><table><thead><tr><th>Book</th><th>Faculty</th><th>Uploaded by</th><th></th></tr></thead><tbody id="pending"></tbody></table></div>
    </div>
    <div class="card">
      <h2>Downloads, last 14 days</h2>
      <div id="chart"></div>
    </div>
    <div class="card">
      <h2>Most downloaded</h2>
      <div id="top"></div>
    </div>
    <div class="card">
      <h2>By faculty</h2>
      <div id="fac"></div>
    </div>
  </div>
<?php endif; ?>
</main>
<style>
  .hrow { display: grid; grid-template-columns: 1fr 120px 50px; gap: 10px; align-items: center; font-size: 13px; margin: 7px 0; }
  .hrow .bar { height: 8px; background: var(--line); border-radius: 99px; overflow: hidden; } .hrow .bar i { display: block; height: 100%; }
  @media (max-width: 900px) { #g { grid-template-columns: 1fr !important; } }
</style>
<script src="app.js"></script>
<script>
const $ = s => document.querySelector(s);
$('#login')?.addEventListener('submit', async e => {
  e.preventDefault(); const f = new FormData(e.target);
  try { await api('api.php?action=login', { method: 'POST', body: { user: f.get('user'), pass: f.get('pass') } }); location.reload(); } catch (err) { toast(err.message); }
});
$('#logout')?.addEventListener('click', async e => { e.preventDefault(); await api('api.php?action=logout', { method: 'POST', body: {} }); location.reload(); });

function chart(rows) {
  const days = []; for (let i = 13; i >= 0; i--) { const d = new Date(); d.setDate(d.getDate() - i); days.push(d.toISOString().slice(0, 10)); }
  const map = Object.fromEntries(rows.map(r => [r.d, +r.n])), vals = days.map(d => map[d] || 0), max = Math.max(1, ...vals);
  const w = 360, h = 160, bw = w / vals.length;
  return `<svg viewBox="0 0 ${w} ${h + 22}" width="100%" role="img" aria-label="Downloads per day">
    ${vals.map((v, i) => `<rect x="${i * bw + 3}" y="${h - v / max * h}" width="${bw - 6}" height="${v / max * h}" rx="3" fill="var(--accent)"><title>${days[i]}: ${v}</title></rect>`).join('')}
    ${[0, 6, 13].map(i => `<text x="${i * bw + bw / 2}" y="${h + 16}" font-size="10" text-anchor="middle" fill="currentColor" opacity=".6">${days[i].slice(5)}</text>`).join('')}
  </svg>`;
}
async function load() {
  const d = await api('api.php?action=admin');
  $('#pending-n').textContent = d.pending.length;
  $('#pending').innerHTML = d.pending.map(b => `<tr><td><strong>${esc(b.title)}</strong><div class="small muted">${esc(b.course_code)} · ${b.pages} pages · ${esc(b.author)}</div></td>
    <td class="small">${esc(b.faculty)}</td><td class="small">${esc(b.uploader)}<div class="muted">${b.created_at.slice(0, 16)}</div></td>
    <td class="row" style="flex-wrap:nowrap"><button class="btn sm ok" data-id="${b.id}" data-d="approve">Approve</button><button class="btn sm ghost" data-id="${b.id}" data-d="reject">Reject</button></td></tr>`).join('')
    || '<tr><td colspan="4" class="empty">Queue is empty. Upload a PDF on the public page to see it here.</td></tr>';
  $('#chart').innerHTML = chart(d.daily);
  const tmax = Math.max(...d.top.map(t => t.downloads));
  $('#top').innerHTML = d.top.map(t => `<div class="hrow"><span>${esc(t.title)}</span><div class="bar"><i style="width:${t.downloads / tmax * 100}%;background:var(--accent)"></i></div><span class="muted">${t.downloads}</span></div>`).join('');
  const fmax = Math.max(...d.by_faculty.map(t => t.n));
  $('#fac').innerHTML = d.by_faculty.map(t => `<div class="hrow"><span>${esc(t.name)}</span><div class="bar"><i style="width:${t.n / fmax * 100}%;background:${t.color}"></i></div><span class="muted">${t.n}</span></div>`).join('');
}
if ($('#pending')) {
  load();
  document.addEventListener('click', async e => {
    const b = e.target.closest('[data-d]'); if (!b) return;
    const r = await api('api.php?action=review', { method: 'POST', body: { id: +b.dataset.id, decision: b.dataset.d } });
    toast(`Book ${r.status}.`); load();
  });
}
</script>
<?php demo_foot(); ?>
