<?php
/**
 * 用户注册接口
 */
require_once __DIR__ . '/../db.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

$username = trim($input['username'] ?? '');
$password = $input['password'] ?? '';
$verification_answer = trim($input['verification_answer'] ?? '');

// 验证必填字段
if (empty($username) || empty($password) || empty($verification_answer)) {
    http_response_code(400);
    echo json_encode(['error' => '请填写所有必填字段']);
    exit;
}

// 获取验证设置
try {
    $pdo = db();
    $stmt = $pdo->query("SELECT verification_question, verification_answer FROM settings WHERE id = 1");
    $settings = $stmt->fetch(PDO::FETCH_ASSOC);
    $question = $settings['verification_question'] ?? '班主任姓名';
    $correct_answer = $settings['verification_answer'] ?? '赵鹤玲';
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => '服务器错误']);
    exit;
}

// 验证答案（不区分大小写）
if ($verification_answer !== $correct_answer) {
    http_response_code(400);
    echo json_encode(['error' => $question . '验证失败']);
    exit;
}

// 验证密码长度
if (strlen($password) < 6) {
    http_response_code(400);
    echo json_encode(['error' => '密码至少6位']);
    exit;
}

try {
    $pdo = db();

    // 检查用户名是否已存在
    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
    $stmt->execute([$username]);
    if ($stmt->fetch()) {
        http_response_code(400);
        echo json_encode(['error' => '该姓名已注册']);
        exit;
    }

    // 创建用户
    $password_hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("INSERT INTO users (username, password_hash, teacher_name_verify) VALUES (?, ?, ?)");
    $stmt->execute([$username, $password_hash, $verification_answer]);

    $user_id = $pdo->lastInsertId();

    // 创建空资料
    $stmt = $pdo->prepare("INSERT INTO profiles (user_id) VALUES (?)");
    $stmt->execute([$user_id]);

    echo json_encode([
        'success' => true,
        'message' => '注册成功',
        'user_id' => $user_id
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => '服务器错误']);
}
