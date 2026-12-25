<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/_app-bootstrap.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
function chat_json(int $status,array $payload): never { http_response_code($status); echo json_encode($payload,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES); exit; }
try {
    Auth::requireApproved(); $uid=(int)Auth::id(); $pdo=Database::connection();
    if (Http::method()==='GET') {
        $agreementId=filter_input(INPUT_GET,'agreement_id',FILTER_VALIDATE_INT) ?: 0; $after=max(0,(int)($_GET['after_id']??0));
        $check=$pdo->prepare("SELECT id,helper_id FROM accompaniment_agreements WHERE id=? AND (requester_id=? OR helper_id=?) AND status IN ('agreed','in_progress')");
        $check->execute([$agreementId,$uid,$uid]); $chatAgreement=$check->fetch();
        if(!$chatAgreement) chat_json(403,['error'=>'دسترسی به این گفت‌وگو مجاز نیست.']);
        if((int)$chatAgreement['helper_id']===$uid && !Auth::hasRole('helper')) chat_json(403,['error'=>'برای ادامه فعالیت همراه‌یار، ابتدا توافق‌نامه جدید را امضا کن.']);
        $q=$pdo->prepare('SELECT c.id,c.message,c.sender_id,c.created_at,u.first_name FROM accompaniment_chat_messages c JOIN users u ON u.id=c.sender_id WHERE c.agreement_id=? AND c.id>? ORDER BY c.id ASC LIMIT 100');
        $q->execute([$agreementId,$after]); chat_json(200,['messages'=>$q->fetchAll(PDO::FETCH_ASSOC)]);
    }
    if (Http::method()!=='POST') chat_json(405,['error'=>'روش درخواست مجاز نیست.']);
    $input=json_decode((string)file_get_contents('php://input'),true);
    if(!is_array($input) || !Csrf::verify((string)($input['csrf']??''))) chat_json(419,['error'=>'نشست منقضی شده است؛ صفحه را تازه‌سازی کن.']);
    $agreementId=(int)($input['agreement_id']??0); $message=trim((string)($input['message']??''));
    if($message==='' || mb_strlen($message)>1000) chat_json(422,['error'=>'پیام باید بین ۱ تا ۱۰۰۰ نویسه باشد.']);
    $check=$pdo->prepare("SELECT id,helper_id FROM accompaniment_agreements WHERE id=? AND (requester_id=? OR helper_id=?) AND status IN ('agreed','in_progress')");
    $check->execute([$agreementId,$uid,$uid]); $chatAgreement=$check->fetch();
    if(!$chatAgreement) chat_json(403,['error'=>'گفت‌وگو فقط برای طرفین توافق فعال است.']);
    if((int)$chatAgreement['helper_id']===$uid && !Auth::hasRole('helper')) chat_json(403,['error'=>'برای ادامه فعالیت همراه‌یار، ابتدا توافق‌نامه جدید را امضا کن.']);
    $insert=$pdo->prepare('INSERT INTO accompaniment_chat_messages (agreement_id,sender_id,message) VALUES (?,?,?)');
    $insert->execute([$agreementId,$uid,$message]);
    $q=$pdo->prepare('SELECT c.id,c.message,c.sender_id,c.created_at,u.first_name FROM accompaniment_chat_messages c JOIN users u ON u.id=c.sender_id WHERE c.id=?');
    $q->execute([(int)$pdo->lastInsertId()]); chat_json(201,['message'=>$q->fetch(PDO::FETCH_ASSOC)]);
} catch(Throwable $e) { error_log('[Paracham Sorkh] Chat API: '.$e->getMessage()); chat_json(500,['error'=>'ارسال یا دریافت پیام ممکن نشد.']); }
