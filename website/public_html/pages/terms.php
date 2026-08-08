<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/bootstrap.php';
$pageTitle = 'Условия использования — DeepWorld';
$pageDescription = 'Условия использования сайта, лаунчера, игровых сервисов и магазина цифровых услуг DeepWorld.';
require_once app_path('includes/header.php');

$items = [
    ['Использование сервиса', 'Пользователь обязуется соблюдать правила проекта, не нарушать работу сайта и не использовать сервисы в противоправных целях.'],
    ['Аккаунт', 'Пользователь отвечает за сохранность данных входа и действия, совершённые с его аккаунта. Администрация вправе ограничить доступ при подозрительной активности.'],
    ['Платные цифровые услуги', 'Магазин DeepWorld продаёт цифровые привилегии сервера и пополнение баланса кабинета. Условия покупки, цены, способ получения заказа и возврата описаны в публичной оферте. Оплата означает согласие с офертой.'],
    ['Доступность', 'Проект развивается. Отдельные функции могут изменяться, временно отключаться или работать в тестовом режиме; оплаченные услуги выдаются в порядке оферты.'],
    ['Интеллектуальные права', 'Материалы DeepWorld нельзя распространять как официальные или использовать в коммерческих целях без разрешения правообладателя. Проект не связан с Mojang / Microsoft.'],
    ['Ответственность', 'Команда принимает разумные меры для стабильности и безопасности, но не гарантирует абсолютную бесперебойность сервисов.'],
];
?>
<main class="dw-public-page">
  <section class="dw-public-hero">
    <div class="container dw-public-hero-inner">
      <span class="dw-section-kicker">Юридическая информация</span>
      <h1>Условия использования</h1>
      <p>Основные правила использования сайта, аккаунта, лаунчера, игровых сервисов и магазина.</p>
    </div>
  </section>
  <div class="container dw-public-content">
    <section class="dw-public-grid dw-public-grid-2">
      <?php foreach ($items as $i => $item): ?>
        <article class="dw-content-card">
          <span class="dw-section-kicker">Раздел <?= $i + 1 ?></span>
          <h2><?= e($item[0]) ?></h2>
          <p><?= e($item[1]) ?></p>
        </article>
      <?php endforeach; ?>
    </section>
    <div class="dw-legal-nav">
      <a href="/pages/rules.php">Правила</a>
      <a class="active" href="/pages/terms.php">Условия</a>
      <a href="/pages/offer.php">Оферта</a>
      <a href="/pages/privacy.php">Конфиденциальность</a>
    </div>
  </div>
</main>
<?php require_once app_path('includes/footer.php'); ?>
