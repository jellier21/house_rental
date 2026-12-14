<?php
/**
 * 房主处理租房申请（同意/拒绝）
 * 教材依据：
 *   - 事务与行锁（MySQL 事务：需求驱动补充，见 TEXTBOOK_TRACEABILITY N1）
 *     Database::beginTransaction / commit / rollback / lockRow(FOR UPDATE)
 *
 * POST /backend/landlord/application_handle.php
 * 参数：application_id, action(approve/reject), remark(可选)
 *
 * approve 事务流程（保证数据一致性）：
 *   1. SELECT ... FOR UPDATE 锁定房屋行
 *   2. 复查房屋 status=available（同一房屋不被重复批准）
 *   3. 复查申请仍为 pending
 *   4. 创建租赁记录 rental_records（start=期望入住日期, end=start+租期月数, 租金/押金快照）
 *   5. 申请 -> approved，写处理时间
 *   6. 房屋 -> rented
 *   7. 提交事务
 *
 * reject 流程：申请 -> rejected + 备注（单步更新）
 */

require_once __DIR__ . '/../common/init.php';

$landlordId = Auth::requireLogin('landlord');

$applicationId = (int)post('application_id', 0);
$action = post('action');
$remark = post('remark');

if ($applicationId <= 0) {
    Response::error(CODE_PARAM_ERROR, '参数不正确');
}
if ($action !== 'approve' && $action !== 'reject') {
    Response::error(CODE_PARAM_ERROR, '操作类型不正确');
}

$db = Database::getInstance();

// 申请的房屋必须属于当前房主
$apply = $db->fetchOne(
    'SELECT a.id, a.house_id, a.tenant_id, a.status,
            a.expected_move_in_date, a.rental_months,
            h.status AS house_status, h.rent, h.deposit, h.landlord_id
     FROM rental_applications a
     JOIN houses h ON h.id = a.house_id
     WHERE a.id = ? AND h.landlord_id = ?',
    array($applicationId, $landlordId)
);
if ($apply === null) {
    Response::error(CODE_NOT_FOUND, '申请不存在');
}
if ($apply['status'] !== 'pending') {
    Response::error(CODE_PARAM_ERROR, '该申请已处理，不能重复操作');
}

if ($action === 'reject') {
    // 拒绝：更新状态 + 备注（无需事务）
    $db->execute(
        'UPDATE rental_applications SET status = ?, landlord_remark = ?, handled_at = NOW()
         WHERE id = ?',
        array('rejected', $remark !== '' ? $remark : null, $applicationId)
    );
    Response::success(null, '已拒绝该申请');
}

// ============ approve：事务处理 ============
$db->beginTransaction();

try {
    // 1. FOR UPDATE 锁定房屋行，防止并发批准同一房屋
    $house = $db->lockRow(
        'SELECT id, status, landlord_id FROM houses WHERE id = ? FOR UPDATE',
        array($apply['house_id'])
    );

    // 2. 复查房屋归属与可租状态（需求 4：批准时必须重新检查房屋状态）
    if ($house === null || (int)$house['landlord_id'] !== (int)$landlordId) {
        throw new Exception('房屋不存在');
    }
    if ($house['status'] !== 'available') {
        throw new Exception('该房屋已出租或不可出租，无法通过此申请');
    }

    // 3. 复查申请仍为 pending（事务内再次确认）
    $recheck = $db->fetchOne(
        'SELECT id FROM rental_applications WHERE id = ? AND status = ?',
        array($applicationId, 'pending')
    );
    if ($recheck === null) {
        throw new Exception('该申请状态已变化，请刷新后重试');
    }

    // 4. 检查该房屋是否已有有效租赁记录（双保险，与行锁共同防止重复出租）
    $activeRental = $db->fetchOne(
        'SELECT id FROM rental_records WHERE house_id = ? AND status IN (?, ?)',
        array($apply['house_id'], 'active', 'checkout_pending')
    );
    if ($activeRental !== null) {
        throw new Exception('该房屋已存在有效租赁，无法通过此申请');
    }

    // 5. 计算租赁起止日期（期望入住日期；end = start + 租期月数）
    $startDate = $apply['expected_move_in_date'];
    if ($startDate < date('Y-m-d')) {
        throw new Exception('期望入住日期已过，请让租客重新申请');
    }
    $months = (int)$apply['rental_months'];
    if ($months <= 0) {
        $months = 12;
    }
    $endDate = date('Y-m-d', strtotime($startDate . " +{$months} months"));

    // 创建租赁记录（租金/押金为房屋当前快照）
    $db->execute(
        'INSERT INTO rental_records
            (house_id, landlord_id, tenant_id, application_id, start_date, end_date,
             rent_amount, deposit_amount, status)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
        array(
            $apply['house_id'],
            (int)$landlordId,
            (int)$apply['tenant_id'],
            $applicationId,
            $startDate,
            $endDate,
            $apply['rent'],
            $apply['deposit'],
            'active'
        )
    );

    // 6. 申请 -> approved
    $db->execute(
        'UPDATE rental_applications SET status = ?, landlord_remark = ?, handled_at = NOW()
         WHERE id = ?',
        array('approved', $remark !== '' ? $remark : null, $applicationId)
    );

    // 7. 房屋 -> rented
    $db->execute(
        'UPDATE houses SET status = ?, updated_at = NOW() WHERE id = ?',
        array('rented', $apply['house_id'])
    );

    $db->commit();
    Response::success(null, '已通过该申请');
} catch (Exception $e) {
    $db->rollback();
    Response::error(CODE_PARAM_ERROR, $e->getMessage());
}