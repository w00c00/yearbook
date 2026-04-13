<?php
/**
 * 同学录配置文件
 * 复制此文件为 config.php 并修改其中的值
 */

// JWT密钥（生产环境请修改，修改后请勿泄露）
define('JWT_SECRET', 'CHANGE_ME_TO_A_RANDOM_SECRET_KEY');

// 数据库路径
define('DB_PATH', __DIR__ . '/data/yearbook.db');

// 上传目录
define('UPLOAD_DIR', __DIR__ . '/uploads/');

// JWT过期时间（7天）
define('JWT_EXPIRY', 7 * 24 * 60 * 60);

// CORS头（外网访问需要配置域名）
$allowed_origins = [
    'http://localhost',
    'http://127.0.0.1',
    // 添加你的域名，例如：
    // 'https://yearbook.example.com'
];

$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if (in_array($origin, $allowed_origins)) {
    header("Access-Control-Allow-Origin: $origin");
}
header('Access-Control-Allow-Methods: GET, POST, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Access-Control-Allow-Credentials: true');

// 处理OPTIONS预检请求
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}
