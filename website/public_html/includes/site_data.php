<?php
declare(strict_types=1);

/**
 * Контентные данные DeepWorld.
 * Вынесены отдельно, чтобы публичные страницы не дублировали массивы.
 */

function deepworld_servers_fallback(): array
{
    return [
        [
            'id' => 1,
            'name' => 'DeepWorld Industrial',
            'slug' => 'industrial',
            'tagline' => 'От первой кирки до завода, который работает без вас',
            'description' => 'Технологический сервер DeepWorld: автоматизация, энергия и логистика в одном ритме с квестовой прогрессией.',
            'full_description' => "DeepWorld Industrial — техническое сердце проекта. Клиент ставится только через официальный лаунчер: Java, Forge и моды подтягиваются сами.

Вы начинаете с ручной переработки и простых механизмов Create, затем связываете энергию Mekanism, цифровой склад AE2 и авторские рецепты в единую цепочку. Квесты FTB задают темп: не «фарми всё подряд», а осознанный путь от мастерской до промышленного комплекса.

Карта большая, PvP — по согласию, вайпы контролируемые. Цель сервера — дать ощущение настоящей фабрики в живом мире, а не бесконечный хаос модов.",
            'ip_address' => '127.0.0.1',
            'port' => 25565,
            'status' => 'development',
            'player_count' => 0,
            'max_players' => 80,
            'version' => '1.20.1',
            'loader' => 'Forge',
            'loader_version' => '47.4.10',
            'modpack_version' => '0.1.0-alpha',
            'category' => 'Технологии',
            'mod_count' => 179,
            'ram_min' => 4,
            'ram_recommended' => 6,
            'difficulty' => 'Средняя',
            'pvp_mode' => 'По согласию',
            'map_size' => '20 000 × 20 000',
            'wipe_date' => null,
            'launcher_required' => true,
            'is_featured' => true,
            'icon' => 'fa-gears',
            'features' => ['Автоматизация Create + Mekanism', 'Цифровое хранение AE2', 'Квестовая прогрессия FTB', 'Официальный лаунчер'],
            'key_mods' => ['Create', 'Applied Energistics 2', 'Mekanism', 'Modern Industrialization', 'Sophisticated Storage', 'FTB Quests', 'Farmer’s Delight', 'YUNG’s Better Structures'],
            'progression_steps' => [
                'Закрепитесь на карте, освойте базовую переработку и первые механизмы Create.',
                'Постройте энергосистему и автоматические линии, подключите удобное хранение.',
                'Свяжите моды через авторские рецепты и закройте ключевые квестовые ветки.',
                'Масштабируйте производство: логистика, энергия и совместные проекты с соседями.',
            ],
            'sort_order' => 10,
        ],
        [
            'id' => 2,
            'name' => 'DeepWorld Arcane',
            'slug' => 'arcane',
            'tagline' => 'Магия как путь: школы, ритуалы и опасные измерения',
            'description' => 'Магико-приключенческий сервер DeepWorld с несколькими школами силы, данжами и боссами.',
            'full_description' => "DeepWorld Arcane — второе лицо вселенной. Здесь важны исследование, ритуалы и выбор школы магии, а не только добыча блоков.

Игрок открывает заклинания и артефакты, спускается в усиленные структуры и готовится к боссам, которые требуют подготовки группы. Измерения и данжи дают ощущение «мира за горизонтом», а квесты связывают магию с историей сервера.

Arcane пока в концепте: мы собираем баланс школ и набор измерений так, чтобы магия чувствовалась сильной, но не ломала совместную игру. Клиент будет доступен только через лаунчер DeepWorld.",
            'ip_address' => 'arcane.deepworld.site',
            'port' => 25565,
            'status' => 'development',
            'player_count' => 0,
            'max_players' => 70,
            'version' => '1.20.1',
            'loader' => 'Forge',
            'loader_version' => '47.x',
            'modpack_version' => 'Концепт',
            'category' => 'Магия',
            'mod_count' => 0,
            'ram_min' => 6,
            'ram_recommended' => 10,
            'difficulty' => 'Средняя',
            'pvp_mode' => 'Ограничено',
            'map_size' => '16 000 × 16 000',
            'wipe_date' => null,
            'launcher_required' => true,
            'is_featured' => true,
            'icon' => 'fa-wand-sparkles',
            'features' => ['Несколько школ магии', 'Боссы и данжи', 'Исследование измерений', 'Совместные рейды'],
            'key_mods' => ['Ars Nouveau', 'Botania', 'Occultism', 'Iron’s Spells ’n Spellbooks', 'The Twilight Forest', 'Apotheosis', 'Artifacts', 'FTB Quests'],
            'progression_steps' => [
                'Выберите школу и создайте первые фокусы, жезлы или ритуальные инструменты.',
                'Исследуйте структуры мира и соберите редкие компоненты для усиления магии.',
                'Откройте измерения и победите ключевых боссов вместе с другими игроками.',
                'Соберите легендарные артефакты и свяжите несколько школ в уникальный стиль игры.',
            ],
            'sort_order' => 20,
        ],
    ];
}

/** @return string[] */
function deepworld_parse_list(mixed $value): array
{
    if (is_array($value)) {
        return array_values(array_filter(array_map(static fn($item): string => trim((string) $item), $value)));
    }
    $text = trim((string) $value);
    if ($text === '') {
        return [];
    }
    if (($text[0] ?? '') === '[') {
        $decoded = json_decode($text, true);
        if (is_array($decoded)) {
            return deepworld_parse_list($decoded);
        }
    }
    return array_values(array_filter(array_map('trim', preg_split('/[\r\n]+|\s*;\s*/u', $text) ?: [])));
}

function deepworld_server_icon(string $category): string
{
    $category = mb_strtolower($category);
    return match (true) {
        str_contains($category, 'тех') => 'fa-gears',
        str_contains($category, 'маг') => 'fa-wand-sparkles',
        str_contains($category, 'rpg'), str_contains($category, 'исслед') => 'fa-compass',
        str_contains($category, 'покемон') => 'fa-circle-dot',
        default => 'fa-cubes',
    };
}

/** Активные направления проекта (не vanilla survival/creative/minigames). */
function deepworld_project_server_slugs(): array
{
    return ['industrial', 'arcane'];
}

/**
 * Старые имена/slug с сайта → актуальный slug.
 * @return array{slug:?string,retire:bool}
 */
function deepworld_resolve_legacy_server(string $slug, string $name): array
{
    $slug = strtolower(trim($slug));
    $name = trim($name);
    $retireSlugs = ['minigames', 'frontier', 'events'];
    $retireNames = ['Мини-игры', 'DeepWorld Events', 'DeepWorld Frontier'];
    if (in_array($slug, $retireSlugs, true) || in_array($name, $retireNames, true)) {
        return ['slug' => null, 'retire' => true];
    }

    $map = [
        'survival' => 'industrial',
        'industrial' => 'industrial',
        'creative' => 'arcane',
        'arcana' => 'arcane',
        'arcane' => 'arcane',
    ];
    $nameMap = [
        'Основной мир' => 'industrial',
        'DeepWorld Survival' => 'industrial',
        'DeepWorld Industrial' => 'industrial',
        'Творческий мир' => 'arcane',
        'DeepWorld Arcana' => 'arcane',
        'DeepWorld Arcane' => 'arcane',
        'DeepWorld Adventure' => 'arcane',
    ];

    if (isset($map[$slug])) {
        return ['slug' => $map[$slug], 'retire' => false];
    }
    if (isset($nameMap[$name])) {
        return ['slug' => $nameMap[$name], 'retire' => false];
    }
    return ['slug' => $slug !== '' ? $slug : null, 'retire' => false];
}

/** Подставляет маркетинговые поля Industrial/Arcane, сохраняя id и онлайн из БД. */
function deepworld_apply_project_server_template(array $row): ?array
{
    $resolved = deepworld_resolve_legacy_server((string) ($row['slug'] ?? ''), (string) ($row['name'] ?? ''));
    if ($resolved['retire'] || $resolved['slug'] === null) {
        return null;
    }
    if (!in_array($resolved['slug'], deepworld_project_server_slugs(), true)) {
        return null;
    }

    $fallbackBySlug = [];
    foreach (deepworld_servers_fallback() as $item) {
        $fallbackBySlug[(string) $item['slug']] = $item;
    }
    $template = $fallbackBySlug[$resolved['slug']] ?? null;
    if (!$template) {
        return null;
    }

    $runtimeKeys = [
        'id', 'status', 'player_count', 'max_players', 'ip_address', 'port',
        'monitor_enabled', 'monitor_token', 'monitor_status', 'monitor_message',
        'last_heartbeat_at', 'tps', 'mspt', 'latency_ms', 'memory_used_mb',
        'memory_max_mb', 'uptime_seconds', 'loaded_chunks', 'motd', 'player_list',
        'image_url', 'bridge_token', 'bridge_enabled',
    ];
    $merged = $template;
    foreach ($runtimeKeys as $key) {
        if (array_key_exists($key, $row) && $row[$key] !== null && $row[$key] !== '') {
            $merged[$key] = $row[$key];
        }
    }
    $merged['slug'] = $resolved['slug'];
    return $merged;
}

function deepworld_mods(): array
{
    return [
        ['name' => 'Sodium', 'category' => 'Оптимизация', 'description' => 'Повышает производительность клиента и стабильность частоты кадров.', 'required' => true, 'icon' => 'fa-gauge-high'],
        ['name' => 'Lithium', 'category' => 'Оптимизация', 'description' => 'Оптимизирует игровые вычисления без изменения механик.', 'required' => true, 'icon' => 'fa-microchip'],
        ['name' => 'Iris Shaders', 'category' => 'Графика', 'description' => 'Добавляет поддержку шейдеров и совместим с Sodium.', 'required' => false, 'icon' => 'fa-sun'],
        ['name' => 'JourneyMap', 'category' => 'Навигация', 'description' => 'Удобная карта мира, точки интереса и навигация.', 'required' => true, 'icon' => 'fa-map-location-dot'],
        ['name' => 'EMI', 'category' => 'Интерфейс', 'description' => 'Просмотр рецептов и предметов игровой сборки.', 'required' => true, 'icon' => 'fa-book-open'],
        ['name' => 'Voice Chat', 'category' => 'Общение', 'description' => 'Голосовое общение с игроками поблизости.', 'required' => false, 'icon' => 'fa-microphone'],
    ];
}

function deepworld_guides(): array
{
    return [
        ['slug' => 'first-start', 'title' => 'Первый запуск', 'description' => 'Регистрация, установка лаунчера и первый вход на сервер.', 'icon' => 'fa-rocket', 'steps' => ['Создайте аккаунт DeepWorld.', 'Скачайте официальный лаунчер.', 'Войдите под данными сайта.', 'Выберите сервер в каталоге и нажмите «Играть».']],
        ['slug' => 'security', 'title' => 'Безопасность аккаунта', 'description' => 'Как защитить аккаунт и управлять активными сессиями.', 'icon' => 'fa-shield-halved', 'steps' => ['Используйте уникальный пароль.', 'Не передавайте данные аккаунта другим людям.', 'Проверяйте активные сессии в настройках.', 'Завершайте незнакомые подключения.']],
        ['slug' => 'skin', 'title' => 'Скин и аватар', 'description' => 'Настройка внешнего вида игрового профиля.', 'icon' => 'fa-shirt', 'steps' => ['Откройте настройки аккаунта.', 'Выберите PNG-файл скина стандартного формата.', 'Загрузите аватар профиля.', 'Проверьте результат в личном кабинете.']],
        ['slug' => 'server-rules', 'title' => 'Правила сервера', 'description' => 'Честная игра, приваты, чат, донат и наказания.', 'icon' => 'fa-scale-balanced', 'steps' => ['Не гриферьте чужие базы и механизмы.', 'Читы и X-Ray запрещены.', 'Донат не выше правил.', 'Баги и дюпы — только в поддержку.', 'Апелляции через официальные каналы.']],
    ];
}

function deepworld_faq(): array
{
    return [
        ['question' => 'Какие серверы сейчас есть?', 'answer' => 'В каталоге на сайте и в лаунчере — актуальный список модовых серверов DeepWorld. Клиент каждого сервера ставится через лаунчер.'],
        ['question' => 'Нужно ли скачивать модпак отдельно?', 'answer' => 'Нет. В лаунчере вы выбираете сервер — нужный клиент скачивается и обновляется автоматически.'],
        ['question' => 'Нужна ли лицензия Minecraft?', 'answer' => 'Формат авторизации будет окончательно опубликован перед открытием. Следите за официальными новостями DeepWorld.'],
        ['question' => 'Где скачать лаунчер?', 'answer' => 'Только на официальной странице лаунчера deepworld.site. Сторонние сборки не поддерживаются.'],
        ['question' => 'Можно ли изменить игровой ник?', 'answer' => 'Игровой ник является идентификатором аккаунта. Безопасное переименование появится позже.'],
        ['question' => 'Как загрузить скин?', 'answer' => 'Авторизуйтесь, откройте настройки аккаунта и используйте раздел внешнего вида. Поддерживается стандартный PNG Minecraft.'],
        ['question' => 'Что делать, если не получается войти?', 'answer' => 'Проверьте раскладку, логин и пароль. Затем восстановление пароля или поддержка.'],
        ['question' => 'Как связаться с администрацией?', 'answer' => 'Официальные сообщества Telegram, VK или Discord — ссылки внизу сайта и на странице поддержки.'],
    ];
}
