<?php
declare(strict_types=1);
namespace Riad\Services;
use PDO;
use Riad\Api\HttpException;
final class ReservationService {
    public function __construct(private PDO $db) {}
    public function create(array $actor,array $data): array {
        $roomId=filter_var($data['room_id']??null,FILTER_VALIDATE_INT);$guests=filter_var($data['guests']??null,FILTER_VALIDATE_INT);$arrival=trim(is_string($data['check_in']??null)?$data['check_in']:'');$departure=trim(is_string($data['check_out']??null)?$data['check_out']:'');
        if(!$roomId||!$guests)throw new HttpException(422,'validation_error','room_id and guests are required.');
        RoomService::dates($arrival,$departure);
        $name=trim(is_string($data['guest_name']??null)?$data['guest_name']:(string)($actor['name']??''));$email=strtolower(trim(is_string($data['guest_email']??null)?$data['guest_email']:(string)($actor['email']??'')));$phone=trim(is_string($data['guest_phone']??null)?$data['guest_phone']:(string)($actor['phone']??''));
        if(mb_strlen($name)<2||mb_strlen($name)>120||!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($email)>254||!preg_match('/^[+0-9 ().-]{7,32}$/',$phone))throw new HttpException(422,'validation_error','Valid guest name, email, and phone are required.');
        $this->db->beginTransaction();
        try {
            $roomStmt=$this->db->prepare('SELECT id,name,capacity,inventory,price_per_night,currency,is_active FROM rooms WHERE id=? FOR UPDATE');$roomStmt->execute([$roomId]);$room=$roomStmt->fetch();
            if(!$room||!(bool)$room['is_active'])throw new HttpException(404,'room_not_found','Room is not available.');
            if($guests>(int)$room['capacity'])throw new HttpException(422,'capacity_exceeded','Guest count exceeds room capacity.');
            $check=$this->db->prepare('SELECT COUNT(*) FROM reservations r JOIN reservation_statuses s ON s.code=r.status_code WHERE r.room_id=? AND s.blocks_inventory=1 AND r.check_in < ? AND r.check_out > ?');$check->execute([$roomId,$departure,$arrival]);
            if((int)$check->fetchColumn()>=(int)$room['inventory'])throw new HttpException(409,'room_unavailable','Room is not available for the selected dates.');
            $nights=(new \DateTimeImmutable($departure))->diff(new \DateTimeImmutable($arrival))->days;
            $price=(float)$room['price_per_night'];$total=round($price*$nights,2);$reference=strtoupper(bin2hex(random_bytes(8)));
            $insert=$this->db->prepare('INSERT INTO reservations (reference,user_id,room_id,status_code,guest_name,guest_email,guest_phone,check_in,check_out,guests,price_per_night,total_price,currency) VALUES (?,?,?,\'pending\',?,?,?,?,?,?,?,?,?)');
            $insert->execute([$reference,$actor['id'],$roomId,$name,$email,$phone,$arrival,$departure,$guests,number_format($price,2,'.',''),number_format($total,2,'.',''),$room['currency']]);$id=(int)$this->db->lastInsertId();$this->db->commit();return $this->details($id);
        } catch(\Throwable $e){if($this->db->inTransaction())$this->db->rollBack();throw $e;}
    }
    public function listForUser(int $userId): array {$s=$this->db->prepare('SELECT r.*,room.name AS room_name,st.label AS status FROM reservations r JOIN rooms room ON room.id=r.room_id JOIN reservation_statuses st ON st.code=r.status_code WHERE r.user_id=? ORDER BY r.created_at DESC');$s->execute([$userId]);return $s->fetchAll();}
    public function details(int $id): array {$s=$this->db->prepare('SELECT r.*,room.name AS room_name,st.label AS status FROM reservations r JOIN rooms room ON room.id=r.room_id JOIN reservation_statuses st ON st.code=r.status_code WHERE r.id=?');$s->execute([$id]);$row=$s->fetch();if(!$row)throw new HttpException(404,'reservation_not_found','Reservation not found.');return $row;}
    public function owned(int $id,int $userId): array {$row=$this->details($id);if((int)$row['user_id']!==$userId)throw new HttpException(404,'reservation_not_found','Reservation not found.');return $row;}
    public function cancel(int $id,int $userId): array {
        $this->db->beginTransaction();try{$s=$this->db->prepare('SELECT id,status_code FROM reservations WHERE id=? AND user_id=? FOR UPDATE');$s->execute([$id,$userId]);$row=$s->fetch();if(!$row)throw new HttpException(404,'reservation_not_found','Reservation not found.');if(!in_array($row['status_code'],['pending','confirmed'],true))throw new HttpException(409,'cannot_cancel','This reservation can no longer be cancelled.');$u=$this->db->prepare("UPDATE reservations SET status_code='cancelled' WHERE id=?");$u->execute([$id]);$this->db->commit();return $this->details($id);}catch(\Throwable $e){if($this->db->inTransaction())$this->db->rollBack();throw $e;}
    }
    public function adminList(): array {$s=$this->db->query('SELECT r.*,room.name AS room_name,st.label AS status,u.name AS user_name,u.email AS user_email FROM reservations r JOIN rooms room ON room.id=r.room_id JOIN reservation_statuses st ON st.code=r.status_code JOIN users u ON u.id=r.user_id ORDER BY r.created_at DESC LIMIT 500');return $s->fetchAll();}
    public function updateStatus(int $id,string $status): array {if(!in_array($status,['pending','confirmed','cancelled','completed','rejected'],true))throw new HttpException(422,'validation_error','Unknown reservation status.');$this->db->beginTransaction();try{$current=$this->db->prepare('SELECT room_id,check_in,check_out FROM reservations WHERE id=? FOR UPDATE');$current->execute([$id]);$row=$current->fetch();if(!$row)throw new HttpException(404,'reservation_not_found','Reservation not found.');$room=$this->db->prepare('SELECT inventory FROM rooms WHERE id=? FOR UPDATE');$room->execute([$row['room_id']]);$inventory=(int)$room->fetchColumn();if(in_array($status,['pending','confirmed'],true)){$count=$this->db->prepare("SELECT COUNT(*) FROM reservations r JOIN reservation_statuses s ON s.code=r.status_code WHERE r.room_id=? AND r.id<>? AND s.blocks_inventory=1 AND r.check_in < ? AND r.check_out > ?");$count->execute([$row['room_id'],$id,$row['check_out'],$row['check_in']]);if((int)$count->fetchColumn()>=$inventory)throw new HttpException(409,'room_unavailable','Cannot activate reservation: room inventory is already occupied.');}$s=$this->db->prepare('UPDATE reservations SET status_code=? WHERE id=?');$s->execute([$status,$id]);$this->db->commit();return $this->details($id);}catch(\Throwable $e){if($this->db->inTransaction())$this->db->rollBack();throw $e;}}
}
