<?php
declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/config/bootstrap.php';
require_method('POST');

if (APP_ENV === 'production' && !app_request_is_https()) {
    json_error('Публикация разрешена только через HTTPS.', 400, ['code' => 'https_required']);
}
if (!launcher_publish_token_configured()) {
    json_error('Автоматическая публикация не настроена.', 503, ['code' => 'publisher_not_configured']);
}
$authorization = request_header('Authorization') ?? '';
$providedToken = preg_match('/^Bearer\s+([^\s]{32,200})$/i', $authorization, $matches) ? (string) $matches[1] : '';
if ($providedToken === '' || !hash_equals(LAUNCHER_PUBLISH_TOKEN, $providedToken)) {
    json_error('Неверный токен публикации.', 401, ['code' => 'publisher_unauthorized']);
}

$limit = rate_limit_consume('launcher_publish', client_ip(), 20, 600, 900);
if (!$limit['allowed']) {
    header('Retry-After: ' . $limit['retry_after']);
    json_error(rate_limit_message($limit['retry_after']), 429, ['retry_after' => $limit['retry_after']]);
}

$raw = file_get_contents('php://input');
if (!is_string($raw) || trim($raw) === '') json_error('Пустой запрос.', 400);
if (strlen($raw) > 25 * 1024 * 1024) json_error('Манифест превышает 25 МБ.', 413);
try {
    $payload = json_decode($raw, true, 96, JSON_THROW_ON_ERROR);
} catch (JsonException) {
    json_error('Некорректный JSON-запрос.', 400);
}
if (!is_array($payload) || !is_array($payload['manifest'] ?? null)) {
    json_error('Запрос должен содержать объект manifest.', 422);
}
if (!db_table_exists('servers') || !db_table_exists('modpack_releases')) {
    json_error('Сначала обновите базу данных DeepWorld.', 503, ['code' => 'database_not_ready']);
}

$status = strtolower(trim((string) ($payload['status'] ?? 'draft')));
if (!in_array($status, ['draft', 'published'], true)) json_error('Некорректный статус релиза.', 422);
$changelog = mb_substr(trim((string) ($payload['changelog'] ?? '')), 0, 20000);
$mandatory = !empty($payload['mandatory']) ? 1 : 0;
$source = mb_substr(trim((string) ($payload['source'] ?? 'automation')), 0, 100);
$rawManifest = $payload['manifest'];

try {
    $slug = strtolower(trim((string) ($rawManifest['slug'] ?? '')));
    $serverStmt = db()->prepare('SELECT id,slug,name FROM servers WHERE slug=? LIMIT 1');
    $serverStmt->execute([$slug]);
    $server = $serverStmt->fetch(PDO::FETCH_ASSOC);
    if (!$server) throw new RuntimeException('Сервер с указанным slug не найден.');

    $stored = launcher_store_manifest($rawManifest);
    $manifest = $stored['manifest'];
    $minecraft = is_array($rawManifest['minecraft'] ?? null) ? $rawManifest['minecraft'] : [];
    $memory = is_array($rawManifest['memory'] ?? null) ? $rawManifest['memory'] : [];
    $minecraftVersion = mb_substr(trim((string) ($minecraft['version'] ?? '')), 0, 50);
    $loader = mb_substr(trim((string) ($minecraft['loader'] ?? '')), 0, 50);
    $loaderVersion = mb_substr(trim((string) ($minecraft['loader_version'] ?? '')), 0, 50);
    $javaMajor = max(8, min(30, (int) ($manifest['java']['major'] ?? 17)));
    $ramMin = max(2, min(64, (int) ceil(max(2048, (int) ($memory['minimum_mb'] ?? 4096)) / 1024)));
    $ramRecommended = max($ramMin, min(64, (int) ceil(max(2048, (int) ($memory['recommended_mb'] ?? 6144)) / 1024)));
    $serverId = (int) $server['id'];
    $version = (string) $manifest['version'];
    $channel = (string) $manifest['channel'];

    $pdo = db();
    $pdo->beginTransaction();
    try {
        $sql = 'INSERT INTO modpack_releases(
                    server_id,release_version,channel,status,minecraft_version,loader,loader_version,java_major,
                    ram_min,ram_recommended,manifest_path,manifest_sha256,total_files,total_size,changelog,is_mandatory,published_at
                ) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,IF(?=\'published\',NOW(),NULL))
                ON DUPLICATE KEY UPDATE
                    status=VALUES(status),minecraft_version=VALUES(minecraft_version),loader=VALUES(loader),loader_version=VALUES(loader_version),
                    java_major=VALUES(java_major),ram_min=VALUES(ram_min),ram_recommended=VALUES(ram_recommended),
                    manifest_path=VALUES(manifest_path),manifest_sha256=VALUES(manifest_sha256),total_files=VALUES(total_files),
                    total_size=VALUES(total_size),changelog=VALUES(changelog),is_mandatory=VALUES(is_mandatory),
                    published_at=IF(VALUES(status)=\'published\',COALESCE(published_at,NOW()),NULL)';
        $pdo->prepare($sql)->execute([
            $serverId, $version, $channel, $status, $minecraftVersion, $loader, $loaderVersion, $javaMajor,
            $ramMin, $ramRecommended, $stored['path'], $stored['sha256'], $stored['total_files'], $stored['total_size'],
            $changelog, $mandatory, $status,
        ]);
        if ($status === 'published') {
            $pdo->prepare('UPDATE servers SET modpack_version=?,version=COALESCE(NULLIF(?,\'\'),version),loader=COALESCE(NULLIF(?,\'\'),loader),loader_version=COALESCE(NULLIF(?,\'\'),loader_version) WHERE id=?')
                ->execute([$version, $minecraftVersion, $loader, $loaderVersion, $serverId]);
        }
        if (db_table_exists('launcher_events')) {
            $pdo->prepare('INSERT INTO launcher_events(event_type,server_slug,release_version,message,metadata,ip_address,created_at) VALUES(?,?,?,?,?,?,NOW())')
                ->execute([
                    'modpack_published', $slug, $version,
                    'Manifest schema ' . (int) $manifest['schema'] . ' published via ' . ($source !== '' ? $source : 'automation'),
                    json_encode(['channel' => $channel, 'status' => $status, 'sha256' => $stored['sha256']], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    client_ip(),
                ]);
        }
        $pdo->commit();
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $exception;
    }

    $releaseStmt = db()->prepare('SELECT id,published_at,created_at FROM modpack_releases WHERE server_id=? AND release_version=? AND channel=? LIMIT 1');
    $releaseStmt->execute([$serverId, $version, $channel]);
    $release = $releaseStmt->fetch(PDO::FETCH_ASSOC) ?: [];
    json_success([
        'release' => [
            'id' => (int) ($release['id'] ?? 0),
            'slug' => $slug,
            'version' => $version,
            'channel' => $channel,
            'status' => $status,
            'manifest_schema' => (int) $manifest['schema'],
            'manifest_sha256' => (string) $stored['sha256'],
            'total_files' => (int) $stored['total_files'],
            'total_size' => (int) $stored['total_size'],
            'published_at' => (string) ($release['published_at'] ?? ''),
        ],
    ], 'Релиз модпака сохранён.');
} catch (InvalidArgumentException|RuntimeException $exception) {
    json_error($exception->getMessage(), 422, ['request_id' => request_id()]);
} catch (Throwable $exception) {
    error_log('Launcher publisher [' . request_id() . ']: ' . $exception->getMessage());
    json_error('Не удалось опубликовать релиз.', 500, ['request_id' => request_id()]);
}
