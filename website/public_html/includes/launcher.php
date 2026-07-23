<?php
declare(strict_types=1);

const LAUNCHER_ACCESS_TTL = 3600;
const LAUNCHER_REFRESH_TTL = 2592000;
const LAUNCHER_MAX_DEVICES = 5;

/** @return array<string,string> */
function launcher_channel_labels(): array
{
    return [
        'stable' => 'Стабильный',
        'beta' => 'Бета',
        'alpha' => 'Альфа',
    ];
}

function launcher_channel_is_valid(string $channel): bool
{
    return array_key_exists($channel, launcher_channel_labels());
}

/** @return array<string,string> */
function launcher_platform_labels(): array
{
    return [
        'windows-x64' => 'Windows x64',
        'windows-arm64' => 'Windows ARM64',
        'linux-x64' => 'Linux x64',
        'linux-arm64' => 'Linux ARM64',
        'macos-x64' => 'macOS Intel',
        'macos-arm64' => 'macOS Apple Silicon',
    ];
}

function launcher_platform_is_valid(string $platform): bool
{
    return array_key_exists($platform, launcher_platform_labels());
}

function launcher_device_id(mixed $value): string
{
    $deviceId = trim((string) $value);
    if (!preg_match('/^[A-Za-z0-9._:-]{8,100}$/', $deviceId)) {
        throw new InvalidArgumentException('Некорректный идентификатор устройства.');
    }
    return $deviceId;
}

function launcher_bearer_token(): string
{
    $header = request_header('Authorization') ?? '';
    if (!preg_match('/^Bearer\s+([A-Za-z0-9_-]{40,200})$/i', $header, $matches)) {
        return '';
    }
    return $matches[1];
}

/** @param array<string,mixed> $user @return array<string,mixed> */
function launcher_user_payload(array $user): array
{
    return [
        'id' => (int) ($user['id'] ?? 0),
        'username' => (string) ($user['username'] ?? ''),
        'email' => (string) ($user['email'] ?? ''),
        'role' => (string) ($user['role'] ?? 'user'),
        'avatar_url' => user_avatar_url((string) ($user['avatar'] ?? '')),
        'balance' => (int) ($user['balance'] ?? 0),
    ];
}

/** @param array<string,mixed> $device @return array<string,mixed> */
function launcher_issue_token_pair(array $user, array $device): array
{
    if (!db_table_exists('launcher_auth_tokens')) {
        throw new RuntimeException('База данных лаунчера не обновлена.');
    }

    $userId = (int) ($user['id'] ?? 0);
    if ($userId < 1) {
        throw new InvalidArgumentException('Некорректный пользователь.');
    }

    $deviceId = launcher_device_id($device['device_id'] ?? '');
    $deviceName = mb_substr(trim((string) ($device['device_name'] ?? 'Устройство')), 0, 100);
    $platform = mb_substr(trim((string) ($device['platform'] ?? 'unknown')), 0, 30);
    $appVersion = mb_substr(trim((string) ($device['app_version'] ?? 'development')), 0, 50);
    $accessToken = random_token(48);
    $refreshToken = random_token(64);
    $accessExpiresAt = time() + LAUNCHER_ACCESS_TTL;
    $refreshExpiresAt = time() + LAUNCHER_REFRESH_TTL;

    $pdo = db();
    $pdo->beginTransaction();
    try {
        $pdo->prepare('UPDATE launcher_auth_tokens SET revoked_at=NOW() WHERE user_id=? AND device_id=? AND revoked_at IS NULL')
            ->execute([$userId, $deviceId]);
        $pdo->prepare(
            'INSERT INTO launcher_auth_tokens(
                user_id,access_token_hash,refresh_token_hash,device_id,device_name,platform,app_version,
                ip_address,user_agent,access_expires_at,refresh_expires_at,last_used_at,created_at
             ) VALUES(?,?,?,?,?,?,?,?,?,?,?,NOW(),NOW())'
        )->execute([
            $userId,
            hash_token($accessToken),
            hash_token($refreshToken),
            $deviceId,
            $deviceName !== '' ? $deviceName : 'Устройство',
            $platform !== '' ? $platform : 'unknown',
            $appVersion !== '' ? $appVersion : 'development',
            client_ip(),
            mb_substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? 'DeepWorld Launcher'), 0, 500),
            date('Y-m-d H:i:s', $accessExpiresAt),
            date('Y-m-d H:i:s', $refreshExpiresAt),
        ]);

        // Не больше пяти активных устройств на аккаунт.
        $pdo->prepare(
            'UPDATE launcher_auth_tokens SET revoked_at=NOW()
             WHERE user_id=? AND revoked_at IS NULL AND id NOT IN (
                 SELECT id FROM (
                     SELECT id FROM launcher_auth_tokens
                     WHERE user_id=? AND revoked_at IS NULL
                     ORDER BY last_used_at DESC,id DESC LIMIT ' . LAUNCHER_MAX_DEVICES . '
                 ) recent_tokens
             )'
        )->execute([$userId, $userId]);
        $pdo->commit();
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $exception;
    }

    user_log_activity($userId, 'launcher_login', 'Вход через DeepWorld Launcher: ' . ($deviceName ?: $deviceId));

    return [
        'access_token' => $accessToken,
        'refresh_token' => $refreshToken,
        'token_type' => 'Bearer',
        'expires_in' => LAUNCHER_ACCESS_TTL,
        'access_expires_at' => gmdate(DATE_ATOM, $accessExpiresAt),
        'refresh_expires_at' => gmdate(DATE_ATOM, $refreshExpiresAt),
        'device_id' => $deviceId,
    ];
}

/** @return array<string,mixed> */
function launcher_require_access_user(): array
{
    $token = launcher_bearer_token();
    if ($token === '' || !db_table_exists('launcher_auth_tokens')) {
        json_error('Требуется авторизация лаунчера.', 401, ['code' => 'launcher_auth_required']);
    }

    $stmt = db()->prepare(
        'SELECT t.id AS token_id,t.device_id,t.access_expires_at,t.refresh_expires_at,
                u.id,u.username,u.email,u.role,u.avatar,u.balance,u.is_active,u.status
         FROM launcher_auth_tokens t
         INNER JOIN users u ON u.id=t.user_id
         WHERE t.access_token_hash=? AND t.revoked_at IS NULL AND t.access_expires_at>NOW()
         LIMIT 1'
    );
    $stmt->execute([hash_token($token)]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$user || !(int) ($user['is_active'] ?? 0) || (string) ($user['status'] ?? 'active') === 'blocked') {
        json_error('Сессия лаунчера истекла.', 401, ['code' => 'launcher_token_expired']);
    }

    try {
        db()->prepare('UPDATE launcher_auth_tokens SET last_used_at=NOW(),ip_address=? WHERE id=?')
            ->execute([client_ip(), (int) $user['token_id']]);
    } catch (Throwable $exception) {
        error_log('Launcher token touch [' . request_id() . ']: ' . $exception->getMessage());
    }

    return $user;
}

/** @return array{user:array<string,mixed>,tokens:array<string,mixed>} */
function launcher_refresh_token_pair(string $refreshToken, array $device): array
{
    $refreshToken = trim($refreshToken);
    if (!preg_match('/^[A-Za-z0-9_-]{40,200}$/', $refreshToken) || !db_table_exists('launcher_auth_tokens')) {
        throw new RuntimeException('Сессия лаунчера недействительна.');
    }

    $stmt = db()->prepare(
        'SELECT t.id AS token_id,t.user_id,t.device_id,u.id,u.username,u.email,u.role,u.avatar,u.balance,u.is_active,u.status
         FROM launcher_auth_tokens t INNER JOIN users u ON u.id=t.user_id
         WHERE t.refresh_token_hash=? AND t.revoked_at IS NULL AND t.refresh_expires_at>NOW() LIMIT 1'
    );
    $stmt->execute([hash_token($refreshToken)]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$user || !(int) ($user['is_active'] ?? 0) || (string) ($user['status'] ?? 'active') === 'blocked') {
        throw new RuntimeException('Сессия лаунчера истекла. Выполните вход заново.');
    }

    $expectedDeviceId = (string) $user['device_id'];
    $providedDeviceId = launcher_device_id($device['device_id'] ?? '');
    if (!hash_equals($expectedDeviceId, $providedDeviceId)) {
        throw new RuntimeException('Сессия принадлежит другому устройству.');
    }

    db()->prepare('UPDATE launcher_auth_tokens SET revoked_at=NOW() WHERE id=?')->execute([(int) $user['token_id']]);
    $tokens = launcher_issue_token_pair($user, $device);
    return ['user' => launcher_user_payload($user), 'tokens' => $tokens];
}

function launcher_revoke_access_token(string $accessToken): void
{
    if ($accessToken === '' || !db_table_exists('launcher_auth_tokens')) {
        return;
    }

    $tokenHash = hash_token($accessToken);
    $stmt = db()->prepare(
        'SELECT user_id,device_id FROM launcher_auth_tokens
         WHERE access_token_hash=? AND revoked_at IS NULL LIMIT 1'
    );
    $stmt->execute([$tokenHash]);
    $session = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;

    $pdo = db();
    $pdo->beginTransaction();
    try {
        $pdo->prepare('UPDATE launcher_auth_tokens SET revoked_at=NOW() WHERE access_token_hash=?')
            ->execute([$tokenHash]);
        if ($session && db_table_exists('launcher_game_sessions') && db_column_exists('launcher_game_sessions', 'revoked_at')) {
            $pdo->prepare(
                'UPDATE launcher_game_sessions SET revoked_at=NOW()
                 WHERE user_id=? AND device_id=? AND revoked_at IS NULL'
            )->execute([(int) $session['user_id'], (string) $session['device_id']]);
        }
        $pdo->commit();
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }
}

function launcher_manifest_storage_root(): string
{
    $path = app_path('private/launcher_manifests');
    if (!is_dir($path) && !mkdir($path, 0750, true) && !is_dir($path)) {
        throw new RuntimeException('Не удалось создать каталог манифестов.');
    }
    return $path;
}

function launcher_safe_manifest_filename(string $slug, string $version, string $channel): string
{
    $slug = preg_replace('/[^a-z0-9-]/', '', strtolower($slug)) ?? '';
    $version = preg_replace('/[^A-Za-z0-9._-]/', '', $version) ?? '';
    $channel = preg_replace('/[^a-z]/', '', strtolower($channel)) ?? '';
    if ($slug === '' || $version === '' || !launcher_channel_is_valid($channel)) {
        throw new InvalidArgumentException('Некорректные параметры манифеста.');
    }
    return $slug . '/' . $version . '-' . $channel . '.json';
}

function launcher_manifest_file_path(string $relativePath): string
{
    $relativePath = str_replace('\\', '/', trim($relativePath));
    if ($relativePath === '' || str_contains($relativePath, '..') || str_starts_with($relativePath, '/')) {
        throw new InvalidArgumentException('Некорректный путь манифеста.');
    }
    return launcher_manifest_storage_root() . '/' . $relativePath;
}

/** @return array<string,mixed> */
function launcher_validate_manifest(array $manifest, string $expectedSlug = '', string $expectedVersion = '', string $expectedChannel = ''): array
{
    $schema = (int) ($manifest['schema'] ?? 0);
    $slug = trim((string) ($manifest['slug'] ?? ''));
    $version = trim((string) ($manifest['version'] ?? ''));
    $channel = trim((string) ($manifest['channel'] ?? 'stable'));

    if ($schema !== 2) throw new InvalidArgumentException('Поддерживается только manifest schema=2.');
    if (!preg_match('/^[a-z0-9-]{2,100}$/', $slug)) throw new InvalidArgumentException('Некорректный slug модпака.');
    if (!preg_match('/^[A-Za-z0-9._-]{1,50}$/', $version)) throw new InvalidArgumentException('Некорректная версия модпака.');
    if (!launcher_channel_is_valid($channel)) throw new InvalidArgumentException('Некорректный канал модпака.');
    if ($expectedSlug !== '' && $slug !== $expectedSlug) throw new InvalidArgumentException('Slug манифеста не совпадает с сервером.');
    if ($expectedVersion !== '' && $version !== $expectedVersion) throw new InvalidArgumentException('Версия манифеста не совпадает с релизом.');
    if ($expectedChannel !== '' && $channel !== $expectedChannel) throw new InvalidArgumentException('Канал манифеста не совпадает с релизом.');

    $validateRelativePath = static function (mixed $value, string $label, int $max = 500): string {
        $path = str_replace('\\', '/', trim((string) $value));
        if ($path === '' || strlen($path) > $max || str_starts_with($path, '/') || str_contains($path, '..') || str_contains($path, "\0")) {
            throw new InvalidArgumentException('Некорректный путь ' . $label . ': ' . $path);
        }
        if (!preg_match('~^[A-Za-z0-9._/ +@()\[\]-]+$~u', $path)) {
            throw new InvalidArgumentException('Недопустимые символы в пути ' . $label . ': ' . $path);
        }
        return $path;
    };
    $validateUrl = static function (mixed $value, string $label): string {
        $url = trim((string) $value);
        if ($url === '' || strlen($url) > 1500 || (!preg_match('~^https://~i', $url) && !str_starts_with($url, '/'))) {
            throw new InvalidArgumentException($label . ' должен использовать HTTPS или путь от корня сайта.');
        }
        return $url;
    };
    $normalizeUrls = static function (mixed $items, string $label) use ($validateUrl): array {
        if ($items === null || $items === '') return [];
        if (!is_array($items) || count($items) > 8) throw new InvalidArgumentException('Некорректный список зеркал ' . $label . '.');
        $result = [];
        foreach ($items as $item) $result[] = $validateUrl($item, $label);
        return array_values(array_unique($result));
    };
    $normalizeArgs = static function (mixed $items, string $label): array {
        if (!is_array($items)) return [];
        if (count($items) > 500) throw new InvalidArgumentException('Слишком много аргументов ' . $label . '.');
        $result = [];
        foreach ($items as $item) {
            $item = trim((string) $item);
            if ($item === '' || strlen($item) > 2000 || str_contains($item, "\0")) {
                throw new InvalidArgumentException('Некорректный аргумент ' . $label . '.');
            }
            $result[] = $item;
        }
        return $result;
    };

    $files = $manifest['files'] ?? null;
    if (!is_array($files) || count($files) > 150000) throw new InvalidArgumentException('Манифест должен содержать массив files (не более 150000 записей).');
    $normalizedFiles = [];
    $seen = [];
    $totalSize = 0;
    foreach ($files as $index => $file) {
        if (!is_array($file)) throw new InvalidArgumentException('Некорректная запись файла #' . ($index + 1));
        $path = $validateRelativePath($file['path'] ?? '', 'файла');
        if (isset($seen[mb_strtolower($path)])) throw new InvalidArgumentException('Повторяющийся путь: ' . $path);
        $sha256 = strtolower(trim((string) ($file['sha256'] ?? '')));
        $size = filter_var($file['size'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
        if (!preg_match('/^[a-f0-9]{64}$/', $sha256)) throw new InvalidArgumentException('Некорректный SHA-256: ' . $path);
        if ($size === false) throw new InvalidArgumentException('Некорректный размер файла: ' . $path);
        $seen[mb_strtolower($path)] = true;
        $totalSize += (int) $size;
        if ($totalSize < 0 || $totalSize > PHP_INT_MAX) throw new InvalidArgumentException('Суммарный размер модпака слишком велик.');
        $normalizedFiles[] = [
            'path' => $path,
            'url' => $validateUrl($file['url'] ?? '', 'URL файла ' . $path),
            'mirrors' => $normalizeUrls($file['mirrors'] ?? [], 'файла ' . $path),
            'sha256' => $sha256,
            'size' => (int) $size,
            'executable' => !empty($file['executable']),
        ];
    }

    $delete = [];
    foreach ((array) ($manifest['delete'] ?? []) as $item) {
        $delete[] = $validateRelativePath($item, 'удаляемого файла');
    }

    $java = is_array($manifest['java'] ?? null) ? $manifest['java'] : [];
    $javaMajor = (int) ($java['major'] ?? 21);
    if ($javaMajor < 8 || $javaMajor > 30) throw new InvalidArgumentException('Некорректная версия Java.');
    $javaVendor = mb_substr(trim((string) ($java['vendor'] ?? '')), 0, 100);
    $javaPackages = [];
    foreach ((array) ($java['packages'] ?? []) as $platform => $package) {
        if (!launcher_platform_is_valid((string) $platform) && !in_array((string) $platform, ['windows-arm64','linux-arm64'], true)) {
            throw new InvalidArgumentException('Некорректная платформа Java: ' . $platform);
        }
        if (!is_array($package)) throw new InvalidArgumentException('Некорректный пакет Java: ' . $platform);
        $sha256 = strtolower(trim((string) ($package['sha256'] ?? '')));
        $size = filter_var($package['size'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $archive = strtolower(trim((string) ($package['archive'] ?? '')));
        if (!preg_match('/^[a-f0-9]{64}$/', $sha256)) throw new InvalidArgumentException('Некорректный SHA-256 Java: ' . $platform);
        if ($size === false) throw new InvalidArgumentException('Некорректный размер Java: ' . $platform);
        if (!in_array($archive, ['zip','tar.gz'], true)) throw new InvalidArgumentException('Поддерживаются Java-архивы zip и tar.gz.');
        $javaPackages[(string) $platform] = [
            'url' => $validateUrl($package['url'] ?? '', 'URL Java ' . $platform),
            'mirrors' => $normalizeUrls($package['mirrors'] ?? [], 'Java ' . $platform),
            'sha256' => $sha256,
            'size' => (int) $size,
            'archive' => $archive,
            'executable' => $validateRelativePath($package['executable'] ?? '', 'исполняемого файла Java'),
        ];
    }

    $launch = is_array($manifest['launch'] ?? null) ? $manifest['launch'] : [];
    $mainClass = mb_substr(trim((string) ($launch['main_class'] ?? '')), 0, 250);
    if ($mainClass === '' || !preg_match('/^[A-Za-z0-9_.$]+$/', $mainClass)) throw new InvalidArgumentException('Некорректный launch.main_class.');
    $classpath = [];
    foreach ((array) ($launch['classpath'] ?? []) as $item) $classpath[] = $validateRelativePath($item, 'classpath');
    if (!$classpath) throw new InvalidArgumentException('launch.classpath не должен быть пустым.');
    $workingDirectory = $validateRelativePath($launch['working_directory'] ?? '.', 'launch.working_directory', 200);
    $nativesDirectory = '';
    if (trim((string) ($launch['natives_directory'] ?? '')) !== '') {
        $nativesDirectory = $validateRelativePath($launch['natives_directory'], 'launch.natives_directory', 200);
    }
    $environment = [];
    foreach ((array) ($launch['environment'] ?? []) as $key => $value) {
        $key = trim((string) $key);
        $value = (string) $value;
        if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]{0,99}$/', $key) || strlen($value) > 2000 || str_contains($value, "\0")) {
            throw new InvalidArgumentException('Некорректная переменная окружения: ' . $key);
        }
        $environment[$key] = $value;
    }

    return [
        'schema' => 2,
        'slug' => $slug,
        'version' => $version,
        'channel' => $channel,
        'java' => [
            'major' => $javaMajor,
            'vendor' => $javaVendor,
            'packages' => $javaPackages,
        ],
        'files' => $normalizedFiles,
        'delete' => array_values(array_unique($delete)),
        'launch' => [
            'main_class' => $mainClass,
            'classpath' => array_values(array_unique($classpath)),
            'jvm_args' => $normalizeArgs($launch['jvm_args'] ?? [], 'JVM'),
            'game_args' => $normalizeArgs($launch['game_args'] ?? [], 'игры'),
            'working_directory' => $workingDirectory,
            'natives_directory' => $nativesDirectory,
            'environment' => $environment,
        ],
        'generated_at' => gmdate(DATE_ATOM),
        'total_files' => count($normalizedFiles),
        'total_size' => $totalSize,
    ];
}

/** Возвращает стабильный UUID игрока DeepWorld. */
function launcher_player_uuid(array $user): string
{
    $name = 'deepworld-user:' . (int) ($user['id'] ?? 0) . ':' . mb_strtolower((string) ($user['username'] ?? ''));
    $namespace = hex2bin('6ba7b8119dad11d180b400c04fd430c8'); // UUID namespace URL
    $hash = sha1($namespace . $name, true);
    $bytes = array_values(unpack('C16', substr($hash, 0, 16)));
    $bytes[6] = ($bytes[6] & 0x0f) | 0x50;
    $bytes[8] = ($bytes[8] & 0x3f) | 0x80;
    $hex = implode('', array_map(static fn(int $byte): string => str_pad(dechex($byte), 2, '0', STR_PAD_LEFT), $bytes));
    return substr($hex, 0, 8) . '-' . substr($hex, 8, 4) . '-' . substr($hex, 12, 4) . '-' . substr($hex, 16, 4) . '-' . substr($hex, 20, 12);
}

/** @return array<string,mixed> */
function launcher_load_release_manifest(array $release): array
{
    $relative = (string) ($release['manifest_path'] ?? '');
    $path = launcher_manifest_file_path($relative);
    if (!is_file($path) || !is_readable($path)) throw new RuntimeException('Файл манифеста не найден.');
    $raw = file_get_contents($path);
    if (!is_string($raw)) throw new RuntimeException('Не удалось прочитать манифест.');
    $manifest = json_decode($raw, true, 64, JSON_THROW_ON_ERROR);
    if (!is_array($manifest)) throw new RuntimeException('Некорректный манифест.');
    return $manifest;
}

/** @param array<string,mixed> $manifest */
function launcher_store_manifest(array $manifest): array
{
    $normalized = launcher_validate_manifest($manifest);
    $relative = launcher_safe_manifest_filename((string) $normalized['slug'], (string) $normalized['version'], (string) $normalized['channel']);
    $path = launcher_manifest_file_path($relative);
    $directory = dirname($path);
    if (!is_dir($directory) && !mkdir($directory, 0750, true) && !is_dir($directory)) {
        throw new RuntimeException('Не удалось создать каталог модпака.');
    }
    $json = json_encode($normalized, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    if (file_put_contents($path, $json, LOCK_EX) === false) throw new RuntimeException('Не удалось сохранить манифест.');
    return [
        'manifest' => $normalized,
        'path' => $relative,
        'sha256' => hash('sha256', $json),
        'total_files' => (int) $normalized['total_files'],
        'total_size' => (int) $normalized['total_size'],
    ];
}

/** @return array<int,array<string,mixed>> */
function launcher_catalog(string $channel = 'stable'): array
{
    if (!launcher_channel_is_valid($channel)) $channel = 'stable';
    if (!db_table_exists('servers')) return [];
    $hasReleases = db_table_exists('modpack_releases');
    if (!$hasReleases) {
        $rows = db()->query('SELECT * FROM servers ORDER BY sort_order,id')->fetchAll(PDO::FETCH_ASSOC);
    } else {
        $stmt = db()->prepare(
            'SELECT s.*,mr.id AS release_id,mr.release_version,mr.channel,mr.java_major,mr.ram_min AS release_ram_min,
                    mr.ram_recommended AS release_ram_recommended,mr.manifest_sha256,mr.total_files,mr.total_size,
                    mr.changelog AS release_changelog,mr.published_at,mr.is_mandatory
             FROM servers s
             LEFT JOIN modpack_releases mr ON mr.id=(
                 SELECT x.id FROM modpack_releases x
                 WHERE x.server_id=s.id AND x.channel=? AND x.status=\'published\'
                 ORDER BY x.published_at DESC,x.id DESC LIMIT 1
             )
             ORDER BY s.sort_order,s.id'
        );
        $stmt->execute([$channel]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    $catalog = [];
    foreach ($rows as $row) {
        $catalog[] = [
            'id' => (int) $row['id'],
            'slug' => (string) ($row['slug'] ?? ''),
            'name' => (string) ($row['name'] ?? ''),
            'tagline' => (string) ($row['tagline'] ?? ''),
            'description' => (string) ($row['description'] ?? ''),
            'category' => (string) ($row['category'] ?? ''),
            'icon' => (string) ($row['icon'] ?? 'fa-cubes'),
            'image_url' => (string) ($row['image_url'] ?? ''),
            'server' => [
                'host' => (string) ($row['ip_address'] ?? ''),
                'port' => (int) ($row['port'] ?? 25565),
                'status' => (string) ($row['monitor_status'] ?? $row['status'] ?? 'offline'),
                'players' => (int) ($row['player_count'] ?? 0),
                'max_players' => (int) ($row['max_players'] ?? 0),
                'message' => (string) ($row['monitor_message'] ?? ''),
            ],
            'minecraft' => (string) ($row['version'] ?? ''),
            'loader' => (string) ($row['loader'] ?? ''),
            'loader_version' => (string) ($row['loader_version'] ?? ''),
            'mod_count' => (int) ($row['mod_count'] ?? 0),
            'ram_min' => (int) ($row['release_ram_min'] ?? $row['ram_min'] ?? 4),
            'ram_recommended' => (int) ($row['release_ram_recommended'] ?? $row['ram_recommended'] ?? 8),
            'release' => !empty($row['release_id']) ? [
                'id' => (int) $row['release_id'],
                'version' => (string) $row['release_version'],
                'channel' => (string) $row['channel'],
                'java_major' => (int) $row['java_major'],
                'manifest_sha256' => (string) $row['manifest_sha256'],
                'total_files' => (int) $row['total_files'],
                'total_size' => (int) $row['total_size'],
                'changelog' => (string) $row['release_changelog'],
                'published_at' => (string) $row['published_at'],
                'mandatory' => !empty($row['is_mandatory']),
            ] : null,
        ];
    }
    return $catalog;
}
