<?php
require __DIR__.'/bootstrap.php';
if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);exit('POST only');}
verify_csrf(); session_unset(); session_regenerate_id(true);
header('Location: login.php');exit;
