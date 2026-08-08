# DeepWorld — план запуска (живой чеклист)

Актуально: 27 июля 2026. Цель бета: **сайт на Timeweb + локальный Industrial + Tech + лаунчер**.

## Статус

| # | Задача | Статус |
|---|--------|--------|
| 1 | Сайт (UI, мониторинг, диплики) | ✅ в репо; деплой Timeweb |
| 2 | Лаунчер | ✅ Linux 1.1.0; диплики в Topbar |
| 3 | Локальный dedicated | ✅ |
| 4 | Bridge + LP shop/staff | ✅ группы YAML + apply-groups.sh |
| 5 | DeepWorld Tech 0.8.0-alpha | ✅ required в паке |
| 6 | CF: FTB Chunks + LaserIO | ⏳ manual_mods / API key |
| 7 | Публичный VPS | ❌ вне scope |
| 8 | ЮKassa | ✅ live |

## Локальный бета-сервер

```bash
export JAVA_HOME="$PWD/.tools/jdk-17.0.16+8"
./scripts/bootstrap-industrial-server.sh
# deepworld.env → Bridge token из админки
# ./server/luckperms/apply-groups.sh → вставить в консоль сервера
./industrial/build/dedicated/start-deepworld.sh
```

После успешного join лаунчером:

```bash
# в deepworld.env
DEEPWORLD_REQUIRE_LAUNCHER_AUTH=true
```

## CF-моды

```bash
# при наличии ключа
./scripts/download-curseforge-mods.sh
```

Или положить FTB Chunks + LaserIO в `industrial/manual_mods/`.

## Деплой сайта

```bash
./scripts/prepare-hosting-upload.sh
./scripts/deploy-hosting.sh .tmp/hosting-upload
# Админка → Обновить БД
```

Не затирать `config/local.php` на хосте.
