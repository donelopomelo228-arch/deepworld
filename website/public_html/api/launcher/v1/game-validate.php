<?php
declare(strict_types=1);
require_once dirname(__DIR__, 3) . '/config/bootstrap.php';
require_once app_path('includes/bridge.php');
require_post();
$data = request_json();
$server = deepworld_bridge_authenticate($data);
$token = trim((string)($data['session_token'] ?? ''));
if (!preg_match('/^[A-Za-z0-9_-]{40,200}$/',$token)) json_error('Некорректная игровая сессия.',401);
$pdo = db();
$pdo->beginTransaction();
try {
    $stmt = $pdo->prepare(
        'SELECT gs.*,u.email,u.role,u.avatar,u.is_active,u.status
         FROM launcher_game_sessions gs INNER JOIN users u ON u.id=gs.user_id
         WHERE gs.token_hash=? AND gs.server_id=? AND gs.used_at IS NULL AND gs.expires_at>NOW() FOR UPDATE'
    );
    $stmt->execute([hash_token($token),(int)$server['id']]);
    $session = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$session || !(int)($session['is_active']??0) || (string)($session['status']??'active')==='blocked') {
        $pdo->rollBack();
        json_error('Игровая сессия истекла или недействительна.',401,['valid'=>false]);
    }
    $pdo->prepare('UPDATE launcher_game_sessions SET used_at=NOW() WHERE id=?')->execute([(int)$session['id']]);
    $pdo->commit();
    json_success([
        'valid'=>true,
        'user'=>[
            'id'=>(int)$session['user_id'],
            'username'=>(string)$session['username'],
            'uuid'=>launcher_player_uuid($session),
            'email'=>(string)$session['email'],
            'role'=>(string)$session['role'],
            'avatar_url'=>user_avatar_url((string)($session['avatar']??'')),
        ],
    ]);
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('Game session validate ['.request_id().']: '.$exception->getMessage());
    json_error('Не удалось проверить игровую сессию.',500,['request_id'=>request_id()]);
}
