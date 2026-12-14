<?php
/**
 * 租客登录
 * 教材第8章 8.4 用户登录案例：md5+盐 密码存储、session 会话
 *
 * POST /backend/tenant/login.php
 * 参数：username, password
 * 成功：{"code":200,"message":"登录成功","data":{tenant_id,username,name}}
 */

require_once __DIR__ . '/../common/init.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    Response::error(CODE_PARAM_ERROR, '仅支持 POST 请求');
}

$username = post('username');
$password = post('password');
if ($username === '' || $password === '') {
    Response::error(CODE_PARAM_ERROR, '用户名和密码不能为空');
}

// 查询租客（参数化，教材 7.6 防注入）
$tenant = Database::getInstance()->fetchOne(
    'SELECT id, username, password, salt, status, name FROM tenants WHERE username = ?',
    array($username)
);

if ($tenant === null) {
    Response::error(CODE_PARAM_ERROR, '用户名或密码错误');
}

// 账号被禁用
if ((int)$tenant['status'] === 0) {
    Response::error(CODE_FORBIDDEN, '账号已被禁用，请联系管理员');
}

// MD5+盐 密码校验（教材 8.4）
if (!Auth::verifyPassword($password, $tenant['password'], $tenant['salt'])) {
    Response::error(CODE_PARAM_ERROR, '用户名或密码错误');
}

// 写入登录态（role=tenant, tenant_id）
Auth::setLogin('tenant', (int)$tenant['id']);

Response::success(array(
    'tenant_id' => (int)$tenant['id'],
    'username' => $tenant['username'],
    'name' => $tenant['name'] !== null ? $tenant['name'] : $tenant['username']
), '登录成功');