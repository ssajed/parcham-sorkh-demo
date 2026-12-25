<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/app/bootstrap.php';
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
$count=(new AccompanimentService())->expireUnanswered();
fwrite(STDOUT,'Expired unanswered movements: '.$count.PHP_EOL);
