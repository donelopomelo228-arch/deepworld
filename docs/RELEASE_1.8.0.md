# DeepWorld Platform 1.8.0-dev

This development milestone completes the code path between DeepWorld Launcher,
Minecraft/Forge, DeepWorld Core and the website.

## Delivered components

### Launcher 1.1.0

- requests a game-process session immediately before starting Minecraft;
- validates the token format before spawning Java;
- passes the secret only through the child environment;
- never places the DeepWorld token in Java command-line arguments or manifests;
- keeps the normal Minecraft `--accessToken` argument at the harmless value `0`;
- uses public npm registry URLs in `package-lock.json` so GitHub Actions and local
  machines can install dependencies.

### DeepWorld Core 0.3.0-alpha

- mandatory Forge SimpleChannel shared by client and server;
- client sends the launcher game token after joining;
- server validates it through the authenticated Bridge endpoint;
- failed, missing or timed-out authentication disconnects the player;
- accepted users are attached to Bridge snapshots and events;
- protects against the client-packet/login-event race without clearing an
  already accepted identity;
- binds asynchronous validation callbacks to a connection generation so a late
  response from an old connection cannot affect a newer reconnect;
- `/deepworld status` includes authenticated and pending player counts;
- Russian and English messages are included.

### DeepWorld Web 1.5.2

- issues server/device-bound game-process sessions;
- supports reconnects from the same Minecraft profile;
- binds the first successful validation to the profile UUID;
- revokes an older session when the same launcher device starts a new game;
- revokes device game sessions when the launcher logs out;
- limits each session to 100 validations and 12 hours;
- minimizes the account data returned to the game server;
- exposes readiness/features through Launcher API health;
- password changes, password recovery, email changes and administrator account
  changes revoke browser, launcher and active game-process sessions together.

### CI and project checks

- dedicated GitHub release workflow for the Core JAR;
- repository consistency checker;
- database clean-install/migrator parity checks;
- launcher-auth contract checks;
- Industrial release-tool regression coverage.

## Database migration

`launcher_game_sessions` receives:

- `connection_uuid`;
- `validation_count`;
- `last_validated_at`;
- `revoked_at`;
- active-session and device indexes.

Apply the migration from `/pages/admin_database.php` before enabling launcher
authentication on the game server.

## Compatibility

- Minecraft 1.20.1;
- Forge 47.4.10;
- Java 17;
- Launcher manifest schema 2;
- Bridge protocol 2.
