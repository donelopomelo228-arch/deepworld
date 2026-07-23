# Changelog

## Platform 1.8.0-dev

### Added

- DeepWorld Core 0.3 client-to-server launcher authentication channel.
- Game-process session validation with username/profile binding and reconnect support.
- Authentication timeout, retry, status counters and Bridge events.
- Server environment template for Bridge and launcher authentication.
- End-to-end launcher authentication documentation.
- Reconnect-safe game sessions with logout/new-launch revocation and validation limits.
- Dependency-free repository consistency checks for local development and CI.

### Changed

- DeepWorld Launcher bumped to 1.1.0.
- Game-process tokens are passed through the child-process environment instead of the Java command line.
- Minecraft `--accessToken` now receives a harmless placeholder value.
- DeepWorld Web bumped to 1.5.2 and Launcher API to 1.2.
- Launch-profile extraction now emits `${access_token}` instead of `${session_token}`.

### Security

- Security-sensitive account changes revoke browser, launcher and active game sessions together.
- Password and launcher access/refresh tokens remain outside Minecraft.
- Game tokens are server/device-specific, profile-bound and validated through an authenticated Bridge request.
- Username/profile mismatch is rejected before a session is accepted.
- Authentication callbacks are generation-bound so a delayed response from an old connection cannot authenticate or disconnect a newer reconnect.

## Platform 1.7.0-dev

### Added

- Safe ZIP/folder importer for raw, CurseForge, Modrinth and Prism packs.
- Public Google Drive archive downloader for local use.
- Forge JAR metadata inventory and duplicate mod-ID detection.
- Conservative client/server pack split.
- Working-instance launch-profile extractor for Windows/Linux/macOS targets.
- Asset-index/object, version, library and native runtime collection.
- Immutable CDN release builder with SHA-256 and previous-release delete list.
- One-click Windows preparation script.
- DeepWorld Core 0.2 background cycle, metrics, events and remote commands.
- Website Bridge protocol v2 monitoring snapshot support.

### Changed

- Web version bumped to 1.5.1.
- Bridge monitoring no longer requires a second monitor request/token.
- Industrial release generation now emits launcher schema 2 correctly (`url`, not the old `urls` field).

### Security

- ZIP-slip and archive-symlink rejection.
- Archive entry and unpacked-size limits.
- Player logs, saves, caches, account/session files and likely secrets excluded by default.
- Remote console commands remain disabled unless explicitly enabled.
