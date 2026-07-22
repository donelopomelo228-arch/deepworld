# Publishing a DeepWorld modpack

1. Prepare a working client directory for the exact Minecraft and Forge/NeoForge version.
2. Upload its files to an HTTPS CDN or static host while preserving paths.
3. Create `launch-profile.json` with the real main class, classpath, JVM and game arguments.
4. Optionally create `java-profile.json` with fixed Java archives for each platform.
5. Generate schema 2:

```bash
python tools/build_manifest.py ./client \
  --slug industrial \
  --version 1.0.0 \
  --channel stable \
  --base-url https://cdn.deepworld.site/modpacks/industrial/1.0.0 \
  --launch-profile launch-profile.json \
  --java-profile java-profile.json \
  --output manifest.json
```

6. Validate it:

```bash
python tools/validate_manifest.py manifest.json
```

7. Open `/pages/admin_launcher.php`, upload the manifest and publish the release.
8. Install the pack on a clean Windows account, repair it, launch it and send a test crash report before opening the release to players.

A launcher cannot start a real modpack until the real client files and exact loader launch profile are published.
