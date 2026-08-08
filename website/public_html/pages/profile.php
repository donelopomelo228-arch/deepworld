<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/bootstrap.php';

$requestedUsername = trim((string)($_GET['username'] ?? ''));
if ($requestedUsername === '' && !is_authenticated()) {
    redirect('/api/login.php?redirect=/pages/profile.php');
}

try {
    if ($requestedUsername !== '') {
        $stmt = db()->prepare('SELECT id,username,email,role,is_active,status,bio,avatar,skin,created_at,last_login FROM users WHERE username=? LIMIT 1');
        $stmt->execute([$requestedUsername]);
    } else {
        $stmt = db()->prepare('SELECT id,username,email,role,is_active,status,bio,avatar,skin,created_at,last_login FROM users WHERE id=? LIMIT 1');
        $stmt->execute([current_user_id()]);
    }
    $profile = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
} catch (Throwable $e) {
    error_log('Profile page: ' . $e->getMessage());
    $profile = null;
}

if (!$profile) {
    http_response_code(404);
    $pageTitle = 'Профиль не найден — DeepWorld';
    $pageRobots = 'noindex,nofollow';
    require_once app_path('includes/header.php');
    echo '<main class="dw-error-page"><div class="container"><div class="dw-error-code">404</div><h1>Профиль не найден</h1><p>Пользователь не существует или профиль пока недоступен.</p><div class="dw-public-actions"><a class="btn btn-primary" href="/index.php">На главную</a></div></div></main>';
    require_once app_path('includes/footer.php');
    exit;
}

$profile += ['role'=>'user','bio'=>'','avatar'=>'','skin'=>'','created_at'=>null,'last_login'=>null,'is_active'=>1];
$isOwn = is_authenticated() && (int)$profile['id'] === current_user_id();
if ($isOwn && $requestedUsername === '') {
    redirect('/pages/dashboard.php');
}
$pageTitle = 'Профиль ' . $profile['username'] . ' — DeepWorld';
$pageDescription = 'Профиль игрока ' . $profile['username'] . ' в DeepWorld.';
$pageRobots = 'index,follow';

$normalizeAsset = static function (?string $value, string $folder, string $fallback): string {
    $value = trim((string)$value);
    if ($value === '') return $fallback;
    if (preg_match('~^https?://~i', $value) || str_starts_with($value, '/')) return $value;
    return '/' . trim($folder, '/') . '/' . basename($value);
};
$avatar = $normalizeAsset($profile['avatar'], 'uploads/avatars', '/assets/default-avatar.png');
$skin = $normalizeAsset($profile['skin'], 'uploads/skins', '');
$stats = ['activities'=>0,'logins'=>0,'sessions'=>0];
try {
    if (db_table_exists('user_activity')) {
        $stmt=db()->prepare('SELECT COUNT(*) FROM user_activity WHERE user_id=?');$stmt->execute([(int)$profile['id']]);$stats['activities']=(int)$stmt->fetchColumn();
    }
    if (db_table_exists('login_history')) {
        $stmt=db()->prepare('SELECT COUNT(*) FROM login_history WHERE user_id=? AND success=1');$stmt->execute([(int)$profile['id']]);$stats['logins']=(int)$stmt->fetchColumn();
    }
    if ($isOwn && db_table_exists('user_sessions')) {
        $stmt=db()->prepare('SELECT COUNT(*) FROM user_sessions WHERE user_id=? AND expires_at>NOW()');$stmt->execute([(int)$profile['id']]);$stats['sessions']=(int)$stmt->fetchColumn()+1;
    }
} catch (Throwable $e) { error_log('Profile stats: '.$e->getMessage()); }
require_once app_path('includes/header.php');
?>
<main class="dw-public-page">
  <section class="dw-public-hero">
    <div class="container dw-public-hero-inner">
      <span class="dw-section-kicker">Профиль игрока</span>
      <h1><?= e($profile['username']) ?></h1>
      <p><?= e($profile['bio'] ?: 'Исследователь мира DeepWorld.') ?></p>
      <?php if ($isOwn): ?><div class="dw-public-actions"><a class="btn btn-primary" href="/pages/account_settings.php"><i class="fas fa-user-pen"></i> Редактировать профиль</a><a class="btn btn-outline" href="/pages/dashboard.php"><i class="fas fa-gauge"></i> Личный кабинет</a></div><?php endif; ?>
    </div>
  </section>
  <div class="container dw-public-content">
    <div class="dw-profile-layout">
      <aside class="dw-profile-card dw-profile-main">
        <div class="dw-profile-avatar"><img src="<?= e($avatar) ?>" alt="Аватар <?= e($profile['username']) ?>"></div>
        <h1><?= e($profile['username']) ?></h1>
        <?php if ($isOwn || is_admin()): ?><p><?= e((string) ($profile['email'] ?? '')) ?></p><?php endif; ?>
        <?php $profileRole = (string) ($profile['role'] ?? 'user'); $profileIcons = ['admin'=>'crown','moderator'=>'shield-halved','support'=>'headset','user'=>'user']; ?>
        <span class="dw-role-badge <?= $profileRole === 'admin' ? 'is-admin' : '' ?>"><i class="fas fa-<?= e($profileIcons[$profileRole] ?? 'user') ?>"></i> <?= e(user_role_label($profileRole)) ?></span>
        <div class="dw-profile-details" style="margin-top:20px">
          <div class="dw-profile-detail"><small>Аккаунт создан</small><strong><?= !empty($profile['created_at']) ? e(date('d.m.Y',strtotime($profile['created_at']))) : 'Не указано' ?></strong></div>
          <div class="dw-profile-detail"><small>Статус</small><strong><?= (int)($profile['is_active'] ?? 1) === 1 ? 'Активен' : 'Ограничен' ?></strong></div>
        </div>
      </aside>
      <div class="dw-public-content" style="padding-top:0;gap:22px">
        <section class="dw-profile-card">
          <div class="dw-section-heading"><div><span class="dw-section-kicker">Статистика</span><h2>Активность аккаунта</h2></div></div>
          <div class="dw-profile-details">
            <div class="dw-profile-detail"><small>Успешных входов</small><strong><?= $stats['logins'] ?></strong></div>
            <div class="dw-profile-detail"><small>Действий в профиле</small><strong><?= $stats['activities'] ?></strong></div>
            <?php if ($isOwn): ?><div class="dw-profile-detail"><small>Активных сессий</small><strong><?= $stats['sessions'] ?></strong></div><?php endif; ?>
            <div class="dw-profile-detail"><small>Последний вход</small><strong><?= !empty($profile['last_login']) ? e(date('d.m.Y H:i',strtotime($profile['last_login']))) : 'Нет данных' ?></strong></div>
          </div>
        </section>
        <section class="dw-profile-card">
          <div class="dw-section-heading"><div><span class="dw-section-kicker">Внешний вид</span><h2>Игровой скин</h2></div></div>
          <div class="dw-skin-preview">
            <?php if ($skin): ?><img src="<?= e($skin) ?>" alt="Скин <?= e($profile['username']) ?>"><?php else: ?><div class="dw-empty-state" style="border:0"><i class="fas fa-shirt"></i><h3>Скин не загружен</h3><p><?= $isOwn ? 'Загрузите его в настройках аккаунта.' : 'Игрок пока не настроил внешний вид.' ?></p></div><?php endif; ?>
          </div>
        </section>
      </div>
    </div>
  </div>
</main>
<?php require_once app_path('includes/footer.php'); ?>
