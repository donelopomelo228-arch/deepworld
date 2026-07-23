# DeepWorld Launcher 1.1.0

Официальный desktop-лаунчер модового проекта DeepWorld.

## Реализовано

- DeepWorld ID и до пяти сохранённых аккаунтов;
- access/refresh tokens в системном защищённом хранилище;
- каталог модпаков и каналы stable/beta/alpha;
- возобновляемые HTTPS-загрузки с зеркалами;
- SHA-256 каждого файла и восстановление повреждённой сборки;
- удаление устаревших файлов;
- автоматическая установка требуемой Java;
- настройка RAM, каталога игры, потоков и скорости загрузки;
- защищённая игровая сессия с поддержкой переподключения;
- запуск и остановка Minecraft, журналы и crash-report;
- проверка обновления самого лаунчера;
- Windows NSIS installer, Linux bundles и macOS DMG через CI.

## Локальный frontend

```bash
npm ci
npm run check
npm run build
```

## Desktop development

Нужны Node.js 22, Rust stable, WebView2 и системные зависимости Tauri.

```bash
npm ci
npm run desktop:dev
```

## Windows installer

Запустите в PowerShell:

```powershell
.\tools\BUILD_WINDOWS.ps1
```

Результат появится в `src-tauri\target\release\bundle\nsis` и `msi`.

## Автоматическая сборка

Workflow `.github/workflows/build-release.yml` создаёт установщики Windows/Linux/macOS. Для релиза создайте тег вида `launcher-v1.0.0`.

## Подготовка модпака

1. Подготовьте полностью рабочий клиент в отдельной папке.
2. Создайте настоящий launch profile для выбранной версии Forge/NeoForge.
3. Подготовьте архивы Java и их SHA-256 либо оставьте `packages` пустым, если используете системную Java.
4. Выполните генератор из web-проекта:

```bash
python tools/build_manifest.py ./client \
  --slug industrial \
  --version 1.0.0 \
  --base-url https://cdn.deepworld.site/modpacks/industrial/1.0.0 \
  --launch-profile launch-profile.json \
  --java-profile java-profile.json \
  --output manifest.json
```

5. Проверьте манифест `python tools/validate_manifest.py manifest.json`.
6. Опубликуйте его в `/pages/admin_launcher.php`.

## Важно

Репозиторий содержит готовый код лаунчера, но установщик нельзя честно назвать игровым релизом до публикации реального модпака, Java-пакетов и корректного launch profile для выбранной версии Minecraft/Forge/NeoForge.

## Secure game session handoff

Launcher 1.1.0 no longer places the DeepWorld game-process token in the Java
command line. The token is supplied to the child process as
`DEEPWORLD_SESSION_TOKEN`; DeepWorld Core 0.3.0 sends it to the server through
the Forge network channel and the server validates it through DeepWorld Web.

The launch manifest should use `${access_token}` for Minecraft's regular
`--accessToken` argument. It is replaced by the harmless value `0`; do not put
`${session_token}` into a public manifest.
