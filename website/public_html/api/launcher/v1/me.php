<?php
declare(strict_types=1);
require_once dirname(__DIR__, 3) . '/config/bootstrap.php';
require_method('GET');
$user = launcher_require_access_user();
json_success(['user' => launcher_user_payload($user)]);
