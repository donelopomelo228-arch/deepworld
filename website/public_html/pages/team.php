<?php
require_once __DIR__ . '/../config/bootstrap.php';
$pageTitle = 'Команда DeepWorld';
$pageDescription = 'Люди, которые создают и развивают проект DeepWorld';

$members = [
 ['username'=>'donelopomelo','name'=>'Даниил Челноков','role'=>'Основатель и ведущий разработчик','icon'=>'fa-code','initials'=>'ДЧ','bio'=>'Отвечает за архитектуру, backend, frontend, безопасность и развитие веб-платформы.','skills'=>['PHP','JavaScript','MySQL','Архитектура']],
 ['username'=>'SKAYDOs','name'=>'Никита','role'=>'Разработчик серверов','icon'=>'fa-server','initials'=>'SK','bio'=>'Разрабатывает серверную архитектуру, игровые системы и обеспечивает стабильную работу серверов.','skills'=>['Java','Серверы','MySQL','Администрирование']],
 ['username'=>'trinkie','name'=>'Евгений','role'=>'Разработчик серверов','icon'=>'fa-gears','initials'=>'T','bio'=>'Занимается настройкой, оптимизацией и развитием серверной части проекта.','skills'=>['Оптимизация','MySQL','Серверные системы']],
 ['username'=>'palatka','name'=>'Леонид','role'=>'Гейм-дизайнер','icon'=>'fa-gamepad','initials'=>'P','bio'=>'Проектирует игровые механики, квесты и отвечает за баланс игрового мира.','skills'=>['Game Design','Квесты','Баланс']]
];

try {
 $pdo = db();
 $names = array_column($members, 'username');
 $marks = implode(',', array_fill(0, count($names), '?'));
 $stmt = $pdo->prepare("SELECT username, avatar FROM users WHERE username IN ($marks)");
 $stmt->execute($names);
 $avatars = [];
 foreach ($stmt->fetchAll() as $row) {
   $value = trim((string)($row['avatar'] ?? ''));
   if ($value !== '') {
     if (!preg_match('~^https?://~i', $value)) {
       $value = '/uploads/avatars/' . basename($value);
     }
     $avatars[strtolower((string)$row['username'])] = $value;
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
<main class="dw-public-page">
  <section class="dw-public-hero">
    <div class="container dw-public-hero-inner">
      <span class="dw-section-kicker">Команда</span>
      <h1>Люди, которые создают DeepWorld</h1>
      <p>Разработка, серверная инфраструктура и игровой дизайн объединены одной целью — сделать качественный Minecraft-проект.</p>
    </div>
  </section>

  <div class="container dw-public-content">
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
            <?php if ($index === 0): ?><span class="dw-role-badge is-admin"><i class="fas fa-crown"></i> Lead Developer</span><?php endif; ?>
            <h2><?= e($member['username']) ?></h2>
            <p class="dw-team-name"><?= e($member['name']) ?></p>
            <h3><i class="fas <?= e($member['icon']) ?>"></i> <?= e($member['role']) ?></h3>
            <p><?= e($member['bio']) ?></p>
            <div class="dw-skill-list">
              <?php foreach ($member['skills'] as $skill): ?><span><?= e($skill) ?></span><?php endforeach; ?>
            </div>
          </div>
        </article>
      <?php endforeach; ?>
    </section>

    <section class="dw-cta-card">
      <div><span class="dw-section-kicker">Развитие проекта</span><h2>Команда будет расти</h2><p>По мере развития DeepWorld мы будем добавлять специалистов по Java, дизайну, контенту и поддержке игроков.</p></div>
      <a class="btn btn-primary" href="https://t.me/deepworldsite"><i class="fab fa-telegram"></i> Связаться</a>
    </section>
  </div>
</main>
<?php require_once app_path('includes/footer.php'); ?>
