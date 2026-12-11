<?php
require_once __DIR__ . '/db.php';
lib_db();
demo_head('UFQ Study library (demo) | Search, upload and download course books', 'Live demo of a university book library: instant search by course code, PDF upload with validation and admin review, download counters. Built by Ahmad Nueirat.', '#b45309');
?>
<meta name="csrf" content="<?= h(csrf_token()) ?>">
<?php demo_banner('library', 'PHP 8 · SQLite · PDF validation (finfo + magic bytes) · on-the-fly PDF · Admin review'); ?>
<header class="topnav">
  <div class="wrap">
    <a class="brand" href="./"><span class="brand-mark">📖</span> UFQ Study</a>
    <nav><a href="./" class="active">Library</a><a href="#" id="open-upload">Upload a book</a><a href="admin.php">Admin panel</a></nav>
  </div>
</header>

<section class="lib-hero">
  <div class="wrap">
    <h1>Every course book, one search away</h1>
    <p>Students search by title, author or course code, download instantly, and share their own notes after an admin approves them. The original served 1,500+ students; this copy runs on fictional data.</p>
    <div class="searchbar card"><input id="q" type="search" placeholder="Try “CS 211”, “calculus” or “Haddad”" autocomplete="off" aria-label="Search books"><select id="sort" style="width:auto" aria-label="Sort"><option value="popular">Most downloaded</option><option value="new">Newest</option><option value="title">A to Z</option></select></div>
    <div class="row" style="margin-top:14px" id="stats"></div>
  </div>
</section>

<main class="wrap section">
  <div class="row" id="faculties" style="margin-bottom:16px"></div>
  <div class="grid grid-3" id="books"></div>
  <div class="row" style="justify-content:center;margin-top:18px" id="pager"></div>
</main>

<dialog id="upload-dlg">
  <form class="dialog-body" id="upload" enctype="multipart/form-data" novalidate>
    <div class="row between"><h2 style="margin:0">Upload a book</h2><button type="button" class="btn ghost sm" onclick="this.closest('dialog').close()">✕</button></div>
    <p class="small muted">PDF only, up to 5 MB. The server checks the real file type, counts the pages, then queues it for review. In this demo the file itself is discarded after the check.</p>
    <input type="hidden" name="_token" value="<?= h(csrf_token()) ?>">
    <div class="field"><label>Title</label><input name="title" maxlength="90" placeholder="e.g. Data Structures Final Review"></div>
    <div class="grid" style="grid-template-columns:1fr 1fr;gap:10px">
      <div class="field"><label>Author</label><input name="author" maxlength="60"></div>
      <div class="field"><label>Course code</label><input name="course_code" placeholder="CS 211"></div>
    </div>
    <div class="field"><label>Faculty</label><select name="faculty_id" id="up-fac"></select></div>
    <div class="field"><label>PDF file</label><input type="file" name="file" accept="application/pdf"></div>
    <button class="btn" style="width:100%">Upload for review</button>
  </form>
</dialog>

<style>
  .lib-hero { background: linear-gradient(135deg, #78350f, #b45309 55%, #1c1917); color: #fff; padding: 44px 0 56px; }
  .lib-hero p { color: #fde7c7; max-width: 680px; }
  .lib-hero .badge { background: rgba(255,255,255,.14); color: #fff; }
  .searchbar { display: flex; gap: 8px; padding: 8px; max-width: 720px; }
  .searchbar input { border: 0; font-size: 16px; }
  .chip { border: 1px solid var(--line); background: var(--card); color: var(--ink); padding: 6px 12px; border-radius: 999px; cursor: pointer; font: inherit; font-size: 13px; }
  .chip.on { background: var(--accent); border-color: var(--accent); color: #fff; }
  .book { display: grid; grid-template-columns: 74px 1fr; gap: 14px; }
  .cover { height: 100px; border-radius: 6px 10px 10px 6px; color: #fff; font-size: 11px; font-weight: 700; padding: 8px; display: flex; align-items: flex-end; box-shadow: inset 6px 0 0 rgba(0,0,0,.18); }
  .err { color: var(--bad); font-size: 12px; margin-top: 3px; }
</style>
<script src="app.js"></script>
<script>
const $ = s => document.querySelector(s);
const st = { q: '', faculty: '', sort: 'popular', page: 1 };

async function meta() {
  const m = await api('api.php?action=meta');
  $('#stats').innerHTML = `<span class="badge">${m.stats.books} books</span><span class="badge">${Number(m.stats.downloads).toLocaleString()} downloads</span><span class="badge">${m.stats.uploaders} contributors</span>`;
  $('#faculties').innerHTML = `<button class="chip on" data-fac="">All</button>` + m.faculties.map(f => `<button class="chip" data-fac="${f.id}">${esc(f.name)} · ${f.n}</button>`).join('');
  $('#up-fac').innerHTML = '<option value="">Choose…</option>' + m.faculties.map(f => `<option value="${f.id}">${esc(f.name)}</option>`).join('');
}

const load = debounce(async () => {
  const d = await api('api.php?' + new URLSearchParams({ action: 'books', ...st }));
  $('#books').innerHTML = d.books.map(b => `
    <article class="card book">
      <div class="cover" style="background:linear-gradient(160deg, ${b.color}, #1c1917)">${esc(b.course_code)}</div>
      <div>
        <h3 style="margin-bottom:2px">${esc(b.title)}</h3>
        <div class="small muted">${esc(b.author)} · ${b.year} · ${b.pages} pages · ${(b.size_kb / 1024).toFixed(1)} MB</div>
        <div class="row between" style="margin-top:10px">
          <span class="badge gray">${esc(b.faculty)}</span>
          <a class="btn sm" href="download.php?id=${b.id}" target="_blank" data-dl="${b.id}">⬇ ${Number(b.downloads).toLocaleString()}</a>
        </div>
      </div>
    </article>`).join('') || '<div class="card empty" style="grid-column:1/-1">No books found. Be the first to upload one.</div>';
  $('#pager').innerHTML = d.pages > 1 ? Array.from({ length: d.pages }, (_, i) => `<button class="chip ${i + 1 === d.page ? 'on' : ''}" data-page="${i + 1}">${i + 1}</button>`).join('') : '';
}, 160);

document.addEventListener('click', e => {
  const f = e.target.closest('[data-fac]');
  if (f) { document.querySelectorAll('[data-fac]').forEach(x => x.classList.toggle('on', x === f)); st.faculty = f.dataset.fac; st.page = 1; load(); }
  const p = e.target.closest('[data-page]'); if (p) { st.page = +p.dataset.page; load(); scrollTo({ top: 300, behavior: 'smooth' }); }
  if (e.target.closest('[data-dl]')) setTimeout(load, 800);
  if (e.target.id === 'open-upload') { e.preventDefault(); $('#upload-dlg').showModal(); }
});
$('#q').addEventListener('input', e => { st.q = e.target.value; st.page = 1; load(); });
$('#sort').addEventListener('change', e => { st.sort = e.target.value; load(); });
$('#upload').addEventListener('submit', async e => {
  e.preventDefault();
  e.target.querySelectorAll('.err').forEach(x => x.remove());
  try {
    const r = await api('api.php?action=upload', { method: 'POST', body: new FormData(e.target) });
    toast(r.message, 4000); e.target.reset(); $('#upload-dlg').close();
  } catch (err) {
    toast(err.message);
    for (const [k, v] of Object.entries(err.data?.fields || {})) e.target.elements[k]?.insertAdjacentHTML('afterend', `<div class="err">${esc(v)}</div>`);
  }
});
meta(); load();
</script>
<?php demo_foot(); ?>
