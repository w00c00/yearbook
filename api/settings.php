<?php
/**
 * 网站设置接口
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

// GET: 获取设置
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    try {
        $pdo = db();
        $stmt = $pdo->query("SELECT * FROM settings WHERE id = 1");
        $settings = $stmt->fetch(PDO::FETCH_ASSOC);

        echo json_encode([
            'success' => true,
            'site_title' => $settings['site_title'] ?? '同学录',
            'site_subtitle' => $settings['site_subtitle'] ?? '2027届1班 · 同学录',
            'verification_question' => $settings['verification_question'] ?? '班主任姓名',
            'verification_answer' => $settings['verification_answer'] ?? '赵鹤玲'
        ]);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => '服务器错误']);
    }
    exit;
}

// POST: 更新设置（需管理员权限）
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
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

    $input = json_decode(file_get_contents('php://input'), true);

    try {
        $pdo = db();
        $site_title = trim($input['site_title'] ?? '');
        $site_subtitle = trim($input['site_subtitle'] ?? '');
        $verification_question = trim($input['verification_question'] ?? '');
        $verification_answer = trim($input['verification_answer'] ?? '');

        $stmt = $pdo->prepare("UPDATE settings SET site_title = ?, site_subtitle = ?, verification_question = ?, verification_answer = ?, updated_at = CURRENT_TIMESTAMP WHERE id = 1");
        $stmt->execute([$site_title, $site_subtitle, $verification_question, $verification_answer]);

        echo json_encode(['success' => true, 'message' => '设置已保存']);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => '服务器错误']);
    }
    exit;
}

http_response_code(405);
echo json_encode(['error' => 'Method not allowed']);
