# DeepWorld Tech — полный scope (ответ McTech)

Цель: **свой индустриальный мод как ядро Industrial**, не тонкий «клей».  
Публичный стек (Create / Mekanism / AE2 / IE / IF) остаётся — Tech даёт **авторскую прогрессию, уникальные машины, снаряжение, экономику** и правила пака поверх него.

McTech закрыт; ориентир — витрины McSkill Industrial / FrozenTech. Ниже — карта «у них → у нас» и фазы поставки.

## Карта столпов

| # | Столп McTech | DeepWorld Tech | Где ещё |
|---|--------------|----------------|---------|
| 1 | Механизмы переработки / обработки, тиры, апгрейды | Своя линейка машин + мультиблоки | Create/Mekanism — ранний/средний слой |
| 2 | Энергия, хранение, провода, трубы | Сигнатурные генераторы/мультиблоки энергии | Pipez, Mek cables — массовая логистика |
| 3 | Генераторы ресурсов (тиры × типы) | Resource generators с жёсткими гейтами | — |
| 4 | Эл. мечи / кирки / броня + модули | Полная линейка снаряжения + модули | — |
| 5 | Торговые автоматы / экономика | Vending + хуки на Core/Bridge | Сайт / донат вне геймплея |
| 6 | Бесконечные AE-ячейки | Авторские ячейки / deep storage | AE2 + addons |
| 7 | Пром. пчёлы | Industrial bees | — |
| 8 | Утилиты (детекторы, войдеры, телепорты) | Utility blocks | — |
| 9 | Прогрессия / квесты / крафт-гейты | Чертежи, возрасты, research, KubeJS | FTB Quests |

**Не клонируем:** тему «вечный холод» FrozenTech, pay-to-win модули, слепой порт EU-чисел. Своя идентичность Deep Forge.

## Возрасты прогрессии

| Age | Код | Фокус |
|-----|-----|--------|
| 0 | `SCRAP` | Старт, чертёж, каркас |
| 1 | `STEAM` | Create + ранние станции Tech |
| 2 | `POWER` | Электрика, IE/IF/Mek, первые генераторы |
| 3 | `DIGITAL` | AE2, автокрафт, research T2 |
| 4 | `HEAVY` | Мультиблоки, gens, эндгейм-снаряжение |
| 5 | `SINGULARITY` | Реакторы/утилиты/уникальный эндгейм |

Чертёж / research unlock открывает age; KubeJS и рецепты Tech читают тот же флаг.

## Фазы поставки

### Phase 0 — scaffold (сейчас, `0.1.0-alpha`)
- Creative tab, Blueprint, Assembly Frame
- Пакеты модулей + этот roadmap

### Phase 1 — Glue & Identity (`0.2.x`)
- Возрасты + Research Bench
- Валидация мультиблока на Assembly Frame (контроллер)
- Предметы-ключи для KubeJS / FTB Quests
- Soft-depend optional: `deepworldcore` (события Bridge)

### Phase 2 — Machines (`0.3.x`)
- 3–5 типов переработки (crush / wash / smelt / alloy / assemble), **3 тира** каждый
- 1 сигнатурный мультиблок (Industrial Assembler)
- Слоты апгрейдов (speed / yield / energy)
- Позже: расширить до ~7 типов × до 5–7 тиров (паритет по глубине, не по копипасте)

### Phase 3 — Gear (`0.4.x`)
- Эл. кирка + модули (AOE, silk, fortune, vein)
- Эл. меч + модули
- Комплект брони + ранцы/модули
- Заточка / тиры рукояток (упрощённый аналог 5×N McTech)

### Phase 4 — Generators & Economy (`0.5.x`)
- Resource generators: 4 типа × 3–5 тиров, дорогой крафт, лимиты на чанк
- Trading Terminal / Vending (игроки + админ-шоп)
- Связка валюты с Core / серверными командами

### Phase 5 — Energy signature & logistics (`0.6.x`)
- Не клон 13 проводов: 1–2 «магистральных» кабеля / квант-линк
- Сигнатурный реактор или solar array как эндгейм
- Утилиты: voider, player detector, item/fluid/energy linker

### Phase 6 — AE cells & Bees (`0.7.x`)
- Авторские infinite / bulk cells под ключевые ресурсы пака
- Industrial bees (или интеграция + свои рамки/ульи)

### Phase 7 — Polish (`1.0`)
- Баланс, квестбук Industrial, RU/EN, перфоманс, серверные лимиты gens

## Архитектура кода

Модули регистрируются из `DeepWorldTech`; каждый столп — пакет:

```
net.deepworld.tech
├── DeepWorldTech
├── api          — TechModule, Age, Research API
├── registry     — DeferredRegisters
├── progress     — чертежи, research, ages
├── machines     — блоки, BE, мультиблоки
├── gear         — оружие, броня, модули
├── generators   — resource gens
├── economy      — торговля
├── energy       — сигнатурная энергетика
├── utility      — детекторы, войдеры, телепорты
├── storage      — AE-ячейки
└── bees         — пчёлы
```

Правило: **не дублировать** то, что уже закрывает пак на ранней/средней игре; Tech обязан быть **заметным и обязательным** на mid→end.

## Зависимости

| Мод | Отношение |
|-----|-----------|
| Forge 1.20.1 | required |
| deepworldcore | optional soft — auth/Bridge |
| AE2 | optional — cells (Phase 6) |
| Create / Mekanism | optional — рецепты/интеграции |

Пак всегда кладёт Tech + Core в `mods/`.

## Метрики «достаточно как McTech»

- Игрок **не может** пройти Industrial, игнорируя Tech после mid-game
- Есть авторское снаряжение с модулями
- Есть свой фарм ресурсов под контролем экономики
- Есть торговля на сервере без внешних плагинов-костылей
- Квестбук ведёт через Tech ages, а не только через чужие моды
