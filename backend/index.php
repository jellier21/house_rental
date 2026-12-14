<?php
/**
 * 健康检查接口（GET /backend/index.php）
 * 返回 PHP 版本、数据库配置状态、服务器时间，供前后端联调确认基础环境。
 */

require_once __DIR__ . '/common/init.php';

// 只允许 GET
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    Response::error(CODE_PARAM_ERROR, '仅支持 GET 请求');
}

// 读取数据库配置，判断是否仍为占位符（未配置）
// 与 Database 类一致：优先读取本机 local 配置
$localFile = __DIR__ . '/config/database.local.php';
$dbConfig = $localFile && file_exists($localFile)
    ? require $localFile
    : require __DIR__ . '/config/database.php';
$isPlaceholder = strpos($dbConfig['host'], '127.0.0.1') !== false
              || strpos($dbConfig['username'], 'root') !== false
              || strpos($dbConfig['dbname'], 'house_rental') !== false;

if ($isPlaceholder) {
    // 数据库未配置时不尝试连接，避免暴露占位符连接错误
    Response::success(array(
        'app' => 'house_rental',
        'php_version' => PHP_VERSION,
        'database' => 'not_configured',
        'server_time' => date('Y-m-d H:i:s'),
        'note' => '请先在 backend/config/database.php 填写数据库连接参数'
    ), '服务运行正常（数据库未配置）');
}

// 数据库已配置，测试真实连接（失败时由 Database 统一返回错误）
$db = Database::getInstance();
$ok = $db->getLink() instanceof mysqli;
$db->close();

Response::success(array(
    'app' => 'house_rental',
    'php_version' => PHP_VERSION,
    'database' => $ok ? 'connected' : 'connect_failed',
    'server_time' => date('Y-m-d H:i:s'),
    'session_status' => session_status() === PHP_SESSION_ACTIVE ? 'active' : 'inactive'
), '服务运行正常');