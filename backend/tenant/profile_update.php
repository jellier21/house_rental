<?php
/**
 * 租客修改个人资料
 * 可修改：姓名、手机号、邮箱；password 传则改密码（MD5+盐 重新生成）
 * 与房主 profile_update.php 同风格实现
 *
 * POST /backend/tenant/profile_update.php
 * 参数：name, phone, email, password(可选)、old_password(改密码时必填)
 * 成功：{"code":200,"message":"修改成功","data":null}
 *
 * 注意：name/phone/email 为空表示置空（NULL），前端必须回传当前值，
 *       只改其中一项时也要带上其余项的现有值，否则会被清空。
 */

require_once __DIR__ . '/../common/init.php';

$tenantId = Auth::requireLogin('tenant');

$name = post('name');
$phone = post('phone');
$email = post('email');
$password = post('password');
$oldPassword = post('old_password');

if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    Response::error(CODE_PARAM_ERROR, '邮箱格式不正确');
}
if ($password !== '') {
    if (strlen($password) < 6 || strlen($password) > 32) {
        Response::error(CODE_PARAM_ERROR, '密码长度需在 6-32 位之间');
    }
}

$db = Database::getInstance();

$tenant = $db->fetchOne(
    'SELECT id, password, salt FROM tenants WHERE id = ?',
    array($tenantId)
);
if ($tenant === null) {
    Response::error(CODE_NOT_FOUND, '账号不存在');
}

$setParts = array('name = ?', 'phone = ?', 'email = ?', 'updated_at = NOW()');
$params = array($name !== '' ? $name : null, $phone !== '' ? $phone : null, $email !== '' ? $email : null);

if ($password !== '') {
    // 修改密码需验证原密码（教材 8.4 登录校验思想）
    if ($oldPassword === '' || !Auth::verifyPassword($oldPassword, $tenant['password'], $tenant['salt'])) {
        Response::error(CODE_PARAM_ERROR, '原密码不正确');
    }
    list($hash, $salt) = Auth::hashPassword($password);
    $setParts[] = 'password = ?';
    $params[] = $hash;
    $setParts[] = 'salt = ?';
    $params[] = $salt;
}

$params[] = $tenantId;
$db->execute(
    'UPDATE tenants SET ' . implode(', ', $setParts) . ' WHERE id = ?',
    $params
);

Response::success(null, '修改成功');