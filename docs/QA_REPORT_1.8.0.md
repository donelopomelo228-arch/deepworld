# QA report — DeepWorld 1.8.0-dev

## Completed locally

- PHP syntax: 109 files passed;
- website JavaScript syntax: passed;
- Industrial Python tests: 5 passed;
- Python compile check: passed;
- JSON parsing: 11 files passed;
- GitHub workflow YAML parsing: passed;
- repository consistency/auth contract checks, including stale reconnect callback guards: passed;
- password/email/admin session-revocation contract: passed;
- Java source parser pass (Forge symbols intentionally unresolved without the
  ForgeGradle classpath): no Java syntax diagnostics;
- database table parity and launcher-session columns: passed;
- package-lock internal registry URLs: removed.

## Deferred to GitHub Actions / real infrastructure

- ForgeGradle compilation of Core 0.3.0-alpha;
- Rust/Tauri compilation of Launcher 1.1.0;
- npm frontend build (the execution environment could not resolve the public
  npm registry; GitHub uses the public registry recorded in the lock file);
- Timeweb MySQL migration execution;
- live HTTPS validation between Forge and Timeweb;
- client/server connection and reconnect test.

The repository workflows are configured to perform PHP, Python, launcher
frontend and Forge builds after the update is pushed.
