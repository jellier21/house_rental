<?php
/**
 * 应用公共配置
 * 教材：《PHP动态网站开发实践教程》—— 分离数据库连接、统一配置管理（第7章 7.4.1）
 *
 * 使用说明：
 *   本项目所有公共文件通过本文件统一定义 price/应用参数，避免散落在业务代码中。
 *   数据库连接参数单独放在 config/database.php（禁止在业务代码中重复硬编码）。
 */

// 输出字符集统一 UTF-8
header('Content-Type: application/json; charset=utf-8');

// 允许跨域的前端来源（按环境调整；不能使用带凭证的 *）
// 开发环境 Vite 默认端口 5173，可根据自己的启动端口修改
$allowedOrigin = isset($_SERVER['HTTP_ORIGIN']) ? $_SERVER['HTTP_ORIGIN'] : '';
$allowList = array(
    'http://localhost:5173',
    'http://127.0.0.1:5173',
    'http://localhost:8081',
    'http://127.0.0.1:8081'
);

if (in_array($allowedOrigin, $allowList, true)) {
    // 仅允许明确列出的前端来源，且允许携带 Cookie 凭证
    header('Access-Control-Allow-Origin: ' . $allowedOrigin);
    header('Access-Control-Allow-Credentials: true');
    header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, X-Requested-With');
}

// 跨域预检请求直接结束（仅 Web 环境存在 REQUEST_METHOD；CLI 下跳过）
$requestMethod = isset($_SERVER['REQUEST_METHOD']) ? $_SERVER['REQUEST_METHOD'] : '';
if ($requestMethod === 'OPTIONS') {
    http_response_code(204);
    exit;
}

// Session 配置（教材第8章 Session）：
// Cookie 作用域限定在本项目路径，方便前后端分离下 Session 正常保持
// 仅在输出尚未发送且 Session 未启动时开启（CLI 测试环境无 HTTP 输出，同样可保持）
if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
    // 登录状态保持 24 小时（需求：未主动退出则 24 小时内有效）：
    // Cookie lifetime 与服务端 gc_maxlifetime 必须一致，否则会出现
    // "Cookie 还在但会话数据已被垃圾回收"的半死状态。
    // 从登录时刻起算 24 小时；主动退出（Auth::logout）会立即销毁会话并删除 Cookie。
    $sessionLifetime = 86400; // 24 小时
    ini_set('session.gc_maxlifetime', $sessionLifetime);
    // 显式指定 Cookie 属性，不依赖 php.ini 默认值：
    // lifetime  Cookie 24 小时后过期（默认 0 = 关浏览器即失效）；
    // httponly 防止 JS 读取会话 Cookie（XSS 时不被窃取）；
    // SameSite=Lax 防止跨站请求携带会话（CSRF 基础防护）；
    // 本地开发用 http 即可，Secure 仅部署到 HTTPS 时开启。
    session_set_cookie_params(array(
        'lifetime' => $sessionLifetime,
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => false
    ));
    session_name('HOUSERENTAL_SESSID');
    session_start();
}

// 统一返回格式约定：{"code":200,"message":"操作成功","data":{}}
define('CODE_SUCCESS', 200);
define('CODE_PARAM_ERROR', 400);
define('CODE_UNAUTHORIZED', 401);
define('CODE_FORBIDDEN', 403);
define('CODE_NOT_FOUND', 404);
define('CODE_SERVER_ERROR', 500);

// 分页最大每页条数
define('MAX_PAGE_SIZE', 50);

// 上传图片大小上限（2MB）
define('UPLOAD_MAX_SIZE', 2 * 1024 * 1024);

// 默认时区（教材第1章 1.5 配置 date.timezone = PRC）
date_default_timezone_set('PRC');