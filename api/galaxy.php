<?php
/**
 * OGMap - Galaxy Data API
 * Empfängt Galaxie-Scandaten vom Tampermonkey Script
 * und schreibt sie in die MariaDB Datenbank.
 */

require_once __DIR__ . '/image-cache.php';
require_once dirname(__DIR__) . '/config/dbconnection.php';

// ─── Konfiguration ────────────────────────────────────────────────────────────
define('OGMAP_API_KEY_PREFIX', 'OGMap_7TcXahGe_');

// ─── CORS Headers ─────────────────────────────────────────────────────────────
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if (ogmapIsAllowedOrigin($origin)) {
    header("Access-Control-Allow-Origin: $origin");
} else {
    header('Access-Control-Allow-Origin: *');
}
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-Requested-With, X-OGMap-API-Key');
header('Content-Type: application/json; charset=utf-8');

// Preflight-Request beantworten
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

// Nur POST erlauben
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(405, 'Method Not Allowed');
}

if (!ogmapHasValidApiKey()) {
    respond(403, 'Forbidden');
}

// ─── Input lesen & validieren ─────────────────────────────────────────────────
$raw = file_get_contents('php://input');
$data = json_decode($raw, true);

if (json_last_error() !== JSON_ERROR_NONE) {
    respond(400, 'Invalid JSON: ' . json_last_error_msg());
}

// Pflichtfelder prüfen
$required = ['universe', 'galaxy', 'system', 'planets'];
foreach ($required as $field) {
    if (!isset($data[$field])) {
        respond(400, "Missing required field: $field");
    }
}

$universe  = trim($data['universe']);         // z.B. "s271-de"
$galaxy    = (int) $data['galaxy'];           // 1–9
$system    = (int) $data['system'];           // 1–499
$scannedBy = isset($data['scanned_by']) ? (int) $data['scanned_by'] : null;
$planets   = $data['planets'];               // Array der Slots

if ($galaxy < 1 || $galaxy > 9 || $system < 1 || $system > 499) {
    respond(400, 'Invalid galaxy/system coordinates');
}

if (!is_array($planets) || empty($planets)) {
    respond(400, 'planets must be a non-empty array');
}

// ─── DB-Verbindung ────────────────────────────────────────────────────────────
try {
    $dsn = sprintf('mysql:host=%s;dbname=%s;charset=%s', DB_HOST, DB_NAME, DB_CHARSET);
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
} catch (PDOException $e) {
    respond(500, 'DB connection failed: ' . $e->getMessage());
}

// ─── Verarbeitung ─────────────────────────────────────────────────────────────
$stats = ['planets' => 0, 'players' => 0, 'alliances' => 0];

try {
    $pdo->beginTransaction();

    foreach ($planets as $slot) {
        $position = (int) ($slot['position'] ?? 0);
        if ($position < 1 || $position > 15) continue;

        // ── Alliance speichern ─────────────────────────────────────────────
        $allianceId = null;
        if (!empty($slot['alliance_id'])) {
            $allianceId = (int) $slot['alliance_id'];
            upsertAlliance($pdo, $universe, $allianceId, $slot);
            $stats['alliances']++;
        }

        // ── Player speichern ───────────────────────────────────────────────
        $playerId = null;
        if (!empty($slot['player_id'])) {
            $playerId = (int) $slot['player_id'];
            upsertPlayer($pdo, $universe, $playerId, $allianceId, $slot);
            $stats['players']++;
        }

        // ── Planet speichern ───────────────────────────────────────────────
        upsertPlanet($pdo, $universe, $galaxy, $system, $position, $playerId, $allianceId, $slot);
        $stats['planets']++;
    }

    // ── Scan-Log eintragen ─────────────────────────────────────────────────
    $stmt = $pdo->prepare('
        INSERT INTO scan_log (universe, galaxy, system, scanned_by)
        VALUES (:universe, :galaxy, :system, :scanned_by)
    ');
    $stmt->execute([
        ':universe'   => $universe,
        ':galaxy'     => $galaxy,
        ':system'     => $system,
        ':scanned_by' => $scannedBy,
    ]);

    $pdo->commit();

} catch (PDOException $e) {
    $pdo->rollBack();
    respond(500, 'DB error: ' . $e->getMessage());
}

respond(200, 'OK', [
    'universe' => $universe,
    'galaxy'   => $galaxy,
    'system'   => $system,
    'saved'    => $stats,
]);

// ─── Hilfsfunktionen ──────────────────────────────────────────────────────────

function upsertAlliance(PDO $pdo, string $universe, int $allianceId, array $slot): void
{
    $stmt = $pdo->prepare('
        INSERT INTO alliances (universe, ogame_alliance_id, alliance_name, alliance_tag)
        VALUES (:universe, :ogame_alliance_id, :alliance_name, :alliance_tag)
        ON DUPLICATE KEY UPDATE
            alliance_name = VALUES(alliance_name),
            alliance_tag  = VALUES(alliance_tag),
            last_updated  = CURRENT_TIMESTAMP
    ');
    $stmt->execute([
        ':universe'         => $universe,
        ':ogame_alliance_id'=> $allianceId,
        ':alliance_name'    => $slot['alliance_name'] ?? null,
        ':alliance_tag'     => $slot['alliance_tag']  ?? null,
    ]);
}

function upsertPlayer(PDO $pdo, string $universe, int $playerId, ?int $allianceId, array $slot): void
{
    $stmt = $pdo->prepare('
        INSERT INTO players (universe, ogame_player_id, player_name, status, alliance_id)
        VALUES (:universe, :ogame_player_id, :player_name, :status, :alliance_id)
        ON DUPLICATE KEY UPDATE
            player_name  = VALUES(player_name),
            status       = VALUES(status),
            alliance_id  = VALUES(alliance_id),
            last_updated = CURRENT_TIMESTAMP
    ');
    $stmt->execute([
        ':universe'        => $universe,
        ':ogame_player_id' => $playerId,
        ':player_name'     => $slot['player_name']   ?? null,
        ':status'          => $slot['player_status'] ?? '',
        ':alliance_id'     => $allianceId,
    ]);
}

function upsertPlanet(
    PDO $pdo,
    string $universe,
    int $galaxy,
    int $system,
    int $position,
    ?int $playerId,
    ?int $allianceId,
    array $slot
): void {
    $planetImageUrl = ogmapImageCacheStoreLocal(
        'planet',
        $slot['planet_image'] ?? null,
        $slot['planet_image_url'] ?? null
    );
    $moonImageUrl = ogmapImageCacheStoreLocal(
        'moon',
        $slot['moon_image'] ?? null,
        $slot['moon_image_url'] ?? null
    );

    $stmt = $pdo->prepare('
        INSERT INTO planets (
            universe, galaxy, system, position,
            planet_name, planet_type, planet_image, planet_image_url,
            has_moon, moon_image, moon_image_url,
            debris_metal, debris_crystal,
            player_id, alliance_id
        ) VALUES (
            :universe, :galaxy, :system, :position,
            :planet_name, :planet_type, :planet_image, :planet_image_url,
            :has_moon, :moon_image, :moon_image_url,
            :debris_metal, :debris_crystal,
            :player_id, :alliance_id
        )
        ON DUPLICATE KEY UPDATE
            planet_name    = VALUES(planet_name),
            planet_type    = VALUES(planet_type),
            planet_image   = VALUES(planet_image),
            planet_image_url = VALUES(planet_image_url),
            has_moon       = VALUES(has_moon),
            moon_image     = VALUES(moon_image),
            moon_image_url = VALUES(moon_image_url),
            debris_metal   = VALUES(debris_metal),
            debris_crystal = VALUES(debris_crystal),
            player_id      = VALUES(player_id),
            alliance_id    = VALUES(alliance_id),
            last_updated   = CURRENT_TIMESTAMP
    ');
    $stmt->execute([
        ':universe'      => $universe,
        ':galaxy'        => $galaxy,
        ':system'        => $system,
        ':position'      => $position,
        ':planet_name'   => $slot['planet_name']    ?? null,
        ':planet_type'   => $slot['planet_type']    ?? 'empty',
        ':planet_image'  => $slot['planet_image']   ?? null,
        ':planet_image_url' => $planetImageUrl,
        ':has_moon'      => (int) ($slot['has_moon'] ?? false),
        ':moon_image'    => $slot['moon_image']     ?? null,
        ':moon_image_url' => $moonImageUrl,
        ':debris_metal'  => (int) ($slot['debris_metal']   ?? 0),
        ':debris_crystal'=> (int) ($slot['debris_crystal'] ?? 0),
        ':player_id'     => $playerId,
        ':alliance_id'   => $allianceId,
    ]);
}

function respond(int $code, string $message, array $data = []): never
{
    http_response_code($code);
    echo json_encode([
        'status'  => $code,
        'message' => $message,
        'data'    => $data,
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

function ogmapHasValidApiKey(): bool
{
    $providedKey = trim((string) ($_SERVER['HTTP_X_OGMAP_API_KEY'] ?? ''));
    if ($providedKey === '') {
        return false;
    }

    return hash_equals(ogmapBuildApiKey(), $providedKey);
}

function ogmapBuildApiKey(): string
{
    $todayUtc = new DateTimeImmutable('now', new DateTimeZone('UTC'));
    return OGMAP_API_KEY_PREFIX . $todayUtc->format('Ymd');
}

function ogmapIsAllowedOrigin(string $origin): bool
{
    if ($origin === '') {
        return false;
    }

    return (bool) preg_match(
        '#^https://[a-z0-9-]+\.ogame\.gameforge\.com$#i',
        $origin
    );
}
