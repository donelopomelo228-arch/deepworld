# Next development steps

## Once the real archive is imported

The generated `reports/audit.json` becomes the source of truth for the next
iteration. The development sequence is:

1. remove duplicate/incompatible JARs;
2. classify client-only and server-required mods;
3. inspect mixin and dependency errors from the first launch log;
4. tune ModernFix/Embeddium/Forge configuration;
5. normalize ore generation and recipe conflicts;
6. add DeepWorld Core to both sides;
7. produce the first immutable `0.1.0-alpha` release;
8. run launcher installation from an empty directory;
9. create KubeJS progression only after the pack is stable.

## Launcher completion gates

- [x] trusted Java runtime packages are published with SHA-256 (Temurin 17 linux/windows on deepworld.site/downloads/runtime/, wired into Industrial 0.2.0-alpha);
- Windows NSIS installer is built in GitHub Actions;
- install/repair/launch works in a clean Windows VM;
- mandatory launcher updates are tested;
- crash report reaches the website support console;
- game-process session is validated by DeepWorld Core 0.3;
- reconnect from the same running client succeeds;
- manual client start without a launcher session is rejected when auth is enabled.
