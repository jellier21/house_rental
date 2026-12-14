<?php
/**
 * 房主处理退房申请（同意/拒绝）
 * 教材依据：MySQL 事务（需求驱动补充，见 TEXTBOOK_TRACEABILITY N1）
 *
 * POST /backend/landlord/checkout_handle.php
 * 参数：checkout_id, action(approve/reject), remark(可选)
 *
 * approve 事务流程：
 *   1. 校验退房申请关联的租赁属于当前房主
 *   2. 锁定租赁记录行（FOR UPDATE）
 *   3. 退房申请 -> approved；租赁 -> completed；房屋 -> available（恢复可租）
 *   4. 提交
 *
 * reject 流程：退房申请 -> rejected；租赁恢复 active（原有效状态）
 *
 * 房屋恢复规则：租客申请/批准时房屋必须为 available（租客只能看到 available），
 * 因此退房完成后房屋恢复为 available。若未来支持下架后仍可出租，
 * 需在申请时记录房屋原状态，保持简单规则。
 */

require_once __DIR__ . '/../common/init.php';

$landlordId = Auth::requireLogin('landlord');

$checkoutId = (int)post('checkout_id', 0);
$action = post('action');
$remark = post('remark');

if ($checkoutId <= 0) {
    Response::error(CODE_PARAM_ERROR, '参数不正确');
}
if ($action !== 'approve' && $action !== 'reject') {
    Response::error(CODE_PARAM_ERROR, '操作类型不正确');
}

$db = Database::getInstance();

// 退房申请关联的租赁必须属于当前房主
$checkout = $db->fetchOne(
    'SELECT co.id, co.rental_record_id, co.tenant_id, co.status AS co_status,
            r.house_id, r.landlord_id, r.status AS rental_status,
            h.status AS house_status
     FROM checkout_applications co
     JOIN rental_records r ON r.id = co.rental_record_id
     JOIN houses h ON h.id = r.house_id
     WHERE co.id = ?',
    array($checkoutId)
);
if ($checkout === null) {
    Response::error(CODE_NOT_FOUND, '退房申请不存在');
}
if ((int)$checkout['landlord_id'] !== (int)$landlordId) {
    Response::error(CODE_FORBIDDEN, '无权处理该退房申请');
}
if ($checkout['co_status'] !== 'pending') {
    Response::error(CODE_PARAM_ERROR, '该退房申请已处理');
}

if ($action === 'reject') {
    // 拒绝：退房申请 -> rejected，租赁恢复为 active（原有效状态）
    $db->beginTransaction();
    try {
        $db->execute(
            'UPDATE checkout_applications SET status = ?, landlord_remark = ?, handled_at = NOW()
             WHERE id = ?',
            array('rejected', $remark !== '' ? $remark : null, $checkoutId)
        );
        // 租赁从 checkout_pending 恢复 active
        $db->execute(
            'UPDATE rental_records SET status = ? WHERE id = ? AND status = ?',
            array('active', $checkout['rental_record_id'], 'checkout_pending')
        );
        $db->commit();
        Response::success(null, '已拒绝退房申请');
    } catch (Exception $e) {
        $db->rollback();
        Response::error(CODE_SERVER_ERROR, '处理失败，请稍后重试');
    }
}

// ============ approve：事务处理 ============
$db->beginTransaction();
try {
    // 锁定租赁记录行（FOR UPDATE），防止并发处理
    $rental = $db->lockRow(
        'SELECT id, status FROM rental_records WHERE id = ? FOR UPDATE',
        array($checkout['rental_record_id'])
    );
    if ($rental === null) {
        throw new Exception('租赁记录不存在');
    }
    if ($rental['status'] !== 'checkout_pending') {
        throw new Exception('该租赁当前状态无法退房');
    }

    // 1. 退房申请 -> approved
    $db->execute(
        'UPDATE checkout_applications SET status = ?, landlord_remark = ?, handled_at = NOW()
         WHERE id = ?',
        array('approved', $remark !== '' ? $remark : null, $checkoutId)
    );

    // 2. 租赁 -> completed
    $db->execute(
        'UPDATE rental_records SET status = ? WHERE id = ?',
        array('completed', $checkout['rental_record_id'])
    );

    // 3. 房屋 -> available（恢复可租；若房屋被逻辑删除 deleted 则保持 deleted）
    $db->execute(
        "UPDATE houses SET status = 'available', updated_at = NOW()
         WHERE id = ? AND status = 'rented'",
        array($checkout['house_id'])
    );

    $db->commit();
    Response::success(null, '已同意退房');
} catch (Exception $e) {
    $db->rollback();
    Response::error(CODE_PARAM_ERROR, $e->getMessage());
}