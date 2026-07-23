# DeepWorld launcher authentication v1

## Goal

Only an account that started the game through DeepWorld Launcher may join the
selected modded server. The account password and the normal launcher
access/refresh tokens are never sent to Minecraft.

## Components

- `game-session.php` creates a random game-process token bound to the current
  DeepWorld user, launcher device and selected server.
- `launcher/src-tauri/src/lib.rs` passes the token only through the child
  process environment as `DEEPWORLD_SESSION_TOKEN`.
- client-side DeepWorld Core sends the token over the mandatory Forge channel.
- server-side DeepWorld Core calls `game-validate.php` using the server Bridge
  token.
- `game-validate.php` atomically validates the token and binds its first use to
  the Minecraft profile UUID.

## Session lifetime and reconnects

A game-process token is valid for 12 hours, can be validated up to 100 times and
may be reused only by the same Minecraft profile on the same server. This lets a
player reconnect without restarting a large modpack while keeping the token
separate from long-lived website credentials.

Creating a new game session from the same launcher device revokes the previous
one. Logging out of the launcher also revokes active game sessions for that
device. Changing or recovering the account password, changing the login email,
or an administrator changing the account state revokes all persistent browser,
launcher and game-process sessions. Expired and revoked rows are removed after
a short audit window.

## Security properties

- the password is used only by the launcher login endpoint;
- launcher access/refresh tokens are not exposed to Minecraft;
- the game token is random, server-specific and device-bound when issued;
- the first successful validation binds the token to the Minecraft profile UUID;
- the website checks the expected player name before accepting the session;
- the game token is not placed in the Java command line or a public manifest;
- only a server authenticated with its Bridge token can validate game sessions;
- expired, revoked, mismatched or overused sessions are rejected.

## Rollout

1. Deploy website 1.5.2.
2. Open `/pages/admin_database.php` and apply the migration.
3. Build Core 0.3.0-alpha and put the same JAR on client and server.
4. Publish a new immutable modpack alpha release.
5. Install Launcher 1.1.0.
6. Keep `DEEPWORLD_REQUIRE_LAUNCHER_AUTH=false` for the first connection test.
7. Confirm `/deepworld status` shows the Bridge connection.
8. Enable `DEEPWORLD_REQUIRE_LAUNCHER_AUTH=true` and restart the server.
9. Verify a launcher start and reconnect succeed, while a manually started
   client is rejected.

## Failure modes

- `missing`: launcher did not provide a game token;
- `invalid`: token is malformed, expired, revoked or belongs to another profile;
- `timeout`: client did not complete authentication in time;
- `unavailable`: website/Bridge cannot validate the session.
