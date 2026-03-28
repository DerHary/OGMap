<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>OGMap – 3D</title>
<link rel="icon" type="image/x-icon" href="assets/branding/favicon.ico">
<link rel="icon" type="image/png" sizes="16x16" href="assets/branding/favicon-16x16.png">
<link rel="icon" type="image/png" sizes="32x32" href="assets/branding/favicon-32x32.png">
<link rel="icon" type="image/png" sizes="48x48" href="assets/branding/favicon-48x48.png">
<link rel="apple-touch-icon" sizes="180x180" href="assets/branding/apple-touch-icon.png">
<link rel="manifest" href="assets/branding/site.webmanifest">
<style>
  * { margin: 0; padding: 0; box-sizing: border-box; }

  :root {
    --bg: #03030f;
    --panel: rgba(10, 12, 30, 0.85);
    --panel-border: #313244;
    --text: #cdd6f4;
    --muted: #6c7086;
    --accent: #89b4fa;
    --accent-2: #89dceb;
    --good: #a6e3a1;
  }

  body {
    background:
      linear-gradient(rgba(2, 4, 14, 0.82), rgba(2, 4, 14, 0.92)),
      radial-gradient(circle at top, rgba(24, 42, 90, 0.24), transparent 45%),
      url('assets/map/nebularium.jpg') center center / cover no-repeat,
      var(--bg);
    color: var(--text);
    font-family: "Segoe UI", sans-serif;
    overflow: hidden;
    width: 100vw;
    height: 100vh;
  }

  #scene-host {
    position: fixed;
    inset: 0;
    cursor: grab;
  }

  #scene-host.dragging {
    cursor: grabbing;
  }

  #tooltip {
    position: fixed;
    background: rgba(10, 12, 30, 0.97);
    border: 1px solid #4a7fd4;
    border-radius: 8px;
    padding: 12px 16px;
    font-size: 13px;
    pointer-events: none;
    display: none;
    z-index: 100;
    min-width: 180px;
    box-shadow: 0 4px 24px rgba(74,127,212,0.3);
  }
  #tooltip .tt-coord   { color: #89b4fa; font-size: 11px; margin-bottom: 6px; }
  #tooltip .tt-name    { color: #cdd6f4; font-size: 15px; font-weight: bold; margin-bottom: 4px; }
  #tooltip .tt-player  { color: #a6e3a1; margin-bottom: 2px; }
  #tooltip .tt-alliance{ color: #f9e2af; margin-bottom: 2px; }
  #tooltip .tt-empty   { color: #585b70; font-style: italic; }
  #tooltip .tt-moon    { color: #cdd6f4; font-size: 11px; margin-top: 4px; opacity: 0.7; }
  #tooltip .tt-updated { color: #585b70; font-size: 10px; margin-top: 6px; }
  #tooltip .tt-link {
    display: inline-flex;
    margin-top: 8px;
    color: #89dceb;
    text-decoration: none;
    border: 1px solid rgba(137, 220, 235, 0.35);
    border-radius: 999px;
    padding: 5px 10px;
    font-size: 11px;
    pointer-events: auto;
    background: rgba(20, 34, 52, 0.8);
  }
  #tooltip .tt-link:hover {
    color: #c8f7ff;
    border-color: #89dceb;
  }

  #hud {
    position: fixed;
    top: 16px;
    left: 16px;
    background: var(--panel);
    border: 1px solid var(--panel-border);
    border-radius: 8px;
    padding: 12px 16px;
    font-size: 12px;
    color: var(--muted);
    min-width: 228px;
    z-index: 20;
    backdrop-filter: blur(10px);
  }

  #hud h1 {
    display: flex;
    align-items: center;
    gap: 6px;
    color: var(--accent);
    font-size: 18px;
    margin-bottom: 10px;
    letter-spacing: 1px;
  }

  .hud-logo {
    width: 80px;
    height: 80px;
    display: block;
    flex: 0 0 auto;
  }

  #hud-nav {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    margin: -2px 0 12px;
  }

  #hud-nav a {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-height: 30px;
    padding: 0 10px;
    background: rgba(19, 19, 31, 0.92);
    border: 1px solid var(--panel-border);
    border-radius: 999px;
    color: var(--text);
    text-decoration: none;
    font-size: 11px;
    letter-spacing: 0.02em;
  }

  #hud-nav a:hover {
    border-color: #4a7fd4;
    color: var(--accent-2);
  }

  #hud-nav a.active {
    border-color: var(--accent);
    color: var(--accent-2);
  }

  #hud .stat { color: #a6adc8; margin-bottom: 2px; }
  #hud .stat span { color: var(--text); }

  #universe-row,
  #coord-panel,
  #galaxy-selector {
    margin-top: 12px;
    padding-top: 10px;
    border-top: 1px solid var(--panel-border);
  }

  #universe-row {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-top: 0;
    padding-top: 0;
    padding-bottom: 10px;
  }

  #universe-row label,
  #coord-panel h3,
  #galaxy-selector h3 {
    color: var(--muted);
    font-size: 10px;
    text-transform: uppercase;
    letter-spacing: 1px;
    margin-bottom: 7px;
  }

  #universe-row label {
    margin-bottom: 0;
    white-space: nowrap;
  }

  #universe-select,
  .coord-row input {
    width: 100%;
    min-width: 0;
    background: #13131f;
    border: 1px solid var(--panel-border);
    border-radius: 5px;
    color: var(--text);
    font-size: 12px;
    padding: 5px 7px;
    outline: none;
  }

  #universe-select:focus,
  .coord-row input:focus {
    border-color: #4a7fd4;
  }

  .coord-form {
    display: flex;
    flex-direction: column;
    gap: 8px;
  }
  .coord-block + .coord-block {
    margin-top: 12px;
    padding-top: 12px;
    border-top: 1px solid rgba(49, 50, 68, 0.7);
  }
  .coord-label {
    color: #a6adc8;
    font-size: 11px;
    margin-bottom: 6px;
  }

  .coord-row {
    display: flex;
    align-items: center;
    gap: 6px;
  }

  .coord-row span {
    color: #585b70;
    font-size: 11px;
  }

  #coord-submit {
    background: #1b2b55;
    border: 1px solid #3d5f9e;
    border-radius: 6px;
    color: var(--text);
    cursor: pointer;
    font-size: 12px;
    padding: 6px 10px;
  }

  #coord-submit:hover {
    border-color: var(--accent);
  }

  #coord-hint,
  .coord-hint-secondary {
    color: #585b70;
    font-size: 10px;
    line-height: 1.4;
  }

  #galaxy-buttons {
    display: flex;
    flex-wrap: wrap;
    gap: 5px;
  }

  .gal-btn {
    padding: 3px 9px;
    border-radius: 5px;
    border: 1px solid var(--panel-border);
    background: transparent;
    color: var(--muted);
    font-size: 11px;
    cursor: pointer;
    transition: all 0.15s;
  }

  .gal-btn:hover { border-color: #4a7fd4; color: var(--accent); }
  .gal-btn.active { background: #1e3a6e; border-color: var(--accent); color: var(--text); }
  .gal-btn.all-btn { color: #a6adc8; border-color: #45475a; }
  .gal-btn.all-btn.active { background: #2a2a3e; border-color: var(--text); }

  #loading {
    position: fixed;
    inset: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-direction: column;
    gap: 16px;
    background: #03030f;
    z-index: 999;
  }

  #loading h2 { color: var(--accent); font-size: 22px; letter-spacing: 2px; }

  .spinner {
    width: 40px;
    height: 40px;
    border: 3px solid #313244;
    border-top-color: var(--accent);
    border-radius: 50%;
    animation: spin 0.8s linear infinite;
  }

  @keyframes spin { to { transform: rotate(360deg); } }

  #legend {
    position: fixed;
    bottom: 16px;
    right: 16px;
    background: var(--panel);
    border: 1px solid var(--panel-border);
    border-radius: 8px;
    padding: 10px 14px;
    font-size: 11px;
    color: var(--muted);
    z-index: 20;
    backdrop-filter: blur(10px);
  }

  #legend h3 { color: var(--accent); margin-bottom: 6px; font-size: 12px; }

  .legend-row {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-bottom: 4px;
  }

  .legend-dot {
    width: 10px;
    height: 10px;
    border-radius: 50%;
    flex-shrink: 0;
  }

  .legend-frame {
    width: 12px;
    height: 12px;
    border: 2px solid rgba(153, 255, 191, 0.82);
    border-radius: 3px;
    box-shadow: 0 0 8px rgba(102, 255, 153, 0.22);
    background: rgba(102, 255, 153, 0.05);
    flex-shrink: 0;
  }

  #zoom-controls {
    position: fixed;
    bottom: 16px;
    left: 16px;
    display: flex;
    flex-direction: column;
    gap: 4px;
    z-index: 20;
  }

  #zoom-controls button {
    width: 32px;
    height: 32px;
    background: var(--panel);
    border: 1px solid var(--panel-border);
    border-radius: 6px;
    color: var(--accent);
    font-size: 18px;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    backdrop-filter: blur(10px);
  }

  #zoom-controls button:hover {
    border-color: #4a7fd4;
  }

  @media (max-width: 860px) {
    #hud {
      min-width: 0;
      max-width: calc(100vw - 32px);
    }
  }
</style>
<script type="importmap">
{
  "imports": {
    "three": "https://cdn.jsdelivr.net/npm/three@0.180.0/build/three.module.js",
    "three/addons/": "https://cdn.jsdelivr.net/npm/three@0.180.0/examples/jsm/"
  }
}
</script>
</head>
<body>
  <div id="loading">
    <div class="spinner"></div>
    <h2>OGMap 3D loading…</h2>
  </div>

  <div id="scene-host"></div>
  <div id="tooltip"></div>

  <div id="hud">
    <h1><img class="hud-logo" src="assets/branding/android-chrome-192x192.png" alt="OGMap">3D</h1>
    <div id="hud-nav">
      <a href="index.php">Home</a>
      <a href="map.php">2D Map</a>
      <a href="map3d.php" class="active">3D Map</a>
    </div>

    <div id="universe-row">
      <label>Universe</label>
      <select id="universe-select"><option value="">Loading…</option></select>
    </div>

    <div class="stat">Galaxies: <span id="stat-g">–</span></div>
    <div class="stat">Systems: <span id="stat-s">–</span></div>
    <div class="stat">Planets: <span id="stat-p">–</span></div>
    <div class="stat" style="margin-top:8px;font-size:10px;color:#45475a;">Left Drag = Pan · Middle/Right = Rotate · Wheel = Zoom</div>

    <div id="coord-panel">
      <h3>Coordinates</h3>
      <div class="coord-block">
        <div class="coord-label">Saved Start Position</div>
        <form id="start-coord-form" class="coord-form">
          <div class="coord-row">
            <input id="start-galaxy" type="number" min="1" max="99" placeholder="G">
            <span>:</span>
            <input id="start-system" type="number" min="1" max="499" placeholder="S">
            <span>:</span>
            <input id="start-position" type="number" min="1" max="15" placeholder="P">
          </div>
          <button id="coord-submit" type="submit">Save Start</button>
          <div id="coord-hint">These coordinates are stored in a cookie and are focused automatically when the map opens.</div>
        </form>
      </div>
      <div class="coord-block">
        <div class="coord-label">Navigation</div>
        <form id="nav-coord-form" class="coord-form">
          <div class="coord-row">
            <input id="nav-galaxy" type="number" min="1" max="99" placeholder="G">
            <span>:</span>
            <input id="nav-system" type="number" min="1" max="499" placeholder="S">
            <span>:</span>
            <input id="nav-position" type="number" min="1" max="15" placeholder="P">
          </div>
          <div class="coord-hint-secondary">These coordinates are used only for temporary navigation and are not saved.</div>
        </form>
      </div>
    </div>

    <div id="galaxy-selector">
      <h3>Galaxy</h3>
      <div id="galaxy-buttons">
        <button class="gal-btn all-btn active" data-gal="all">All</button>
      </div>
    </div>
  </div>

  <div id="legend">
    <h3>Legend</h3>
    <div class="legend-row"><div class="legend-frame"></div> Inactive Player</div>
  </div>

  <div id="zoom-controls">
    <button id="btn-zoom-in">+</button>
    <button id="btn-zoom-out">−</button>
    <button id="btn-zoom-fit" title="Reset" style="font-size:13px">⊙</button>
  </div>

  <script type="module" src="map3d.js"></script>
</body>
</html>
