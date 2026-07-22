# Changelog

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
