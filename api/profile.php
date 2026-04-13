<?php
/**
 * 个人资料接口
 */
require_once __DIR__ . '/../db.php';

header('Content-Type: application/json');

// JWT验证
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

$user_id = $token_data['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    // 获取自己的资料
    try {
        $pdo = db();
        $stmt = $pdo->prepare("
            SELECT u.username, p.* FROM users u
            LEFT JOIN profiles p ON u.id = p.user_id
            WHERE u.id = ?
        ");
        $stmt->execute([$user_id]);
        $profile = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($profile && $profile['wechat_qr']) {
            $profile['wechat_qr'] = '/uploads/' . $profile['wechat_qr'];
        }

        echo json_encode(['success' => true, 'profile' => $profile]);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => '服务器错误']);
    }

} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 更新资料
    $input = json_decode(file_get_contents('php://input'), true);

    try {
        $pdo = db();

        $fields = [];
        $values = [];

        $allowed = ['birth_date', 'phone', 'wechat', 'message'];
        foreach ($allowed as $field) {
            if (isset($input[$field])) {
                $fields[] = "$field = ?";
                $values[] = $input[$field];
            }
        }

        if (!empty($fields)) {
            $fields[] = "updated_at = CURRENT_TIMESTAMP";
            $values[] = $user_id;

            $sql = "UPDATE profiles SET " . implode(', ', $fields) . " WHERE user_id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($values);
        }

        echo json_encode(['success' => true, 'message' => '资料已更新']);

    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => '服务器错误']);
    }
}
