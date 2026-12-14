<?php
/**
 * 房主登录
 * 教材第8章 8.4 用户登录案例：md5+盐 密码存储、session 会话
 *
 * POST /backend/landlord/login.php
 * 参数：username, password
 * 成功：{"code":200,"message":"登录成功","data":{landlord_id,...}}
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

// 查询房主（参数化，教材 7.6 防注入）
$landlord = Database::getInstance()->fetchOne(
    'SELECT id, username, password, salt, status, name FROM landlords WHERE username = ?',
    array($username)
);

if ($landlord === null) {
    Response::error(CODE_PARAM_ERROR, '用户名或密码错误');
}

// 账号被禁用（管理员禁用后房主不可登录）
if ((int)$landlord['status'] === 0) {
    Response::error(CODE_FORBIDDEN, '账号已被禁用，请联系管理员');
}

// MD5+盐 密码校验（教材 8.4）
if (!Auth::verifyPassword($password, $landlord['password'], $landlord['salt'])) {
    Response::error(CODE_PARAM_ERROR, '用户名或密码错误');
}

// 写入登录态（role=landlord, landlord_id）
Auth::setLogin('landlord', (int)$landlord['id']);

Response::success(array(
    'landlord_id' => (int)$landlord['id'],
    'username' => $landlord['username'],
    'name' => $landlord['name']
), '登录成功');