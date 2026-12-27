<?php
declare(strict_types=1);
namespace Riad\Controllers;
use Riad\Api\HttpException;
use Riad\Services\RoomService;
final class RoomController {
    public function __construct(private RoomService $rooms){}
    public function index(array $params): array {$arrival=isset($_GET['check_in'])?(string)$_GET['check_in']:null;$departure=isset($_GET['check_out'])?(string)$_GET['check_out']:null;$guests=isset($_GET['guests'])?filter_var($_GET['guests'],FILTER_VALIDATE_INT):null;if(($arrival===null)!==($departure===null))throw new HttpException(422,'validation_error','check_in and check_out must be provided together.');if(isset($_GET['guests'])&&(!$guests||$guests<1))throw new HttpException(422,'validation_error','guests must be a positive integer.');return ['data'=>$this->rooms->list($arrival,$departure,$guests)];}
    public function show(array $params): array {$id=filter_var($params['id']??null,FILTER_VALIDATE_INT);if(!$id)throw new HttpException(404,'room_not_found','Room not found.');return ['data'=>$this->rooms->details($id)];}
    public function availability(array $params): array {$id=filter_var($_GET['room_id']??null,FILTER_VALIDATE_INT);$in=(string)($_GET['check_in']??'');$out=(string)($_GET['check_out']??'');if(!$id)throw new HttpException(422,'validation_error','room_id is required.');$room=$this->rooms->details($id);$available=$this->rooms->availableCount($id,$in,$out,(int)$room['inventory']);return ['data'=>['room_id'=>$id,'available'=>$available>0,'available_count'=>$available]];}
}
