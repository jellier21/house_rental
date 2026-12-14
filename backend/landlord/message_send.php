<?php
/**
 * 房主发送聊天消息
 * 教材第7章 7.4.4 数据添加
 *
 * POST /backend/landlord/message_send.php
 * 参数：tenant_id(必填), content(必填，长度1-500)
 * 安全：
 *   - 发送者身份由 Session 决定（landlord_id），不接受前端传
 *   - 房主与租客必须存在业务关系（申请人/承租人）
 * 成功：{"code":200,"message":"发送成功","data":{message_id}}
 */

require_once __DIR__ . '/../common/init.php';

$landlordId = Auth::requireLogin('landlord');

$tenantId = (int)post('tenant_id', 0);
$content = post('content');

if ($tenantId <= 0) {
    Response::error(CODE_PARAM_ERROR, '参数不正确');
}
if ($content === '') {
    Response::error(CODE_PARAM_ERROR, '消息内容不能为空');
}
if (strlen($content) > 500) {
    Response::error(CODE_PARAM_ERROR, '消息内容过长');
}

// 确认租客存在
$tenant = Database::getInstance()->fetchOne(
    'SELECT id FROM tenants WHERE id = ?',
    array($tenantId)
);
if ($tenant === null) {
    Response::error(CODE_NOT_FOUND, '租客不存在');
}

// 业务关系校验：存在申请或租赁关联
if (!chatHasRelation($landlordId, $tenantId)) {
    Response::error(CODE_FORBIDDEN, '与该租客不存在业务关系，无法发送消息');
}

// 发送者角色固定为 landlord，is_read 初始 0（等待租客查看）
$db = Database::getInstance();
$affected = $db->execute(
    'INSERT INTO chat_messages (landlord_id, tenant_id, sender, content, is_read)
     VALUES (?, ?, ?, ?, 0)',
    array($landlordId, $tenantId, 'landlord', $content)
);

if ($affected <= 0) {
    Response::error(CODE_SERVER_ERROR, '发送失败，请稍后重试');
}

Response::success(array('message_id' => (int)$db->insertId()), '发送成功');