<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/bootstrap.php';
require_post();
verify_csrf_or_fail();
auth_logout(true);
