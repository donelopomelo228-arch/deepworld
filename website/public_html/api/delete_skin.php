<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/bootstrap.php';
require_auth_api();require_post();verify_csrf_or_fail();if(!db_column_exists('users','skin'))json_error('Скины пока недоступны.',422);
try{$stmt=db()->prepare('SELECT skin FROM users WHERE id=?');$stmt->execute([current_user_id()]);$skin=(string)($stmt->fetchColumn()?:'');db()->prepare('UPDATE users SET skin=NULL WHERE id=?')->execute([current_user_id()]);if($skin!==''&&str_starts_with($skin,'/uploads/skins/')){@unlink(app_path(ltrim($skin,'/')));}unset($_SESSION['skin']);if(db_table_exists('user_activity')){db()->prepare("INSERT INTO user_activity(user_id,activity_type,description,ip_address) VALUES(?,'skin_delete','Удалён игровой скин',?)")->execute([current_user_id(),client_ip()]);}json_success([], 'Скин удалён.');}catch(Throwable $e){error_log('Delete skin: '.$e->getMessage());json_error('Не удалось удалить скин.',500);}
