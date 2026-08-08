# DeepWorld Tech

Собственный индустриальный мод DeepWorld для **Minecraft 1.20.1 / Forge 47.4.10**.  
Полный ответ McSkill **McTech**: машины, снаряжение, генераторы, экономика, прогрессия — не только «клей».

Подробный план: [`TECH_ROADMAP.md`](TECH_ROADMAP.md).

## Scope (всё)

1. **Progress** — чертежи, возрасты, research, гейты + KubeJS/квесты  
2. **Machines** — переработка, мультиблоки, апгрейды  
3. **Gear** — эл. кирки / мечи / броня + модули  
4. **Generators** — пассивные генераторы ресурсов  
5. **Economy** — торговые автоматы ↔ Core  
6. **Energy** — сигнатурная энергетика (не клон всех кабелей)  
7. **Utility** — детекторы, войдеры, телепорты  
8. **Storage** — авторские AE-ячейки  
9. **Bees** — промышленные пчёлы  

Публичный стек пака (Create / Mekanism / AE2 / …) остаётся для mid-game; Tech обязателен mid→end.

## Статус (`0.8.0-alpha`)

- Возрасты игрока, чертежи/ключи, Research Bench и проверка 3×3 Assembly Frame.
- Tier 1–3 beta-машины: crusher, washer, smelter, alloyer, assembler и Industrial Assembler.
- Электроинструменты/броня, модули, генераторы, терминалы, энергетика, утилиты, bulk cells и industrial hive.
- Модели-заглушки используют ванильный iron block / iron ingot до поставки фирменных текстур.

## Сборка

Java 17 + Gradle Wrapper (Forge MDK 1.20.1):

```bash
cd tech
./gradlew clean build
```

JAR → `build/libs/deepworldtech-0.8.0-alpha.jar` → `mods/` клиента и сервера Industrial.

## Пак

`industrial/mods.json` → `local_mods.deepworldtech`.  
Рядом всегда `deepworldcore` (auth/Bridge).
