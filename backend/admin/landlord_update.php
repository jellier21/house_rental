<?php
/**
 * 修改房主资料（管理员）
 * 可修改：姓名、手机号、邮箱；（可选）重置密码，传 password 即修改
 * 教材第7章 7.4.5 数据修改
 *
 * POST /backend/admin/landlord_update.php
 * 参数：landlord_id, name, phone, email, password(可选)
 * 说明：不修改 username（登录账号不可改，避免外键/历史混乱）
 * 成功：{"code":200,"message":"修改成功","data":null}
 */

require_once __DIR__ . '/../common/init.php';

// 角色鉴权
Auth::requireLogin('admin');

$landlordId = (int)post('landlord_id', 0);
if ($landlordId <= 0) {
    Response::error(CODE_PARAM_ERROR, '参数不正确');
}

$name = post('name');
$phone = post('phone');
$email = post('email');
$password = post('password');

if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    Response::error(CODE_PARAM_ERROR, '邮箱格式不正确');
}
if ($password !== '') {
    if (strlen($password) < 6 || strlen($password) > 32) {
        Response::error(CODE_PARAM_ERROR, '密码长度需在 6-32 位之间');
    }
}

$db = Database::getInstance();

// 确认房主存在
$landlord = $db->fetchOne('SELECT id, username FROM landlords WHERE id = ?', array($landlordId));
if ($landlord === null) {
    Response::error(CODE_NOT_FOUND, '房主不存在');
}

// 动态构造 UPDATE（字段白名单来自本函数，非用户输入；值一律参数化）
$setParts = array('name = ?', 'phone = ?', 'email = ?');
$params = array($name !== '' ? $name : null, $phone !== '' ? $phone : null, $email !== '' ? $email : null);

if ($password !== '') {
    // 重置密码：重新生成 MD5+盐
    list($hash, $salt) = Auth::hashPassword($password);
    $setParts[] = 'password = ?';
    $params[] = $hash;
    $setParts[] = 'salt = ?';
    $params[] = $salt;
}

$setParts[] = 'updated_at = NOW()';
$params[] = $landlordId;

$sql = 'UPDATE landlords SET ' . implode(', ', $setParts) . ' WHERE id = ?';
$db->execute($sql, $params);

Response::success(null, '修改成功');