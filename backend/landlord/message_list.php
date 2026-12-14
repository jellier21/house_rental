<?php
/**
 * 房主查看某会话消息列表
 * 教材第7章 7.4.3 分页
 *
 * GET /backend/landlord/message_list.php?tenant_id={id}&page=&page_size=
 * 安全：仅房主可查看自己参与的会话；且双方必须存在业务关系（申请人/承租人）
 * 说明：查看消息同时把该会话中"对方(租客)发给我的未读消息"自动标记为已读
 *       （将原来独立的 message_read 接口合并到这里，简化前端流程）
 * 成功：data.list 消息数组（含对方名）、unread_count
 */

require_once __DIR__ . '/../common/init.php';

$landlordId = Auth::requireLogin('landlord');

$tenantId = (int)get('tenant_id', 0);
if ($tenantId <= 0) {
    Response::error(CODE_PARAM_ERROR, '参数不正确');
}

$db = Database::getInstance();

// 业务关系校验：房主与租客必须存在申请或租赁关联
if (!chatHasRelation($landlordId, $tenantId)) {
    Response::error(CODE_FORBIDDEN, '与该租客不存在业务关系，无法查看会话');
}

// 先标记已读：该会话中对方(tenant)发来的未读消息 -> 已读（仅限当前房主视角）
$db->execute(
    'UPDATE chat_messages SET is_read = ?, read_at = NOW()
     WHERE landlord_id = ? AND tenant_id = ? AND sender = ? AND is_read = ?',
    array(1, $landlordId, $tenantId, 'tenant', 0)
);

$pageInfo = paginate();
$offset = $pageInfo['offset'];
$page = $pageInfo['page'];
$pageSize = $pageInfo['page_size'];

// 查询消息总数
$total = (int)$db->fetchOne(
    'SELECT COUNT(*) AS cnt FROM chat_messages
     WHERE landlord_id = ? AND tenant_id = ?',
    array($landlordId, $tenantId)
)['cnt'];

// 查询当前页消息（时间正序，配合分页从最新倒序计算）
$list = $db->fetchAll(
    'SELECT m.id, m.sender, m.content, m.is_read, m.created_at,
            l.name AS landlord_name, t.name AS tenant_name
     FROM chat_messages m
     JOIN landlords l ON l.id = m.landlord_id
     JOIN tenants t ON t.id = m.tenant_id
     WHERE m.landlord_id = ? AND m.tenant_id = ?
     ORDER BY m.id ASC LIMIT ' . (int)$offset . ', ' . (int)$pageSize,
    array($landlordId, $tenantId)
);

// 剩余未读数（标记后应为 0，供前端确认）
$unread = (int)$db->fetchOne(
    'SELECT COUNT(*) AS cnt FROM chat_messages
     WHERE landlord_id = ? AND tenant_id = ? AND sender = ? AND is_read = ?',
    array($landlordId, $tenantId, 'tenant', 0)
)['cnt'];

Response::success(array_merge(
    pageResult($total, $list, $page, $pageSize),
    array('unread_count' => $unread)
));