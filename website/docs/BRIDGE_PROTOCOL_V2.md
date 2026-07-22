# DeepWorld Bridge protocol v2

Endpoint:

```text
POST /api/bridge.php
Authorization: Bearer <bridge token>
Content-Type: application/json
```

A normal cycle contains player state, queued events and an optional monitoring
snapshot:

```json
{
  "action": "cycle",
  "server": "industrial",
  "instance_id": "industrial-production-1",
  "bridge_version": "0.2.0-alpha",
  "capabilities": ["cycle-v2", "monitor", "players", "events"],
  "snapshot": true,
  "players": [],
  "events": [],
  "monitor": {
    "status": "online",
    "players": 12,
    "max_players": 100,
    "tps": 19.98,
    "mspt": 22.4,
    "memory_used_mb": 6144,
    "memory_max_mb": 12288,
    "uptime_seconds": 3600,
    "loaded_chunks": 4102,
    "motd": "DeepWorld Industrial",
    "player_list": ["PlayerOne"]
  }
}
```

The response includes claimed commands. Each command is acknowledged with the
existing `ack` action. An unsuccessful HTTP request must not discard queued
events; DeepWorld Core 0.2 requeues the failed batch.
