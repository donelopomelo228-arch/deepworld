<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/bootstrap.php';
require_once app_path('includes/forum.php');

$action = (string) ($_GET['action'] ?? 'start');

if ($action === 'start') {
    require_auth();
    if (!forum_oauth_configured()) {
        redirect('/pages/forum.php?status=not_configured');
    }
    $state = random_token(24);
    $_SESSION['_forum_oauth_state'] = $state;
    $_SESSION['_forum_oauth_started_at'] = time();
    header('Location: ' . forum_oauth_authorize_url($state), true, 302);
    exit;
}

if ($action === 'callback') {
    require_auth();
    $state = (string) ($_GET['state'] ?? '');
    $expected = (string) ($_SESSION['_forum_oauth_state'] ?? '');
    $started = (int) ($_SESSION['_forum_oauth_started_at'] ?? 0);
    unset($_SESSION['_forum_oauth_state'], $_SESSION['_forum_oauth_started_at']);

    if ($expected === '' || !secure_equals($expected, $state) || (time() - $started) > 900) {
        redirect('/pages/forum.php?status=invalid_state');
    }
    if (isset($_GET['error'])) {
        redirect('/pages/forum.php?status=cancelled');
    }

    $code = trim((string) ($_GET['code'] ?? ''));
    if ($code === '') {
        redirect('/pages/forum.php?status=no_code');
    }

    $tokenResult = forum_oauth_exchange_code($code);
    if (!$tokenResult['ok']) {
        error_log('Forum OAuth token: ' . $tokenResult['error']);
        redirect('/pages/forum.php?status=token_error');
    }

    $accessToken = (string) ($tokenResult['data']['access_token'] ?? '');
    if ($accessToken === '') {
        redirect('/pages/forum.php?status=token_error');
    }

    $me = forum_oauth_request('GET', 'core/me', $accessToken);
    if (!$me['ok']) {
        error_log('Forum OAuth me: ' . $me['error']);
        redirect('/pages/forum.php?status=profile_error');
    }

    $memberId = (int) ($me['data']['id'] ?? 0);
    if ($memberId < 1) {
        redirect('/pages/forum.php?status=profile_error');
    }

    $expiresIn = max(60, (int) ($tokenResult['data']['expires_in'] ?? 3600));
    $refreshToken = (string) ($tokenResult['data']['refresh_token'] ?? '');
    $scopes = (string) ($tokenResult['data']['scope'] ?? FORUM_OAUTH_SCOPES);

    try {
        $stmt = db()->prepare(
            'INSERT INTO forum_account_links(user_id,forum_member_id,forum_name,forum_email,access_token_ciphertext,refresh_token_ciphertext,scopes,token_expires_at,last_synced_at,created_at,updated_at)
             VALUES(?,?,?,?,?,?,?,?,NOW(),NOW(),NOW())
             ON DUPLICATE KEY UPDATE forum_member_id=VALUES(forum_member_id),forum_name=VALUES(forum_name),forum_email=VALUES(forum_email),access_token_ciphertext=VALUES(access_token_ciphertext),refresh_token_ciphertext=VALUES(refresh_token_ciphertext),scopes=VALUES(scopes),token_expires_at=VALUES(token_expires_at),last_synced_at=NOW(),updated_at=NOW()'
        );
        $stmt->execute([
            current_user_id(),
            $memberId,
            (string) ($me['data']['name'] ?? $me['data']['displayName'] ?? ''),
            (string) ($me['data']['email'] ?? ''),
            app_encrypt($accessToken),
            $refreshToken !== '' ? app_encrypt($refreshToken) : null,
            $scopes,
            date('Y-m-d H:i:s', time() + $expiresIn),
        ]);
        forum_record_sync_job('member_linked', ['forum_member_id' => $memberId], current_user_id());
        user_log_activity(current_user_id(), 'forum_link', 'Привязан аккаунт форума');
        redirect('/pages/forum.php?status=linked');
    } catch (Throwable $exception) {
        error_log('Forum OAuth store: ' . $exception->getMessage());
        redirect('/pages/forum.php?status=store_error');
    }
}

if ($action === 'unlink') {
    require_auth();
    require_post();
    verify_csrf_or_fail();
    if (db_table_exists('forum_account_links')) {
        db()->prepare('DELETE FROM forum_account_links WHERE user_id=?')->execute([current_user_id()]);
    }
    user_log_activity(current_user_id(), 'forum_unlink', 'Отвязан аккаунт форума');
    redirect('/pages/forum.php?status=unlinked');
}

http_response_code(404);
exit('Not Found');
