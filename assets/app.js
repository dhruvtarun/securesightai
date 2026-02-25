const btn = document.getElementById('scan');
const urlInput = document.getElementById('url');
const status = document.getElementById('status');
const resultCard = document.getElementById('result-card');
const gFg = document.querySelector('.g-fg');
const gText = document.querySelector('.g-text');
const decisionBadge = document.getElementById('decision-badge');
const resultUrl = document.getElementById('result-url');
const resultLink = document.getElementById('result-link');
const resultFavicon = document.getElementById('result-favicon');
const faviconFallback = document.getElementById('favicon-fallback');
const btnCopyLink = document.getElementById('btn-copy-link');
const redirectInfo = document.getElementById('redirect-info');
const featuresList = document.getElementById('features-list');
const rawJson = document.getElementById('raw-json');
const resultsBelow = document.getElementById('results-below-summary');
const htmlContentSection = document.getElementById('html-content-section');
const htmlContentLeft = document.getElementById('html-content-left');
const btnCopy = document.getElementById('btn-copy');
const btnToggleJson = document.getElementById('btn-toggle-json');

function animateGauge(score){
  // circumference = 2*pi*r where r=48 -> ~301.59
  const circ = 301.59;
  const pct = Math.max(0, Math.min(100, score));
  const offset = circ - (circ * pct / 100);
  gFg.style.strokeDashoffset = offset;
  // Animate text from 0 to score
  let current = 0;
  const step = pct / 50;
  const timer = setInterval(() => {
    current += step;
    if (current >= pct) {
      gText.textContent = pct;
      clearInterval(timer);
    } else {
      gText.textContent = Math.floor(current);
    }
  }, 10);
}

function setDecisionBadge(decision){
  decisionBadge.textContent = decision;
  decisionBadge.className = 'badge ' + (decision==='Safe'?'safe': decision==='Suspicious'?'suspicious':'phishing');
}

function renderFeatures(features){
  featuresList.innerHTML = '';
  const entries = Object.entries(features);
  function formatIssuer(obj){
    const parts = [];
    (function rec(a){
      if(Array.isArray(a)){
        if(a.length===2 && typeof a[0]==='string' && typeof a[1]==='string'){
          parts.push(`${a[0]}: ${a[1]}`);
        } else {
          a.forEach(rec);
        }
      } else if (typeof a === 'object' && a !== null){
        Object.entries(a).forEach(([k,v])=> parts.push(`${k}: ${v}`));
      }
    })(obj);
    return parts.join('; ');
  }

  entries.forEach((kv, idx) => {
    const div = document.createElement('div');
    div.className = 'feature';
    const k = kv[0];
    let v = kv[1];
    if(v === null || v === undefined){
      div.innerHTML = `<strong>${k}</strong><span>-</span>`;
    } else if(k === 'ssl_issuer'){
      // render ssl_issuer as a wrapped multiline block
      const parts = [];
      (function rec(a){
        if(Array.isArray(a)){
          a.forEach(rec);
        } else if(typeof a === 'object' && a !== null){
          Object.entries(a).forEach(([kk,vv])=> parts.push(`${kk}: ${vv}`));
        } else {
          parts.push(String(a));
        }
      })(v);
      const html = parts.map(p=>`<div>${escapeHtml(p)}</div>`).join('');
      div.innerHTML = `<strong>${k}</strong><div class="issuer" title="${escapeHtml(parts.join('; '))}">${html}</div>`;
    } else {
      let display = '';
      if(Array.isArray(v)) display = v.join(', ');
      else if(typeof v === 'object') display = JSON.stringify(v);
      else display = String(v);
      const truncated = display.length > 80 ? display.slice(0,80) + '…' : display;
      div.innerHTML = `<strong>${k}</strong><span title="${escapeHtml(display)}">${escapeHtml(truncated)}</span>`;
    }
    div.style.animation = `popIn ${200 + idx * 30}ms ease backwards`;
    featuresList.appendChild(div);
  });
}

function escapeHtml(s){
  return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

btn.addEventListener('click', async ()=>{
  const url = urlInput.value.trim();
  if(!url){ status.textContent = 'Please enter a URL'; return }
  status.textContent = 'Scanning...';
  btn.disabled = true;
  resultCard.hidden = true;
  if(resultsBelow) resultsBelow.hidden = true;
  if(htmlContentSection) htmlContentSection.hidden = true;
  if(htmlContentLeft) htmlContentLeft.hidden = true;
  rawJson.hidden = true;
  try{
    const controller = new AbortController();
    const timeoutId = setTimeout(()=> controller.abort(), 20000);
    const renderJsCheckbox = document.getElementById('render-js');
    const renderJs = !!(renderJsCheckbox && renderJsCheckbox.checked);
    const resp = await fetch('http://localhost:8000/api/scan', {
      method: 'POST', headers: {'Content-Type':'application/json'},
      body: JSON.stringify({url, render_js: renderJs}), signal: controller.signal
    });
    clearTimeout(timeoutId);
    if(!resp.ok){ const txt = await resp.text(); throw new Error(txt||resp.statusText) }
    const data = await resp.json();
    status.textContent = '';
    // populate with animation delay
    requestAnimationFrame(() => {
      resultCard.hidden = false;
      if(resultsBelow) resultsBelow.hidden = false;
      if(htmlContentLeft) htmlContentLeft.hidden = false;
      if(htmlContentSection) htmlContentSection.hidden = true;
      setDecisionBadge(data.decision);
      // format and show URL nicely
      try{
        const u = new URL(data.url);
        resultLink.href = u.href;
        const display = u.hostname + (u.pathname && u.pathname !== '/' ? u.pathname : '');
        resultLink.textContent = display;
        resultLink.title = u.href;
        // preload favicon using an off-DOM Image to avoid broken image flashes
        const favUrl = 'https://www.google.com/s2/favicons?sz=64&domain=' + u.hostname;
        resultFavicon.hidden = true;
        faviconFallback.hidden = true;
        const probe = new Image();
        probe.crossOrigin = 'anonymous';
        let settled = false;
        probe.onload = () => {
          if(settled) return;
          settled = true;
          resultFavicon.src = favUrl;
          resultFavicon.hidden = false;
          faviconFallback.hidden = true;
        };
        probe.onerror = () => {
          if(settled) return;
          settled = true;
          resultFavicon.hidden = true;
          faviconFallback.hidden = false;
          const host = u.hostname || '';
          const initials = host.split('.').slice(-2, -1)[0] ? host.split('.').slice(-2, -1)[0][0] : host[0] || '?';
          faviconFallback.textContent = (initials || '?').toUpperCase();
        };
        // start loading
        probe.src = favUrl;
        // fallback after 900ms if network is slow
        setTimeout(()=>{
          if(settled) return;
          settled = true;
          // if probe hasn't loaded, show fallback avatar
          resultFavicon.hidden = true;
          faviconFallback.hidden = false;
          const host = u.hostname || '';
          const initials = host.split('.').slice(-2, -1)[0] ? host.split('.').slice(-2, -1)[0][0] : host[0] || '?';
          faviconFallback.textContent = (initials || '?').toUpperCase();
        }, 900);
      }catch(e){
        resultLink.href = '#';
        resultLink.textContent = data.url;
        resultFavicon.hidden = true;
        faviconFallback.hidden = false;
        faviconFallback.textContent = '∅';
      }
      renderFeatures(data.features || {});
      // show camera / microphone permission indicators if detected
      try{
        let permWrap = document.getElementById('perm-indicator');
        if(!permWrap){
          permWrap = document.createElement('div');
          permWrap.id = 'perm-indicator';
          permWrap.style.marginTop = '8px';
          permWrap.style.display = 'flex';
          permWrap.style.gap = '8px';
          document.querySelector('.gauge-wrap').appendChild(permWrap);
        }
        permWrap.innerHTML = '';
        const hc = data.html_content || {};
        if(hc.requests_camera){
          const el = document.createElement('span'); el.className = 'perm-badge perm-camera'; el.title = 'Page requests camera access'; el.textContent = '📷 Camera'; permWrap.appendChild(el);
        }
        if(hc.requests_microphone){
          const el = document.createElement('span'); el.className = 'perm-badge perm-mic'; el.title = 'Page requests microphone access'; el.textContent = '🎤 Microphone'; permWrap.appendChild(el);
        }
      }catch(e){ /* ignore UI errors */ }
      // render a compact summary below the summary div for quick glance
      try{
        if(resultsBelow){
          const parts = [];
          // Decision badge with score and key risk indicators
          let indicators = [];
          if(data.features){
            if(!data.features.has_https) indicators.push('⚠️ No HTTPS');
            if(data.features.redirects) indicators.push('🔄 Redirects');
            if(data.features.suspicious_tld) indicators.push('🚩 Suspicious TLD');
            if(data.features.suspicious_ext) indicators.push('📦 Suspicious Ext');
            if(data.features.ip_in_url) indicators.push('🔢 IP in URL');
            if(data.features.at_symbol) indicators.push('@ Symbol');
          }
          const indicatorStr = indicators.length ? `<div class="rb-indicators">${indicators.map(i=>`<span class="rb-indicator">${i}</span>`).join('')}</div>` : '';
          parts.push(`<div class="rb-badge-section">
            <div class="rb-badge-main">
              <span class="rb-badge ${data.decision==='Safe'? 'safe': data.decision==='Suspicious'? 'suspicious':'phishing'}">${data.decision}</span>
              <span class="rb-score">Risk Score: ${data.score}%</span>
            </div>
            ${indicatorStr}
          </div>`);
          parts.push(`<div class="rb-row"><a href="${escapeHtml(data.url)}" target="_blank" rel="noopener noreferrer" class="rb-url">${escapeHtml(data.url)}</a></div>`);
          // Show top 6 features in a grid
          if(data.features){
            const topFeatures = [
              {label: 'URL Length', value: data.features.length},
              {label: 'HTTPS', value: data.features.has_https ? 'Yes' : 'No'},
              {label: 'Domain Age', value: data.features.domain_age_days !== null ? `${data.features.domain_age_days} days` : 'Unknown'},
              {label: 'Redirects', value: data.features.redirect_count || '0'},
              {label: 'Subdomains', value: data.features.subdomain_count || '0'},
              {label: 'Hyphens', value: data.features.count_hyphens || '0'}
            ];
            const featuresHtml = `<div class="rb-top-features">
              ${topFeatures.map(f => `<div class="rb-feature-item">
                <span class="rb-feature-label">${escapeHtml(f.label)}</span>
                <span class="rb-feature-value">${escapeHtml(String(f.value))}</span>
              </div>`).join('')}
            </div>`;
            parts.push(featuresHtml);
          }
          resultsBelow.innerHTML = parts.join('\n');
        }
      }catch(e){ /* silently fail */ }
      // Display extracted HTML content below the card
      try{
        if((htmlContentLeft || htmlContentSection) && data.html_content){
          const hc = data.html_content;
          let htmlParts = [];
          
          // Build HTML content display
          htmlParts.push(`<div class="hc-header">📄 Page Content Analysis</div>`);
          
          // Check if there's any real content - be explicit about numeric comparisons
          let hasTextContent = hc.title || hc.meta_description || (hc.h1 && hc.h1.length > 0) || (hc.h2 && hc.h2.length > 0) || (hc.h3 && hc.h3.length > 0) || (hc.paragraphs_preview && hc.paragraphs_preview.length > 0);
          let hasStructure = hc.language || hc.charset;
          let hasResources = hc.images_count > 0 || hc.links_count > 0 || hc.forms_count > 0 || hc.scripts_count > 0 || hc.stylesheets_count > 0;
          let hasAnyContent = hasTextContent || hasStructure || hasResources;
          
          // Title section - always show if available
          if(hc.title){
            htmlParts.push(`<div class="hc-block">
              <div class="hc-label">Title</div>
              <div class="hc-value">${escapeHtml(hc.title)}</div>
            </div>`);
          }
          
          // Meta description - always show if available
          if(hc.meta_description){
            htmlParts.push(`<div class="hc-block">
              <div class="hc-label">Description</div>
              <div class="hc-value">${escapeHtml(hc.meta_description)}</div>
            </div>`);
          }
          
          // Headings - always show when present
          if(hc.h1 && hc.h1.length > 0){
            htmlParts.push(`<div class="hc-block">
              <div class="hc-label">H1 (${hc.h1.length})</div>
              <div class="hc-list">${hc.h1.map(h => `<div class="hc-item">• ${escapeHtml(h)}</div>`).join('')}</div>
            </div>`);
          }
          
          if(hc.h2 && hc.h2.length > 0){
            htmlParts.push(`<div class="hc-block">
              <div class="hc-label">H2 (${hc.h2.length})</div>
              <div class="hc-list">${hc.h2.map(h => `<div class="hc-item">• ${escapeHtml(h)}</div>`).join('')}</div>
            </div>`);
          }
          
          if(hc.h3 && hc.h3.length > 0){
            htmlParts.push(`<div class="hc-block">
              <div class="hc-label">H3 (${hc.h3.length})</div>
              <div class="hc-list">${hc.h3.map(h => `<div class="hc-item">• ${escapeHtml(h)}</div>`).join('')}</div>
            </div>`);
          }
          
          // Paragraphs preview - always show when present
          if(hc.paragraphs_preview && hc.paragraphs_preview.length > 0){
            htmlParts.push(`<div class="hc-block">
              <div class="hc-label">Content Preview</div>
              <div class="hc-list">${hc.paragraphs_preview.map((p, i) => `<div class="hc-item hc-paragraph">"${escapeHtml(p)}..."</div>`).join('')}</div>
            </div>`);
          }
          
          // Page resources/statistics - show only non-zero counts
          if(hc.images_count > 0 || hc.links_count > 0 || hc.forms_count > 0 || hc.scripts_count > 0 || hc.stylesheets_count > 0){
            let stats = [];
            if(hc.images_count > 0) stats.push(`${hc.images_count} 🖼️`);
            if(hc.links_count > 0) stats.push(`${hc.links_count} 🔗`);
            if(hc.forms_count > 0) stats.push(`${hc.forms_count} 📋`);
            if(hc.scripts_count > 0) stats.push(`${hc.scripts_count} ⚙️`);
            if(hc.stylesheets_count > 0) stats.push(`${hc.stylesheets_count} 🎨`);
            
            if(stats.length > 0){
              htmlParts.push(`<div class="hc-block">
                <div class="hc-label">Resources</div>
                <div class="hc-stats">${stats.map(s => `<span class="hc-stat">${escapeHtml(s)}</span>`).join('')}</div>
              </div>`);
            }
          }
          
          // Language and charset - always show if available
          if(hc.language || hc.charset){
            let langInfo = [];
            if(hc.language) langInfo.push(`Language: ${escapeHtml(hc.language)}`);
            if(hc.charset) langInfo.push(`Charset: ${escapeHtml(hc.charset)}`);
            htmlParts.push(`<div class="hc-block">
              <div class="hc-label">Meta Info</div>
              <div class="hc-list">${langInfo.map(l => `<div class="hc-item">• ${l}</div>`).join('')}</div>
            </div>`);
          }
          
          // If no content was found at all, show message
          if(!hasAnyContent && htmlParts.length === 1){
            htmlParts.push(`<div class="hc-block"><div class="hc-item">Limited content available - page may be JavaScript-heavy or protected</div></div>`);
          }
          
          // Render into left column to occupy empty left-side space
          if(htmlContentLeft){
            htmlContentLeft.innerHTML = htmlParts.join('\n');
            htmlContentLeft.hidden = false;
          }
          // keep or hide right-side section to avoid duplicate content
          if(htmlContentSection){
            htmlContentSection.hidden = true;
          }
        }
      }catch(e){ console.debug('HTML content rendering error:', e); }
      // show redirect information prominently
      try{
        const rf = (data.features && (data.features.redirects || data.features.redirect_count>0));
        if(rf){
          const chain = data.features.redirect_chain || [];
          if(chain.length){
            redirectInfo.innerHTML = '<strong>Redirects:</strong> ' + (chain.map((u,i)=> `<a href="${u}" target="_blank" rel="noopener noreferrer">${u}</a>`).join(' → '));
          } else {
            redirectInfo.innerHTML = '<strong>Redirects:</strong> Yes → ' + (data.features.final_url || 'unknown');
          }
          redirectInfo.hidden = false;
        } else {
          redirectInfo.hidden = true;
        }
      }catch(e){ redirectInfo.hidden = true }
      animateGauge(data.score || 0);
      rawJson.textContent = JSON.stringify(data, null, 2);
    });
    // fire-and-forget: persist scan to server-side DB
    try{
      fetch('save_scan.php', {
        method: 'POST', headers: {'Content-Type':'application/json'},
        body: JSON.stringify(data)
      }).then(r => r.json()).then(j => console.debug('save_scan', j)).catch(e=>console.debug('save_scan failed', e));
    }catch(e){ console.debug('save_scan post error', e); }
  }catch(err){ 
    console.warn('scan error', err);
    status.textContent = 'Error scanning URL: ' + (err && err.message ? err.message : String(err));
    rawJson.textContent = String(err);
    rawJson.hidden = false;
  } finally {
    btn.disabled = false;
  }
});

btnCopyLink.addEventListener('click', ()=>{
  const href = resultLink.href || '';
  if(!href || href === '#') return;
  navigator.clipboard.writeText(href).then(()=>{
    const old = btnCopyLink.textContent;
    btnCopyLink.textContent = 'Copied';
    setTimeout(()=> btnCopyLink.textContent = old, 1200);
  }).catch((err)=>{
    console.debug('clipboard write failed', err);
  });
});

btnCopy.addEventListener('click', ()=>{
  if(!rawJson.textContent) return;
  navigator.clipboard.writeText(rawJson.textContent).then(()=> {
    const originalText = btnCopy.textContent;
    btnCopy.textContent = 'Copied!';
    setTimeout(()=> btnCopy.textContent = originalText, 1200);
  }).catch((err)=>{
    console.debug('clipboard write failed', err);
  });
});

// Global handlers to reduce noisy extension-related console spam
window.addEventListener('unhandledrejection', (e) => {
  try {
    const reason = e && e.reason;
    const msg = typeof reason === 'string' ? reason : (reason && reason.message) || '';
    if(msg && msg.includes('message port closed')) return; // ignore noisy extension message
    console.warn('Unhandled promise rejection:', reason);
  } catch (err) {
    console.warn('Unhandled rejection (inspect failed)', e);
  }
});

window.addEventListener('error', (e) => {
  try {
    const msg = e && e.message;
    if(msg && msg.includes('message port closed')) return; // ignore noisy extension message
    console.warn('Window error:', msg, e.filename, e.lineno);
  } catch (err) {
    console.warn('Window error (inspect failed)', e);
  }
});

btnToggleJson.addEventListener('click', ()=>{
  rawJson.hidden = !rawJson.hidden;
  btnToggleJson.textContent = rawJson.hidden ? 'Show Raw' : 'Hide Raw';
});

