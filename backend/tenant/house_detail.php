<?php
/**
 * 租客查看房屋详情（公开接口）
 * 包含房主联系方式（姓名、手机号），便于租客联系看房
 *
 * GET /backend/tenant/house_detail.php?house_id={id}
 * 安全：仅 available 状态的房屋可查看（rented/offline/deleted 不可见）
 * 成功：{"code":200,"message":"操作成功","data":{房屋信息 + landlord 联系方式}}
 */

require_once __DIR__ . '/../common/init.php';

$houseId = (int)get('house_id', 0);
if ($houseId <= 0) {
    Response::error(CODE_PARAM_ERROR, '参数不正确');
}

$house = Database::getInstance()->fetchOne(
    'SELECT h.id, h.title, h.city, h.address, h.area, h.room_type, h.rent, h.deposit,
            h.description, h.main_image, h.created_at,
            l.name AS landlord_name, l.phone AS landlord_phone
     FROM houses h
     JOIN landlords l ON l.id = h.landlord_id
     WHERE h.id = ? AND h.status = ?',
    array($houseId, 'available')
);

if ($house === null) {
    // 不存在、已出租、下架或已删除，统一提示，避免探测
    Response::error(CODE_NOT_FOUND, '房屋不存在或不可租');
}

Response::success($house);