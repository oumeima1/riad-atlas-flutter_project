<?php
declare(strict_types=1);
namespace Riad\Controllers;
use Riad\Api\HttpException;
use Riad\Api\Request;
use Riad\Middleware\AuthMiddleware;
use Riad\Services\AuthService;
use Riad\Services\ReservationService;
use Riad\Services\RoomService;
final class AdminController {
    public function __construct(private AuthMiddleware $middleware,private AuthService $auth,private RoomService $rooms,private ReservationService $reservations){}
    private function guard(): void {$this->middleware->administrator();}
    public function rooms(array $params): array {$this->guard();return ['data'=>$this->rooms->adminList()];}
    public function createRoom(array $params): array {$this->guard();return ['data'=>$this->rooms->create(Request::body())];}
    public function updateRoom(array $params): array {$this->guard();$id=filter_var($params['id']??null,FILTER_VALIDATE_INT);if(!$id)throw new HttpException(404,'room_not_found','Room not found.');return ['data'=>$this->rooms->update($id,Request::body())];}
    public function addImage(array $params): array {$this->guard();$id=(int)$params['id'];$data=Request::body();if(!is_array($data['images']??null))throw new HttpException(422,'validation_error','images must be an array.');$this->rooms->setImages($id,$data['images']);return ['data'=>$this->rooms->details($id,false)];}
    public function setAmenities(array $params): array {$this->guard();$id=(int)$params['id'];$data=Request::body();$names=$data['amenities']??null;if(!is_array($names))throw new HttpException(422,'validation_error','amenities must be an array.');$this->rooms->setAmenities($id,$names);return ['data'=>$this->rooms->details($id,false)];}
    public function reservations(array $params): array {$this->guard();return ['data'=>$this->reservations->adminList()];}
    public function updateStatus(array $params): array {$this->guard();$id=filter_var($params['id']??null,FILTER_VALIDATE_INT);if(!$id)throw new HttpException(404,'reservation_not_found','Reservation not found.');$data=Request::body();return ['data'=>$this->reservations->updateStatus($id,(string)($data['status']??''))];}
    public function users(array $params): array {$this->guard();return ['data'=>$this->auth->listUsers()];}
    public function updateUser(array $params): array {$this->guard();$id=filter_var($params['id']??null,FILTER_VALIDATE_INT);if(!$id)throw new HttpException(404,'user_not_found','User not found.');$data=Request::body();if(!is_bool($data['is_active']??null))throw new HttpException(422,'validation_error','is_active boolean is required.');return ['data'=>$this->auth->setUserActive($id,$data['is_active'])];}
}
