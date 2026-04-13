<?php
/**
 * 管理员获取用户列表接口
 */
require_once __DIR__ . '/../db.php';

header('Content-Type: application/json');

// 管理员JWT验证
function verifyAdminJWT($token) {
    $parts = explode('.', $token);
    if (count($parts) !== 3) return false;
    list($header, $payload, $signature) = $parts;
    $expected_sig = base64_encode(hash_hmac('sha256', "$header.$payload", JWT_SECRET, true));
    if ($signature !== $expected_sig) return false;
    $data = json_decode(base64_decode($payload), true);
    if (!$data || $data['exp'] < time() || empty($data['is_admin'])) return false;
    return $data;
}

$auth = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
if (!preg_match('/^Bearer\s+(.+)$/i', $auth, $m)) {
    http_response_code(401);
    echo json_encode(['error' => '未授权']);
    exit;
}

if (!verifyAdminJWT($m[1])) {
    http_response_code(401);
    echo json_encode(['error' => '令牌无效或权限不足']);
    exit;
}

try {
    $pdo = db();

    $stmt = $pdo->query("
        SELECT u.id, u.username, u.teacher_name_verify, u.created_at,
               p.birth_date, p.phone, p.wechat, p.message
        FROM users u
        LEFT JOIN profiles p ON u.id = p.user_id
        ORDER BY u.created_at ASC
    ");

    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success' => true,
        'users' => $users
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => '服务器错误']);
}
