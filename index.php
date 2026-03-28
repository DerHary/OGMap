<?php
$scriptUrl = 'ogmap-collector.user.js';
$mapUrl = 'map.php';
$map3dUrl = 'map3d.php';
$gallery2d = [
    'assets/screenshots/screenshot_2dMap_01.jpg',
    'assets/screenshots/screenshot_2dMap_02.jpg',
    'assets/screenshots/screenshot_2dMap_03.jpg',
];
$gallery3d = [
    'assets/screenshots/screenshot_3dMap_01.jpg',
    'assets/screenshots/screenshot_3dMap_02.jpg',
    'assets/screenshots/screenshot_3dMap_03.jpg',
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>OGMap</title>
<link rel="icon" type="image/x-icon" href="assets/branding/favicon.ico">
<link rel="icon" type="image/png" sizes="16x16" href="assets/branding/favicon-16x16.png">
<link rel="icon" type="image/png" sizes="32x32" href="assets/branding/favicon-32x32.png">
<link rel="icon" type="image/png" sizes="48x48" href="assets/branding/favicon-48x48.png">
<link rel="apple-touch-icon" sizes="180x180" href="assets/branding/apple-touch-icon.png">
<link rel="manifest" href="assets/branding/site.webmanifest">
<style>
  :root {
    --bg: #03030f;
    --panel: rgba(10, 12, 30, 0.88);
    --panel-border: #313244;
    --text: #cdd6f4;
    --muted: #8b90aa;
    --accent: #89b4fa;
    --accent-2: #89dceb;
    --good: #a6e3a1;
    --shadow: rgba(0, 0, 0, 0.35);
  }

  * { box-sizing: border-box; }

  body {
    margin: 0;
    min-height: 100vh;
    font-family: "Segoe UI", sans-serif;
    color: var(--text);
    background:
      radial-gradient(circle at top left, rgba(74, 127, 212, 0.18), transparent 28%),
      radial-gradient(circle at 85% 15%, rgba(137, 220, 235, 0.12), transparent 22%),
      linear-gradient(180deg, #050512 0%, #03030f 100%);
  }

  .shell {
    width: min(1100px, calc(100% - 32px));
    margin: 0 auto;
    padding: 40px 0 56px;
  }

  .hero {
    background: linear-gradient(135deg, rgba(21, 30, 68, 0.95), rgba(7, 9, 23, 0.94));
    border: 1px solid rgba(137, 180, 250, 0.25);
    border-radius: 22px;
    padding: 36px;
    box-shadow: 0 24px 60px var(--shadow);
    overflow: hidden;
    position: relative;
  }

  .hero::after {
    content: "";
    position: absolute;
    inset: auto -120px -120px auto;
    width: 320px;
    height: 320px;
    border-radius: 50%;
    background: radial-gradient(circle, rgba(137, 180, 250, 0.18), transparent 65%);
    pointer-events: none;
  }

  .eyebrow {
    color: var(--accent-2);
    text-transform: uppercase;
    letter-spacing: 0.22em;
    font-size: 12px;
    margin-bottom: 12px;
  }

  h1 {
    margin: 0;
    font-size: clamp(28px, 3.8vw, 42px);
    line-height: 1.05;
    letter-spacing: 0.02em;
  }

  .hero-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 28px;
    margin-bottom: 18px;
  }

  .hero-copy {
    flex: 1 1 0;
    min-width: 0;
  }

  .hero-logo {
    width: clamp(220px, 28vw, 340px);
    max-width: 42%;
    height: auto;
    display: block;
    filter: drop-shadow(0 18px 34px rgba(0, 0, 0, 0.28));
    pointer-events: none;
    user-select: none;
  }

  .lead {
    margin: 0;
    max-width: 720px;
    color: var(--muted);
    font-size: 18px;
    line-height: 1.6;
  }

  .hero-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
    margin-top: 28px;
  }

  .btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-height: 46px;
    padding: 0 18px;
    border-radius: 999px;
    border: 1px solid var(--panel-border);
    color: var(--text);
    text-decoration: none;
    background: rgba(10, 12, 30, 0.9);
    transition: 0.16s ease;
  }

  .btn:hover {
    border-color: var(--accent);
    transform: translateY(-1px);
  }

  .btn.primary {
    background: linear-gradient(135deg, #1c3970, #26559d);
    border-color: #6b9ee7;
  }

  .grid {
    display: grid;
    grid-template-columns: repeat(12, 1fr);
    gap: 18px;
    margin-top: 22px;
  }

  .card {
    background: var(--panel);
    border: 1px solid var(--panel-border);
    border-radius: 18px;
    padding: 22px;
    box-shadow: 0 18px 44px var(--shadow);
  }

  .card h2 {
    margin: 0 0 14px;
    color: var(--accent);
    font-size: 20px;
  }

  .card p {
    margin: 0 0 12px;
    color: var(--muted);
    line-height: 1.65;
  }

  .card ul,
  .card ol {
    margin: 0;
    padding-left: 20px;
    color: var(--text);
    line-height: 1.7;
  }

  .card li + li {
    margin-top: 8px;
  }

  .span-7 { grid-column: span 7; }
  .span-5 { grid-column: span 5; }
  .span-12 { grid-column: span 12; }

  .install-box {
    display: grid;
    gap: 12px;
    margin-top: 16px;
    padding: 16px;
    border-radius: 14px;
    background: rgba(137, 180, 250, 0.08);
    border: 1px solid rgba(137, 180, 250, 0.18);
  }

  .install-box strong {
    color: var(--good);
  }

  .hero-note {
    margin-top: 14px;
    color: var(--muted);
    font-size: 14px;
    line-height: 1.6;
  }

  .gallery-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 18px;
  }

  .gallery-panel {
    display: grid;
    gap: 14px;
  }

  .gallery-panel h3 {
    margin: 0;
    font-size: 18px;
    color: var(--text);
  }

  .gallery-panel p {
    margin: 0;
    color: var(--muted);
  }

  .gallery-strip {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 12px;
  }

  .gallery-shot {
    margin: 0;
    overflow: hidden;
    border-radius: 14px;
    border: 1px solid rgba(137, 180, 250, 0.18);
    background: rgba(8, 10, 24, 0.92);
    box-shadow: 0 14px 30px rgba(0, 0, 0, 0.24);
  }

  .gallery-shot a {
    color: inherit;
    text-decoration: none;
    display: block;
  }

  .gallery-shot img {
    width: 100%;
    aspect-ratio: 16 / 10;
    display: block;
    object-fit: cover;
  }

  .gallery-shot figcaption {
    padding: 10px 12px 12px;
    color: var(--muted);
    font-size: 13px;
  }

  code {
    font-family: Consolas, monospace;
    background: rgba(255, 255, 255, 0.06);
    padding: 2px 6px;
    border-radius: 6px;
    color: var(--accent-2);
  }

  .footer {
    margin-top: 18px;
    color: #6c7086;
    font-size: 13px;
    text-align: center;
  }

  @media (max-width: 860px) {
    .span-7,
    .span-5,
    .span-12 {
      grid-column: span 12;
    }

    .hero {
      padding: 26px;
    }

    .hero-header {
      flex-direction: column;
      align-items: flex-start;
      gap: 18px;
    }

    .hero-logo {
      max-width: min(320px, 100%);
      width: min(320px, 100%);
    }

    .gallery-grid {
      grid-template-columns: 1fr;
    }

    .lead {
      font-size: 16px;
    }
  }
</style>
</head>
<body>
  <div class="shell">
    <section class="hero">
      <div class="hero-header">
        <div class="hero-copy">
          <div class="eyebrow">OGMap</div>
          <h1>Scan galaxies and explore it as a map.</h1>
        </div>
        <img class="hero-logo" src="assets/branding/ogmap-logo-3d-transparent-wordmark-v2.png" alt="OGMap logo">
      </div>
      <p class="lead">
        OGMap turns collected OGame galaxy scans into a 2D and 3D map,
        coordinate navigation, and quick access to explored systems.
      </p>
      <div class="hero-actions">
        <a class="btn primary" href="<?= htmlspecialchars($mapUrl, ENT_QUOTES, 'UTF-8') ?>">Open 2D Map</a>
        <a class="btn" href="<?= htmlspecialchars($map3dUrl, ENT_QUOTES, 'UTF-8') ?>">Open 3D Map</a>
        <a class="btn" href="<?= htmlspecialchars($scriptUrl, ENT_QUOTES, 'UTF-8') ?>">Install Contribution Script</a>
      </div>
      <p class="hero-note">
        You can browse both map views right away. Tampermonkey plus the OGMap userscript are only needed
        if you want to contribute fresh scan data from the OGame galaxy screen.
      </p>
    </section>

    <section class="grid">
      <article class="card span-12">
        <h2>Map Preview</h2>
        <p>
          Pick the view that fits the situation best: the 2D map is ideal for quick navigation and
          system lookup, while the 3D map gives you a more optical overview across galaxies.
        </p>
        <div class="gallery-grid">
          <section class="gallery-panel" aria-labelledby="gallery-2d-title">
            <div>
              <h3 id="gallery-2d-title">2D Map</h3>
              <p>Compact, readable, and optimized for fast scanning across many systems.</p>
            </div>
            <div class="gallery-strip">
              <?php foreach ($gallery2d as $index => $image): ?>
                <figure class="gallery-shot">
                  <a href="<?= htmlspecialchars($image, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer">
                    <img src="<?= htmlspecialchars($image, ENT_QUOTES, 'UTF-8') ?>" alt="OGMap 2D map screenshot <?= $index + 1 ?>">
                    <figcaption>2D view <?= $index + 1 ?></figcaption>
                  </a>
                </figure>
              <?php endforeach; ?>
            </div>
          </section>
          <section class="gallery-panel" aria-labelledby="gallery-3d-title">
            <div>
              <h3 id="gallery-3d-title">3D Map</h3>
              <p>Orbit, zoom, and inspect the wider shape of the explored universe in one view.</p>
            </div>
            <div class="gallery-strip">
              <?php foreach ($gallery3d as $index => $image): ?>
                <figure class="gallery-shot">
                  <a href="<?= htmlspecialchars($image, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer">
                    <img src="<?= htmlspecialchars($image, ENT_QUOTES, 'UTF-8') ?>" alt="OGMap 3D map screenshot <?= $index + 1 ?>">
                    <figcaption>3D view <?= $index + 1 ?></figcaption>
                  </a>
                </figure>
              <?php endforeach; ?>
            </div>
          </section>
        </div>
      </article>

      <article class="card span-7">
        <h2>How It Works</h2>
        <p>
          If you want to help expand the dataset, the userscript runs in the OGame galaxy view,
          detects loaded galaxy data, uploads it to OGMap, and makes it immediately available in the map views.
        </p>
        <ol>
          <li>Open the 2D or 3D map directly if you only want to explore existing data.</li>
          <li>Install Tampermonkey if you want to contribute scans from your browser.</li>
          <li>Add the OGMap userscript using the install link on this page.</li>
          <li>Open the galaxy view in OGame and scan systems as usual.</li>
          <li>Use the scan overlay for batch steps like `+10`, `+100`, or `+499` systems.</li>
          <li>Refresh the map views to inspect the newly uploaded data.</li>
        </ol>
        <div class="install-box">
          <div><strong>Direct script URL:</strong> <code>/ogmap/ogmap-collector.user.js</code></div>
          <div>The script updates through the same URL and only needs to be installed when you want to upload new scans.</div>
        </div>
      </article>

      <article class="card span-5">
        <h2>Current Features</h2>
        <ul>
          <li>A compact 2D map with long-range system labels for distant zoom levels.</li>
          <li>A separate 3D map with orbit controls, faster wheel zoom, and longer view distance.</li>
          <li>An in-game scan overlay with batch buttons and an abort action.</li>
          <li>A recent upload log with direct links back into the 2D map.</li>
          <li>Automatic reload in both maps when map files are updated.</li>
        </ul>
      </article>

      <article class="card span-12">
        <h2>Usage Notes</h2>
        <p>
          You can use OGMap as a read-only map without any browser extension. The contribution script is
          optional and only relevant when you want to feed new galaxy data into the shared map.
        </p>
        <p>
          After installing the script, you do not need an extra upload action in OGame. As soon as the
          galaxy view loads, visible systems are processed automatically. OGMap stores only data that is
          already shown inside the game client.
        </p>
        <p>
          In the maps, you can zoom with the mouse wheel, pan by dragging, jump to saved coordinates,
          and filter individual galaxies from the left control panel.
        </p>
        <div class="hero-actions">
          <a class="btn primary" href="<?= htmlspecialchars($mapUrl, ENT_QUOTES, 'UTF-8') ?>">Open 2D Map</a>
          <a class="btn" href="<?= htmlspecialchars($map3dUrl, ENT_QUOTES, 'UTF-8') ?>">Open 3D Map</a>
          <a class="btn" href="<?= htmlspecialchars($scriptUrl, ENT_QUOTES, 'UTF-8') ?>">Get Contribution Script</a>
        </div>
      </article>
    </section>

    <div class="footer">
      OGMap Home
    </div>
  </div>
</body>
</html>
