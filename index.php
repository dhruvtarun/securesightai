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
    <?php include 'parts/navbar.php'; ?>

    <div id="particles-js"></div>


    <main class="wrap">
        <style>
            /* Small page-local styles for animated cards and hero spacing */
            .homepage .hero {
                padding: 56px 18px;
                display: flex;
                align-items: center;
                justify-content: center;
            }

            .hero-inner {
                max-width: 1200px;
                width: 100%;
                display: flex;
                gap: 28px;
                align-items: center;
            }

            .hero-text {
                flex: 1;
                color: inherit;
            }

            .hero-title {
                font-size: 44px;
                margin: 0 0 12px;
                letter-spacing: 0.6px;
            }

            .hero-lead {
                font-size: 18px;
                margin: 0 0 18px;
                opacity: 0.95;
                color: black;
            }

            .hero-visual {
                width: 360px;
                height: 240px;
                display: flex;
                align-items: center;
                justify-content: center;
                background: transparent;
                border: none;
                box-shadow: none;
                border-radius: 12px;
            }

            .hero-visual img {
                max-width: 300px;
                max-height: 300px;
                object-fit: contain;
            }

            .features-grid {
                display: grid;
                grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
                gap: 18px;
                margin-top: 22px;
            }

            .feature-card {
                background: rgba(255, 255, 255, 0.02);
                border: 1px solid rgba(255, 255, 255, 0.04);
                padding: 18px;
                border-radius: 12px;
                transition: transform .22s ease, box-shadow .22s ease;
            }

            .feature-card:hover {
                transform: translateY(-6px) scale(1.01);
                box-shadow: 0 10px 30px rgba(11, 22, 40, 0.35);
            }

            .feature-icon {
                width: 46px;
                height: 46px;
                display: inline-grid;
                place-items: center;
                border-radius: 8px;
                margin-right: 10px;
                background: linear-gradient(180deg, #062b34 0%, rgba(15, 40, 55, 0.6) 100%);
                color: #ffd24d;
            }

            .section-title {
                font-size: 20px;
                margin: 0 0 8px;
            }

            .panel {
                background: transparent;
            }

            .muted {
                opacity: 0.85;
            }

            .cards-row {
                display: flex;
                gap: 12px;
                flex-wrap: wrap;
            }

            .step {
                padding: 12px 14px;
                border-radius: 10px;
                background: rgba(255, 255, 255, 0.02);
                border: 1px solid rgba(255, 255, 255, 0.03);
            }

            @media (max-width:800px) {
                .hero-inner {
                    flex-direction: column-reverse;
                }

                .hero-visual {
                    width: 100%;
                    height: 200px;
                }
            }
        </style>

        <style>
            /* Local contrast + page-local styles for animated cards and hero spacing (home-only) */
            .homepage {
                color: #072033 !important;
            }

            .homepage .panel {
                background: var(--card);
            }

            .homepage .hero {
                padding: 56px 18px;
                display: flex;
                align-items: center;
                justify-content: center;
            }

            /* Remove panel shadow/border for the hero section specifically */
            .homepage .hero.panel {
                box-shadow: none !important;
                border: none !important;
            }
        </style>

        <section class="hero panel homepage">
            <div class="hero-inner">
                <div class="hero-text">
                    <h1 class="hero-title">Secure Sight — AI-powered Digital Protection</h1>
                    <p class="hero-lead">Prevention before damage — realtime detection of malicious URLs, fraudulent content and breaches across web and messaging channels.</p>
                    <p class="hero-cta"><a class="btn btn-primary" href="url_scan.php">Scan a URL</a> <a class="btn btn-outline" href="#features">Explore Features</a></p>
                </div>

                <div class="hero-visual" aria-hidden="true">
                    <!-- Add hero image here: assets/images/hero.png -->
                    <img src="assets/images/hero.gif" alt="Hero illustration" onerror="this.style.opacity=0; this.previousElementSibling && (this.previousElementSibling.style.display='block')" />
                </div>
            </div>
        </section>

        <section id="features" class="panel" style="margin-top:26px">
            <h2 class="section-title">Core Features</h2>
            <p class="muted">A compact overview — hover any card for quick details.</p>

            <div class="features-grid" aria-hidden="false">
                <div class="feature-card">
                    <h3><span class="feature-icon"><i class="fa-solid fa-user-secret"></i></span>Detecting Phishing URLs</h3>
                    <p>Heuristics and ML models flag impersonation, homoglyphs, suspicious domains and credential-harvesting flows.</p>
                </div>

                <div class="feature-card">
                    <h3><span class="feature-icon"><i class="fa-solid fa-credit-card"></i></span>Scammer Payment Detection</h3>
                    <p>Detects UPI IDs, account numbers and suspicious payment requests embedded in pages and messages.</p>
                </div>

                <div class="feature-card">
                    <h3><span class="feature-icon"><i class="fa-solid fa-newspaper"></i></span>Fake News Detector (PIB-aware)</h3>
                    <p>Cross-references reports and Press Information Bureau (PIB) feeds to flag misleading or fraudulent public claims.</p>
                </div>

                <div class="feature-card">
                    <h3><span class="feature-icon"><i class="fa-solid fa-shield-alt"></i></span>Real-time Threat Intelligence</h3>
                    <p>Aggregates threat feeds, IOCs and national intel to deliver live detection signals and alerts.</p>
                </div>

                <div class="feature-card">
                    <h3><span class="feature-icon"><i class="fa-solid fa-bug"></i></span>Latest CVEs & Vulnerability Updates</h3>
                    <p>Monitors CVE feeds and vulnerability advisories so detections and mitigation suggestions stay current.</p>
                </div>

                <div class="feature-card">
                    <h3><span class="feature-icon"><i class="fa-solid fa-exclamation-triangle"></i></span>Alerts & Breach Notifications</h3>
                    <p>Alerting system for data breaches, exposed credentials and malicious content with delivery options for teams.</p>
                </div>
            </div>
        </section>

        <!-- GIF gallery inserted below Core Features -->
        <section id="gif-gallery" class="panel" style="margin-top:26px">
            <h2 class="section-title">Animated Previews</h2>
            <p class="muted">Short GIF previews highlighting product flows and detection UI.</p>

            <div class="gif-grid" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:16px;margin-top:12px">
                <div class="gif-card panel" style="padding:10px;border-radius:10px;text-align:center;background:rgba(255,255,255,0.02);border:1px solid rgba(255,255,255,0.03)">
                    <img src="assets/images/gif1.gif" alt="Preview 1" style="width:100%;height:330px;object-fit:cover;border-radius:8px" />
                    <div style="margin-top:8px;font-weight:700">Preview 1</div>
                </div>

                <div class="gif-card panel" style="padding:10px;border-radius:10px;text-align:center;background:rgba(255,255,255,0.02);border:1px solid rgba(255,255,255,0.03)">
                    <img src="assets/images/gif2.gif" alt="Preview 2" style="width:100%;height:330px;object-fit:cover;border-radius:8px" />
                    <div style="margin-top:8px;font-weight:700">Preview 2</div>
                </div>

                <div class="gif-card panel" style="padding:10px;border-radius:10px;text-align:center;background:rgba(255,255,255,0.02);border:1px solid rgba(255,255,255,0.03)">
                    <img src="assets/images/gif3.gif" alt="Preview 3" style="width:100%;height:330px;object-fit:cover;border-radius:8px" />
                    <div style="margin-top:8px;font-weight:700">Preview 3</div>
                </div>

                <div class="gif-card panel" style="padding:10px;border-radius:10px;text-align:center;background:rgba(255,255,255,0.02);border:1px solid rgba(255,255,255,0.03)">
                    <img src="assets/images/gif4.gif" alt="Preview 4" style="width:100%;height:330px;object-fit:cover;border-radius:8px" />
                    <div style="margin-top:8px;font-weight:700">Preview 4</div>
                </div>
            </div>
        </section>

        <section id="more" class="panel" style="margin-top:26px">
            <div style="display:grid;grid-template-columns:1fr 320px;gap:22px;align-items:start">
                <div>
                    <h2 class="section-title">Why Secure Sight Matters</h2>
                    <p class="muted">Prevention before damage — AI-powered realtime damage detection and automated protection orchestration.</p>
                    <ul>
                        <li>Digital Protection System for users, businesses and service operators.</li>
                        <li>Detects suspects according to the Indian Cyber Crime Coordination Center (I4C) database and local threat feeds.</li>
                        <li>Malicious Content Detection across HTML, scripts and embedded resources.</li>
                        <li>Real-time updates and actionable intel to stop live attacks.</li>
                    </ul>
                </div>
                <div style="display:flex;align-items:center;justify-content:center;padding:12px;border-radius:12px;background:rgba(255,255,255,0.02);border:1px solid rgba(255,255,255,0.03)">
                    <img src="assets/images/why.gif" alt="Why Secure Sight Illustration" style="max-width:100%;height:auto;border-radius:8px;display:block" />
                </div>
            </div>
        </section>

        <!-- Standalone Mission & Vision section -->
        <section id="mission-vision" class="panel" style="margin-top:26px">
            <h2 class="section-title">Mission &amp; Vision</h2>
            <div class="mission-aside" style="margin-top:10px">
                <div class="mission-grid">
                    <div class="mission-card fade-up delay-1">
                        <div class="mission-icon pulse"><i class="fa-solid fa-rocket"></i></div>
                        <div>
                            <h4>Mission</h4>
                            <p class="muted">Empower individuals and organisations with practical, realtime tools to prevent digital harm — fast, accurate, and locally relevant.</p>
                        </div>
                    </div>

                    <div class="mission-card fade-up delay-2">
                        <div class="mission-icon pulse"><i class="fa-solid fa-eye"></i></div>
                        <div>
                            <h4>Vision</h4>
                            <p class="muted">A safer digital India where threats are detected early, remediated automatically, and citizens stay informed and protected.</p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section id="how" class="panel" style="margin-top:26px">
            <h2 class="section-title">How it Works</h2>

            <div class="how-steps">
                <div class="step-card fade-up delay-1">
                    <div class="step-number">1</div>
                    <div>
                        <h3 class="step-title">Fetch & Render</h3>
                        <p class="step-desc">URL fetch with optional JavaScript rendering to capture dynamic content and scripts.</p>
                    </div>
                </div>

                <div class="step-card fade-up delay-2">
                    <div class="step-number">2</div>
                    <div>
                        <h3 class="step-title">Static & Dynamic Parsing</h3>
                        <p class="step-desc">Parse DOM, resources and scripts to extract indicators, links and embedded content.</p>
                    </div>
                </div>

                <div class="step-card fade-up delay-3">
                    <div class="step-number">3</div>
                    <div>
                        <h3 class="step-title">Feature Extraction</h3>
                        <p class="step-desc">Generate heuristics and ML features (homoglyphs, redirects, forms, IOCs) for scoring.</p>
                    </div>
                </div>

                <div class="step-card fade-up delay-4">
                    <div class="step-number">4</div>
                    <div>
                        <h3 class="step-title">Cross-check Feeds</h3>
                        <p class="step-desc">Cross-reference threat feeds, national advisories and reputation sources for context.</p>
                    </div>
                </div>

                <div class="step-card fade-up">
                    <div class="step-number">5</div>
                    <div>
                        <h3 class="step-title">Alert & Export</h3>
                        <p class="step-desc">Generate decisions, alerts and remediation recommendations with exportable reports and integrations.</p>
                    </div>
                </div>
            </div>
        </section>

        <section id="cta" class="panel" style="margin-top:28px; text-align:center">
            <h3>Get Started</h3>
            <p class="muted">Use the scanner to analyze URLs or integrate Secure Sight into your workflows for continuous protection.</p>
            <p><a class="btn btn-primary" href="url_scan.php">Scan a URL</a></p>
        </section>

        <div style="height:40px"></div>

    </main>

    <?php include 'parts/footer.php'; ?>
    <script src="assets/app.js"></script>
    <?php include 'parts/js.php'; ?>
</body>

</html>