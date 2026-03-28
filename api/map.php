<?php
/**
 * OGMap - Map Data API
 * Liefert alle gescannten Planeten gruppiert nach Galaxie/System als JSON.
 * GET ?universes=1  → gibt nur die Liste aller Universen zurück
 * GET ?universe=s271-de → filtert nach Universum
 */
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

require_once dirname(__DIR__) . '/config/dbconnection.php';

try {
    $pdo = new PDO(
        sprintf('mysql:host=%s;dbname=%s;charset=%s', DB_HOST, DB_NAME, DB_CHARSET),
        DB_USER, DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'DB connection failed']);
    exit;
}

// ── Modus: nur Universum-Liste zurückgeben ────────────────────────────────────
if (isset($_GET['universes'])) {
    $stmt = $pdo->query('SELECT DISTINCT universe FROM planets ORDER BY universe');
    $list = $stmt->fetchAll(PDO::FETCH_COLUMN);
    echo json_encode(ogmapBuildUniverseOptions($list), JSON_UNESCAPED_UNICODE);
    exit;
}

// ── Universum filtern ─────────────────────────────────────────────────────────
$universe = isset($_GET['universe']) ? trim($_GET['universe']) : null;

if ($universe) {
    $stmt = $pdo->prepare('
        SELECT
            p.galaxy, p.system, p.position,
            p.planet_name, p.planet_type, p.planet_image, p.planet_image_url,
            p.has_moon, p.moon_image, p.moon_image_url, p.debris_metal, p.debris_crystal,
            p.player_id, p.alliance_id, p.last_updated,
            pl.player_name, pl.status AS player_status,
            a.alliance_name, a.alliance_tag
        FROM planets p
        LEFT JOIN players   pl ON p.player_id   = pl.ogame_player_id AND p.universe = pl.universe
        LEFT JOIN alliances a  ON p.alliance_id = a.ogame_alliance_id AND p.universe = a.universe
        WHERE p.universe = :universe
        ORDER BY p.galaxy, p.system, p.position
    ');
    $stmt->execute([':universe' => $universe]);
} else {
    $stmt = $pdo->query('
        SELECT
            p.galaxy, p.system, p.position,
            p.planet_name, p.planet_type, p.planet_image, p.planet_image_url,
            p.has_moon, p.moon_image, p.moon_image_url, p.debris_metal, p.debris_crystal,
            p.player_id, p.alliance_id, p.last_updated,
            pl.player_name, pl.status AS player_status,
            a.alliance_name, a.alliance_tag
        FROM planets p
        LEFT JOIN players   pl ON p.player_id   = pl.ogame_player_id AND p.universe = pl.universe
        LEFT JOIN alliances a  ON p.alliance_id = a.ogame_alliance_id AND p.universe = a.universe
        ORDER BY p.galaxy, p.system, p.position
    ');
}

$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ── Hierarchie aufbauen ───────────────────────────────────────────────────────
$galaxies = [];
foreach ($rows as $row) {
    $g = (int) $row['galaxy'];
    $s = (int) $row['system'];

    if (!isset($galaxies[$g]))          $galaxies[$g] = ['id' => $g, 'systems' => []];
    if (!isset($galaxies[$g]['systems'][$s])) $galaxies[$g]['systems'][$s] = ['id' => $s, 'planets' => []];

    $galaxies[$g]['systems'][$s]['planets'][] = [
        'pos'           => (int) $row['position'],
        'name'          => $row['planet_name'],
        'type'          => $row['planet_type'],
        'image'         => $row['planet_image'],
        'image_url'     => $row['planet_image_url'],
        'moon'          => (bool) $row['has_moon'],
        'moon_image'    => $row['moon_image'],
        'moon_image_url'=> $row['moon_image_url'],
        'debris_m'      => (int) $row['debris_metal'],
        'debris_c'      => (int) $row['debris_crystal'],
        'player_id'     => $row['player_id']   ? (int) $row['player_id']   : null,
        'player_name'   => $row['player_name'],
        'player_status' => $row['player_status'],
        'alliance_id'   => $row['alliance_id'] ? (int) $row['alliance_id'] : null,
        'alliance_name' => $row['alliance_name'],
        'alliance_tag'  => $row['alliance_tag'],
        'updated'       => $row['last_updated'],
    ];
}

$output = [];
foreach ($galaxies as $galaxy) {
    $systems = array_values($galaxy['systems']);
    $output[] = ['id' => $galaxy['id'], 'systems' => $systems];
}

echo json_encode($output, JSON_UNESCAPED_UNICODE);

function ogmapBuildUniverseOptions(array $universes): array
{
    $nameMap = ogmapFetchUniverseNameMap();
    $options = [];

    foreach ($universes as $universe) {
        $universe = trim((string) $universe);
        if ($universe === '') {
            continue;
        }

        $name = $nameMap[$universe] ?? null;
        $options[] = [
            'id' => $universe,
            'name' => $name,
            'label' => $name ? sprintf('%s (%s)', $name, $universe) : $universe,
        ];
    }

    return $options;
}

function ogmapFetchUniverseNameMap(): array
{
    $json = @file_get_contents('https://lobby.ogame.gameforge.com/api/servers');
    if (!is_string($json) || $json === '') {
        return [];
    }

    $servers = json_decode($json, true);
    if (!is_array($servers)) {
        return [];
    }

    $map = [];
    foreach ($servers as $server) {
        if (!is_array($server)) {
            continue;
        }

        $language = strtolower(trim((string) ($server['language'] ?? '')));
        $number = (int) ($server['number'] ?? 0);
        $name = trim((string) ($server['name'] ?? ''));
        if ($language === '' || $number <= 0 || $name === '') {
            continue;
        }

        $map[sprintf('s%d-%s', $number, $language)] = $name;
    }

    return $map;
}
