<?php
/**
 * 房主房屋上架/下架
 *
 * POST /backend/landlord/house_status.php
 * 参数：house_id, action(onsale/offsale)
 * 规则：
 *   - offsale（下架）：available -> offline
 *   - onsale（上架）：offline -> available
 *   - 已租赁（rented）房屋不可上下架，状态锁定
 * 成功：{"code":200,"message":"操作成功","data":null}
 */

require_once __DIR__ . '/../common/init.php';

$landlordId = Auth::requireLogin('landlord');
$houseId = (int)post('house_id', 0);
$action = post('action');
if ($houseId <= 0) {
    Response::error(CODE_PARAM_ERROR, '参数不正确');
}
if ($action !== 'onsale' && $action !== 'offsale') {
    Response::error(CODE_PARAM_ERROR, '操作类型不正确');
}

$db = Database::getInstance();

$house = $db->fetchOne(
    'SELECT id, status FROM houses WHERE id = ? AND landlord_id = ?',
    array($houseId, $landlordId)
);
if ($house === null) {
    Response::error(CODE_NOT_FOUND, '房屋不存在');
}

// 已出租（rented）房屋不可上下架，状态锁定（需求 4：出租与上下架互斥）
if ($house['status'] === 'rented') {
    Response::error(CODE_PARAM_ERROR, '该房屋正在出租中，不能上下架');
}

$newStatus = '';
if ($action === 'offsale') {
    // 下架：available -> offline
    if ($house['status'] !== 'available') {
        Response::error(CODE_PARAM_ERROR, '仅可上架状态的房屋可下架');
    }
    $newStatus = 'offline';
} else {
    // 上架：offline -> available
    if ($house['status'] !== 'offline') {
        Response::error(CODE_PARAM_ERROR, '仅可下架状态的房屋可上架');
    }
    $newStatus = 'available';
}

$db->execute(
    'UPDATE houses SET status = ?, updated_at = NOW() WHERE id = ? AND landlord_id = ?',
    array($newStatus, $houseId, $landlordId)
);

Response::success(null, $action === 'offsale' ? '已下架' : '已上架');