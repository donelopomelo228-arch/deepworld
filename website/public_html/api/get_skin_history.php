<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/bootstrap.php';
require_auth_api();$userId=(int)($_GET['user_id']??current_user_id());if($userId!==current_user_id()&&!is_admin())json_error('Доступ запрещён.',403);if(!db_table_exists('skin_history'))json_success(['skins'=>[]]);
try{$stmt=db()->prepare("SELECT skin_url,width,height,DATE_FORMAT(uploaded_at,'%d.%m.%Y %H:%i') AS date FROM skin_history WHERE user_id=? ORDER BY uploaded_at DESC LIMIT 10");$stmt->execute([$userId]);json_success(['skins'=>$stmt->fetchAll(PDO::FETCH_ASSOC)]);}catch(Throwable $e){error_log('Skin history: '.$e->getMessage());json_error('Не удалось получить историю скинов.',500);}
