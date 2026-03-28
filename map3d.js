import * as THREE from 'three';
import { OrbitControls } from 'three/addons/controls/OrbitControls.js';

const API_URL = 'api/map.php';
const DEFAULT_UNI = 's271-de';
const COOKIE_NAME = 'ogmap_universe';
const TARGET_COOKIE = 'ogmap_target_coord';
const OGAME_HOST_SUFFIX = '.ogame.gameforge.com';
const FILE_WATCH_INTERVAL_MS = 5000;
const FILE_WATCH_URLS = ['map3d.php', 'map3d.js'];
const SCENE_FOG_DENSITY = 0.00022;
const CAMERA_FAR_PLANE = 26000;
const CAMERA_MAX_DISTANCE = 14000;
const BACKDROP_WIDTH = 18000;
const BACKDROP_HEIGHT = 5200;
const BACKDROP_DEPTH = 14000;

const GALAXY_SPIRAL_STEP = 2600;
const GALAXY_VERTICAL_NOISE = 180;
const GALAXY_ARM_TURNS = 1.45;
const SYSTEM_SPACING = 220;
const SYSTEM_Y_NOISE = 54;
const ORBIT_BASE_RADIUS = 16;
const ORBIT_STEP = 3.3;
const HELIOSPHERE_RADIUS = 54;
const HELIOSPHERE_GLOW_SIZE = 220;
const PLANET_SPRITE_SIZE = 15;
const MOON_SPRITE_SIZE = 6;
const MOON_ORBIT_RADIUS = 10;
const PLANET_HIT_RADIUS = 9;
const STAR_SPRITE_SIZE = 30;
const STAR_CORONA_SIZE = 56;
const STAR_CORONA_GLOW_SIZE = 82;
const CAMERA_OFFSET = new THREE.Vector3(0.16, 0.44, 1).normalize();
const FOCUS_DISTANCE_SYSTEM = 200;
const FOCUS_DISTANCE_PLANET = 88;

const SUN_VARIANTS = [
  { path: 'assets/suns/sun-red.png', weight: 46 },
  { path: 'assets/suns/sun-orange.png', weight: 14 },
  { path: 'assets/suns/sun-amber.png', weight: 14 },
  { path: 'assets/suns/sun-gold.png', weight: 14 },
  { path: 'assets/suns/sun-white.png', weight: 7 },
  { path: 'assets/suns/sun-bluewhite.png', weight: 3 },
  { path: 'assets/suns/sun-blue.png', weight: 2 },
];

const ALLIANCE_COLORS = [
  '#f38ba8', '#a6e3a1', '#f9e2af', '#89dceb',
  '#cba6f7', '#fab387', '#94e2d5', '#eba0ac',
];

const host = document.getElementById('scene-host');
const tooltip = document.getElementById('tooltip');
const loadingEl = document.getElementById('loading');
const uniSelect = document.getElementById('universe-select');
const galaxyButtons = document.getElementById('galaxy-buttons');
const startCoordForm = document.getElementById('start-coord-form');
const navCoordForm = document.getElementById('nav-coord-form');
const savedUni = getCookie(COOKIE_NAME) || DEFAULT_UNI;
const savedTarget = parseTarget(getCookie(TARGET_COOKIE));

setCookie(COOKIE_NAME, savedUni);

const renderer = new THREE.WebGLRenderer({ antialias: true, alpha: true });
renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));
renderer.setSize(window.innerWidth, window.innerHeight);
renderer.outputColorSpace = THREE.SRGBColorSpace;
host.appendChild(renderer.domElement);

const scene = new THREE.Scene();
scene.fog = new THREE.FogExp2(0x03030f, SCENE_FOG_DENSITY);

const camera = new THREE.PerspectiveCamera(46, window.innerWidth / window.innerHeight, 0.1, CAMERA_FAR_PLANE);
camera.position.copy(CAMERA_OFFSET.clone().multiplyScalar(950));

const controls = new OrbitControls(camera, renderer.domElement);
controls.enableDamping = true;
controls.dampingFactor = 0.08;
controls.minDistance = 22;
controls.maxDistance = CAMERA_MAX_DISTANCE;
controls.target.set(0, 0, 0);
controls.zoomSpeed = 2.6;
controls.panSpeed = 0.9;
controls.mouseButtons = {
  LEFT: THREE.MOUSE.PAN,
  MIDDLE: THREE.MOUSE.ROTATE,
  RIGHT: THREE.MOUSE.ROTATE,
};

scene.add(new THREE.AmbientLight(0xa8c6ff, 1.45));
const keyLight = new THREE.DirectionalLight(0xd1e1ff, 0.72);
keyLight.position.set(320, 460, 220);
scene.add(keyLight);

const root = new THREE.Group();
scene.add(root);

const raycaster = new THREE.Raycaster();
const pointer = new THREE.Vector2();
const textureLoader = new THREE.TextureLoader();
const textureCache = new Map();
const labelTextureCache = new Map();
const generatedTextureCache = new Map();
const allianceColorMap = {};

let allianceColorIndex = 0;
let currentGalaxies = [];
let selectedGalaxy = 'all';
let focusPoints = new Map();
let galaxyGroups = new Map();
let hitTargets = [];
let hoveredTarget = null;
let pinnedTarget = null;
let cameraTween = null;
let animatedSuns = [];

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

startAutoReloadWatcher(FILE_WATCH_URLS);

function setCookie(name, value, days = 365) {
  const d = new Date();
  d.setTime(d.getTime() + days * 86400000);
  document.cookie = `${name}=${encodeURIComponent(value)};expires=${d.toUTCString()};path=/`;
}

function getCookie(name) {
  const match = document.cookie.match(new RegExp('(?:^|; )' + name + '=([^;]*)'));
  return match ? decodeURIComponent(match[1]) : null;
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

function orbitRadius(orbitIndex, totalPlanets) {
  return (ORBIT_BASE_RADIUS + orbitIndex * ORBIT_STEP) * orbitSpreadBoost(totalPlanets);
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

function seededRandom(seed) {
  let state = seed >>> 0;
  return () => {
    state = Math.imul(state, 1664525) + 1013904223;
    return (state >>> 0) / 4294967296;
  };
}

function planetAssetPath(imageKey) {
  if (!imageKey) return null;
  return `assets/planets/${encodeURIComponent(imageKey)}.png`;
}

function planetImageHref(planet) {
  return planet.image_url || planetAssetPath(planet.image);
}

function moonImageHref(planet) {
  return planet.moon_image_url || planetAssetPath(planet.moon_image);
}

function isInactiveFarm(planet) {
  return typeof planet.player_status === 'string' && planet.player_status.includes('i');
}

function getAllianceColor(allianceId) {
  if (!allianceId) return '#89dceb';
  if (!allianceColorMap[allianceId]) {
    allianceColorMap[allianceId] = ALLIANCE_COLORS[allianceColorIndex % ALLIANCE_COLORS.length];
    allianceColorIndex++;
  }
  return allianceColorMap[allianceId];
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

function rgba([r, g, b], alpha) {
  return `rgba(${r}, ${g}, ${b}, ${alpha})`;
}

function sunPalette(assetPath) {
  if (assetPath.includes('sun-red')) {
    return {
      glow: [255, 88, 48],
      ember: [255, 150, 78],
      core: [255, 220, 168],
      light: 0xff7d52,
    };
  }
  if (assetPath.includes('sun-bluewhite')) {
    return {
      glow: [120, 210, 255],
      ember: [180, 245, 255],
      core: [242, 250, 255],
      light: 0xb8efff,
    };
  }
  if (assetPath.includes('sun-blue')) {
    return {
      glow: [82, 162, 255],
      ember: [150, 215, 255],
      core: [232, 246, 255],
      light: 0x82beff,
    };
  }
  if (assetPath.includes('sun-white')) {
    return {
      glow: [255, 236, 186],
      ember: [255, 250, 226],
      core: [255, 255, 255],
      light: 0xfff1c6,
    };
  }
  if (assetPath.includes('sun-amber')) {
    return {
      glow: [255, 168, 62],
      ember: [255, 220, 130],
      core: [255, 245, 188],
      light: 0xffb86c,
    };
  }
  if (assetPath.includes('sun-gold')) {
    return {
      glow: [255, 192, 74],
      ember: [255, 226, 138],
      core: [255, 244, 192],
      light: 0xffcf7a,
    };
  }
  return {
    glow: [255, 146, 54],
    ember: [255, 210, 124],
    core: [255, 240, 178],
    light: 0xffb56d,
  };
}

function getSunCoronaTexture(galaxyId, systemId, palette) {
  return getGeneratedTexture(`sun-corona-${galaxyId}-${systemId}`, (context, width, height) => {
    const cx = width / 2;
    const cy = height / 2;

    context.clearRect(0, 0, width, height);
    context.save();
    context.translate(cx, cy);
    context.globalCompositeOperation = 'lighter';

    const spikeCount = 28;
    for (let i = 0; i < spikeCount; i++) {
      const baseAngle = (i / spikeCount) * Math.PI * 2;
      const angle = baseAngle + (systemNoise(galaxyId, systemId, 'corona-angle', i) - 0.5) * 0.22;
      const inner = 26 + systemNoise(galaxyId, systemId, 'corona-inner', i) * 8;
      const outer = 62 + systemNoise(galaxyId, systemId, 'corona-outer', i) * 26;
      const widthAngle = 0.08 + systemNoise(galaxyId, systemId, 'corona-width', i) * 0.07;

      context.beginPath();
      context.moveTo(Math.cos(angle - widthAngle) * inner, Math.sin(angle - widthAngle) * inner);
      context.quadraticCurveTo(
        Math.cos(angle) * (inner + outer) * 0.44,
        Math.sin(angle) * (inner + outer) * 0.44,
        Math.cos(angle) * outer,
        Math.sin(angle) * outer
      );
      context.quadraticCurveTo(
        Math.cos(angle) * (inner + outer) * 0.44,
        Math.sin(angle) * (inner + outer) * 0.44,
        Math.cos(angle + widthAngle) * inner,
        Math.sin(angle + widthAngle) * inner
      );
      context.closePath();

      const gradient = context.createLinearGradient(
        Math.cos(angle) * inner,
        Math.sin(angle) * inner,
        Math.cos(angle) * outer,
        Math.sin(angle) * outer
      );
      gradient.addColorStop(0, rgba(palette.ember, 0.16));
      gradient.addColorStop(0.42, rgba(palette.glow, 0.34));
      gradient.addColorStop(1, rgba(palette.glow, 0));
      context.fillStyle = gradient;
      context.fill();
    }

    const corona = context.createRadialGradient(0, 0, 20, 0, 0, 86);
    corona.addColorStop(0, rgba(palette.core, 0.28));
    corona.addColorStop(0.26, rgba(palette.ember, 0.2));
    corona.addColorStop(0.58, rgba(palette.glow, 0.12));
    corona.addColorStop(1, rgba(palette.glow, 0));
    context.fillStyle = corona;
    context.beginPath();
    context.arc(0, 0, 86, 0, Math.PI * 2);
    context.fill();

    context.restore();
  });
}

function getSunGlowTexture(assetPath, palette) {
  return getGeneratedTexture(`sun-glow-${assetPath}`, (context, width, height) => {
    const gradient = context.createRadialGradient(width / 2, height / 2, 18, width / 2, height / 2, width / 2);
    gradient.addColorStop(0, rgba(palette.core, 0.22));
    gradient.addColorStop(0.34, rgba(palette.ember, 0.16));
    gradient.addColorStop(0.7, rgba(palette.glow, 0.08));
    gradient.addColorStop(1, rgba(palette.glow, 0));
    context.fillStyle = gradient;
    context.fillRect(0, 0, width, height);
  });
}

function ogameGalaxyUrl(universe, galaxyId, systemId, position) {
  const params = new URLSearchParams({
    page: 'ingame',
    component: 'galaxy',
    galaxy: String(galaxyId),
    system: String(systemId),
  });
  if (Number.isInteger(position)) params.set('position', String(position));
  return `https://${universe}${OGAME_HOST_SUFFIX}/game/index.php?${params.toString()}`;
}

function loadTexture(url) {
  if (!url) return null;
  if (!textureCache.has(url)) {
    const promise = new Promise(resolve => {
      textureLoader.load(
        url,
        texture => {
          texture.colorSpace = THREE.SRGBColorSpace;
          texture.anisotropy = 4;
          resolve(texture);
        },
        undefined,
        () => resolve(null)
      );
    });
    textureCache.set(url, promise);
  }
  return textureCache.get(url);
}

function getGeneratedTexture(key, painter) {
  if (generatedTextureCache.has(key)) return generatedTextureCache.get(key);
  const canvas = document.createElement('canvas');
  canvas.width = 256;
  canvas.height = 256;
  const context = canvas.getContext('2d');
  painter(context, canvas.width, canvas.height);
  const texture = new THREE.CanvasTexture(canvas);
  texture.colorSpace = THREE.SRGBColorSpace;
  generatedTextureCache.set(key, texture);
  return texture;
}

function getLabelTexture(text, color = '#89b4fa') {
  const key = `${text}|${color}`;
  if (labelTextureCache.has(key)) return labelTextureCache.get(key);
  const canvas = document.createElement('canvas');
  canvas.width = 512;
  canvas.height = 128;
  const context = canvas.getContext('2d');
  context.clearRect(0, 0, canvas.width, canvas.height);
  context.font = 'bold 54px "Segoe UI"';
  context.textAlign = 'left';
  context.textBaseline = 'middle';
  context.fillStyle = color;
  context.shadowColor = 'rgba(20, 40, 88, 0.9)';
  context.shadowBlur = 20;
  context.fillText(text, 12, 66);
  const texture = new THREE.CanvasTexture(canvas);
  texture.colorSpace = THREE.SRGBColorSpace;
  labelTextureCache.set(key, texture);
  return texture;
}

function buildBackdrop() {
  const starGeometry = new THREE.BufferGeometry();
  const starCount = 3200;
  const rand = seededRandom(27135617);
  const positions = new Float32Array(starCount * 3);
  const colors = new Float32Array(starCount * 3);

  for (let i = 0; i < starCount; i++) {
    positions[i * 3] = (rand() - 0.5) * BACKDROP_WIDTH;
    positions[i * 3 + 1] = (rand() - 0.2) * BACKDROP_HEIGHT;
    positions[i * 3 + 2] = (rand() - 0.5) * BACKDROP_DEPTH;
    const tint = 0.78 + rand() * 0.22;
    colors[i * 3] = tint;
    colors[i * 3 + 1] = tint;
    colors[i * 3 + 2] = 1;
  }

  starGeometry.setAttribute('position', new THREE.BufferAttribute(positions, 3));
  starGeometry.setAttribute('color', new THREE.BufferAttribute(colors, 3));
  const starMaterial = new THREE.PointsMaterial({
    size: 2.6,
    sizeAttenuation: true,
    vertexColors: true,
    transparent: true,
    opacity: 0.9,
    depthWrite: false,
  });
  scene.add(new THREE.Points(starGeometry, starMaterial));
}

function clearRoot() {
  root.clear();
  focusPoints = new Map();
  galaxyGroups = new Map();
  hitTargets = [];
  animatedSuns = [];
  hoveredTarget = null;
  pinnedTarget = null;
  hideTooltip(true);
}

function syncGalaxyButtons() {
  galaxyButtons.querySelectorAll('.gal-btn').forEach(button => {
    button.classList.toggle('active', String(button.dataset.gal) === String(selectedGalaxy));
  });
}

function bootstrap() {
  fetch(`${API_URL}?universes=1`)
    .then(response => response.json())
    .then(universeOptions => {
      uniSelect.innerHTML = '';
      const normalized = normalizeUniverseOptions(universeOptions);
      const hasSavedUni = normalized.some(option => option.id === savedUni);
      const list = hasSavedUni
        ? normalized
        : [{ id: savedUni, label: savedUni }, ...normalized];
      list.forEach(entry => {
        const option = document.createElement('option');
        option.value = entry.id;
        option.textContent = entry.label;
        option.selected = entry.id === savedUni;
        uniSelect.appendChild(option);
      });
      loadMap(savedUni);
    })
    .catch(() => {
      uniSelect.innerHTML = `<option value="${DEFAULT_UNI}" selected>${DEFAULT_UNI}</option>`;
      setCookie(COOKIE_NAME, DEFAULT_UNI);
      loadMap(DEFAULT_UNI);
    });
}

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

function loadMap(universe) {
  document.getElementById('stat-g').textContent = '–';
  document.getElementById('stat-s').textContent = '–';
  document.getElementById('stat-p').textContent = '–';
  selectedGalaxy = 'all';
  galaxyButtons.innerHTML = '<button class="gal-btn all-btn active" data-gal="all">All</button>';
  syncGalaxyButtons();
  loadingEl.style.display = 'flex';
  clearRoot();

  fetch(`${API_URL}?universe=${encodeURIComponent(universe)}`)
    .then(response => response.json())
    .then(galaxies => {
      currentGalaxies = galaxies;
      buildGalaxyButtons(galaxies);
      buildSceneFromData(galaxies);

      let totalSystems = 0;
      let totalPlanets = 0;
      galaxies.forEach(galaxy => {
        totalSystems += galaxy.systems.length;
        galaxy.systems.forEach(system => {
          totalPlanets += system.planets.filter(planet => planet.type === 'planet').length;
        });
      });

      document.getElementById('stat-g').textContent = galaxies.length;
      document.getElementById('stat-s').textContent = totalSystems;
      document.getElementById('stat-p').textContent = totalPlanets;
      loadingEl.style.display = 'none';

      const target = getTargetFromForm('start') || savedTarget;
      if (!focusTarget(target, false)) {
        fitVisible();
      }
    })
    .catch(error => {
      loadingEl.style.display = 'none';
      alert('Error loading data: ' + error.message);
    });
}

function buildGalaxyButtons(galaxies) {
  galaxies.forEach(galaxy => {
    const button = document.createElement('button');
    button.className = 'gal-btn';
    button.dataset.gal = galaxy.id;
    button.textContent = `G${galaxy.id}`;
    galaxyButtons.appendChild(button);
  });
}

function buildSceneFromData(galaxies) {
  const galaxyAnchors = galaxyPlacementSet(galaxies.length);

  galaxies.forEach((galaxy, galaxyIndex) => {
    const galaxyGroup = new THREE.Group();
    galaxyGroup.userData.galaxyId = galaxy.id;
    galaxyGroup.position.copy(galaxyAnchors[galaxyIndex]);
    root.add(galaxyGroup);
    galaxyGroups.set(String(galaxy.id), galaxyGroup);

    const clusterRadius = galaxyClusterRadius(galaxy.systems.length);
    const label = new THREE.Sprite(new THREE.SpriteMaterial({
      map: getLabelTexture(`Galaxy ${galaxy.id}`),
      transparent: true,
      depthWrite: false,
      depthTest: false,
    }));
    label.scale.set(150, 38, 1);
    label.position.set(-clusterRadius * 0.92, clusterRadius * 0.7, clusterRadius * 0.16);
    galaxyGroup.add(label);

    const bandGlow = new THREE.Sprite(new THREE.SpriteMaterial({
      map: getGeneratedTexture('galaxy-band', (context, widthPx, heightPx) => {
        const gradient = context.createRadialGradient(widthPx / 2, heightPx / 2, 8, widthPx / 2, heightPx / 2, widthPx / 2);
        gradient.addColorStop(0, 'rgba(43, 72, 158, 0.32)');
        gradient.addColorStop(0.45, 'rgba(20, 32, 78, 0.12)');
        gradient.addColorStop(1, 'rgba(3, 3, 15, 0)');
        context.fillStyle = gradient;
        context.fillRect(0, 0, widthPx, heightPx);
      }),
      transparent: true,
      depthWrite: false,
      opacity: 0.48,
    }));
    bandGlow.scale.set(clusterRadius * 2.75, clusterRadius * 2.25, 1);
    bandGlow.position.set(0, 0, 0);
    galaxyGroup.add(bandGlow);

    galaxy.systems.forEach((system, systemIndex) => {
      const systemGroup = createSystemGroup(galaxy.id, system, systemIndex, galaxy.systems.length);
      galaxyGroup.add(systemGroup);
      focusPoints.set(`${galaxy.id}:${system.id}`, systemGroup.position.clone().add(galaxyGroup.position));
    });

    galaxyGroup.updateWorldMatrix(true, true);
    galaxyGroup.children.forEach(child => {
      if (!child.userData || !child.userData.systemId) return;
      (child.userData.planetAnchors || []).forEach(({ position, anchor }) => {
        focusPoints.set(
          `${galaxy.id}:${child.userData.systemId}:${position}`,
          anchor.getWorldPosition(new THREE.Vector3())
        );
      });
    });
  });
}

function galaxyPlacementSet(totalGalaxies) {
  const anchors = [];
  let sumX = 0;
  let sumY = 0;
  let sumZ = 0;

  for (let i = 0; i < totalGalaxies; i++) {
    const normalized = totalGalaxies <= 1 ? 0 : i / (totalGalaxies - 1);
    const armAngle = normalized * Math.PI * 2 * GALAXY_ARM_TURNS + i * 0.42;
    const radius = 420 + i * GALAXY_SPIRAL_STEP;
    const anchor = new THREE.Vector3(
      Math.cos(armAngle) * radius * 1.08,
      (systemNoise('galaxy', i, 'vertical') - 0.5) * GALAXY_VERTICAL_NOISE,
      Math.sin(armAngle) * radius * 0.84
    );
    anchors.push(anchor);
    sumX += anchor.x;
    sumY += anchor.y;
    sumZ += anchor.z;
  }

  const center = new THREE.Vector3(sumX / anchors.length, sumY / anchors.length, sumZ / anchors.length);
  return anchors.map(anchor => anchor.sub(center));
}

function galaxyClusterRadius(totalSystems) {
  const arms = systemArmCount(totalSystems);
  const branchLength = Math.ceil(totalSystems / arms);
  return Math.max(920, 360 + branchLength * 46);
}

function systemLayout(systemIndex, totalSystems) {
  const arms = systemArmCount(totalSystems);
  const branchIndex = Math.floor(systemIndex / arms);
  const branchLength = Math.max(1, Math.ceil(totalSystems / arms) - 1);
  const progress = branchIndex / branchLength;
  const arm = systemIndex % arms;
  const baseRadius = 240 + progress * galaxyClusterRadius(totalSystems);
  const noise = (systemNoise(totalSystems, systemIndex, 'spread') - 0.5) * 95;
  const radius = baseRadius + noise;
  const angle =
    arm * ((Math.PI * 2) / arms) +
    progress * Math.PI * 2 * 1.55 +
    radius * 0.018 +
    (systemNoise(totalSystems, systemIndex, 'angle') - 0.5) * 0.16;
  return {
    x: Math.cos(angle) * radius * 1.06,
    y: (systemNoise(totalSystems, systemIndex, 'height') - 0.5) * SYSTEM_Y_NOISE,
    z: Math.sin(angle) * radius * 0.88,
  };
}

function systemArmCount(totalSystems) {
  if (totalSystems < 80) return 3;
  if (totalSystems < 220) return 4;
  return 5;
}

function createSystemGroup(galaxyId, system, systemIndex, totalSystems) {
  const group = new THREE.Group();
  group.userData.systemId = system.id;
  group.userData.planetAnchors = [];
  const layout = systemLayout(systemIndex, totalSystems);
  group.position.set(
    layout.x,
    layout.y,
    layout.z
  );

  const heliosphere = new THREE.Sprite(new THREE.SpriteMaterial({
    map: getGeneratedTexture('heliosphere', (context, width, height) => {
      const gradient = context.createRadialGradient(width / 2, height / 2, 8, width / 2, height / 2, width / 2);
      gradient.addColorStop(0, 'rgba(156, 199, 255, 0.22)');
      gradient.addColorStop(0.36, 'rgba(83, 132, 222, 0.12)');
      gradient.addColorStop(1, 'rgba(83, 132, 222, 0)');
      context.fillStyle = gradient;
      context.fillRect(0, 0, width, height);
    }),
    transparent: true,
    opacity: 0.55,
    depthWrite: false,
  }));
  heliosphere.scale.set(HELIOSPHERE_GLOW_SIZE, HELIOSPHERE_GLOW_SIZE, 1);
  group.add(heliosphere);

  const systemLabel = new THREE.Sprite(new THREE.SpriteMaterial({
    map: getLabelTexture(String(system.id), '#9bc2ff'),
    transparent: true,
    depthWrite: false,
    depthTest: false,
    opacity: 0.82,
  }));
  systemLabel.scale.set(34, 10, 1);
  systemLabel.position.set(0, -HELIOSPHERE_RADIUS - 18, 0);
  group.add(systemLabel);

  const sunAsset = systemSunAsset(galaxyId, system.id);
  const palette = sunPalette(sunAsset);

  const starLight = new THREE.PointLight(palette.light, 1.1, 200, 2);
  starLight.position.set(0, 0, 0);
  group.add(starLight);

  const orbitRoot = new THREE.Group();
  orbitRoot.rotation.x = THREE.MathUtils.lerp(0.48, 1.26, systemNoise(galaxyId, system.id, 'tilt-x'));
  orbitRoot.rotation.y = THREE.MathUtils.lerp(-Math.PI, Math.PI, systemNoise(galaxyId, system.id, 'tilt-y'));
  orbitRoot.rotation.z = THREE.MathUtils.lerp(-1.25, 1.25, systemNoise(galaxyId, system.id, 'tilt-z'));
  group.add(orbitRoot);

  const sunGlow = new THREE.Sprite(new THREE.SpriteMaterial({
    map: getSunGlowTexture(sunAsset, palette),
    transparent: true,
    depthWrite: false,
    opacity: 0.95,
    blending: THREE.AdditiveBlending,
  }));
  sunGlow.scale.set(STAR_CORONA_GLOW_SIZE, STAR_CORONA_GLOW_SIZE, 1);
  group.add(sunGlow);

  const sunCorona = new THREE.Sprite(new THREE.SpriteMaterial({
    map: getSunCoronaTexture(galaxyId, system.id, palette),
    transparent: true,
    depthWrite: false,
    opacity: 1,
    blending: THREE.AdditiveBlending,
  }));
  sunCorona.scale.set(STAR_CORONA_SIZE, STAR_CORONA_SIZE, 1);
  group.add(sunCorona);

  const sunSprite = new THREE.Sprite(new THREE.SpriteMaterial({
    map: getGeneratedTexture(`sun-fallback-${galaxyId}-${system.id}`, (context, width, height) => {
      const gradient = context.createRadialGradient(width / 2, height / 2, 6, width / 2, height / 2, width / 2);
      gradient.addColorStop(0, 'rgba(255, 234, 162, 1)');
      gradient.addColorStop(0.45, 'rgba(255, 165, 47, 0.92)');
      gradient.addColorStop(0.7, 'rgba(255, 120, 20, 0.52)');
      gradient.addColorStop(1, 'rgba(255, 120, 20, 0)');
      context.fillStyle = gradient;
      context.fillRect(0, 0, width, height);
    }),
    transparent: true,
    depthWrite: false,
  }));
  sunSprite.scale.set(STAR_SPRITE_SIZE, STAR_SPRITE_SIZE, 1);
  group.add(sunSprite);
  applySpriteTexture(sunSprite, sunAsset);

  animatedSuns.push({
    corona: sunCorona,
    glow: sunGlow,
    spin: THREE.MathUtils.lerp(-0.0018, 0.0018, systemNoise(galaxyId, system.id, 'corona-spin')),
    pulse: THREE.MathUtils.lerp(0.018, 0.045, systemNoise(galaxyId, system.id, 'corona-pulse')),
    phase: systemNoise(galaxyId, system.id, 'corona-phase') * Math.PI * 2,
    baseCoronaScale: STAR_CORONA_SIZE,
    baseGlowScale: STAR_CORONA_GLOW_SIZE,
  });

  const renderedPlanets = getRenderedPlanets(system.planets);
  renderedPlanets.forEach(({ planet, orbitIndex }) => {
    const radius = orbitRadius(orbitIndex, renderedPlanets.length);
    orbitRoot.add(createOrbitLine(radius, getAllianceColor(planet.alliance_id)));
    const planetAnchor = createPlanetAnchor(galaxyId, system.id, planet, orbitIndex, renderedPlanets.length);
    orbitRoot.add(planetAnchor);
    group.userData.planetAnchors.push({ position: planet.pos, anchor: planetAnchor });
  });

  return group;
}

function createOrbitLine(radius, allianceColor) {
  const points = [];
  for (let i = 0; i <= 96; i++) {
    const angle = (i / 96) * Math.PI * 2;
    points.push(new THREE.Vector3(Math.cos(angle) * radius, 0, Math.sin(angle) * radius));
  }
  const geometry = new THREE.BufferGeometry().setFromPoints(points);
  const material = new THREE.LineBasicMaterial({
    color: 0x6a82bf,
    transparent: true,
    opacity: 0.18,
  });
  const line = new THREE.LineLoop(geometry, material);

  if (allianceColor) {
    const glowPoints = [];
    for (let i = 0; i <= 32; i++) {
      const angle = (i / 32) * Math.PI * 2;
      glowPoints.push(new THREE.Vector3(Math.cos(angle) * radius, 0, Math.sin(angle) * radius));
    }
    const glowGeometry = new THREE.BufferGeometry().setFromPoints(glowPoints);
    const glowMaterial = new THREE.LineBasicMaterial({
      color: new THREE.Color(allianceColor),
      transparent: true,
      opacity: 0.08,
    });
    const accent = new THREE.LineLoop(glowGeometry, glowMaterial);
    line.add(accent);
  }

  return line;
}

function createPlanetAnchor(galaxyId, systemId, planet, orbitIndex, totalPlanets) {
  const angle = systemNoise(galaxyId, systemId, planet.pos, 'angle') * Math.PI * 2;
  const radius = orbitRadius(orbitIndex, totalPlanets);
  const anchor = new THREE.Group();
  anchor.position.set(Math.cos(angle) * radius, 0, Math.sin(angle) * radius);

  const sprite = new THREE.Sprite(new THREE.SpriteMaterial({
    map: getGeneratedTexture('planet-fallback', (context, width, height) => {
      const gradient = context.createRadialGradient(width / 2, height / 2, 14, width / 2, height / 2, width / 2);
      gradient.addColorStop(0, 'rgba(164, 241, 255, 1)');
      gradient.addColorStop(0.7, 'rgba(78, 149, 213, 0.95)');
      gradient.addColorStop(1, 'rgba(78, 149, 213, 0)');
      context.fillStyle = gradient;
      context.fillRect(0, 0, width, height);
    }),
    transparent: true,
    depthWrite: false,
  }));
  sprite.scale.set(PLANET_SPRITE_SIZE, PLANET_SPRITE_SIZE, 1);
  anchor.add(sprite);
  applySpriteTexture(sprite, planetImageHref(planet));

  const hitMesh = new THREE.Mesh(
    new THREE.SphereGeometry(PLANET_HIT_RADIUS, 12, 12),
    new THREE.MeshBasicMaterial({
      color: 0xffffff,
      transparent: true,
      opacity: 0,
      depthWrite: false,
    })
  );
  hitMesh.userData = {
    type: 'planet-hit',
    galaxyId,
    systemId,
    planet,
    highlight: null,
  };
  anchor.add(hitMesh);
  hitTargets.push(hitMesh);

  const highlight = new THREE.Sprite(new THREE.SpriteMaterial({
    map: getGeneratedTexture('planet-highlight', (context, width, height) => {
      context.clearRect(0, 0, width, height);
      context.strokeStyle = 'rgba(188, 233, 255, 0.82)';
      context.lineWidth = 10;
      context.beginPath();
      context.arc(width / 2, height / 2, width * 0.32, 0, Math.PI * 2);
      context.stroke();
    }),
    transparent: true,
    opacity: 0,
    depthWrite: false,
  }));
  highlight.scale.set(PLANET_SPRITE_SIZE * 1.65, PLANET_SPRITE_SIZE * 1.65, 1);
  anchor.add(highlight);
  hitMesh.userData.highlight = highlight;

  if (isInactiveFarm(planet)) {
    const overlay = new THREE.Sprite(new THREE.SpriteMaterial({
      map: getGeneratedTexture('inactive-overlay', (context, width, height) => {
        const gradient = context.createRadialGradient(width / 2, height / 2, 8, width / 2, height / 2, width / 2);
        gradient.addColorStop(0, 'rgba(102, 255, 153, 0.02)');
        gradient.addColorStop(0.55, 'rgba(102, 255, 153, 0.24)');
        gradient.addColorStop(0.82, 'rgba(153, 255, 191, 0.36)');
        gradient.addColorStop(1, 'rgba(153, 255, 191, 0)');
        context.fillStyle = gradient;
        context.fillRect(0, 0, width, height);
      }),
      transparent: true,
      opacity: 0.9,
      depthWrite: false,
    }));
    overlay.scale.set(PLANET_SPRITE_SIZE * 1.5, PLANET_SPRITE_SIZE * 1.5, 1);
    anchor.add(overlay);
  }

  if (planet.moon) {
    anchor.add(createMoonGroup(galaxyId, systemId, planet));
  }

  return anchor;
}

function createMoonGroup(galaxyId, systemId, planet) {
  const moonAngle = systemNoise(galaxyId, systemId, planet.pos, 'moon-angle') * Math.PI * 2;
  const group = new THREE.Group();
  group.rotation.y = moonAngle;
  group.rotation.x = THREE.MathUtils.lerp(0.2, 1.0, systemNoise(galaxyId, systemId, planet.pos, 'moon-tilt'));

  const orbit = createOrbitLine(MOON_ORBIT_RADIUS, null);
  orbit.traverse(child => {
    if (child.material) {
      child.material.opacity = 0.22;
      child.material.color = new THREE.Color(0x8ea7de);
    }
  });
  group.add(orbit);

  const moonAnchor = new THREE.Group();
  moonAnchor.position.set(MOON_ORBIT_RADIUS, 0, 0);
  group.add(moonAnchor);

  const moonSprite = new THREE.Sprite(new THREE.SpriteMaterial({
    map: getGeneratedTexture('moon-fallback', (context, width, height) => {
      const gradient = context.createRadialGradient(width / 2, height / 2, 12, width / 2, height / 2, width / 2);
      gradient.addColorStop(0, 'rgba(240, 246, 255, 1)');
      gradient.addColorStop(0.7, 'rgba(205, 214, 244, 0.94)');
      gradient.addColorStop(1, 'rgba(205, 214, 244, 0)');
      context.fillStyle = gradient;
      context.fillRect(0, 0, width, height);
    }),
    transparent: true,
    depthWrite: false,
  }));
  moonSprite.scale.set(MOON_SPRITE_SIZE, MOON_SPRITE_SIZE, 1);
  moonAnchor.add(moonSprite);
  applySpriteTexture(moonSprite, moonImageHref(planet));

  return group;
}

async function applySpriteTexture(sprite, url) {
  if (!url) return;
  const texture = await loadTexture(url);
  if (!texture) return;
  sprite.material.map = texture;
  sprite.material.needsUpdate = true;
}

function updateHitState() {
  hitTargets.forEach(target => {
    const active =
      (hoveredTarget && hoveredTarget === target) ||
      (pinnedTarget && pinnedTarget === target);
    if (target.userData.highlight) {
      target.userData.highlight.material.opacity = active ? 0.92 : 0;
    }
  });
}

function setHoverTarget(target) {
  if (hoveredTarget === target) return;
  hoveredTarget = target;
  updateHitState();
}

function setPinnedTarget(target) {
  pinnedTarget = target;
  updateHitState();
}

function setPointerFromEvent(event) {
  const rect = renderer.domElement.getBoundingClientRect();
  pointer.x = ((event.clientX - rect.left) / rect.width) * 2 - 1;
  pointer.y = -((event.clientY - rect.top) / rect.height) * 2 + 1;
}

function pickTarget(event) {
  setPointerFromEvent(event);
  raycaster.setFromCamera(pointer, camera);
  const intersections = raycaster.intersectObjects(hitTargets, false);
  return intersections.length ? intersections[0].object : null;
}

function showTooltip(event, target, persist = false) {
  const { planet, galaxyId, systemId } = target.userData;
  const updated = planet.updated ? planet.updated.split(' ')[0] : '–';
  let html = `<div class="tt-coord">[${galaxyId}:${systemId}:${planet.pos}]</div>`;

  if (planet.type === 'empty' || !planet.player_id) {
    html += '<div class="tt-empty">Empty slot</div>';
  } else {
    html += `<div class="tt-name">${planet.name || '(unknown)'}</div>`;
    html += `<div class="tt-player">👤 ${planet.player_name || planet.player_id}`;
    if (planet.player_status) html += ` <span style="color:#585b70">[${planet.player_status}]</span>`;
    html += '</div>';
    if (planet.alliance_name) {
      html += `<div class="tt-alliance">⚔ ${planet.alliance_name}`;
      if (planet.alliance_tag) html += ` [${planet.alliance_tag}]`;
      html += '</div>';
    }
    if (planet.moon) html += '<div class="tt-moon">🌙 Moon present</div>';
    if (planet.debris_m > 0 || planet.debris_c > 0) {
      html += `<div class="tt-moon">🌌 DF: ${planet.debris_m.toLocaleString()} M / ${planet.debris_c.toLocaleString()} C</div>`;
    }
  }

  html += `<div class="tt-updated">Last scan: ${updated}</div>`;
  html += `<a class="tt-link" href="${ogameGalaxyUrl(uniSelect.value || savedUni, galaxyId, systemId, planet.pos)}" target="_blank" rel="noopener">Open in OGame</a>`;
  tooltip.innerHTML = html;
  tooltip.style.display = 'block';
  if (persist) {
    tooltip.style.left = Math.min(event.clientX + 18, window.innerWidth - 240) + 'px';
    tooltip.style.top = Math.min(event.clientY + 18, window.innerHeight - 200) + 'px';
  } else {
    moveTooltip(event);
  }
}

function moveTooltip(event) {
  tooltip.style.left = Math.min(event.clientX + 16, window.innerWidth - 220) + 'px';
  tooltip.style.top = Math.min(event.clientY - 10, window.innerHeight - 180) + 'px';
}

function hideTooltip(force = false) {
  if (!force && pinnedTarget) return;
  tooltip.style.display = 'none';
}

function focusPlanetHitTarget(target, animateCamera = true) {
  if (!target?.userData?.planet) return false;
  return focusTarget({
    galaxy: target.userData.galaxyId,
    system: target.userData.systemId,
    position: target.userData.planet.pos,
  }, animateCamera);
}

function attachEvents() {
  uniSelect.addEventListener('change', () => {
    setCookie(COOKIE_NAME, uniSelect.value);
    loadMap(uniSelect.value);
  });

  startCoordForm.addEventListener('submit', event => {
    event.preventDefault();
    const target = getTargetFromForm('start');
    if (!target) {
      alert('Please enter valid coordinates in the format G:S or G:S:P.');
      return;
    }
    setCookie(TARGET_COOKIE, formatTarget(target));
    populateTargetForm('nav', target);
    focusTarget(target, true);
  });

  navCoordForm.addEventListener('input', () => {
    const target = getTargetFromForm('nav');
    if (!target) return;
    focusTarget(target, true);
  });

  galaxyButtons.addEventListener('click', event => {
    const button = event.target.closest('.gal-btn');
    if (!button) return;
    selectedGalaxy = button.dataset.gal;
    syncGalaxyButtons();
    applyGalaxyFilter();
    fitVisible();
  });

  renderer.domElement.addEventListener('pointermove', event => {
    const target = pickTarget(event);
    setHoverTarget(target);
    if (pinnedTarget) return;
    if (target) {
      showTooltip(event, target, false);
    } else {
      hideTooltip();
    }
  });

  renderer.domElement.addEventListener('pointerleave', () => {
    if (!pinnedTarget) {
      setHoverTarget(null);
      hideTooltip(true);
    }
  });

  renderer.domElement.addEventListener('click', event => {
    const target = pickTarget(event);
    if (target) {
      setPinnedTarget(target);
      showTooltip(event, target, true);
      focusPlanetHitTarget(target, true);
      return;
    }
    if (!event.target.closest('#tooltip')) {
      setPinnedTarget(null);
      hideTooltip(true);
    }
  });

  document.addEventListener('click', event => {
    const clickedTooltip = event.target.closest('#tooltip');
    const clickedCanvas = event.target === renderer.domElement;
    if (!clickedTooltip && !clickedCanvas) {
      setPinnedTarget(null);
      hideTooltip(true);
    }
  });

  controls.addEventListener('start', () => host.classList.add('dragging'));
  controls.addEventListener('end', () => host.classList.remove('dragging'));

  document.getElementById('btn-zoom-in').onclick = () => dollyBy(0.7);
  document.getElementById('btn-zoom-out').onclick = () => dollyBy(1.35);
  document.getElementById('btn-zoom-fit').onclick = () => fitVisible();

  window.addEventListener('resize', onResize);
}

function applyGalaxyFilter() {
  galaxyGroups.forEach((group, galaxyId) => {
    group.visible = selectedGalaxy === 'all' || galaxyId === String(selectedGalaxy);
  });
  setHoverTarget(null);
  setPinnedTarget(null);
  hideTooltip(true);
}

function visibleObjects() {
  return Array.from(galaxyGroups.values()).filter(group => group.visible);
}

function focusTarget(target, animateCamera = true) {
  if (!target) return false;
  if (target.galaxy && selectedGalaxy !== 'all' && String(selectedGalaxy) !== String(target.galaxy)) {
    selectedGalaxy = String(target.galaxy);
    syncGalaxyButtons();
    applyGalaxyFilter();
  }

  const focusKey = target.position
    ? `${target.galaxy}:${target.system}:${target.position}`
    : `${target.galaxy}:${target.system}`;
  const point = focusPoints.get(focusKey);
  if (!point) return false;

  const distance = target.position ? FOCUS_DISTANCE_PLANET : FOCUS_DISTANCE_SYSTEM;
  flyCameraTo(point, distance, animateCamera ? 700 : 0);
  return true;
}

function flyCameraTo(target, distance, duration = 700) {
  const desiredPosition = target.clone().add(CAMERA_OFFSET.clone().multiplyScalar(distance));
  const startTarget = controls.target.clone();
  const startPosition = camera.position.clone();

  if (cameraTween) {
    cancelAnimationFrame(cameraTween.raf);
    cameraTween = null;
  }

  if (!duration) {
    controls.target.copy(target);
    camera.position.copy(desiredPosition);
    controls.update();
    return;
  }

  const start = performance.now();
  const ease = value => 1 - Math.pow(1 - value, 3);
  const step = now => {
    const t = Math.min(1, (now - start) / duration);
    const eased = ease(t);
    controls.target.lerpVectors(startTarget, target, eased);
    camera.position.lerpVectors(startPosition, desiredPosition, eased);
    if (t < 1) {
      cameraTween = { raf: requestAnimationFrame(step) };
    } else {
      cameraTween = null;
    }
  };
  cameraTween = { raf: requestAnimationFrame(step) };
}

function fitVisible() {
  const visible = visibleObjects();
  if (!visible.length) return;
  const box = new THREE.Box3();
  visible.forEach(object => box.expandByObject(object));
  const sphere = new THREE.Sphere();
  box.getBoundingSphere(sphere);
  const distance = fitDistanceForSphere(sphere.radius);
  flyCameraTo(sphere.center, distance, 700);
}

function fitDistanceForSphere(radius) {
  const verticalFov = THREE.MathUtils.degToRad(camera.fov);
  const horizontalFov = 2 * Math.atan(Math.tan(verticalFov / 2) * camera.aspect);
  const distanceV = radius / Math.sin(verticalFov / 2);
  const distanceH = radius / Math.sin(horizontalFov / 2);
  return Math.max(distanceV, distanceH) * 1.18 + 20;
}

function dollyBy(factor) {
  const direction = camera.position.clone().sub(controls.target);
  direction.multiplyScalar(factor);
  const targetPosition = controls.target.clone().add(direction);
  const distance = targetPosition.distanceTo(controls.target);
  if (distance < controls.minDistance || distance > controls.maxDistance) return;
  flyCameraTo(controls.target.clone(), distance, 240);
}

function onResize() {
  camera.aspect = window.innerWidth / window.innerHeight;
  camera.updateProjectionMatrix();
  renderer.setSize(window.innerWidth, window.innerHeight);
}

function animate() {
  requestAnimationFrame(animate);
  const time = performance.now() * 0.001;
  animatedSuns.forEach(effect => {
    const pulse = 1 + Math.sin(time * effect.pulse * 6 + effect.phase) * 0.035;
    effect.corona.material.rotation += effect.spin;
    effect.corona.scale.setScalar(effect.baseCoronaScale * pulse);
    effect.glow.scale.setScalar(effect.baseGlowScale * (1 + (pulse - 1) * 0.75));
    effect.glow.material.opacity = 0.84 + Math.sin(time * effect.pulse * 5 + effect.phase) * 0.08;
  });
  controls.update();
  renderer.render(scene, camera);
}

function renderGameToText() {
  const payload = {
    mode: 'map3d',
    universe: uniSelect.value || savedUni,
    selectedGalaxy,
    camera: {
      position: {
        x: Number(camera.position.x.toFixed(2)),
        y: Number(camera.position.y.toFixed(2)),
        z: Number(camera.position.z.toFixed(2)),
      },
      target: {
        x: Number(controls.target.x.toFixed(2)),
        y: Number(controls.target.y.toFixed(2)),
        z: Number(controls.target.z.toFixed(2)),
      },
    },
    galaxies: visibleObjects().map(object => object.userData.galaxyId),
    hovered: hoveredTarget ? `${hoveredTarget.userData.galaxyId}:${hoveredTarget.userData.systemId}:${hoveredTarget.userData.planet.pos}` : null,
    pinned: pinnedTarget ? `${pinnedTarget.userData.galaxyId}:${pinnedTarget.userData.systemId}:${pinnedTarget.userData.planet.pos}` : null,
  };
  return JSON.stringify(payload);
}

window.render_game_to_text = renderGameToText;
window.advanceTime = () => {
  controls.update();
  renderer.render(scene, camera);
};

populateTargetForm('start', savedTarget);
populateTargetForm('nav', savedTarget);
buildBackdrop();
attachEvents();
bootstrap();
animate();
