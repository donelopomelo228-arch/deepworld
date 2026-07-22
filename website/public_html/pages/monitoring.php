<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/bootstrap.php';
require_once app_path('includes/server_catalog.php');
require_once app_path('includes/server_monitor.php');

$slug = trim((string)($_GET['slug'] ?? ''));
$servers = deepworld_server_catalog();
$current = $slug !== '' ? deepworld_find_server($slug) : null;
if ($slug !== '' && !$current) { http_response_code(404); require app_path('pages/404.php'); exit; }
$totalOnline = array_sum(array_map(static fn(array $s): int => (int)$s['player_count'], $servers));
$pageTitle = $current ? 'Мониторинг ' . $current['name'] . ' — DeepWorld' : 'Мониторинг серверов — DeepWorld';
$pageDescription = 'Онлайн и техническое состояние модовых серверов DeepWorld.';
$statusLabels = deepworld_monitor_status_labels();
$history = $current ? deepworld_monitor_history((int)$current['id'], 24) : [];
$maxHistoryPlayers = max(1, ...array_map(static fn(array $row): int => (int)($row['players'] ?? 0), $history ?: [['players'=>1]]));
require_once app_path('includes/header.php');
?>
<main class="dw-public-page" data-monitoring-page data-monitoring-slug="<?= e($slug) ?>">
<section class="dw-public-hero dw-monitoring-hero"><div class="container dw-public-hero-inner">
<span class="dw-section-kicker"><i class="fas fa-signal"></i> Живой статус</span>
<h1><?= $current ? e((string)$current['name']) : 'Мониторинг серверов' ?></h1>
<p><?= $current ? 'Актуальный онлайн, производительность и состояние модовой сборки.' : 'Все модовые миры DeepWorld на одном экране: онлайн, техработы и общее количество игроков.' ?></p>
<div class="dw-inline-stats"><div><strong data-monitor-total><?= $totalOnline ?></strong><span>игроков онлайн</span></div><div><strong><?= count($servers) ?></strong><span>серверов</span></div><div><strong>60 сек</strong><span>обновление данных</span></div></div>
</div></section>
<div class="container dw-public-content">
<?php if ($current): ?>
<a class="dw-back-link" href="/pages/monitoring.php"><i class="fas fa-arrow-left"></i> Общий мониторинг</a>
<section class="dw-monitor-detail" data-monitor-card data-server-id="<?= (int)$current['id'] ?>">
<div class="dw-monitor-primary">
<div class="dw-monitor-status-orb is-<?= e((string)$current['status']) ?>"><i class="fas fa-server"></i></div>
<div><span class="dw-section-kicker"><?= e((string)$current['version']) ?> · <?= e((string)$current['loader']) ?></span><h2><?= e((string)$current['name']) ?></h2><p data-monitor-motd><?= e((string)($current['motd'] ?: $current['tagline'])) ?></p></div>
<span class="dw-status-badge is-<?= e((string)$current['status']) ?>" data-monitor-status><?= e($statusLabels[$current['status']] ?? 'Неизвестно') ?></span>
</div>
<div class="dw-monitor-metrics">
<div><i class="fas fa-users"></i><span>Игроки</span><strong data-monitor-players><?= (int)$current['player_count'] ?>/<?= (int)$current['max_players'] ?></strong></div>
<div><i class="fas fa-gauge-high"></i><span>TPS</span><strong data-monitor-tps><?= $current['tps'] !== null ? e(number_format((float)$current['tps'], 1)) : '—' ?></strong></div>
<div><i class="fas fa-stopwatch"></i><span>MSPT</span><strong data-monitor-mspt><?= $current['mspt'] !== null ? e(number_format((float)$current['mspt'], 1)) . ' ms' : '—' ?></strong></div>
<div><i class="fas fa-network-wired"></i><span>Пинг</span><strong data-monitor-latency><?= $current['latency_ms'] !== null ? (int)$current['latency_ms'] . ' ms' : '—' ?></strong></div>
<div><i class="fas fa-memory"></i><span>Память</span><strong data-monitor-memory><?= $current['memory_used_mb'] !== null ? round((int)$current['memory_used_mb']/1024,1) . ' / ' . round(max(1,(int)$current['memory_max_mb'])/1024,1) . ' ГБ' : '—' ?></strong></div>
<div><i class="fas fa-clock"></i><span>Аптайм</span><strong data-monitor-uptime><?= e(deepworld_monitor_format_uptime($current['uptime_seconds'])) ?></strong></div>
</div>
<div class="dw-monitor-update-row"><span><i class="fas fa-rotate"></i> Последние данные: <strong data-monitor-updated><?= $current['last_heartbeat_at'] ? e(date('d.m.Y H:i:s',strtotime((string)$current['last_heartbeat_at']))) : 'ещё не поступали' ?></strong></span><button class="btn btn-outline" type="button" data-monitor-refresh><i class="fas fa-rotate"></i> Обновить</button></div>
</section>
<div class="dw-monitor-layout">
<section class="dw-settings-card"><div class="dw-section-heading"><div><span class="dw-section-kicker">Последние 24 часа</span><h2>Динамика онлайна</h2></div></div>
<div class="dw-monitor-chart" data-monitor-chart>
<?php if ($history): foreach ($history as $row): $height=max(4,(int)round(((int)$row['players']/$maxHistoryPlayers)*100)); ?><span style="height:<?= $height ?>%" title="<?= e(date('H:i',strtotime((string)$row['recorded_at']))) ?> — <?= (int)$row['players'] ?> игроков"></span><?php endforeach; else: ?><div class="dw-empty-state"><i class="fas fa-chart-column"></i><h3>История появится после запуска</h3><p>Сервер будет сохранять один показатель в минуту.</p></div><?php endif; ?>
</div></section>
<section class="dw-settings-card"><div class="dw-section-heading"><div><span class="dw-section-kicker">Сейчас в игре</span><h2>Игроки онлайн</h2></div><span class="dw-status-badge is-online" data-monitor-player-count><?= count($current['player_list']) ?></span></div>
<div class="dw-monitor-player-list" data-monitor-player-list><?php if($current['player_list']): foreach($current['player_list'] as $player): ?><span><i class="fas fa-user"></i><?= e($player) ?></span><?php endforeach; else: ?><div class="dw-empty-state"><i class="fas fa-user-clock"></i><p>Список игроков пока недоступен.</p></div><?php endif; ?></div></section>
</div>
<?php else: ?>
<section class="dw-monitor-toolbar"><div><span class="dw-section-kicker">Общий онлайн</span><h2>Все игровые миры</h2></div><button class="btn btn-outline" type="button" data-monitor-refresh><i class="fas fa-rotate"></i> Обновить</button></section>
<div class="dw-monitor-grid" data-monitor-list>
<?php foreach($servers as $server): ?>
<a class="dw-monitor-card" href="<?= e((string)$server['monitoring_url']) ?>" data-monitor-card data-server-id="<?= (int)$server['id'] ?>">
<div class="dw-monitor-card-head"><div class="dw-monitor-card-icon"><i class="fas <?= e((string)$server['icon']) ?>"></i></div><span class="dw-status-badge is-<?= e((string)$server['status']) ?>" data-monitor-status><?= e($statusLabels[$server['status']]??'Неизвестно') ?></span></div>
<span class="dw-modpack-category">Minecraft <?= e((string)$server['version']) ?></span><h2><?= e((string)$server['name']) ?></h2><p><?= e((string)($server['monitor_message']?:$server['tagline'])) ?></p>
<div class="dw-monitor-card-online"><strong data-monitor-players><?= (int)$server['player_count'] ?><small>/<?= (int)$server['max_players'] ?></small></strong><span>игроков</span></div>
<div class="dw-monitor-card-footer"><span>TPS <strong data-monitor-tps><?= $server['tps']!==null?e(number_format((float)$server['tps'],1)):'—' ?></strong></span><span>Пинг <strong data-monitor-latency><?= $server['latency_ms']!==null?(int)$server['latency_ms'].' ms':'—' ?></strong></span><span>Данные <strong><?= $server['monitor_fresh']?'актуальны':'ожидаются' ?></strong></span></div>
</a>
<?php endforeach; ?>
</div>
<?php endif; ?>
<section class="dw-cta-card"><div><span class="dw-section-kicker">Как поступают данные</span><h2>Мониторинг напрямую с игровых серверов</h2><p>Серверный мод или плагин отправляет heartbeat каждые 30–60 секунд. Сайт показывает онлайн, TPS, MSPT, память, аптайм и историю за сутки.</p></div><a class="btn btn-primary" href="/pages/servers.php"><i class="fas fa-cubes"></i> Описания сборок</a></section>
</div></main>
<?php require_once app_path('includes/footer.php'); ?>
