<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { fwrite(STDERR,"CLI only.\n"); exit(1); }
require dirname(__DIR__) . '/src/bootstrap.php';
$ask=static function(string $prompt): string {fwrite(STDOUT,$prompt);return trim((string)fgets(STDIN));};
$name=$ask('Administrator name: ');$email=strtolower($ask('Administrator email: '));
if(mb_strlen($name)<2||!filter_var($email,FILTER_VALIDATE_EMAIL)){fwrite(STDERR,"Invalid name or email.\n");exit(1);}
if(DIRECTORY_SEPARATOR==='\\'){$password=$ask('Password (input visible on Windows): ');}else{fwrite(STDOUT,'Password: ');system('stty -echo');$password=trim((string)fgets(STDIN));system('stty echo');fwrite(STDOUT,"\n");}
if(strlen($password)<12){fwrite(STDERR,"Use at least 12 characters.\n");exit(1);}
$stmt=$db->prepare('INSERT INTO admins (name,email,password_hash) VALUES (?,?,?)');$stmt->execute([$name,$email,password_hash($password,PASSWORD_DEFAULT)]);fwrite(STDOUT,"Administrator created.\n");
