<?php
/**
 * 租客注册
 * 教材依据：第8章 8.4 密码 MD5+盐 存储；第7章 7.4.4 数据添加
 *
 * POST /backend/tenant/register.php
 * 参数：username, password, name(可选), phone(可选), email(可选)
 * 成功：注册成功后直接写入登录态（自动登录），返回 tenant_id
 * 成功：{"code":200,"message":"注册成功","data":{tenant_id,username,name}}
 */

require_once __DIR__ . '/../common/init.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    Response::error(CODE_PARAM_ERROR, '仅支持 POST 请求');
}

$missing = checkRequired(array('username', 'password'));
if ($missing !== '') {
    Response::error(CODE_PARAM_ERROR, '必填参数不能为空：' . $missing);
}

$username = post('username');
$password = post('password');
$name = post('name');
$phone = post('phone');
$email = post('email');

// 格式校验（与管理员添加房主一致）
if (!preg_match('/^[A-Za-z0-9_]{3,20}$/', $username)) {
    Response::error(CODE_PARAM_ERROR, '用户名需为 3-20 位字母/数字/下划线');
}
if (strlen($password) < 6 || strlen($password) > 32) {
    Response::error(CODE_PARAM_ERROR, '密码长度需在 6-32 位之间');
}
if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    Response::error(CODE_PARAM_ERROR, '邮箱格式不正确');
}

$db = Database::getInstance();

// 用户名唯一性校验
$exists = $db->fetchOne('SELECT id FROM tenants WHERE username = ?', array($username));
if ($exists !== null) {
    Response::error(CODE_PARAM_ERROR, '用户名已存在');
}

// 生成密码哈希（MD5+盐，教材 8.4）
list($hash, $salt) = Auth::hashPassword($password);

// 插入租客
$affected = $db->execute(
    'INSERT INTO tenants (username, password, salt, name, phone, email, status)
     VALUES (?, ?, ?, ?, ?, ?, 1)',
    array($username, $hash, $salt,
          $name !== '' ? $name : null,
          $phone !== '' ? $phone : null,
          $email !== '' ? $email : null)
);

if ($affected <= 0) {
    Response::error(CODE_SERVER_ERROR, '注册失败，请稍后重试');
}

$tenantId = (int)$db->insertId();

// 注册成功后直接写入登录态（自动登录，前端免再走一次登录）
Auth::setLogin('tenant', $tenantId);

Response::success(array(
    'tenant_id' => $tenantId,
    'username' => $username,
    'name' => $name !== '' ? $name : $username
), '注册成功');