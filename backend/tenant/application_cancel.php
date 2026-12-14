<?php
/**
 * 租客取消待处理租房申请
 * 教材第7章 7.4.6 数据删除思想：不物理删除，状态置为 cancelled（保留历史记录）
 *
 * POST /backend/tenant/application_cancel.php
 * 参数：application_id
 * 规则：仅 pending 状态的申请可取消（已处理/已取消不可再取消）
 * 安全：申请必须属于当前登录租客
 * 成功：{"code":200,"message":"已取消申请","data":null}
 */

require_once __DIR__ . '/../common/init.php';

$tenantId = Auth::requireLogin('tenant');

$applicationId = (int)post('application_id', 0);
if ($applicationId <= 0) {
    Response::error(CODE_PARAM_ERROR, '参数不正确');
}

$db = Database::getInstance();

// 归属校验：申请必须属于当前租客
$apply = $db->fetchOne(
    'SELECT id, status FROM rental_applications WHERE id = ? AND tenant_id = ?',
    array($applicationId, $tenantId)
);
if ($apply === null) {
    // 可能不存在，也可能是他人申请——统一提示，避免探测
    Response::error(CODE_NOT_FOUND, '申请不存在');
}

if ($apply['status'] !== 'pending') {
    Response::error(CODE_PARAM_ERROR, '仅待处理的申请可取消');
}

$db->execute(
    'UPDATE rental_applications SET status = ?, handled_at = NOW() WHERE id = ?',
    array('cancelled', $applicationId)
);

Response::success(null, '已取消申请');