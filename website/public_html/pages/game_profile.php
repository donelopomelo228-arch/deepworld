<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/bootstrap.php';
require_once app_path('includes/bridge.php');
require_auth();

$pageTitle = 'Игровой профиль — DeepWorld';
$pageDescription = 'Игровая статистика аккаунта на модовых серверах DeepWorld.';
$pageRobots = 'noindex,nofollow';

$userId = (int)current_user_id();
$username = (string)($_SESSION['username'] ?? '');
$stats = [];
$commands = [];
if (deepworld_bridge_available()) {
    $stmt = db()->prepare(
        'SELECT p.*,s.name AS server_name,s.slug AS server_slug,s.icon,s.version,s.category
         FROM bridge_player_stats p JOIN servers s ON s.id=p.server_id
         WHERE p.user_id=? OR (p.user_id IS NULL AND p.player_name=?)
         ORDER BY p.online DESC,p.last_seen_at DESC'
    );
    $stmt->execute([$userId, $username]);
    $stats = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $stmt = db()->prepare(
        "SELECT c.*,s.name AS server_name FROM bridge_commands c JOIN servers s ON s.id=c.server_id
         WHERE c.user_id=? ORDER BY c.id DESC LIMIT 20"
    );
    $stmt->execute([$userId]);
    $commands = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
$totalPlaytime = array_sum(array_map(static fn(array $item): int => (int)$item['playtime_seconds'], $stats));
$totalKills = array_sum(array_map(static fn(array $item): int => (int)$item['kills'], $stats));
$totalDeaths = array_sum(array_map(static fn(array $item): int => (int)$item['deaths'], $stats));
$totalAdvancements = array_sum(array_map(static fn(array $item): int => (int)$item['advancements'], $stats));

require_once app_path('includes/header.php');
?>
<main class="dw-account-page dw-game-profile-page"><div class="container">
<section class="dw-account-hero"><div><span class="dw-eyebrow"><i class="fas fa-gamepad"></i> Игровые данные</span><h1 class="dw-account-title">Игровой профиль</h1><p class="dw-account-email">Статистика <?= e($username) ?> на всех модовых серверах DeepWorld.</p></div><div class="dw-public-actions"><a class="btn btn-outline" href="/pages/dashboard.php"><i class="fas fa-gauge"></i> В кабинет</a><a class="btn btn-primary" href="/pages/launcher.php"><i class="fas fa-play"></i> Запустить игру</a></div></section>

<?php if (!deepworld_bridge_available()): ?>
<section class="dw-settings-card"><div class="dw-empty-state"><i class="fas fa-link-slash"></i><h3>DeepWorld Bridge ещё не установлен</h3><p>Игровая статистика станет доступна после обновления базы и подключения серверов.</p></div></section>
<?php elseif (!$stats): ?>
<section class="dw-settings-card"><div class="dw-empty-state"><i class="fas fa-satellite-dish"></i><h3>Серверы ещё не передали данные</h3><p>Статистика появится после первого входа под ником <strong><?= e($username) ?></strong> на сервер с установленным DeepWorld Bridge.</p><a class="btn btn-primary" href="/pages/servers.php">Выбрать модпак</a></div></section>
<?php else: ?>
<section class="dw-game-summary">
<article><i class="fas fa-clock"></i><strong><?= e(deepworld_bridge_format_duration($totalPlaytime)) ?></strong><span>общее время</span></article>
<article><i class="fas fa-crosshairs"></i><strong><?= $totalKills ?></strong><span>побед</span></article>
<article><i class="fas fa-skull"></i><strong><?= $totalDeaths ?></strong><span>смертей</span></article>
<article><i class="fas fa-trophy"></i><strong><?= $totalAdvancements ?></strong><span>достижений</span></article>
</section>
<section class="dw-game-server-grid">
<?php foreach ($stats as $item): $online=!empty($item['online']); ?>
<article class="dw-game-server-card <?= $online?'is-online':'' ?>">
<header><span><i class="fas <?= e((string)($item['icon'] ?: 'fa-server')) ?>"></i></span><div><small><?= e((string)$item['category']) ?> · <?= e((string)$item['version']) ?></small><h2><?= e((string)$item['server_name']) ?></h2></div><span class="dw-status-badge is-<?= $online?'online':'offline' ?>"><?= $online?'В игре':'Не в сети' ?></span></header>
<div class="dw-game-metric-grid"><div><span>Время</span><strong><?= e(deepworld_bridge_format_duration((int)$item['playtime_seconds'])) ?></strong></div><div><span>Победы</span><strong><?= (int)$item['kills'] ?></strong></div><div><span>Смерти</span><strong><?= (int)$item['deaths'] ?></strong></div><div><span>Достижения</span><strong><?= (int)$item['advancements'] ?></strong></div></div>
<footer><span><i class="fas fa-location-dot"></i> <?= e((string)($item['last_dimension'] ?: 'Измерение не определено')) ?></span><time>Последняя активность: <?= !empty($item['last_seen_at'])?e(date('d.m.Y H:i',strtotime((string)$item['last_seen_at']))):'—' ?></time></footer>
</article>
<?php endforeach; ?>
</section>
<?php endif; ?>

<?php if ($commands): ?><section class="dw-settings-card" style="margin-top:22px"><div class="dw-section-heading"><div><span class="dw-section-kicker">Синхронизация</span><h2>Игровые операции</h2><p>Выдача покупок, наград и изменения аккаунта.</p></div></div><div class="dw-bridge-user-commands"><?php foreach($commands as $command): ?><article><span class="dw-bridge-command-status is-<?= e((string)$command['status']) ?>"><?= e(deepworld_bridge_status_labels()[$command['status']]??(string)$command['status']) ?></span><div><strong><?= e((string)$command['server_name']) ?> · <?= e((string)$command['command_type']) ?></strong><p><?= !empty($command['error_message'])?e((string)$command['error_message']):'Операция #'.(int)$command['id'] ?></p></div><time><?= e(date('d.m H:i',strtotime((string)$command['created_at']))) ?></time></article><?php endforeach;?></div></section><?php endif; ?>
</div></main>
<?php require_once app_path('includes/footer.php'); ?>
