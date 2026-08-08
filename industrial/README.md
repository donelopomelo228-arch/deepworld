# DeepWorld Industrial — production preparation toolkit

Target platform: **Minecraft 1.20.1**, **Forge 47.4.10**, **Java 17**.

This repository no longer assumes that the modpack starts from a hand-written
list. It can import an existing pack ZIP or a local instance, remove player
files, split client/server content, inventory JAR metadata, detect duplicate
mod IDs and prepare an immutable launcher release.

## Easiest Windows workflow

1. Download the modpack ZIP or copy its public Google Drive URL.
2. Double-click `PREPARE_MODPACK.bat`.
3. Paste the local path or public HTTPS link.
4. Open `build/imported/reports/AUDIT.md` and fix reported duplicates.
5. To produce a launchable release, run PowerShell with a working instance:

```powershell
.\PREPARE_MODPACK.ps1 `
  -Source "https://drive.google.com/file/d/FILE_ID/view?usp=sharing" `
  -InstancePath "D:\PrismLauncher\instances\Industrial" `
  -Version "0.1.0-alpha" `
  -BaseUrl "https://cdn.deepworld.site/modpacks/industrial/0.1.0-alpha"
```

`InstancePath` must point to an instance which already reaches the Minecraft
main menu. The tooling extracts its Forge launch profile, selected libraries
and native files instead of guessing a classpath.

## Tools

- `tools/download_source.py` — downloads public HTTPS/Google Drive archives;
- `tools/import_modpack.py` — safe import, audit and client/server split;
- `tools/extract_launch_profile.py` — converts a working Forge instance into a launcher profile;
- `tools/download_assets.py` — fills `assets/objects` from Mojang CDN (needed if the instance only has indexes);
- `tools/build_release.py` — creates `manifest.json`, a CDN staging tree and checksums;
- `tools/resolve_mods.py` — optional resolver for the curated Modrinth baseline;
- `tests/` — offline tests for archive safety, mod detection and release generation.

## Supported source formats

- raw instance directories and ZIP files;
- CurseForge exports (`manifest.json` + overrides);
- Modrinth packs (`modrinth.index.json`);
- Prism/MultiMC instances (`mmc-pack.json` / `.minecraft`).

CurseForge numeric file references cannot be downloaded without an API-capable
client. In that case the importer records every unresolved project/file ID and
uses any JARs already included in the archive.

## Output

```text
build/imported/
├── client/                    clean client files
├── server/                    conservative dedicated-server split
├── reports/AUDIT.md           readable audit
├── reports/audit.json         machine-readable findings
├── reports/mod-inventory.json exact JAR inventory and hashes
└── import-profile.json        pack metadata for release generation
```

The release builder creates:

```text
build/release-<version>/
├── files/          immutable files uploaded to the CDN
├── manifest.json  uploaded through the website launcher admin page
├── release.json   release metadata
└── sha256sums.txt integrity list
```

## Release gates

- No duplicate mod IDs.
- No unresolved required files.
- Client reaches the main menu on Java 17.
- Dedicated server starts from the generated server package.
- A fresh world runs for at least 60 minutes without a crash.
- Create, Mekanism and AE2 progression is smoke-tested.
- The CDN directory is immutable after publishing.
