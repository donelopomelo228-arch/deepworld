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
            'tagline' => 'Автоматизация, энергетика и масштабные производственные цепочки',
            'description' => 'Техническая сборка для игроков, которым нравится превращать ручную добычу в полностью автоматизированное производство.',
            'full_description' => "DeepWorld Industrial — технологическое направление проекта, построенное вокруг постепенного перехода от простых механизмов к крупным автоматизированным комплексам. Игрок начинает с базовой переработки ресурсов, развивает энергосистему, настраивает логистику и со временем создаёт собственную промышленную инфраструктуру.

Сборка делает упор не на бесконечный гринд, а на понятную прогрессию, авторские цепочки заданий и взаимосвязь модификаций. Рецепты и баланс будут адаптированы под общий темп сервера, чтобы разные технические системы дополняли друг друга.",
            'ip_address' => 'industrial.deepworld.site',
            'port' => 25565,
            'status' => 'development',
            'player_count' => 0,
            'max_players' => 80,
            'version' => '1.21.1',
            'loader' => 'NeoForge',
            'loader_version' => '21.1.x',
            'modpack_version' => '0.1 Preview',
            'category' => 'Технологии',
            'mod_count' => 145,
            'ram_min' => 6,
            'ram_recommended' => 8,
            'difficulty' => 'Средняя',
            'pvp_mode' => 'По согласию',
            'map_size' => '20 000 × 20 000',
            'wipe_date' => null,
            'launcher_required' => true,
            'is_featured' => true,
            'icon' => 'fa-gears',
            'features' => ['Автоматизация', 'Авторские рецепты', 'Квестовая прогрессия'],
            'key_mods' => ['Create', 'Applied Energistics 2', 'Mekanism', 'Modern Industrialization', 'Sophisticated Storage', 'FTB Quests', 'Farmer’s Delight', 'YUNG’s Better Structures'],
            'progression_steps' => [
                'Освойте базовую переработку ресурсов и первые источники энергии.',
                'Постройте автоматические производственные линии и систему хранения.',
                'Объедините механизмы разных модов через авторские рецепты и квесты.',
                'Создайте высокоуровневое производство и масштабную энергосеть.',
            ],
            'sort_order' => 10,
        ],
        [
            'id' => 2,
            'name' => 'DeepWorld Arcana',
            'slug' => 'arcana',
            'tagline' => 'Магические школы, древние измерения и исследование запретных знаний',
            'description' => 'Магико-приключенческая сборка с ритуалами, артефактами, боссами и несколькими путями развития персонажа.',
            'full_description' => "DeepWorld Arcana объединяет магические модификации в единое приключение. Вместо набора несвязанных книг игрок получает последовательную историю: изучает основы волшебства, выбирает направление, открывает древние измерения и готовится к сражениям с усиленными противниками.

Каждая школа магии сохраняет свою индивидуальность, но является частью общей прогрессии. Исследование мира, поиск редких компонентов и совместное прохождение подземелий будут так же важны, как развитие собственной базы.",
            'ip_address' => 'arcana.deepworld.site',
            'port' => 25565,
            'status' => 'planned',
            'player_count' => 0,
            'max_players' => 70,
            'version' => '1.20.1',
            'loader' => 'Forge',
            'loader_version' => '47.x',
            'modpack_version' => 'Концепт',
            'category' => 'Магия',
            'mod_count' => 185,
            'ram_min' => 6,
            'ram_recommended' => 10,
            'difficulty' => 'Средняя',
            'pvp_mode' => 'Ограничено',
            'map_size' => '16 000 × 16 000',
            'wipe_date' => null,
            'launcher_required' => true,
            'is_featured' => true,
            'icon' => 'fa-wand-sparkles',
            'features' => ['Магические школы', 'Боссы и данжи', 'Исследование измерений'],
            'key_mods' => ['Ars Nouveau', 'Botania', 'Occultism', 'Iron’s Spells ’n Spellbooks', 'The Twilight Forest', 'Apotheosis', 'Artifacts', 'FTB Quests'],
            'progression_steps' => [
                'Выберите первую магическую школу и создайте базовые инструменты.',
                'Исследуйте структуры мира и соберите редкие компоненты для ритуалов.',
                'Откройте дополнительные измерения и победите ключевых боссов.',
                'Объедините несколько направлений магии и создайте легендарные артефакты.',
            ],
            'sort_order' => 20,
        ],
        [
            'id' => 3,
            'name' => 'DeepWorld Frontier',
            'slug' => 'frontier',
            'tagline' => 'Выживание в изменённом мире с квестами, поселениями и опасными экспедициями',
            'description' => 'Исследовательская RPG-сборка, где развитие строится вокруг путешествий, улучшения снаряжения и совместного освоения мира.',
            'full_description' => "DeepWorld Frontier превращает привычное выживание в длительную экспедицию. Новая генерация мира, разнообразные биомы, развитые поселения и большие подземелья создают пространство, в котором маршрут и подготовка имеют значение.

Игроки смогут выполнять задания, собирать коллекции, развивать поселения и постепенно открывать более опасные регионы. Сборка рассчитана как на одиночное развитие, так и на команды, которые хотят вместе исследовать мир и строить собственную историю.",
            'ip_address' => 'frontier.deepworld.site',
            'port' => 25565,
            'status' => 'planned',
            'player_count' => 0,
            'max_players' => 90,
            'version' => '1.20.1',
            'loader' => 'NeoForge',
            'loader_version' => '47.x',
            'modpack_version' => 'Концепт',
            'category' => 'RPG и исследования',
            'mod_count' => 170,
            'ram_min' => 6,
            'ram_recommended' => 8,
            'difficulty' => 'Повышенная',
            'pvp_mode' => 'Опционально',
            'map_size' => '24 000 × 24 000',
            'wipe_date' => null,
            'launcher_required' => true,
            'is_featured' => false,
            'icon' => 'fa-compass',
            'features' => ['Новая генерация', 'Поселения', 'Квесты и экспедиции'],
            'key_mods' => ['Terralith', 'Alex’s Mobs', 'When Dungeons Arise', 'MineColonies', 'Better Combat', 'Artifacts', 'Waystones', 'FTB Quests'],
            'progression_steps' => [
                'Подготовьте стартовую базу и исследуйте ближайшие поселения.',
                'Соберите экипировку для дальних путешествий и больших подземелий.',
                'Развивайте собственное поселение и торговые связи с игроками.',
                'Откройте самые опасные территории и завершите сезонную цепочку заданий.',
            ],
            'sort_order' => 30,
        ],
    ];
}

/** @return string[] */
function deepworld_parse_list(mixed $value): array
{
    if (is_array($value)) {
        return array_values(array_filter(array_map(static fn($item): string => trim((string)$item), $value)));
    }
    $text = trim((string)$value);
    if ($text === '') return [];
    if (($text[0] ?? '') === '[') {
        $decoded = json_decode($text, true);
        if (is_array($decoded)) return deepworld_parse_list($decoded);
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
        ['slug' => 'first-start', 'title' => 'Первый запуск', 'description' => 'Регистрация, установка лаунчера и первый вход на сервер.', 'icon' => 'fa-rocket', 'steps' => ['Создайте аккаунт DeepWorld.', 'Скачайте официальный лаунчер.', 'Войдите под данными сайта.', 'Выберите доступный сервер и нажмите «Играть».']],
        ['slug' => 'security', 'title' => 'Безопасность аккаунта', 'description' => 'Как защитить аккаунт и управлять активными сессиями.', 'icon' => 'fa-shield-halved', 'steps' => ['Используйте уникальный пароль.', 'Не передавайте данные аккаунта другим людям.', 'Проверяйте активные сессии в настройках.', 'Завершайте незнакомые подключения.']],
        ['slug' => 'skin', 'title' => 'Скин и аватар', 'description' => 'Настройка внешнего вида игрового профиля.', 'icon' => 'fa-shirt', 'steps' => ['Откройте настройки аккаунта.', 'Выберите PNG-файл скина стандартного формата.', 'Загрузите аватар профиля.', 'Проверьте результат в личном кабинете.']],
        ['slug' => 'server-rules', 'title' => 'Правила сервера', 'description' => 'Основные нормы общения и честной игры.', 'icon' => 'fa-scale-balanced', 'steps' => ['Уважайте других игроков.', 'Не используйте запрещённые модификации.', 'Не злоупотребляйте ошибками проекта.', 'Следуйте указаниям администрации.']],
    ];
}

function deepworld_faq(): array
{
    return [
        ['question' => 'Когда откроются игровые серверы?', 'answer' => 'Проект развивается поэтапно. Актуальный статус каждого режима публикуется на странице серверов и в новостях проекта.'],
        ['question' => 'Нужна ли лицензия Minecraft?', 'answer' => 'Формат авторизации будет окончательно опубликован перед запуском лаунчера. Следите за официальными новостями DeepWorld.'],
        ['question' => 'Где скачать лаунчер?', 'answer' => 'Только на официальной странице лаунчера. Если публичная версия ещё не выпущена, кнопка скачивания будет недоступна.'],
        ['question' => 'Можно ли изменить игровой ник?', 'answer' => 'Игровой ник является идентификатором аккаунта. Возможность безопасного переименования появится позже вместе с синхронизацией серверов.'],
        ['question' => 'Как загрузить скин?', 'answer' => 'Авторизуйтесь, откройте настройки аккаунта и используйте раздел внешнего вида. Поддерживается стандартный PNG-формат Minecraft.'],
        ['question' => 'Что делать, если не получается войти?', 'answer' => 'Проверьте раскладку клавиатуры, email или ник и пароль. Затем попробуйте восстановление пароля или обратитесь в поддержку.'],
        ['question' => 'Как связаться с администрацией?', 'answer' => 'Используйте официальные сообщества Telegram, VK или Discord, ссылки на которые размещены внизу сайта и на странице поддержки.'],
        ['question' => 'Где узнать о технических работах?', 'answer' => 'Статусы серверов отображаются на странице «Серверы». Важные работы также публикуются в новостях.'],
    ];
}
