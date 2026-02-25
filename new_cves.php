<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>New CVEs — Secure SightAi</title>
  <link rel="stylesheet" href="assets/styles.css">
  <?php include 'parts/css.php'; ?>
  <style>
    .cve-table{width:100%;border-collapse:collapse}
    .cve-table th,.cve-table td{padding:8px;border-bottom:1px solid rgba(0,0,0,0.06);text-align:left}
    .cve-new{background:linear-gradient(90deg, rgba(16,185,129,0.04), transparent)}
    .cve-summary{max-width:720px;white-space:normal}
    .small-note{font-size:13px;color:var(--muted)}
  </style>
</head>
<body>
  <?php include 'parts/navbar.php'; ?>

  <main class="wrap">
    <section class="panel">
      <h2 class="section-title">Latest CVEs (live)</h2>
      <p class="muted">This page fetches recent CVEs from a public feed and refreshes automatically. Click any CVE to open the MITRE page.</p>

      <div style="display:flex;gap:12px;align-items:center;margin-bottom:12px">
        <div class="small-note">Last update: <span id="last-update">—</span></div>
        <button id="btn-refresh" class="btn btn-outline">Refresh</button>
      </div>

      <div style="overflow:auto;max-height:60vh">
        <table class="cve-table" id="cve-table">
          <thead>
            <tr>
              <th style="width:150px">CVE</th>
              <th style="width:120px">Published</th>
              <th style="width:60px">CVSS</th>
              <th>Summary</th>
            </tr>
          </thead>
          <tbody></tbody>
        </table>
        <div id="cve-empty" style="padding:12px;display:none" class="small-note">No CVEs returned. See console or try <a href="new_cves_feed.php" target="_blank">/new_cves_feed.php</a> for feed details.</div>
      </div>

    </section>
  </main>

  <?php include 'parts/footer.php'; ?>
  <?php include 'parts/js.php'; ?>

  <script>

  const feedUrl = 'new_cves_feed.php';
  const tableBody = document.querySelector('#cve-table tbody');
  const lastUpdateEl = document.getElementById('last-update');
  const btn = document.getElementById('btn-refresh');
  let shown = new Set();

  async function fetchAndRender(){
    try{
      const res = await fetch(feedUrl);
      const j = await res.json();
      if(!j.success) throw new Error(j.error||'Feed error');
      const items = j.items || [];
        // Show message if no items are returned
        if(!items.length){
          document.getElementById('cve-empty').style.display = 'block';
        } else {
          document.getElementById('cve-empty').style.display = 'none';
        }
      // clear and re-render so order is fresh
      tableBody.innerHTML = '';
      const now = new Date().toLocaleString();
      lastUpdateEl.textContent = now;

      items.forEach(it => {
        const tr = document.createElement('tr');
        const isNew = !shown.has(it.id);
        if(isNew){ tr.classList.add('cve-new'); shown.add(it.id); }
        const idCell = document.createElement('td');
        const a = document.createElement('a'); a.href = it.href; a.target = '_blank'; a.textContent = it.id || '-';
        idCell.appendChild(a);
        tr.appendChild(idCell);

        const pub = document.createElement('td'); pub.textContent = it.published ? it.published.split('T')[0] : '-'; tr.appendChild(pub);
        const cvss = document.createElement('td'); cvss.textContent = it.cvss !== null && it.cvss !== undefined ? it.cvss : '-'; tr.appendChild(cvss);
        const sum = document.createElement('td'); sum.className='cve-summary'; sum.textContent = it.summary || '-'; tr.appendChild(sum);
        tableBody.appendChild(tr);
      });

    }catch(err){
      console.error('CVE feed error', err);
    }
  }

  btn.addEventListener('click', ()=> fetchAndRender());

  // initial
  fetchAndRender();
  // poll every 60s
  setInterval(fetchAndRender, 60*1000);
  </script>
</body>
</html>
