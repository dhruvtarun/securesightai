<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Secure SightAi — Hybrid Threat Detection</title>
  <link rel="stylesheet" href="assets/styles.css">
  <link rel="icon" href="assets/favicon.svg" type="image/svg+xml">
  <meta name="description" content="Secure SightAi — URL and page threat detection">
  <?php include 'parts/css.php'; ?>
</head>

<body>
  <div id="particles-js" aria-hidden="true"></div>
  <?php include 'parts/navbar.php'; ?>

  <main class="wrap">
    <header>
      <h1>Secure SightAi</h1>
      <p class="tag">Hybrid Threat Detection System — fake URL & content analysis</p>
    </header>

    <section class="panel border border-warning border-3 rounded-4">
      <label for="url">Enter URL to analyze</label>
      <div class="input-row">
        <input id="url" class="border border-primary border-3 rounded-3" placeholder="https://example.com" />
        <button id="scan">Scan URL</button>
      </div>
      <div class="input-row small">
        <label style="display:inline-flex;align-items:center;gap:8px;">
          <input id="render-js" type="checkbox" />
          <span>Render JavaScript (slower)</span>
        </label>
      </div>
      <div id="status" class="status"></div>

      <div id="result-card" class="result-card" aria-live="polite" hidden>
        <div class="left">
          <div class="gauge-wrap">
            <svg class="gauge" width="120" height="120" viewBox="0 0 120 120">
              <defs>
                <linearGradient id="g1" x1="0%" x2="100%">
                  <stop offset="0%" stop-color="#2ee6a7" />
                  <stop offset="100%" stop-color="#6be3ff" />
                </linearGradient>
              </defs>
              <circle class="g-bg" cx="60" cy="60" r="48" stroke-width="12" fill="none" />
              <circle class="g-fg" cx="60" cy="60" r="48" stroke-width="12" fill="none" stroke="url(#g1)" stroke-linecap="round" transform="rotate(-90 60 60)" stroke-dasharray="301.59" stroke-dashoffset="301.59" />
              <text x="60" y="66" text-anchor="middle" class="g-text">0</text>
            </svg>
          </div>
          <div class="summary">
            <div id="decision-badge" class="badge">Safe</div>
            <div class="url-line" id="result-url">
              <div class="favicon-wrap">
                <img id="result-favicon" alt="" class="favicon" hidden />
                <div id="favicon-fallback" class="favicon-fallback" hidden></div>
              </div>
              <a id="result-link" href="#" target="_blank" rel="noopener noreferrer"></a>
              <button id="btn-copy-link" class="icon-btn">Copy</button>
              <div id="redirect-info" class="redirect-info" hidden></div>
            </div>
         
            <div id="results-below-summary" class="results-below-summary" hidden></div>
            
            <div id="html-content-left" class="html-content-section" hidden></div>
          </div>
        </div>
        <div class="right">
          <div class="features" id="features-list"></div>
          <!-- HTML Content Extraction Section -->
          <div id="html-content-section" class="html-content-section" hidden></div>
          <div class="result-actions">
            <button id="btn-copy">Copy JSON</button>
            <button id="btn-toggle-json">Toggle Raw</button>
          </div>
          <pre id="raw-json" class="raw-json" hidden></pre>
        </div>
      </div>
    </section>

    <footer>
      <small>Developed by Dhruv Singh</small>
    </footer>
  </main>

  <?php include 'parts/footer.php'; ?>
  <script src="assets/app.js"></script>
  <?php include 'parts/js.php'; ?>
</body>

</html>