<?php
declare(strict_types=1);
require dirname(__DIR__) . '/src/Api/HttpException.php';
require dirname(__DIR__) . '/src/Services/RoomService.php';
use Riad\Api\HttpException;
use Riad\Services\RoomService;

$passed=0;
foreach ([['2035-05-10','2035-05-11'],['2035-12-30','2036-01-02']] as [$arrival,$departure]) {
    RoomService::dates($arrival,$departure);$passed++;
}
foreach ([['2035-05-10','2035-05-10'],['2035-05-12','2035-05-11'],['2035-02-30','2035-03-02'],['tomorrow','2035-05-12']] as [$arrival,$departure]) {
    try { RoomService::dates($arrival,$departure);fwrite(STDERR,"Unexpected acceptance: {$arrival} {$departure}\n");exit(1); }
    catch(HttpException) {$passed++;}
}
$past=(new DateTimeImmutable('yesterday',new DateTimeZone('UTC')));
try { RoomService::dates($past->format('Y-m-d'),$past->modify('+1 day')->format('Y-m-d'));fwrite(STDERR,"Unexpected acceptance of a past date.\n");exit(1); }
catch(HttpException) {$passed++;}
fwrite(STDOUT,"{$passed} date validation cases passed.\n");
