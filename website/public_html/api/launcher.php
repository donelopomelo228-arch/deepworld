<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/bootstrap.php';
require_method('GET');
$action = (string) ($_GET['action'] ?? 'info');
if ($action === 'versions') {
    $versions = db_table_exists('launcher_versions')
        ? db()->query('SELECT id,version,title,type,changelog,release_date,is_current FROM launcher_versions ORDER BY release_date DESC,id DESC LIMIT 20')->fetchAll(PDO::FETCH_ASSOC)
        : [];
    json_success(['versions' => $versions, 'api' => '/api/launcher/v1']);
}
json_success([
    'deprecated' => true,
    'message' => 'Используйте Launcher API v1.',
    'api_base' => APP_URL . '/api/launcher/v1',
    'health' => APP_URL . '/api/launcher/v1/health.php',
]);
