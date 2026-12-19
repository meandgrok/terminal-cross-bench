<?php
/**
 * Read-only /skins/ routes for a standalone checkout.
 *
 * Serves GET /skins/list, /skins/active, /skins/dsc-load.js, /skins/<code>/<file>,
 * and the shared spelling files under /skins/spell/.
 * Skins are looked up in order: DECK_BUILTIN_SKINS, a parent .mypi/skins folder
 * (Surface layout, read only), Maker_CC/ROM_DECK/skins above this ROM (the Pocket
 * ROM collection), then the bundled vendor/skins copy. Nothing writes a .mypi/ folder.
 */
declare(strict_types=1);

const TTC_SKIN_TYPES = [
    'js' => 'text/javascript; charset=utf-8',
    'css' => 'text/css; charset=utf-8',
    'json' => 'application/json; charset=utf-8',
    'woff' => 'font/woff',
    'woff2' => 'font/woff2',
    'ttf' => 'font/ttf',
    'otf' => 'font/otf',
    'png' => 'image/png',
    'jpg' => 'image/jpeg',
    'jpeg' => 'image/jpeg',
    'gif' => 'image/gif',
    'webp' => 'image/webp',
    'aff' => 'text/plain; charset=utf-8',
    'dic' => 'text/plain; charset=utf-8',
];

function ttc_skins_dir(): string {
    $env = trim((string) (getenv('DECK_BUILTIN_SKINS') ?: ''));
    if ($env !== '' && is_file($env . '/dsc-load.js')) {
        return $env;
    }
    $root = __DIR__;
    for ($p = $root; ; $p = dirname($p)) {
        if (is_file($p . '/.mypi/skins/dsc-load.js')) {
            return $p . '/.mypi/skins';
        }
        if (is_file($p . '/Maker_CC/ROM_DECK/skins/dsc-load.js')) {
            return $p . '/Maker_CC/ROM_DECK/skins';
        }
        if (dirname($p) === $p) {
            break;
        }
    }
    return $root . '/vendor/skins';
}

/** @return list<array<string,mixed>> */
function ttc_skin_list(): array {
    $dir = ttc_skins_dir();
    $out = [];
    foreach (glob($dir . '/*.dsc') ?: [] as $d) {
        if (!is_dir($d) || !is_file($d . '/dsc.manifest')) {
            continue;
        }
        $man = json_decode((string) file_get_contents($d . '/dsc.manifest'), true);
        if (!is_array($man)) {
            continue;
        }
        $code = trim((string) ($man['code'] ?? ''));
        $name = trim((string) ($man['name'] ?? ''));
        if (!preg_match('/^[a-z0-9]+\.[a-z0-9]{3}$/', $code) || !preg_match('/^[A-Za-z0-9._-]{1,64}$/', $name)) {
            continue;
        }
        $roms = [];
        foreach (glob($d . '/roms/*.css') ?: [] as $c) {
            $roms[] = basename($c, '.css');
        }
        sort($roms);
        $out[] = [
            'code' => $code,
            'name' => $name,
            'scheme' => (string) ($man['scheme'] ?? 'dark'),
            'preview' => array_slice(array_map('strval', (array) ($man['preview'] ?? [])), 0, 8),
            'builtin' => true,
            'v' => (int) ($man['version'] ?? 1),
            'roms' => $roms,
            '_dir' => $d,
        ];
    }
    return $out;
}

function ttc_skin_public(array $s): array {
    return array_filter($s, fn($k) => !str_starts_with((string) $k, '_'), ARRAY_FILTER_USE_KEY);
}

function ttc_skin_active(): array {
    foreach (ttc_skin_list() as $s) {
        if ($s['code'] === 'cc.dex') {
            return ttc_skin_public($s);
        }
    }
    return ['code' => 'cc.dex', 'name' => 'DEX_DARK', 'builtin' => true, 'roms' => [], 'v' => 1];
}

function ttc_send_file(string $file): bool {
    $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
    if (!is_file($file) || !isset(TTC_SKIN_TYPES[$ext])) {
        http_response_code(404);
        header('Content-Type: text/plain; charset=utf-8');
        echo 'skin file not found';
        return true;
    }
    header('Content-Type: ' . TTC_SKIN_TYPES[$ext]);
    header('Content-Length: ' . (string) filesize($file));
    header('Cache-Control: no-cache');
    readfile($file);
    return true;
}

function ttc_send_json(array $obj, int $code = 200): bool {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($obj, JSON_UNESCAPED_SLASHES);
    return true;
}

/** Handle a /skins/... path. Returns true if claimed. */
function ttc_serve_skins(string $path): bool {
    if (!str_starts_with($path, '/skins/')) {
        return false;
    }
    $dir = ttc_skins_dir();
    $rest = rawurldecode(substr($path, strlen('/skins/')));

    if (str_starts_with($rest, 'spell/')) {
        $name = substr($rest, strlen('spell/'));
        if (in_array($name, ['spell.js', 'nspell.js', 'en_US.aff', 'en_US.dic'], true)) {
            return ttc_send_file($dir . '/spell/' . $name);
        }
        if ($name === 'words') {
            return ttc_send_json(['ok' => true, 'words' => []]);
        }
        if ($name === 'check') {
            $w = (string) ($_GET['w'] ?? '');
            return ttc_send_json(['ok' => true, 'word' => $w, 'source' => 'none', 'known' => null, 'suggestions' => []]);
        }
        if ($name === 'add') {
            return ttc_send_json(['ok' => true, 'word' => (string) ($_GET['w'] ?? ''), 'source' => 'none']);
        }
        http_response_code(404);
        return true;
    }
    if ($rest === 'list') {
        $list = array_map('ttc_skin_public', ttc_skin_list());
        return ttc_send_json(['ok' => true, 'skins' => $list, 'active' => ttc_skin_active()]);
    }
    if ($rest === 'active' || $rest === 'current') {
        return ttc_send_json(['ok' => true, 'skin' => ttc_skin_active()]);
    }
    if ($rest === 'dsc-load.js') {
        return ttc_send_file($dir . '/dsc-load.js');
    }
    $parts = explode('/', $rest, 2);
    if (count($parts) !== 2) {
        http_response_code(404);
        return true;
    }
    [$code, $rel] = $parts;
    if (!preg_match('/^[a-z0-9]+\.[a-z0-9]{3}$/', $code) || str_contains($rel, '..') || str_contains($rel, '\\')) {
        http_response_code(404);
        return true;
    }
    foreach (ttc_skin_list() as $s) {
        if ($s['code'] === $code) {
            return ttc_send_file($s['_dir'] . '/' . $rel);
        }
    }
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'skin not found';
    return true;
}
