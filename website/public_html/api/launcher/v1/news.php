<?php
declare(strict_types=1);
require_once dirname(__DIR__, 3) . '/config/bootstrap.php';
require_method('GET');
launcher_require_access_user();
$items = [];
if (db_table_exists('news')) {
    $items = db()->query(
        'SELECT id,title,content,image_url,published_at FROM news
         WHERE is_published=1 AND published_at<=NOW() ORDER BY published_at DESC,id DESC LIMIT 8'
    )->fetchAll(PDO::FETCH_ASSOC);
}
foreach ($items as &$item) {
    $item['id'] = (int) $item['id'];
    $item['excerpt'] = mb_substr(trim(strip_tags((string) $item['content'])), 0, 280);
    unset($item['content']);
}
unset($item);
json_success(['news' => $items]);
