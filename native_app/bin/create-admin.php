<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/app/bootstrap.php';
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
function ask(string $label):string{fwrite(STDOUT,$label);return trim((string)fgets(STDIN));}
$mobile=MobileNumber::normalize(ask('Admin mobile: '));
$national=NationalCode::normalize(ask('Admin national code: '));
$name=ask('First name: ');$last=ask('Last name: ');
if(!MobileNumber::isValid($mobile)||!NationalCode::isValid($national)||strlen($name)<2||strlen($last)<2){fwrite(STDERR,"Invalid input. No account created.\n");exit(1);}
$password=bin2hex(random_bytes(20));
try{
 Database::transaction(function(PDO $pdo)use($mobile,$national,$name,$last,$password):void{
  $q=$pdo->prepare('SELECT id FROM users WHERE mobile=? OR national_code=? LIMIT 1');$q->execute([$mobile,$national]);if($q->fetchColumn())throw new RuntimeException('Mobile or national code already exists.');
  $i=$pdo->prepare("INSERT INTO users(mobile,national_code,first_name,last_name,password_hash,account_status,mobile_verified_at,approved_at,created_at,updated_at) VALUES(?,?,?,?,?,'approved',NOW(),NOW(),NOW(),NOW())");
  $i->execute([$mobile,$national,$name,$last,password_hash($password,PASSWORD_DEFAULT)]);
  $id=(int)$pdo->lastInsertId();$role=$pdo->prepare("INSERT INTO user_roles(user_id,role_id,assigned_at) SELECT ?,id,NOW() FROM roles WHERE role_key='admin'");$role->execute([$id]);
  if($role->rowCount()!==1)throw new RuntimeException('Admin role is missing; import the Native PHP schema first.');
 });
 fwrite(STDOUT,"Admin account created. Save this one-time password securely; it will not be shown again:\n".$password."\n");
}catch(Throwable $e){fwrite(STDERR,'Admin creation failed: '.$e->getMessage()."\n");exit(1);}
