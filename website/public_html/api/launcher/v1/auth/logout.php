<?php
declare(strict_types=1);
require_once dirname(__DIR__, 4) . '/config/bootstrap.php';
require_post();
$token = launcher_bearer_token();
if ($token !== '') launcher_revoke_access_token($token);
json_success([], 'Сессия завершена.');
