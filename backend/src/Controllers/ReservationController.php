<?php
declare(strict_types=1);
namespace Riad\Controllers;
use Riad\Api\HttpException;
use Riad\Api\Request;
use Riad\Middleware\AuthMiddleware;
use Riad\Services\ReservationService;
final class ReservationController {
    public function __construct(private ReservationService $reservations,private AuthMiddleware $middleware){}
    public function create(array $params): array {$actor=$this->middleware->customer();return ['data'=>$this->reservations->create($actor,Request::body())];}
    public function index(array $params): array {$actor=$this->middleware->customer();return ['data'=>$this->reservations->listForUser($actor['id'])];}
    public function show(array $params): array {$actor=$this->middleware->customer();$id=filter_var($params['id']??null,FILTER_VALIDATE_INT);if(!$id)throw new HttpException(404,'reservation_not_found','Reservation not found.');return ['data'=>$this->reservations->owned($id,$actor['id'])];}
    public function cancel(array $params): array {$actor=$this->middleware->customer();$id=filter_var($params['id']??null,FILTER_VALIDATE_INT);if(!$id)throw new HttpException(404,'reservation_not_found','Reservation not found.');return ['data'=>$this->reservations->cancel($id,$actor['id'])];}
}
