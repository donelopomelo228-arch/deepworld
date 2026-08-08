<?php
declare(strict_types=1);
require_once dirname(__DIR__, 3) . '/config/bootstrap.php';
require_method('GET');
$user = launcher_require_access_user();
$channel = strtolower(trim((string) ($_GET['channel'] ?? 'stable')));
if (!launcher_channel_is_valid($channel)) $channel = 'stable';
$catalog = launcher_catalog($channel);
json_success([
    'channel' => $channel,
    'user' => launcher_user_payload($user),
    // servers — основное имя (сервер со своим клиентом).
    // modpacks — совместимость со старыми клиентами лаунчера.
    'servers' => $catalog,
    'modpacks' => $catalog,
    'generated_at' => gmdate(DATE_ATOM),
]);
