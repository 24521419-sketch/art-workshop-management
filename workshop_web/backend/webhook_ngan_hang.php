<?php
// Webhook nhan bien dong so du (giong SePay/Casso). Dung de test bang Postman/curl:
//   curl -X POST http://localhost/art-workshop-management/workshop_web/backend/webhook_ngan_hang.php \
//     -H "Authorization: Apikey atelier-demo-key" -H "Content-Type: application/json" \
//     -d '{"id":"FT123","transferAmount":180000,"content":"ATELIER HD20"}'
require_once __DIR__ . '/payment_gateway.php';
header('Content-Type: application/json; charset=utf-8');
$cfg = pg_settings();
if (empty($cfg['sim_enabled']) || $cfg['webhook_key'] === '') { http_response_code(403); echo json_encode(['success' => false, 'message' => 'Webhook dang tat']); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); echo json_encode(['success' => false]); exit; }
$auth = $_SERVER['HTTP_AUTHORIZATION'] ?? ($_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '');
if (!hash_equals('Apikey ' . $cfg['webhook_key'], trim($auth))) { http_response_code(401); echo json_encode(['success' => false, 'message' => 'Sai API key']); exit; }
$in = json_decode((string)file_get_contents('php://input'), true);
if (!is_array($in)) { http_response_code(400); echo json_encode(['success' => false, 'message' => 'JSON khong hop le']); exit; }
$r = pg_receive_transaction($pdo, (string)($in['id'] ?? ''), (int)round((float)($in['transferAmount'] ?? 0)), (string)($in['content'] ?? ''), 'WEBHOOK');
echo json_encode(['success' => $r['KetQua'] === 'KHOP', 'result' => $r['KetQua'], 'mahd' => $r['MaHD'], 'message' => $r['GhiChu'], 'duplicate' => $r['duplicate']]);
