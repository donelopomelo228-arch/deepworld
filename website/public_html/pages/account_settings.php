<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/bootstrap.php';
require_auth();
require_once app_path('includes/forum.php');

$userId = current_user_id();
$message = (string)($_SESSION['success'] ?? $_SESSION['message'] ?? '');
$error = (string)($_SESSION['error'] ?? '');
unset($_SESSION['success'],$_SESSION['message'],$_SESSION['error']);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && isset($_POST['update_profile'])) {
    verify_csrf_or_fail();
    $email = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
    $bio = trim((string)($_POST['bio'] ?? ''));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190) $error = 'Введите корректный email.';
    elseif (mb_strlen($bio)>500) $error='Описание не должно превышать 500 символов.';
    else {
        try {
            $check=db()->prepare('SELECT id FROM users WHERE email=? AND id<>? LIMIT 1');$check->execute([$email,$userId]);
            if ($check->fetch()) $error='Этот email уже используется.';
            else {
                $currentEmailStmt = db()->prepare('SELECT email FROM users WHERE id=? LIMIT 1');
                $currentEmailStmt->execute([$userId]);
                $currentEmail = mb_strtolower((string) ($currentEmailStmt->fetchColumn() ?: ''));
                $emailChanged = !hash_equals($currentEmail, $email);

                $sets=['email=?'];$params=[$email];
                if (db_column_exists('users','bio')){$sets[]='bio=?';$params[]=$bio;}
                if (db_column_exists('users','updated_at'))$sets[]='updated_at=NOW()';
                $params[]=$userId;

                $pdo = db();
                $pdo->beginTransaction();
                try {
                    $pdo->prepare('UPDATE users SET '.implode(',',$sets).' WHERE id=?')->execute($params);
                    if ($emailChanged) user_revoke_auth_sessions((int) $userId);
                    $pdo->commit();
                } catch (Throwable $transactionError) {
                    if ($pdo->inTransaction()) $pdo->rollBack();
                    throw $transactionError;
                }

                $_SESSION['email']=$email;
                if ($emailChanged) delete_remember_cookie();
                $message=$emailChanged
                    ? 'Профиль обновлён. После изменения email сессии лаунчера и других устройств завершены.'
                    : 'Профиль обновлён.';
                user_log_activity(
                    (int) $userId,
                    $emailChanged ? 'email_change' : 'profile_update',
                    $emailChanged ? 'Изменён email и отозваны постоянные сессии' : 'Обновлён профиль'
                );
                if ($emailChanged) {
                    try {
                        notification_user(
                            (int) $userId,
                            'security',
                            'Email аккаунта изменён',
                            'Для защиты аккаунта сессии лаунчера и других устройств были завершены.',
                            '/pages/account_settings.php#settings-security',
                            'fa-envelope-circle-check',
                            'high',
                            null,
                            'email-change-' . $userId . '-' . time()
                        );
                    } catch (Throwable $notificationError) {
                        error_log('Email change notification [' . request_id() . ']: ' . $notificationError->getMessage());
                    }
                }
                try {
                    if (forum_account_link((int) $userId) !== null) {
                        forum_record_sync_job('profile_updated', [
                            'email' => $email,
                            'bio' => $bio,
                            'username' => (string) ($user['username'] ?? ''),
                        ], (int) $userId);
                    }
                } catch (Throwable $forumError) {
                    error_log('Forum profile sync [' . request_id() . ']: ' . $forumError->getMessage());
                }
            }
        } catch(Throwable $e){error_log('Profile update: '.$e->getMessage());$error='Не удалось обновить профиль.';}
    }
}

$user=user_find_by_id((int)$userId);
if(!$user){logout();}
$user += ['bio'=>'','avatar'=>'','skin'=>'','telegram_chat_id'=>'','created_at'=>null,'role'=>'user'];
$asset=static function($value,$folder,$fallback){$value=trim((string)$value);if($value==='')return $fallback;if(preg_match('~^https?://~i',$value)||str_starts_with($value,'/'))return $value;return '/'.$folder.'/'.basename($value);};
$avatar=$asset($user['avatar'],'uploads/avatars','/assets/default-avatar.png');
$skin=$asset($user['skin'],'uploads/skins','');
$roleValue = (string)($user['role'] ?? 'user');
$roleLabel = user_role_label($roleValue);
$roleIcon = match ($roleValue) { 'admin' => 'fa-crown', 'moderator' => 'fa-shield-halved', 'support' => 'fa-headset', default => 'fa-user' };
$createdLabel = !empty($user['created_at']) ? date('d.m.Y', strtotime((string)$user['created_at'])) : 'недавно';
$pageTitle='Настройки аккаунта — DeepWorld';
$pageDescription='Профиль, внешний вид и безопасность аккаунта DeepWorld.';
$pageRobots='noindex,nofollow';
require_once app_path('includes/header.php');
?>
<main class="dw-account-page dw-cabinet-page dw-settings-page">
  <div class="container">
    <section class="dw-cabinet-hero dw-settings-hero-compact">
      <div class="dw-cabinet-hero-main">
        <div class="dw-account-avatar"><img id="settingsAvatar" src="<?= e($avatar) ?>" data-fallback="/assets/default-avatar.png" alt="Аватар <?= e($user['username']) ?>" onerror="this.src='/assets/default-avatar.png'"></div>
        <div class="dw-cabinet-identity">
          <span class="dw-eyebrow"><i class="fas fa-gear"></i> Настройки</span>
          <h1 class="dw-account-title"><?= e($user['username']) ?></h1>
          <p class="dw-cabinet-bio">Профиль, внешний вид, безопасность и подключения.</p>
          <div class="dw-cabinet-badges">
            <span class="dw-role-badge <?= $roleValue === 'admin' ? 'is-admin' : '' ?>"><i class="fas <?= e($roleIcon) ?>"></i> <?= e($roleLabel) ?></span>
          </div>
          <div class="dw-cabinet-meta">
            <span><i class="fas fa-envelope"></i> <?= e($user['email']) ?></span>
            <span><i class="fas fa-calendar"></i> с <?= e($createdLabel) ?></span>
          </div>
        </div>
      </div>
      <div class="dw-cabinet-hero-side">
        <div class="dw-cabinet-hero-actions">
          <a class="btn btn-outline" href="/pages/dashboard.php"><i class="fas fa-gauge-high"></i> Кабинет</a>
          <a class="btn btn-primary" href="/pages/dashboard.php"><i class="fas fa-id-card"></i> Профиль</a>
        </div>
      </div>
    </section>

    <?php if($message):?><div class="dw-alert dw-alert-success"><i class="fas fa-circle-check"></i><div><?= e($message) ?></div></div><?php endif;?>
    <?php if($error):?><div class="dw-alert dw-alert-error"><i class="fas fa-circle-exclamation"></i><div><?= e($error) ?></div></div><?php endif;?>

    <div class="dw-settings-workspace" data-tabs>
      <nav class="dw-cabinet-links dw-settings-tabbar" role="tablist" aria-label="Разделы настроек">
        <button class="active" type="button" role="tab" aria-controls="settings-profile" data-tab-target="#settings-profile">
          <i class="fas fa-user"></i><span>Профиль</span>
        </button>
        <button type="button" role="tab" aria-controls="settings-appearance" data-tab-target="#settings-appearance">
          <i class="fas fa-shirt"></i><span>Внешний вид</span>
        </button>
        <button type="button" role="tab" aria-controls="settings-security" data-tab-target="#settings-security">
          <i class="fas fa-shield-halved"></i><span>Безопасность</span>
        </button>
        <button type="button" role="tab" aria-controls="settings-connections" data-tab-target="#settings-connections">
          <i class="fas fa-link"></i><span>Подключения</span>
        </button>
      </nav>

      <div class="dw-settings-stage">
        <section id="settings-profile" class="dw-settings-panel active" role="tabpanel" data-tab-panel>
          <section class="dw-panel">
            <div class="dw-panel-heading">
              <h2><i class="fas fa-user"></i> Основная информация</h2>
            </div>
            <p class="dw-settings-lead">Данные, которые используются на сайте и в профиле игрока.</p>
            <form method="post" data-loading-form>
              <?= csrf_field() ?><input type="hidden" name="update_profile" value="1">
              <div class="dw-form-grid">
                <div class="dw-field"><label for="settings-username">Игровой ник</label><input id="settings-username" value="<?= e($user['username']) ?>" disabled><small>Ник является идентификатором аккаунта и пока не изменяется.</small></div>
                <div class="dw-field"><label for="email">Email</label><input type="email" id="email" name="email" value="<?= e($user['email']) ?>" required maxlength="190" autocomplete="email"><small>Используется для входа и восстановления доступа.</small></div>
              </div>
              <div class="dw-field dw-settings-bio-field"><label for="bio">О себе</label><textarea id="bio" name="bio" rows="3" maxlength="500" placeholder="Расскажите немного о себе и своих интересах в Minecraft"><?= e($user['bio']) ?></textarea><small><span data-bio-counter><?= mb_strlen((string)$user['bio']) ?></span> из 500 символов</small></div>
              <div class="dw-settings-card-footer"><span><i class="fas fa-circle-info"></i> Изменения сразу появятся в профиле.</span><button class="btn btn-primary" type="submit"><i class="fas fa-floppy-disk"></i> Сохранить</button></div>
            </form>
          </section>
        </section>

        <section id="settings-appearance" class="dw-settings-panel" role="tabpanel" data-tab-panel>
          <div class="dw-settings-grid">
            <article class="dw-panel dw-upload-card">
              <div class="dw-panel-heading"><h2><i class="fas fa-image"></i> Аватар</h2></div>
              <p class="dw-settings-lead">JPG, PNG, GIF или WebP до 5 МБ.</p>
              <form action="/api/upload_avatar.php" method="post" enctype="multipart/form-data" data-avatar-upload>
                <?= csrf_field() ?>
                <div class="dw-settings-upload-body">
                  <img class="dw-settings-preview" id="avatarPreview" data-current-avatar src="<?= e($avatar) ?>" data-fallback="/assets/default-avatar.png" alt="Текущий аватар">
                  <div class="dw-field"><label for="avatar">Новое изображение</label><input type="file" id="avatar" name="avatar" accept="image/jpeg,image/png,image/gif,image/webp" data-preview="#avatarPreview" required><small>Квадратное изображение будет выглядеть лучше.</small></div>
                </div>
                <div class="dw-settings-actions"><button class="btn btn-primary" type="submit"><i class="fas fa-upload"></i> Загрузить</button><button class="btn btn-outline" type="button" data-avatar-remove><i class="fas fa-rotate-left"></i> Сбросить</button></div>
              </form>
            </article>

            <article class="dw-panel dw-upload-card">
              <div class="dw-panel-heading"><h2><i class="fas fa-shirt"></i> Игровой скин</h2></div>
              <p class="dw-settings-lead">PNG 64×64 / 64×32 (или HD до 512×512), до 3 МБ.</p>
              <form action="/api/upload_skin.php" method="post" enctype="multipart/form-data" data-skin-upload>
                <?= csrf_field() ?>
                <div class="dw-settings-upload-body is-skin">
                  <?php if ($skin): ?>
                    <canvas class="dw-cabinet-skin-canvas dw-settings-skin-canvas" data-skin-preview="<?= e($skin) ?>" width="120" height="240" role="img" aria-label="Скин"></canvas>
                  <?php else: ?>
                    <div class="dw-cabinet-skin-empty" data-skin-empty><i class="fas fa-user"></i><span>Скин не загружен</span></div>
                  <?php endif; ?>
                  <div class="dw-field"><label for="skin">Новый скин</label><input type="file" id="skin" name="skin" accept="image/png,.png" <?= $skin ? '' : 'required' ?>><small>Только Minecraft PNG-скин. Не загружайте обычные фото.</small></div>
                </div>
                <div class="dw-settings-actions"><button class="btn btn-primary" type="submit"><i class="fas fa-upload"></i> Загрузить</button><?php if($skin):?><button class="btn btn-outline" id="deleteSkin" type="button"><i class="fas fa-trash"></i> Удалить</button><?php endif;?></div>
              </form>
            </article>
          </div>
        </section>

        <section id="settings-security" class="dw-settings-panel" role="tabpanel" data-tab-panel>
          <div class="dw-settings-grid dw-security-grid">
            <article class="dw-panel">
              <div class="dw-panel-heading"><h2><i class="fas fa-key"></i> Пароль</h2></div>
              <p class="dw-settings-lead">Уникальный пароль длиной не менее 8 символов.</p>
              <form id="passwordForm">
                <?= csrf_field() ?>
                <div class="dw-field"><label for="current_password">Текущий пароль</label><input type="password" id="current_password" name="current_password" required autocomplete="current-password"></div>
                <div class="dw-form-grid dw-settings-password-grid"><div class="dw-field"><label for="new_password">Новый пароль</label><input type="password" id="new_password" name="new_password" minlength="8" required autocomplete="new-password"></div><div class="dw-field"><label for="confirm_password">Повторите пароль</label><input type="password" id="confirm_password" name="confirm_password" minlength="8" required autocomplete="new-password"></div></div>
                <button class="btn btn-primary" type="submit"><i class="fas fa-key"></i> Изменить пароль</button>
              </form>
            </article>

            <aside class="dw-panel dw-security-tips">
              <div class="dw-panel-heading"><h2><i class="fas fa-shield-heart"></i> Рекомендации</h2></div>
              <ul>
                <li><i class="fas fa-check"></i><span>Не используйте пароль от других сервисов.</span></li>
                <li><i class="fas fa-check"></i><span>Завершайте незнакомые или старые сессии.</span></li>
                <li><i class="fas fa-check"></i><span>Подключите Telegram для важных уведомлений.</span></li>
              </ul>
            </aside>

            <article class="dw-panel is-wide">
              <div class="dw-panel-heading">
                <h2><i class="fas fa-laptop"></i> Активные сессии</h2>
                <button class="btn btn-outline" type="button" id="refreshSessions"><i class="fas fa-rotate"></i> Обновить</button>
              </div>
              <div id="sessionsList" class="dw-session-list"><div class="dw-empty-state"><i class="fas fa-circle-notch fa-spin"></i><p>Загрузка сессий…</p></div></div>
              <div class="dw-settings-card-footer"><span><i class="fas fa-circle-info"></i> Текущая сессия останется активной.</span><button class="btn btn-outline" type="button" id="terminateOtherSessions"><i class="fas fa-power-off"></i> Завершить остальные</button></div>
            </article>
          </div>
        </section>

        <section id="settings-connections" class="dw-settings-panel" role="tabpanel" data-tab-panel>
          <div class="dw-settings-grid dw-connections-grid">
            <article class="dw-panel dw-connection-card">
              <div class="dw-connection-card-top"><span class="dw-connection-icon is-telegram"><i class="fab fa-telegram-plane"></i></span><span class="dw-connection-status <?= !empty($user['telegram_chat_id']) ? 'is-connected' : '' ?>"><i class="fas <?= !empty($user['telegram_chat_id']) ? 'fa-circle-check' : 'fa-circle' ?>"></i> <?= !empty($user['telegram_chat_id']) ? 'Подключено' : 'Не подключено' ?></span></div>
              <div><h3>Telegram</h3><p>Уведомления о входах и важных изменениях аккаунта.</p></div>
              <?php if(!empty($user['telegram_chat_id'])):?><a class="btn btn-outline" href="/pages/unlink_telegram.php"><i class="fas fa-link-slash"></i> Отключить</a><?php else:?><a class="btn btn-primary" href="/pages/link_telegram.php"><i class="fab fa-telegram"></i> Подключить</a><?php endif;?>
            </article>

            <article class="dw-panel dw-connection-card">
              <div class="dw-connection-card-top"><span class="dw-connection-icon is-data"><i class="fas fa-database"></i></span><span class="dw-connection-status is-ready"><i class="fas fa-circle-check"></i> Доступно</span></div>
              <div><h3>Данные аккаунта</h3><p>Скачайте копию данных профиля в формате JSON.</p></div>
              <a class="btn btn-outline" href="/api/export_my_data.php"><i class="fas fa-file-export"></i> Экспортировать</a>
            </article>
          </div>
        </section>
      </div>
    </div>
  </div>
</main>
<script>
document.addEventListener('DOMContentLoaded',()=>{
 let csrf=window.DeepWorld?.csrfToken||document.querySelector('input[name="csrf_token"]')?.value||'';
 const list=document.getElementById('sessionsList');
 const esc=s=>String(s??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c]));
 async function loadSessions(){
  if(!list)return; list.innerHTML='<div class="dw-empty-state"><i class="fas fa-circle-notch fa-spin"></i><p>Загрузка сессий…</p></div>';
  try{const r=await fetch('/api/account/sessions.php',{headers:{Accept:'application/json'}});const d=await r.json();if(!d.success)throw new Error(d.message||'Ошибка');
   const sessions=d.sessions||[];if(!sessions.length){list.innerHTML='<div class="dw-empty-state"><i class="fas fa-laptop"></i><p>Сессии не найдены.</p></div>';return;}
   list.innerHTML=sessions.map(s=>`<article class="dw-session-card"><div><strong>${esc(s.device||s.user_agent||'Текущий браузер')} ${s.is_current?'<span class="dw-session-current">ТЕКУЩАЯ</span>':''}</strong><p>${esc(s.ip_address||'IP не определён')} · ${esc(s.last_activity||s.created_at||'активна сейчас')}</p></div>${s.is_current?'':`<button class="dw-icon-button" type="button" data-end-session="${Number(s.id)||0}" aria-label="Завершить"><i class="fas fa-xmark"></i></button>`}</article>`).join('');
   list.querySelectorAll('[data-end-session]').forEach(b=>b.addEventListener('click',()=>endSession(b.dataset.endSession)));
  }catch(e){list.innerHTML='<div class="dw-empty-state"><i class="fas fa-triangle-exclamation"></i><p>Не удалось загрузить сессии.</p></div>';}
 }
 async function endSession(id,all=false){const body=new URLSearchParams({csrf_token:csrf});if(all)body.set('terminate_all','1');else body.set('session_id',id);try{const r=await fetch('/api/account/terminate_session.php',{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded','X-CSRF-Token':csrf,Accept:'application/json'},body});const d=await r.json();if(!d.success)throw new Error(d.message);showNotification(d.message||'Готово','success');loadSessions();}catch(e){showNotification(e.message||'Ошибка','error');}}
 document.getElementById('refreshSessions')?.addEventListener('click',loadSessions);document.getElementById('terminateOtherSessions')?.addEventListener('click',()=>endSession('',true));document.getElementById('deleteSkin')?.addEventListener('click',async()=>{if(!confirm('Удалить текущий игровой скин?'))return;try{const body=new URLSearchParams({csrf_token:csrf});const r=await fetch('/api/delete_skin.php',{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded','X-CSRF-Token':csrf,Accept:'application/json'},body});const d=await r.json();if(!d.success)throw new Error(d.message);showNotification(d.message,'success');setTimeout(()=>location.reload(),500);}catch(err){showNotification(err.message||'Не удалось удалить скин','error');}});loadSessions();
 document.getElementById('passwordForm')?.addEventListener('submit',async e=>{e.preventDefault();const f=new FormData(e.currentTarget);try{const r=await fetch('/api/change_password.php',{method:'POST',headers:{'X-CSRF-Token':csrf,Accept:'application/json'},body:f});const d=await r.json();if(!d.success)throw new Error(d.message);if(d.csrf_token){csrf=d.csrf_token;window.DeepWorld.csrfToken=d.csrf_token;document.querySelectorAll('input[name="csrf_token"]').forEach(el=>el.value=d.csrf_token);}showNotification(d.message,'success');e.currentTarget.reset();}catch(err){showNotification(err.message||'Не удалось изменить пароль','error');}});
});
</script>
<?php require_once app_path('includes/footer.php'); ?>
