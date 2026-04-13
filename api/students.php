<?php
/**
 * 获取同学列表接口
 */
require_once __DIR__ . '/../db.php';

header('Content-Type: application/json');

// 简单JWT验证
function verifyJWT($token) {
    $parts = explode('.', $token);
    if (count($parts) !== 3) return false;

    list($header, $payload, $signature) = $parts;

    $expected_sig = base64_encode(hash_hmac('sha256', "$header.$payload", JWT_SECRET, true));
    if ($signature !== $expected_sig) return false;

    $data = json_decode(base64_decode($payload), true);
    if (!$data || $data['exp'] < time()) return false;

    return $data;
}

$auth = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
if (!preg_match('/^Bearer\s+(.+)$/i', $auth, $m)) {
    http_response_code(401);
    echo json_encode(['error' => '未授权']);
    exit;
}

$token_data = verifyJWT($m[1]);
if (!$token_data) {
    http_response_code(401);
    echo json_encode(['error' => '令牌无效或已过期']);
    exit;
}

try {
    $pdo = db();

    // 获取所有用户及其资料
    $stmt = $pdo->query("
        SELECT u.id, u.username, u.created_at,
               p.birth_date, p.phone, p.wechat, p.wechat_qr, p.message
        FROM users u
        LEFT JOIN profiles p ON u.id = p.user_id
        ORDER BY u.created_at ASC
    ");

    $students = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // 隐藏敏感信息
    foreach ($students as &$s) {
        unset($s['phone']); // 不公开电话
        if ($s['wechat_qr']) {
            $s['wechat_qr'] = '/uploads/' . $s['wechat_qr'];
        }
    }

    echo json_encode([
        'success' => true,
        'students' => $students
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => '服务器错误']);
}
