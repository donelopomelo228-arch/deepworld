<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/bootstrap.php';
require_once app_path('includes/server_catalog.php');

$pageTitle = 'Модификации серверов — DeepWorld';
$pageDescription = 'Ключевые модификации модовых сборок DeepWorld.';
$servers = deepworld_server_catalog();
$mods = [];
foreach ($servers as $server) {
    foreach ($server['key_mods'] as $mod) {
        $mods[] = [
            'name' => $mod,
            'server' => $server['name'],
            'slug' => $server['slug'],
            'category' => $server['category'],
            'version' => $server['version'],
            'icon' => $server['icon'],
        ];
    }
}
require_once app_path('includes/header.php');
?>
<main class="dw-public-page">
  <section class="dw-public-hero">
    <div class="container dw-public-hero-inner">
      <span class="dw-section-kicker">Состав модпаков</span>
      <h1>Ключевые модификации</h1>
      <p>У каждого сервера собственный набор модов. Здесь показана основа сборок, а полный состав и точные версии автоматически устанавливает официальный лаунчер.</p>
      <div class="dw-inline-stats"><div><strong><?= count($servers) ?></strong><span>сборки</span></div><div><strong><?= count($mods) ?></strong><span>ключевых позиций</span></div><div><strong>100%</strong><span>автоустановка</span></div></div>
    </div>
  </section>
  <div class="container dw-public-content">
    <section class="dw-public-section">
      <div class="dw-filter-row" aria-label="Фильтр модов">
        <button class="dw-filter-button active" type="button" data-mod-filter="all">Все сборки</button>
        <?php foreach ($servers as $server): ?><button class="dw-filter-button" type="button" data-mod-filter="<?= e((string)$server['slug']) ?>"><?= e((string)$server['name']) ?></button><?php endforeach; ?>
      </div>
      <div class="dw-mod-grid">
        <?php foreach ($mods as $mod): ?>
        <article class="dw-mod-card" data-mod-card data-category="<?= e((string)$mod['slug']) ?>">
          <div class="dw-mod-head">
            <span class="dw-card-icon"><i class="fas <?= e((string)$mod['icon']) ?>"></i></span>
            <span class="dw-required-badge">Входит в сборку</span>
          </div>
          <h2><?= e((string)$mod['name']) ?></h2>
          <span class="dw-section-kicker"><?= e((string)$mod['category']) ?> · Minecraft <?= e((string)$mod['version']) ?></span>
          <p>Ключевая модификация сервера <?= e((string)$mod['server']) ?>. Баланс, рецепты и взаимодействие с другими модами могут быть изменены командой проекта.</p>
          <a class="dw-news-link" href="/servers/<?= rawurlencode((string)$mod['slug']) ?>">О сборке <i class="fas fa-arrow-right"></i></a>
        </article>
        <?php endforeach; ?>
      </div>
    </section>
    <section class="dw-cta-card">
      <div><span class="dw-section-kicker">Важно</span><h2>Не собирайте клиент вручную</h2><p>Даже одинаковые названия модов могут использовать разные версии и настройки. Лаунчер проверит файлы и установит совместимую сборку.</p></div>
      <a class="btn btn-primary" href="/pages/launcher.php"><i class="fas fa-download"></i> Скачать лаунчер</a>
    </section>
  </div>
</main>
<?php require_once app_path('includes/footer.php'); ?>
