<?php
declare(strict_types=1);
require_once __DIR__ . '/config/bootstrap.php';
require_once app_path('includes/site_data.php');
require_once app_path('includes/server_catalog.php');
$pageTitle='DeepWorld | Модовые серверы Minecraft';
$pageDescription='DeepWorld — модовый Minecraft-проект с собственными сборками, лаунчером, личным кабинетом и уникальной прогрессией серверов.';
$isLoggedIn=is_authenticated();
$username = $isLoggedIn ? (string)($_SESSION['username'] ?? 'Игрок') : '';
$totalUsers=0;$news=[];$servers=deepworld_server_catalog();$onlinePlayers=array_sum(array_map(static fn(array $server):int=>$server['status']==='online'?(int)$server['player_count']:0,$servers));
$primaryServer = null;
foreach ($servers as $server) {
    if (!empty($server['is_featured']) && ($server['status'] ?? '') === 'online') {
        $primaryServer = $server;
        break;
    }
}
if ($primaryServer === null) {
    foreach ($servers as $server) {
        if (($server['status'] ?? '') === 'online') {
            $primaryServer = $server;
            break;
        }
    }
}
if ($primaryServer === null) {
    foreach ($servers as $server) {
        if (!empty($server['is_featured'])) {
            $primaryServer = $server;
            break;
        }
    }
}
if ($primaryServer === null && $servers) {
    $primaryServer = $servers[0];
}
try{
 if(db_table_exists('users')){$activeFilter=db_column_exists('users','is_active')?' WHERE is_active=1':(db_column_exists('users','status')?" WHERE status='active'":'');$totalUsers=(int)db()->query('SELECT COUNT(*) FROM users'.$activeFilter)->fetchColumn();}
 if(db_table_exists('news')){$filter=db_column_exists('news','is_published')?' WHERE is_published=1':'';$news=db()->query('SELECT id,title,content,image_url,published_at FROM news'.$filter.' ORDER BY published_at DESC LIMIT 3')->fetchAll(PDO::FETCH_ASSOC);}
}catch(Throwable $e){error_log('Home data: '.$e->getMessage());}
if(!$news)$news=[['id'=>0,'title'=>'DeepWorld развивается','content'=>'Мы создаём единый Minecraft-проект: сайт, лаунчер, серверы и сервисы для игроков.','image_url'=>'/images/news/dev.png','published_at'=>'2026-07-17'],['id'=>0,'title'=>'Личный кабинет готов к развитию','content'=>'Профиль, безопасность, активные сессии, аватар и игровой скин объединены в одном разделе.','image_url'=>'/images/news/cabinet.png','published_at'=>'2026-07-15'],['id'=>0,'title'=>'Подготовка игровых серверов','content'=>'Каталог сборок показывает версии Minecraft, загрузчики, системные требования и ключевые модификации.','image_url'=>'/images/news/launcher_prep.png','published_at'=>'2026-07-12']];
require_once app_path('includes/header.php');
$statusLabels = function_exists('deepworld_server_status_labels') ? deepworld_server_status_labels() : [];
$monitorStatus = (string)($primaryServer['status'] ?? 'offline');
$monitorLabel = $statusLabels[$monitorStatus] ?? 'Ожидание';
$monitorPlayers = (int)($primaryServer['player_count'] ?? $onlinePlayers);
$monitorMax = (int)($primaryServer['max_players'] ?? 0);
$monitorTps = $primaryServer['tps'] ?? null;
$monitorMspt = $primaryServer['mspt'] ?? null;
$monitorName = (string)($primaryServer['name'] ?? 'Сервер DeepWorld');
?>
<main>
<section id="home" class="hero dw-home-hero" data-home-hero>
    <div class="dw-home-scene" aria-hidden="true">
        <div class="dw-home-grid"></div>
        <span class="dw-home-parallax-layer dw-home-layer-one" data-home-depth="0.16"><i class="dw-home-orb"></i></span>
        <span class="dw-home-parallax-layer dw-home-layer-two" data-home-depth="0.28"><i class="dw-home-orb"></i></span>
        <span class="dw-home-parallax-layer dw-home-layer-three" data-home-depth="0.42"><i class="dw-home-cube"><b></b><b></b><b></b></i></span>
        <span class="dw-home-stars"></span>
    </div>
    <div class="container dw-home-hero-layout">
        <div class="hero-content dw-home-hero-copy" data-home-depth="0.06">
            <p class="dw-brand-mark dw-home-brand">DeepWorld</p>
            <?php if ($isLoggedIn): ?>
                <h1 class="hero-title">
                    <span class="title-line">С возвращением,</span>
                    <span class="title-line highlight"><?= e($username) ?></span>
                </h1>
                <p class="hero-subtitle">Аккаунт готов — откройте лаунчер, выберите сервер и зайдите в игру. Справа актуальный онлайн и TPS.</p>
                <div class="hero-buttons">
                    <a href="/pages/launcher.php" class="btn btn-primary dw-home-primary-action"><i class="fas fa-rocket"></i> Открыть лаунчер</a>
                    <a href="/pages/dashboard.php" class="btn btn-outline"><i class="fas fa-gauge"></i> Кабинет</a>
                </div>
            <?php else: ?>
                <h1 class="hero-title">
                    <span class="title-line">Модовый Minecraft</span>
                    <span class="title-line highlight">с официальным лаунчером</span>
                </h1>
                <p class="hero-subtitle">Единый аккаунт, несколько серверов и автоустановка сборок — скачайте лаунчер и зайдите в игру.</p>
                <div class="hero-buttons">
                    <a href="/pages/launcher.php" class="btn btn-primary dw-home-primary-action"><i class="fas fa-download"></i> Скачать лаунчер</a>
                    <a href="/api/register.php" class="btn btn-outline"><i class="fas fa-user-plus"></i> Регистрация</a>
                </div>
            <?php endif; ?>
        </div>

        <aside class="dw-home-monitor-panel is-<?= e($monitorStatus) ?>" data-home-monitor aria-live="polite" aria-label="Мониторинг серверов">
            <div class="dw-home-monitor-panel-head">
                <span class="dw-home-live-dot" data-home-monitor-dot></span>
                <div>
                    <span class="dw-section-kicker">Мониторинг</span>
                    <strong data-home-monitor-name><?= e($monitorName) ?></strong>
                </div>
                <a href="/pages/monitoring.php" class="dw-home-monitor-more">Все <i class="fas fa-arrow-right"></i></a>
            </div>
            <div class="dw-home-monitor-status-row">
                <span class="dw-status-badge is-<?= e($monitorStatus) ?>" data-home-monitor-status><?= e($monitorLabel) ?></span>
                <span class="dw-home-monitor-pulse" aria-hidden="true"></span>
            </div>
            <div class="dw-home-live-metrics">
                <div><span>Игроки</span><strong><b data-home-monitor-players><?= $monitorPlayers ?></b><small data-home-monitor-capacity><?= $monitorMax ? ' / ' . $monitorMax : '' ?></small></strong></div>
                <div><span>TPS</span><strong data-home-monitor-tps><?= $monitorTps !== null ? e(number_format((float)$monitorTps, 1)) : '—' ?></strong></div>
                <div><span>MSPT</span><strong data-home-monitor-mspt><?= $monitorMspt !== null ? e(number_format((float)$monitorMspt, 1)) . ' ms' : '—' ?></strong></div>
                <div><span>Слоты</span><strong data-home-monitor-slots><?= $monitorMax > 0 ? max(0, $monitorMax - $monitorPlayers) : '—' ?></strong></div>
            </div>
            <a class="btn btn-outline dw-home-monitor-cta" href="/pages/monitoring.php"><i class="fas fa-signal"></i> Полный мониторинг</a>
        </aside>
    </div>
    <div class="container"><a class="scroll-indicator" href="#start" aria-label="Перейти к началу"><span>Дальше</span><div class="chevron"></div></a></div>
</section>

<section id="start" class="start">
  <div class="container">
    <?php if ($isLoggedIn): ?>
      <div class="section-header">
        <h2 class="section-title">Готовы к <span class="highlight">игре</span></h2>
        <p class="section-subtitle">Вы уже в аккаунте — осталось запустить клиент и зайти на сервер</p>
      </div>
      <div class="steps dw-steps-logged">
        <article class="step is-done">
          <div class="step-icon"><i class="fas fa-check"></i><div class="step-number">✓</div></div>
          <h3>Аккаунт готов</h3>
          <p>Вы вошли как <strong><?= e($username) ?></strong>. Профиль, скин и диплики — в кабинете.</p>
          <a href="/pages/dashboard.php" class="step-link">Кабинет →</a>
        </article>
        <article class="step">
          <div class="step-icon"><i class="fas fa-download"></i><div class="step-number">1</div></div>
          <h3>Запустите лаунчер</h3>
          <p>Войдите тем же аккаунтом — нужная сборка установится и обновится сама.</p>
          <a href="/pages/launcher.php" class="step-link">Скачать / открыть →</a>
        </article>
        <article class="step">
          <div class="step-icon"><i class="fas fa-play"></i><div class="step-number">2</div></div>
          <h3>Выберите сервер</h3>
          <p>Онлайн и TPS — справа на главной или на странице мониторинга.</p>
          <a href="/pages/servers.php" class="step-link">К серверам →</a>
        </article>
      </div>
    <?php else: ?>
      <div class="section-header">
        <h2 class="section-title">Как начать <span class="highlight">игру</span></h2>
        <p class="section-subtitle">Три шага до первого входа</p>
      </div>
      <div class="steps">
        <article class="step">
          <div class="step-icon"><i class="fas fa-user-plus"></i><div class="step-number">1</div></div>
          <h3>Создайте аккаунт</h3>
          <p>Единый профиль для сайта, лаунчера и серверов.</p>
          <a href="/api/register.php" class="step-link">Регистрация →</a>
        </article>
        <article class="step">
          <div class="step-icon"><i class="fas fa-download"></i><div class="step-number">2</div></div>
          <h3>Установите лаунчер</h3>
          <p>Официальный клиент подготовит сборку выбранного сервера автоматически.</p>
          <a href="/pages/launcher.php" class="step-link">Открыть →</a>
        </article>
        <article class="step">
          <div class="step-icon"><i class="fas fa-play"></i><div class="step-number">3</div></div>
          <h3>Зайдите на сервер</h3>
          <p>Онлайн и TPS — в панели справа на главной и на странице мониторинга.</p>
          <a href="/pages/servers.php" class="step-link">Выбрать сервер →</a>
        </article>
      </div>
    <?php endif; ?>
  </div>
</section>

<section class="dw-public-page" style="padding-bottom:0"><div class="container dw-public-content">
 <section id="modpacks" class="dw-public-section"><div class="dw-section-heading"><div><span class="dw-section-kicker">Сборки</span><h2>Наши серверы</h2></div><a class="btn btn-outline" href="/pages/servers.php">Все серверы</a></div><div class="dw-modpack-grid"><?php foreach(array_slice($servers,0,3) as $server):$status=(string)$server['status'];$label=deepworld_server_status_labels()[$status]??'В разработке';?><article class="dw-modpack-card<?= $server['is_featured']?' is-featured':'' ?>"><div class="dw-modpack-card-top"><div class="dw-modpack-icon"><i class="fas <?= e((string)$server['icon']) ?>"></i></div><span class="dw-status-badge is-<?= e($status) ?>"><?= e($label) ?></span></div><div class="dw-modpack-title-row"><div><span class="dw-modpack-category"><?= e((string)$server['category']) ?></span><h2><?= e((string)$server['name']) ?></h2></div><strong><?= e((string)$server['version']) ?></strong></div><p class="dw-modpack-tagline"><?= e((string)$server['tagline']) ?></p><div class="dw-modpack-specs"><div><i class="fas fa-layer-group"></i><span>Загрузчик</span><strong><?= e((string)$server['loader']) ?></strong></div><div><i class="fas fa-cubes"></i><span>Модификаций</span><strong><?= (int)$server['mod_count']?:'Уточняется' ?></strong></div></div><div class="dw-modpack-actions"><a class="btn btn-primary" href="<?= e((string)$server['detail_url']) ?>">Подробнее</a><a class="btn btn-outline" href="/pages/launcher.php">В лаунчер</a></div></article><?php endforeach;?></div></section>

 <section class="dw-public-section"><div class="dw-section-heading"><div><span class="dw-section-kicker">Обновления</span><h2>Последние новости</h2></div><a class="btn btn-outline" href="/pages/news.php">Все новости</a></div><div class="dw-news-grid"><?php foreach($news as $item):$content=trim(strip_tags((string)$item['content']));$summary=mb_strlen($content)>130?mb_substr($content,0,127).'…':$content;?><article class="dw-news-card"><div class="dw-news-image"><?php if(!empty($item['image_url'])):?><img src="<?= e($item['image_url']) ?>" alt="" loading="lazy"><?php else:?><i class="fas fa-newspaper"></i><?php endif;?></div><div class="dw-news-body"><div class="dw-news-meta"><span><i class="fas fa-calendar"></i> <?= e(date('d.m.Y',strtotime((string)$item['published_at']))) ?></span></div><h3><?= e($item['title']) ?></h3><p><?= e($summary) ?></p><?php if((int)$item['id']>0):?><a class="dw-news-link" href="/pages/news.php?id=<?= (int)$item['id'] ?>">Читать <i class="fas fa-arrow-right"></i></a><?php endif;?></div></article><?php endforeach;?></div></section>

 </div></section>

</main>
<?php require_once app_path('includes/footer.php'); ?>
