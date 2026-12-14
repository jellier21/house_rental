<?php
/**
 * 管理员登录
 * 教材第8章 8.4 用户登录案例：
 *   1）接收用户名密码 → 查询 → 比对密码 → 写入 Session → 后续页面校验
 *   2）密码使用 MD5+盐 加密存储（教材 8.4）
 *
 * POST /backend/admin/login.php
 * 参数：username, password
 * 成功：{"code":200,"message":"登录成功","data":{admin_id,...}}
 */

require_once __DIR__ . '/../common/init.php';

// 仅允许 POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    Response::error(CODE_PARAM_ERROR, '仅支持 POST 请求');
}

// 必填校验
$username = post('username');
$password = post('password');
if ($username === '' || $password === '') {
    Response::error(CODE_PARAM_ERROR, '用户名和密码不能为空');
}

// 查询管理员（参数化，教材 7.6 防注入）
$admin = Database::getInstance()->fetchOne(
    'SELECT id, username, password, salt, status, real_name FROM admins WHERE username = ?',
    array($username)
);

// 用户不存在
if ($admin === null) {
    Response::error(CODE_PARAM_ERROR, '用户名或密码错误');
}

// 账号被禁用
if ((int)$admin['status'] === 0) {
    Response::error(CODE_FORBIDDEN, '账号已被禁用，请联系系统管理');
}

// 密码校验（MD5+盐，教材 8.4）
if (!Auth::verifyPassword($password, $admin['password'], $admin['salt'])) {
    Response::error(CODE_PARAM_ERROR, '用户名或密码错误');
}

// 写入登录态 Session
Auth::setLogin('admin', (int)$admin['id']);

// 不返回密码/盐
Response::success(array(
    'admin_id' => (int)$admin['id'],
    'username' => $admin['username'],
    'real_name' => $admin['real_name']
), '登录成功');