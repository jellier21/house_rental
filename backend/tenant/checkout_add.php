<?php
/**
 * 租客提交退房申请
 * 教材依据：MySQL 事务（需求驱动补充，见 TEXTBOOK_TRACEABILITY N1）
 *
 * POST /backend/tenant/checkout_add.php
 * 参数：reason(必填)
 * 成功：{"code":200,"message":"退房申请已提交","data":{checkout_id}}
 *
 * 事务流程（保证一致性）：
 *   1. 查询当前租客的 active 租赁（同一时刻最多一条）
 *   2. 校验该租赁未在退房处理中
 *   3. 插入退房申请（pending）
 *   4. 租赁记录 status active -> checkout_pending
 *   5. 提交
 */

require_once __DIR__ . '/../common/init.php';

$tenantId = Auth::requireLogin('tenant');

$reason = post('reason');
if ($reason === '') {
    Response::error(CODE_PARAM_ERROR, '请填写退房原因');
}
if (strlen($reason) > 500) {
    Response::error(CODE_PARAM_ERROR, '退房原因过长');
}

$db = Database::getInstance();

// 查询当前租客处于 active 状态的租赁记录（锁定行，防止与退房审批并发）
$rental = $db->fetchOne(
    'SELECT id, house_id FROM rental_records
     WHERE tenant_id = ? AND status = ?
     ORDER BY id DESC LIMIT 1',
    array($tenantId, 'active')
);
if ($rental === null) {
    Response::error(CODE_PARAM_ERROR, '没有可退房的当前租赁');
}

$db->beginTransaction();
try {
    // 锁定租赁记录行（FOR UPDATE），防止退房申请与房主审批并发冲突
    $locked = $db->lockRow(
        'SELECT id, status FROM rental_records WHERE id = ? FOR UPDATE',
        array($rental['id'])
    );
    if ($locked === null) {
        throw new Exception('租赁记录不存在');
    }
    if ($locked['status'] !== 'active') {
        throw new Exception('该租赁当前状态无法提交退房');
    }

    // 已有 pending 退房申请则不再重复提交
    $exist = $db->fetchOne(
        'SELECT id FROM checkout_applications
         WHERE rental_record_id = ? AND tenant_id = ? AND status = ?',
        array($rental['id'], $tenantId, 'pending')
    );
    if ($exist !== null) {
        throw new Exception('你已提交过退房申请，请等待房主处理');
    }

    // 插入退房申请
    $db->execute(
        'INSERT INTO checkout_applications (rental_record_id, tenant_id, reason, status)
         VALUES (?, ?, ?, ?)',
        array($rental['id'], $tenantId, $reason, 'pending')
    );
    $checkoutId = (int)$db->insertId();

    // 租赁状态 active -> checkout_pending
    $db->execute(
        'UPDATE rental_records SET status = ? WHERE id = ? AND status = ?',
        array('checkout_pending', $rental['id'], 'active')
    );

    $db->commit();
    Response::success(array('checkout_id' => $checkoutId), '退房申请已提交');
} catch (Exception $e) {
    $db->rollback();
    Response::error(CODE_PARAM_ERROR, $e->getMessage());
}