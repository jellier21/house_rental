<?php
/**
 * 租客查看退房申请及处理结果
 *
 * GET /backend/tenant/checkout_detail.php?checkout_id={id}
 * 安全：只能查看自己的退房申请（WHERE tenant_id = Session 值）
 * 成功：{"code":200,"message":"操作成功","data":{退房申请 + 关联租赁/房屋信息}}
 */

require_once __DIR__ . '/../common/init.php';

$tenantId = Auth::requireLogin('tenant');

$checkoutId = (int)get('checkout_id', 0);
if ($checkoutId <= 0) {
    Response::error(CODE_PARAM_ERROR, '参数不正确');
}

$checkout = Database::getInstance()->fetchOne(
    'SELECT co.id, co.rental_record_id, co.reason, co.status, co.landlord_remark,
            co.created_at, co.handled_at,
            h.title AS house_title, h.city, h.address,
            r.start_date, r.end_date, r.status AS rental_status
     FROM checkout_applications co
     JOIN rental_records r ON r.id = co.rental_record_id
     JOIN houses h ON h.id = r.house_id
     WHERE co.id = ? AND co.tenant_id = ?',
    array($checkoutId, $tenantId)
);

if ($checkout === null) {
    // 可能不存在，也可能是他人申请——统一提示，避免探测
    Response::error(CODE_NOT_FOUND, '退房申请不存在');
}

Response::success($checkout);