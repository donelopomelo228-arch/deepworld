# Приоритеты платформы (актуально)

Фокус бета-волны:

1. **Сайт** — минимализм, живой мониторинг, диплики, донат (ЮKassa + spend)
2. **Industrial + DeepWorld Tech** — Tech `0.8.0-alpha` required в паке (фазы 0–7 beta)
3. **Лаунчер** — каталог alpha, диплики в UI, auth gate после E2E
4. **Локальный dedicated** — LuckPerms staff/shop, Bridge, heartbeat на сайт
5. **Прод** — только сайт (Timeweb). Игровой VPS — отдельный этап.

Живой чеклист: [`docs/LAUNCH_RUNBOOK.md`](docs/LAUNCH_RUNBOOK.md).

## Статус сейчас

| Задача | Статус |
|--------|--------|
| Tech-мод | ✅ `0.8.0-alpha` (фазы 0–7 beta), `required: true` в паке |
| Modrinth resolve Industrial | ✅ |
| CurseForge (FTB Chunks / LaserIO) | ⏳ нужен CF API key или ручные JAR (`industrial/manual_mods/`) |
| FTB Library/Teams/Quests | ✅ в dedicated |
| deepworldcore JAR | ✅ `0.3.0-alpha` |
| Dedicated bootstrap | ✅ локальный |
| LuckPerms staff + shop | ✅ YAML + `server/luckperms/apply-groups.sh` |
| Диплики (1₽=1) | ✅ UI + spend + история |
| Мониторинг на главной/в шапке | ✅ |
| Лаунчер Linux 1.1.0 | ✅ |
| Launcher auth на сервере | ⏳ `false` до E2E |
| Публичный VPS / DNS | ❌ вне scope (прод = только сайт) |

Документ оплаты: `website/docs/PAYMENTS_YOOKASSA.md`.
