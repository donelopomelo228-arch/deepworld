<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/bootstrap.php';
$pageTitle = 'Карта мира — DeepWorld';
$pageDescription = 'Интерактивная карта игрового мира DeepWorld.';
require_once app_path('includes/header.php');
?>
<main class="dw-public-page">
  <section class="dw-public-hero">
    <div class="container dw-public-hero-inner">
      <span class="dw-section-kicker">Навигация</span>
      <h1>Карта мира</h1>
      <p>После запуска сервера здесь появится интерактивная карта с поселениями, важными локациями и игровыми событиями.</p>
    </div>
  </section>
  <div class="container dw-public-content">
    <section class="dw-map-frame">
      <div class="dw-map-grid"></div>
      <div class="dw-map-message">
        <i class="fas fa-map-location-dot"></i>
        <h2>Карта готовится к подключению</h2>
        <p>Раздел уже встроен в сайт. Когда серверная карта будет опубликована, она откроется здесь без изменения навигации.</p>
        <div class="dw-public-actions"><a class="btn btn-primary" href="/pages/servers.php"><i class="fas fa-server"></i> Статус серверов</a><a class="btn btn-outline" href="/pages/news.php"><i class="fas fa-newspaper"></i> Новости</a></div>
      </div>
    </section>
    <section class="dw-public-grid dw-public-grid-3">
      <article class="dw-content-card"><span class="dw-card-icon"><i class="fas fa-location-dot"></i></span><h3>Точки интереса</h3><p>Города, порталы, подземелья и общественные постройки.</p></article>
      <article class="dw-content-card"><span class="dw-card-icon"><i class="fas fa-layer-group"></i></span><h3>Несколько измерений</h3><p>Переключение между основным миром и доступными измерениями.</p></article>
      <article class="dw-content-card"><span class="dw-card-icon"><i class="fas fa-users-viewfinder"></i></span><h3>Игровые события</h3><p>Отображение активных зон и временных мероприятий проекта.</p></article>
    </section>
  </div>
</main>
<?php require_once app_path('includes/footer.php'); ?>
