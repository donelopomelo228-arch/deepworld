# DeepWorld Industrial v2 — пересборка в духе McSkill

## Цель

Как у McSkill Industrial: **свой лаунчер + сервер + курируемый стек + Bridge**.  
Собственный Tech-мод **отложен** — не блокирует релиз.

| Было (v0.1) | Станет (v0.2) |
|---|---|
| Frostborne (~179 модов) | Create / Mekanism / AE2 / IE / IF (+ CF FTB) |
| Чужая прогрессия | FTB Quests (CF) + KubeJS stub |
| — | deepworldcore для auth/Bridge |

См. корневой [`PLATFORM.md`](../PLATFORM.md).


## Компоненты

1. `industrial/mods.json` — Modrinth-проекты v2  
2. `industrial/tools/resolve_mods.py` — JAR → `build/client|server/mods`  
3. `core/` — DeepWorld Core  
4. `tech/` — DeepWorld Tech → см. [`tech/TECH_ROADMAP.md`](../tech/TECH_ROADMAP.md)  
5. `industrial/overrides/` — KubeJS/квесты  
6. `build_release.py` — CDN + manifest лаунчера  

## DeepWorld Tech — решение по scope

**Берём всё**, что даёт McTech на витрине, фазами:

| Phase | Версия Tech | Содержание |
|-------|-------------|------------|
| 0 | `0.1.0-alpha` | Scaffold, модули, Blueprint / Frame |
| 1 | `0.2.x` | Progress: ages, research, multiblock validation, quest keys |
| 2 | `0.3.x` | Machines: переработка + Assembler |
| 3 | `0.4.x` | Gear: кирки / мечи / броня + модули |
| 4 | `0.5.x` | Generators + Economy (vending ↔ Core) |
| 5 | `0.6.x` | Energy signature + utility blocks |
| 6 | `0.7.x` | AE cells + bees |
| 7 | `1.0` | Баланс, квестбук, перфоманс |

Пак **0.2.0-alpha** может выйти с Tech Phase 0–1; контент McTech-глубины наращивается без смены модлоада.

## Порядок работ (первый релиз v2)

```bash
cd core && ./gradlew clean build
cd ../tech && ./gradlew clean build
cd ../industrial
python3 tools/resolve_mods.py
# скопировать local JARs → build/client|server/mods
# Prism → меню → extract_launch_profile + download_assets + build_release
```

Версия пака: `0.2.0-alpha` в `pack.toml` после успешного resolve.
