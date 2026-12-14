<?php
/**
 * 添加房主（管理员）
 * 教材第8章 8.4 密码 MD5+盐 存储；第7章 7.4.4 数据添加
 *
 * POST /backend/admin/landlord_add.php
 * 参数：username, password, name, phone, email
 * 成功：{"code":200,"message":"添加成功","data":{landlord_id}}
 */

require_once __DIR__ . '/../common/init.php';

// 角色鉴权
Auth::requireLogin('admin');

// 必填校验
$missing = checkRequired(array('username', 'password'));
if ($missing !== '') {
    Response::error(CODE_PARAM_ERROR, '必填参数不能为空：' . $missing);
}

$username = post('username');
$password = post('password');
$name = post('name');
$phone = post('phone');
$email = post('email');

// 格式校验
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
$exists = $db->fetchOne('SELECT id FROM landlords WHERE username = ?', array($username));
if ($exists !== null) {
    Response::error(CODE_PARAM_ERROR, '用户名已存在');
}

// 生成密码哈希（MD5+盐，教材 8.4）
list($hash, $salt) = Auth::hashPassword($password);

// 插入房主（参数化）
$affected = $db->execute(
    'INSERT INTO landlords (username, password, salt, name, phone, email, status)
     VALUES (?, ?, ?, ?, ?, ?, 1)',
    array($username, $hash, $salt, $name !== '' ? $name : null, $phone !== '' ? $phone : null, $email !== '' ? $email : null)
);

if ($affected <= 0) {
    Response::error(CODE_SERVER_ERROR, '添加失败，请稍后重试');
}

Response::success(array('landlord_id' => (int)$db->insertId()), '添加成功');