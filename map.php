<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>OGMap – Galaxy Map</title>
<link rel="icon" type="image/x-icon" href="assets/branding/favicon.ico">
<link rel="icon" type="image/png" sizes="16x16" href="assets/branding/favicon-16x16.png">
<link rel="icon" type="image/png" sizes="32x32" href="assets/branding/favicon-32x32.png">
<link rel="icon" type="image/png" sizes="48x48" href="assets/branding/favicon-48x48.png">
<link rel="apple-touch-icon" sizes="180x180" href="assets/branding/apple-touch-icon.png">
<link rel="manifest" href="assets/branding/site.webmanifest">
<style>
  * { margin: 0; padding: 0; box-sizing: border-box; }

  body {
    background:
      linear-gradient(rgba(2, 4, 14, 0.84), rgba(2, 4, 14, 0.9)),
      radial-gradient(circle at top, rgba(24, 42, 90, 0.26), transparent 45%),
      url('assets/map/nebularium.jpg') center center / cover no-repeat,
      #03030f;
    color: #cdd6f4;
    font-family: 'Segoe UI', sans-serif;
    overflow: hidden;
    width: 100vw; height: 100vh;
  }

  #map-svg {
    width: 100%; height: 100%;
    cursor: grab;
  }
  #map-svg:active { cursor: grabbing; }

  /* ── Galaxie ── */
  .galaxy-glow {
    fill: radial-gradient(circle, #1a2a6c, transparent);
  }
  .galaxy-label {
    fill: #89b4fa;
    font-size: 28px;
    font-weight: bold;
    text-anchor: middle;
    pointer-events: none;
    letter-spacing: 2px;
  }
  .galaxy-divider {
    stroke: rgba(143, 180, 250, 0.22);
    stroke-width: 1;
    stroke-linecap: round;
    pointer-events: none;
  }

  /* ── System ── */
  .system-halo {
    fill: rgba(74, 127, 212, 0.1);
  }
  .system-aura {
    fill: rgba(110, 168, 255, 0.05);
  }
  .system-orbit {
    fill: none;
    stroke: rgba(132, 163, 224, 0.12);
    stroke-width: 0.65;
  }
  .system-star-glow {
    fill: rgba(255, 205, 120, 0.16);
    filter: blur(4px);
    pointer-events: none;
  }
  .system-star-glow--outer {
    fill: rgba(255, 184, 88, 0.08);
    filter: blur(9px);
  }
  .system-star-core {
    fill: #ffd36b;
    stroke: rgba(255, 238, 182, 0.7);
    stroke-width: 1;
  }
  .system-star-flare {
    stroke: rgba(255, 214, 128, 0.32);
    stroke-width: 1.2;
    stroke-linecap: round;
  }
  .system-star-sprite {
    pointer-events: none;
    filter: drop-shadow(0 0 6px rgba(255, 205, 120, 0.3));
  }
  .system-label {
    fill: #89b4fa;
    font-size: 10px;
    text-anchor: middle;
    pointer-events: none;
    opacity: 0.7;
  }
  .system-major-label {
    fill: rgba(174, 205, 255, 0.92);
    font-size: 24px;
    font-weight: 700;
    text-anchor: middle;
    letter-spacing: 1px;
    pointer-events: none;
    paint-order: stroke;
    stroke: rgba(3, 8, 22, 0.86);
    stroke-width: 4px;
    opacity: 0;
  }

  /* ── Planet ── */
  .planet-dot {
    cursor: pointer;
    transition: r 0.15s;
  }
  .planet-dot:hover { opacity: 0.9; }
  .planet-dot.empty { fill: #313244; }
  .planet-dot.planet { fill: #89dceb; }
  .planet-sprite {
    pointer-events: none;
    opacity: 1;
  }
  .farm-overlay {
    fill: rgba(102, 255, 153, 0.18);
    stroke: rgba(153, 255, 191, 0.6);
    stroke-width: 0.8;
    pointer-events: none;
  }
  .moon-sprite {
    cursor: pointer;
  }
  .moon-dot { fill: #cdd6f4; opacity: 0.6; pointer-events: none; }

  /* ── Tooltip ── */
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

  /* ── HUD ── */
  #hud {
    position: fixed;
    top: 16px; left: 16px;
    background: rgba(10,12,30,0.85);
    border: 1px solid #313244;
    border-radius: 8px;
    padding: 12px 16px;
    font-size: 12px;
    color: #6c7086;
    min-width: 200px;
  }
  #hud h1 {
    display: flex;
    align-items: center;
    gap: 6px;
    color: #89b4fa;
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
    border: 1px solid #313244;
    border-radius: 999px;
    color: #cdd6f4;
    text-decoration: none;
    font-size: 11px;
    letter-spacing: 0.02em;
  }
  #hud-nav a:hover {
    border-color: #4a7fd4;
    color: #89dceb;
  }
  #hud-nav a.active {
    border-color: #89b4fa;
    color: #89dceb;
  }
  #hud .stat { color: #a6adc8; margin-bottom: 2px; }
  #hud .stat span { color: #cdd6f4; }

  /* ── Universum-Selector ── */
  #universe-row {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-bottom: 10px;
    padding-bottom: 10px;
    border-bottom: 1px solid #313244;
  }
  #universe-row label {
    color: #6c7086;
    font-size: 10px;
    text-transform: uppercase;
    letter-spacing: 1px;
    white-space: nowrap;
  }
  #universe-select {
    flex: 1;
    background: #13131f;
    border: 1px solid #313244;
    border-radius: 5px;
    color: #cdd6f4;
    font-size: 12px;
    padding: 3px 7px;
    cursor: pointer;
    outline: none;
  }
  #universe-select:focus { border-color: #4a7fd4; }

  /* ── Koordinaten ── */
  #coord-panel {
    margin-top: 12px;
    padding-top: 10px;
    border-top: 1px solid #313244;
  }
  #coord-panel h3 {
    color: #6c7086;
    font-size: 10px;
    text-transform: uppercase;
    letter-spacing: 1px;
    margin-bottom: 7px;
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
  .coord-row input {
    width: 100%;
    min-width: 0;
    background: #13131f;
    border: 1px solid #313244;
    border-radius: 5px;
    color: #cdd6f4;
    font-size: 12px;
    padding: 5px 7px;
    outline: none;
  }
  .coord-row input:focus { border-color: #4a7fd4; }
  .coord-row span {
    color: #585b70;
    font-size: 11px;
  }
  #coord-submit {
    background: #1b2b55;
    border: 1px solid #3d5f9e;
    border-radius: 6px;
    color: #cdd6f4;
    cursor: pointer;
    font-size: 12px;
    padding: 6px 10px;
  }
  #coord-submit:hover { border-color: #89b4fa; }
  #coord-hint,
  .coord-hint-secondary {
    color: #585b70;
    font-size: 10px;
    line-height: 1.4;
  }

  /* ── Galaxie-Selector ── */
  #galaxy-selector {
    margin-top: 12px;
    border-top: 1px solid #313244;
    padding-top: 10px;
  }
  #galaxy-selector h3 {
    color: #6c7086;
    font-size: 10px;
    text-transform: uppercase;
    letter-spacing: 1px;
    margin-bottom: 7px;
  }
  #galaxy-buttons {
    display: flex;
    flex-wrap: wrap;
    gap: 5px;
  }
  .gal-btn {
    padding: 3px 9px;
    border-radius: 5px;
    border: 1px solid #313244;
    background: transparent;
    color: #6c7086;
    font-size: 11px;
    cursor: pointer;
    transition: all 0.15s;
  }
  .gal-btn:hover   { border-color: #4a7fd4; color: #89b4fa; }
  .gal-btn.active  { background: #1e3a6e; border-color: #89b4fa; color: #cdd6f4; }
  .gal-btn.all-btn { color: #a6adc8; border-color: #45475a; }
  .gal-btn.all-btn.active { background: #2a2a3e; border-color: #cdd6f4; color: #cdd6f4; }

  /* ── Loading ── */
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
  #loading h2 { color: #89b4fa; font-size: 22px; letter-spacing: 2px; }
  .spinner {
    width: 40px; height: 40px;
    border: 3px solid #313244;
    border-top-color: #89b4fa;
    border-radius: 50%;
    animation: spin 0.8s linear infinite;
  }
  @keyframes spin { to { transform: rotate(360deg); } }

  /* ── Legend ── */
  #legend {
    position: fixed;
    bottom: 16px; right: 16px;
    background: rgba(10,12,30,0.85);
    border: 1px solid #313244;
    border-radius: 8px;
    padding: 10px 14px;
    font-size: 11px;
    color: #6c7086;
  }
  #legend h3 { color: #89b4fa; margin-bottom: 6px; font-size: 12px; }
  .legend-row { display: flex; align-items: center; gap: 8px; margin-bottom: 4px; }
  .legend-dot { width: 10px; height: 10px; border-radius: 50%; flex-shrink: 0; }
  .legend-frame {
    width: 12px;
    height: 12px;
    border: 2px solid rgba(153, 255, 191, 0.82);
    border-radius: 3px;
    box-shadow: 0 0 8px rgba(102, 255, 153, 0.22);
    background: rgba(102, 255, 153, 0.05);
    flex-shrink: 0;
  }

  /* ── Zoom-Buttons ── */
  #zoom-controls {
    position: fixed;
    bottom: 16px; left: 16px;
    display: flex;
    flex-direction: column;
    gap: 4px;
  }
  #zoom-controls button {
    width: 32px; height: 32px;
    background: rgba(10,12,30,0.85);
    border: 1px solid #313244;
    border-radius: 6px;
    color: #89b4fa;
    font-size: 18px;
    cursor: pointer;
    display: flex; align-items: center; justify-content: center;
  }
  #zoom-controls button:hover { border-color: #4a7fd4; }
</style>
</head>
<body>

<div id="loading">
  <div class="spinner"></div>
  <h2>OGMap loading…</h2>
</div>

<svg id="map-svg"></svg>

<div id="tooltip"></div>

<div id="hud">
  <h1><img class="hud-logo" src="assets/branding/android-chrome-192x192.png" alt="OGMap"></h1>
  <div id="hud-nav">
    <a href="index.php">Home</a>
    <a href="map.php" class="active">2D Map</a>
    <a href="map3d.php">3D Map</a>
  </div>

  <div id="universe-row">
    <label>Universe</label>
    <select id="universe-select"><option value="">Loading…</option></select>
  </div>

  <div class="stat">Galaxies: <span id="stat-g">–</span></div>
  <div class="stat">Systems: <span id="stat-s">–</span></div>
  <div class="stat">Planets: <span id="stat-p">–</span></div>
  <div class="stat" style="margin-top:8px;font-size:10px;color:#45475a;">Scroll = Zoom · Drag = Pan</div>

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

<script src="https://cdnjs.cloudflare.com/ajax/libs/d3/7.9.0/d3.min.js"></script>
<script>
// ── Konfiguration ─────────────────────────────────────────────────────────────
const API_URL       = 'api/map.php';
const DEFAULT_UNI   = 's271-de';
const COOKIE_NAME   = 'ogmap_universe';
const TARGET_COOKIE = 'ogmap_target_coord';
const OGAME_HOST_SUFFIX = '.ogame.gameforge.com';
const FILE_WATCH_INTERVAL_MS = 5000;
const FILE_WATCH_URLS = ['map.php'];

function textSignature(text) {
  let hash = 2166136261;
  for (let i = 0; i < text.length; i++) {
    hash ^= text.charCodeAt(i);
    hash = Math.imul(hash, 16777619);
  }
  return `${text.length}:${hash >>> 0}`;
}

function buildWatchUrl(path) {
  const url = new URL(path, window.location.href);
  url.searchParams.set('_ogmap_watch', Date.now().toString());
  return url.toString();
}

async function fetchFileSignature(path) {
  const response = await fetch(buildWatchUrl(path), {
    cache: 'no-store',
    credentials: 'same-origin',
  });
  if (!response.ok) {
    throw new Error(`watch failed for ${path}: ${response.status}`);
  }
  return textSignature(await response.text());
}

function startAutoReloadWatcher(paths) {
  const known = new Map();

  const poll = async () => {
    try {
      const signatures = await Promise.all(paths.map(fetchFileSignature));
      let changed = false;

      paths.forEach((path, index) => {
        const next = signatures[index];
        const prev = known.get(path);
        if (prev && prev !== next) {
          changed = true;
        }
        known.set(path, next);
      });

      if (changed) {
        window.location.reload();
      }
    } catch (error) {
      console.warn('[OGMap] Auto-reload watcher:', error.message);
    }
  };

  poll();
  window.setInterval(poll, FILE_WATCH_INTERVAL_MS);
}

// ── Cookie-Helpers ────────────────────────────────────────────────────────────
function setCookie(name, value, days = 365) {
  const d = new Date();
  d.setTime(d.getTime() + days * 86400000);
  document.cookie = `${name}=${encodeURIComponent(value)};expires=${d.toUTCString()};path=/`;
}
function getCookie(name) {
  const match = document.cookie.match(new RegExp('(?:^|; )' + name + '=([^;]*)'));
  return match ? decodeURIComponent(match[1]) : null;
}

// Lineare Zickzack-Anordnung: unten/oben/unten/oben
const GALAXY_ROW_GAP     = 1080;
const GALAXY_PADDING_X   = 80;
const GALAXY_PADDING_Y   = 132;
const GALAXY_BAND_HEIGHT = 310;
const SYSTEM_RENDER_SCALE = 0.6;
const SYSTEM_STAGGER_STEP_X = 94;
const SYSTEM_STAGGER_UP_Y = -68;
const SYSTEM_STAGGER_DOWN_Y = 46;
const SYSTEM_WIDTH      = 210;
const SYSTEM_HEIGHT     = 210;
const HELIOSPHERE_RADIUS = 84;
const HELIOSPHERE_GLOW_RADIUS = 108;
const ORBIT_BASE_RADIUS = 28;
const ORBIT_STEP        = 4.4;
const PLANET_RADIUS     = 3.8;
const MOON_RADIUS       = 2;
const PLANET_IMAGE_SIZE = 11.2;
const MOON_ORBIT_RADIUS = 10;
const MOON_IMAGE_SIZE   = 4.2;
const SUN_IMAGE_SIZE    = 38;
const STARFIELD_WIDTH   = 52000;
const STARFIELD_HEIGHT  = 5000;
const SUN_VARIANTS = [
  { path: 'assets/suns/sun-red.png', weight: 46 },
  { path: 'assets/suns/sun-orange.png', weight: 14 },
  { path: 'assets/suns/sun-amber.png', weight: 14 },
  { path: 'assets/suns/sun-gold.png', weight: 14 },
  { path: 'assets/suns/sun-white.png', weight: 7 },
  { path: 'assets/suns/sun-bluewhite.png', weight: 3 },
  { path: 'assets/suns/sun-blue.png', weight: 2 },
];

// Allianz-Farben (wird dynamisch erweitert)
const ALLIANCE_COLORS = [
  '#f38ba8','#a6e3a1','#f9e2af','#89dceb',
  '#cba6f7','#fab387','#94e2d5','#eba0ac',
];
const allianceColorMap = {};
let colorIndex = 0;
const imageStatusCache = new Map();
const renderState = {
  galaxyLabels: [],
  majorLabels: [],
};
let pendingZoomVisibilityK = null;
let zoomVisibilityRaf = 0;
let selectedGalaxy = 'all';

function getAllianceColor(allianceId) {
  if (!allianceId) return '#89dceb';
  if (!allianceColorMap[allianceId]) {
    allianceColorMap[allianceId] = ALLIANCE_COLORS[colorIndex % ALLIANCE_COLORS.length];
    colorIndex++;
  }
  return allianceColorMap[allianceId];
}

function galaxyPosition(index) {
  return {
    x: 0,
    y: index * GALAXY_ROW_GAP,
  };
}

function galaxyBandSize(totalSystems) {
  const width = Math.max(
    SYSTEM_WIDTH * SYSTEM_RENDER_SCALE,
    (Math.max(totalSystems, 1) - 1) * SYSTEM_STAGGER_STEP_X + SYSTEM_WIDTH * SYSTEM_RENDER_SCALE
  ) + GALAXY_PADDING_X * 2;
  return { width, height: GALAXY_BAND_HEIGHT };
}

function systemPosition(index, totalSystems) {
  return {
    x: index * SYSTEM_STAGGER_STEP_X,
    y: index % 2 === 0 ? SYSTEM_STAGGER_DOWN_Y : SYSTEM_STAGGER_UP_Y,
  };
}

function systemNoise(...parts) {
  const seed = parts.join(':');
  let hash = 2166136261;
  for (let i = 0; i < seed.length; i++) {
    hash ^= seed.charCodeAt(i);
    hash = Math.imul(hash, 16777619);
  }
  return ((hash >>> 0) % 10000) / 10000;
}

function isKnownPlanet(planet) {
  return !(planet.type === 'empty' || !planet.player_id);
}

function getRenderedPlanets(planets) {
  return planets
    .filter(isKnownPlanet)
    .sort((a, b) => (a.pos || 0) - (b.pos || 0))
    .map(planet => ({ planet, orbitIndex: Math.max(0, (planet.pos || 1) - 1) }));
}

function orbitSpreadBoost(totalPlanets) {
  const total = Math.max(totalPlanets, 1);
  return total <= 4 ? 1.18 : total <= 8 ? 1.08 : 1;
}

// ── Planeten-Positionen innerhalb eines Systems ───────────────────────────────
function planetPosition(galaxyId, systemId, planet, orbitIndex, totalPlanets) {
  const angle = systemNoise(galaxyId, systemId, planet.pos, 'angle') * Math.PI * 2;
  const spreadBoost = orbitSpreadBoost(totalPlanets);
  const radius = (ORBIT_BASE_RADIUS + orbitIndex * ORBIT_STEP) * spreadBoost;
  return {
    x: Math.cos(angle) * radius,
    y: -Math.sin(angle) * radius,
  };
}

function planetAssetPath(imageKey) {
  if (!imageKey) return null;
  return `assets/planets/${encodeURIComponent(imageKey)}.png`;
}

function planetImageHref(planet) {
  if (planet.image_url) return planet.image_url;
  return planetAssetPath(planet.image);
}

function moonImageHref(planet) {
  if (planet.moon_image_url) return planet.moon_image_url;
  return planetAssetPath(planet.moon_image);
}

function loadImageStatus(imagePath) {
  if (!imagePath) return Promise.resolve(false);
  if (imageStatusCache.has(imagePath)) {
    return imageStatusCache.get(imagePath);
  }

  const statusPromise = new Promise(resolve => {
    const probe = new Image();
    probe.decoding = 'async';
    probe.onload = () => resolve(true);
    probe.onerror = () => resolve(false);
    probe.src = imagePath;
  });

  imageStatusCache.set(imagePath, statusPromise);
  return statusPromise;
}

function isInactiveFarm(planet) {
  return typeof planet.player_status === 'string' && planet.player_status.includes('i');
}

function ogameGalaxyUrl(universe, galaxyId, systemId, position) {
  const params = new URLSearchParams({
    page: 'ingame',
    component: 'galaxy',
    galaxy: String(galaxyId),
    system: String(systemId),
  });
  if (Number.isInteger(position)) {
    params.set('position', String(position));
  }
  return `https://${universe}${OGAME_HOST_SUFFIX}/game/index.php?${params.toString()}`;
}

function openOgameGalaxy(universe, galaxyId, systemId, position) {
  window.open(ogameGalaxyUrl(universe, galaxyId, systemId, position), '_blank', 'noopener');
}

function parseTarget(value) {
  if (!value) return null;
  const match = String(value).trim().match(/^(\d+):(\d+)(?::(\d+))?$/);
  if (!match) return null;
  const galaxy = parseInt(match[1], 10);
  const system = parseInt(match[2], 10);
  const position = match[3] ? parseInt(match[3], 10) : null;
  if (!Number.isInteger(galaxy) || !Number.isInteger(system)) return null;
  if (galaxy < 1 || system < 1 || system > 499) return null;
  if (position !== null && (position < 1 || position > 15)) return null;
  return { galaxy, system, position };
}

function formatTarget(target) {
  if (!target) return '';
  return [target.galaxy, target.system, target.position || ''].filter(Boolean).join(':');
}

function populateTargetForm(prefix, target) {
  document.getElementById(`${prefix}-galaxy`).value = target?.galaxy ?? '';
  document.getElementById(`${prefix}-system`).value = target?.system ?? '';
  document.getElementById(`${prefix}-position`).value = target?.position ?? '';
}

function getTargetFromForm(prefix) {
  const galaxy = parseInt(document.getElementById(`${prefix}-galaxy`).value, 10);
  const system = parseInt(document.getElementById(`${prefix}-system`).value, 10);
  const positionRaw = document.getElementById(`${prefix}-position`).value;
  const position = positionRaw === '' ? null : parseInt(positionRaw, 10);
  if (!Number.isInteger(galaxy) || !Number.isInteger(system)) return null;
  return parseTarget(`${galaxy}:${system}${position ? `:${position}` : ''}`);
}

function addPlanetSprite(planetG, imagePath) {
  loadImageStatus(imagePath).then(ok => {
    if (!ok || !planetG.node()?.isConnected) return;
    planetG.append('image')
      .attr('class', 'planet-sprite')
      .attr('href', imagePath)
      .attr('x', -PLANET_IMAGE_SIZE / 2)
      .attr('y', -PLANET_IMAGE_SIZE / 2)
      .attr('width', PLANET_IMAGE_SIZE)
      .attr('height', PLANET_IMAGE_SIZE)
      .attr('preserveAspectRatio', 'xMidYMid meet');
  });
}

function systemSunAsset(galaxyId, systemId) {
  const roll = systemNoise(galaxyId, systemId, 'sun-variant');
  const totalWeight = SUN_VARIANTS.reduce((sum, variant) => sum + variant.weight, 0);
  let cursor = 0;
  for (const variant of SUN_VARIANTS) {
    cursor += variant.weight / totalWeight;
    if (roll <= cursor) return variant.path;
  }
  return SUN_VARIANTS[SUN_VARIANTS.length - 1].path;
}

function addSystemSunSprite(sysG, fallbackG, imagePath) {
  loadImageStatus(imagePath).then(ok => {
    if (!sysG.node()?.isConnected || !fallbackG.node()?.isConnected) return;
    if (!ok) {
      fallbackG.attr('opacity', 1);
      return;
    }

    sysG.append('image')
      .attr('class', 'system-star-sprite')
      .attr('href', imagePath)
      .attr('x', -SUN_IMAGE_SIZE / 2)
      .attr('y', -SUN_IMAGE_SIZE / 2)
      .attr('width', SUN_IMAGE_SIZE)
      .attr('height', SUN_IMAGE_SIZE)
      .attr('preserveAspectRatio', 'xMidYMid meet');
    fallbackG.attr('opacity', 0);
  });
}

function orbitRadiiForSystem(renderedPlanets) {
  const spreadBoost = orbitSpreadBoost(renderedPlanets.length);
  return renderedPlanets.map(entry => (
    ORBIT_BASE_RADIUS + entry.orbitIndex * ORBIT_STEP
  ) * spreadBoost);
}

// ── Hauptprogramm ─────────────────────────────────────────────────────────────
const svg     = d3.select('#map-svg');
const tooltip = document.getElementById('tooltip');
const startCoordForm = document.getElementById('start-coord-form');
const navCoordForm = document.getElementById('nav-coord-form');
const W       = window.innerWidth;
const H       = window.innerHeight;
let currentGalaxies = [];
let pinnedTooltip = null;

svg.attr('width', W).attr('height', H);
document.addEventListener('click', event => {
  const clickedTooltip = event.target.closest('#tooltip');
  const clickedPlanet = event.target.closest('.planet-hitbox');
  if (!clickedTooltip && !clickedPlanet) {
    pinnedTooltip = null;
    hideTooltip();
  }
});

// Zoom-Verhalten
const zoom = d3.zoom()
  .scaleExtent([0.05, 12])
  .on('zoom', e => {
    g.attr('transform', e.transform);
    scheduleZoomVisibility(e.transform.k);
  });

svg.call(zoom);

// Haupt-Gruppe
const g = svg.append('g');

// Hintergrund-Sterne
const starG = g.append('g').attr('class', 'stars');
for (let i = 0; i < 600; i++) {
  const rx = (Math.random() - 0.5) * STARFIELD_WIDTH;
  const ry = (Math.random() - 0.5) * STARFIELD_HEIGHT;
  starG.append('circle')
    .attr('cx', rx).attr('cy', ry)
    .attr('r', Math.random() * 1.2 + 0.2)
    .attr('fill', `rgba(200,210,255,${Math.random() * 0.5 + 0.1})`);
}

// ── Universum-Dropdown befüllen ───────────────────────────────────────────────
const uniSelect   = document.getElementById('universe-select');
const requestParams = new URLSearchParams(window.location.search);
const requestedUni = requestParams.get('universe') || null;
const requestedTarget = parseTarget(requestParams.get('target')) ||
  parseTarget(window.location.hash.replace(/^#/, ''));
const savedUni    = requestedUni || getCookie(COOKIE_NAME) || DEFAULT_UNI;
const savedTarget = requestedTarget || parseTarget(getCookie(TARGET_COOKIE));

startAutoReloadWatcher(FILE_WATCH_URLS);

setCookie(COOKIE_NAME, savedUni);

if (requestedUni) {
  setCookie(COOKIE_NAME, requestedUni);
}
if (requestedTarget) {
  setCookie(TARGET_COOKIE, formatTarget(requestedTarget));
}

populateTargetForm('start', savedTarget);
populateTargetForm('nav', savedTarget);

fetch(`${API_URL}?universes=1`)
  .then(r => r.json())
  .then(universeOptions => {
    uniSelect.innerHTML = '';
    // Falls gespeichertes Uni nicht in der Liste: trotzdem als Option hinzufügen
    const normalized = normalizeUniverseOptions(universeOptions);
    const hasSavedUni = normalized.some(option => option.id === savedUni);
    const list = hasSavedUni
      ? normalized
      : [{ id: savedUni, label: savedUni }, ...normalized];
    list.forEach(option => {
      const opt = document.createElement('option');
      opt.value = option.id;
      opt.textContent = option.label;
      opt.selected = (option.id === savedUni);
      uniSelect.appendChild(opt);
    });
    // Karte mit gespeichertem Universum laden
    loadMap(savedUni);
  })
  .catch(() => {
    // Fallback: direkt mit Default laden
    uniSelect.innerHTML = `<option value="${DEFAULT_UNI}" selected>${DEFAULT_UNI}</option>`;
    setCookie(COOKIE_NAME, DEFAULT_UNI);
    loadMap(DEFAULT_UNI);
  });

// Wechsel → Cookie speichern + Karte neu laden
uniSelect.addEventListener('change', function() {
  setCookie(COOKIE_NAME, this.value);
  loadMap(this.value);
});

function normalizeUniverseOptions(universeOptions) {
  if (!Array.isArray(universeOptions)) {
    return [];
  }

  return universeOptions
    .map(option => {
      if (typeof option === 'string') {
        return { id: option, label: option };
      }
      if (!option || typeof option !== 'object' || typeof option.id !== 'string') {
        return null;
      }
      return {
        id: option.id,
        label: typeof option.label === 'string' && option.label ? option.label : option.id,
      };
    })
    .filter(Boolean);
}

startCoordForm.addEventListener('submit', function(event) {
  event.preventDefault();
  const target = getTargetFromForm('start');
  if (!target) {
    alert('Please enter valid coordinates in the format G:S or G:S:P.');
    return;
  }
  setCookie(TARGET_COOKIE, formatTarget(target));
  populateTargetForm('nav', target);
  focusTarget(target, { duration: 600, galaxyOnly: false });
});

navCoordForm.addEventListener('input', function() {
  const target = getTargetFromForm('nav');
  if (!target) return;
  focusTarget(target, { duration: 350, galaxyOnly: false });
});

// ── Daten laden & rendern ─────────────────────────────────────────────────────
function loadMap(universe) {
  document.getElementById('stat-g').textContent = '–';
  document.getElementById('stat-s').textContent = '–';
  document.getElementById('stat-p').textContent = '–';
  selectedGalaxy = 'all';
  document.getElementById('galaxy-buttons').innerHTML =
    '<button class="gal-btn all-btn active" data-gal="all">All</button>';

  fetch(`${API_URL}?universe=${encodeURIComponent(universe)}`)
  .then(r => r.json())
  .then(galaxies => {
    document.getElementById('loading').style.display = 'none';
    currentGalaxies = galaxies;
    renderGalaxyButtons(galaxies);
    renderVisibleGalaxies();

    const target = getTargetFromForm('start') || savedTarget;
    if (!focusTarget(target, { duration: 0, galaxyOnly: false })) {
      fitToSelection(svg.selectAll('.galaxy'), 0);
    }

    // Zoom-Level-abhängige Sichtbarkeit
    applyZoomVisibility(d3.zoomTransform(svg.node()).k);
  })
  .catch(err => {
    document.getElementById('loading').style.display = 'none';
    alert('Error loading data: ' + err.message);
  });
} // end loadMap

function renderGalaxyButtons(galaxies) {
  const btnContainer = document.getElementById('galaxy-buttons');
  galaxies.forEach(galaxy => {
    const btn = document.createElement('button');
    btn.className = 'gal-btn';
    btn.dataset.gal = galaxy.id;
    btn.textContent = `G${galaxy.id}`;
    btnContainer.appendChild(btn);
  });

  btnContainer.onclick = function(event) {
    const btn = event.target.closest('.gal-btn');
    if (!btn) return;

    selectedGalaxy = btn.dataset.gal;
    syncGalaxyButtons();
    renderVisibleGalaxies();

    const visible = svg.selectAll('.galaxy');
    if (!visible.empty()) fitToSelection(visible);
  };

  syncGalaxyButtons();
}

function syncGalaxyButtons() {
  document.querySelectorAll('#galaxy-buttons .gal-btn').forEach(button => {
    button.classList.toggle('active', String(button.dataset.gal) === String(selectedGalaxy));
  });
}

function getRenderedGalaxies() {
  return selectedGalaxy === 'all'
    ? currentGalaxies
    : currentGalaxies.filter(galaxy => String(galaxy.id) === String(selectedGalaxy));
}

function renderVisibleGalaxies() {
  const galaxies = getRenderedGalaxies();

  g.selectAll('.galaxy').remove();
  svg.select('defs').remove();
  renderState.galaxyLabels = [];
  renderState.majorLabels = [];

  let totalSystems = 0;
  let totalPlanets = 0;

  galaxies.forEach((galaxy, galaxyIndex) => {
    const gPos = galaxyPosition(galaxyIndex);
    const gx = gPos.x;
    const gy = gPos.y;
    const systemCount = galaxy.systems.length;
    const galaxyBand = galaxyBandSize(systemCount);
    totalSystems += systemCount;

    const defs = svg.select('defs').empty() ? svg.append('defs') : svg.select('defs');
    const gradId = `glow-${galaxy.id}`;
    const grad = defs.append('radialGradient').attr('id', gradId);
    grad.append('stop').attr('offset', '0%').attr('stop-color', '#1a3a8c').attr('stop-opacity', 0.4);
    grad.append('stop').attr('offset', '100%').attr('stop-color', '#03030f').attr('stop-opacity', 0);

    const systemGradId = `system-helio-${galaxy.id}`;
    const systemGrad = defs.append('radialGradient')
      .attr('id', systemGradId)
      .attr('cx', '50%')
      .attr('cy', '50%')
      .attr('r', '50%');
    systemGrad.append('stop').attr('offset', '0%').attr('stop-color', '#9cc7ff').attr('stop-opacity', 0.2);
    systemGrad.append('stop').attr('offset', '45%').attr('stop-color', '#5a88d7').attr('stop-opacity', 0.1);
    systemGrad.append('stop').attr('offset', '100%').attr('stop-color', '#5a88d7').attr('stop-opacity', 0);

    const galaxyG = g.append('g').attr('class', 'galaxy')
      .attr('transform', `translate(${gx},${gy})`)
      .attr('data-galaxy-id', String(galaxy.id));

    galaxyG.append('rect')
      .attr('x', -GALAXY_PADDING_X)
      .attr('y', -GALAXY_PADDING_Y)
      .attr('width', galaxyBand.width)
      .attr('height', galaxyBand.height)
      .attr('rx', Math.min(110, galaxyBand.height / 2))
      .attr('ry', Math.min(110, galaxyBand.height / 2))
      .attr('fill', `url(#${gradId})`);

    const galaxyLabel = galaxyG.append('text')
      .attr('class', 'galaxy-label')
      .attr('x', -GALAXY_PADDING_X)
      .attr('y', -GALAXY_PADDING_Y - 24)
      .text(`Galaxy ${galaxy.id}`);
    renderState.galaxyLabels.push(galaxyLabel.node());

    galaxyG.append('line')
      .attr('class', 'galaxy-divider')
      .attr('x1', -GALAXY_PADDING_X)
      .attr('x2', galaxyBand.width - GALAXY_PADDING_X)
      .attr('y1', -GALAXY_PADDING_Y - 44)
      .attr('y2', -GALAXY_PADDING_Y - 44);

    galaxy.systems.forEach((system, systemIndex) => {
      const pos = systemPosition(systemIndex, systemCount);
      const sx = pos.x;
      const sy = pos.y;

      if (system.id % 10 === 0) {
        const majorLabel = galaxyG.append('text')
          .attr('class', 'system-major-label')
          .attr('data-system-id', String(system.id))
          .attr('data-base-x', sx)
          .attr('data-base-y', sy - 92)
          .attr('x', sx)
          .attr('y', sy - 92)
          .text(system.id);
        renderState.majorLabels.push(majorLabel.node());
      }

      const sysG = galaxyG.append('g')
        .attr('class', 'system')
        .attr('transform', `translate(${sx},${sy}) scale(${SYSTEM_RENDER_SCALE})`)
        .attr('data-galaxy-id', String(galaxy.id))
        .attr('data-system-id', String(system.id));

      const renderedPlanets = getRenderedPlanets(system.planets);
      const orbitRadii = orbitRadiiForSystem(renderedPlanets);

      sysG.append('circle')
        .attr('class', 'system-aura')
        .attr('r', HELIOSPHERE_GLOW_RADIUS)
        .attr('fill', `url(#${systemGradId})`);

      sysG.append('circle')
        .attr('class', 'system-halo')
        .attr('r', HELIOSPHERE_RADIUS)
        .attr('fill', `url(#${systemGradId})`);

      orbitRadii.forEach(radius => {
        sysG.append('circle')
          .attr('class', 'system-orbit system-detail-layer')
          .attr('r', radius);
      });

      sysG.append('circle')
        .attr('class', 'system-star-glow')
        .attr('r', 26);

      sysG.append('circle')
        .attr('class', 'system-star-glow system-star-glow--outer')
        .attr('r', 38);

      const starFallback = sysG.append('g').attr('class', 'system-star-fallback');

      for (let ray = 0; ray < 8; ray++) {
        const angle = (Math.PI * 2 * ray) / 8 + systemNoise(galaxy.id, system.id, 'flare', ray) * 0.18;
        const inner = 10 + systemNoise(galaxy.id, system.id, 'flare-in', ray) * 4;
        const outer = 18 + systemNoise(galaxy.id, system.id, 'flare-out', ray) * 7;
        starFallback.append('line')
          .attr('class', 'system-star-flare')
          .attr('x1', Math.cos(angle) * inner)
          .attr('y1', -Math.sin(angle) * inner)
          .attr('x2', Math.cos(angle) * outer)
          .attr('y2', -Math.sin(angle) * outer);
      }

      starFallback.append('circle')
        .attr('class', 'system-star-core')
        .attr('r', 12);

      addSystemSunSprite(sysG, starFallback, systemSunAsset(galaxy.id, system.id));

      sysG.append('text')
        .attr('class', 'system-label system-detail-layer')
        .attr('y', HELIOSPHERE_RADIUS + 24)
        .text(system.id);

      const planets = system.planets;
      totalPlanets += planets.filter(p => p.type === 'planet').length;

      renderedPlanets.forEach(({ planet, orbitIndex }) => {
        const slotPos = planetPosition(galaxy.id, system.id, planet, orbitIndex, renderedPlanets.length);
        const px = slotPos.x;
        const py = slotPos.y;
        const isEmpty = false;
        const color = planet.alliance_id ? getAllianceColor(planet.alliance_id)
          : (isEmpty ? '#313244' : '#89dceb');

        const planetG = sysG.append('g')
          .attr('class', 'system-detail-layer')
          .attr('transform', `translate(${px},${py})`);
        planetG
          .attr('data-galaxy-id', String(galaxy.id))
          .attr('data-system-id', String(system.id))
          .attr('data-position', String(planet.pos || 0));

        if (isInactiveFarm(planet)) {
          planetG.append('circle')
            .attr('class', 'farm-overlay')
            .attr('r', Math.max(PLANET_IMAGE_SIZE * 0.72, 6.8));
        }

        const imagePath = !isEmpty ? planetImageHref(planet) : null;
        const marker = imagePath ? null : planetG.append('circle')
          .attr('class', `planet-dot ${isEmpty ? 'empty' : 'planet'}`)
          .attr('r', isEmpty ? PLANET_RADIUS * 0.7 : PLANET_RADIUS)
          .attr('fill', color)
          .attr('pointer-events', 'none');

        planetG.append('circle')
          .attr('class', 'planet-hitbox')
          .attr('r', Math.max(PLANET_IMAGE_SIZE, 12) / 2)
          .attr('fill', 'transparent')
          .on('mouseover', function(event) {
            showTooltip(event, planet, galaxy.id, system.id);
            if (marker) marker.attr('r', PLANET_RADIUS * 1.6);
          })
          .on('mouseout', function() {
            if (!pinnedTooltip || pinnedTooltip.galaxyId !== galaxy.id || pinnedTooltip.systemId !== system.id || pinnedTooltip.position !== planet.pos) {
              hideTooltip();
            }
            if (marker) marker.attr('r', isEmpty ? PLANET_RADIUS * 0.7 : PLANET_RADIUS);
          })
          .on('mousemove', function(event) {
            if (!pinnedTooltip) moveTooltip(event);
          })
          .on('click', function(event) {
            pinnedTooltip = {
              galaxyId: galaxy.id,
              systemId: system.id,
              position: planet.pos,
            };
            showTooltip(event, planet, galaxy.id, system.id, true);
            if (marker) marker.attr('r', PLANET_RADIUS * 1.6);
          });

        if (imagePath) {
          addPlanetSprite(planetG, imagePath);
        }

        if (planet.moon) {
          const moonAngle = systemNoise(galaxy.id, system.id, planet.pos, 'moon-angle') * Math.PI * 2;
          const mx = Math.cos(moonAngle) * MOON_ORBIT_RADIUS;
          const my = -Math.sin(moonAngle) * MOON_ORBIT_RADIUS;

          planetG.append('circle')
            .attr('class', 'system-orbit system-detail-layer')
            .attr('r', MOON_ORBIT_RADIUS)
            .attr('opacity', 0.5);

          const moonPath = moonImageHref(planet);
          if (!moonPath) {
            planetG.append('circle')
              .attr('class', 'moon-dot')
              .attr('cx', mx)
              .attr('cy', my)
              .attr('r', MOON_RADIUS);
          } else {
            const moonG = planetG.append('g').attr('transform', `translate(${mx},${my})`);
            loadImageStatus(moonPath).then(ok => {
              if (!ok || !moonG.node()?.isConnected) return;
              moonG.append('image')
                .attr('class', 'moon-sprite')
                .attr('href', moonPath)
                .attr('x', -MOON_IMAGE_SIZE / 2)
                .attr('y', -MOON_IMAGE_SIZE / 2)
                .attr('width', MOON_IMAGE_SIZE)
                .attr('height', MOON_IMAGE_SIZE)
                .attr('preserveAspectRatio', 'xMidYMid meet')
                .attr('pointer-events', 'none');
            });
          }
        }
      });
    });
  });

  document.getElementById('stat-g').textContent = galaxies.length;
  document.getElementById('stat-s').textContent = totalSystems;
  document.getElementById('stat-p').textContent = totalPlanets;

  applyZoomVisibility(d3.zoomTransform(svg.node()).k);
}

// ── Tooltip ───────────────────────────────────────────────────────────────────
function showTooltip(event, planet, galaxyId, systemId, persist = false) {
  const updated = planet.updated ? planet.updated.split(' ')[0] : '–';
  let html = `<div class="tt-coord">[${galaxyId}:${systemId}:${planet.pos}]</div>`;

  if (planet.type === 'empty' || !planet.player_id) {
    html += `<div class="tt-empty">Empty slot</div>`;
  } else {
    html += `<div class="tt-name">${planet.name || '(unknown)'}</div>`;
    html += `<div class="tt-player">👤 ${planet.player_name || planet.player_id}`;
    if (planet.player_status) html += ` <span style="color:#585b70">[${planet.player_status}]</span>`;
    html += `</div>`;
    if (planet.alliance_name) {
      html += `<div class="tt-alliance">⚔ ${planet.alliance_name}`;
      if (planet.alliance_tag) html += ` [${planet.alliance_tag}]`;
      html += `</div>`;
    }
    if (planet.moon) html += `<div class="tt-moon">🌙 Moon present</div>`;
    if (planet.debris_m > 0 || planet.debris_c > 0) {
      html += `<div class="tt-moon">🌌 DF: ${planet.debris_m.toLocaleString()} M / ${planet.debris_c.toLocaleString()} C</div>`;
    }
  }
  html += `<div class="tt-updated">Last scan: ${updated}</div>`;
  const ogameLink = ogameGalaxyUrl(uniSelect.value || savedUni, galaxyId, systemId, planet.pos);
  html += `<a class="tt-link" href="${ogameLink}" target="_blank" rel="noopener">Open in OGame</a>`;

  tooltip.innerHTML  = html;
  tooltip.style.display = 'block';
  if (!persist) {
    moveTooltip(event);
  } else {
    tooltip.style.left = Math.min(event.clientX + 18, window.innerWidth - 240) + 'px';
    tooltip.style.top = Math.min(event.clientY + 18, window.innerHeight - 200) + 'px';
  }
}

function moveTooltip(event) {
  const x = event.clientX + 16;
  const y = event.clientY - 10;
  tooltip.style.left = Math.min(x, window.innerWidth  - 220) + 'px';
  tooltip.style.top  = Math.min(y, window.innerHeight - 180) + 'px';
}

function hideTooltip() {
  if (pinnedTooltip) return;
  tooltip.style.display = 'none';
}

function focusTarget(target, options = {}) {
  if (!target || !currentGalaxies.length) return false;
  if (target.galaxy && selectedGalaxy !== 'all' && String(selectedGalaxy) !== String(target.galaxy)) {
    selectedGalaxy = String(target.galaxy);
    syncGalaxyButtons();
    renderVisibleGalaxies();
  }
  const renderedGalaxies = getRenderedGalaxies();
  const galaxyIndex = renderedGalaxies.findIndex(g => g.id === target.galaxy);
  if (galaxyIndex < 0) return false;
  const galaxy = renderedGalaxies[galaxyIndex];
  const systemIndex = galaxy.systems.findIndex(s => s.id === target.system);
  if (systemIndex < 0) return false;

  const galaxyBtn = document.querySelector(`#galaxy-buttons .gal-btn[data-gal="${target.galaxy}"]`);
  if (options.galaxyOnly && galaxyBtn) {
    galaxyBtn.click();
    return true;
  }

  const gx = galaxyPosition(galaxyIndex).x;
  const gy = galaxyPosition(galaxyIndex).y;
  const systemPos = systemPosition(systemIndex, galaxy.systems.length);
  const sx = systemPos.x;
  const sy = systemPos.y;
  let p = { x: 0, y: 0 };
  if (Number.isInteger(target.position)) {
    const renderedPlanets = getRenderedPlanets(galaxy.systems[systemIndex].planets);
    const renderEntry = renderedPlanets.find(entry => entry.planet.pos === target.position);
    if (renderEntry) {
      p = planetPosition(
        target.galaxy,
        target.system,
        renderEntry.planet,
        renderEntry.orbitIndex,
        renderedPlanets.length
      );
    }
  }

  const focusX = gx + sx + p.x * SYSTEM_RENDER_SCALE;
  const focusY = gy + sy + p.y * SYSTEM_RENDER_SCALE;
  const scale = Number.isInteger(target.position) ? 5.4 : 3.4;
  const tx = window.innerWidth / 2 - scale * focusX;
  const ty = window.innerHeight / 2 - scale * focusY;
  const transform = d3.zoomIdentity.translate(tx, ty).scale(scale);

  if (options.duration > 0) {
    svg.transition().duration(options.duration).call(zoom.transform, transform);
  } else {
    svg.call(zoom.transform, transform);
  }
  return true;
}

function applyZoomVisibility(k) {
  const galaxyLabelOpacity = k < 1.4 ? 1 : Math.max(0, 1 - (k - 1.4));
  for (const label of renderState.galaxyLabels) {
    label.style.opacity = String(galaxyLabelOpacity);
  }

  const majorLabelOpacity = k <= 1.35
    ? 0.96
    : k >= 2.2
      ? 0
      : Math.max(0, 1 - ((k - 1.35) / 0.85));

  let majorStride = 10;
  if (k < 0.02) {
    majorStride = 100;
  } else if (k < 0.045) {
    majorStride = 50;
  } else if (k < 0.09) {
    majorStride = 20;
  }

  const inverseScale = 1 / Math.max(k, 0.001);
  for (const label of renderState.majorLabels) {
    const systemId = parseInt(label.dataset.systemId, 10);
    const baseX = parseFloat(label.dataset.baseX || '0');
    const baseY = parseFloat(label.dataset.baseY || '0');
    const visible = Number.isInteger(systemId) && systemId % majorStride === 0 && majorLabelOpacity > 0;

    label.setAttribute('x', String(baseX));
    label.setAttribute('y', String(baseY));
    label.style.fontSize = `${24 * inverseScale}px`;
    label.style.strokeWidth = `${4 * inverseScale}px`;
    label.style.opacity = visible ? String(majorLabelOpacity) : '0';
  }
}

function scheduleZoomVisibility(k) {
  pendingZoomVisibilityK = k;
  if (zoomVisibilityRaf) return;

  zoomVisibilityRaf = window.requestAnimationFrame(() => {
    zoomVisibilityRaf = 0;
    if (pendingZoomVisibilityK === null) return;
    const nextK = pendingZoomVisibilityK;
    pendingZoomVisibilityK = null;
    applyZoomVisibility(nextK);
  });
}

// ── Kamera auf eine Auswahl von Elementen zentrieren ─────────────────────────
function fitToSelection(selection, duration = 500) {
  const W = window.innerWidth, H = window.innerHeight;
  let minX = Infinity, minY = Infinity, maxX = -Infinity, maxY = -Infinity;
  selection.each(function() {
    try {
      const b = this.getBBox();
      const t = d3.select(this).attr('transform') || '';
      const m = t.match(/translate\(([-\d.]+),([-\d.]+)\)/);
      const tx = m ? parseFloat(m[1]) : 0;
      const ty = m ? parseFloat(m[2]) : 0;
      minX = Math.min(minX, tx + b.x);
      minY = Math.min(minY, ty + b.y);
      maxX = Math.max(maxX, tx + b.x + b.width);
      maxY = Math.max(maxY, ty + b.y + b.height);
    } catch(e) {}
  });
  if (!isFinite(minX)) return;
  const bw = maxX - minX, bh = maxY - minY;
  const scale = Math.min(W / bw, H / bh) * 0.82;
  const tx = W / 2 - scale * (minX + bw / 2);
  const ty = H / 2 - scale * (minY + bh / 2);
  const target = d3.zoomIdentity.translate(tx, ty).scale(scale);
  if (duration > 0) {
    svg.transition().duration(duration).call(zoom.transform, target);
  } else {
    svg.call(zoom.transform, target);
  }
}

// ── Zoom-Buttons ──────────────────────────────────────────────────────────────
document.getElementById('btn-zoom-in').onclick  = () => svg.transition().call(zoom.scaleBy, 1.6);
document.getElementById('btn-zoom-out').onclick = () => svg.transition().call(zoom.scaleBy, 0.625);
document.getElementById('btn-zoom-fit').onclick = () => {
  fitToSelection(svg.selectAll('.galaxy'), 600);
};

// Fenstergröße
window.addEventListener('resize', () => {
  svg.attr('width', window.innerWidth).attr('height', window.innerHeight);
});
</script>
</body>
</html>
