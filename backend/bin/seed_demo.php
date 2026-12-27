<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { fwrite(STDERR, "CLI only.\n"); exit(1); }
require dirname(__DIR__) . '/src/bootstrap.php';

$db->beginTransaction();
try {
    $users = [
        ['Amina Demo', 'amina@riad-atlas.local', '+212600000101', 'AtlasGuest2026!'],
        ['Youssef Demo', 'youssef@riad-atlas.local', '+212600000102', 'AtlasGuest2026!'],
    ];
    $userInsert = $db->prepare('INSERT INTO users (name,email,phone,password_hash,is_active) VALUES (?,?,?,?,1) ON DUPLICATE KEY UPDATE name=VALUES(name),phone=VALUES(phone),password_hash=VALUES(password_hash),is_active=1');
    foreach ($users as [$name,$email,$phone,$password]) $userInsert->execute([$name,$email,$phone,password_hash($password,PASSWORD_DEFAULT)]);
    $admin=$db->prepare('INSERT INTO admins (name,email,password_hash,is_active) VALUES (?,?,?,1) ON DUPLICATE KEY UPDATE name=VALUES(name),password_hash=VALUES(password_hash),is_active=1');
    $admin->execute(['Riad Atlas Admin (démo)','admin@riad-atlas.local',password_hash('AtlasAdmin2026!',PASSWORD_DEFAULT)]);

    $rooms = [
        ['royal','Suite Royale','Suite','Un espace somptueux avec salon privé, balcon et jacuzzi pour une expérience royale.',3,2,1850.00,'https://images.unsplash.com/photo-1600585154340-be6161a56a0c?w=1200&q=85',['Lit king-size','Jacuzzi & balcon','Salon privé','Vue panoramique']],
        ['double','Chambre Double','Double','Parfaite pour les couples ou les amis, avec deux lits confortables et toutes commodités.',2,4,980.00,'https://images.unsplash.com/photo-1611892440504-42a792e24d32?w=1200&q=85',['Deux lits simples','Salle de bain moderne','Wi-Fi gratuit','Petit-déjeuner inclus']],
        ['simple','Chambre Simple','Simple','Idéale pour les voyageurs solo souhaitant le confort et la tranquillité à prix doux.',1,1,690.00,'https://images.unsplash.com/photo-1616594039964-ae9021a400a0?w=1200&q=85',['Lit simple confortable','Bureau de travail','Douche privative','Wi-Fi & TV écran plat']],
    ];
    $roomInsert=$db->prepare('INSERT INTO rooms (slug,name,room_type,description,capacity,inventory,price_per_night,currency,is_active) VALUES (?,?,?,?,?,?,?,\'MAD\',1) ON DUPLICATE KEY UPDATE name=VALUES(name),room_type=VALUES(room_type),description=VALUES(description),capacity=VALUES(capacity),inventory=VALUES(inventory),price_per_night=VALUES(price_per_night),currency=VALUES(currency),is_active=1');
    $roomFind=$db->prepare('SELECT id FROM rooms WHERE slug=?');
    $amenityFind=$db->prepare('SELECT id FROM amenities WHERE name=?');
    $amenityInsert=$db->prepare('INSERT INTO amenities (name) VALUES (?) ON DUPLICATE KEY UPDATE id=LAST_INSERT_ID(id)');
    $link=$db->prepare('INSERT IGNORE INTO room_amenities (room_id,amenity_id) VALUES (?,?)');
    $image=$db->prepare('INSERT IGNORE INTO room_images (room_id,image_url,alt_text,sort_order) VALUES (?,?,?,?)');
    foreach($rooms as [$slug,$name,$type,$description,$capacity,$inventory,$price,$url,$amenities]) {
        $roomInsert->execute([$slug,$name,$type,$description,$capacity,$inventory,$price]);$roomFind->execute([$slug]);$roomId=(int)$roomFind->fetchColumn();
        $image->execute([$roomId,$url,$name,0]);
        foreach($amenities as $amenity){$amenityInsert->execute([$amenity]);$amenityFind->execute([$amenity]);$link->execute([$roomId,(int)$amenityFind->fetchColumn()]);}
    }
    $userFind=$db->prepare('SELECT id FROM users WHERE email=?');$userFind->execute(['amina@riad-atlas.local']);$userId=(int)$userFind->fetchColumn();
    $royalFind=$db->prepare("SELECT id,price_per_night,currency FROM rooms WHERE slug='royal'");$royalFind->execute();$royal=$royalFind->fetch();
    $arrival=(new DateTimeImmutable('today',new DateTimeZone('UTC')))->modify('+45 days');$departure=$arrival->modify('+2 days');$total=(float)$royal['price_per_night']*2;
    $reservation=$db->prepare("INSERT INTO reservations (reference,user_id,room_id,status_code,guest_name,guest_email,guest_phone,check_in,check_out,guests,price_per_night,total_price,currency) VALUES ('ATLASDEMO0000001',?,?, 'pending','Amina Demo','amina@riad-atlas.local','+212600000101',?,?,2,?,?,?) ON DUPLICATE KEY UPDATE user_id=VALUES(user_id),room_id=VALUES(room_id),status_code='pending',check_in=VALUES(check_in),check_out=VALUES(check_out),guests=VALUES(guests),price_per_night=VALUES(price_per_night),total_price=VALUES(total_price),currency=VALUES(currency)");
    $reservation->execute([$userId,(int)$royal['id'],$arrival->format('Y-m-d'),$departure->format('Y-m-d'),$royal['price_per_night'],number_format($total,2,'.',''),$royal['currency']]);
    $db->commit();
    fwrite(STDOUT,"Demo data ready. Customer login: amina@riad-atlas.local / AtlasGuest2026!\nAdmin login: admin@riad-atlas.local / AtlasAdmin2026!\n");
} catch(Throwable $error) { if($db->inTransaction())$db->rollBack();fwrite(STDERR,$error->getMessage()."\n");exit(1); }
