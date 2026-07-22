<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/bootstrap.php';
require_once app_path('includes/site_data.php');
$pageTitle = 'Частые вопросы — DeepWorld';
$pageDescription = 'Ответы на частые вопросы об аккаунте, лаунчере и игровых серверах DeepWorld.';
$faq = deepworld_faq();
require_once app_path('includes/header.php');
?>
<main class="dw-public-page">
  <section class="dw-public-hero">
    <div class="container dw-public-hero-inner">
      <span class="dw-section-kicker">Центр знаний</span>
      <h1>Частые вопросы</h1>
      <p>Короткие ответы о регистрации, лаунчере, скинах, безопасности и запуске игровых серверов.</p>
    </div>
  </section>
  <div class="container dw-public-content">
    <section class="dw-public-section">
      <div class="dw-faq-list">
        <?php foreach ($faq as $index => $item): ?>
        <article class="dw-faq-item<?= $index === 0 ? ' is-open' : '' ?>">
          <button class="dw-faq-question" type="button" aria-expanded="<?= $index === 0 ? 'true' : 'false' ?>">
            <span><?= e($item['question']) ?></span><i class="fas fa-chevron-down"></i>
          </button>
          <div class="dw-faq-answer"><div><p><?= e($item['answer']) ?></p></div></div>
        </article>
        <?php endforeach; ?>
      </div>
    </section>
    <section class="dw-cta-card">
      <div><span class="dw-section-kicker">Нужна помощь?</span><h2>Не нашли подходящий ответ</h2><p>Откройте страницу поддержки и выберите удобный официальный канал связи.</p></div>
      <a class="btn btn-primary" href="/pages/support.php"><i class="fas fa-headset"></i> Поддержка</a>
    </section>
  </div>
</main>
<?php require_once app_path('includes/footer.php'); ?>
