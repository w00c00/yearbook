<?php
/**
 * API路由入口
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';

// 解析请求
$request_uri = $_SERVER['REQUEST_URI'];
$script_name = dirname($_SERVER['SCRIPT_NAME']);

// 如果有查询字符串，从中提取路径
if (isset($_SERVER['QUERY_STRING']) && $_SERVER['QUERY_STRING']) {
    $path = '/' . ltrim($_SERVER['QUERY_STRING'], '/');
} else {
    $path = '/' . ltrim(str_replace($script_name, '', $request_uri), '/');
}

// 去掉查询参数，只保留路径部分，并去除前导斜杠用于路由匹配
$path = parse_url($path, PHP_URL_PATH);
$path = ltrim($path, '/');

// 简单路由
$parts = explode('/', trim($path, '/'));
$resource = $parts[0] ?? '';
$id = $parts[1] ?? null;

// 使用前缀匹配
if ($path === 'api/register') {
    include __DIR__ . '/api/register.php';
} elseif ($path === 'api/login') {
    include __DIR__ . '/api/login.php';
} elseif ($path === 'api/students') {
    include __DIR__ . '/api/students.php';
} elseif ($path === 'api/profile') {
    include __DIR__ . '/api/profile.php';
} elseif ($path === 'api/admin/users') {
    include __DIR__ . '/api/admin_users.php';
} elseif ($path === 'api/admin/login') {
    include __DIR__ . '/api/admin_login.php';
} elseif ($path === 'api/upload') {
    include __DIR__ . '/api/upload.php';
} elseif ($path === 'api/settings') {
    include __DIR__ . '/api/settings.php';
} elseif (strpos($path, 'api/admin/user/') === 0) {
    // 匹配 api/admin/user/{id}
    include __DIR__ . '/api/admin_user.php';
} else {
        // 静态文件或前台路由
        $file = __DIR__ . '/static' . $path;
        if ($path === '/' || $path === '') {
            include __DIR__ . '/static/index.html';
        } elseif (is_file($file)) {
            $ext = pathinfo($file, PATHINFO_EXTENSION);
            $mime_types = [
                'html' => 'text/html',
                'css' => 'text/css',
                'js' => 'application/javascript',
                'json' => 'application/json',
                'png' => 'image/png',
                'jpg' => 'image/jpeg',
                'gif' => 'image/gif',
                'svg' => 'image/svg+xml',
            ];
            if (isset($mime_types[$ext])) {
                header('Content-Type: ' . $mime_types[$ext]);
            }
            readfile($file);
        } else {
            http_response_code(404);
            echo json_encode(['error' => 'Not found']);
        }
}
