<?php
/**
 * Station paper — hollow halls under library/{station}/.
 * A note is a <stem>.rosedoc package (rosedoc.yaml, file.md, meta, tags, cabinet.notes).
 * Hall dress (index.md, _shell.md) stays markdown. No chips, no bins.
 */
declare(strict_types=1);

function fk_paper_root(): string {
    // migration / tools may pin an arbitrary station folder
    if (!empty($GLOBALS['FK_PAPER_ROOT_OVERRIDE'])) {
        $r = rtrim(str_replace('\\', '/', (string) $GLOBALS['FK_PAPER_ROOT_OVERRIDE']), '/');
    } elseif (function_exists('sdk_paper_root_path')) {
        $r = sdk_paper_root_path();
    } else {
        $r = defined('SDK_LIBRARY_ROOT') ? (SDK_LIBRARY_ROOT . '/io') : (SDK_ROOT . '/library/io');
    }
    $r = rtrim(str_replace('\\', '/', $r), '/');
    if (!is_dir($r)) {
        @mkdir($r, 0775, true);
    }
    return $r;
}

/** Station folder id (io, dr, osx, …). */
function fk_station_id(): string {
    if (!empty($GLOBALS['FK_STATION_OVERRIDE'])) {
        return strtolower((string) $GLOBALS['FK_STATION_OVERRIDE']);
    }
    if (function_exists('sdk_station')) {
        return strtolower((string) sdk_station());
    }
    return 'io';
}

/** Auth / chip code on papers: IOX, DRX, OSX, DCO, ABX, CUX, … */
function fk_station_auth(?string $stationId = null): string {
    $id = $stationId !== null ? strtolower($stationId) : fk_station_id();
    $fallback = [
        'io' => 'IOX',
        'ab' => 'ABX',
        'cu' => 'CUX',
        'icu' => 'CUX',
        'dr' => 'DRX',
        'osx' => 'OSX',
        'rx' => 'OSX',
        'dc' => 'DCO',
        'jx' => 'JX',
    ];
    // only trust sdk meta when this id is a live station (invalid ids fall back to IOX in meta)
    if (
        function_exists('sdk_station_valid')
        && function_exists('sdk_station_meta')
        && sdk_station_valid($id)
    ) {
        $m = sdk_station_meta($id);
        $chip = strtoupper(trim((string) ($m['chip'] ?? '')));
        if ($chip !== '') {
            return $chip;
        }
    }
    return $fallback[$id] ?? strtoupper($id);
}

function fk_terminal_uid(?string $stationId = null): string {
    $auth = strtolower(fk_station_auth($stationId));
    return 'terminal[' . $auth . ']';
}

function fk_bin_filename(?string $stationId = null): string {
    return fk_terminal_uid($stationId) . '-filekeeper.bin';
}

function fk_bin_path(?string $stationId = null): string {
    // bin sits in station root, beside folder dirs / chips
    if ($stationId !== null && function_exists('sdk_paper_root_path')) {
        $root = rtrim(str_replace('\\', '/', sdk_paper_root_path($stationId)), '/');
    } else {
        $root = fk_paper_root();
    }
    return $root . '/' . fk_bin_filename($stationId);
}

function fk_folder_norm(string $folder): string {
    $folder = str_replace(['\\', '..'], ['/', ''], trim($folder));
    $folder = trim($folder, '/');
    if ($folder === '' || $folder === '.' || $folder === '_root') {
        return '';
    }
    $folder = explode('/', $folder)[0];
    $folder = preg_replace('/[^\w\- .]+/u', '', $folder) ?? '';
    $folder = trim($folder);
    if (strlen($folder) > 80) {
        $folder = substr($folder, 0, 80);
    }
    // reserved
    if (preg_match('/^_fk_archive|_mausoleum|^\./', $folder)) {
        return '';
    }
    return $folder;
}

function fk_dir_for_folder(string $folder): string {
    $root = fk_paper_root();
    $folder = fk_folder_norm($folder);
    if ($folder === '') {
        return $root;
    }
    return $root . '/' . $folder;
}

function fk_title_slug(string $title): string {
    $s = strtolower(trim($title));
    $s = preg_replace('/[^a-z0-9]+/', '', $s) ?? '';
    if ($s === '') {
        $s = 'untitled';
    }
    if (strlen($s) > 40) {
        $s = substr($s, 0, 40);
    }
    return $s;
}

/** @deprecated chips retired. Kept so old tools that echo a bin path do not fatal. */
function fk_rebuild_terminal_bin(): void {
}
function fk_note_reserved(string $name): bool {
    $low = strtolower($name);
    if (str_starts_with($low, '_') || str_starts_with($low, '.')) {
        return true;
    }
    return in_array($low, ['index.md', 'readme.md'], true);
}

/** @return list<string> absolute paths to living notes (not hall dress). */
function fk_scan_note_paths(): array {
    $root = fk_paper_root();
    $out = [];
    foreach (scandir($root) ?: [] as $f) {
        if ($f === '.' || $f === '..') {
            continue;
        }
        $full = $root . '/' . $f;
        if (is_file($full) && !fk_note_reserved($f) && str_ends_with(strtolower($f), '.md')) {
            $out[] = $full;
            continue;
        }
        if (!is_dir($full) || $f === '_root' || str_starts_with($f, '_') || str_starts_with($f, '.')) {
            continue;
        }
        if (str_ends_with(strtolower($f), '.rosedoc')) {
            $page = $full . '/file.md';
            if (is_file($page)) {
                $out[] = $page;
            }
            continue;
        }
        foreach (scandir($full) ?: [] as $c) {
            if ($c === '.' || $c === '..') {
                continue;
            }
            $child = $full . '/' . $c;
            if (is_dir($child) && str_ends_with(strtolower($c), '.rosedoc')) {
                $page = $child . '/file.md';
                if (is_file($page)) {
                    $out[] = $page;
                }
                continue;
            }
            if (fk_note_reserved($c) || !str_ends_with(strtolower($c), '.md')) {
                continue;
            }
            $out[] = $child;
        }
    }
    return $out;
}

function fk_is_rosedoc_page(string $path): bool {
    $parent = basename(dirname(str_replace('\\', '/', $path)));
    return strtolower(basename($path)) === 'file.md' && str_ends_with(strtolower($parent), '.rosedoc');
}

function fk_stem_from_path(string $path): string {
    if (fk_is_rosedoc_page($path)) {
        $parent = basename(dirname(str_replace('\\', '/', $path)));
        return substr($parent, 0, -strlen('.rosedoc'));
    }
    $base = basename($path);
    if (str_ends_with(strtolower($base), '.md')) {
        $base = substr($base, 0, -3);
    }
    return $base;
}

function fk_folder_from_path(string $path): string {
    $norm = str_replace('\\', '/', $path);
    $parent = basename(dirname($norm));
    if (fk_is_rosedoc_page($path)) {
        $parent = basename(dirname(dirname($norm)));
    }
    if ($parent === '_root' || $parent === basename(fk_paper_root())) {
        return '';
    }
    return fk_folder_norm($parent);
}

function fk_find_note_path(string $stem): ?string {
    $stem = trim($stem);
    if ($stem === '' || str_contains($stem, '/') || str_contains($stem, '\\')) {
        return null;
    }
    foreach (fk_scan_note_paths() as $p) {
        if (strcasecmp(fk_stem_from_path($p), $stem) === 0) {
            return $p;
        }
    }
    return null;
}

function fk_next_stem(string $title): string {
    $base = fk_title_slug($title);
    $taken = [];
    foreach (fk_scan_note_paths() as $p) {
        $taken[strtolower(fk_stem_from_path($p))] = true;
    }
    if (!isset($taken[$base])) {
        return $base;
    }
    for ($i = 2; $i < 200; $i++) {
        $cand = $base . $i;
        if (!isset($taken[$cand])) {
            return $cand;
        }
    }
    return $base . time();
}

/**
 * @return array{title:string,body:string,event:int,updated:int,tags:list<string>}|null
 */
function fk_read_note(string $path): ?array {
    if (!is_file($path)) {
        return null;
    }
    $raw = file_get_contents($path);
    if ($raw === false) {
        return null;
    }
    $raw = str_replace(["\r\n", "\r"], "\n", $raw);
    $title = fk_stem_from_path($path);
    $body = $raw;
    $event = 0;
    $updated = 0;
    $tags = [];
    if (str_starts_with($raw, "---\n")) {
        $end = strpos($raw, "\n---\n", 4);
        if ($end !== false) {
            $head = substr($raw, 4, $end - 4);
            $body = substr($raw, $end + 5);
            foreach (explode("\n", $head) as $line) {
                if ($line === '' || str_starts_with($line, ' ') || !str_contains($line, ':')) {
                    continue;
                }
                [$k, $v] = explode(':', $line, 2);
                $k = strtolower(trim($k));
                $v = trim($v);
                $v = trim($v, "\"'");
                if ($k === 'title' && $v !== '') {
                    $title = $v;
                } elseif ($k === 'event') {
                    $event = (int) $v;
                } elseif ($k === 'updated') {
                    $updated = (int) $v;
                } elseif ($k === 'tags' && $v !== '') {
                    foreach (preg_split('/[,;]+/', $v) ?: [] as $t) {
                        $t = trim($t);
                        if ($t !== '') {
                            $tags[] = $t;
                        }
                    }
                }
            }
        }
    }
    if (str_starts_with($body, "\n")) {
        $body = substr($body, 1);
    }
    $mtime = (int) (@filemtime($path) ?: time());
    if ($updated <= 0) {
        $updated = $mtime;
    }
    if ($event <= 0) {
        $event = $updated;
    }
    return [
        'title' => $title,
        'body' => $body,
        'event' => $event,
        'updated' => $updated,
        'tags' => $tags,
    ];
}

function fk_yaml_scalar($v): string {
    $s = (string) $v;
    if ($s === '' || preg_match('/[:#\n"\'\\\\]/', $s)) {
        return '"' . str_replace(['\\', '"'], ['\\\\', '\\"'], $s) . '"';
    }
    return $s;
}

/**
 * @param list<string> $tags
 */
function fk_yaml_quote(string $v): string {
    return '"' . str_replace(['\\', '"'], ['\\\\', '\\"'], $v) . '"';
}

function fk_crate_of(string $page): string {
    if (!fk_is_rosedoc_page($page)) {
        return 'crate.' . strtoupper(bin2hex(random_bytes(8)));
    }
    $yaml = dirname($page) . '/rosedoc.yaml';
    if (!is_file($yaml)) {
        return 'crate.' . strtoupper(bin2hex(random_bytes(8)));
    }
    $raw = file_get_contents($yaml);
    if (is_string($raw) && preg_match('/^crate:\s*(\S+)/m', $raw, $m)) {
        return $m[1];
    }
    return 'crate.' . strtoupper(bin2hex(random_bytes(8)));
}

function fk_created_of(string $page, int $fallback): int {
    if (!fk_is_rosedoc_page($page)) {
        return $fallback;
    }
    $yaml = dirname($page) . '/rosedoc.yaml';
    if (!is_file($yaml)) {
        return $fallback;
    }
    $raw = file_get_contents($yaml);
    if (is_string($raw) && preg_match('/^created:\s*(\d+)/m', $raw, $m)) {
        return (int) $m[1];
    }
    return $fallback;
}

function fk_remove_note_path(string $path): void {
    $norm = str_replace('\\', '/', $path);
    if (fk_is_rosedoc_page($norm)) {
        fk_rrmdir(dirname($norm));
        return;
    }
    if (is_file($norm)) {
        @unlink($norm);
    }
}

function fk_rrmdir(string $dir): void {
    if (!is_dir($dir)) {
        return;
    }
    foreach (scandir($dir) ?: [] as $name) {
        if ($name === '.' || $name === '..') {
            continue;
        }
        $child = $dir . '/' . $name;
        if (is_dir($child)) {
            fk_rrmdir($child);
        } else {
            @unlink($child);
        }
    }
    @rmdir($dir);
}

/**
 * @param list<string> $tags
 */
function fk_write_note(string $stem, string $title, string $body, string $folder, int $event, int $updated, array $tags): array {
    $stem = trim($stem);
    if ($stem === '' || !preg_match('/^[a-z0-9]+$/i', $stem)) {
        return ['ok' => false, 'error' => 'bad name'];
    }
    $folder = fk_folder_norm($folder);
    $dir = fk_dir_for_folder($folder);
    if (!is_dir($dir) && !@mkdir($dir, 0775, true)) {
        return ['ok' => false, 'error' => 'mkdir failed'];
    }
    $old = fk_find_note_path($stem);
    $pack = $dir . '/' . $stem . '.rosedoc';
    $path = $pack . '/file.md';
    if (!is_dir($pack) && !@mkdir($pack, 0775, true)) {
        return ['ok' => false, 'error' => 'mkdir failed'];
    }
    $crate = $old !== null ? fk_crate_of($old) : ('crate.' . strtoupper(bin2hex(random_bytes(8))));
    $created = $old !== null ? fk_created_of($old, $event) : $event;
    $tagLine = implode(', ', $tags);
    $page = implode("\n", [
        '---',
        'title: ' . fk_yaml_scalar($title),
        'event: ' . $event,
        'updated: ' . $updated,
        'tags: ' . fk_yaml_scalar($tagLine),
        '---',
        '',
    ]) . $body;
    if ($body !== '' && !str_ends_with($body, "\n")) {
        $page .= "\n";
    }
    $marker = implode("\n", [
        'rosedoc: 1',
        'crate: ' . $crate,
        'title: ' . fk_yaml_quote($title),
        'created: ' . $created,
        'updated: ' . $updated,
        'sku: mira.ttc',
        '',
    ]);
    if (file_put_contents($path, $page) === false || file_put_contents($pack . '/rosedoc.yaml', $marker) === false) {
        return ['ok' => false, 'error' => 'write failed'];
    }
    if (!is_file($pack . '/meta.yaml')) {
        file_put_contents($pack . '/meta.yaml', "io:\n  fields: []\nab:\n  fields: []\ndx:\n  fields: []\ntps:\n  stamps:\n    - { id: created-{$created}, title: created, at: {$created}, grain: day }\n");
    }
    if (!is_file($pack . '/cu-tags.yaml')) {
        file_put_contents($pack . '/cu-tags.yaml', "next: 1\nthoughts: []\n");
    }
    if (!is_file($pack . '/cabinet.notes')) {
        file_put_contents($pack . '/cabinet.notes', '');
    }
    if ($old !== null && str_replace('\\', '/', $old) !== str_replace('\\', '/', $path)) {
        fk_remove_note_path($old);
    }
    return ['ok' => true, 'path' => $path, 'stem' => $stem];
}

/**
 * @return array<string,mixed>|null
 */
function fk_note_to_head(string $path): ?array {
    $note = fk_read_note($path);
    if (!$note) {
        return null;
    }
    $stem = fk_stem_from_path($path);
    $folder = fk_folder_from_path($path);
    return [
        'c_uid' => $stem,
        'topic' => $note['title'],
        'body' => $note['body'],
        'tags_raw' => implode(', ', $note['tags']),
        'event_unix' => $note['event'],
        'ingest_unix' => $note['updated'],
        'meta_json' => json_encode([
            'stem_c_uid' => $stem,
            'rev' => 1,
            'folder' => $folder,
        ], JSON_UNESCAPED_UNICODE),
        '_path' => $path,
        '_stem' => $stem,
        '_folder' => $folder,
        '_auth' => fk_station_auth(),
    ];
}

/** @return list<string> */
function fk_list_folders(): array {
    $root = fk_paper_root();
    $out = [];
    foreach (scandir($root) ?: [] as $d) {
        if ($d === '.' || $d === '..' || $d === '_root') {
            continue;
        }
        if (str_starts_with($d, '_') || str_starts_with($d, '.')) {
            continue;
        }
        if (is_dir($root . '/' . $d) && !str_ends_with(strtolower($d), '.rosedoc')) {
            $out[] = $d;
        }
    }
    sort($out, SORT_NATURAL | SORT_FLAG_CASE);
    return $out;
}

/**
 * @return list<array<string,mixed>>
 */
function fk_list_heads(int $limit = 200): array {
    $heads = [];
    foreach (fk_scan_note_paths() as $path) {
        $h = fk_note_to_head($path);
        if ($h) {
            $heads[] = $h;
        }
    }
    usort($heads, static function ($a, $b) {
        $ea = (int) ($a['event_unix'] ?: $a['ingest_unix']);
        $eb = (int) ($b['event_unix'] ?: $b['ingest_unix']);
        return $eb <=> $ea;
    });
    if ($limit > 0 && count($heads) > $limit) {
        $heads = array_slice($heads, 0, $limit);
    }
    return $heads;
}

/** @return array<string,mixed>|null */
function fk_load_stem(string $stem): ?array {
    $path = fk_find_note_path($stem);
    if ($path === null) {
        return null;
    }
    $h = fk_note_to_head($path);
    if (!$h) {
        return null;
    }
    return [
        'stem' => (string) $h['_stem'],
        'folder' => (string) $h['_folder'],
        'station' => fk_station_id(),
        'head' => [
            'c_uid' => $h['c_uid'],
            'title' => $h['topic'],
            'body' => $h['body'],
            'tags_raw' => $h['tags_raw'],
            'event_unix' => $h['event_unix'],
            'saved_at' => $h['ingest_unix'],
            'rev' => 1,
        ],
        'revisions' => [],
        '_path' => $path,
    ];
}

/**
 * One living note. The desk still says r1.
 * @return list<array<string,mixed>>
 */
function fk_revisions(string $stem): array {
    $doc = fk_load_stem($stem);
    if (!$doc) {
        return [];
    }
    $head = $doc['head'] ?? [];
    $folder = fk_folder_norm((string) ($doc['folder'] ?? ''));
    $uid = (string) ($doc['stem'] ?? $stem);
    return [[
        'c_uid' => $uid,
        'topic' => (string) ($head['title'] ?? ''),
        'body' => (string) ($head['body'] ?? ''),
        'tags_raw' => (string) ($head['tags_raw'] ?? ''),
        'event_unix' => (int) ($head['event_unix'] ?? 0),
        'ingest_unix' => (int) ($head['saved_at'] ?? 0),
        'meta_json' => json_encode([
            'stem_c_uid' => $uid,
            'rev' => 1,
            'folder' => $folder,
        ], JSON_UNESCAPED_UNICODE),
    ]];
}

function fk_get_revision(string $cUid): ?array {
    $revs = fk_revisions(trim($cUid));
    return $revs[0] ?? null;
}

/**
 * @param array{title:string,body?:string,tags_raw?:string,stem?:string,folder?:string,event_unix?:int} $in
 * @return array{ok:bool,stem_c_uid?:string,rev?:int,error?:string}
 */
function fk_save(array $in): array {
    $title = trim((string) ($in['title'] ?? ''));
    if ($title === '') {
        return ['ok' => false, 'error' => 'title required'];
    }
    $body = (string) ($in['body'] ?? '');
    $tagsRaw = trim((string) ($in['tags_raw'] ?? ''));
    $tags = [];
    if ($tagsRaw !== '') {
        foreach (preg_split('/[,;]+/', $tagsRaw) ?: [] as $t) {
            $t = trim($t);
            if ($t !== '') {
                $tags[] = $t;
            }
        }
    }
    $folder = fk_folder_norm((string) ($in['folder'] ?? ''));
    $stem = trim((string) ($in['stem'] ?? ''));
    $eventUnix = (int) ($in['event_unix'] ?? 0);
    if ($eventUnix <= 0) {
        $eventUnix = time();
    }
    $now = time();
    $existing = $stem !== '' ? fk_load_stem($stem) : null;
    if ($existing) {
        $created = (int) ($existing['head']['event_unix'] ?? $eventUnix);
        if ($created <= 0) {
            $created = $eventUnix;
        }
    } else {
        $stem = fk_next_stem($title);
        $created = $eventUnix;
    }
    $w = fk_write_note($stem, $title, $body, $folder, $created, $now, $tags);
    if (empty($w['ok'])) {
        return ['ok' => false, 'error' => $w['error'] ?? 'write failed'];
    }
    return ['ok' => true, 'stem_c_uid' => $w['stem'] ?? $stem, 'rev' => 1];
}

/**
 * A copy of a cabinet page, landed in one station's library.
 * A rosedoc keeps its page and cabinet files. A plain page becomes a new note.
 *
 * @param array{title?:string,body?:string,tags?:string,rosedoc?:bool,page?:string,meta?:string,tags_yaml?:string,notes?:string} $in
 * @return array{ok:bool,stem?:string,station?:string,chip?:string,title?:string,error?:string}
 */
function fk_import_page(string $station, array $in): array {
    $station = strtolower(trim($station));
    if (!function_exists('sdk_station_valid') || !sdk_station_valid($station)) {
        return ['ok' => false, 'error' => 'no such terminal'];
    }
    $title = trim((string) ($in['title'] ?? ''));
    if ($title === '') {
        return ['ok' => false, 'error' => 'that page has no title'];
    }
    if (strlen($title) > 200) {
        $title = substr($title, 0, 200);
    }
    $body = (string) ($in['body'] ?? '');
    $page = (string) ($in['page'] ?? '');
    $meta = (string) ($in['meta'] ?? '');
    $tagsYaml = (string) ($in['tags_yaml'] ?? '');
    $notes = (string) ($in['notes'] ?? '');
    $max = 1_500_000;
    foreach ([$body, $page, $meta, $tagsYaml, $notes] as $chunk) {
        if (strlen($chunk) > $max || str_contains($chunk, "\0")) {
            return ['ok' => false, 'error' => 'that page is too large to copy'];
        }
    }
    $hadRoot = !empty($GLOBALS['FK_PAPER_ROOT_OVERRIDE']);
    $prevRoot = $GLOBALS['FK_PAPER_ROOT_OVERRIDE'] ?? null;
    $prevStation = $GLOBALS['FK_STATION_OVERRIDE'] ?? null;
    if (!$hadRoot) {
        $GLOBALS['FK_PAPER_ROOT_OVERRIDE'] = sdk_paper_root_path($station);
    }
    $GLOBALS['FK_STATION_OVERRIDE'] = $station;
    try {
        $saved = fk_save([
            'title' => $title,
            'body' => $body,
            'tags_raw' => (string) ($in['tags'] ?? ''),
            'stem' => '',
            'folder' => '',
            'event_unix' => time(),
        ]);
        if (empty($saved['ok'])) {
            return ['ok' => false, 'error' => $saved['error'] ?? 'write failed'];
        }
        $stem = (string) ($saved['stem_c_uid'] ?? '');
        $path = $stem !== '' ? fk_find_note_path($stem) : null;
        if ($path === null || !fk_is_rosedoc_page($path)) {
            return ['ok' => false, 'error' => 'the copy did not land'];
        }
        $pack = dirname(str_replace('\\', '/', $path));
        $sides = [
            'meta.yaml' => $meta,
            'cu-tags.yaml' => $tagsYaml,
            'cabinet.notes' => $notes,
        ];
        foreach ($sides as $file => $text) {
            if ($text === '') {
                continue;
            }
            if (file_put_contents($pack . '/' . $file, $text) === false) {
                return ['ok' => false, 'error' => 'write failed'];
            }
        }
        $chip = strtoupper($station);
        if (function_exists('sdk_station_meta')) {
            $metaRow = sdk_station_meta($station);
            $chip = (string) ($metaRow['chip'] ?? $chip);
        }
        return [
            'ok' => true,
            'stem' => $stem,
            'station' => $station,
            'chip' => $chip,
            'title' => $title,
        ];
    } finally {
        if ($hadRoot) {
            $GLOBALS['FK_PAPER_ROOT_OVERRIDE'] = $prevRoot;
        } else {
            unset($GLOBALS['FK_PAPER_ROOT_OVERRIDE']);
        }
        if ($prevStation !== null) {
            $GLOBALS['FK_STATION_OVERRIDE'] = $prevStation;
        } else {
            unset($GLOBALS['FK_STATION_OVERRIDE']);
        }
    }
}

function fk_delete_stem(string $stem): array {
    $path = fk_find_note_path($stem);
    if ($path === null || !is_file($path)) {
        return ['ok' => false, 'error' => 'file not found'];
    }
    fk_remove_note_path($path);
    if (fk_find_note_path($stem) !== null) {
        return ['ok' => false, 'error' => 'delete failed'];
    }
    return ['ok' => true];
}

function fk_move_stem(string $stem, string $newFolder): array {
    $doc = fk_load_stem($stem);
    if (!$doc) {
        return ['ok' => false, 'error' => 'file not found'];
    }
    $head = $doc['head'] ?? [];
    $tags = [];
    $tagsRaw = (string) ($head['tags_raw'] ?? '');
    if ($tagsRaw !== '') {
        foreach (preg_split('/[,;]+/', $tagsRaw) ?: [] as $t) {
            $t = trim($t);
            if ($t !== '') {
                $tags[] = $t;
            }
        }
    }
    $w = fk_write_note(
        (string) $doc['stem'],
        (string) ($head['title'] ?? 'untitled'),
        (string) ($head['body'] ?? ''),
        fk_folder_norm($newFolder),
        (int) ($head['event_unix'] ?? time()),
        time(),
        $tags
    );
    if (empty($w['ok'])) {
        return ['ok' => false, 'error' => $w['error'] ?? 'move failed'];
    }
    return ['ok' => true, 'folder' => fk_folder_norm($newFolder)];
}

function fk_rename_folder(string $from, string $to): array {
    $from = fk_folder_norm($from);
    $to = fk_folder_norm($to);
    if ($from === '' || $to === '') {
        return ['ok' => false, 'error' => 'folder names required'];
    }
    if ($from === $to) {
        return ['ok' => true, 'folder' => $to];
    }
    $root = fk_paper_root();
    $fromDir = $root . '/' . $from;
    $toDir = $root . '/' . $to;
    if (!is_dir($fromDir)) {
        return ['ok' => false, 'error' => 'folder not found'];
    }
    if (is_dir($toDir)) {
        return ['ok' => false, 'error' => 'target folder already exists'];
    }
    if (!@rename($fromDir, $toDir)) {
        return ['ok' => false, 'error' => 'rename failed'];
    }
    return ['ok' => true, 'folder' => $to];
}

/** @return array{ok:bool,folder?:string,error?:string} */
function fk_mkdir(string $folder): array {
    $folder = fk_folder_norm($folder);
    if ($folder === '') {
        return ['ok' => false, 'error' => 'folder name required'];
    }
    $dir = fk_paper_root() . '/' . $folder;
    if (is_dir($dir)) {
        return ['ok' => true, 'folder' => $folder];
    }
    if (!@mkdir($dir, 0775, true)) {
        return ['ok' => false, 'error' => 'mkdir failed'];
    }
    return ['ok' => true, 'folder' => $folder];
}

/* ─── legacy JSON helpers (migration / archive only) ─── */

/** @return array<string,mixed>|null */
function fk_read_file(string $path): ?array {
    if (!is_file($path)) {
        return null;
    }
    $raw = file_get_contents($path);
    if ($raw === false || $raw === '') {
        return null;
    }
    $data = json_decode($raw, true);
    return is_array($data) ? $data : null;
}

/**
 * Server-side loose datetime (fallback when JS unix empty).
 */
function fk_parse_event_time(string $raw, string $tz = ''): ?int {
    $raw = trim($raw);
    if ($raw === '' || preg_match('/^(now|today|n)$/i', $raw)) {
        return time();
    }
    $s = preg_replace('/[\x{200B}-\x{200F}\x{FEFF}]/u', '', $raw) ?? $raw;
    $s = preg_replace('/\b(monday|tuesday|wednesday|thursday|friday|saturday|sunday|mon|tue|wed|thu|fri|sat|sun)\b[, ]*/i', '', $s) ?? $s;
    $s = preg_replace('/\s+/', ' ', trim($s)) ?? $s;
    if (preg_match('/^\d{9,13}$/', $s)) {
        $n = (int) $s;
        if ($n > 9999999999) {
            $n = (int) floor($n / 1000);
        }
        return $n;
    }
    if (preg_match('/^(\d{1,2})\/(\d{1,2})\/(\d{2,4})\s+(\d{1,2}):(\d{2})(?::(\d{2}))?\s*(am|pm)?$/i', $s, $m)) {
        $y = (int) $m[3];
        if ($y < 100) {
            $y += 2000;
        }
        $hh = (int) $m[4];
        $ap = strtolower($m[7] ?? '');
        if ($ap === 'pm' && $hh < 12) {
            $hh += 12;
        }
        if ($ap === 'am' && $hh === 12) {
            $hh = 0;
        }
        $ts = mktime($hh, (int) $m[5], isset($m[6]) && $m[6] !== '' ? (int) $m[6] : 0, (int) $m[1], (int) $m[2], $y);
        return $ts !== false ? $ts : null;
    }
    $ts = strtotime($s);
    return $ts !== false ? $ts : null;
}

/** Lightweight markdown for view (no Parsedown dependency). Passes through HTML figure/img from media rewrite. */
function fk_render_md(string $body): string {
    if ($body === '') {
        return '';
    }
    $slots = [];
    $body = preg_replace_callback(
        '/<figure\b[^>]*>.*?<\/figure>/is',
        static function ($m) use (&$slots) {
            $key = '@@FKHTML' . count($slots) . '@@';
            $slots[$key] = $m[0];
            return "\n\n" . $key . "\n\n";
        },
        $body
    ) ?? $body;

    $parts = preg_split('/^```[a-zA-Z0-9]*\s*$/m', $body) ?: [$body];
    if (count($parts) > 1) {
        $html = '';
        $code = false;
        foreach ($parts as $i => $chunk) {
            if ($i === 0 && $chunk === '') {
                $code = true;
                continue;
            }
            if ($code) {
                $html .= '<pre class="fk-pre">' . htmlspecialchars($chunk, ENT_QUOTES, 'UTF-8') . '</pre>';
                $code = false;
            } else {
                $html .= fk_render_md_inline_block($chunk);
                $code = true;
            }
        }
    } else {
        $html = fk_render_md_inline_block($body);
    }
    foreach ($slots as $key => $frag) {
        $html = str_replace(htmlspecialchars($key, ENT_QUOTES, 'UTF-8'), $frag, $html);
        $html = str_replace($key, $frag, $html);
    }
    return $html;
}

function fk_render_md_inline_block(string $body): string {
    $lines = preg_split('/\r\n|\r|\n/', $body) ?: [];
    $out = [];
    $para = [];
    $flush = static function () use (&$para, &$out): void {
        if ($para) {
            $bits = [];
            foreach ($para as $pl) {
                $t = htmlspecialchars($pl, ENT_QUOTES, 'UTF-8');
                $t = preg_replace('/\*\*(.+?)\*\*/s', '<strong>$1</strong>', $t) ?? $t;
                $t = preg_replace('/`([^`]+)`/', '<code>$1</code>', $t) ?? $t;
                $t = preg_replace('/@@FKHTML(\d+)@@/', '@@FKHTML$1@@', $t) ?? $t;
                $bits[] = $t;
            }
            $out[] = '<p class="fk-p">' . implode("<br>\n", $bits) . '</p>';
            $para = [];
        }
    };
    foreach ($lines as $line) {
        if (preg_match('/^@@FKHTML\d+@@$/', trim($line))) {
            $flush();
            $out[] = trim($line);
            continue;
        }
        if (preg_match('/^(#{1,4})\s+(.+)$/', $line, $m)) {
            $flush();
            $n = strlen($m[1]);
            $out[] = '<h' . $n . '>' . htmlspecialchars($m[2], ENT_QUOTES, 'UTF-8') . '</h' . $n . '>';
            continue;
        }
        if (preg_match('/^[-*]\s+(.+)$/', $line, $m)) {
            $flush();
            $out[] = '<li>' . htmlspecialchars($m[1], ENT_QUOTES, 'UTF-8') . '</li>';
            continue;
        }
        if (preg_match('/^<!--\s*IMG SUPPORT/i', $line)) {
            $flush();
            $out[] = '<p class="fk-img-support-ok">' . htmlspecialchars($line, ENT_QUOTES, 'UTF-8') . '</p>';
            continue;
        }
        if (trim($line) === '') {
            $flush();
            $out[] = '<div class="fk-gap" aria-hidden="true"></div>';
            continue;
        }
        $para[] = $line;
    }
    $flush();
    $html = implode("\n", $out);
    $html = preg_replace('/(?:<li>.*?<\/li>\n?)+/s', '<ul class="fk-ul">$0</ul>', $html) ?? $html;
    return $html;
}
