<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/bootstrap.php';
require_once app_path('includes/database_schema.php');
require_once app_path('includes/bridge.php');
require_admin();

$pageTitle = 'DeepWorld Bridge — управление';
$pageDescription = 'Связь сайта DeepWorld с модовыми серверами.';
$pageRobots = 'noindex,nofollow';
$message = '';
$error = '';

$schemaReady = deepworld_bridge_available();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    verify_csrf_or_fail();
    if (!$schemaReady) {
        $error = 'Сначала обновите структуру базы данных.';
    } else {
        $action = trim((string)($_POST['action'] ?? ''));
        try {
            if (in_array($action, ['enable', 'disable', 'regenerate_token'], true)) {
                $serverId = max(0, (int)($_POST['server_id'] ?? 0));
                if ($serverId < 1) {
                    throw new RuntimeException('Сервер не выбран.');
                }
                if ($action === 'enable') {
                    $token = bin2hex(random_bytes(32));
                    db()->prepare("UPDATE servers SET bridge_enabled=1,bridge_token=COALESCE(NULLIF(bridge_token,''),?),updated_at=NOW() WHERE id=?")
                        ->execute([$token, $serverId]);
                    $message = 'DeepWorld Bridge включён для сервера.';
                } elseif ($action === 'disable') {
                    db()->prepare('UPDATE servers SET bridge_enabled=0,updated_at=NOW() WHERE id=?')->execute([$serverId]);
                    $message = 'DeepWorld Bridge выключен.';
                } else {
                    db()->prepare('UPDATE servers SET bridge_token=?,bridge_last_seen_at=NULL,updated_at=NOW() WHERE id=?')
                        ->execute([bin2hex(random_bytes(32)), $serverId]);
                    $message = 'Токен Bridge перевыпущен. Обновите конфигурацию серверного мода.';
                }
            } elseif ($action === 'queue') {
                $serverId = max(0, (int)($_POST['server_id'] ?? 0));
                $type = trim((string)($_POST['command_type'] ?? ''));
                $playerName = mb_substr(trim((string)($_POST['player_name'] ?? '')), 0, 32);
                $argument = trim((string)($_POST['argument'] ?? ''));
                $amount = max(1, min(999999, (int)($_POST['amount'] ?? 1)));
                $priority = max(1, min(10, (int)($_POST['priority'] ?? 5)));

                $types = deepworld_bridge_command_types();
                if ($serverId < 1 || !isset($types[$type])) {
                    throw new RuntimeException('Выберите сервер и тип операции.');
                }
                $serverStmt = db()->prepare('SELECT bridge_enabled FROM servers WHERE id=? LIMIT 1');
                $serverStmt->execute([$serverId]);
                if (!(bool)$serverStmt->fetchColumn()) {
                    throw new RuntimeException('Сначала включите Bridge для выбранного сервера.');
                }
                if (!empty($types[$type]['player_required']) && $playerName === '') {
                    throw new RuntimeException('Для этой операции требуется ник игрока.');
                }

                $payload = match ($type) {
                    'broadcast' => ['message' => mb_substr($argument, 0, 1000)],
                    'run_console' => ['command' => mb_substr($argument, 0, 1000)],
                    'give_item' => ['item' => mb_substr($argument, 0, 190), 'amount' => $amount],
                    'grant_permission' => ['permission' => mb_substr($argument, 0, 190), 'duration' => mb_substr(trim((string)($_POST['duration'] ?? '')), 0, 80)],
                    'grant_group' => ['group' => mb_substr($argument, 0, 80), 'duration' => mb_substr(trim((string)($_POST['duration'] ?? '30d')), 0, 80)],
                    'revoke_group' => ['group' => mb_substr($argument, 0, 80)],
                    'kick_player' => ['reason' => mb_substr($argument !== '' ? $argument : 'Отключено администрацией DeepWorld', 0, 500)],
                    'sync_player' => $argument !== '' ? ['role' => mb_substr($argument, 0, 40)] : [],
                    'reload_config' => [],
                    default => [],
                };

                if (in_array($type, ['broadcast', 'run_console', 'give_item', 'grant_permission', 'grant_group', 'revoke_group'], true) && $argument === '') {
                    throw new RuntimeException('Заполните значение операции.');
                }

                $userId = $playerName !== '' ? deepworld_bridge_resolve_user_id($playerName) : null;
                $commandId = deepworld_bridge_queue_command(
                    $serverId,
                    $type,
                    $payload,
                    $playerName !== '' ? $playerName : null,
                    null,
                    $userId,
                    current_user_id(),
                    $priority
                );
                $message = 'Команда #' . $commandId . ' добавлена в очередь.';
            } elseif ($action === 'cancel') {
                $commandId = max(0, (int)($_POST['command_id'] ?? 0));
                db()->prepare("UPDATE bridge_commands SET status='cancelled',updated_at=NOW() WHERE id=? AND status='pending'")
                    ->execute([$commandId]);
                $message = 'Команда отменена.';
            } elseif ($action === 'retry') {
                $commandId = max(0, (int)($_POST['command_id'] ?? 0));
                db()->prepare("UPDATE bridge_commands SET status='pending',claimed_at=NULL,completed_at=NULL,claimed_by=NULL,result=NULL,error_message=NULL,attempts=0,available_at=NOW(),updated_at=NOW() WHERE id=? AND status IN ('failed','cancelled')")
                    ->execute([$commandId]);
                $message = 'Команда возвращена в очередь.';
            }
        } catch (Throwable $e) {
            $error = $e instanceof RuntimeException || $e instanceof InvalidArgumentException
                ? $e->getMessage()
                : 'Не удалось выполнить операцию Bridge.';
            error_log('Admin Bridge: ' . $e->getMessage());
        }
    }
}

$servers = [];
$commands = [];
$events = [];
$playersCount = 0;
if ($schemaReady) {
    $servers = db()->query(
        "SELECT s.*,
          (SELECT COUNT(*) FROM bridge_commands c WHERE c.server_id=s.id AND c.status IN ('pending','claimed')) AS queued_commands,
          (SELECT COUNT(*) FROM bridge_player_stats p WHERE p.server_id=s.id AND p.online=1) AS bridge_online
         FROM servers s ORDER BY s.sort_order,s.id"
    )->fetchAll(PDO::FETCH_ASSOC);
    $commands = db()->query(
        "SELECT c.*,s.name AS server_name,u.username AS creator_name
         FROM bridge_commands c
         JOIN servers s ON s.id=c.server_id
         LEFT JOIN users u ON u.id=c.created_by
         ORDER BY c.id DESC LIMIT 60"
    )->fetchAll(PDO::FETCH_ASSOC);
    $events = db()->query(
        "SELECT e.*,s.name AS server_name
         FROM bridge_events e JOIN servers s ON s.id=e.server_id
         ORDER BY e.id DESC LIMIT 30"
    )->fetchAll(PDO::FETCH_ASSOC);
    $playersCount = (int)db()->query('SELECT COUNT(*) FROM bridge_player_stats')->fetchColumn();
}

require_once app_path('includes/header.php');
?>
<main class="dw-account-page dw-bridge-admin-page">
<div class="container">
    <section class="dw-account-hero">
        <div>
            <span class="dw-eyebrow"><i class="fas fa-link"></i> Интеграция</span>
            <h1 class="dw-account-title">DeepWorld Bridge</h1>
            <p class="dw-account-email">Команды серверам, синхронизация игроков и игровые события в одном защищённом канале.</p>
        </div>
        <div class="dw-public-actions">
            <a class="btn btn-outline" href="/pages/game_profile.php"><i class="fas fa-chart-simple"></i> Игровой профиль</a>
            <a class="btn btn-outline" href="/pages/admin.php"><i class="fas fa-arrow-left"></i> К панели</a>
        </div>
    </section>

    <?php if ($message): ?><div class="dw-alert dw-alert-success"><i class="fas fa-circle-check"></i><div><?= e($message) ?></div></div><?php endif; ?>
    <?php if ($error): ?><div class="dw-alert dw-alert-error"><i class="fas fa-circle-exclamation"></i><div><?= e($error) ?></div></div><?php endif; ?>

    <?php if (!$schemaReady): ?>
        <section class="dw-settings-card">
            <div class="dw-empty-state"><i class="fas fa-database"></i><h3>Bridge ещё не установлен</h3><p>Обновите структуру базы данных, чтобы создать очередь команд и таблицы статистики.</p><a class="btn btn-primary" href="/pages/admin_database.php">Обновить базу</a></div>
        </section>
    <?php else: ?>
        <section class="dw-bridge-overview">
            <article><span><i class="fas fa-server"></i></span><div><strong><?= count($servers) ?></strong><small>серверов</small></div></article>
            <article><span><i class="fas fa-link"></i></span><div><strong><?= count(array_filter($servers, static fn(array $s): bool => deepworld_bridge_is_connected($s))) ?></strong><small>на связи</small></div></article>
            <article><span><i class="fas fa-list-check"></i></span><div><strong><?= array_sum(array_map(static fn(array $s): int => (int)$s['queued_commands'], $servers)) ?></strong><small>в очереди</small></div></article>
            <article><span><i class="fas fa-users"></i></span><div><strong><?= $playersCount ?></strong><small>профилей игроков</small></div></article>
        </section>

        <section class="dw-bridge-server-grid">
        <?php foreach ($servers as $server): $connected = deepworld_bridge_is_connected($server); ?>
            <article class="dw-bridge-server-card <?= $connected ? 'is-connected' : '' ?>">
                <header>
                    <span class="dw-bridge-server-icon"><i class="fas <?= e((string)($server['icon'] ?: 'fa-server')) ?>"></i></span>
                    <div><small><?= e((string)$server['slug']) ?></small><h2><?= e((string)$server['name']) ?></h2></div>
                    <span class="dw-status-badge is-<?= $connected ? 'online' : (!empty($server['bridge_enabled']) ? 'maintenance' : 'offline') ?>"><?= $connected ? 'На связи' : (!empty($server['bridge_enabled']) ? 'Ожидание' : 'Выключен') ?></span>
                </header>
                <div class="dw-bridge-server-meta">
                    <div><span>Последний контакт</span><strong><?= !empty($server['bridge_last_seen_at']) ? e(date('d.m H:i:s', strtotime((string)$server['bridge_last_seen_at']))) : 'Никогда' ?></strong></div>
                    <div><span>Версия Bridge</span><strong><?= e((string)($server['bridge_version'] ?: '—')) ?></strong></div>
                    <div><span>Игроков онлайн</span><strong><?= (int)$server['bridge_online'] ?></strong></div>
                    <div><span>Команд в очереди</span><strong><?= (int)$server['queued_commands'] ?></strong></div>
                </div>
                <label class="dw-field"><span>Секретный токен</span><div class="dw-copy-row"><input readonly value="<?= e((string)($server['bridge_token'] ?? '')) ?>"><button type="button" class="btn btn-outline" data-copy="<?= e((string)($server['bridge_token'] ?? '')) ?>"><i class="fas fa-copy"></i></button></div></label>
                <footer>
                    <form method="post"><?= csrf_field() ?><input type="hidden" name="server_id" value="<?= (int)$server['id'] ?>"><input type="hidden" name="action" value="<?= !empty($server['bridge_enabled']) ? 'disable' : 'enable' ?>"><button class="btn <?= !empty($server['bridge_enabled']) ? 'btn-outline' : 'btn-primary' ?>" type="submit"><i class="fas fa-power-off"></i> <?= !empty($server['bridge_enabled']) ? 'Выключить' : 'Включить' ?></button></form>
                    <form method="post" onsubmit="return confirm('Перевыпустить токен? Старый клиент перестанет подключаться.')"><?= csrf_field() ?><input type="hidden" name="server_id" value="<?= (int)$server['id'] ?>"><input type="hidden" name="action" value="regenerate_token"><button class="btn btn-outline" type="submit"><i class="fas fa-key"></i> Новый токен</button></form>
                </footer>
            </article>
        <?php endforeach; ?>
        </section>

        <div class="dw-bridge-layout">
            <section class="dw-settings-card">
                <div class="dw-section-heading"><div><span class="dw-section-kicker">Очередь</span><h2>Отправить операцию на сервер</h2><p>Команда будет получена серверным модом при следующем цикле синхронизации.</p></div></div>
                <form method="post" class="dw-bridge-command-form" data-bridge-command-form>
                    <?= csrf_field() ?><input type="hidden" name="action" value="queue">
                    <div class="dw-form-grid">
                        <label class="dw-field"><span>Сервер</span><select name="server_id" required><?php foreach ($servers as $server): ?><option value="<?= (int)$server['id'] ?>"><?= e((string)$server['name']) ?></option><?php endforeach; ?></select></label>
                        <label class="dw-field"><span>Операция</span><select name="command_type" required data-bridge-command-type><?php foreach (deepworld_bridge_command_types() as $key => $info): ?><option value="<?= e($key) ?>"><?= e($info['label']) ?></option><?php endforeach; ?></select></label>
                        <label class="dw-field"><span>Ник игрока</span><input name="player_name" maxlength="32" placeholder="Не для всех операций"></label>
                        <label class="dw-field"><span>Приоритет</span><select name="priority"><?php for ($i=1;$i<=10;$i++): ?><option value="<?= $i ?>" <?= $i===5?'selected':'' ?>><?= $i ?></option><?php endfor; ?></select></label>
                        <label class="dw-field dw-field-wide"><span>Значение</span><textarea name="argument" rows="3" maxlength="1000" placeholder="Сообщение, команда, ID предмета или право"></textarea></label>
                        <label class="dw-field"><span>Количество</span><input type="number" name="amount" min="1" max="999999" value="1"></label>
                        <label class="dw-field"><span>Срок привилегии</span><input name="duration" maxlength="80" placeholder="30d, permanent"></label>
                    </div>
                    <button class="btn btn-primary" type="submit"><i class="fas fa-paper-plane"></i> Добавить в очередь</button>
                </form>
            </section>

            <section class="dw-settings-card">
                <div class="dw-section-heading"><div><span class="dw-section-kicker">Протокол v<?= deepworld_bridge_protocol_version() ?></span><h2>Подключение клиента</h2><p>Единый endpoint принимает hello, cycle, pull, ack, sync_players и events.</p></div></div>
                <div class="dw-bridge-endpoint"><code>POST https://deepworld.site/api/bridge.php</code><button type="button" class="btn btn-outline" data-copy="https://deepworld.site/api/bridge.php"><i class="fas fa-copy"></i></button></div>
                <pre class="dw-code-block">Authorization: Bearer BRIDGE_TOKEN
Content-Type: application/json

{
  "action": "cycle",
  "server": "industrial",
  "instance_id": "industrial-1",
  "bridge_version": "1.0.0",
  "players": [],
  "events": []
}</pre>
                <p class="dw-muted-copy">Рекомендуемый интервал — 10–15 секунд. Каждая операция имеет уникальный ключ и подтверждается через <code>ack</code>.</p>
            </section>
        </div>

        <section class="dw-settings-card" style="margin-top:22px">
            <div class="dw-section-heading"><div><span class="dw-section-kicker">История</span><h2>Последние команды</h2></div></div>
            <div class="dw-table-wrap"><table class="dw-table"><thead><tr><th>ID</th><th>Сервер</th><th>Операция</th><th>Игрок</th><th>Статус</th><th>Попытки</th><th>Создана</th><th></th></tr></thead><tbody>
            <?php if ($commands): foreach ($commands as $command): $labels=deepworld_bridge_status_labels(); ?>
                <tr><td>#<?= (int)$command['id'] ?></td><td><?= e((string)$command['server_name']) ?></td><td><code><?= e((string)$command['command_type']) ?></code></td><td><?= e((string)($command['player_name'] ?: '—')) ?></td><td><span class="dw-bridge-command-status is-<?= e((string)$command['status']) ?>"><?= e($labels[$command['status']] ?? (string)$command['status']) ?></span></td><td><?= (int)$command['attempts'] ?>/5</td><td><?= e(date('d.m H:i', strtotime((string)$command['created_at']))) ?></td><td><?php if ($command['status'] === 'pending'): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="cancel"><input type="hidden" name="command_id" value="<?= (int)$command['id'] ?>"><button class="dw-icon-button" title="Отменить"><i class="fas fa-xmark"></i></button></form><?php elseif (in_array($command['status'], ['failed','cancelled'], true)): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="retry"><input type="hidden" name="command_id" value="<?= (int)$command['id'] ?>"><button class="dw-icon-button" title="Повторить"><i class="fas fa-rotate-right"></i></button></form><?php endif; ?></td></tr>
                <?php if (!empty($command['error_message'])): ?><tr class="dw-table-subrow"><td colspan="8"><i class="fas fa-triangle-exclamation"></i> <?= e((string)$command['error_message']) ?></td></tr><?php endif; ?>
            <?php endforeach; else: ?><tr><td colspan="8">Очередь команд пока пуста.</td></tr><?php endif; ?>
            </tbody></table></div>
        </section>

        <section class="dw-settings-card" style="margin-top:22px">
            <div class="dw-section-heading"><div><span class="dw-section-kicker">Телеметрия</span><h2>Последние игровые события</h2></div></div>
            <div class="dw-bridge-event-list">
                <?php if ($events): foreach ($events as $event): ?><article><span class="dw-bridge-event-icon"><i class="fas fa-bolt"></i></span><div><strong><?= e((string)$event['event_type']) ?></strong><p><?= e((string)$event['server_name']) ?><?= !empty($event['player_name']) ? ' · '.e((string)$event['player_name']) : '' ?></p></div><time><?= e(date('d.m H:i:s', strtotime((string)$event['created_at']))) ?></time></article><?php endforeach; else: ?><div class="dw-empty-state"><i class="fas fa-wave-square"></i><h3>Событий пока нет</h3><p>Они появятся после подключения серверного клиента.</p></div><?php endif; ?>
            </div>
        </section>
    <?php endif; ?>
</div>
</main>
<?php require_once app_path('includes/footer.php'); ?>
