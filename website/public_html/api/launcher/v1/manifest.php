<?php
declare(strict_types=1);
require_once dirname(__DIR__, 3) . '/config/bootstrap.php';
require_method('GET');
launcher_require_access_user();
$slug = strtolower(trim((string) ($_GET['slug'] ?? '')));
$channel = strtolower(trim((string) ($_GET['channel'] ?? 'stable')));
$version = trim((string) ($_GET['version'] ?? ''));
if (!preg_match('/^[a-z0-9-]{2,100}$/', $slug) || !launcher_channel_is_valid($channel)) {
    json_error('Некорректный модпак.', 422);
}
try {
    $sql = 'SELECT mr.*,s.slug,s.name FROM modpack_releases mr INNER JOIN servers s ON s.id=mr.server_id
            WHERE s.slug=? AND mr.channel=? AND mr.status=\'published\'';
    $params = [$slug, $channel];
    if ($version !== '') {
        $sql .= ' AND mr.release_version=?';
        $params[] = $version;
    }
    $sql .= ' ORDER BY mr.published_at DESC,mr.id DESC LIMIT 1';
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $release = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$release) json_error('Опубликованный релиз модпака не найден.', 404, ['code' => 'modpack_release_missing']);
    $manifest = launcher_load_release_manifest($release);
    json_success([
        'release' => [
            'id' => (int) $release['id'],
            'slug' => (string) $release['slug'],
            'name' => (string) $release['name'],
            'version' => (string) $release['release_version'],
            'channel' => (string) $release['channel'],
            'manifest_sha256' => (string) $release['manifest_sha256'],
            'mandatory' => !empty($release['is_mandatory']),
            'published_at' => (string) $release['published_at'],
        ],
        'manifest' => $manifest,
    ]);
} catch (Throwable $exception) {
    error_log('Launcher manifest [' . request_id() . ']: ' . $exception->getMessage());
    json_error('Не удалось загрузить манифест.', 500, ['request_id' => request_id()]);
}
