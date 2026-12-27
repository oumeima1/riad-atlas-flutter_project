<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { fwrite(STDERR,"CLI only.\n"); exit(1); }
require dirname(__DIR__) . '/src/bootstrap.php';
use Riad\Api\HttpException;
use Riad\Middleware\AuthMiddleware;
use Riad\Services\AuthService;
use Riad\Services\ReservationService;
use Riad\Services\RoomService;

$assertions=0;
$assert=static function(bool $condition,string $label) use (&$assertions): void {if(!$condition)throw new RuntimeException('FAIL: '.$label);$assertions++;fwrite(STDOUT,"PASS: {$label}\n");};
$email='integration+'.bin2hex(random_bytes(5)).'@riad-atlas.local';$userId=null;$reservationIds=[];$tokens=[];
try {
    $roomService=new RoomService($db);$rooms=$roomService->list();$assert(count($rooms)>=3,'seeded room retrieval');
    $simple=null;foreach($rooms as $room)if($room['slug']==='simple')$simple=$room;$assert($simple!==null,'demo room detail');
    $auth=new AuthService($db,$config);$registered=$auth->register(['name'=>'Integration Guest','email'=>$email,'phone'=>'+212600000777','password'=>'IntegrationPass2026!']);$userId=(int)$registered['data']['user']['id'];$tokens[]=$registered['data']['token'];
    $loggedIn=$auth->login(['email'=>$email,'password'=>'IntegrationPass2026!']);$tokens[]=$loggedIn['data']['token'];$assert($loggedIn['data']['actor_type']==='user','registration and password login');
    $_SERVER['HTTP_AUTHORIZATION']='Bearer '.$loggedIn['data']['token'];$middleware=new AuthMiddleware($auth);$actor=$middleware->customer();$assert($actor['id']===$userId,'bearer authentication');
    try{$middleware->administrator();$assert(false,'customer denied admin access');}catch(HttpException $e){$assert($e->status===403,'customer denied admin access');}
    $service=new ReservationService($db);$in=(new DateTimeImmutable('today',new DateTimeZone('UTC')))->modify('+300 days');$out=$in->modify('+2 days');$booking=['room_id'=>(int)$simple['id'],'check_in'=>$in->format('Y-m-d'),'check_out'=>$out->format('Y-m-d'),'guests'=>1,'guest_name'=>'Integration Guest','guest_email'=>$email,'guest_phone'=>'+212600000777'];
    try{$service->create($actor,array_merge($booking,['check_out'=>$booking['check_in']]));$assert(false,'invalid date rejected');}catch(HttpException $e){$assert($e->status===422,'invalid date rejected');}
    try{$service->create($actor,array_merge($booking,['guests'=>2]));$assert(false,'room capacity enforced');}catch(HttpException $e){$assert($e->status===422,'room capacity enforced');}
    $first=$service->create($actor,$booking);$reservationIds[]=(int)$first['id'];$assert(abs((float)$first['total_price']-((float)$first['price_per_night']*2))<0.01,'server-calculated reservation total');
    try{$service->create($actor,$booking);$assert(false,'prevent overlapping inventory-one booking');}catch(HttpException $e){$assert($e->status===409,'prevent overlapping inventory-one booking');}
    try{$service->owned((int)$first['id'],$userId+999999);$assert(false,'reservation owner isolation');}catch(HttpException $e){$assert($e->status===404,'reservation owner isolation');}
    $cancelled=$service->cancel((int)$first['id'],$userId);$assert($cancelled['status_code']==='cancelled','reservation cancellation');
    $second=$service->create($actor,$booking);$reservationIds[]=(int)$second['id'];$assert($second['status']==='En attente','availability restored after cancellation');
    $adminLogin=$auth->login(['email'=>'admin@riad-atlas.local','password'=>'AtlasAdmin2026!']);$tokens[]=$adminLogin['data']['token'];$_SERVER['HTTP_AUTHORIZATION']='Bearer '.$adminLogin['data']['token'];$adminActor=$middleware->administrator();$assert($adminActor['type']==='admin','admin login and role authorization');
    fwrite(STDOUT,"{$assertions} integration assertions passed.\n");
} catch(Throwable $error) {fwrite(STDERR,$error->getMessage()."\n");exit(1);}
finally {
    foreach($tokens as $token)$db->prepare('DELETE FROM api_tokens WHERE token_hash=?')->execute([hash('sha256',$token)]);
    if($userId!==null){$db->prepare('DELETE FROM reservations WHERE user_id=?')->execute([$userId]);$db->prepare('DELETE FROM api_tokens WHERE user_id=?')->execute([$userId]);$db->prepare('DELETE FROM users WHERE id=?')->execute([$userId]);}
    foreach($reservationIds as $id)$db->prepare('DELETE FROM reservations WHERE id=?')->execute([$id]);
}
