<?php
declare(strict_types=1);
namespace Riad\Services;
use PDO;
use Riad\Api\HttpException;
final class RoomService {
    public function __construct(private PDO $db) {}
    public function list(?string $arrival = null, ?string $departure = null, ?int $guests = null): array {
        $sql = 'SELECT r.* FROM rooms r WHERE r.is_active=1'; $params=[];
        if ($guests !== null) { $sql .= ' AND r.capacity >= ?'; $params[]=$guests; }
        $sql .= ' ORDER BY r.name'; $stmt=$this->db->prepare($sql); $stmt->execute($params); $rooms=$stmt->fetchAll();
        foreach ($rooms as &$room) { $room=$this->details((int)$room['id']); if ($arrival && $departure) $room['available_count']=$this->availableCount((int)$room['id'],$arrival,$departure,(int)$room['inventory']); }
        return $rooms;
    }
    public function adminList(): array {$s=$this->db->query('SELECT id FROM rooms ORDER BY name');$rows=[];foreach($s->fetchAll() as $row)$rows[]=$this->details((int)$row['id'],false);return $rows;}
    public function details(int $id, bool $activeOnly = true): array {
        $stmt=$this->db->prepare('SELECT * FROM rooms WHERE id=?' . ($activeOnly ? ' AND is_active=1' : '')); $stmt->execute([$id]); $room=$stmt->fetch();
        if (!$room) throw new HttpException(404,'room_not_found','Room not found.');
        $images=$this->db->prepare('SELECT image_url,alt_text,sort_order FROM room_images WHERE room_id=? ORDER BY sort_order,id'); $images->execute([$id]);
        $amenities=$this->db->prepare('SELECT a.name FROM amenities a JOIN room_amenities ra ON ra.amenity_id=a.id WHERE ra.room_id=? ORDER BY a.name'); $amenities->execute([$id]);
        $room['images']=$images->fetchAll(); $room['amenities']=array_column($amenities->fetchAll(),'name'); return $room;
    }
    public function availableCount(int $roomId,string $arrival,string $departure,int $inventory): int {
        $this->dates($arrival,$departure);
        $stmt=$this->db->prepare("SELECT COUNT(*) FROM reservations r JOIN reservation_statuses s ON s.code=r.status_code WHERE r.room_id=? AND s.blocks_inventory=1 AND r.check_in < ? AND r.check_out > ?");
        $stmt->execute([$roomId,$departure,$arrival]); return max(0,$inventory-(int)$stmt->fetchColumn());
    }
    public static function dates(string $arrival,string $departure): array {
        $in=\DateTimeImmutable::createFromFormat('!Y-m-d',$arrival); $out=\DateTimeImmutable::createFromFormat('!Y-m-d',$departure);
        if (!$in || !$out || $in->format('Y-m-d')!==$arrival || $out->format('Y-m-d')!==$departure || $out <= $in || $in < new \DateTimeImmutable('today',new \DateTimeZone('UTC'))) throw new HttpException(422,'invalid_dates','Dates must be valid, check-in cannot be in the past, and check-out must be after check-in.');
        return [$in,$out];
    }
    public function create(array $data): array {
        $name=trim(is_string($data['name']??null)?$data['name']:''); $slug=trim(is_string($data['slug']??null)?$data['slug']:''); $type=trim(is_string($data['room_type']??null)?$data['room_type']:''); $description=trim(is_string($data['description']??null)?$data['description']:'');
        $capacity=filter_var($data['capacity']??null,FILTER_VALIDATE_INT); $inventory=filter_var($data['inventory']??null,FILTER_VALIDATE_INT); $price=$data['price_per_night']??null;
        if (mb_strlen($name)<2 || mb_strlen($name)>160 || $slug==='' || !preg_match('/^[a-z0-9-]{2,100}$/',$slug) || mb_strlen($type)>80 || $type==='' || $description==='' || mb_strlen($description)>10000 || !$capacity || $capacity>10000 || !$inventory || $inventory>10000 || !is_numeric($price) || (float)$price<0 || (float)$price>99999999.99) throw new HttpException(422,'validation_error','Room name, slug, type, description, positive capacity/inventory, and a valid price are required.');
        $currency=strtoupper((string)($data['currency']??'MAD'));if(!preg_match('/^[A-Z]{3}$/',$currency))throw new HttpException(422,'validation_error','Currency must be a three-letter code.');
        $stmt=$this->db->prepare('INSERT INTO rooms (slug,name,room_type,description,capacity,inventory,price_per_night,currency,is_active) VALUES (?,?,?,?,?,?,?,?,?)');
        if(array_key_exists('is_active',$data)&&!is_bool($data['is_active']))throw new HttpException(422,'validation_error','is_active must be a boolean.');
        $stmt->execute([$slug,$name,$type,$description,$capacity,$inventory,number_format((float)$price,2,'.',''),$currency,!array_key_exists('is_active',$data)||$data['is_active']]); return $this->details((int)$this->db->lastInsertId(),false);
    }
    public function update(int $id,array $data): array {
        $this->db->beginTransaction();
        try {
            $exists=$this->db->prepare('SELECT id FROM rooms WHERE id=? FOR UPDATE');$exists->execute([$id]);if(!$exists->fetch())throw new HttpException(404,'room_not_found','Room not found.');
            $allowed=['name','room_type','description','capacity','inventory','price_per_night','currency','is_active'];$sets=[];$values=[];
            foreach($allowed as $key) if(array_key_exists($key,$data)){
                if(in_array($key,['capacity','inventory'],true)){$integer=filter_var($data[$key],FILTER_VALIDATE_INT);if($integer===false||$integer<1||$integer>10000)throw new HttpException(422,'validation_error',"{$key} must be an integer from 1 to 10000.");$data[$key]=$integer;}
                if($key==='price_per_night'&&(!is_numeric($data[$key])||(float)$data[$key]<0||(float)$data[$key]>99999999.99))throw new HttpException(422,'validation_error','Price is outside the supported range.');
                if(in_array($key,['name','room_type','description'],true)&&(!is_string($data[$key])||trim($data[$key])===''))throw new HttpException(422,'validation_error',"{$key} must be a non-empty string.");
                if($key==='is_active'&&!is_bool($data[$key]))throw new HttpException(422,'validation_error','is_active must be a boolean.');
                if($key==='currency'){if(!is_string($data[$key])||!preg_match('/^[A-Za-z]{3}$/',$data[$key]))throw new HttpException(422,'validation_error','Currency must be a three-letter code.');$data[$key]=strtoupper($data[$key]);}
                $sets[]="{$key}=?";$values[]=$data[$key];
            }
            if(array_key_exists('inventory',$data)&&$this->maximumOverlap($id)>(int)$data['inventory'])throw new HttpException(409,'inventory_below_bookings','Inventory cannot be lower than already booked room count.');
            if(array_key_exists('capacity',$data)){$max=$this->db->prepare("SELECT COALESCE(MAX(r.guests),0) FROM reservations r JOIN reservation_statuses s ON s.code=r.status_code WHERE r.room_id=? AND s.blocks_inventory=1");$max->execute([$id]);if((int)$max->fetchColumn()>(int)$data['capacity'])throw new HttpException(409,'capacity_below_bookings','Capacity cannot be lower than existing reservations.');}
            if($sets){$values[]=$id;$stmt=$this->db->prepare('UPDATE rooms SET '.implode(',',$sets).' WHERE id=?');$stmt->execute($values);}
            $this->db->commit();return $this->details($id,false);
        } catch(\Throwable $e) {if($this->db->inTransaction())$this->db->rollBack();throw $e;}
    }
    private function maximumOverlap(int $roomId): int {$s=$this->db->prepare("SELECT r.check_in,r.check_out FROM reservations r JOIN reservation_statuses st ON st.code=r.status_code WHERE r.room_id=? AND st.blocks_inventory=1");$s->execute([$roomId]);$events=[];foreach($s->fetchAll() as $row){$events[]=['date'=>$row['check_in'],'delta'=>1];$events[]=['date'=>$row['check_out'],'delta'=>-1];}usort($events,static fn($a,$b)=>strcmp($a['date'],$b['date'])?:($a['delta']<=>$b['delta']));$active=0;$max=0;foreach($events as $event){$active+=$event['delta'];$max=max($max,$active);}return $max;}
    public function setImages(int $roomId,array $images): void {
        $this->roomExists($roomId); if(count($images)>20)throw new HttpException(422,'validation_error','At most 20 images are allowed.');
        $this->db->beginTransaction();try{$del=$this->db->prepare('DELETE FROM room_images WHERE room_id=?');$del->execute([$roomId]);$insert=$this->db->prepare('INSERT INTO room_images (room_id,image_url,alt_text,sort_order) VALUES (?,?,?,?)');foreach($images as $i=>$image){if(!is_array($image)||!is_string($image['url']??null))throw new HttpException(422,'validation_error','Each image must include a URL string.');$url=filter_var($image['url'],FILTER_VALIDATE_URL);if(!$url||!in_array(parse_url($url,PHP_URL_SCHEME),['https'],true))throw new HttpException(422,'validation_error','Image URLs must use HTTPS.');$alt=$image['alt']??'';if(!is_string($alt))throw new HttpException(422,'validation_error','Image alt text must be a string.');$insert->execute([$roomId,$url,mb_substr($alt,0,255),$i]);}$this->db->commit();}catch(\Throwable $e){if($this->db->inTransaction())$this->db->rollBack();throw $e;}
    }
    public function setAmenities(int $roomId,array $names): void {
        $this->roomExists($roomId);if(count($names)>50)throw new HttpException(422,'validation_error','Too many amenities.');foreach($names as $name)if(!is_string($name))throw new HttpException(422,'validation_error','Amenities must be strings.');$this->db->beginTransaction();try{$del=$this->db->prepare('DELETE FROM room_amenities WHERE room_id=?');$del->execute([$roomId]);$find=$this->db->prepare('SELECT id FROM amenities WHERE name=?');$add=$this->db->prepare('INSERT INTO amenities (name) VALUES (?)');$link=$this->db->prepare('INSERT INTO room_amenities (room_id,amenity_id) VALUES (?,?)');foreach(array_unique(array_map('trim',$names)) as $name){if($name==='')continue;if(mb_strlen($name)>100)throw new HttpException(422,'validation_error','Amenity names cannot exceed 100 characters.');$find->execute([$name]);$id=$find->fetchColumn();if(!$id){$add->execute([$name]);$id=$this->db->lastInsertId();}$link->execute([$roomId,$id]);}$this->db->commit();}catch(\Throwable $e){if($this->db->inTransaction())$this->db->rollBack();throw $e;}
    }
    private function roomExists(int $id): void {$s=$this->db->prepare('SELECT id FROM rooms WHERE id=?');$s->execute([$id]);if(!$s->fetchColumn())throw new HttpException(404,'room_not_found','Room not found.');}
}
