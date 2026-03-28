<?php

function ogmapImageCacheRoot(): string
{
    return dirname(__DIR__) . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'cache';
}

function ogmapImageCacheTypeDir(string $type): string
{
    return $type === 'moon' ? 'moons' : 'planets';
}

function ogmapImageCacheDiskDir(string $type): string
{
    return ogmapImageCacheRoot() . DIRECTORY_SEPARATOR . ogmapImageCacheTypeDir($type);
}

function ogmapImageCachePublicDir(string $type): string
{
    return 'assets/cache/' . ogmapImageCacheTypeDir($type);
}

function ogmapImageCacheSlug(?string $key): string
{
    $key = strtolower(trim((string) $key));
    $slug = preg_replace('/[^a-z0-9_-]+/', '-', $key) ?? '';
    $slug = trim($slug, '-');
    return $slug !== '' ? $slug : 'image';
}

function ogmapImageCacheBaseName(?string $key, string $url): string
{
    return ogmapImageCacheSlug($key) . '-' . substr(sha1($url), 0, 12);
}

function ogmapImageCacheAllowedUrl(string $url): bool
{
    if (!filter_var($url, FILTER_VALIDATE_URL)) {
        return false;
    }

    $parts = parse_url($url);
    $scheme = strtolower($parts['scheme'] ?? '');
    $host = strtolower($parts['host'] ?? '');

    if (!in_array($scheme, ['http', 'https'], true) || $host === '') {
        return false;
    }

    return str_ends_with($host, '.gfsrv.net')
        || str_ends_with($host, '.gameforge.com')
        || str_ends_with($host, '.ogame.gameforge.com');
}

function ogmapImageCacheFindExisting(string $type, ?string $key, string $url): ?string
{
    $base = ogmapImageCacheBaseName($key, $url);
    $dir = ogmapImageCacheDiskDir($type);

    foreach (['png', 'jpg', 'jpeg', 'webp', 'gif'] as $ext) {
        $path = $dir . DIRECTORY_SEPARATOR . $base . '.' . $ext;
        if (is_file($path)) {
            return $path;
        }
    }

    return null;
}

function ogmapImageCachePublicPath(string $type, string $filePath): string
{
    return ogmapImageCachePublicDir($type) . '/' . basename($filePath);
}

function ogmapImageCacheIsLocalUrl(?string $url): bool
{
    $url = trim((string) $url);
    return $url !== '' && (
        str_starts_with($url, 'assets/cache/')
        || str_starts_with($url, '/assets/cache/')
    );
}

function ogmapImageCacheStoreLocal(string $type, ?string $key, ?string $url): ?string
{
    $url = trim((string) $url);
    if ($url === '') {
        return null;
    }

    if (ogmapImageCacheIsLocalUrl($url)) {
        return ltrim($url, '/');
    }

    $existing = ogmapImageCacheFindExisting($type, $key, $url);
    if ($existing) {
        return ogmapImageCachePublicPath($type, $existing);
    }

    $stored = ogmapImageCacheFetch($type, $key, $url);
    if ($stored) {
        return ogmapImageCachePublicPath($type, $stored);
    }

    return null;
}

function ogmapImageCacheFetch(string $type, ?string $key, string $url): ?string
{
    if (!ogmapImageCacheAllowedUrl($url)) {
        return null;
    }

    $existing = ogmapImageCacheFindExisting($type, $key, $url);
    if ($existing) {
        return $existing;
    }

    $dir = ogmapImageCacheDiskDir($type);
    if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
        return null;
    }

    $body = null;
    $contentType = null;

    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_USERAGENT => 'OGMap Image Cache/1.0',
            CURLOPT_HTTPHEADER => ['Accept: image/*'],
            CURLOPT_HEADER => true,
        ]);
        $response = curl_exec($ch);
        if ($response !== false) {
            $headerSize = (int) curl_getinfo($ch, CURLINFO_HEADER_SIZE);
            $contentType = curl_getinfo($ch, CURLINFO_CONTENT_TYPE) ?: null;
            $body = substr($response, $headerSize);
        }
        curl_close($ch);
    } else {
        $context = stream_context_create([
            'http' => [
                'timeout' => 20,
                'follow_location' => 1,
                'header' => "Accept: image/*\r\nUser-Agent: OGMap Image Cache/1.0\r\n",
            ],
        ]);
        $body = @file_get_contents($url, false, $context);
        if (isset($http_response_header) && is_array($http_response_header)) {
            foreach ($http_response_header as $headerLine) {
                if (stripos($headerLine, 'Content-Type:') === 0) {
                    $contentType = trim(substr($headerLine, strlen('Content-Type:')));
                    break;
                }
            }
        }
    }

    if (!is_string($body) || $body === '') {
        return null;
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->buffer($body) ?: $contentType ?: '';
    $ext = match (strtolower((string) $mime)) {
        'image/png' => 'png',
        'image/jpeg' => 'jpg',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
        default => null,
    };

    if ($ext === null) {
        return null;
    }

    $path = $dir . DIRECTORY_SEPARATOR . ogmapImageCacheBaseName($key, $url) . '.' . $ext;
    if (file_put_contents($path, $body, LOCK_EX) === false) {
        return null;
    }

    return $path;
}
