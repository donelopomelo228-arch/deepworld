<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/bootstrap.php';

$limit = max(1, min(50, (int)($_GET['limit'] ?? 6)));
$offset = max(0, (int)($_GET['offset'] ?? 0));
if (!db_table_exists('news')) {
    json_success(['news' => []], 'Новости пока отсутствуют');
}
try {
    $publishedFilter = db_column_exists('news', 'is_published') ? ' WHERE n.is_published = 1' : '';
    $authorSelect = db_table_exists('users') ? ', u.username AS author' : ", 'DeepWorld' AS author";
    $join = db_table_exists('users') ? ' LEFT JOIN users u ON u.id = n.author_id ' : '';
    $stmt = db()->prepare("SELECT n.id,n.title,n.content,n.image_url,n.published_at" . (db_column_exists('news','views') ? ',n.views' : '') . " {$authorSelect} FROM news n {$join} {$publishedFilter} ORDER BY n.published_at DESC LIMIT :limit OFFSET :offset");
    $stmt->bindValue(':limit',$limit,PDO::PARAM_INT);
    $stmt->bindValue(':offset',$offset,PDO::PARAM_INT);
    $stmt->execute();
    json_success(['news'=>$stmt->fetchAll(PDO::FETCH_ASSOC)]);
} catch (Throwable $e) {
    error_log('News API: '.$e->getMessage());
    json_error('Не удалось получить новости',500);
}
