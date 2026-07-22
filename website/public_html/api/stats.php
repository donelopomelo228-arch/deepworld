<?php
declare(strict_types=1);require_once __DIR__.'/../config/bootstrap.php';
$stats=['totalUsers'=>0,'playersCount'=>0,'onlineServers'=>0,'totalServers'=>0];
try{if(db_table_exists('users')){$filter=db_column_exists('users','is_active')?' WHERE is_active=1':(db_column_exists('users','status')?" WHERE status='active'":'');$stats['totalUsers']=(int)db()->query('SELECT COUNT(*) FROM users'.$filter)->fetchColumn();}if(db_table_exists('servers')){$stats['totalServers']=(int)db()->query('SELECT COUNT(*) FROM servers')->fetchColumn();$stats['onlineServers']=(int)db()->query("SELECT COUNT(*) FROM servers WHERE status='online'")->fetchColumn();$stats['playersCount']=(int)db()->query("SELECT COALESCE(SUM(player_count),0) FROM servers WHERE status='online'")->fetchColumn();}}catch(Throwable $e){error_log('Stats API: '.$e->getMessage());}
json_success(['stats'=>$stats]);
