<?php
declare(strict_types=1);
require_once dirname(__DIR__, 3) . '/config/bootstrap.php';
require_post();
$user = launcher_require_access_user();
$data = request_json();
$slug = strtolower(trim((string) ($data['slug'] ?? '')));
$deviceId = trim((string) ($data['device_id'] ?? $user['device_id'] ?? ''));
if (!preg_match('/^[a-z0-9-]{2,100}$/', $slug)) json_error('Некорректный сервер.', 422);
if (!hash_equals((string) ($user['device_id'] ?? ''), $deviceId)) json_error('Сессия принадлежит другому устройству.', 403);
if (!db_table_exists('launcher_game_sessions')) json_error('База игровых сессий не обновлена.', 503);
$stmt = db()->prepare('SELECT id,name,slug,bridge_enabled FROM servers WHERE slug=? LIMIT 1');
$stmt->execute([$slug]);
$server = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$server) json_error('Сервер не найден.', 404);
$plainToken = random_token(48);
$expiresAt = time() + 120;
db()->prepare('DELETE FROM launcher_game_sessions WHERE expires_at<=NOW() OR used_at IS NOT NULL')->execute();
db()->prepare(
    'INSERT INTO launcher_game_sessions(user_id,server_id,token_hash,device_id,username,expires_at,created_at)
     VALUES(?,?,?,?,?,?,NOW())'
)->execute([(int)$user['id'],(int)$server['id'],hash_token($plainToken),$deviceId,(string)$user['username'],date('Y-m-d H:i:s',$expiresAt)]);
json_success([
    'session_token' => $plainToken,
    'expires_in' => 120,
    'expires_at' => gmdate(DATE_ATOM,$expiresAt),
    'username' => (string)$user['username'],
    'uuid' => launcher_player_uuid($user),
    'server' => ['slug'=>(string)$server['slug'],'name'=>(string)$server['name']],
]);
