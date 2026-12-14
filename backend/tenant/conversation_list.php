<?php
/**
 * 租客查看会话列表
 * 教材第7章 7.4.2 搜索 / 分组
 *
 * GET /backend/tenant/conversation_list.php
 * 安全：仅返回当前登录租客参与的会话（tenant_id = Session 值）
 * 成功：data.list 每个元素为一个会话（对方房主信息 + 最近一条消息 + 未读数）
 */

require_once __DIR__ . '/../common/init.php';

$tenantId = Auth::requireLogin('tenant');

$db = Database::getInstance();

// 会话列表：按 (landlord_id, tenant_id) 分组，每个会话返回对方房主信息、最近一条消息、未读数
$list = $db->fetchAll(
    'SELECT m.landlord_id, l.name AS landlord_name, l.phone AS landlord_phone,
            m.content AS last_message, m.sender AS last_sender,
            m.created_at AS last_time,
            (SELECT COUNT(*) FROM chat_messages c
             WHERE c.landlord_id = m.landlord_id
               AND c.tenant_id = m.tenant_id
               AND c.sender = ? AND c.is_read = 0) AS unread_count
     FROM chat_messages m
     JOIN landlords l ON l.id = m.landlord_id
     JOIN (
         SELECT landlord_id, tenant_id, MAX(id) AS max_id
         FROM chat_messages
         WHERE tenant_id = ?
         GROUP BY landlord_id, tenant_id
     ) latest ON latest.landlord_id = m.landlord_id
            AND latest.tenant_id = m.tenant_id
            AND latest.max_id = m.id
     WHERE m.tenant_id = ?
     ORDER BY m.id DESC',
    array('landlord', $tenantId, $tenantId)
);

$total = count($list);

Response::success(array('list' => $list, 'total' => $total));