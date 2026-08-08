# DeepWorld

Единый GitHub-репозиторий Minecraft-проекта DeepWorld.

## Структура

| Каталог | Назначение |
|---|---|
| `website/` | Сайт, личный кабинет, API лаунчера, мониторинг и Bridge |
| `launcher/` | Tauri / React / Rust desktop-лаунчер |
| `core/` | Собственный Forge-мод DeepWorld Core для Minecraft 1.20.1 |
| `tech/` | DeepWorld Tech — полный McTech-scope (машины, gear, gens, экономика); см. `tech/TECH_ROADMAP.md` |
| `industrial/` | Импорт, аудит и публикация Industrial-модпака |
| `server/` | Воспроизводимая конфигурация игрового сервера |
| `devops/` | Развёртывание, CI/CD и резервное копирование |
| `docs/` | Архитектура, roadmap и инструкции |

## Текущее состояние

Версия платформы: **1.8.0-dev**.

В разработке находится первая сборка **DeepWorld Industrial**:

- Minecraft 1.20.1;
- Forge 47.x;
- Java 17;
- отдельные клиентская и серверная части;
- автоматический аудит JAR и зависимостей;
- файловый манифест для DeepWorld Launcher;
- Bridge protocol v2 через DeepWorld Core;
- авторизация игрового процесса через DeepWorld Launcher и Core 0.3.

## Первый запуск обработки модпака

На Windows:

```text
industrial/PREPARE_MODPACK.bat
```

Скрипт принимает локальную папку, ZIP либо публичную HTTPS/Google Drive ссылку,
создаёт аудит и готовит клиентскую и серверную части. Большие JAR/ZIP не
коммитятся в Git — результаты сохраняются в `industrial/build/`, который
исключён через `.gitignore`.

## Проверка

На Windows можно запустить:

```text
scripts/CHECK_PROJECT.bat
```

Основные CI-проверки автоматически выполняются GitHub Actions при push и Pull
Request.

## Секреты

Реальные пароли и токены отсутствуют в репозитории. Для сайта скопируйте:

```text
website/deployment/local.php.example
```

в:

```text
website/public_html/config/local.php
```

и заполните значения только на сервере. Этот файл исключён из Git.

## Документация

- [Архитектура](docs/ARCHITECTURE.md)
- [Roadmap](docs/ROADMAP.md)
- [Работа с GitHub](docs/GITHUB_WORKFLOW_RU.md)
- [Импорт Industrial-модпака](industrial/README.md)
- [Лаунчер](launcher/README.md)
- [DeepWorld Core](core/README.md)
- [Авторизация лаунчера](docs/LAUNCHER_AUTH_FLOW.md)
- [Релиз 1.8.0-dev](docs/RELEASE_1.8.0.md)
- [Развёртывание 1.8.0-dev](docs/DEPLOY_1.8.0.md)
- [QA 1.8.0-dev](docs/QA_REPORT_1.8.0.md)

## Правовой статус

Код проекта распространяется на условиях [proprietary license](LICENSE.md).
Лицензии сторонних библиотек и модификаций сохраняются отдельно.
