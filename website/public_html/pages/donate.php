<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/bootstrap.php';

$pageTitle='Поддержать DeepWorld';
$pageDescription='Поддержка разработки и инфраструктуры Minecraft-проекта DeepWorld.';
$message='';$error='';
$stats=['amount'=>0,'count'=>0];
if(db_table_exists('donations')){
 try{
  $statusColumn=db_column_exists('donations','status');
  $where=$statusColumn?" WHERE status IN ('completed','success')":'';
  $row=db()->query('SELECT COALESCE(SUM(amount),0) amount,COUNT(*) count FROM donations'.$where)->fetch(PDO::FETCH_ASSOC);if($row){$stats=['amount'=>(float)$row['amount'],'count'=>(int)$row['count']];}
 }catch(Throwable $e){error_log('Donation stats: '.$e->getMessage());}
}
if(($_SERVER['REQUEST_METHOD']??'GET')==='POST'){
 require_auth();verify_csrf_or_fail();
 $amount=(int)($_POST['amount']??0);$tier=trim((string)($_POST['tier']??'custom'));
 if($amount<10||$amount>50000)$error='Укажите сумму от 10 до 50 000 ₽.';
 elseif(!db_table_exists('donations'))$error='Таблица donations пока не создана. Обновите структуру базы данных в административной панели.';
 else{
  try{
   $columns=['user_id','amount','tier'];$values=['?','?','?'];$params=[current_user_id(),$amount,$tier];
   if(db_column_exists('donations','payment_method')){$columns[]='payment_method';$values[]='?';$params[]='test';}
   if(db_column_exists('donations','transaction_id')){$columns[]='transaction_id';$values[]='?';$params[]='test-'.bin2hex(random_bytes(8));}
   if(db_column_exists('donations','status')){$columns[]='status';$values[]='?';$params[]='pending';}
   db()->prepare('INSERT INTO donations('.implode(',',$columns).') VALUES('.implode(',',$values).')')->execute($params);
   $message='Тестовая заявка создана. Денежные средства не списывались — платёжная система пока не подключена.';
  }catch(Throwable $e){error_log('Donation request: '.$e->getMessage());$error='Не удалось создать тестовую заявку.';}
 }
}
$tiers=[
 ['key'=>'traveler','name'=>'Путешественник','price'=>199,'icon'=>'fa-compass','features'=>['Значок поддержки на сайте','Участие в закрытых опросах','Благодарность команды']],
 ['key'=>'explorer','name'=>'Исследователь','price'=>499,'icon'=>'fa-gem','featured'=>true,'features'=>['Все преимущества Путешественника','Особая роль в Discord','Ранний доступ к анонсам']],
 ['key'=>'guardian','name'=>'Хранитель мира','price'=>999,'icon'=>'fa-crown','features'=>['Все преимущества Исследователя','Имя в списке поддержки','Приоритет обратной связи']],
];
require_once app_path('includes/header.php');
?>
<main class="dw-public-page">
 <section class="dw-public-hero">
  <div class="container dw-public-hero-inner"><span class="dw-section-kicker">Развитие проекта</span><h1>Поддержать DeepWorld</h1><p>Поддержка помогает оплачивать инфраструктуру, разработку сайта, лаунчера и будущих игровых серверов.</p><div class="dw-inline-stats"><div><strong><?= number_format($stats['amount'],0,',',' ') ?> ₽</strong><span>учтено системой</span></div><div><strong><?= $stats['count'] ?></strong><span>заявок поддержки</span></div><div><strong>100%</strong><span>на развитие проекта</span></div></div></div>
 </section>
 <div class="container dw-public-content">
  <?php if($message):?><div class="dw-alert dw-alert-success"><i class="fas fa-circle-check"></i><div><?= e($message) ?></div></div><?php endif;?>
  <?php if($error):?><div class="dw-alert dw-alert-error"><i class="fas fa-circle-exclamation"></i><div><?= e($error) ?></div></div><?php endif;?>
  <section class="dw-public-section"><div class="dw-section-heading"><div><span class="dw-section-kicker">Уровни поддержки</span><h2>Выберите подходящий вариант</h2></div></div><div class="dw-donate-grid">
   <?php foreach($tiers as $tier):?><article class="dw-donate-tier <?= !empty($tier['featured'])?'is-featured':'' ?>"><span class="dw-card-icon"><i class="fas <?= e($tier['icon']) ?>"></i></span><h2><?= e($tier['name']) ?></h2><div class="dw-donate-price"><?= (int)$tier['price'] ?> ₽</div><ul><?php foreach($tier['features'] as $feature):?><li><i class="fas fa-check"></i><span><?= e($feature) ?></span></li><?php endforeach;?></ul><?php if(is_authenticated()):?><form method="post" data-loading-form><?= csrf_field() ?><input type="hidden" name="tier" value="<?= e($tier['key']) ?>"><input type="hidden" name="amount" value="<?= (int)$tier['price'] ?>"><button class="btn btn-primary" type="submit">Создать тестовую заявку</button></form><?php else:?><a class="btn btn-primary" href="/api/login.php?redirect=/pages/donate.php">Войти и поддержать</a><?php endif;?></article><?php endforeach;?>
  </div></section>
  <section class="dw-settings-card"><h2>Произвольная сумма</h2><p>Тестовый режим проверяет работу формы и базы данных. Реального списания нет.</p><?php if(is_authenticated()):?><form method="post" data-loading-form><input type="hidden" name="tier" value="custom"><?= csrf_field() ?><div class="dw-form-grid"><div class="dw-field"><label for="amount">Сумма, ₽</label><input type="number" id="amount" name="amount" min="10" max="50000" step="10" value="300" required></div><div class="dw-field"><label>Режим</label><input value="Тестовая заявка — без оплаты" disabled></div></div><div class="dw-public-actions" style="justify-content:flex-start"><button class="btn btn-primary" type="submit"><i class="fas fa-heart"></i> Создать заявку</button></div></form><?php else:?><a class="btn btn-primary" href="/api/login.php?redirect=/pages/donate.php">Войти в аккаунт</a><?php endif;?></section>
  <section class="dw-cta-card"><div><span class="dw-section-kicker">Прозрачность</span><h2>Платёжный модуль пока в тестовом режиме</h2><p>Перед запуском реальных платежей на странице появятся официальные реквизиты, условия и подтверждение операции.</p></div><a class="btn btn-outline" href="/pages/faq.php"><i class="fas fa-circle-question"></i> Частые вопросы</a></section>
 </div>
</main>
<?php require_once app_path('includes/footer.php'); ?>
