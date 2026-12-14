<?php
/**
 * 房主查看会话列表
 * 教材第7章 7.4.2 搜索 / 分组
 *
 * GET /backend/landlord/conversation_list.php
 * 安全：仅返回当前登录房主参与的会话（landlord_id = Session 值）
 * 成功：data.list 每个元素为一个会话（对方租客信息 + 最近一条消息 + 未读数）
 */

require_once __DIR__ . '/../common/init.php';

$landlordId = Auth::requireLogin('landlord');

$db = Database::getInstance();

// 会话列表：按 (landlord_id, tenant_id) 分组，每个会话返回对方租客信息、最近一条消息、未读数。
// 使用子查询取每个会话的最近消息 id（关联分组内最大 id），避免分组取"错误的消息"。
$list = $db->fetchAll(
    'SELECT m.tenant_id, t.name AS tenant_name, t.phone AS tenant_phone,
            m.content AS last_message, m.sender AS last_sender,
            m.created_at AS last_time,
            (SELECT COUNT(*) FROM chat_messages c
             WHERE c.landlord_id = m.landlord_id
               AND c.tenant_id = m.tenant_id
               AND c.sender = ? AND c.is_read = 0) AS unread_count
     FROM chat_messages m
     JOIN tenants t ON t.id = m.tenant_id
     JOIN (
         SELECT landlord_id, tenant_id, MAX(id) AS max_id
         FROM chat_messages
         WHERE landlord_id = ?
         GROUP BY landlord_id, tenant_id
     ) latest ON latest.landlord_id = m.landlord_id
            AND latest.tenant_id = m.tenant_id
            AND latest.max_id = m.id
     WHERE m.landlord_id = ?
     ORDER BY m.id DESC',
    array('tenant', $landlordId, $landlordId)
);

// 未登录的会话数（便于前端显示"暂无会话"）
$total = count($list);

Response::success(array('list' => $list, 'total' => $total));