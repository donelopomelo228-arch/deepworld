# QA Report — DeepWorld Game Platform 1.7.0-dev

## Scope

This iteration focused on the path from an existing third-party modpack archive
to a reproducible DeepWorld launcher release, plus the first operational Bridge
client inside DeepWorld Core.

## Verified in the build environment

- 109 PHP files passed `php -l`.
- Website `script.js` passed `node --check`.
- All Industrial Python tools passed `py_compile`.
- 5 offline unit/integration tests passed:
  - ZIP-slip rejection;
  - raw pack client/server split;
  - client-only mod exclusion from the server pack;
  - duplicate Forge mod-ID detection;
  - CurseForge overrides + included JAR merge;
  - working-instance profile extraction;
  - schema-2 release and CDN tree generation.
- The release contains no known previous database, SMTP or Telegram secret values.
- Generated Python bytecode, temporary files, `node_modules`, Rust `target`,
  Forge `build/run` and third-party JAR files are excluded.

## Static checks

- Java sources were passed to `javac` to verify parsing. Expected missing-package
  errors occur because Forge/Minecraft dependencies are not installed in this
  container; no Java syntax diagnostics were detected.
- Bridge PHP protocol v2 changes were linted, including the authenticated
  monitoring snapshot updater.
- Archive path validation rejects absolute paths, parent traversal and symlinks.
- The importer limits archive entry count and total unpacked size.

## Not verified here

The following require the user's workstation or production infrastructure:

- downloading the supplied public Google Drive archive;
- a real scan of its JAR set and configs;
- a ForgeGradle build of DeepWorld Core;
- starting Minecraft 1.20.1 client and dedicated server;
- a production Bridge token and Timeweb database;
- TypeScript/Vite rebuild (the container has no complete npm package cache);
- Rust/Tauri native build and signed Windows installer;
- upload of immutable release files to the final CDN.

## Required acceptance run

1. Run `industrial/PREPARE_MODPACK.bat` with the public archive link.
2. Resolve all duplicate mod IDs and unresolved required files in `AUDIT.md`.
3. Point `-InstancePath` to a copy that already reaches the main menu.
4. Generate the release with `--strict`.
5. Upload `files/` to the exact immutable BaseUrl and `manifest.json` to the
   launcher admin page.
6. Build DeepWorld Core with Java 17 and place it in client/server `mods/`.
7. Start the server with Bridge environment variables.
8. Confirm current TPS/player data in website monitoring and execute a safe
   broadcast command from `/pages/admin_bridge.php`.
9. Install the pack in a clean Windows VM through DeepWorld Launcher.
10. Complete a minimum 60-minute client/server smoke test before beta.
