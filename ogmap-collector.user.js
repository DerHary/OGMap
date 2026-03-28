// ==UserScript==
// @name         OGMap - Galaxy Collector
// @namespace    https://ogmap.weavernet.at
// @version      1.3.18
// @description  Erfasst Galaxie-Scandaten und sendet sie an die OGMap API
// @author       Hary
// @match        https://*.ogame.gameforge.com/game/index.php*
// @updateURL    https://weavernet.at/ogmap/ogmap-collector.user.js
// @downloadURL  https://weavernet.at/ogmap/ogmap-collector.user.js
// @grant        GM_xmlhttpRequest
// @connect      weavernet.at
// @run-at       document-start
// ==/UserScript==

(function () {
    'use strict';

    const CONFIG = {
        apiUrl: 'https://weavernet.at/ogmap/api/galaxy.php',
        debugPlanetAssets: false,
        verboseLogging: false,
    };
    const SCAN_STEP_DELAY_MS = 500;
    const OVERLAY_ID = 'ogmap-scan-overlay';
    const OVERLAY_STYLE_ID = 'ogmap-scan-overlay-style';
    const SCRIPT_VERSION = '1.3.18';
    const MAX_TRANSFER_LOG_ENTRIES = 30;
    let scanBatchState = null;
    let transferLogEntries = [];

    function debugLog(...args) {
        if (CONFIG.verboseLogging) {
            console.log(...args);
        }
    }

    // ── SCHRITT 1: Script gestartet ──────────────────────────────────────────
    debugLog('[OGMap] ▶ SCHRITT 1: Script gestartet (v1.3.18)');

    const url = new URL(window.location.href);
    if (url.searchParams.get('page') !== 'ingame' ||
        url.searchParams.get('component') !== 'galaxy') {
        debugLog('[OGMap] ✖ Nicht auf Galaxy-Seite – Script beendet');
        return;
    }

    debugLog('[OGMap] ✔ Galaxy-Seite erkannt');

    // ── SCHRITT 2: Page-Interceptor injizieren ───────────────────────────────
    debugLog('[OGMap] ▶ SCHRITT 2: Injiziere XHR/fetch-Interceptor in Seitenkontext...');

    const injectedScript = `
(function () {
    const verboseLogging = ${CONFIG.verboseLogging ? 'true' : 'false'};
    const debugLog = (...args) => {
        if (verboseLogging) {
            console.log(...args);
        }
    };

    debugLog('[OGMap-PAGE] ▶ Page-Interceptor wird installiert...');

    function isGalaxyRequest(url) {
        return typeof url === 'string' && url.includes('fetchGalaxyContent');
    }

    function dispatch(postBody, responseText) {
        debugLog('[OGMap-PAGE] ▶ Dispatche CustomEvent ogmap:galaxy');
        window.dispatchEvent(new CustomEvent('ogmap:galaxy', {
            detail: JSON.stringify({ postBody: postBody, response: responseText })
        }));
    }

    // XHR-Interceptor
    const OrigXHR = window.XMLHttpRequest;
    function PatchedXHR() {
        const xhr = new OrigXHR();
        let _url = '';
        let _postBody = '';
        const _open = xhr.open.bind(xhr);
        xhr.open = function(method, u) {
            _url = u;
            if (isGalaxyRequest(u)) {
                debugLog('[OGMap-PAGE] ✔ XHR.open für Galaxy erkannt:', u);
            }
            return _open.apply(xhr, arguments);
        };
        const _send = xhr.send.bind(xhr);
        xhr.send = function(body) {
            if (isGalaxyRequest(_url)) {
                _postBody = body || '';
                debugLog('[OGMap-PAGE] ▶ XHR.send – POST body:', _postBody);
                xhr.addEventListener('readystatechange', function () {
                    if (xhr.readyState === 4 && xhr.status === 200) {
                        debugLog('[OGMap-PAGE] ✔ XHR Response empfangen, Länge:', xhr.responseText.length);
                        dispatch(_postBody, xhr.responseText);
                    }
                });
            }
            return _send.apply(xhr, arguments);
        };
        return xhr;
    }
    PatchedXHR.prototype = OrigXHR.prototype;
    window.XMLHttpRequest = PatchedXHR;
    debugLog('[OGMap-PAGE] ✔ XHR-Interceptor installiert');

    // fetch()-Interceptor
    const origFetch = window.fetch;
    window.fetch = async function(input, init) {
        const u = (input instanceof Request) ? input.url : String(input);
        const postBody = (init && init.body) ? init.body : '';
        const resp = await origFetch.apply(this, arguments);
        if (isGalaxyRequest(u)) {
            debugLog('[OGMap-PAGE] ✔ fetch() Galaxy Response, POST body:', postBody);
            resp.clone().text().then(text => dispatch(postBody, text));
        }
        return resp;
    };
    debugLog('[OGMap-PAGE] ✔ fetch-Interceptor installiert');

    debugLog('[OGMap-PAGE] ✔ SCHRITT 2 abgeschlossen – beide Interceptoren aktiv');
})();
`;

    const script = document.createElement('script');
    script.textContent = injectedScript;
    (document.head || document.documentElement).appendChild(script);
    script.remove();

    debugLog('[OGMap] ✔ SCHRITT 2: Injection abgeschlossen');

    // ── SCHRITT 3: Auf CustomEvent lauschen ──────────────────────────────────
    debugLog('[OGMap] ▶ SCHRITT 3: Registriere CustomEvent-Listener...');
    window.addEventListener('ogmap:galaxy', function (e) {
        debugLog('[OGMap] ✔ SCHRITT 3: CustomEvent empfangen!');
        handleGalaxyResponse(e.detail);
    });
    debugLog('[OGMap] ✔ SCHRITT 3: Listener registriert');
    initScanOverlay();

    // ── SCHRITT 4: JSON parsen ────────────────────────────────────────────────
    function handleGalaxyResponse(detailText) {
        debugLog('[OGMap] ▶ SCHRITT 4: Wrapper parsen...');
        let wrapper;
        try {
            wrapper = JSON.parse(detailText);
        } catch (err) {
            console.error('[OGMap] ✖ SCHRITT 4: Wrapper-Fehler:', err.message);
            return;
        }

        const postBody = wrapper.postBody || '';
        let json;
        try {
            json = JSON.parse(wrapper.response);
            debugLog('[OGMap] ✔ SCHRITT 4: JSON OK – Keys=' + JSON.stringify(Object.keys(json)));
        } catch (err) {
            console.error('[OGMap] ✖ SCHRITT 4: JSON-Fehler:', err.message);
            return;
        }

        // ── SCHRITT 5: Koordinaten aus json.system oder POST-Body lesen ─────
        debugLog('[OGMap] ▶ SCHRITT 5: Koordinaten lesen...');

        // Primär aus dem JSON selbst (json.system.galaxy / json.system.system)
        // Fallback: POST body ("galaxy=2&system=356&...")
        const responseGalaxy = json.system?.galaxy ?? parseInt(new URLSearchParams(postBody).get('galaxy')) ?? null;
        const responseSystem = json.system?.system ?? parseInt(new URLSearchParams(postBody).get('system')) ?? null;
        debugLog('[OGMap]   galaxy=' + responseGalaxy + ' system=' + responseSystem);

        const uniMeta = getMeta('ogame-universe');
        const universe = uniMeta ? uniMeta.split('.')[0] : null;
        const scannedBy = parseInt(getMeta('ogame-player-id')) || null;
        debugLog('[OGMap]   universe=' + universe + ' scannedBy=' + scannedBy);

        if (!universe) {
            console.error('[OGMap] ✖ SCHRITT 5: Kein Universe in Meta-Tags!');
            return;
        }
        if (!responseGalaxy || !responseSystem) {
            console.warn('[OGMap] ✖ SCHRITT 5: galaxy/system nicht im POST body! body=' + postBody);
            return;
        }
        debugLog('[OGMap] ✔ SCHRITT 5: Koordinaten OK');

        // ── SCHRITT 6: Planeten-Array suchen ─────────────────────────────────
        debugLog('[OGMap] ▶ SCHRITT 6: Planeten-Array suchen...');

        // Planeten in json.system.galaxyContent
        const rawSlots = json.system?.galaxyContent ?? null;

        if (!Array.isArray(rawSlots) || rawSlots.length === 0) {
            console.warn('[OGMap] ✖ SCHRITT 6: json.system.galaxyContent nicht gefunden!');
            return;
        }
        // Position 16 = Expedition-Slot, den überspringen wir
        const planetSlots = rawSlots.filter(s => s.position <= 15);
        debugLog('[OGMap] ✔ SCHRITT 6: ' + planetSlots.length + ' Slots gefunden (von ' + rawSlots.length + ')');

        // ── SCHRITT 7: Payload bauen ──────────────────────────────────────────
        debugLog('[OGMap] ▶ SCHRITT 7: Payload bauen...');
        const payload = {
            universe:   universe,
            galaxy:     responseGalaxy,
            system:     responseSystem,
            scanned_by: scannedBy,
            planets:    planetSlots.map(mapSlot),
        };
        debugLog('[OGMap] ✔ SCHRITT 7: Payload bereit – ' + payload.planets.length + ' Planeten');

        // ── SCHRITT 8: API aufrufen ───────────────────────────────────────────
        debugLog('[OGMap] ▶ SCHRITT 8: Sende an API:', CONFIG.apiUrl);
        sendToApi(payload);
        window.setTimeout(() => updateScanOverlay(), 0);
    }

    function getMeta(name) {
        const el = document.querySelector(`meta[name="${name}"]`);
        return el ? el.getAttribute('content') : null;
    }

    function mapSlot(slot) {
        // planets[] enthält Einträge mit planetType: 1=Planet, 3=Mond
        const planetsArr = Array.isArray(slot.planets) ? slot.planets : [];
        const planet = planetsArr.find(p => p.planetType !== 3) ?? null;
        const moon = planetsArr.find(p => p.planetType === 3) ?? null;

        const player = slot.player ?? null;
        const debris = slot.debris ?? {};

        // Status aus boolean-Flags zusammenbauen
        let playerStatus = '';
        if (player) {
            if (player.isOnVacation) playerStatus += 'v';
            if (player.isNewbie) playerStatus += 'u';
            if (player.isLongInactive || player.isInactive) playerStatus += 'i';
            if (player.isBanned) playerStatus += 'b';
            if (player.isOutlaw) playerStatus += 'o';
        }

        // playerId 99999 = leerer Slot / "Unendliche Weiten" → als null speichern
        const playerId = (player && player.playerId && player.playerId !== 99999)
            ? parseInt(player.playerId) : null;
        const imageUrls = extractSlotImageUrls(slot, planet, moon);

        if (CONFIG.debugPlanetAssets) {
            debugLog('[OGMap] Planet asset debug', {
                position: slot.position,
                imageInformation: planet?.imageInformation ?? null,
                imageUrl: imageUrls.planet,
                planetKeys: planet ? Object.keys(planet) : [],
                moonImageInformation: moon?.imageInformation ?? null,
                moonImageUrl: imageUrls.moon,
                moonKeys: moon ? Object.keys(moon) : [],
                planetRaw: planet,
                moonRaw: moon,
                slotRaw: slot,
            });
        }

        return {
            position: slot.position,
            planet_name: planet?.planetName ?? null,
            planet_type: planet ? 'planet' : 'empty',
            planet_image: planet?.imageInformation ?? null,
            planet_image_url: imageUrls.planet,
            has_moon: moon !== null,
            moon_image: moon?.imageInformation ?? null,
            moon_image_url: moon ? imageUrls.moon : null,
            debris_metal: parseInt(debris.metal ?? 0) || 0,
            debris_crystal: parseInt(debris.crystal ?? 0) || 0,
            player_id: playerId,
            player_name: playerId ? (player?.playerName ?? null) : null,
            player_status: playerStatus,
            alliance_id: (playerId && player?.allianceId) ? parseInt(player.allianceId) : null,
            alliance_name: playerId ? (player?.allianceName ?? null) : null,
            alliance_tag: playerId ? (player?.allianceTag ?? null) : null,
        };
    }

    function extractSlotImageUrls(slot, planet, moon) {
        return {
            planet: extractPlanetImageUrl(slot, planet, false),
            moon: extractPlanetImageUrl(slot, moon, true),
        };
    }

    function extractPlanetImageUrl(slot, body, isMoon) {
        const direct = findImageUrlDeep(body) || findImageUrlDeep(slot);
        if (direct) return direct;

        const row = findGalaxyRow(slot.position);
        if (!row) return null;

        const scoped = isMoon ? [
            '.moon',
            '.moon a',
            '.moon img',
            '.moonIcon',
            '.moonlink',
            '[class*="moon"]',
        ] : [
            '.planet',
            '.planet a',
            '.planet img',
            '.planetname',
            '.planetPic',
            '.planet-icon',
            '[class*="planet"]',
        ];

        for (const selector of scoped) {
            const url = findImageUrlInElement(row.querySelector(selector));
            if (url) return url;
        }

        return findImageUrlInElement(row);
    }

    function findGalaxyRow(position) {
        const selectors = [
            `#galaxyRow${position}`,
            `#galaxytable [data-position="${position}"]`,
            `#galaxytable tr[data-position="${position}"]`,
            `#galaxytable li[data-position="${position}"]`,
            `.galaxyTableRow[data-position="${position}"]`,
            `.ctContentRow[data-position="${position}"]`,
        ];

        for (const selector of selectors) {
            const match = document.querySelector(selector);
            if (match) return match;
        }

        const rows = document.querySelectorAll('#galaxytable tr, #galaxytable li, .ctContentRow, .galaxyTableRow');
        for (const row of rows) {
            const text = row.textContent || '';
            const dataPos = row.getAttribute('data-position') || row.dataset.position || '';
            if (String(dataPos) === String(position)) return row;
            if (text.trim().startsWith(`${position} `) || text.trim().startsWith(`${position}\n`)) return row;
        }
        return null;
    }

    function findImageUrlInElement(element) {
        if (!element) return null;

        if (element instanceof HTMLImageElement && element.src) {
            return element.src;
        }

        const ownBg = extractUrlFromBackground(element.style?.backgroundImage);
        if (ownBg) return ownBg;

        const computedBg = extractUrlFromBackground(window.getComputedStyle(element).backgroundImage);
        if (computedBg) return computedBg;

        const img = element.querySelector('img[src]');
        if (img && img.src) return img.src;

        const nodes = element.querySelectorAll('*');
        for (const node of nodes) {
          if (node instanceof HTMLImageElement && node.src) return node.src;
          const inlineBg = extractUrlFromBackground(node.style?.backgroundImage);
          if (inlineBg) return inlineBg;
          const computedNodeBg = extractUrlFromBackground(window.getComputedStyle(node).backgroundImage);
          if (computedNodeBg) return computedNodeBg;
        }

        return null;
    }

    function extractUrlFromBackground(value) {
        if (!value || value === 'none') return null;
        const match = value.match(/url\((['"]?)(.*?)\1\)/i);
        return match ? match[2] : null;
    }

    function findImageUrlDeep(value, seen = new WeakSet()) {
        if (typeof value === 'string') {
            return /^https?:\/\/.+\.(png|jpe?g|webp|gif)(\?.*)?$/i.test(value) ? value : null;
        }
        if (!value || typeof value !== 'object') {
            return null;
        }
        if (seen.has(value)) {
            return null;
        }
        seen.add(value);

        const priorityKeys = ['image', 'imageUrl', 'img', 'src', 'url', 'path', 'icon'];
        for (const key of priorityKeys) {
            if (key in value) {
                const found = findImageUrlDeep(value[key], seen);
                if (found) return found;
            }
        }

        const values = Array.isArray(value) ? value : Object.values(value);
        for (const item of values) {
            const found = findImageUrlDeep(item, seen);
            if (found) return found;
        }
        return null;
    }

    function sendToApi(payload) {
        const apiKey = buildApiKey();
        GM_xmlhttpRequest({
            method:  'POST',
            url:     CONFIG.apiUrl,
            headers: {
                'Content-Type': 'application/json',
                'X-OGMap-API-Key': apiKey,
            },
            data:    JSON.stringify(payload),
            onload: function (resp) {
                if (resp.status === 200) {
                    let result = {};
                    try { result = JSON.parse(resp.responseText); } catch (_) {}
                    debugLog('[OGMap] ✔ SCHRITT 8: API-Antwort OK:', JSON.stringify(result));
                    pushTransferLogEntry(payload, result);
                } else {
                    console.warn('[OGMap] ✖ SCHRITT 8: API-Fehler Status=' + resp.status + ' Body=' + resp.responseText.substring(0, 200));
                }
            },
            onerror: function (err) {
                console.error('[OGMap] ✖ SCHRITT 8: Verbindungsfehler:', JSON.stringify(err));
            },
        });
    }

    function buildApiKey() {
        const prefix = getUploadKeyPrefix();
        const now = new Date();
        const year = now.getUTCFullYear();
        const month = String(now.getUTCMonth() + 1).padStart(2, '0');
        const day = String(now.getUTCDate()).padStart(2, '0');
        return `${prefix}${year}${month}${day}`;
    }

    function getUploadKeyPrefix() {
        return decodeCharCodes([84, 77, 84, 105, 121, 100, 61, 91, 107, 97, 102, 110, 78, 109, 104]);
    }

    function decodeCharCodes(values) {
        return values.map((value, index) => String.fromCharCode(value - (index % 5) - 5)).join('');
    }

    function initScanOverlay() {
        ensureOverlayStyle();

        const mountOverlay = () => {
            if (!document.body || document.getElementById(OVERLAY_ID)) return;

            const overlay = document.createElement('div');
            overlay.id = OVERLAY_ID;
            overlay.innerHTML = `
                <div class="ogmap-scan-overlay__title-row">
                    <div class="ogmap-scan-overlay__title">OGMap Scan</div>
                    <div class="ogmap-scan-overlay__version">v${SCRIPT_VERSION}</div>
                </div>
                <div class="ogmap-scan-overlay__actions">
                    <button type="button" data-direction="1" data-steps="10">+10 Scan Systems</button>
                    <button type="button" data-direction="-1" data-steps="10">-10 Scan Systems</button>
                    <button type="button" data-direction="1" data-steps="100">+100 Scan Systems</button>
                    <button type="button" data-direction="-1" data-steps="100">-100 Scan Systems</button>
                    <button type="button" data-direction="1" data-steps="499">+499 Scan Systems</button>
                    <button type="button" data-action="abort" class="ogmap-scan-overlay__abort">Abort</button>
                </div>
                <div class="ogmap-scan-overlay__status">Ready</div>
                <div class="ogmap-scan-overlay__log">
                    <div class="ogmap-scan-overlay__log-title">Last 30 Uploads</div>
                    <div class="ogmap-scan-overlay__log-list"></div>
                </div>
            `;

            overlay.addEventListener('click', (event) => {
                const abortButton = event.target.closest('button[data-action="abort"]');
                if (abortButton) {
                    abortScanBatch();
                    return;
                }

                const button = event.target.closest('button[data-direction]');
                if (!button) return;
                const direction = parseInt(button.dataset.direction, 10);
                const steps = parseInt(button.dataset.steps, 10);
                if (direction !== 1 && direction !== -1) return;
                if (!Number.isInteger(steps) || steps < 1) return;
                startScanBatch(direction, steps);
            });

            document.body.appendChild(overlay);
            updateScanOverlay();
        };

        if (document.body) {
            mountOverlay();
        } else {
            document.addEventListener('DOMContentLoaded', mountOverlay, { once: true });
        }

        const observer = new MutationObserver(() => mountOverlay());
        observer.observe(document.documentElement, { childList: true, subtree: true });
    }

    function ensureOverlayStyle() {
        if (document.getElementById(OVERLAY_STYLE_ID)) return;

        const style = document.createElement('style');
        style.id = OVERLAY_STYLE_ID;
        style.textContent = `
            #${OVERLAY_ID} {
                position: fixed;
                top: 8px;
                right: 8px;
                z-index: 999999;
                width: 188px;
                padding: 6px;
                border: 1px solid rgba(125, 174, 255, 0.28);
                border-radius: 7px;
                background: rgba(8, 14, 28, 0.72);
                box-shadow: 0 5px 14px rgba(0, 0, 0, 0.24);
                color: #d9e6ff;
                font: 9px/1.2 Verdana, Arial, sans-serif;
                backdrop-filter: blur(3px);
                opacity: 0.76;
            }

            #${OVERLAY_ID} .ogmap-scan-overlay__title-row {
                display: flex;
                align-items: baseline;
                justify-content: space-between;
                gap: 6px;
                margin-bottom: 4px;
            }

            #${OVERLAY_ID} .ogmap-scan-overlay__title {
                font-size: 10px;
                font-weight: 700;
                letter-spacing: 0.03em;
                text-transform: uppercase;
            }

            #${OVERLAY_ID} .ogmap-scan-overlay__version {
                color: #87a5d9;
                font-size: 8px;
                line-height: 1;
                white-space: nowrap;
            }

            #${OVERLAY_ID} .ogmap-scan-overlay__actions {
                display: grid;
                gap: 3px;
            }

            #${OVERLAY_ID} button {
                border: 1px solid rgba(125, 174, 255, 0.45);
                border-radius: 4px;
                padding: 3px 5px;
                background: linear-gradient(180deg, rgba(65, 107, 178, 0.95), rgba(31, 53, 97, 0.95));
                color: #f3f7ff;
                font: inherit;
                font-weight: 700;
                cursor: pointer;
                transition: transform 120ms ease, opacity 120ms ease, filter 120ms ease;
            }

            #${OVERLAY_ID} button:hover:not(:disabled) {
                filter: brightness(1.08);
                transform: translateY(-1px);
            }

            #${OVERLAY_ID} button:disabled {
                opacity: 0.55;
                cursor: progress;
                transform: none;
            }

            #${OVERLAY_ID} .ogmap-scan-overlay__abort {
                background: linear-gradient(180deg, rgba(131, 49, 49, 0.96), rgba(80, 22, 22, 0.96));
                border-color: rgba(238, 139, 139, 0.5);
            }

            #${OVERLAY_ID} .ogmap-scan-overlay__status {
                margin-top: 4px;
                min-height: 11px;
                color: #98b5eb;
            }

            #${OVERLAY_ID} .ogmap-scan-overlay__log {
                margin-top: 5px;
                padding-top: 5px;
                border-top: 1px solid rgba(125, 174, 255, 0.18);
            }

            #${OVERLAY_ID} .ogmap-scan-overlay__log-title {
                margin-bottom: 3px;
                color: #bfd3ff;
                font-size: 8px;
                font-weight: 700;
                letter-spacing: 0.03em;
                text-transform: uppercase;
            }

            #${OVERLAY_ID} .ogmap-scan-overlay__log-list {
                display: grid;
                gap: 2px;
                max-height: 110px;
                overflow-y: auto;
                padding-right: 1px;
            }

            #${OVERLAY_ID} .ogmap-scan-overlay__log-entry {
                display: flex;
                justify-content: space-between;
                gap: 4px;
                padding: 2px 3px;
                border-radius: 4px;
                background: rgba(29, 43, 72, 0.34);
                color: #dce8ff;
                text-decoration: none;
                transition: background 120ms ease, filter 120ms ease;
            }

            #${OVERLAY_ID} .ogmap-scan-overlay__log-entry:hover {
                background: rgba(45, 67, 112, 0.46);
                filter: brightness(1.05);
            }

            #${OVERLAY_ID} .ogmap-scan-overlay__log-coord {
                font-weight: 700;
                white-space: nowrap;
            }

            #${OVERLAY_ID} .ogmap-scan-overlay__log-meta {
                color: #9bb7ea;
                text-align: right;
                white-space: nowrap;
            }

            #${OVERLAY_ID} .ogmap-scan-overlay__log-empty {
                color: #7f98c6;
                font-style: italic;
            }
        `;

        (document.head || document.documentElement).appendChild(style);
    }

    function updateScanOverlay(message) {
        const overlay = document.getElementById(OVERLAY_ID);
        if (!overlay) return;

        const position = getCurrentGalaxySystem();
        const status = overlay.querySelector('.ogmap-scan-overlay__status');
        const buttons = overlay.querySelectorAll('button[data-direction]');
        const abortButton = overlay.querySelector('button[data-action="abort"]');
        const isRunning = Boolean(scanBatchState?.running);

        buttons.forEach(button => {
            button.disabled = isRunning;
        });
        if (abortButton) {
            abortButton.disabled = !isRunning;
        }

        if (status) {
            if (message) {
                status.textContent = message;
            } else if (isRunning) {
                const remaining = Math.max(0, scanBatchState.totalSteps - scanBatchState.completedSteps);
                status.textContent = `Scanning ${remaining}/${scanBatchState.totalSteps} remaining`;
            } else if (position) {
                status.textContent = `Current G${position.galaxy} S${position.system}`;
            } else {
                status.textContent = 'Ready';
            }
        }

        renderTransferLog();
    }

    function renderTransferLog() {
        const overlay = document.getElementById(OVERLAY_ID);
        if (!overlay) return;

        const logList = overlay.querySelector('.ogmap-scan-overlay__log-list');
        if (!logList) return;

        if (!transferLogEntries.length) {
            logList.innerHTML = '<div class="ogmap-scan-overlay__log-empty">No uploads in this session yet.</div>';
            return;
        }

        logList.innerHTML = transferLogEntries.map(entry => `
            <a class="ogmap-scan-overlay__log-entry" href="${entry.mapUrl}" target="_blank" rel="noopener">
                <div class="ogmap-scan-overlay__log-coord">G${entry.galaxy} S${entry.system}</div>
                <div class="ogmap-scan-overlay__log-meta">${entry.savedPlanets}P · ${entry.time}</div>
            </a>
        `).join('');
    }

    function pushTransferLogEntry(payload, result) {
        const saved = result?.data?.saved;
        const time = new Date().toLocaleTimeString('de-AT', {
            hour: '2-digit',
            minute: '2-digit',
            second: '2-digit',
        });

        transferLogEntries.unshift({
            galaxy: payload.galaxy,
            system: payload.system,
            savedPlanets: saved?.planets ?? payload.planets.length,
            time,
            mapUrl: buildMapUrl(payload.universe, payload.galaxy, payload.system),
        });

        if (transferLogEntries.length > MAX_TRANSFER_LOG_ENTRIES) {
            transferLogEntries = transferLogEntries.slice(0, MAX_TRANSFER_LOG_ENTRIES);
        }

        updateScanOverlay();
    }

    function buildMapUrl(universe, galaxy, system) {
        const url = new URL('../map.php', CONFIG.apiUrl);
        if (universe) {
            url.searchParams.set('universe', universe);
        }
        url.searchParams.set('target', `${galaxy}:${system}`);
        return url.toString();
    }

    function getCurrentGalaxySystem() {
        const fieldSelectors = [
            ['#galaxy_input', '#system_input'],
            ['input[name="galaxy"]', 'input[name="system"]'],
            ['#galaxy', '#system'],
        ];

        for (const [galaxySelector, systemSelector] of fieldSelectors) {
            const galaxyField = document.querySelector(galaxySelector);
            const systemField = document.querySelector(systemSelector);
            const galaxy = parseInt(galaxyField?.value, 10);
            const system = parseInt(systemField?.value, 10);
            if (Number.isInteger(galaxy) && Number.isInteger(system)) {
                return { galaxy, system };
            }
        }

        const params = new URLSearchParams(window.location.search);
        const galaxy = parseInt(params.get('galaxy'), 10);
        const system = parseInt(params.get('system'), 10);
        if (Number.isInteger(galaxy) && Number.isInteger(system)) {
            return { galaxy, system };
        }

        return null;
    }

    function startScanBatch(direction, stepsToScan) {
        if (scanBatchState?.running) return;

        const current = getCurrentGalaxySystem();
        if (!current) {
            console.warn('[OGMap] Scan-Overlay: aktuelle Galaxie/System-Position konnte nicht gelesen werden.');
            updateScanOverlay('Position nicht erkannt');
            return;
        }

        const steps = buildScanSteps(current, direction, stepsToScan);
        if (!steps.length) {
            updateScanOverlay('Am Rand angekommen');
            return;
        }

        scanBatchState = {
            running: true,
            direction,
            requestedSteps: stepsToScan,
            galaxy: current.galaxy,
            totalSteps: steps.length,
            completedSteps: 0,
            steps,
            timer: null,
        };

        updateScanOverlay(direction > 0
            ? `Starte +${steps.length} Systeme`
            : `Starte -${steps.length} Systeme`);

        runNextScanStep();
    }

    function buildScanSteps(current, direction, count) {
        const steps = [];
        let system = current.system;

        for (let i = 0; i < count; i += 1) {
            const next = shiftSystemOnly(current.galaxy, system, direction);
            if (!next) break;
            steps.push(next);
            system = next.system;
        }

        return steps;
    }

    function shiftSystemOnly(galaxy, system, direction) {
        let nextSystem = system + direction;
        if (nextSystem < 1 || nextSystem > 499) {
            return null;
        }
        return { galaxy, system: nextSystem };
    }

    function runNextScanStep() {
        if (!scanBatchState?.running) return;

        const nextTarget = scanBatchState.steps[scanBatchState.completedSteps];
        if (!nextTarget) {
            finishScanBatch();
            return;
        }

        const navigated = navigateToGalaxySystem(nextTarget);
        if (!navigated) {
            console.warn('[OGMap] Scan overlay: navigation failed for', nextTarget);
            finishScanBatch('Navigation failed');
            return;
        }

        scanBatchState.completedSteps += 1;
        const done = scanBatchState.completedSteps;
        const total = scanBatchState.totalSteps;
        updateScanOverlay(`Scanning ${done}/${total}: G${nextTarget.galaxy} S${nextTarget.system}`);

        scanBatchState.timer = window.setTimeout(() => {
            runNextScanStep();
        }, SCAN_STEP_DELAY_MS);
    }

    function finishScanBatch(message) {
        if (scanBatchState?.timer) {
            window.clearTimeout(scanBatchState.timer);
        }

        const finalMessage = message || `Fertig: ${scanBatchState?.completedSteps ?? 0} Systeme`;
        scanBatchState = null;
        updateScanOverlay(finalMessage);

        window.setTimeout(() => {
            if (!scanBatchState) {
                updateScanOverlay();
            }
        }, 1600);
    }

    function abortScanBatch() {
        if (!scanBatchState?.running) {
            updateScanOverlay('Nichts aktiv');
            window.setTimeout(() => {
                if (!scanBatchState) {
                    updateScanOverlay();
                }
            }, 1200);
            return;
        }

        finishScanBatch(`Abgebrochen bei ${scanBatchState.completedSteps}/${scanBatchState.totalSteps}`);
    }

    function navigateToGalaxySystem(target) {
        if (!target) return false;

        return submitGalaxyCoordinates(target.galaxy, target.system);
    }

    function submitGalaxyCoordinates(galaxy, system) {
        const fieldPairs = [
            ['#galaxy_input', '#system_input'],
            ['input[name="galaxy"]', 'input[name="system"]'],
            ['#galaxy', '#system'],
        ];

        let galaxyField = null;
        let systemField = null;

        for (const [galaxySelector, systemSelector] of fieldPairs) {
            galaxyField = document.querySelector(galaxySelector);
            systemField = document.querySelector(systemSelector);
            if (galaxyField && systemField) break;
        }

        if (!galaxyField || !systemField) {
            return false;
        }

        setInputValue(galaxyField, String(galaxy));
        setInputValue(systemField, String(system));

        const submitSelectors = [
            '#galaxyHeader .btn_blue',
            '#galaxyHeader button[type="submit"]',
            '#galaxyHeader input[type="submit"]',
            '#galaxytable button[type="submit"]',
            'form[action*="galaxy"] button[type="submit"]',
            'form[action*="galaxy"] input[type="submit"]',
            '.galaxy_icons .btn_blue',
        ];

        for (const selector of submitSelectors) {
            const submitButton = document.querySelector(selector);
            if (submitButton) {
                submitButton.click();
                return true;
            }
        }

        const form = galaxyField.form || systemField.form || document.querySelector('form[action*="galaxy"]');
        if (form) {
            if (typeof form.requestSubmit === 'function') {
                form.requestSubmit();
            } else {
                form.submit();
            }
            return true;
        }

        systemField.dispatchEvent(new KeyboardEvent('keydown', {
            bubbles: true,
            cancelable: true,
            key: 'Enter',
            code: 'Enter',
        }));
        systemField.dispatchEvent(new KeyboardEvent('keyup', {
            bubbles: true,
            cancelable: true,
            key: 'Enter',
            code: 'Enter',
        }));
        return true;
    }

    function setInputValue(field, value) {
        const descriptor = Object.getOwnPropertyDescriptor(window.HTMLInputElement.prototype, 'value');
        if (descriptor?.set) {
            descriptor.set.call(field, value);
        } else {
            field.value = value;
        }

        field.dispatchEvent(new Event('input', { bubbles: true }));
        field.dispatchEvent(new Event('change', { bubbles: true }));
    }

})();
