<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/bootstrap.php';
require_admin();
$pageTitle='Магазин — заказы';$pageDescription='Заказы привилегий и пополнений DeepWorld.';$pageRobots='noindex,nofollow';$message='';$error='';
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && db_table_exists('donations')) {
    verify_csrf_or_fail();
    $id = (int)($_POST['id'] ?? 0);
    $status = (string)($_POST['status'] ?? 'pending');
    if (!in_array($status, ['pending','completed','success','failed','refunded'], true)) $status = 'pending';
    try {
        $beforeStmt = db()->prepare('SELECT * FROM donations WHERE id=? LIMIT 1');
        $beforeStmt->execute([$id]);
        $before = $beforeStmt->fetch(PDO::FETCH_ASSOC);
        if (!$before) throw new RuntimeException('Заявка не найдена.');
        $prevStatus = (string)($before['status'] ?? '');

        if (in_array($status, ['completed', 'success'], true) && !in_array($prevStatus, ['completed', 'success'], true)) {
            $tx = trim((string)($before['transaction_id'] ?? ''));
            if ($tx === '' || str_starts_with($tx, 'pending-') || str_starts_with($tx, 'test-')) {
                $tx = 'manual-' . $id . '-' . bin2hex(random_bytes(4));
            }
            deepworld_donation_complete($id, $tx, (string)($before['payment_method'] ?? 'manual'));
            $message = 'Платёж подтверждён, награды выданы.';
        } else {
            $sql = 'UPDATE donations SET status=?';
            $params = [$status];
            if (db_column_exists('donations','completed_at')) {
                $sql .= ",completed_at=CASE WHEN ? IN ('completed','success') THEN COALESCE(completed_at,NOW()) ELSE completed_at END";
                $params[] = $status;
            }
            $sql .= ' WHERE id=?';
            $params[] = $id;
            db()->prepare($sql)->execute($params);
            if ($prevStatus !== $status && !empty($before['user_id'])) {
                $amount = number_format((float)($before['amount'] ?? 0), 0, ',', ' ');
                if ($status === 'failed') {
                    notification_user((int)$before['user_id'], 'purchase', 'Платёж не выполнен', 'При обработке заявки #' . $id . ' возникла ошибка. Повторите попытку или обратитесь в поддержку.', '/pages/support.php', 'fa-circle-exclamation', 'high', null, 'donation-' . $id . '-failed', current_user_id());
                } elseif ($status === 'refunded') {
                    notification_user((int)$before['user_id'], 'purchase', 'Оформлен возврат', 'По заявке #' . $id . ' оформлен возврат средств.', '/pages/dashboard.php', 'fa-rotate-left', 'normal', null, 'donation-' . $id . '-refunded', current_user_id());
                }
            }
            $message = 'Статус заявки обновлён.';
        }
    } catch (Throwable $e) {
        $error = $e instanceof RuntimeException ? $e->getMessage() : 'Не удалось обновить заявку.';
        error_log('Admin donations: ' . $e->getMessage());
    }
}
$statusFilter=trim((string)($_GET['status']??''));$where='';$params=[];if($statusFilter!==''&&in_array($statusFilter,['pending','completed','success','failed','refunded'],true)){$where=' WHERE d.status=?';$params[]=$statusFilter;}$rows=[];$stats=['count'=>0,'amount'=>0,'completed'=>0];if(db_table_exists('donations')){try{$stmt=db()->prepare('SELECT d.*,u.username,u.email FROM donations d LEFT JOIN users u ON u.id=d.user_id'.$where.' ORDER BY d.id DESC LIMIT 200');$stmt->execute($params);$rows=$stmt->fetchAll(PDO::FETCH_ASSOC);$summary=db()->query("SELECT COUNT(*) count,COALESCE(SUM(amount),0) amount,COALESCE(SUM(status IN ('completed','success')),0) completed FROM donations")->fetch(PDO::FETCH_ASSOC);if($summary)$stats=['count'=>(int)$summary['count'],'amount'=>(float)$summary['amount'],'completed'=>(int)$summary['completed']];}catch(Throwable $e){$error='Не удалось получить заявки.';error_log('Admin donations list: '.$e->getMessage());}}
require_once app_path('includes/header.php');?>
<main class="dw-account-page"><div class="container"><section class="dw-account-hero"><div><span class="dw-eyebrow"><i class="fas fa-gem"></i> Администрирование</span><h1 class="dw-account-title">Магазин — заказы</h1><p class="dw-account-email">Привилегии, баланс и статусы оплаты.</p></div><a class="btn btn-outline" href="/pages/admin.php">К панели</a></section><?php if($message):?><div class="dw-alert dw-alert-success"><i class="fas fa-circle-check"></i><div><?=e($message)?></div></div><?php endif;?><?php if($error):?><div class="dw-alert dw-alert-error"><i class="fas fa-circle-exclamation"></i><div><?=e($error)?><?php if(!db_table_exists('donations')):?><br><a href="/pages/admin_database.php">Обновить базу данных</a><?php endif;?></div></div><?php endif;?>
<section class="dw-stat-grid"><div class="dw-stat-card"><span class="dw-stat-icon"><i class="fas fa-receipt"></i></span><span class="dw-stat-value"><?=$stats['count']?></span><span class="dw-stat-label">Всего заявок</span></div><div class="dw-stat-card"><span class="dw-stat-icon"><i class="fas fa-ruble-sign"></i></span><span class="dw-stat-value dw-stat-value-text"><?=number_format($stats['amount'],0,',',' ')?> ₽</span><span class="dw-stat-label">Сумма заявок</span></div><div class="dw-stat-card"><span class="dw-stat-icon"><i class="fas fa-circle-check"></i></span><span class="dw-stat-value"><?=$stats['completed']?></span><span class="dw-stat-label">Успешных</span></div></section>
<?php if(db_table_exists('donations')):?><section class="dw-settings-card"><form method="get"><div class="dw-form-grid"><div class="dw-field"><label>Статус</label><select name="status"><option value="">Все</option><?php foreach(['pending'=>'Ожидает','completed'=>'Завершена','success'=>'Успешна','failed'=>'Ошибка','refunded'=>'Возврат'] as $key=>$label):?><option value="<?=$key?>" <?=$statusFilter===$key?'selected':''?>><?=$label?></option><?php endforeach;?></select></div></div><div class="dw-public-actions" style="justify-content:flex-start"><button class="btn btn-primary" type="submit">Применить</button><a class="btn btn-outline" href="/pages/admin_donations.php">Сбросить</a></div></form></section><section class="dw-panel" style="margin-top:22px"><div class="dw-panel-heading"><h2>Заявки</h2><span><?=count($rows)?> записей</span></div><div style="overflow:auto"><table style="width:100%"><thead><tr><th>ID</th><th>Игрок</th><th>Сумма</th><th>Уровень</th><th>Метод</th><th>Дата</th><th>Статус</th></tr></thead><tbody><?php foreach($rows as $row):?><tr><td>#<?=(int)$row['id']?></td><td><strong><?=e($row['username']??'Гость')?></strong><br><small><?=e($row['email']??'')?></small></td><td><?=number_format((float)$row['amount'],0,',',' ')?> ₽</td><td><?=e($row['tier']??'custom')?></td><td><?=e($row['payment_method']??'—')?></td><td><?=e(date('d.m.Y H:i',strtotime($row['created_at']??'now')))?></td><td><form method="post" style="display:flex;gap:8px;align-items:center"><?=csrf_field()?><input type="hidden" name="id" value="<?=(int)$row['id']?>"><select name="status"><?php foreach(['pending'=>'Ожидает','completed'=>'Завершена','success'=>'Успешна','failed'=>'Ошибка','refunded'=>'Возврат'] as $key=>$label):?><option value="<?=$key?>" <?=($row['status']??'pending')===$key?'selected':''?>><?=$label?></option><?php endforeach;?></select><button class="btn btn-outline" type="submit">Сохранить</button></form></td></tr><?php endforeach;?><?php if(!$rows):?><tr><td colspan="7">Заявок пока нет.</td></tr><?php endif;?></tbody></table></div></section><?php endif;?></div></main><?php require_once app_path('includes/footer.php');?>
