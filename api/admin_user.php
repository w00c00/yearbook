<?php
/**
 * 管理员删除用户接口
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

if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

// 从URL获取用户ID
$request_uri = $_SERVER['REQUEST_URI'];
if (preg_match('/\/api\/admin\/user\/(\d+)$/', $request_uri, $m)) {
    $user_id = (int)$m[1];
} else {
    $input = json_decode(file_get_contents('php://input'), true);
    $user_id = (int)($input['user_id'] ?? 0);
}

if ($user_id <= 0) {
    http_response_code(400);
    echo json_encode(['error' => '无效的用户ID']);
    exit;
}

try {
    $pdo = db();

    // 获取用户的微信二维码，删除文件
    $stmt = $pdo->prepare("SELECT wechat_qr FROM profiles WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $profile = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($profile && $profile['wechat_qr']) {
        $qr_file = UPLOAD_DIR . $profile['wechat_qr'];
        if (file_exists($qr_file)) {
            unlink($qr_file);
        }
    }

    // 删除用户（级联删除profile）
    $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
    $stmt->execute([$user_id]);

    echo json_encode(['success' => true, 'message' => '用户已删除']);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => '服务器错误']);
}
