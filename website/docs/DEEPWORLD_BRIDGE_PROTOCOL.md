# DeepWorld Bridge Protocol v1

DeepWorld Bridge связывает сайт с игровыми серверами по исходящим HTTPS-запросам. Игровой сервер сам обращается к сайту, поэтому открывать дополнительный порт не требуется.

## Endpoint

`POST https://deepworld.site/api/bridge.php`

Headers:

```http
Authorization: Bearer BRIDGE_TOKEN
Content-Type: application/json
```

Токен и включение Bridge настраиваются на странице `/pages/admin_bridge.php`.

## Рекомендуемый цикл

Каждые 10–15 секунд сервер отправляет `cycle`:

```json
{
  "action": "cycle",
  "server": "industrial",
  "instance_id": "industrial-1",
  "bridge_version": "1.0.0",
  "capabilities": ["commands", "players", "events"],
  "snapshot": true,
  "players": [],
  "events": []
}
```

Ответ содержит массив `commands`. Каждую полученную команду сервер обязан подтвердить действием `ack`.

## Подтверждение команды

```json
{
  "action": "ack",
  "server": "industrial",
  "command_id": 42,
  "status": "completed",
  "result": {"message": "Item delivered"}
}
```

При ошибке:

```json
{
  "action": "ack",
  "server": "industrial",
  "command_id": 42,
  "status": "failed",
  "error": "Player is offline"
}
```

## Синхронизация игроков

```json
{
  "action": "sync_players",
  "server": "industrial",
  "snapshot": true,
  "players": [
    {
      "uuid": "00000000-0000-0000-0000-000000000000",
      "name": "Player",
      "online": true,
      "playtime_seconds": 7200,
      "kills": 4,
      "deaths": 2,
      "advancements": 18,
      "dimension": "minecraft:overworld",
      "data": {"level": 12}
    }
  ]
}
```

## События

```json
{
  "action": "events",
  "server": "industrial",
  "events": [
    {
      "type": "player_join",
      "player_uuid": "00000000-0000-0000-0000-000000000000",
      "player_name": "Player",
      "payload": {"ip": "not-recommended-to-send"}
    }
  ]
}
```

Не передавайте пароли, токены игроков и другие секреты в `payload`.

## Типы команд сайта

- `broadcast`
- `run_console`
- `give_item`
- `grant_permission`
- `kick_player`
- `sync_player`
- `reload_config`

Серверный мод должен использовать белый список поддерживаемых типов и проверять все параметры перед исполнением.
