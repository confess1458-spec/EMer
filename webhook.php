<?php
$channelSecret = 'cd35fd2837c9dd48afab7547dc8f5f15';
$body = file_get_contents('php://input');
$signature = $_SERVER['HTTP_X_LINE_SIGNATURE'] ?? '';
$hash = base64_encode(hash_hmac('sha256', $body, $channelSecret, true));
if(!hash_equals($hash, $signature)){ http_response_code(400); exit; }

$data = json_decode($body, true);
foreach($data['events'] ?? [] as $event){
    $src = $event['source'] ?? [];
    file_put_contents(__DIR__.'/ids.log', json_encode($src, JSON_UNESCAPED_UNICODE).PHP_EOL, FILE_APPEND);
}
echo 'OK';
