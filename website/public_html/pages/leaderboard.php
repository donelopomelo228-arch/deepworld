<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/bootstrap.php';
require_once app_path('includes/bridge.php');
require_once app_path('includes/server_catalog.php');

$pageTitle = 'Топы игроков — DeepWorld';
$pageDescription = 'Рейтинги игроков DeepWorld: время в игре, победы, K/D и достижения по серверам.';

$metric = trim((string) ($_GET['metric'] ?? 'playtime'));
if (!in_array($metric, ['playtime', 'kills', 'kd', 'advancements'], true)) {
    $metric = 'playtime';
}
$serverSlug = strtolower(trim((string) ($_GET['server'] ?? '')));
$servers = deepworld_server_catalog();
$allowedSlugs = array_map(static fn(array $s): string => (string) $s['slug'], $servers);
if ($serverSlug !== '' && !in_array($serverSlug, $allowedSlugs, true)) {
    $serverSlug = '';
}

$metricLabels = [
    'playtime' => 'Время в игре',
    'kills' => 'Победы',
    'kd' => 'K/D',
    'advancements' => 'Достижения',
];

$rows = deepworld_leaderboard($metric, $serverSlug, 50);
require_once app_path('includes/header.php');
?>
<main class="dw-public-page dw-leaderboard-page">
  <section class="dw-public-hero">
    <div class="container dw-public-hero-inner">
      <span class="dw-section-kicker">Соревнование</span>
      <h1>Топы игроков</h1>
      <p>Публичные рейтинги по данным Bridge. Зайдите на сервер — и ваш ник появится в таблице.</p>
    </div>
  </section>

  <div class="container dw-public-content">
    <form class="dw-leaderboard-filters" method="get">
      <div class="dw-field">
        <label for="metric">Рейтинг</label>
        <select id="metric" name="metric">
          <?php foreach ($metricLabels as $key => $label): ?>
            <option value="<?= e($key) ?>" <?= $metric === $key ? 'selected' : '' ?>><?= e($label) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="dw-field">
        <label for="server">Сервер</label>
        <select id="server" name="server">
          <option value="">Все серверы</option>
          <?php foreach ($servers as $server): ?>
            <option value="<?= e((string) $server['slug']) ?>" <?= $serverSlug === (string) $server['slug'] ? 'selected' : '' ?>>
              <?= e((string) $server['name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <button class="btn btn-primary" type="submit">Показать</button>
    </form>

    <section class="dw-settings-card dw-leaderboard-card">
      <div class="dw-section-heading">
        <div>
          <span class="dw-section-kicker"><?= e($metricLabels[$metric]) ?></span>
          <h2><?= $serverSlug !== '' ? e($serverSlug) : 'Весь проект' ?></h2>
        </div>
        <a class="btn btn-outline" href="/pages/punishments.php"><i class="fas fa-gavel"></i> Проверка наказаний</a>
      </div>

      <?php if (!$rows): ?>
        <div class="dw-empty-state">
          <i class="fas fa-trophy"></i>
          <h3>Пока пусто</h3>
          <p>Статистика появится после первых сессий с подключённым DeepWorld Bridge.</p>
          <a class="btn btn-primary" href="/pages/launcher.php">Скачать лаунчер</a>
        </div>
      <?php else: ?>
        <div class="dw-leaderboard-table-wrap">
          <table class="dw-leaderboard-table">
            <thead>
              <tr>
                <th>#</th>
                <th>Игрок</th>
                <th>Сервер</th>
                <th>Время</th>
                <th>Победы</th>
                <th>Смерти</th>
                <th>K/D</th>
                <th>Достижения</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($rows as $i => $row):
                  $kills = (int) $row['kills'];
                  $deaths = (int) $row['deaths'];
                  $kd = $deaths > 0 ? round($kills / $deaths, 2) : (float) $kills;
                  $rank = $i + 1;
                  $medal = $rank === 1 ? 'is-gold' : ($rank === 2 ? 'is-silver' : ($rank === 3 ? 'is-bronze' : ''));
              ?>
                <tr class="<?= $medal ?>">
                  <td><span class="dw-lb-rank"><?= $rank ?></span></td>
                  <td>
                    <strong><?= e((string) $row['player_name']) ?></strong>
                    <?php if (!empty($row['online'])): ?><em class="dw-lb-online">онлайн</em><?php endif; ?>
                  </td>
                  <td><?= e((string) $row['server_name']) ?></td>
                  <td><?= e(deepworld_bridge_format_duration((int) $row['playtime_seconds'])) ?></td>
                  <td><?= $kills ?></td>
                  <td><?= $deaths ?></td>
                  <td><?= e(number_format($kd, 2, '.', '')) ?></td>
                  <td><?= (int) $row['advancements'] ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </section>
  </div>
</main>
<?php require_once app_path('includes/footer.php'); ?>
