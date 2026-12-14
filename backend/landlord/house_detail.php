<?php
/**
 * 房主查看房屋详情
 *
 * GET /backend/landlord/house_detail.php?house_id={id}
 * 安全：房主只能查看自己的房屋
 */

require_once __DIR__ . '/../common/init.php';

$landlordId = Auth::requireLogin('landlord');
$houseId = (int)get('house_id', 0);
if ($houseId <= 0) {
    Response::error(CODE_PARAM_ERROR, '参数不正确');
}

$house = Database::getInstance()->fetchOne(
    'SELECT id, landlord_id, title, city, address, area, room_type, rent, deposit,
            description, main_image, status, created_at, updated_at
     FROM houses WHERE id = ? AND landlord_id = ?',
    array($houseId, $landlordId)
);

if ($house === null) {
    // 可能不存在，也可能是他人房屋——统一提示，避免探测
    Response::error(CODE_NOT_FOUND, '房屋不存在');
}

Response::success($house);