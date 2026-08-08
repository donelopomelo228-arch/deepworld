<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/bootstrap.php';

$pageTitle = 'Проверка наказаний — DeepWorld';
$pageDescription = 'Публичная проверка банов, мутов и предупреждений игроков DeepWorld.';

$query = trim((string) ($_GET['nick'] ?? ''));
$results = [];
$searched = false;
if ($query !== '') {
    $searched = true;
    if (mb_strlen($query) < 2 || mb_strlen($query) > 32) {
        $query = '';
        $searched = false;
    } else {
        $results = deepworld_punishments_lookup($query, 50);
    }
}
$recent = $searched ? [] : deepworld_punishments_recent(12);
$typeLabels = deepworld_punishment_type_labels();

require_once app_path('includes/header.php');
?>
<main class="dw-public-page dw-punishments-page">
  <section class="dw-public-hero">
    <div class="container dw-public-hero-inner">
      <span class="dw-section-kicker">Прозрачность</span>
      <h1>Проверка наказаний</h1>
      <p>Введите ник игрока, чтобы увидеть активные и прошлые наказания на проекте.</p>
    </div>
  </section>

  <div class="container dw-public-content">
    <form class="dw-punish-search" method="get">
      <div class="dw-field">
        <label for="nick">Ник игрока</label>
        <input id="nick" name="nick" maxlength="32" required value="<?= e($query) ?>" placeholder="Например: Steve" autocomplete="off">
      </div>
      <button class="btn btn-primary" type="submit"><i class="fas fa-magnifying-glass"></i> Проверить</button>
    </form>

    <?php if ($searched): ?>
      <section class="dw-settings-card">
        <div class="dw-section-heading">
          <div>
            <span class="dw-section-kicker">Результат</span>
            <h2><?= e($query) ?></h2>
          </div>
          <span class="dw-status-badge"><?= count($results) ?> записей</span>
        </div>
        <?php if (!$results): ?>
          <div class="dw-empty-state">
            <i class="fas fa-shield-halved"></i>
            <h3>Наказаний нет</h3>
            <p>По этому нику в базе сайта нет записей о банах, мутах или предупреждениях.</p>
          </div>
        <?php else: ?>
          <div class="dw-punish-list">
            <?php foreach ($results as $row):
                $active = deepworld_punishment_is_active($row);
                $type = (string) ($row['type'] ?? 'ban');
            ?>
              <article class="dw-punish-item <?= $active ? 'is-active' : 'is-closed' ?>">
                <header>
                  <strong><?= e($typeLabels[$type] ?? $type) ?></strong>
                  <span class="dw-status-badge is-<?= $active ? 'online' : 'offline' ?>"><?= $active ? 'Активно' : 'Снято / истекло' ?></span>
                </header>
                <p><?= e((string) $row['reason']) ?></p>
                <footer>
                  <span><?= !empty($row['server_slug']) ? e((string) $row['server_slug']) : 'Весь проект' ?></span>
                  <span>С <?= e(date('d.m.Y H:i', strtotime((string) $row['starts_at']))) ?></span>
                  <span><?= !empty($row['ends_at']) ? 'До ' . e(date('d.m.Y H:i', strtotime((string) $row['ends_at']))) : 'Бессрочно' ?></span>
                  <?php if (!empty($row['staff_name'])): ?><span>Модератор: <?= e((string) $row['staff_name']) ?></span><?php endif; ?>
                </footer>
              </article>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </section>
    <?php else: ?>
      <section class="dw-settings-card">
        <div class="dw-section-heading">
          <div>
            <span class="dw-section-kicker">Недавно</span>
            <h2>Последние наказания</h2>
          </div>
          <a class="btn btn-outline" href="/pages/rules.php">Правила проекта</a>
        </div>
        <?php if (!$recent): ?>
          <div class="dw-empty-state">
            <i class="fas fa-gavel"></i>
            <h3>Пока нет записей</h3>
            <p>Администрация добавляет наказания вручную. Список появится после первых модераторских решений.</p>
          </div>
        <?php else: ?>
          <div class="dw-punish-list">
            <?php foreach ($recent as $row):
                $type = (string) ($row['type'] ?? 'ban');
            ?>
              <article class="dw-punish-item is-active">
                <header>
                  <strong><?= e((string) $row['player_name']) ?> · <?= e($typeLabels[$type] ?? $type) ?></strong>
                  <time><?= e(date('d.m.Y H:i', strtotime((string) $row['created_at']))) ?></time>
                </header>
                <p><?= e((string) $row['reason']) ?></p>
              </article>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </section>
    <?php endif; ?>
  </div>
</main>
<?php require_once app_path('includes/footer.php'); ?>
