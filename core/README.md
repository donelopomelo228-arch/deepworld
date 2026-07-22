# DeepWorld Core 0.2.0-alpha

Server-side Forge 1.20.1 integration between Minecraft and DeepWorld Web.

## Implemented

- authenticated Bridge protocol v2 cycle;
- player snapshots and login/logout events;
- monitoring data: online, TPS, MSPT, memory, uptime and loaded chunks;
- command polling and acknowledgements;
- broadcast, kick and item delivery;
- permission command templates;
- optional console commands, disabled by default;
- retries for failed event batches;
- `/deepworld status` and `/deepworld sync`;
- no secret values embedded in the JAR.

## Environment variables

```text
DEEPWORLD_API_URL=https://deepworld.site/api
DEEPWORLD_SERVER_SLUG=industrial
DEEPWORLD_BRIDGE_TOKEN=<token from /pages/admin_bridge.php>
DEEPWORLD_INSTANCE_ID=industrial-production-1
DEEPWORLD_CYCLE_SECONDS=10
DEEPWORLD_HEARTBEAT_SECONDS=30
DEEPWORLD_REQUEST_TIMEOUT_SECONDS=8
DEEPWORLD_ALLOW_CONSOLE_COMMANDS=false
DEEPWORLD_PERMISSION_COMMAND=lp user {player} permission set {permission} true
```

The Bridge token is sufficient for both command polling and monitoring in
protocol v2. Keep `DEEPWORLD_ALLOW_CONSOLE_COMMANDS=false` unless unrestricted
remote console execution is explicitly required.

## Build

Use Java 17 and ForgeGradle:

```bash
./gradlew clean build
```

The output JAR is created in `build/libs/` and belongs in both the client and
dedicated-server mod sets. Integration tests still require a real Forge server,
the Timeweb API and a valid Bridge token.
