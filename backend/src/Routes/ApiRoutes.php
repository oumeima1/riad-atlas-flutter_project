<?php
declare(strict_types=1);
namespace Riad\Routes;

use PDO;
use Riad\Api\Router;
use Riad\Controllers\AdminController;
use Riad\Controllers\AuthController;
use Riad\Controllers\ReservationController;
use Riad\Controllers\RoomController;
use Riad\Middleware\AuthMiddleware;
use Riad\Services\AuthService;
use Riad\Services\RateLimiter;
use Riad\Services\ReservationService;
use Riad\Services\RoomService;

final class ApiRoutes {
    public static function register(Router $router, PDO $db, array $config): void {
        $authService=new AuthService($db,$config);$roomService=new RoomService($db);$reservationService=new ReservationService($db);$middleware=new AuthMiddleware($authService);
        $auth=new AuthController($authService,new RateLimiter($db,$config));$rooms=new RoomController($roomService);$reservations=new ReservationController($reservationService,$middleware);$admin=new AdminController($middleware,$authService,$roomService,$reservationService);
        $router->add('GET','/api/health',static fn()=>['data'=>['status'=>'ok']]);
        $router->add('POST','/api/auth/register',[$auth,'register']);$router->add('POST','/api/auth/login',[$auth,'login']);$router->add('POST','/api/auth/logout',[$auth,'logout']);$router->add('GET','/api/me',[$auth,'profile']);
        $router->add('GET','/api/rooms',[$rooms,'index']);$router->add('GET','/api/rooms/{id}',[$rooms,'show']);$router->add('GET','/api/availability',[$rooms,'availability']);
        $router->add('POST','/api/reservations',[$reservations,'create']);$router->add('GET','/api/reservations',[$reservations,'index']);$router->add('GET','/api/reservations/{id}',[$reservations,'show']);$router->add('POST','/api/reservations/{id}/cancel',[$reservations,'cancel']);
        $router->add('GET','/api/admin/rooms',[$admin,'rooms']);$router->add('POST','/api/admin/rooms',[$admin,'createRoom']);$router->add('PATCH','/api/admin/rooms/{id}',[$admin,'updateRoom']);$router->add('POST','/api/admin/rooms/{id}/images',[$admin,'addImage']);$router->add('POST','/api/admin/rooms/{id}/amenities',[$admin,'setAmenities']);
        $router->add('GET','/api/admin/reservations',[$admin,'reservations']);$router->add('PATCH','/api/admin/reservations/{id}/status',[$admin,'updateStatus']);$router->add('GET','/api/admin/users',[$admin,'users']);$router->add('PATCH','/api/admin/users/{id}',[$admin,'updateUser']);
    }
}
