# DeepWorld Core 0.3.0-alpha

Forge 1.20.1 integration between Minecraft, DeepWorld Launcher and DeepWorld Web.
The same JAR is installed on the client and the dedicated server.

## Implemented

- launcher game-process authentication over a mandatory Forge network channel;
- the game token is delivered through the child-process environment, not the Java command line;
- server-side validation through `/api/launcher/v1/game-validate.php`;
- username/profile binding, reconnect support, timeout and retry handling;
- authenticated Bridge protocol v2 cycle;
- player snapshots and login/logout/authentication events;
- monitoring data: online, authenticated players, TPS, MSPT, memory, uptime and loaded chunks;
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
DEEPWORLD_REQUIRE_LAUNCHER_AUTH=true
DEEPWORLD_AUTH_TIMEOUT_SECONDS=15
DEEPWORLD_ALLOW_CONSOLE_COMMANDS=false
DEEPWORLD_PERMISSION_COMMAND=lp user {player} permission set {permission} true
DEEPWORLD_GROUP_COMMAND=lp user {player} parent addtemp {group} {duration}
DEEPWORLD_GROUP_COMMAND_PERMANENT=lp user {player} parent add {group}
DEEPWORLD_GROUP_REVOKE_COMMAND=lp user {player} parent remove {group}
```

Keep `DEEPWORLD_REQUIRE_LAUNCHER_AUTH=false` while initially testing the pack.
Enable it only after the client and server both contain the exact same Core JAR,
the Bridge token is configured, and the website endpoint is reachable.

The Bridge token is sufficient for command polling, monitoring and game-session
validation. Keep `DEEPWORLD_ALLOW_CONSOLE_COMMANDS=false` unless
LuckPerms maintenance via Bridge `run_console` is explicitly required.
Shop privileges use trusted `grant_group` (template `DEEPWORLD_GROUP_COMMAND`) and do not need open console.

## Authentication flow

1. Launcher requests a server/device-bound game-process session.
2. Launcher starts Java and places the token in `DEEPWORLD_SESSION_TOKEN`.
3. Client-side DeepWorld Core sends the token to the server over Forge SimpleImpl.
4. Server-side Core validates it against DeepWorld Web using its Bridge token.
5. The first validation binds the token to the Minecraft profile UUID; reconnects
   from the same process/profile remain valid until expiry or revocation.
6. The player is accepted or disconnected on failure/timeout.

## Build

Use Java 17 and ForgeGradle:

```bash
./gradlew clean build
```

The output JAR is created in `build/libs/` and belongs in both the client and
dedicated-server mod sets. Integration tests still require a real Forge server,
the Timeweb API and a valid Bridge token.
