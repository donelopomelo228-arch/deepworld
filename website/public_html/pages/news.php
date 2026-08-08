<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/bootstrap.php';

$pageTitle = 'Новости DeepWorld';
$pageDescription = 'Обновления разработки, технические работы и события Minecraft-проекта DeepWorld.';

$fallbackNews = [
    ['id'=>0,'title'=>'Разработка DeepWorld продолжается','content'=>'Мы объединяем сайт, личный кабинет, лаунчер и игровые серверы в единую платформу. Следите за обновлениями — здесь будут публиковаться этапы разработки и даты тестирования.','author'=>'Команда DeepWorld','published_at'=>'2026-07-17 12:00:00','image_url'=>'/images/news/dev.png'],
    ['id'=>-1,'title'=>'Единый личный кабинет игрока','content'=>'Профиль игрока получил настройки безопасности, управление активными сессиями, загрузку аватара и скина. Возможности будут расширяться вместе с интеграцией серверов.','author'=>'DeepWorld Dev','published_at'=>'2026-07-15 18:00:00','image_url'=>'/images/news/cabinet.png'],
    ['id'=>-2,'title'=>'Подготовка игрового лаунчера','content'=>'Лаунчер будет автоматически устанавливать сборку, обновлять игровые файлы и подключаться к серверам проекта через единый аккаунт.','author'=>'Команда DeepWorld','published_at'=>'2026-07-12 15:00:00','image_url'=>'/images/news/launcher_prep.png'],
];

$articleId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$article = null;
if ($articleId !== null && $articleId !== false && $articleId > 0 && db_table_exists('news')) {
    try {
        $authorSelect = db_table_exists('users') ? ', u.username AS author' : ", 'DeepWorld' AS author";
        $join = db_table_exists('users') ? ' LEFT JOIN users u ON u.id = n.author_id ' : '';
        $publishedFilter = db_column_exists('news', 'is_published') ? ' AND n.is_published = 1' : '';
        $stmt = db()->prepare("SELECT n.* {$authorSelect} FROM news n {$join} WHERE n.id = ? {$publishedFilter} LIMIT 1");
        $stmt->execute([$articleId]);
        $article = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
        if ($article && db_column_exists('news', 'views')) {
            db()->prepare('UPDATE news SET views = views + 1 WHERE id = ?')->execute([$articleId]);
        }
    } catch (Throwable $e) {
        error_log('News article: ' . $e->getMessage());
    }
}

$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 9;
$news = [];
$total = 0;
if (!$article && db_table_exists('news')) {
    try {
        $publishedFilter = db_column_exists('news', 'is_published') ? ' WHERE n.is_published = 1' : '';
        $total = (int)db()->query("SELECT COUNT(*) FROM news n{$publishedFilter}")->fetchColumn();
        $authorSelect = db_table_exists('users') ? ', u.username AS author' : ", 'DeepWorld' AS author";
        $join = db_table_exists('users') ? ' LEFT JOIN users u ON u.id = n.author_id ' : '';
        $offset = ($page - 1) * $perPage;
        $stmt = db()->prepare("SELECT n.* {$authorSelect} FROM news n {$join} {$publishedFilter} ORDER BY n.published_at DESC LIMIT :limit OFFSET :offset");
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        $news = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {
        error_log('News list: ' . $e->getMessage());
    }
}
if (!$article && !$news) {
    $news = $fallbackNews;
    $total = count($news);
}
$totalPages = max(1, (int)ceil($total / $perPage));
require_once app_path('includes/header.php');
?>
<main class="dw-public-page">
<?php if ($article): ?>
    <section class="dw-public-hero">
        <div class="container dw-public-hero-inner">
            <span class="dw-section-kicker">Новость проекта</span>
            <h1><?= e($article['title'] ?? 'Новость DeepWorld') ?></h1>
            <p><?= e($article['author'] ?? 'DeepWorld') ?> · <?= e(date('d.m.Y', strtotime((string)($article['published_at'] ?? 'now')))) ?></p>
        </div>
    </section>
    <div class="container dw-public-content">
        <nav class="dw-breadcrumbs"><a href="/index.php">Главная</a><i class="fas fa-chevron-right"></i><a href="/pages/news.php">Новости</a><i class="fas fa-chevron-right"></i><span><?= e($article['title'] ?? '') ?></span></nav>
        <article class="dw-article">
            <?php if (!empty($article['image_url'])): ?><div class="dw-news-image"><img src="<?= e($article['image_url']) ?>" alt="" loading="lazy"></div><?php endif; ?>
            <div class="dw-article-content"><?= nl2br(e($article['content'] ?? '')) ?></div>
        </article>
        <div class="dw-public-actions"><a class="btn btn-outline" href="/pages/news.php"><i class="fas fa-arrow-left"></i> Все новости</a></div>
    </div>
<?php else: ?>
    <section class="dw-public-hero">
        <div class="container dw-public-hero-inner">
            <span class="dw-section-kicker">Журнал разработки</span>
            <h1>Новости DeepWorld</h1>
            <p>Обновления сайта и лаунчера, статусы серверов, события и важные объявления команды.</p>
        </div>
    </section>
    <div class="container dw-public-content">
        <section class="dw-public-section">
            <div class="dw-section-heading"><div><span class="dw-section-kicker">Последние публикации</span><h2>Что происходит в проекте</h2></div></div>
            <div class="dw-news-grid">
                <?php foreach ($news as $item):
                    $content = trim(strip_tags((string)($item['content'] ?? '')));
                    $summary = mb_strlen($content) > 180 ? mb_substr($content, 0, 177) . '…' : $content;
                    $id = (int)($item['id'] ?? 0);
                ?>
                <article class="dw-news-card">
                    <div class="dw-news-image">
                        <?php if (!empty($item['image_url'])): ?><img src="<?= e($item['image_url']) ?>" alt="" loading="lazy"><?php else: ?><i class="fas fa-newspaper"></i><?php endif; ?>
                    </div>
                    <div class="dw-news-body">
                        <div class="dw-news-meta"><span><i class="fas fa-calendar"></i> <?= e(date('d.m.Y', strtotime((string)($item['published_at'] ?? 'now')))) ?></span><span><i class="fas fa-user"></i> <?= e($item['author'] ?? 'DeepWorld') ?></span></div>
                        <h2><?= e($item['title'] ?? 'Новость') ?></h2>
                        <p><?= e($summary) ?></p>
                        <?php if ($id > 0): ?><a class="dw-news-link" href="/pages/news.php?id=<?= $id ?>">Читать полностью <i class="fas fa-arrow-right"></i></a><?php else: ?><span class="dw-section-kicker">Официальное объявление</span><?php endif; ?>
                    </div>
                </article>
                <?php endforeach; ?>
            </div>
            <?php if ($totalPages > 1): ?>
            <nav class="dw-pagination" aria-label="Страницы новостей">
                <?php for ($i=1;$i<=$totalPages;$i++): ?><a class="<?= $i===$page?'active':'' ?>" href="?page=<?= $i ?>"><?= $i ?></a><?php endfor; ?>
            </nav>
            <?php endif; ?>
        </section>
    </div>
<?php endif; ?>
</main>
<?php require_once app_path('includes/footer.php'); ?>
