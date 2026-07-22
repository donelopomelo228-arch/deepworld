<?php
require_once __DIR__ . '/../config/bootstrap.php';
$pageTitle = 'О проекте DeepWorld';
$pageDescription = 'История, миссия и планы Minecraft-проекта DeepWorld';
require_once app_path('includes/header.php');
?>
<main class="dw-public-page">
  <section class="dw-public-hero">
    <div class="container dw-public-hero-inner">
      <span class="dw-section-kicker">О проекте</span>
      <h1>Создаём мир, в который хочется возвращаться</h1>
      <p>DeepWorld — развивающийся Minecraft-проект с собственным сайтом, личным кабинетом, лаунчером и уникальной игровой вселенной.</p>
      <div class="dw-public-actions">
        <a class="btn btn-primary" href="/pages/servers.php"><i class="fas fa-server"></i> Наши серверы</a>
        <a class="btn btn-outline" href="/pages/team.php"><i class="fas fa-users"></i> Команда</a>
      </div>
    </div>
  </section>

  <div class="container dw-public-content">
    <section class="dw-public-grid dw-public-grid-2" id="idea">
      <article class="dw-content-card">
        <span class="dw-card-icon"><i class="fas fa-bullseye"></i></span>
        <h2>Наша миссия</h2>
        <p>Создать целостную игровую вселенную, где техническая стабильность, интересные механики и дружелюбное сообщество одинаково важны.</p>
      </article>
      <article class="dw-content-card">
        <span class="dw-card-icon"><i class="fas fa-eye"></i></span>
        <h2>Наше видение</h2>
        <p>Развивать DeepWorld как полноценную платформу: серверы, сайт, лаунчер, магазин, новости и сервисы для игроков в одном месте.</p>
      </article>
    </section>

    <section class="dw-public-section">
      <div class="dw-section-heading">
        <div><span class="dw-section-kicker">История</span><h2>Этапы развития</h2></div>
      </div>
      <div class="dw-timeline">
        <article class="dw-timeline-item"><span class="dw-timeline-marker"></span><div><time>Январь 2026</time><h3>Старт разработки</h3><p>Сформирована концепция проекта, началось проектирование сайта и будущей серверной инфраструктуры.</p></div></article>
        <article class="dw-timeline-item"><span class="dw-timeline-marker"></span><div><time>Февраль 2026</time><h3>Веб-платформа</h3><p>Созданы регистрация, авторизация, личный кабинет, административные инструменты и основа API.</p></div></article>
        <article class="dw-timeline-item"><span class="dw-timeline-marker"></span><div><time>Текущий этап</time><h3>Стабилизация и единый дизайн</h3><p>Мы последовательно улучшаем архитектуру, безопасность, интерфейс и готовим интеграцию с Minecraft-серверами.</p></div></article>
        <article class="dw-timeline-item"><span class="dw-timeline-marker"></span><div><time>Следующий этап</time><h3>Игровая экосистема</h3><p>Лаунчер, магазин, игровые профили, донат, новости, мониторинг серверов и интеграция с Discord.</p></div></article>
      </div>
    </section>

    <section class="dw-public-section">
      <div class="dw-section-heading"><div><span class="dw-section-kicker">Основа проекта</span><h2>Что уже есть</h2></div></div>
      <div class="dw-public-grid dw-public-grid-3">
        <article class="dw-content-card"><span class="dw-card-icon"><i class="fas fa-user-shield"></i></span><h3>Аккаунты игроков</h3><p>Регистрация, вход, настройки профиля, безопасность и управление активными сессиями.</p></article>
        <article class="dw-content-card"><span class="dw-card-icon"><i class="fas fa-code"></i></span><h3>Собственный код</h3><p>PHP, JavaScript и MySQL без тяжёлой CMS, с постепенным развитием единого ядра.</p></article>
        <article class="dw-content-card"><span class="dw-card-icon"><i class="fas fa-mobile-alt"></i></span><h3>Адаптивный интерфейс</h3><p>Единая дизайн-система для компьютеров, планшетов и мобильных устройств.</p></article>
      </div>
    </section>
  </div>
</main>
<?php require_once app_path('includes/footer.php'); ?>
