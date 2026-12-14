<?php
/**
 * 租客查看当前租赁（含剩余天数/显示状态）
 * 到期状态动态计算（决策：end_date < 今天 视为已到期），不持久化
 *
 * GET /backend/tenant/current_rental.php
 * 成功：{"code":200,"message":"操作成功","data":{current_rental 或 null}}
 *
 * "当前租赁"指该租客 status 为 active 或 checkout_pending 的租赁记录。
 * 同一租客同一时刻最多一条有效租赁（业务约束：同一房屋只能租给一位租客）。
 * 若租期内超过一条（数据异常），取最近一条并返回合理值。
 * 已到期（end_date < 今天）且未退房完成的 active 租赁在"当前"中仍返回，
 * 前端据 remaining_days/display_status 提示"已到期待退房"，详见历史接口边界说明。
 */

require_once __DIR__ . '/../common/init.php';

$tenantId = Auth::requireLogin('tenant');

// 有效租赁：active 或 checkout_pending，取最新一条
$rental = Database::getInstance()->fetchOne(
    'SELECT r.id, r.house_id, h.title AS house_title, h.city, h.address,
            l.name AS landlord_name, l.phone AS landlord_phone,
            r.start_date, r.end_date, r.rent_amount, r.deposit_amount, r.status,
            DATEDIFF(r.end_date, CURDATE()) AS remaining_days
     FROM rental_records r
     JOIN houses h ON h.id = r.house_id
     JOIN landlords l ON l.id = r.landlord_id
     WHERE r.tenant_id = ? AND r.status IN (?, ?)
     ORDER BY r.id DESC LIMIT 1',
    array($tenantId, 'active', 'checkout_pending')
);

if ($rental === null) {
    // 没有当前租赁，data 置 null 表示"无"（区别于报错）
    Response::success(null, '操作成功');
}

// 组装前端可直接展示的显示状态（与房主 rental_list 同规则）
if ($rental['status'] === 'checkout_pending') {
    $rental['display_status'] = '退房处理中';
} elseif ((int)$rental['remaining_days'] < 0) {
    $rental['display_status'] = '已到期';
} elseif ((int)$rental['remaining_days'] <= 30) {
    $rental['display_status'] = '即将到期';
} else {
    $rental['display_status'] = '租赁中';
}

Response::success($rental);