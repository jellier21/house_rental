<?php
/**
 * 禁用/恢复房主账号（管理员）
 * 教材第7章 7.4.6 数据删除：不物理删除，采用状态禁用（需求：禁止破坏性删除）
 *
 * POST /backend/admin/landlord_status.php
 * 参数：landlord_id, action (disable | enable)
 * 成功：{"code":200,"message":"操作成功","data":null}
 */

require_once __DIR__ . '/../common/init.php';

// 角色鉴权
Auth::requireLogin('admin');

$landlordId = (int)post('landlord_id', 0);
$action = post('action');
if ($landlordId <= 0) {
    Response::error(CODE_PARAM_ERROR, '参数不正确');
}
if ($action !== 'disable' && $action !== 'enable') {
    Response::error(CODE_PARAM_ERROR, '操作类型不正确');
}

$db = Database::getInstance();

// 确认房主存在
$landlord = $db->fetchOne('SELECT id, status FROM landlords WHERE id = ?', array($landlordId));
if ($landlord === null) {
    Response::error(CODE_NOT_FOUND, '房主不存在');
}

$newStatus = ($action === 'disable') ? 0 : 1;
if ((int)$landlord['status'] === $newStatus) {
    Response::error(CODE_PARAM_ERROR, $action === 'disable' ? '该房主已被禁用' : '该房主已是启用状态');
}

$db->execute('UPDATE landlords SET status = ?, updated_at = NOW() WHERE id = ?', array($newStatus, $landlordId));

Response::success(null, $action === 'disable' ? '账号已禁用' : '账号已恢复');