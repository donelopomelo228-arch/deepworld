<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/bootstrap.php';
$pageTitle = 'Команда DeepWorld';
$pageDescription = 'Команда DeepWorld: разработка платформы, серверов и игрового дизайна.';

$members = [
    [
        'username' => 'donelopomelo',
        'name' => 'Даниил Челноков',
        'role' => 'Основатель · платформа и продукт',
        'icon' => 'fa-code',
        'initials' => 'ДЧ',
        'bio' => 'Архитектура сайта и лаунчера, безопасность аккаунтов, релизы и связка сервисов DeepWorld в единую экосистему.',
        'skills' => ['PHP', 'TypeScript', 'MySQL', 'Продукт'],
        'focus' => 'Сайт · Лаунчер · API',
    ],
    [
        'username' => 'SKAYDOs',
        'name' => 'Никита',
        'role' => 'Серверная инженерия',
        'icon' => 'fa-server',
        'initials' => 'SK',
        'bio' => 'Игровая инфраструктура, Java/Forge-сторона и стабильная работа миров под нагрузкой сообщества.',
        'skills' => ['Java', 'Forge', 'Инфра', 'Оптимизация'],
        'focus' => 'Серверы · Runtime',
    ],
    [
        'username' => 'trinkie',
        'name' => 'Евгений',
        'role' => 'Серверная разработка',
        'icon' => 'fa-gears',
        'initials' => 'T',
        'bio' => 'Настройка сборок, производительность и сопровождение серверной части — чтобы мир оставался живым после вайпа.',
        'skills' => ['Сборки', 'MySQL', 'Админ', 'Стабильность'],
        'focus' => 'Серверы · Ops',
    ],
    [
        'username' => 'palatka',
        'name' => 'Леонид',
        'role' => 'Гейм-дизайн',
        'icon' => 'fa-gamepad',
        'initials' => 'P',
        'bio' => 'Квесты, темп прогрессии и ощущение «мира с характером» — от первой ночи до поздней игры.',
        'skills' => ['Game Design', 'Квесты', 'Баланс', 'Нарратив'],
        'focus' => 'Прогрессия · Контент',
    ],
];

try {
    $pdo = db();
    $names = array_column($members, 'username');
    $marks = implode(',', array_fill(0, count($names), '?'));
    $stmt = $pdo->prepare("SELECT username, avatar FROM users WHERE username IN ($marks)");
    $stmt->execute($names);
    $avatars = [];
    foreach ($stmt->fetchAll() as $row) {
        $value = trim((string) ($row['avatar'] ?? ''));
        if ($value !== '') {
            if (!preg_match('~^https?://~i', $value)) {
                $value = '/uploads/avatars/' . basename($value);
            }
            $avatars[strtolower((string) $row['username'])] = $value;
        }
    }
    foreach ($members as &$member) {
        $member['avatar'] = $avatars[strtolower($member['username'])] ?? '';
    }
    unset($member);
} catch (Throwable $e) {
    error_log('Team avatars: ' . $e->getMessage());
}

require_once app_path('includes/header.php');
?>
<main class="dw-public-page dw-team-page">
  <section class="dw-public-hero">
    <div class="container dw-public-hero-inner">
      <p class="dw-brand-mark">DeepWorld</p>
      <h1>Команда за миром</h1>
      <p>Небольшая группа, которая собирает платформу, серверы и игровой опыт в один проект.</p>
    </div>
  </section>

  <div class="container dw-public-content">
    <section class="dw-team-intro">
      <p>Мы совмещаем разработку, инфраструктуру и дизайн так, чтобы игрок чувствовал цельный DeepWorld — от кнопки «Скачать лаунчер» до первой ночи на сервере.</p>
    </section>

    <section class="dw-team-grid">
      <?php foreach ($members as $index => $member): ?>
        <article class="dw-team-card <?= $index === 0 ? 'is-lead' : '' ?>">
          <div class="dw-team-avatar">
            <?php if (!empty($member['avatar'])): ?>
              <img src="<?= e($member['avatar']) ?>" alt="Аватар <?= e($member['username']) ?>" loading="lazy">
            <?php else: ?>
              <span><?= e($member['initials']) ?></span>
            <?php endif; ?>
          </div>
          <div class="dw-team-body">
            <?php if ($index === 0): ?><span class="dw-role-badge is-admin"><i class="fas fa-crown"></i> Lead</span><?php endif; ?>
            <p class="dw-team-focus"><?= e($member['focus']) ?></p>
            <h2><?= e($member['name']) ?></h2>
            <p class="dw-team-name">@<?= e($member['username']) ?></p>
            <h3><i class="fas <?= e($member['icon']) ?>"></i> <?= e($member['role']) ?></h3>
            <p><?= e($member['bio']) ?></p>
            <div class="dw-skill-list">
              <?php foreach ($member['skills'] as $skill): ?><span><?= e($skill) ?></span><?php endforeach; ?>
            </div>
          </div>
        </article>
      <?php endforeach; ?>
    </section>

    <section class="dw-public-section">
      <div class="dw-section-heading"><div><span class="dw-section-kicker">Роли</span><h2>Кого ищем дальше</h2></div></div>
      <div class="dw-public-grid dw-public-grid-3">
        <article class="dw-content-card"><span class="dw-card-icon"><i class="fas fa-paintbrush"></i></span><h3>Контент и арт</h3><p>Визуалы серверов, гайды и атмосфера страниц проекта.</p></article>
        <article class="dw-content-card"><span class="dw-card-icon"><i class="fas fa-headset"></i></span><h3>Поддержка игроков</h3><p>Модерация, помощь новичкам и обратная связь по сборкам.</p></article>
        <article class="dw-content-card"><span class="dw-card-icon"><i class="fas fa-flask"></i></span><h3>Тестирование</h3><p>Проверка обновлений сборок и подготовка новых серверов к релизу.</p></article>
      </div>
    </section>

    <section class="dw-cta-card">
      <div>
        <span class="dw-section-kicker">Связь</span>
        <h2>Хотите помочь проекту?</h2>
        <p>Напишите в Telegram — обсудим задачи по разработке, контенту или поддержке сообщества.</p>
      </div>
      <a class="btn btn-primary" href="https://t.me/deepworldsite" rel="noopener" target="_blank"><i class="fab fa-telegram"></i> Написать команде</a>
    </section>
  </div>
</main>
<?php require_once app_path('includes/footer.php'); ?>
