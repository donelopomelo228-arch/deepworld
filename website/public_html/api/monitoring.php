<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/bootstrap.php';
require_once app_path('includes/server_catalog.php');
require_once app_path('includes/server_monitor.php');
$slug=trim((string)($_GET['slug']??''));$servers=deepworld_server_catalog();
if($slug!==''){
    $server=null;foreach($servers as $item)if((string)$item['slug']===$slug){$server=$item;break;}
    if(!$server)json_error('Сервер не найден.',404);
    json_success(['server'=>deepworld_monitor_public($server),'history'=>deepworld_monitor_history((int)$server['id'],24),'updated_at'=>date(DATE_ATOM)]);
}
$data=array_map('deepworld_monitor_public',$servers);$total=array_sum(array_column($data,'players'));
json_success(['servers'=>$data,'total_online'=>$total,'updated_at'=>date(DATE_ATOM)]);
