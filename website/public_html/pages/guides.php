<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/bootstrap.php';
require_once app_path('includes/site_data.php');
$pageTitle = 'Гайды — DeepWorld';
$pageDescription = 'Инструкции для игроков DeepWorld: первый запуск, безопасность, скины и правила.';
$guides = deepworld_guides();
require_once app_path('includes/header.php');
?>
<main class="dw-public-page">
  <section class="dw-public-hero">
    <div class="container dw-public-hero-inner">
      <span class="dw-section-kicker">База знаний</span>
      <h1>Гайды для игроков</h1>
      <p>Пошаговые инструкции для быстрого старта и безопасной работы с аккаунтом DeepWorld.</p>
    </div>
  </section>
  <div class="container dw-public-content">
    <section class="dw-public-section">
      <div class="dw-search-box"><i class="fas fa-search"></i><input type="search" data-guide-search placeholder="Найти инструкцию…" aria-label="Поиск по гайдам"></div>
      <div class="dw-guide-grid">
        <?php foreach ($guides as $guide): ?>
        <article class="dw-guide-card" id="<?= e($guide['slug']) ?>" data-guide-card>
          <span class="dw-card-icon"><i class="fas <?= e($guide['icon']) ?>"></i></span>
          <h2><?= e($guide['title']) ?></h2>
          <p><?= e($guide['description']) ?></p>
          <ol class="dw-guide-steps">
            <?php foreach ($guide['steps'] as $step): ?><li><?= e($step) ?></li><?php endforeach; ?>
          </ol>
        </article>
        <?php endforeach; ?>
      </div>
    </section>
  </div>
</main>
<?php require_once app_path('includes/footer.php'); ?>
