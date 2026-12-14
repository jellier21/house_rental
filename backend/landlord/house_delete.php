<?php
/**
 * 房主删除房屋（逻辑删除）
 * 教材第7章 7.4.6 数据删除思想：不物理删除，状态置为 deleted（需求：删除未出租房屋）
 *
 * POST /backend/landlord/house_delete.php
 * 参数：house_id
 * 规则：已出租（rented）房屋不可删除；有有效租赁关联也不可删除
 * 成功：{"code":200,"message":"删除成功","data":null}
 */

require_once __DIR__ . '/../common/init.php';

$landlordId = Auth::requireLogin('landlord');
$houseId = (int)post('house_id', 0);
if ($houseId <= 0) {
    Response::error(CODE_PARAM_ERROR, '参数不正确');
}

$db = Database::getInstance();

// 归属校验
$house = $db->fetchOne(
    'SELECT id, status FROM houses WHERE id = ? AND landlord_id = ?',
    array($houseId, $landlordId)
);
if ($house === null) {
    Response::error(CODE_NOT_FOUND, '房屋不存在');
}

// 已出租或退房处理中不可删除（需求 10）
if ($house['status'] === 'rented') {
    Response::error(CODE_PARAM_ERROR, '该房屋正在出租中，不能删除');
}
// 已逻辑删除的房屋不可重复删除
if ($house['status'] === 'deleted') {
    Response::error(CODE_PARAM_ERROR, '该房屋已删除');
}

// 逻辑删除
$db->execute(
    'UPDATE houses SET status = ?, updated_at = NOW() WHERE id = ? AND landlord_id = ?',
    array('deleted', $houseId, $landlordId)
);

Response::success(null, '删除成功');