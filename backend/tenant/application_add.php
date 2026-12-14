<?php
/**
 * 租客提交租房申请
 * 教材第7章 7.4.4 数据添加
 *
 * POST /backend/tenant/application_add.php
 * 参数：house_id(必填), rental_months(必填，期望租期月数，1-60), expected_move_in_date(必填),
 *       message(可选)
 * 成功：{"code":200,"message":"提交成功","data":{application_id}}
 *
 * 校验（服务端二次验证，前端校验不能替代）：
 *   1. 房屋必须存在且为 available（rented/offline/deleted 不可申请）
 *   2. 期望入住日期必须是今天或以后
 *   3. 同一租客对同一房屋不能有重复 pending 申请（数据库无部分唯一索引，应用层校验）
 *   4. 该房屋当前不能有有效租赁（active / checkout_pending）
 */

require_once __DIR__ . '/../common/init.php';

$tenantId = Auth::requireLogin('tenant');

$missing = checkRequired(array('house_id', 'expected_move_in_date', 'rental_months'));
if ($missing !== '') {
    Response::error(CODE_PARAM_ERROR, '必填参数不能为空：' . $missing);
}

$houseId = (int)post('house_id', 0);
$expectedDate = post('expected_move_in_date');
$months = (int)post('rental_months', 0);
$message = post('message');

if ($houseId <= 0) {
    Response::error(CODE_PARAM_ERROR, '参数不正确');
}
if ($months < 1 || $months > 60) {
    Response::error(CODE_PARAM_ERROR, '租期需在 1-60 个月之间');
}
if (strlen($message) > 500) {
    Response::error(CODE_PARAM_ERROR, '申请说明过长');
}

// 期望日期格式校验（Y-m-d）
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $expectedDate)) {
    Response::error(CODE_PARAM_ERROR, '期望入住日期格式不正确');
}
if ($expectedDate < date('Y-m-d')) {
    Response::error(CODE_PARAM_ERROR, '期望入住日期不能早于今天');
}

$db = Database::getInstance();

// 1. 复查房屋状态（必须 available）
$house = $db->fetchOne(
    'SELECT id, landlord_id, status FROM houses WHERE id = ? AND status = ?',
    array($houseId, 'available')
);
if ($house === null) {
    Response::error(CODE_PARAM_ERROR, '该房屋当前不可出租（不存在、已出租或已下架）');
}

// 2. 重复 pending 申请拦截（同一租客 + 同一房屋 + 待处理）
$dup = $db->fetchOne(
    'SELECT id FROM rental_applications
     WHERE house_id = ? AND tenant_id = ? AND status = ?',
    array($houseId, $tenantId, 'pending')
);
if ($dup !== null) {
    Response::error(CODE_PARAM_ERROR, '你已对该房屋提交过申请，请等待房主处理');
}

// 3. 该房屋当前不能有有效租赁（双保险，租客侧同样复查）
$activeRental = $db->fetchOne(
    'SELECT id FROM rental_records WHERE house_id = ? AND status IN (?, ?)',
    array($houseId, 'active', 'checkout_pending')
);
if ($activeRental !== null) {
    Response::error(CODE_PARAM_ERROR, '该房屋已有租客，不可申请');
}

// 4. 插入申请
$affected = $db->execute(
    'INSERT INTO rental_applications
        (house_id, tenant_id, expected_move_in_date, rental_months, message, status)
     VALUES (?, ?, ?, ?, ?, ?)',
    array($houseId, $tenantId, $expectedDate, $months,
          $message !== '' ? $message : null,
          'pending')
);

if ($affected <= 0) {
    Response::error(CODE_SERVER_ERROR, '提交失败，请稍后重试');
}

Response::success(array('application_id' => (int)$db->insertId()), '提交成功');