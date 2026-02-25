<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Secure SightAi — Fake News Detector</title>
  <link rel="stylesheet" href="assets/styles.css">
  <?php include 'parts/css.php'; ?>
</head>

<body>
  <?php include 'parts/navbar.php'; ?>
  <main class="wrap container py-4">
    <h2>Fake News Detector (PIB-aware)</h2>
    <p class="lead">Paste a claim or URL and we'll cross-check against Press Information Bureau feeds and recent press releases.</p>

    <section class="card p-3 mb-3">
      <form id="fake-form">
        <div class="mb-3">
          <label for="claim" class="form-label">Claim text</label>
          <textarea id="claim" name="claim" class="form-control" rows="3" placeholder="Paste the claim text here (or paste article text)"></textarea>
        </div>
        <div class="mb-3">
          <label for="source_url" class="form-label">Source URL (optional)</label>
          <input id="source_url" name="source_url" class="form-control" placeholder="https://source.example/article/123" />
        </div>
        <div class="mb-3 form-check">
          <input type="checkbox" class="form-check-input" id="fetch_full" />
          <label class="form-check-label" for="fetch_full">Fetch full article text from source URL (if provided)</label>
        </div>
        <div class="mb-3 form-check">
          <input type="checkbox" class="form-check-input" id="use_nlp" />
          <label class="form-check-label" for="use_nlp">Use lightweight NLP similarity (cosine TF) for better matching</label>
        </div>
        <button id="btn-check" class="btn btn-primary">Check</button>
      </form>
    </section>

    <section id="results" class="card p-3">
      <h4>Matches</h4>
      <div id="matches">
        <div class="text-muted">No matching PIB items found.</div>
      </div>
      <h5 class="mt-3">Verdict: <span id="verdict" class="badge bg-secondary">Unverified</span></h5>
      <div id="debug" class="mt-3"><small class="text-muted">Debug:</small>
        <pre id="debugpre" class="p-2 bg-light border" style="max-height:240px;overflow:auto">No calls yet.</pre>
      </div>
      <div class="mt-2"><button id="btn-network-test" type="button" class="btn btn-sm btn-outline-secondary">Network test</button></div>
    </section>
  </main>

  <?php include 'parts/footer.php'; ?>
  <script>
    document.getElementById('fake-form').addEventListener('submit', async (e) => {
      e.preventDefault();
      const claim = document.getElementById('claim').value.trim();
      const source_url = document.getElementById('source_url').value.trim();
      const fetch_full = document.getElementById('fetch_full').checked;
      const use_nlp = document.getElementById('use_nlp').checked;
      if (!claim && !source_url) return alert('Enter claim text or URL');
      const btn = document.getElementById('btn-check');
      btn.disabled = true;
      btn.textContent = 'Checking...';
      const debugpre = document.getElementById('debugpre');
      debugpre.textContent = 'Calling backend...';
      try {
        const resp = await fetch('fake_news_check.php', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json'
          },
          body: JSON.stringify({
            claim,
            source_url,
            fetch_full,
            use_nlp
          })
        });
        let text = await resp.text();
        debugpre.textContent = text;
        let j;
        try {
          j = JSON.parse(text);
        } catch (e) {
          j = {
            success: false,
            error: 'Invalid JSON from backend'
          };
        }
        document.getElementById('results').hidden = false;
        const matchesDiv = document.getElementById('matches');
        matchesDiv.innerHTML = '';
        if (j.success && j.matches && j.matches.length) {
          j.matches.forEach(m => {
            const el = document.createElement('div');
            el.className = 'mb-2';
            el.innerHTML = '<div><strong>' + (m.title || '') + '</strong> <small class="text-muted">(' + (m.source || '') + ')</small></div><div>' + (m.snippet || '') + '</div><div class="small text-muted">score: ' + (m.score || 0) + '</div><hr/>';
            matchesDiv.appendChild(el);
          });
        } else {
          matchesDiv.innerHTML = '<div class="text-muted">No matching PIB items found.</div>' + (j.error ? ('<div class="text-danger">Error: ' + j.error + '</div>') : '');
        }
        const verdict = document.getElementById('verdict');
        verdict.textContent = j.verdict || 'Unverified';
        verdict.className = 'badge ' + (j.verdict === 'Likely False' ? 'bg-danger' : j.verdict === 'Likely True' ? 'bg-success' : 'bg-secondary');
      } catch (err) {
        const debugpre = document.getElementById('debugpre');
        debugpre.textContent = 'Fetch error: ' + (err && err.message ? err.message : String(err));
        const matchesDiv = document.getElementById('matches');
        matchesDiv.innerHTML = '<div class="text-danger">Network or server error. See debug below.</div>';
      } finally {
        btn.disabled = false;
        btn.textContent = 'Check';
      }
    });

    // network test button
    document.getElementById('btn-network-test').addEventListener('click', async () => {
      const debugpre = document.getElementById('debugpre');
      debugpre.textContent = 'Running network test...';
      try {
        const resp = await fetch('fake_news_check.php', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json'
          },
          body: JSON.stringify({
            claim: 'Network test: hello',
            source_url: '',
            fetch_full: false,
            use_nlp: false
          })
        });
        const text = await resp.text();
        debugpre.textContent = text;
      } catch (e) {
        debugpre.textContent = 'Network test failed: ' + (e.message || e);
      }
    });
  </script>
</body>

</html>