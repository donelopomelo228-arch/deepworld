<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/bootstrap.php';
require_admin();

$pageTitle = 'Управление новостями — DeepWorld';
$pageDescription = 'Публикации проекта DeepWorld.';
$pageRobots = 'noindex,nofollow';
$message = '';
$error = '';

if (!db_table_exists('news')) {
    $error = 'Таблица news отсутствует. Сначала обновите структуру базы данных.';
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && db_table_exists('news')) {
    verify_csrf_or_fail();
    $action = (string)($_POST['action'] ?? 'save');
    $id = max(0, (int)($_POST['id'] ?? 0));
    try {
        if ($action === 'delete') {
            if ($id < 1) throw new RuntimeException('Новость не выбрана.');
            db()->prepare('DELETE FROM news WHERE id = ?')->execute([$id]);
            $message = 'Новость удалена.';
        } elseif ($action === 'toggle') {
            if ($id < 1) throw new RuntimeException('Новость не выбрана.');
            $stmt = db()->prepare('SELECT title,content,is_published FROM news WHERE id=? LIMIT 1');
            $stmt->execute([$id]);
            $current = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$current) throw new RuntimeException('Новость не найдена.');
            $newPublished = empty($current['is_published']) ? 1 : 0;
            db()->prepare('UPDATE news SET is_published=?,updated_at=NOW() WHERE id=?')->execute([$newPublished,$id]);
            if ($newPublished === 1) {
                $excerpt = trim((string)preg_replace('/\s+/u', ' ', strip_tags((string)$current['content'])));
                notification_broadcast('news', (string)$current['title'], mb_strimwidth($excerpt, 0, 240, '…'), '/pages/news.php?id=' . $id, 'fa-newspaper', 'normal', null, 'news-published-' . $id, current_user_id());
            }
            $message = 'Статус публикации изменён.';
        } else {
            $title = trim((string)($_POST['title'] ?? ''));
            $content = trim((string)($_POST['content'] ?? ''));
            $imageUrl = trim((string)($_POST['image_url'] ?? ''));
            $publishedAt = trim((string)($_POST['published_at'] ?? ''));
            $isPublished = isset($_POST['is_published']) ? 1 : 0;
            if (mb_strlen($title) < 3 || mb_strlen($title) > 200) throw new RuntimeException('Заголовок должен содержать от 3 до 200 символов.');
            if (mb_strlen($content) < 20) throw new RuntimeException('Текст новости слишком короткий.');
            if ($imageUrl !== '' && !filter_var($imageUrl, FILTER_VALIDATE_URL) && !str_starts_with($imageUrl, '/')) throw new RuntimeException('Укажите корректный URL изображения.');
            $publishedSql = $publishedAt !== '' ? date('Y-m-d H:i:s', strtotime($publishedAt)) : date('Y-m-d H:i:s');
            $wasPublished = false;
            if ($id > 0) {
                $previousStmt = db()->prepare('SELECT is_published FROM news WHERE id=? LIMIT 1');
                $previousStmt->execute([$id]);
                $wasPublished = (bool)$previousStmt->fetchColumn();
                $stmt = db()->prepare('UPDATE news SET title=?, content=?, image_url=?, published_at=?, is_published=?, updated_at=NOW() WHERE id=?');
                $stmt->execute([$title,$content,$imageUrl ?: null,$publishedSql,$isPublished,$id]);
                $message = 'Новость обновлена.';
            } else {
                $stmt = db()->prepare('INSERT INTO news(title,content,author_id,image_url,published_at,is_published) VALUES(?,?,?,?,?,?)');
                $stmt->execute([$title,$content,current_user_id(),$imageUrl ?: null,$publishedSql,$isPublished]);
                $message = 'Новость создана.';
                $id = (int)db()->lastInsertId();
            }
            if ($isPublished === 1 && !$wasPublished) {
                $excerpt = trim((string)preg_replace('/\s+/u', ' ', strip_tags($content)));
                notification_broadcast('news', $title, mb_strimwidth($excerpt, 0, 240, '…'), '/pages/news.php?id=' . $id, 'fa-newspaper', 'normal', null, 'news-published-' . $id, current_user_id());
            }
        }
    } catch (Throwable $e) {
        $error = $e instanceof RuntimeException ? $e->getMessage() : 'Не удалось сохранить изменения.';
        error_log('Admin news: ' . $e->getMessage());
    }
}

$editId = max(0, (int)($_GET['edit'] ?? 0));
$edit = null;
$news = [];
if (db_table_exists('news')) {
    try {
        if ($editId) {
            $stmt = db()->prepare('SELECT * FROM news WHERE id=? LIMIT 1');
            $stmt->execute([$editId]);
            $edit = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
        }
        $news = db()->query('SELECT n.*,u.username AS author FROM news n LEFT JOIN users u ON u.id=n.author_id ORDER BY n.published_at DESC,n.id DESC LIMIT 100')->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {
        $error = 'Не удалось получить список новостей.';
        error_log('Admin news list: ' . $e->getMessage());
    }
}

require_once app_path('includes/header.php');
?>
<main class="dw-account-page"><div class="container">
<section class="dw-account-hero"><div><span class="dw-eyebrow"><i class="fas fa-newspaper"></i> Администрирование</span><h1 class="dw-account-title">Новости проекта</h1><p class="dw-account-email">Создание и публикация объявлений на главной странице.</p></div><a class="btn btn-outline" href="/pages/admin.php">К панели</a></section>
<?php if($message):?><div class="dw-alert dw-alert-success"><i class="fas fa-circle-check"></i><div><?=e($message)?></div></div><?php endif;?>
<?php if($error):?><div class="dw-alert dw-alert-error"><i class="fas fa-circle-exclamation"></i><div><?=e($error)?><?php if(!db_table_exists('news')):?><br><a href="/pages/admin_database.php">Открыть проверку базы данных</a><?php endif;?></div></div><?php endif;?>
<?php if(db_table_exists('news')):?>
<section class="dw-settings-card"><div class="dw-section-heading"><div><h2><?= $edit?'Редактирование новости':'Новая новость' ?></h2><p style="color:var(--dw-muted)">Публикацию можно сохранить как черновик.</p></div><?php if($edit):?><a class="btn btn-outline" href="/pages/admin_news.php">Новая</a><?php endif;?></div>
<form method="post" data-loading-form><?=csrf_field()?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= (int)($edit['id']??0) ?>">
<div class="dw-field"><label for="title">Заголовок</label><input id="title" name="title" maxlength="200" required value="<?=e($edit['title']??'')?>"></div>
<div class="dw-field" style="margin-top:18px"><label for="content">Текст</label><textarea id="content" name="content" rows="12" required><?=e($edit['content']??'')?></textarea></div>
<div class="dw-form-grid" style="margin-top:18px"><div class="dw-field"><label for="image_url">Изображение (URL или путь)</label><input id="image_url" name="image_url" value="<?=e($edit['image_url']??'')?>" placeholder="/images/news.jpg"></div><div class="dw-field"><label for="published_at">Дата публикации</label><input id="published_at" type="datetime-local" name="published_at" value="<?= !empty($edit['published_at'])?e(date('Y-m-d\TH:i',strtotime($edit['published_at']))):e(date('Y-m-d\TH:i')) ?>"></div></div>
<label class="dw-check" style="margin-top:18px"><input type="checkbox" name="is_published" <?= !empty($edit['is_published'])?'checked':'' ?>><span>Опубликовать на сайте</span></label>
<div class="dw-public-actions" style="justify-content:flex-start"><button class="btn btn-primary" type="submit"><i class="fas fa-floppy-disk"></i> Сохранить</button></div></form></section>
<section class="dw-panel" style="margin-top:22px"><div class="dw-panel-heading"><h2>Все новости</h2><span><?=count($news)?> записей</span></div><div style="overflow:auto"><table style="width:100%"><thead><tr><th>Название</th><th>Автор</th><th>Дата</th><th>Статус</th><th>Действия</th></tr></thead><tbody>
<?php foreach($news as $item):?><tr><td><strong><?=e($item['title'])?></strong><br><small><?= (int)($item['views']??0) ?> просмотров</small></td><td><?=e($item['author']??'DeepWorld')?></td><td><?=e(date('d.m.Y H:i',strtotime($item['published_at'])))?></td><td><span class="dw-status-badge <?=!empty($item['is_published'])?'is-online':'is-maintenance'?>"><?=!empty($item['is_published'])?'Опубликована':'Черновик'?></span></td><td><div style="display:flex;gap:7px;flex-wrap:wrap"><a class="btn btn-outline" href="?edit=<?=(int)$item['id']?>">Изменить</a><form method="post"><?=csrf_field()?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?=(int)$item['id']?>"><button class="btn btn-outline" type="submit">Статус</button></form><form method="post" onsubmit="return confirm('Удалить новость?')"><?=csrf_field()?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?=(int)$item['id']?>"><button class="btn btn-outline" type="submit">Удалить</button></form></div></td></tr><?php endforeach;?>
<?php if(!$news):?><tr><td colspan="5">Новостей пока нет.</td></tr><?php endif;?></tbody></table></div></section>
<?php endif;?></div></main>
<?php require_once app_path('includes/footer.php'); ?>
