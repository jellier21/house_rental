<?php
/**
 * 房主详情（管理员）
 * 返回房主基本信息 + 名下房屋数 + 当前有效租赁数（便于管理员查看经营情况）
 *
 * GET /backend/admin/landlord_detail.php?landlord_id={id}
 * 成功：{"code":200,"message":"操作成功","data":{...基本信息 + stats}}
 */

require_once __DIR__ . '/../common/init.php';

// 角色鉴权
Auth::requireLogin('admin');

$landlordId = (int)get('landlord_id', 0);
if ($landlordId <= 0) {
    Response::error(CODE_PARAM_ERROR, '参数不正确');
}

$db = Database::getInstance();

// 基本信息（不返回密码/盐）
$landlord = $db->fetchOne(
    'SELECT id, username, name, phone, email, status, created_at, updated_at
     FROM landlords WHERE id = ?',
    array($landlordId)
);

if ($landlord === null) {
    Response::error(CODE_NOT_FOUND, '房主不存在');
}

// 名下房屋数
$houseCount = (int)$db->fetchOne(
    'SELECT COUNT(*) AS cnt FROM houses WHERE landlord_id = ? AND status <> ?',
    array($landlordId, 'deleted')
)['cnt'];

// 当前有效租赁数（active 或 checkout_pending）
$activeRentalCount = 0;
$record = $db->fetchOne(
    'SELECT COUNT(*) AS cnt FROM rental_records
     WHERE landlord_id = ? AND status IN (?, ?)',
    array($landlordId, 'active', 'checkout_pending')
);
if ($record !== null) {
    $activeRentalCount = (int)$record['cnt'];
}

$landlord['stats'] = array(
    'house_count' => $houseCount,
    'active_rental_count' => $activeRentalCount
);

Response::success($landlord);