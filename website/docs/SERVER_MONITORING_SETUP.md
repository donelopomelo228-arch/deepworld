# Подключение мониторинга игрового сервера DeepWorld

Сайт принимает heartbeat от игрового сервера по адресу:

`POST https://deepworld.site/api/server_heartbeat.php`

Заголовки:

```http
Authorization: Bearer TOKEN_ИЗ_АДМИН_ПАНЕЛИ
Content-Type: application/json
```

Пример тела:

```json
{
  "slug": "industrial",
  "status": "online",
  "players": 24,
  "max_players": 80,
  "tps": 19.9,
  "mspt": 35.4,
  "latency_ms": 41,
  "memory_used_mb": 6144,
  "memory_max_mb": 12288,
  "uptime_seconds": 86400,
  "loaded_chunks": 4832,
  "motd": "DeepWorld Industrial — сезон 1",
  "message": "Стабильная работа",
  "player_list": ["PlayerOne", "PlayerTwo"]
}
```

Рекомендуемый интервал: 30–60 секунд. Если новые данные не поступают более 120 секунд, сайт автоматически показывает сервер выключенным.

Для Forge/NeoForge рекомендуется небольшой серверный мод, который считывает TPS/MSPT, память и список игроков. До его создания heartbeat можно отправлять внешним скриптом или плагином.
