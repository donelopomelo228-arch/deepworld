<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/bootstrap.php';
require_once app_path('includes/bridge.php');

require_post();
if ((int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 1024 * 1024) {
    json_error('Тело запроса слишком большое.', 413);
}

$payload = request_json();

$server = deepworld_bridge_authenticate($payload);
$serverId = (int)$server['id'];
$action = strtolower(trim((string)($payload['action'] ?? 'hello')));
deepworld_bridge_touch($serverId, $payload);

try {
    switch ($action) {
        case 'hello':
            json_success([
                'protocol' => deepworld_bridge_protocol_version(),
                'server' => [
                    'id' => $serverId,
                    'slug' => (string)$server['slug'],
                    'name' => (string)$server['name'],
                ],
                'poll_interval_seconds' => 10,
                'server_time' => date(DATE_ATOM),
            ], 'Bridge подключён.');

        case 'pull':
            $commands = deepworld_bridge_claim_commands(
                $serverId,
                (string)($payload['instance_id'] ?? ''),
                (int)($payload['limit'] ?? 20)
            );
            json_success([
                'protocol' => deepworld_bridge_protocol_version(),
                'commands' => $commands,
                'server_time' => date(DATE_ATOM),
            ], $commands ? 'Команды получены.' : 'Новых команд нет.');

        case 'ack':
            $commandId = max(0, (int)($payload['command_id'] ?? 0));
            if ($commandId < 1) {
                json_error('Не указан command_id.', 422);
            }
            $status = (string)($payload['status'] ?? 'completed');
            $result = $payload['result'] ?? [];
            if (!is_array($result)) {
                $result = ['value' => mb_substr((string)$result, 0, 5000)];
            }
            $command = deepworld_bridge_complete_command(
                $serverId,
                $commandId,
                $status,
                $result,
                (string)($payload['error'] ?? '')
            );
            if (!$command) {
                json_error('Команда не найдена или уже подтверждена.', 409);
            }
            json_success(['command_id' => $commandId, 'status' => (string)$command['status']], 'Результат команды принят.');

        case 'sync_players':
            $players = $payload['players'] ?? [];
            if (!is_array($players)) {
                json_error('Поле players должно быть массивом.', 422);
            }
            $count = deepworld_bridge_sync_players($serverId, $players, !isset($payload['snapshot']) || !empty($payload['snapshot']));
            json_success(['synced' => $count], 'Данные игроков синхронизированы.');

        case 'events':
            $events = $payload['events'] ?? [];
            if (isset($payload['event']) && is_array($payload['event'])) {
                $events = [$payload['event']];
            }
            if (!is_array($events)) {
                json_error('Поле events должно быть массивом.', 422);
            }
            $count = deepworld_bridge_store_events($serverId, $events);
            json_success(['stored' => $count], 'События сохранены.');

        case 'cycle':
            $synced = 0;
            $stored = 0;
            $monitor = null;
            if (isset($payload['players']) && is_array($payload['players'])) {
                $synced = deepworld_bridge_sync_players($serverId, $payload['players'], !isset($payload['snapshot']) || !empty($payload['snapshot']));
            }
            if (isset($payload['events']) && is_array($payload['events'])) {
                $stored = deepworld_bridge_store_events($serverId, $payload['events']);
            }
            if (isset($payload['monitor']) && is_array($payload['monitor'])) {
                $monitor = deepworld_bridge_apply_monitor_snapshot($serverId, $payload['monitor']);
            }
            $commands = deepworld_bridge_claim_commands(
                $serverId,
                (string)($payload['instance_id'] ?? ''),
                (int)($payload['limit'] ?? 20)
            );
            json_success([
                'protocol' => deepworld_bridge_protocol_version(),
                'players_synced' => $synced,
                'events_stored' => $stored,
                'monitor' => $monitor,
                'commands' => $commands,
                'server_time' => date(DATE_ATOM),
            ], 'Цикл Bridge обработан.');

        default:
            json_error('Неизвестное действие Bridge.', 400);
    }
} catch (Throwable $e) {
    error_log('DeepWorld Bridge API [' . $action . ']: ' . $e->getMessage());
    json_error('Не удалось обработать запрос Bridge.', 500);
}
