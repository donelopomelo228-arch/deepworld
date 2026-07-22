<?php
declare(strict_types=1);
require_once __DIR__ . '/config/bootstrap.php';
require_once app_path('includes/site_data.php');
require_once app_path('includes/server_catalog.php');
$pageTitle='DeepWorld | Модовые серверы Minecraft';
$pageDescription='DeepWorld — модовый Minecraft-проект с собственными сборками, лаунчером, личным кабинетом и уникальной прогрессией серверов.';
$isLoggedIn=is_authenticated();
$totalUsers=0;$news=[];$servers=deepworld_server_catalog();$onlinePlayers=array_sum(array_map(static fn(array $server):int=>$server['status']==='online'?(int)$server['player_count']:0,$servers));
try{
 if(db_table_exists('users')){$activeFilter=db_column_exists('users','is_active')?' WHERE is_active=1':(db_column_exists('users','status')?" WHERE status='active'":'');$totalUsers=(int)db()->query('SELECT COUNT(*) FROM users'.$activeFilter)->fetchColumn();}
 if(db_table_exists('news')){$filter=db_column_exists('news','is_published')?' WHERE is_published=1':'';$news=db()->query('SELECT id,title,content,image_url,published_at FROM news'.$filter.' ORDER BY published_at DESC LIMIT 3')->fetchAll(PDO::FETCH_ASSOC);}
}catch(Throwable $e){error_log('Home data: '.$e->getMessage());}
if(!$news)$news=[['id'=>0,'title'=>'DeepWorld развивается','content'=>'Мы создаём единый Minecraft-проект: сайт, лаунчер, серверы и сервисы для игроков.','image_url'=>'','published_at'=>'2026-07-17'],['id'=>0,'title'=>'Личный кабинет готов к развитию','content'=>'Профиль, безопасность, активные сессии, аватар и игровой скин объединены в одном разделе.','image_url'=>'','published_at'=>'2026-07-15'],['id'=>0,'title'=>'Подготовка игровых серверов','content'=>'Каталог сборок показывает версии Minecraft, загрузчики, системные требования и ключевые модификации.','image_url'=>'','published_at'=>'2026-07-12']];
require_once app_path('includes/header.php');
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
    <div class="container dw-home-hero-inner">
        <div class="hero-content" data-home-depth="0.06">
            <span class="dw-home-badge"><i></i> Модовый Minecraft-проект нового поколения</span>
            <h1 class="hero-title">
                <span class="title-line">Исследуйте</span>
                <span class="title-line highlight">DeepWorld</span>
                <span class="title-line">в Minecraft</span>
            </h1>
            <p class="hero-subtitle">Выбирайте собственное направление: технологии, магия или исследования. Лаунчер установит нужный модпак, а единый аккаунт объединит все сервисы проекта.</p>
            <div class="hero-buttons">
                <a href="/pages/launcher.php" class="btn btn-primary dw-home-primary-action"><i class="fas fa-download"></i> Скачать лаунчер</a>
                <a href="#features" class="btn btn-outline"><i class="fas fa-compass"></i> Узнать больше</a>
            </div>
            <div class="dw-home-platforms" aria-label="Возможности проекта">
                <span><i class="fas fa-cubes"></i> Авторские модпаки</span>
                <span><i class="fas fa-shield-halved"></i> Единый аккаунт</span>
                <span><i class="fas fa-arrows-rotate"></i> Автообновления</span>
            </div>
        </div>

        <div class="hero-stats dw-home-stats">
            <div class="stat dw-home-stat">
                <span class="dw-home-stat-icon"><i class="fas fa-users"></i></span>
                <div><div class="stat-number" data-counter="<?= max($totalUsers,1) ?>">0</div><div class="stat-label">участников сообщества</div></div>
            </div>
            <div class="stat dw-home-stat">
                <span class="dw-home-stat-icon"><i class="fas fa-signal"></i></span>
                <div><div class="stat-number" data-counter="<?= $onlinePlayers ?>">0</div><div class="stat-label">игроков онлайн</div></div>
            </div>
            <div class="stat dw-home-stat">
                <span class="dw-home-stat-icon"><i class="fas fa-layer-group"></i></span>
                <div><div class="stat-number" data-counter="<?= count($servers) ?>">0</div><div class="stat-label">игровых направлений</div></div>
            </div>
            <?php if($isLoggedIn):?>
                <div class="stat dw-home-stat dw-home-account-stat"><a href="/pages/dashboard.php"><span class="dw-home-stat-icon"><i class="fas fa-user"></i></span><span><strong>Личный кабинет</strong><small>Перейти к профилю</small></span><i class="fas fa-arrow-right"></i></a></div>
            <?php endif;?>
        </div>

        <a class="scroll-indicator" href="#features" aria-label="Перейти к возможностям проекта"><span>Исследуйте дальше</span><div class="chevron"></div></a>
    </div>
</section>

<section id="features" class="features"><div class="container"><div class="section-header"><h2 class="section-title">Что делает <span class="highlight">DeepWorld</span> особенным</h2><p class="section-subtitle">Все сервисы проекта объединяются вокруг одного игрового аккаунта</p></div><div class="features-grid"><article class="feature-card"><div class="feature-icon"><i class="fas fa-rocket"></i></div><h3>Собственный лаунчер</h3><p>Автоматическая установка сборки, проверка файлов и удобный запуск серверов.</p></article><article class="feature-card"><div class="feature-icon"><i class="fas fa-globe"></i></div><h3>Модовые сборки</h3><p>Каждый сервер получает собственную прогрессию, набор модификаций, баланс и игровую концепцию.</p></article><article class="feature-card"><div class="feature-icon"><i class="fas fa-user-shield"></i></div><h3>Единый профиль</h3><p>Настройки аккаунта, безопасность, скин, аватар и будущая игровая статистика.</p></article></div></div></section>

<section class="dw-public-page" style="padding-bottom:0"><div class="container dw-public-content">
 <section class="dw-public-section"><div class="dw-section-heading"><div><span class="dw-section-kicker">Модовые направления</span><h2>Выберите свою сборку</h2></div><a class="btn btn-outline" href="/pages/servers.php">Все сборки</a></div><div class="dw-modpack-grid"><?php foreach(array_slice($servers,0,3) as $server):$status=(string)$server['status'];$label=deepworld_server_status_labels()[$status]??'В разработке';?><article class="dw-modpack-card<?= $server['is_featured']?' is-featured':'' ?>"><div class="dw-modpack-card-top"><div class="dw-modpack-icon"><i class="fas <?= e((string)$server['icon']) ?>"></i></div><span class="dw-status-badge is-<?= e($status) ?>"><?= e($label) ?></span></div><div class="dw-modpack-title-row"><div><span class="dw-modpack-category"><?= e((string)$server['category']) ?></span><h2><?= e((string)$server['name']) ?></h2></div><strong><?= e((string)$server['version']) ?></strong></div><p class="dw-modpack-tagline"><?= e((string)$server['tagline']) ?></p><div class="dw-modpack-specs"><div><i class="fas fa-layer-group"></i><span>Загрузчик</span><strong><?= e((string)$server['loader']) ?></strong></div><div><i class="fas fa-cubes"></i><span>Модификаций</span><strong><?= (int)$server['mod_count']?:'Уточняется' ?></strong></div></div><div class="dw-modpack-actions"><a class="btn btn-primary" href="<?= e((string)$server['detail_url']) ?>">Подробнее</a><a class="btn btn-outline" href="/pages/launcher.php">В лаунчер</a></div></article><?php endforeach;?></div></section>

 <section class="dw-public-section"><div class="dw-section-heading"><div><span class="dw-section-kicker">Обновления</span><h2>Последние новости</h2></div><a class="btn btn-outline" href="/pages/news.php">Все новости</a></div><div class="dw-news-grid"><?php foreach($news as $item):$content=trim(strip_tags((string)$item['content']));$summary=mb_strlen($content)>130?mb_substr($content,0,127).'…':$content;?><article class="dw-news-card"><div class="dw-news-image"><?php if(!empty($item['image_url'])):?><img src="<?= e($item['image_url']) ?>" alt="" loading="lazy"><?php else:?><i class="fas fa-newspaper"></i><?php endif;?></div><div class="dw-news-body"><div class="dw-news-meta"><span><i class="fas fa-calendar"></i> <?= e(date('d.m.Y',strtotime((string)$item['published_at']))) ?></span></div><h3><?= e($item['title']) ?></h3><p><?= e($summary) ?></p><?php if((int)$item['id']>0):?><a class="dw-news-link" href="/pages/news.php?id=<?= (int)$item['id'] ?>">Читать <i class="fas fa-arrow-right"></i></a><?php endif;?></div></article><?php endforeach;?></div></section>
 </div></section>

<section id="start" class="start"><div class="container"><div class="section-header"><h2 class="section-title">Как начать <span class="highlight">игру</span></h2><p class="section-subtitle">Три шага до первого приключения</p></div><div class="steps"><article class="step"><div class="step-icon"><i class="fas fa-user-plus"></i><div class="step-number">1</div></div><h3>Создайте аккаунт</h3><p>Единый профиль для сайта, лаунчера и серверов.</p><a href="<?= $isLoggedIn?'/pages/profile.php':'/api/register.php' ?>" class="step-link"><?= $isLoggedIn?'Ваш профиль':'Регистрация' ?> →</a></article><article class="step"><div class="step-icon"><i class="fas fa-download"></i><div class="step-number">2</div></div><h3>Установите лаунчер</h3><p>Официальный клиент автоматически подготовит сборку.</p><a href="/pages/launcher.php" class="step-link">Открыть →</a></article><article class="step"><div class="step-icon"><i class="fas fa-play"></i><div class="step-number">3</div></div><h3>Выберите модпак</h3><p>Сравните версии, ключевые моды и требования к компьютеру.</p><a href="/pages/servers.php" class="step-link">Сборки →</a></article></div></div></section>

<?php if(!$isLoggedIn):?><section class="register"><div class="container"><div class="register-content"><div class="register-card"><div class="register-card-header"><div class="register-icon"><i class="fas fa-user-plus"></i></div><h3>Начните путешествие</h3><p>Создайте аккаунт DeepWorld и получите доступ ко всем сервисам проекта.</p></div><div class="dw-public-actions"><a class="btn btn-primary btn-large" href="/api/register.php"><i class="fas fa-rocket"></i> Зарегистрироваться</a><a class="btn btn-outline btn-large" href="/api/login.php"><i class="fas fa-sign-in-alt"></i> Войти</a></div></div><div class="register-benefits"><div class="benefits-header"><h3>Возможности аккаунта</h3><p>Единая точка входа в экосистему DeepWorld</p></div><div class="benefits-list"><div class="benefit-item"><div class="benefit-icon"><i class="fas fa-download"></i></div><div class="benefit-content"><h4>Доступ к лаунчеру</h4><p>Безопасная авторизация и обновления.</p></div></div><div class="benefit-item"><div class="benefit-icon"><i class="fas fa-shirt"></i></div><div class="benefit-content"><h4>Скин и аватар</h4><p>Персональный внешний вид профиля.</p></div></div><div class="benefit-item"><div class="benefit-icon"><i class="fas fa-shield-halved"></i></div><div class="benefit-content"><h4>Контроль безопасности</h4><p>Пароль и активные сессии под контролем.</p></div></div></div></div></div></div></section><?php endif;?>
</main>
<?php require_once app_path('includes/footer.php'); ?>
