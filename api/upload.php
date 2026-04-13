<?php
/**
 * 文件上传接口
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

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

// 检查是否有文件上传
if (empty($_FILES['file'])) {
    http_response_code(400);
    echo json_encode(['error' => '没有上传文件']);
    exit;
}

$file = $_FILES['file'];
$allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];

// 允许的图片类型
if (!in_array($file['type'], $allowed_types)) {
    http_response_code(400);
    echo json_encode(['error' => '只允许上传 JPG、PNG、GIF、WebP 格式图片']);
    exit;
}

// 文件大小限制 2MB
if ($file['size'] > 2 * 1024 * 1024) {
    http_response_code(400);
    echo json_encode(['error' => '文件大小不能超过2MB']);
    exit;
}

// 创建上传目录
if (!is_dir(UPLOAD_DIR)) {
    mkdir(UPLOAD_DIR, 0755, true);
}

// 生成唯一文件名
$ext = pathinfo($file['name'], PATHINFO_EXTENSION);
$filename = 'qr_' . $user_id . '_' . time() . '.' . $ext;
$filepath = UPLOAD_DIR . $filename;

if (move_uploaded_file($file['tmp_name'], $filepath)) {
    // 更新数据库
    $pdo = db();
    $stmt = $pdo->prepare("UPDATE profiles SET wechat_qr = ?, updated_at = CURRENT_TIMESTAMP WHERE user_id = ?");
    $stmt->execute([$filename, $user_id]);

    echo json_encode([
        'success' => true,
        'filename' => $filename,
        'url' => '/uploads/' . $filename
    ]);
} else {
    http_response_code(500);
    echo json_encode(['error' => '上传失败']);
}
