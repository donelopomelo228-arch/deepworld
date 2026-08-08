<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/bootstrap.php';
$pageTitle = 'О проекте DeepWorld';
$pageDescription = 'Миссия, история и планы Minecraft-проекта DeepWorld: лаунчер, модовые серверы и единый аккаунт.';
require_once app_path('includes/header.php');
?>
<main class="dw-public-page dw-about-page">
  <section class="dw-public-hero">
    <div class="container dw-public-hero-inner">
      <p class="dw-brand-mark">DeepWorld</p>
      <h1>Мир, в который хочется возвращаться</h1>
      <p>Собственный лаунчер, авторские сборки и единый аккаунт — одна экосистема вокруг Minecraft.</p>
      <div class="dw-public-actions">
        <a class="btn btn-primary" href="/pages/servers.php"><i class="fas fa-server"></i> Серверы</a>
        <a class="btn btn-outline" href="/pages/team.php"><i class="fas fa-users"></i> Команда</a>
      </div>
    </div>
  </section>

  <div class="container dw-public-content">
    <section class="dw-about-mission">
      <article>
        <span class="dw-section-kicker">Миссия</span>
        <h2>Стабильная вселенная без хаоса</h2>
        <p>Мы строим проект, где техническая надёжность, честный баланс и дружелюбное сообщество одинаково важны. Без pay-to-win, без разрозненных сервисов и без «сервер ради сервера».</p>
      </article>
      <article>
        <span class="dw-section-kicker">Видение</span>
        <h2>Платформа, а не просто IP</h2>
        <p>Сайт, лаунчер, профили, новости, Bridge и игровые направления живут вместе. Игрок входит один раз — и получает весь DeepWorld.</p>
      </article>
    </section>

    <section class="dw-public-section">
      <div class="dw-section-heading">
        <div><span class="dw-section-kicker">Направления</span><h2>Разные миры — один проект</h2></div>
      </div>
      <div class="dw-about-paths">
        <article class="dw-about-path is-industrial">
          <span>Технологии</span>
          <h3>Производство и автоматизация</h3>
          <p>Индустриальные сборки с квестовой прогрессией — от первых механизмов до крупных комплексов.</p>
          <a href="/pages/servers.php">Смотреть серверы →</a>
        </article>
        <article class="dw-about-path is-arcane">
          <span>Приключения</span>
          <h3>Магия и исследование</h3>
          <p>Новые направления с собственным характером — магия, ритуалы и исследование миров.</p>
          <a href="/pages/servers.php">Все направления →</a>
        </article>
      </div>
    </section>

    <section class="dw-public-section">
      <div class="dw-section-heading">
        <div><span class="dw-section-kicker">История</span><h2>Как растёт DeepWorld</h2></div>
      </div>
      <div class="dw-timeline">
        <article class="dw-timeline-item"><span class="dw-timeline-marker"></span><div><time>Январь 2026</time><h3>Концепция</h3><p>Сформулировали идею единой экосистемы: сайт, аккаунты, лаунчер и серверы с разным характером.</p></div></article>
        <article class="dw-timeline-item"><span class="dw-timeline-marker"></span><div><time>Весна 2026</time><h3>Веб-платформа</h3><p>Регистрация, кабинет, безопасность сессий, админка и API для будущего лаунчера.</p></div></article>
        <article class="dw-timeline-item"><span class="dw-timeline-marker"></span><div><time>Лето 2026</time><h3>Лаунчер и первые серверы</h3><p>Официальный клиент, публикация модовых сборок и связка сайта с игровой сессией через Bridge.</p></div></article>
        <article class="dw-timeline-item"><span class="dw-timeline-marker"></span><div><time>Дальше</time><h3>Новые миры и сообщество</h3><p>Расширение каталога серверов, магазин без pay-to-win, мониторинг и живой Discord/Telegram-хаб.</p></div></article>
      </div>
    </section>

    <section class="dw-public-section">
      <div class="dw-section-heading"><div><span class="dw-section-kicker">Принципы</span><h2>На чём держится проект</h2></div></div>
      <div class="dw-public-grid dw-public-grid-3">
        <article class="dw-content-card"><span class="dw-card-icon"><i class="fas fa-scale-balanced"></i></span><h3>Честный баланс</h3><p>Прогрессия через игру и сотрудничество, а не через донат-магазин с ресурсами.</p></article>
        <article class="dw-content-card"><span class="dw-card-icon"><i class="fas fa-shield-halved"></i></span><h3>Безопасный вход</h3><p>Единый аккаунт, контроль сессий и официальный лаунчер вместо случайных сборок.</p></article>
        <article class="dw-content-card"><span class="dw-card-icon"><i class="fas fa-people-group"></i></span><h3>Сообщество</h3><p>Новости, поддержка и обратная связь — рядом с игрой, а не где-то «на стороне».</p></article>
      </div>
    </section>

    <section class="dw-cta-card">
      <div>
        <span class="dw-section-kicker">Присоединяйтесь</span>
        <h2>Начните с лаунчера</h2>
        <p>Установите клиент, выберите сервер в лаунчере — один аккаунт на весь проект.</p>
      </div>
      <a class="btn btn-primary" href="/pages/launcher.php"><i class="fas fa-download"></i> Скачать лаунчер</a>
    </section>
  </div>
</main>
<?php require_once app_path('includes/footer.php'); ?>
