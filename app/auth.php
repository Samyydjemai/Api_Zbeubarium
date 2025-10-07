<?php
$headers = getallheaders();
if(!isset($headers['x-api-token']) || $headers['x-api-token'] !== 'eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9.eyJpYXQiOjE3NTgwMDgzNzEsImV4cCI6MTc1ODAxMTk3MSwiZGF0YSI6eyJ1c2VybmFtZSI6ImFkbWluIn19.V8_QiBaqOwjOlA-Uz4x0MkpXyFkTKVXFmkW7-iwgjtM') {
    http_response_code(403);
    echo json_encode(["error" => "Token invalide"]);
    exit();
}
?>