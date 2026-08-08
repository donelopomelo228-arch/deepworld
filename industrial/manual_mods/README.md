# CurseForge manual JARs

Положите сюда JAR, если нет `CURSEFORGE_API_KEY`:

- FTB Chunks (Forge 1.20.1)
- LaserIO (Forge 1.20.1)

Уже есть в dedicated / release (можно копировать скриптом):

- FTB Library, FTB Teams, FTB Quests, FTB XMod Compat

Скачать автоматически:

```bash
export CURSEFORGE_API_KEY=...
./scripts/download-curseforge-mods.sh
```

Затем скопируйте в `build/client/mods`, `build/server/mods` и `build/dedicated/mods`.
