# DeepWorld Launcher 1.0.0 — production architecture

## Desktop application

The launcher is a Tauri 2 application with a React/TypeScript interface and a Rust core.

Implemented:

- DeepWorld ID authentication and refresh-token rotation;
- up to five accounts stored in the operating-system keyring;
- stable/beta/alpha catalogs;
- resumable HTTPS downloads, mirrors and retry policy;
- SHA-256 verification for every modpack and runtime file;
- concurrent downloads and optional speed limit;
- repair, update, uninstall and obsolete-file cleanup;
- automatic Java runtime installation from the manifest;
- RAM, Java, directory and download settings;
- short-lived game session instead of the website password/token;
- Minecraft process supervision, logs, crash reports and stop command;
- application release checks and verified installer download;
- Windows/Linux/macOS build workflow.

## Server API

Base URL: `/api/launcher/v1`.

Public endpoints:

- `GET /health.php`
- `GET /app-release.php`
- `POST /auth/login.php`
- `POST /auth/refresh.php`

Authenticated endpoints:

- `POST /auth/logout.php`
- `GET /me.php`
- `GET /catalog.php`
- `GET /manifest.php`
- `GET /news.php`
- `POST /game-session.php`
- `POST /crash-report.php`
- `POST /telemetry.php`

Server-to-server endpoint:

- `POST /game-validate.php` with DeepWorld Bridge authentication.

## Security model

- Passwords never leave the login request and are not stored by the desktop app.
- Access and refresh tokens are stored in the operating-system credential store.
- Game launch uses a separate one-time token valid for 120 seconds.
- Manifests are stored outside direct web access and are delivered only to authenticated clients.
- Every downloaded file and installer is checked by SHA-256.
- All paths from a manifest are validated against directory traversal.
